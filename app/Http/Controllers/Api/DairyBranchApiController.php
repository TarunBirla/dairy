<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BranchRequest;
use App\Models\Dairy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class DairyBranchApiController extends Controller
{
    protected function resolveMainDairy(): ?Dairy
    {
        if (!Dairy::hasParentColumn() || !Schema::hasTable('branch_requests')) {
            Dairy::ensureBranchSetup();
        }

        $dairy = Dairy::current();
        if (!$dairy || $dairy->isBranch() || !auth()->user()?->isDairyAdmin()) {
            return null;
        }

        return $dairy;
    }

    /**
     * GET /api/v1/branches
     */
    public function index()
    {
        $mainDairy = $this->resolveMainDairy();
        if (!$mainDairy) {
            return response()->json([
                'success' => false,
                'message' => 'Only Main Dairy Admin can view or manage branches.',
            ], 403);
        }

        $branches = Dairy::where('parent_dairy_id', $mainDairy->id)
            ->with(['users' => function ($q) {
                $q->where('role', User::ROLE_DAIRY_ADMIN)->orderBy('id');
            }])
            ->withCount(['farmers', 'collections'])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function (Dairy $branch) {
                $branchAdmin = $branch->users->first();
                return [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'code' => $branch->code,
                    'owner_name' => $branch->owner_name ?: 'Branch Manager',
                    'email' => $branchAdmin?->email ?: $branch->email,
                    'phone' => $branch->phone ?: $branchAdmin?->phone,
                    'address' => $branch->address,
                    'city' => $branch->city,
                    'state' => $branch->state,
                    'morning_shift_time' => $branch->morning_shift_time ?: '06:00 - 09:30',
                    'evening_shift_time' => $branch->evening_shift_time ?: '17:00 - 20:30',
                    'farmers_count' => (int) $branch->farmers_count,
                    'collections_count' => (int) $branch->collections_count,
                    'status' => $branch->status,
                ];
            })
            ->values();

        $requests = BranchRequest::withoutGlobalScope('dairy_scope')
            ->where('dairy_id', $mainDairy->id)
            ->with('createdBranchDairy')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function (BranchRequest $req) {
                return [
                    'id' => $req->id,
                    'created_at' => $req->created_at?->toDateTimeString(),
                    'created_at_formatted' => $req->created_at?->format('d/m/y') ?? '—',
                    'branch_name' => $req->branch_name,
                    'branch_code' => $req->branch_code,
                    'manager_name' => $req->manager_name,
                    'phone' => $req->phone,
                    'email' => $req->email,
                    'address' => $req->address,
                    'city' => $req->city,
                    'state' => $req->state,
                    'status' => $req->status,
                    'admin_remark' => $req->admin_remark,
                    'notes' => $req->notes,
                    'created_branch_id' => $req->createdBranchDairy?->id,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'main_dairy' => [
                    'id' => $mainDairy->id,
                    'name' => $mainDairy->name,
                    'code' => $mainDairy->code,
                    'state' => $mainDairy->state,
                    'morning_shift_time' => $mainDairy->morning_shift_time ?: '06:00 - 09:30',
                    'evening_shift_time' => $mainDairy->evening_shift_time ?: '17:00 - 20:30',
                ],
                'branches' => $branches,
                'requests' => $requests,
                'counts' => [
                    'total_branches' => $branches->count(),
                    'active_branches' => $branches->where('status', 'active')->count(),
                    'pending_requests' => $requests->where('status', 'pending')->count(),
                ],
            ],
        ]);
    }

    /**
     * POST /api/v1/branches/request
     */
    public function storeRequest(Request $request)
    {
        $mainDairy = $this->resolveMainDairy();
        if (!$mainDairy) {
            return response()->json([
                'success' => false,
                'message' => 'Only Main Dairy Admin can submit branch requests.',
            ], 403);
        }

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

        $dupPending = BranchRequest::withoutGlobalScope('dairy_scope')
            ->where('status', 'pending')
            ->where(function ($q) use ($validated) {
                $q->where('branch_code', $validated['branch_code'])
                    ->orWhereRaw('LOWER(email) = ?', [strtolower($validated['email'])]);
            })
            ->exists();

        if ($dupPending) {
            return response()->json([
                'success' => false,
                'message' => 'इसी Branch Code या Email के लिए एक Request पहले से Pending है।',
            ], 422);
        }

        if (User::whereRaw('LOWER(email) = ?', [strtolower($validated['email'])])->exists()) {
            return response()->json([
                'success' => false,
                'message' => "लॉगिन ईमेल '{$validated['email']}' पहले से किसी खाते में उपयोग हो रहा है। कृपया ब्रांच के लिए अलग ईमेल दर्ज करें।",
            ], 422);
        }

        if (User::where('phone', $validated['phone'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => "मोबाइल नंबर '{$validated['phone']}' पहले से किसी खाते में पंजीकृत है। कृपया ब्रांच के लिए अलग नंबर दर्ज करें।",
            ], 422);
        }

        $branchRequest = BranchRequest::create([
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

        return response()->json([
            'success' => true,
            'message' => "✅ ब्रांच '{$validated['branch_name']}' ({$validated['branch_code']}) की रिक्वेस्ट Super Admin को भेज दी गई है। स्वीकृति के बाद ब्रांच यहाँ दिखने लगेगी।",
            'data' => $branchRequest,
        ], 201);
    }

    /**
     * POST /api/v1/branches/{branch}/impersonate
     */
    public function impersonate(Dairy $branch)
    {
        $mainDairy = $this->resolveMainDairy();
        if (!$mainDairy) {
            return response()->json(['success' => false, 'message' => 'Only Main Dairy Admin can login to branches.'], 403);
        }

        if ((int) $branch->parent_dairy_id !== (int) $mainDairy->id) {
            return response()->json(['success' => false, 'message' => 'आप केवल अपनी डेयरी की शाखा में ही लॉगिन कर सकते हैं।'], 403);
        }

        if ($branch->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => "ब्रांच '{$branch->name}' अभी {$branch->status} है। लॉगिन के लिए Super Admin से इसे Active करवाएं।",
            ], 422);
        }

        $branchAdmin = User::where('dairy_id', $branch->id)
            ->where('role', User::ROLE_DAIRY_ADMIN)
            ->orderBy('id')
            ->first()
            ?? User::where('dairy_id', $branch->id)->orderBy('id')->first();

        if (!$branchAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Branch admin user account not found for this branch.',
            ], 404);
        }

        $token = $branchAdmin->createToken('branch-impersonate')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => "सफलतापूर्वक ब्रांच '{$branch->name}' ({$branch->code}) में लॉगिन हो चुके हैं।",
            'data' => [
                'token' => $token,
                'user' => $branchAdmin->load('dairy'),
                'dairy' => $branch,
            ],
        ]);
    }
}
