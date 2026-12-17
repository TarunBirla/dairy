<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Dairy;
use App\Models\StaffAdvance;
use App\Models\StaffAttendance;
use App\Models\StaffSalary;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    protected function activeDairyId(): int
    {
        return (int) (Dairy::current()?->id ?? session('active_dairy_id') ?? auth()->user()?->dairy_id ?? 1);
    }

    protected function staffRoles(): array
    {
        return [
            User::ROLE_BRANCH_MANAGER => 'Branch Manager',
            User::ROLE_COLLECTION_MANAGER => 'Collection Manager',
            User::ROLE_COLLECTION_OPERATOR => 'Collection Operator',
            User::ROLE_ACCOUNTANT => 'Accountant',
            User::ROLE_DELIVERY_MANAGER => 'Delivery Manager',
            User::ROLE_DELIVERY_BOY => 'Delivery Boy',
            User::ROLE_SALES_OPERATOR => 'POS / Counter Sales',
            User::ROLE_INVENTORY_MANAGER => 'Inventory Manager',
            User::ROLE_SUPPORT_STAFF => 'Support Staff',
        ];
    }

    /**
     * Build module -> submodules catalog filtered strictly to modules subscribed by this dairy.
     */
    protected function subscribedPermissionCatalog(Dairy $dairy): array
    {
        $allModules = config('permissions.modules', []);
        $filtered = [];
        foreach ($allModules as $modCode => $modMeta) {
            if ($dairy->hasSubscribedModule($modCode)) {
                $filtered[$modCode] = $modMeta;
            }
        }
        return $filtered;
    }

    /**
     * Normalize posted permissions array strictly within subscribed modules.
     */
    protected function sanitizePermissions(?array $rawPerms, Dairy $dairy): array
    {
        $rawPerms = is_array($rawPerms) ? $rawPerms : [];
        $catalog = $this->subscribedPermissionCatalog($dairy);
        $clean = [];

        foreach ($catalog as $modMeta) {
            foreach (array_keys($modMeta['submodules'] ?? []) as $subCode) {
                $entry = $rawPerms[$subCode] ?? [];
                if (!is_array($entry)) {
                    continue;
                }
                $create = !empty($entry['create']);
                $edit = !empty($entry['edit']);
                $delete = !empty($entry['delete']);
                $view = !empty($entry['view']) || $create || $edit || $delete;

                if ($view || $create || $edit || $delete) {
                    $clean[$subCode] = [
                        'view' => $view,
                        'create' => $create,
                        'edit' => $edit,
                        'delete' => $delete,
                    ];
                }
            }
        }

        return $clean;
    }

    /**
     * Base query returning ONLY staff accounts belonging to the active dairy
     * (never super_admin, dairy_admin / dairy owner, customer, farmer, or self).
     */
    protected function scopedStaffQuery(int $dairyId)
    {
        return User::where('dairy_id', $dairyId)
            ->whereNotIn('role', [
                User::ROLE_SUPER_ADMIN,
                User::ROLE_DAIRY_ADMIN,
                User::ROLE_CUSTOMER,
                User::ROLE_FARMER,
            ])
            ->when(auth()->check(), fn ($q) => $q->where('id', '!=', auth()->id()));
    }

    public function index(Request $request)
    {
        StaffAttendance::ensureStaffTables();

        $dairyId = $this->activeDairyId();
        $dairy = Dairy::find($dairyId) ?? Dairy::current();

        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $baseStaffQuery = $this->scopedStaffQuery($dairyId);

        $query = (clone $baseStaffQuery)->with('branch')->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('work', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($roleFilter !== '') {
            $query->where('role', $roleFilter);
        }

        $staffMembers = $query->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();
        $staffIds = (clone $baseStaffQuery)->pluck('id');
        $totalStaff = $staffIds->count();
        $todayPresent = StaffAttendance::whereIn('user_id', $staffIds)->whereDate('date', Carbon::today())->where('status', 'present')->count();
        $pendingAdvances = StaffAdvance::whereIn('user_id', $staffIds)->where('status', 'pending')->sum('amount');

        $branches = Branch::where('status', 'active')->get();
        $staffRoles = $this->staffRoles();
        $permissionCatalog = $dairy ? $this->subscribedPermissionCatalog($dairy) : [];

        return view('staff.index', compact(
            'staffMembers',
            'totalStaff',
            'todayPresent',
            'pendingAdvances',
            'branches',
            'staffRoles',
            'permissionCatalog',
            'dairy',
            'search',
            'roleFilter'
        ));
    }

    /**
     * Save uploaded staff photo cleanly inside public/uploads/staff.
     */
    protected function handleAvatarUpload(Request $request, ?string $existingAvatar = null): ?string
    {
        if (!$request->hasFile('image')) {
            return $existingAvatar;
        }

        $file = $request->file('image');
        if (!$file || !$file->isValid()) {
            return $existingAvatar;
        }

        $dir = public_path('uploads/staff');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'staff_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($dir, $filename);

        if ($existingAvatar && str_starts_with($existingAvatar, 'uploads/staff/')) {
            $oldPath = public_path($existingAvatar);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return 'uploads/staff/' . $filename;
    }

    /**
     * Create a new staff member strictly inside the logged-in dairy.
     */
    public function store(Request $request)
    {
        StaffAttendance::ensureStaffTables();

        $dairyId = $this->activeDairyId();
        $dairy = Dairy::findOrFail($dairyId);

        $rawEmail = trim((string) $request->input('email', ''));
        $rawPhone = trim((string) $request->input('phone', ''));
        $generatedEmail = false;

        if ($rawEmail === '') {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $rawPhone ?: (string) $request->input('name', 'staff')));
            $slug = substr($slug ?: 'staff', 0, 18);
            $rawEmail = $slug . '_' . $dairyId . '_' . random_int(100, 999) . '@staff.local';
            $generatedEmail = true;
        }

        $request->merge([
            'email' => strtolower($rawEmail),
            'phone' => $rawPhone !== '' ? $rawPhone : null,
            'role' => $request->input('role') ?: User::ROLE_SUPPORT_STAFF,
        ]);

        $allowedRoles = array_keys($this->staffRoles());

        $validated = $request->validate([
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->whereNull('deleted_at')],
            'address' => 'nullable|string|max:500',
            'work' => 'nullable|string|max:120',
            'joining_date' => 'nullable|date',
            'salary' => 'nullable|numeric|min:0',
            'salary_type' => 'nullable|string|max:50',
            'salary_cycle' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,inactive,blocked',
            'opening_balance_type' => 'nullable|string|max:40',
            'opening_balance' => 'nullable|numeric|min:0',
            'assigned_shift' => 'nullable|string|max:40',
            'bank_branch' => 'nullable|string|max:150',
            'bank_name' => 'nullable|string|max:150',
            'account_number' => 'nullable|string|max:80',
            'ifsc_code' => 'nullable|string|max:40',
            'role' => ['required', Rule::in($allowedRoles)],
            'branch_id' => 'nullable|exists:branches,id',
            'password' => 'nullable|string|min:6',
            'permissions' => 'nullable|array',
        ], [
            'email.unique' => 'यह ईमेल पहले से किसी यूजर के पास पंजीकृत है।',
            'phone.unique' => 'यह मोबाइल नंबर पहले से किसी यूजर के पास पंजीकृत है।',
        ]);

        // Clear soft-deleted email/phone collision if any
        $trashedEmail = User::onlyTrashed()->whereRaw('LOWER(email) = ?', [$validated['email']])->first();
        if ($trashedEmail) {
            $trashedEmail->email = 'del_' . $trashedEmail->id . '_' . time() . '_' . $trashedEmail->email;
            $trashedEmail->save();
        }
        if (!empty($validated['phone'])) {
            $trashedPhone = User::onlyTrashed()->where('phone', $validated['phone'])->first();
            if ($trashedPhone) {
                $trashedPhone->phone = null;
                $trashedPhone->save();
            }
        }

        $avatarPath = $this->handleAvatarUpload($request);
        $rawPassword = $request->filled('password') ? (string) $request->input('password') : 'password123';
        $permissions = $this->sanitizePermissions($request->input('permissions', []), $dairy);

        $staff = User::create([
            'dairy_id' => $dairyId,
            'branch_id' => $validated['branch_id'] ?? null,
            'avatar' => $avatarPath,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'work' => $validated['work'] ?? null,
            'joining_date' => $validated['joining_date'] ?? Carbon::today()->toDateString(),
            'salary' => $validated['salary'] ?? 0,
            'salary_type' => $validated['salary_type'] ?? null,
            'salary_cycle' => $validated['salary_cycle'] ?? null,
            'opening_balance_type' => $validated['opening_balance_type'] ?? null,
            'opening_balance' => $validated['opening_balance'] ?? 0,
            'assigned_shift' => $validated['assigned_shift'] ?? null,
            'bank_branch' => $validated['bank_branch'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
            'account_number' => $validated['account_number'] ?? null,
            'ifsc_code' => !empty($validated['ifsc_code']) ? strtoupper($validated['ifsc_code']) : null,
            'role' => $validated['role'],
            'status' => $validated['status'] ?? 'active',
            'password' => Hash::make($rawPassword),
            'permissions' => $permissions,
        ]);

        AuditLog::log('Created Dairy Staff', 'User', $staff->id, [
            'dairy_id' => $dairyId,
            'role' => $staff->role,
            'work' => $staff->work,
        ]);

        $msg = "✅ स्टाफ '{$staff->name}' सफलतापूर्वक जुड़ गया! अब आप Permissions आइकन (🛡️) से इनके अधिकार व लॉगिन सेट कर सकते हैं।";
        if (!$generatedEmail) {
            $msg .= " (Login: {$staff->email})";
        }

        return redirect()->route('staff.index')->with('success', $msg);
    }

    /**
     * Update a dairy staff member profile & bank details.
     */
    public function update(Request $request, User $user)
    {
        StaffAttendance::ensureStaffTables();

        $dairyId = $this->activeDairyId();
        $dairy = Dairy::findOrFail($dairyId);

        if ((int) $user->dairy_id !== $dairyId || $user->isSuperAdmin() || $user->role === User::ROLE_DAIRY_ADMIN || $user->id === auth()->id()) {
            abort(403, 'आप केवल अपनी डेयरी के स्टाफ को ही एडिट कर सकते हैं।');
        }

        $rawEmail = trim((string) $request->input('email', ''));
        if ($rawEmail === '') {
            $rawEmail = $user->email;
        }

        $request->merge([
            'email' => strtolower($rawEmail),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
            'role' => $request->input('role') ?: $user->role,
        ]);

        $allowedRoles = array_keys($this->staffRoles());

        $validated = $request->validate([
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)->whereNull('deleted_at')],
            'address' => 'nullable|string|max:500',
            'work' => 'nullable|string|max:120',
            'joining_date' => 'nullable|date',
            'salary' => 'nullable|numeric|min:0',
            'salary_type' => 'nullable|string|max:50',
            'salary_cycle' => 'nullable|string|max:50',
            'opening_balance_type' => 'nullable|string|max:40',
            'opening_balance' => 'nullable|numeric|min:0',
            'assigned_shift' => 'nullable|string|max:40',
            'bank_branch' => 'nullable|string|max:150',
            'bank_name' => 'nullable|string|max:150',
            'account_number' => 'nullable|string|max:80',
            'ifsc_code' => 'nullable|string|max:40',
            'role' => ['required', Rule::in($allowedRoles)],
            'branch_id' => 'nullable|exists:branches,id',
            'password' => 'nullable|string|min:6',
            'status' => 'required|in:active,inactive,blocked',
        ]);

        $user->avatar = $this->handleAvatarUpload($request, $user->avatar);
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->address = $validated['address'] ?? null;
        $user->work = $validated['work'] ?? null;
        $user->joining_date = $validated['joining_date'] ?? $user->joining_date;
        $user->salary = $validated['salary'] ?? 0;
        $user->salary_type = $validated['salary_type'] ?? null;
        $user->salary_cycle = $validated['salary_cycle'] ?? null;
        $user->opening_balance_type = $validated['opening_balance_type'] ?? null;
        $user->opening_balance = $validated['opening_balance'] ?? 0;
        $user->assigned_shift = $validated['assigned_shift'] ?? null;
        $user->bank_branch = $validated['bank_branch'] ?? null;
        $user->bank_name = $validated['bank_name'] ?? null;
        $user->account_number = $validated['account_number'] ?? null;
        $user->ifsc_code = !empty($validated['ifsc_code']) ? strtoupper($validated['ifsc_code']) : null;
        $user->role = $validated['role'];
        $user->branch_id = $validated['branch_id'] ?? $user->branch_id;
        $user->status = $validated['status'];

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        AuditLog::log('Updated Dairy Staff', 'User', $user->id, [
            'dairy_id' => $dairyId,
            'role' => $user->role,
        ]);

        return redirect()->route('staff.index')
            ->with('success', "✅ स्टाफ '{$user->name}' की जानकारी सफलतापूर्वक अपडेट हो गई!");
    }

    /**
     * Dedicated endpoint to update Staff Role, Login Email/Password & Sub-Module Permissions.
     */
    public function updatePermissions(Request $request, User $user)
    {
        $dairyId = $this->activeDairyId();
        $dairy = Dairy::findOrFail($dairyId);

        if ((int) $user->dairy_id !== $dairyId || $user->isSuperAdmin() || $user->role === User::ROLE_DAIRY_ADMIN || $user->id === auth()->id()) {
            abort(403, 'आप केवल अपनी डेयरी के स्टाफ की परमिशन अपडेट कर सकते हैं।');
        }

        $rawEmail = trim((string) $request->input('email', ''));
        if ($rawEmail === '') {
            $rawEmail = $user->email;
        }

        $request->merge([
            'email' => strtolower($rawEmail),
            'role' => $request->input('role') ?: $user->role,
        ]);

        $allowedRoles = array_keys($this->staffRoles());

        $validated = $request->validate([
            'role' => ['required', Rule::in($allowedRoles)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)->whereNull('deleted_at')],
            'password' => 'nullable|string|min:6',
            'branch_id' => 'nullable|exists:branches,id',
            'permissions' => 'nullable|array',
        ], [
            'email.unique' => 'यह लॉगिन ईमेल पहले से किसी अन्य खाते में उपयोग हो रहा है।',
        ]);

        $permissions = $this->sanitizePermissions($request->input('permissions', []), $dairy);

        $user->role = $validated['role'];
        $user->email = $validated['email'];
        if ($request->has('branch_id')) {
            $user->branch_id = $validated['branch_id'] ?: null;
        }
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->permissions = $permissions;
        $user->save();

        AuditLog::log('Updated Staff Permissions', 'User', $user->id, [
            'dairy_id' => $dairyId,
            'role' => $user->role,
            'submodules_count' => count($permissions),
        ]);

        return redirect()->route('staff.index')
            ->with('success', "🛡️ स्टाफ '{$user->name}' के अधिकार (Permissions) और लॉगिन विवरण अपडेट हो गए!");
    }

    /**
     * Delete a dairy staff member.
     */
    public function destroy(User $user)
    {
        $dairyId = $this->activeDairyId();

        if ((int) $user->dairy_id !== $dairyId || $user->isSuperAdmin()) {
            abort(403, 'आप केवल अपनी डेयरी के स्टाफ को ही हटा सकते हैं।');
        }

        if ($user->id === auth()->id() || $user->role === User::ROLE_DAIRY_ADMIN) {
            return redirect()->route('staff.index')
                ->with('error', 'डेयरी एडमिन या अपने खुद के खाते को यहाँ से डिलीट नहीं किया जा सकता।');
        }

        $name = $user->name;
        $user->status = 'blocked';
        $user->email = 'del_' . $user->id . '_' . time() . '_' . $user->email;
        $user->phone = null;
        $user->save();
        $user->delete();

        AuditLog::log('Deleted Dairy Staff', 'User', $user->id, ['dairy_id' => $dairyId]);

        return redirect()->route('staff.index')
            ->with('success', "🗑️ स्टाफ '{$name}' सफलतापूर्वक हटा दिया गया।");
    }

    public function attendance(Request $request)
    {
        StaffAttendance::ensureStaffTables();
        $dairyId = $this->activeDairyId();

        $date = $request->get('date', Carbon::today()->format('Y-m-d'));
        $staff = $this->scopedStaffQuery($dairyId)->get();
        $attendances = StaffAttendance::whereDate('date', $date)->get()->keyBy('user_id');

        return view('staff.attendance', compact('staff', 'attendances', 'date'));
    }

    public function saveAttendance(Request $request)
    {
        StaffAttendance::ensureStaffTables();
        $dairyId = $this->activeDairyId();

        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $statuses = $request->input('status', []);

        $allowedUserIds = $this->scopedStaffQuery($dairyId)->pluck('id')->toArray();

        foreach ($statuses as $userId => $status) {
            if (!in_array((int) $userId, $allowedUserIds, true)) {
                continue;
            }
            StaffAttendance::updateOrCreate(
                ['user_id' => $userId, 'date' => $date],
                ['dairy_id' => $dairyId, 'status' => $status]
            );
        }

        AuditLog::log('Updated Staff Attendance', 'StaffAttendance', 0, ['date' => $date, 'dairy_id' => $dairyId]);

        return back()->with('success', 'Staff attendance updated successfully.');
    }

    public function advances()
    {
        StaffAttendance::ensureStaffTables();
        $dairyId = $this->activeDairyId();

        $advances = StaffAdvance::with('user')->latest()->paginate(min(500, max(10, (int) request('per_page', 25))));
        $staff = $this->scopedStaffQuery($dairyId)->get();
        $totalAdvances = StaffAdvance::where('status', 'approved')->sum('amount');

        return view('staff.advances', compact('advances', 'staff', 'totalAdvances'));
    }

    public function storeAdvance(Request $request)
    {
        StaffAttendance::ensureStaffTables();
        $dairyId = $this->activeDairyId();

        $validated = $request->validate([
            'user_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('dairy_id', $dairyId)->whereNotIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_DAIRY_ADMIN])),
            ],
            'amount' => 'required|numeric|min:10',
            'advance_date' => 'required|date',
            'payment_mode' => 'required|string',
            'reason' => 'nullable|string',
        ]);

        $validated['dairy_id'] = $dairyId;
        StaffAdvance::create($validated);
        AuditLog::log('Created Staff Advance', 'StaffAdvance', 0, ['amount' => $validated['amount'], 'dairy_id' => $dairyId]);

        return back()->with('success', 'Staff advance recorded successfully.');
    }

    public function salaries(Request $request)
    {
        StaffAttendance::ensureStaffTables();
        $dairyId = $this->activeDairyId();

        $month = $request->get('month', Carbon::today()->format('Y-m'));
        $salaries = StaffSalary::with('user')->where('salary_month', $month)->get();
        $staff = $this->scopedStaffQuery($dairyId)->get();

        return view('staff.salaries', compact('salaries', 'staff', 'month'));
    }

    public function generateSalary(Request $request)
    {
        StaffAttendance::ensureStaffTables();
        $dairyId = $this->activeDairyId();

        $month = $request->input('month', Carbon::today()->format('Y-m'));
        $staff = $this->scopedStaffQuery($dairyId)->get();

        foreach ($staff as $st) {
            $base = (float) ($st->salary > 0 ? $st->salary : 15000);
            $advances = StaffAdvance::where('user_id', $st->id)
                ->where('status', 'approved')
                ->whereBetween('advance_date', [Carbon::parse($month . '-01'), Carbon::parse($month . '-01')->endOfMonth()])
                ->sum('amount');

            StaffSalary::updateOrCreate(
                ['user_id' => $st->id, 'salary_month' => $month],
                [
                    'dairy_id' => $dairyId,
                    'base_salary' => $base,
                    'present_days' => 28,
                    'advance_deduction' => $advances,
                    'net_payable' => max(0, $base - $advances),
                    'payment_status' => 'paid',
                    'disbursed_at' => Carbon::today(),
                ]
            );
        }

        AuditLog::log('Generated Staff Salaries', 'StaffSalary', 0, ['month' => $month, 'dairy_id' => $dairyId]);

        return back()->with('success', "Salaries generated for {$month}!");
    }
}
