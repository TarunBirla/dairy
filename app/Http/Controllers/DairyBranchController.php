<?php

namespace App\Http\Controllers;

use App\Models\BranchRequest;
use App\Models\Dairy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class DairyBranchController extends Controller
{
    /**
     * Ensure current context is a Main Dairy (branches cannot see or manage sub-branches).
     */
    protected function resolveMainDairyOrAbort(): Dairy
    {
        if (!Dairy::hasParentColumn() || !Schema::hasTable('branch_requests')) {
            Dairy::ensureBranchSetup();
        }

        $dairy = Dairy::current();
        if (!$dairy) {
            abort(403, 'Active dairy context not found.');
        }

        if ($dairy->isBranch()) {
            abort(403, 'Branch खाते के अंदर Branches विकल्प उपलब्ध नहीं है।');
        }

        if (!auth()->user()->isDairyAdmin()) {
            abort(403, 'Only Dairy Admin can manage or login to branches.');
        }

        return $dairy;
    }

    /**
     * Dairy Branch List & Branch Request Page (for Main Dairy only).
     */
    public function index()
    {
        $mainDairy = $this->resolveMainDairyOrAbort();

        $branches = Dairy::where('parent_dairy_id', $mainDairy->id)
            ->with(['users' => function ($q) {
                $q->where('role', User::ROLE_DAIRY_ADMIN)->orderBy('id');
            }])
            ->withCount(['farmers', 'collections'])
            ->orderBy('id', 'desc')
            ->get();

        $requests = BranchRequest::withoutGlobalScope('dairy_scope')
            ->where('dairy_id', $mainDairy->id)
            ->with('createdBranchDairy')
            ->orderBy('id', 'desc')
            ->get();

        $pendingCount = $requests->where('status', 'pending')->count();
        $activeBranchesCount = $branches->where('status', 'active')->count();

        return view('branches.index', compact(
            'mainDairy',
            'branches',
            'requests',
            'pendingCount',
            'activeBranchesCount'
        ));
    }

    /**
     * Submit a new Branch Request to Super Admin.
     */
    public function storeRequest(Request $request)
    {
        $mainDairy = $this->resolveMainDairyOrAbort();

        $request->merge([
            'branch_code' => strtoupper(trim((string) $request->input('branch_code'))),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $validated = $request->validate([
            'branch_name' => 'required|string|max:255',
            'branch_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('dairies', 'code')->whereNull('deleted_at'),
            ],
            'manager_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'password' => 'nullable|string|min:6|max:100',
            'address' => 'required|string|max:1000',
            'city' => 'required|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'morning_shift_time' => 'nullable|string|max:50',
            'evening_shift_time' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:1000',
        ], [
            'branch_code.unique' => 'यह Branch Code पहले से मौजूद है। कृपया दूसरा कोड दर्ज करें।',
        ]);

        // Prevent duplicate pending request with the same code or email
        $dupPending = BranchRequest::withoutGlobalScope('dairy_scope')
            ->where('status', 'pending')
            ->where(function ($q) use ($validated) {
                $q->where('branch_code', $validated['branch_code'])
                  ->orWhereRaw('LOWER(email) = ?', [strtolower($validated['email'])]);
            })
            ->exists();

        if ($dupPending) {
            return back()->withInput()->withErrors([
                'branch_code' => 'इसी Branch Code या Email के लिए एक Request पहले से Pending है।',
            ]);
        }

        if (User::whereRaw('LOWER(email) = ?', [strtolower($validated['email'])])->exists()) {
            return back()->withInput()->withErrors([
                'email' => "लॉगिन ईमेल '{$validated['email']}' पहले से किसी खाते में उपयोग हो रहा है। कृपया ब्रांच के लिए अलग ईमेल दर्ज करें।",
            ]);
        }

        if (User::where('phone', $validated['phone'])->exists()) {
            return back()->withInput()->withErrors([
                'phone' => "मोबाइल नंबर '{$validated['phone']}' पहले से किसी खाते में पंजीकृत है। कृपया ब्रांच के लिए अलग नंबर दर्ज करें।",
            ]);
        }

        BranchRequest::create([
            'dairy_id' => $mainDairy->id,
            'requested_by' => auth()->id(),
            'branch_name' => $validated['branch_name'],
            'branch_code' => $validated['branch_code'],
            'manager_name' => $validated['manager_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'password_encrypted' => !empty($validated['password']) ? Crypt::encryptString($validated['password']) : null,
            'address' => $validated['address'],
            'city' => $validated['city'],
            'state' => $validated['state'] ?? $mainDairy->state,
            'pincode' => $validated['pincode'] ?? null,
            'morning_shift_time' => $validated['morning_shift_time'] ?: ($mainDairy->morning_shift_time ?: '06:00 - 09:30'),
            'evening_shift_time' => $validated['evening_shift_time'] ?: ($mainDairy->evening_shift_time ?: '17:00 - 20:30'),
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('branches.index')
            ->with('success', "✅ ब्रांच '{$validated['branch_name']}' ({$validated['branch_code']}) की रिक्वेस्ट Super Admin को भेज दी गई है। स्वीकृति के बाद ब्रांच यहाँ दिखने लगेगी।");
    }

    /**
     * 1-Click Login into own Branch from Main Dairy's Branch List.
     */
    public function impersonateBranch(Dairy $branch)
    {
        $mainDairy = $this->resolveMainDairyOrAbort();

        if ((int) $branch->parent_dairy_id !== (int) $mainDairy->id) {
            abort(403, 'आप केवल अपनी डेयरी की शाखा में ही लॉगिन कर सकते हैं।');
        }

        if ($branch->status !== 'active') {
            return redirect()->route('branches.index')
                ->with('error', "ब्रांच '{$branch->name}' अभी {$branch->status} है। लॉगिन के लिए Super Admin से इसे Active करवाएं।");
        }

        session([
            'parent_dairy_switch_from' => $mainDairy->id,
            'parent_dairy_switch_name' => $mainDairy->name,
            'parent_dairy_switch_code' => $mainDairy->code,
            'active_dairy_id' => $branch->id,
            'impersonating_dairy_name' => $branch->name,
            'impersonating_dairy_code' => $branch->code,
            'active_branch_mode' => true,
        ]);

        return redirect()->route('dashboard')
            ->with('success', "सफलतापूर्वक ब्रांच '{$branch->name}' ({$branch->code}) में लॉगिन हो चुके हैं। इस ब्रांच का पूरा डेटा मुख्य डेयरी से अलग है।");
    }

    /**
     * Exit Branch Mode and return to Main Dairy.
     */
    public function stopBranchImpersonate()
    {
        $parentId = session('parent_dairy_switch_from');
        if (!$parentId) {
            if (auth()->check() && auth()->user()->isSuperAdmin()) {
                return redirect()->route('superadmin.branches.index');
            }
            return redirect()->route('dashboard');
        }

        $parentDairy = Dairy::find($parentId);
        $branchName = session('impersonating_dairy_name', 'Branch');

        session()->forget([
            'parent_dairy_switch_from',
            'parent_dairy_switch_name',
            'parent_dairy_switch_code',
            'active_branch_mode',
        ]);

        if ($parentDairy) {
            session([
                'active_dairy_id' => $parentDairy->id,
                'impersonating_dairy_name' => $parentDairy->name,
                'impersonating_dairy_code' => $parentDairy->code,
            ]);
        } else {
            session()->forget(['active_dairy_id', 'impersonating_dairy_name', 'impersonating_dairy_code']);
        }

        return redirect()->route('branches.index')
            ->with('info', "आप ब्रांच '{$branchName}' से बाहर आ गए हैं और वापस मुख्य डेयरी में हैं।");
    }
}
