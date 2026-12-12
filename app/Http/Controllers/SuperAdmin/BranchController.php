<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchRequest;
use App\Models\CollectionCenter;
use App\Models\Dairy;
use App\Models\DairySubscription;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    protected function ensureSuperAdmin(): void
    {
        if (!auth()->check() || !auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Super Admin access required.');
        }
    }

    /**
     * List all Branch Requests and all Branches across all Dairies.
     */
    public function index(Request $request)
    {
        $this->ensureSuperAdmin();

        if (!Dairy::hasParentColumn() || !Schema::hasTable('branch_requests')) {
            Dairy::ensureBranchSetup();
        }

        $search = $request->query('search');
        $parentDairyId = $request->query('parent_dairy_id');
        $status = $request->query('status');
        $tab = $request->query('tab', 'branches'); // branches | requests

        $branchQuery = Dairy::query()
            ->whereNotNull('parent_dairy_id')
            ->with([
                'parentDairy',
                'users' => function ($q) {
                    $q->where('role', User::ROLE_DAIRY_ADMIN)->orderBy('id');
                },
            ])
            ->withCount(['farmers', 'collections']);

        if (!empty($parentDairyId)) {
            $branchQuery->where('parent_dairy_id', $parentDairyId);
        }

        if (!empty($status)) {
            $branchQuery->where('status', $status);
        }

        if (!empty($search)) {
            $branchQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $branches = $branchQuery->orderBy('id', 'desc')
            ->paginate(min(500, max(10, (int) $request->query('per_page', 25))))
            ->withQueryString();

        $requests = BranchRequest::withoutGlobalScope('dairy_scope')
            ->with(['parentDairy', 'requester', 'createdBranchDairy'])
            ->when(!empty($parentDairyId), fn ($q) => $q->where('dairy_id', $parentDairyId))
            ->when(!empty($search), function ($q) use ($search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('branch_name', 'like', "%{$search}%")
                       ->orWhere('branch_code', 'like', "%{$search}%")
                       ->orWhere('manager_name', 'like', "%{$search}%")
                       ->orWhere('phone', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%")
                       ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->orderBy('id', 'desc')
            ->get();

        $mainDairies = Dairy::whereNull('parent_dairy_id')->orderBy('name')->get();

        $totalBranches = Dairy::whereNotNull('parent_dairy_id')->count();
        $activeBranches = Dairy::whereNotNull('parent_dairy_id')->where('status', 'active')->count();
        $pendingRequestsCount = BranchRequest::withoutGlobalScope('dairy_scope')->where('status', 'pending')->count();
        $mainDairiesCount = $mainDairies->count();

        return view('superadmin.branches.index', compact(
            'branches',
            'requests',
            'mainDairies',
            'search',
            'parentDairyId',
            'status',
            'tab',
            'totalBranches',
            'activeBranches',
            'pendingRequestsCount',
            'mainDairiesCount'
        ));
    }

    /**
     * Super Admin directly creates a Branch under any Main Dairy.
     */
    public function store(Request $request)
    {
        $this->ensureSuperAdmin();

        if (!Dairy::hasParentColumn() || !Schema::hasTable('branch_requests')) {
            Dairy::ensureBranchSetup();
        }

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $validated = $request->validate([
            'parent_dairy_id' => 'required|exists:dairies,id',
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:50', Rule::unique('dairies', 'code')->whereNull('deleted_at')],
            'owner_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:6',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'morning_shift_time' => 'nullable|string|max:50',
            'evening_shift_time' => 'nullable|string|max:50',
            'status' => 'required|in:active,inactive,suspended',
        ], [
            'code.unique' => 'यह Branch Code पहले से मौजूद है। कृपया दूसरा कोड दर्ज करें।',
        ]);

        $parentDairy = Dairy::findOrFail($validated['parent_dairy_id']);
        if ($parentDairy->isBranch()) {
            return back()->withInput()->with('error', 'किसी Branch के अंदर दूसरी Branch नहीं बनाई जा सकती। कृपया Main Dairy चुनें।');
        }

        $loginEmail = !empty($validated['email'])
            ? $validated['email']
            : (strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $validated['code'])) . '@smartdairywala.com');

        if (User::whereRaw('LOWER(email) = ?', [strtolower($loginEmail)])->exists()) {
            return back()->withInput()->withErrors([
                'email' => "लॉगिन ईमेल '{$loginEmail}' पहले से उपयोग हो रहा है। कृपया दूसरा ईमेल दर्ज करें।",
            ]);
        }

        if (!empty($validated['phone']) && User::where('phone', $validated['phone'])->exists()) {
            return back()->withInput()->withErrors([
                'phone' => "मोबाइल नंबर '{$validated['phone']}' पहले से पंजीकृत है। कृपया दूसरा नंबर दर्ज करें।",
            ]);
        }

        $rawPassword = !empty($validated['password']) ? $validated['password'] : 'password123';

        try {
            $branchDairy = $this->provisionBranchDairy($parentDairy, $validated, $loginEmail, $rawPassword);

            return redirect()->route('superadmin.branches.index')
                ->with('success', "✅ डेयरी '{$parentDairy->name}' के अंदर ब्रांच '{$branchDairy->name}' सफलतापूर्वक बनाई गई! लॉगिन ईमेल: {$loginEmail} | पासवर्ड: {$rawPassword}");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'ब्रांच बनाने में समस्या आई: ' . $e->getMessage());
        }
    }

    /**
     * Approve a Dairy's Branch Request and provision its isolated Branch Dairy + Login.
     */
    public function approveRequest(Request $request, BranchRequest $branchRequest)
    {
        $this->ensureSuperAdmin();

        if ($branchRequest->status === 'approved') {
            return redirect()->route('superadmin.branches.index', ['tab' => 'requests'])
                ->with('info', 'यह ब्रांच रिक्वेस्ट पहले ही स्वीकृत की जा चुकी है।');
        }

        $parentDairy = Dairy::findOrFail($branchRequest->dairy_id);

        $request->merge([
            'code' => strtoupper(trim((string) ($request->input('code') ?: $branchRequest->branch_code))),
            'email' => strtolower(trim((string) ($request->input('email') ?: $branchRequest->email))),
            'phone' => trim((string) ($request->input('phone') ?: $branchRequest->phone)),
        ]);

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'code' => ['required', 'string', 'max:50', Rule::unique('dairies', 'code')->whereNull('deleted_at')],
            'owner_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:6',
            'admin_remark' => 'nullable|string|max:500',
        ]);

        $loginEmail = !empty($validated['email'])
            ? $validated['email']
            : (strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $validated['code'])) . '@smartdairywala.com');

        if (User::whereRaw('LOWER(email) = ?', [strtolower($loginEmail)])->exists()) {
            return back()->with('error', "लॉगिन ईमेल '{$loginEmail}' पहले से किसी खाते में मौजूद है। कृपया अलग ईमेल देकर Approve करें।");
        }

        if (!empty($validated['phone']) && User::where('phone', $validated['phone'])->exists()) {
            return back()->with('error', "मोबाइल नंबर '{$validated['phone']}' पहले से किसी खाते में मौजूद है।");
        }

        $rawPassword = $validated['password'] ?? '';
        if ($rawPassword === '' && !empty($branchRequest->password_encrypted)) {
            try {
                $rawPassword = Crypt::decryptString($branchRequest->password_encrypted);
            } catch (\Throwable $e) {
                $rawPassword = '';
            }
        }
        if ($rawPassword === '') {
            $rawPassword = 'password123';
        }

        try {
            $branchDairy = DB::transaction(function () use ($parentDairy, $branchRequest, $validated, $loginEmail, $rawPassword) {
                $branchData = [
                    'name' => $validated['name'] ?: $branchRequest->branch_name,
                    'code' => $validated['code'],
                    'owner_name' => $validated['owner_name'] ?: $branchRequest->manager_name,
                    'phone' => $validated['phone'] ?: $branchRequest->phone,
                    'address' => $branchRequest->address,
                    'city' => $branchRequest->city,
                    'state' => $branchRequest->state,
                    'pincode' => $branchRequest->pincode,
                    'morning_shift_time' => $branchRequest->morning_shift_time,
                    'evening_shift_time' => $branchRequest->evening_shift_time,
                    'status' => 'active',
                ];

                $branchDairy = $this->provisionBranchDairy($parentDairy, $branchData, $loginEmail, $rawPassword);

                $branchRequest->update([
                    'status' => 'approved',
                    'admin_remark' => $validated['admin_remark'] ?? null,
                    'created_branch_dairy_id' => $branchDairy->id,
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);

                if (Schema::hasTable('notifications') && Notification::hasInboxColumns()) {
                    Notification::create([
                        'dairy_id' => $parentDairy->id,
                        'title' => 'Branch Request Approved',
                        'message' => "आपकी ब्रांच '{$branchDairy->name}' ({$branchDairy->code}) Super Admin द्वारा बना दी गई है। अब आप Branches लिस्ट से सीधे लॉगिन कर सकते हैं।",
                        'channel' => 'system',
                        'type' => 'success',
                        'module' => 'branches',
                        'action_type' => 'approved',
                        'model_type' => Dairy::class,
                        'model_id' => $branchDairy->id,
                        'ref_code' => $branchDairy->code,
                        'actor_name' => auth()->user()->name,
                        'actor_id' => auth()->id(),
                        'status' => 'sent',
                    ]);
                }

                return $branchDairy;
            });

            return redirect()->route('superadmin.branches.index', ['tab' => 'branches'])
                ->with('success', "✅ ब्रांच रिक्वेस्ट स्वीकृत हो गई! '{$branchDairy->name}' ({$branchDairy->code}) बना दी गई है। लॉगिन: {$loginEmail}");
        } catch (\Throwable $e) {
            return back()->with('error', 'रिक्वेस्ट स्वीकृत करने में त्रुटि: ' . $e->getMessage());
        }
    }

    /**
     * Reject a Dairy's Branch Request.
     */
    public function rejectRequest(Request $request, BranchRequest $branchRequest)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'admin_remark' => 'nullable|string|max:500',
        ]);

        $branchRequest->update([
            'status' => 'rejected',
            'admin_remark' => $validated['admin_remark'] ?? 'Rejected by Super Admin',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        if (Schema::hasTable('notifications') && Notification::hasInboxColumns()) {
            Notification::create([
                'dairy_id' => $branchRequest->dairy_id,
                'title' => 'Branch Request Rejected',
                'message' => "ब्रांच '{$branchRequest->branch_name}' ({$branchRequest->branch_code}) की रिक्वेस्ट अस्वीकृत की गई। कारण: " . ($validated['admin_remark'] ?? 'N/A'),
                'channel' => 'system',
                'type' => 'warning',
                'module' => 'branches',
                'action_type' => 'rejected',
                'model_type' => BranchRequest::class,
                'model_id' => $branchRequest->id,
                'ref_code' => $branchRequest->branch_code,
                'actor_name' => auth()->user()->name,
                'actor_id' => auth()->id(),
                'status' => 'sent',
            ]);
        }

        return redirect()->route('superadmin.branches.index', ['tab' => 'requests'])
            ->with('info', "ब्रांच रिक्वेस्ट '{$branchRequest->branch_name}' अस्वीकृत कर दी गई।");
    }

    /**
     * Update an existing Branch Dairy and its Admin Login.
     */
    public function update(Request $request, Dairy $branch)
    {
        $this->ensureSuperAdmin();

        if (!$branch->isBranch()) {
            abort(404);
        }

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:50', Rule::unique('dairies', 'code')->ignore($branch->id)->whereNull('deleted_at')],
            'owner_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:6',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'morning_shift_time' => 'nullable|string|max:50',
            'evening_shift_time' => 'nullable|string|max:50',
            'status' => 'required|in:active,inactive,suspended',
        ]);

        $adminUser = User::withTrashed()
            ->where('dairy_id', $branch->id)
            ->where('role', User::ROLE_DAIRY_ADMIN)
            ->orderBy('id')
            ->first();

        $targetEmail = !empty($validated['email'])
            ? $validated['email']
            : ($adminUser?->email ?: (strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $validated['code'])) . '@smartdairywala.com'));

        $emailConflict = User::whereRaw('LOWER(email) = ?', [strtolower($targetEmail)])
            ->when($adminUser, fn ($q) => $q->where('id', '!=', $adminUser->id))
            ->exists();

        if ($emailConflict) {
            return back()->with('error', "लॉगिन ईमेल '{$targetEmail}' पहले से किसी अन्य खाते में उपयोग हो रहा है।");
        }

        if (!empty($validated['phone'])) {
            $phoneConflict = User::where('phone', $validated['phone'])
                ->when($adminUser, fn ($q) => $q->where('id', '!=', $adminUser->id))
                ->exists();
            if ($phoneConflict) {
                return back()->with('error', "मोबाइल नंबर '{$validated['phone']}' पहले से किसी अन्य खाते में पंजीकृत है।");
            }
        }

        DB::transaction(function () use ($branch, $adminUser, $validated, $targetEmail) {
            $branch->update([
                'name' => $validated['name'],
                'code' => $validated['code'],
                'owner_name' => $validated['owner_name'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $targetEmail,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'pincode' => $validated['pincode'] ?? null,
                'morning_shift_time' => $validated['morning_shift_time'] ?: '06:00 - 09:30',
                'evening_shift_time' => $validated['evening_shift_time'] ?: '17:00 - 20:30',
                'status' => $validated['status'],
            ]);

            $userStatus = $validated['status'] === 'active' ? 'active' : 'blocked';

            if ($adminUser) {
                if ($adminUser->trashed()) {
                    $adminUser->restore();
                }
                $adminUser->name = $validated['owner_name'] ?: ($validated['name'] . ' Admin');
                $adminUser->email = $targetEmail;
                $adminUser->phone = $validated['phone'] ?? $adminUser->phone;
                $adminUser->status = $userStatus;
                if (!empty($validated['password'])) {
                    $adminUser->password = Hash::make($validated['password']);
                }
                $adminUser->save();
            } else {
                $rawPassword = !empty($validated['password']) ? $validated['password'] : 'password123';
                User::create([
                    'name' => $validated['owner_name'] ?: ($validated['name'] . ' Admin'),
                    'email' => $targetEmail,
                    'phone' => $validated['phone'] ?? null,
                    'password' => Hash::make($rawPassword),
                    'role' => User::ROLE_DAIRY_ADMIN,
                    'dairy_id' => $branch->id,
                    'status' => $userStatus,
                ]);
            }
        });

        return redirect()->route('superadmin.branches.index')
            ->with('success', "✅ ब्रांच '{$branch->name}' सफलतापूर्वक अपडेट हो गई!");
    }

    /**
     * Remove a Branch Dairy safely.
     */
    public function destroy(Dairy $branch)
    {
        $this->ensureSuperAdmin();

        if (!$branch->isBranch()) {
            abort(404);
        }

        $branchName = $branch->name;

        DB::transaction(function () use ($branch) {
            if (session('active_dairy_id') == $branch->id) {
                session()->forget([
                    'active_dairy_id',
                    'impersonating_dairy_name',
                    'impersonating_dairy_code',
                    'active_branch_mode',
                    'parent_dairy_switch_from',
                    'parent_dairy_switch_name',
                    'parent_dairy_switch_code',
                ]);
            }

            $branch->code = $branch->code . '_DEL_' . $branch->id . '_' . time();
            $branch->status = 'inactive';
            $branch->save();

            $users = User::where('dairy_id', $branch->id)
                ->where('role', '!=', User::ROLE_SUPER_ADMIN)
                ->get();

            foreach ($users as $u) {
                $u->status = 'blocked';
                $u->email = 'del_' . $u->id . '_' . time() . '_' . $u->email;
                $u->phone = null;
                $u->save();
                $u->delete();
            }

            $branch->delete();
        });

        return redirect()->route('superadmin.branches.index')
            ->with('success', "🗑️ ब्रांच '{$branchName}' हटा दी गई है।");
    }

    /**
     * Super Admin 1-Click Login directly into any Branch.
     */
    public function impersonate(Dairy $branch)
    {
        $this->ensureSuperAdmin();

        if (!$branch->isBranch()) {
            return redirect()->route('superadmin.dairies.impersonate', $branch->id);
        }

        session()->forget([
            'parent_dairy_switch_from',
            'parent_dairy_switch_name',
            'parent_dairy_switch_code',
        ]);

        session([
            'active_dairy_id' => $branch->id,
            'impersonating_dairy_name' => $branch->name,
            'impersonating_dairy_code' => $branch->code,
            'active_branch_mode' => true,
        ]);

        return redirect()->route('dashboard')
            ->with('success', "सफलतापूर्वक ब्रांच '{$branch->name}' ({$branch->code}) में लॉगिन हो चुके हैं।");
    }

    /**
     * Provision an isolated child Dairy record (Branch) + Admin User + Subscription mirror.
     */
    protected function provisionBranchDairy(Dairy $parentDairy, array $data, string $loginEmail, string $rawPassword): Dairy
    {
        return DB::transaction(function () use ($parentDairy, $data, $loginEmail, $rawPassword) {
            $trashedDairy = Dairy::onlyTrashed()->where('code', $data['code'])->first();
            if ($trashedDairy) {
                $trashedDairy->code = $trashedDairy->code . '_DEL_' . $trashedDairy->id . '_' . time();
                $trashedDairy->save();
            }

            $trashedEmailUser = User::onlyTrashed()->whereRaw('LOWER(email) = ?', [strtolower($loginEmail)])->first();
            if ($trashedEmailUser) {
                $trashedEmailUser->email = 'del_' . $trashedEmailUser->id . '_' . time() . '_' . $trashedEmailUser->email;
                $trashedEmailUser->save();
            }

            if (!empty($data['phone'])) {
                $trashedPhoneUser = User::onlyTrashed()->where('phone', $data['phone'])->first();
                if ($trashedPhoneUser) {
                    $trashedPhoneUser->phone = null;
                    $trashedPhoneUser->save();
                }
            }

            $branchDairy = Dairy::create([
                'parent_dairy_id' => $parentDairy->id,
                'name' => $data['name'],
                'code' => $data['code'],
                'owner_name' => $data['owner_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $loginEmail,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? $parentDairy->state,
                'pincode' => $data['pincode'] ?? null,
                'morning_shift_time' => !empty($data['morning_shift_time']) ? $data['morning_shift_time'] : ($parentDairy->morning_shift_time ?: '06:00 - 09:30'),
                'evening_shift_time' => !empty($data['evening_shift_time']) ? $data['evening_shift_time'] : ($parentDairy->evening_shift_time ?: '17:00 - 20:30'),
                'status' => $data['status'] ?? 'active',
                'subscription_end_date' => $parentDairy->subscription_end_date,
            ]);

            $userStatus = ($data['status'] ?? 'active') === 'active' ? 'active' : 'blocked';

            $branchUser = User::create([
                'name' => !empty($data['owner_name']) ? $data['owner_name'] : ($data['name'] . ' Admin'),
                'email' => $loginEmail,
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($rawPassword),
                'role' => User::ROLE_DAIRY_ADMIN,
                'dairy_id' => $branchDairy->id,
                'status' => $userStatus,
            ]);

            // Default internal branch & collection center inside the isolated branch dairy context
            try {
                if (Schema::hasTable('branches')) {
                    $defaultBranch = Branch::withoutGlobalScope('dairy_scope')->create([
                        'dairy_id' => $branchDairy->id,
                        'name' => $branchDairy->name . ' - Main',
                        'code' => $branchDairy->code . '-M1',
                        'phone' => $data['phone'] ?? null,
                        'email' => $loginEmail,
                        'address' => $data['address'] ?? null,
                        'city' => $data['city'] ?? null,
                        'manager_id' => $branchUser->id,
                        'status' => 'active',
                    ]);

                    if (Schema::hasTable('collection_centers')) {
                        CollectionCenter::withoutGlobalScope('dairy_scope')->create([
                            'dairy_id' => $branchDairy->id,
                            'branch_id' => $defaultBranch->id,
                            'name' => $branchDairy->name . ' Center',
                            'code' => $branchDairy->code . '-CC1',
                            'location' => $data['address'] ?? null,
                            'morning_shift_time' => $branchDairy->morning_shift_time ?: '06:00 - 09:30',
                            'evening_shift_time' => $branchDairy->evening_shift_time ?: '17:00 - 20:30',
                            'operator_id' => $branchUser->id,
                            'status' => 'active',
                        ]);
                    }
                }
            } catch (\Throwable $ignored) {
                // Non-fatal if internal branches code collides
            }

            // Mirror Parent Dairy's active subscription so branch immediately has all matching modules
            $parentSub = $parentDairy->activeSubscription();
            if ($parentSub && Schema::hasTable('dairy_subscriptions')) {
                DairySubscription::create([
                    'dairy_id' => $branchDairy->id,
                    'plan_name' => $parentSub->plan_name . ' (Branch)',
                    'modules' => $parentSub->modules,
                    'start_date' => Carbon::today()->toDateString(),
                    'end_date' => $parentSub->end_date ? Carbon::parse($parentSub->end_date)->toDateString() : Carbon::today()->addYear()->toDateString(),
                    'price_per_month' => 0,
                    'total_amount' => 0,
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'notes' => "Inherited from Parent Dairy #{$parentDairy->id} ({$parentDairy->code})",
                ]);
            }

            return $branchDairy;
        });
    }
}
