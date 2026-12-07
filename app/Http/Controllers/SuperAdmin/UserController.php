<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Dairy;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Display a listing of all system users across all dairies.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');
        $role = $request->query('role');
        $dairyId = $request->query('dairy_id');
        $status = $request->query('status');

        $query = User::with('dairy')->latest('id');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (!empty($role)) {
            $query->where('role', $role);
        }

        if (!empty($dairyId)) {
            $query->where('dairy_id', $dairyId);
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $users = $query->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();
        $dairies = Dairy::orderBy('name')->get();

        // System-wide statistics
        $totalUsers = User::count();
        $superAdminsCount = User::where('role', User::ROLE_SUPER_ADMIN)->count();
        $dairyAdminsCount = User::where('role', User::ROLE_DAIRY_ADMIN)->count();
        $staffCount = User::whereNotIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_DAIRY_ADMIN, User::ROLE_CUSTOMER, User::ROLE_FARMER])->count();
        $blockedCount = User::where('status', 'blocked')->count();

        return view('superadmin.users.index', compact(
            'users',
            'dairies',
            'search',
            'role',
            'dairyId',
            'status',
            'totalUsers',
            'superAdminsCount',
            'dairyAdminsCount',
            'staffCount',
            'blockedCount'
        ));
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:20', \Illuminate\Validation\Rule::unique('users', 'phone')->whereNull('deleted_at')],
            'role' => 'required|string',
            'dairy_id' => 'nullable|exists:dairies,id',
            'password' => 'required|string|min:6',
            'status' => 'required|in:active,inactive,blocked',
        ]);

        // Free any soft-deleted user holding same email or phone
        $trashedEmailUser = User::onlyTrashed()->whereRaw('LOWER(email) = ?', [$validated['email']])->first();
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

        // If role is super_admin, force dairy_id to null
        if ($validated['role'] === User::ROLE_SUPER_ADMIN) {
            $validated['dairy_id'] = null;
        }

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return redirect()->route('superadmin.users.index')
            ->with('success', "यूज़र '{$user->name}' सफलतापूर्वक बनाया गया!");
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20|unique:users,phone,' . $user->id,
            'role' => 'required|string',
            'dairy_id' => 'nullable|exists:dairies,id',
            'password' => 'nullable|string|min:6',
            'status' => 'required|in:active,inactive,blocked',
        ]);

        if ($validated['role'] === User::ROLE_SUPER_ADMIN) {
            $validated['dairy_id'] = null;
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('superadmin.users.index')
            ->with('success', "यूज़र '{$user->name}' का विवरण सफलतापूर्वक अपडेट किया गया!");
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('superadmin.users.index')
                ->with('error', 'आप अपने खुद के सुपर एडमिन खाते को डिलीट नहीं कर सकते!');
        }

        $name = $user->name;
        $user->status = 'blocked';
        $user->email = 'del_' . $user->id . '_' . time() . '_' . $user->email;
        $user->phone = null;
        $user->save();
        $user->delete();

        return redirect()->route('superadmin.users.index')
            ->with('success', "यूज़र '{$name}' सफलतापूर्वक हटा दिया गया।");
    }
}
