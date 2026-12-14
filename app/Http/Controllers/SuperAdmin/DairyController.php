<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Dairy;
use App\Models\User;
use App\Models\Farmer;
use App\Models\MilkCollection;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class DairyController extends Controller
{
    /**
     * Display a listing of all dairies with statistics and search filters.
     */
    public function index(Request $request)
    {
        Dairy::ensureMultiDairySetup();

        $search = $request->query('search');
        $status = $request->query('status');

        $query = Dairy::query()
            ->when(Dairy::hasParentColumn(), fn ($q) => $q->whereNull('parent_dairy_id'))
            ->with(['users' => function ($q) {
                $q->where('role', User::ROLE_DAIRY_ADMIN)->orderBy('id');
            }])
            ->withCount(['farmers', 'collections', 'users', 'products', 'branches']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $dairies = $query->orderBy('id', 'asc')->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();

        $totalDairies = Dairy::when(Dairy::hasParentColumn(), fn ($q) => $q->whereNull('parent_dairy_id'))->count();
        $activeDairies = Dairy::when(Dairy::hasParentColumn(), fn ($q) => $q->whereNull('parent_dairy_id'))->where('status', 'active')->count();
        $totalFarmers = Farmer::withoutGlobalScope('dairy_scope')->count();
        $todayMilk = MilkCollection::withoutGlobalScope('dairy_scope')
            ->whereDate('collection_date', Carbon::today())
            ->sum('quantity_liters');

        return view('superadmin.dairies.index', compact(
            'dairies',
            'search',
            'status',
            'totalDairies',
            'activeDairies',
            'totalFarmers',
            'todayMilk'
        ));
    }

    /**
     * Store a newly created dairy and its admin user cleanly.
     */
    public function store(Request $request)
    {
        Dairy::ensureMultiDairySetup();

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $validated = $request->validate([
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
            'code.unique' => 'यह Dairy Code पहले से मौजूद है। कृपया दूसरा कोड दर्ज करें।',
        ]);

        $loginEmail = !empty($validated['email'])
            ? $validated['email']
            : (strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $validated['code'])) . '@smartdairywala.com');

        // Check if an active (non-deleted) user already has this email or phone
        if (User::whereRaw('LOWER(email) = ?', [strtolower($loginEmail)])->exists()) {
            return back()->withInput()->withErrors([
                'email' => "लॉगिन ईमेल '{$loginEmail}' पहले से किसी अन्य खाते में उपयोग हो रहा है। कृपया दूसरा ईमेल दर्ज करें।",
            ]);
        }

        if (!empty($validated['phone']) && User::where('phone', $validated['phone'])->exists()) {
            return back()->withInput()->withErrors([
                'phone' => "मोबाइल नंबर '{$validated['phone']}' पहले से किसी अन्य यूजर खाते में पंजीकृत है।",
            ]);
        }

        $rawPassword = !empty($validated['password']) ? $validated['password'] : 'password123';

        try {
            $result = DB::transaction(function () use ($validated, $loginEmail, $rawPassword) {
                // Free up any soft-deleted dairy holding the same code to prevent DB unique constraint error
                $trashedDairy = Dairy::onlyTrashed()->where('code', $validated['code'])->first();
                if ($trashedDairy) {
                    $trashedDairy->code = $trashedDairy->code . '_DEL_' . $trashedDairy->id . '_' . time();
                    $trashedDairy->save();
                }

                // Free up any soft-deleted user holding the same email or phone
                $trashedEmailUser = User::onlyTrashed()->whereRaw('LOWER(email) = ?', [strtolower($loginEmail)])->first();
                if ($trashedEmailUser) {
                    $trashedEmailUser->email = 'del_' . $trashedEmailUser->id . '_' . time() . '_' . $trashedEmailUser->email;
                    $trashedEmailUser->save();
                }

                if (!empty($validated['phone'])) {
                    $trashedPhoneUser = User::onlyTrashed()->where('phone', $validated['phone'])->first();
                    if ($trashedPhoneUser) {
                        $trashedPhoneUser->phone = null;
                        $trashedPhoneUser->save();
                    }
                }

                $dairy = Dairy::create([
                    'name' => $validated['name'],
                    'code' => $validated['code'],
                    'owner_name' => $validated['owner_name'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'email' => $loginEmail,
                    'address' => $validated['address'] ?? null,
                    'city' => $validated['city'] ?? null,
                    'state' => $validated['state'] ?? null,
                    'pincode' => $validated['pincode'] ?? null,
                    'morning_shift_time' => $validated['morning_shift_time'] ?: '06:00 - 09:30',
                    'evening_shift_time' => $validated['evening_shift_time'] ?: '17:00 - 20:30',
                    'status' => $validated['status'],
                ]);

                $user = User::create([
                    'name' => $validated['owner_name'] ?: ($validated['name'] . ' Admin'),
                    'email' => $loginEmail,
                    'phone' => $validated['phone'] ?? null,
                    'password' => Hash::make($rawPassword),
                    'role' => User::ROLE_DAIRY_ADMIN,
                    'dairy_id' => $dairy->id,
                    'status' => $validated['status'] === 'active' ? 'active' : 'blocked',
                ]);

                // Initialize isolated settings for the newly created dairy
                SystemSetting::ensureScopedSettingsSchema();
                SystemSetting::set('dairy_name', $dairy->name, 'general', $dairy->id);
                SystemSetting::set('owner_name', $user->name, 'general', $dairy->id);
                SystemSetting::set('phone', $validated['phone'] ?? '', 'general', $dairy->id);
                SystemSetting::set('email', $loginEmail, 'general', $dairy->id);
                SystemSetting::set('address', $validated['address'] ?? '', 'general', $dairy->id);

                return [$dairy, $user];
            });

            [$dairy, $user] = $result;

            return redirect()->route('superadmin.dairies.index')
                ->with('success', "✅ डेयरी '{$dairy->name}' ({$dairy->code}) सफलतापूर्वक जुड़ गई! लॉगिन ईमेल: {$user->email} | मोबाइल: " . ($user->phone ?: 'N/A') . " | पासवर्ड: {$rawPassword}");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'डेयरी जोड़ने में समस्या आई: ' . $e->getMessage());
        }
    }

    /**
     * Update the specified dairy and keep its Dairy Admin User in sync.
     */
    public function update(Request $request, Dairy $dairy)
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:50', Rule::unique('dairies', 'code')->ignore($dairy->id)->whereNull('deleted_at')],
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
            'code.unique' => 'यह Dairy Code पहले से दूसरी डेयरी के पास है।',
        ]);

        $adminUser = User::withTrashed()
            ->where('dairy_id', $dairy->id)
            ->where('role', User::ROLE_DAIRY_ADMIN)
            ->orderBy('id')
            ->first();

        $targetEmail = !empty($validated['email'])
            ? $validated['email']
            : ($adminUser?->email ?: (strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $validated['code'])) . '@smartdairywala.com'));

        // Check active email collision against other users
        $emailConflict = User::whereRaw('LOWER(email) = ?', [strtolower($targetEmail)])
            ->when($adminUser, fn ($q) => $q->where('id', '!=', $adminUser->id))
            ->exists();
        if ($emailConflict) {
            return back()->with('error', "ईमेल '{$targetEmail}' पहले से किसी अन्य यूजर के पास पंजीकृत है। कृपया दूसरा ईमेल डालें।");
        }

        // Check active phone collision against other users
        if (!empty($validated['phone'])) {
            $phoneConflict = User::where('phone', $validated['phone'])
                ->when($adminUser, fn ($q) => $q->where('id', '!=', $adminUser->id))
                ->exists();
            if ($phoneConflict) {
                return back()->with('error', "मोबाइल नंबर '{$validated['phone']}' पहले से किसी अन्य यूजर के पास पंजीकृत है।");
            }
        }

        try {
            DB::transaction(function () use ($dairy, $validated, $adminUser, $targetEmail) {
                $trashedDairy = Dairy::onlyTrashed()->where('code', $validated['code'])->where('id', '!=', $dairy->id)->first();
                if ($trashedDairy) {
                    $trashedDairy->code = $trashedDairy->code . '_DEL_' . $trashedDairy->id . '_' . time();
                    $trashedDairy->save();
                }

                $dairy->update([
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

                // Free any soft-deleted user collisions
                $trashedEmailUser = User::onlyTrashed()
                    ->whereRaw('LOWER(email) = ?', [strtolower($targetEmail)])
                    ->when($adminUser, fn ($q) => $q->where('id', '!=', $adminUser->id))
                    ->first();
                if ($trashedEmailUser) {
                    $trashedEmailUser->email = 'del_' . $trashedEmailUser->id . '_' . time() . '_' . $trashedEmailUser->email;
                    $trashedEmailUser->save();
                }

                if (!empty($validated['phone'])) {
                    $trashedPhoneUser = User::onlyTrashed()
                        ->where('phone', $validated['phone'])
                        ->when($adminUser, fn ($q) => $q->where('id', '!=', $adminUser->id))
                        ->first();
                    if ($trashedPhoneUser) {
                        $trashedPhoneUser->phone = null;
                        $trashedPhoneUser->save();
                    }
                }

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
                        'dairy_id' => $dairy->id,
                        'status' => $userStatus,
                    ]);
                }
            });

            if (session('active_dairy_id') == $dairy->id) {
                session([
                    'impersonating_dairy_name' => $dairy->name,
                    'impersonating_dairy_code' => $dairy->code,
                ]);
            }

            return redirect()->route('superadmin.dairies.index')
                ->with('success', "✅ डेयरी '{$dairy->name}' और उसका एडमिन लॉगिन ({$targetEmail}) सफलतापूर्वक अपडेट हो गया!");
        } catch (\Throwable $e) {
            return back()->with('error', 'डेयरी अपडेट करने में समस्या आई: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified dairy cleanly and free up its code/users for reuse.
     */
    public function destroy(Dairy $dairy)
    {
        if ($dairy->id == 1) {
            return redirect()->route('superadmin.dairies.index')
                ->with('error', 'प्राथमिक डेयरी (Dairy #1) को हटाया नहीं जा सकता है!');
        }

        try {
            $dairyName = $dairy->name;

            DB::transaction(function () use ($dairy) {
                if (session('active_dairy_id') == $dairy->id) {
                    session()->forget(['active_dairy_id', 'impersonating_dairy_name', 'impersonating_dairy_code']);
                }

                // Suffix code so deleted dairy doesn't block future dairies with the same code
                $dairy->code = $dairy->code . '_DEL_' . $dairy->id . '_' . time();
                $dairy->status = 'inactive';
                $dairy->save();

                // Soft-delete users belonging to this dairy & free unique email/phone
                $users = User::where('dairy_id', $dairy->id)
                    ->where('role', '!=', User::ROLE_SUPER_ADMIN)
                    ->get();

                foreach ($users as $u) {
                    $u->status = 'blocked';
                    $u->email = 'del_' . $u->id . '_' . time() . '_' . $u->email;
                    $u->phone = null;
                    $u->save();
                    $u->delete();
                }

                $dairy->delete();
            });

            return redirect()->route('superadmin.dairies.index')
                ->with('success', "🗑️ डेयरी '{$dairyName}' सफलतापूर्वक हटा दी गई है।");
        } catch (\Throwable $e) {
            return redirect()->route('superadmin.dairies.index')
                ->with('error', 'डेयरी हटाने में समस्या आई: ' . $e->getMessage());
        }
    }

    /**
     * Super Admin 1-Click Login into a Dairy (Impersonation).
     */
    public function impersonate(Dairy $dairy)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized action. Only Super Admin can login as a dairy.');
        }

        session()->forget([
            'parent_dairy_switch_from',
            'parent_dairy_switch_name',
            'parent_dairy_switch_code',
        ]);

        session([
            'active_dairy_id' => $dairy->id,
            'impersonating_dairy_name' => $dairy->name,
            'impersonating_dairy_code' => $dairy->code,
            'active_branch_mode' => $dairy->isBranch(),
        ]);

        return redirect()->route('dashboard')->with('success', "सफलतापूर्वक '{$dairy->name}' ({$dairy->code}) में लॉगिन हो चुके हैं। अब आप इस डेयरी का पूरा डेटा देख और प्रबंधित कर सकते हैं।");
    }

    /**
     * Exit Dairy view and return to Super Admin portal.
     */
    public function stopImpersonate()
    {
        $dairyName = session('impersonating_dairy_name', 'डेयरी');
        $wasBranch = (bool) session('active_branch_mode', false);
        session()->forget([
            'active_dairy_id',
            'impersonating_dairy_name',
            'impersonating_dairy_code',
            'active_branch_mode',
            'parent_dairy_switch_from',
            'parent_dairy_switch_name',
            'parent_dairy_switch_code',
        ]);

        return redirect()->route($wasBranch ? 'superadmin.branches.index' : 'superadmin.dairies.index')
            ->with('info', "आप '{$dairyName}' से बाहर आ गए हैं और अब वापस सुपर एडमिन मोड में हैं।");
    }
}
