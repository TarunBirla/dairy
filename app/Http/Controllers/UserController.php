<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Dairy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    protected function activeDairyId(): int
    {
        return (int) (Dairy::current()?->id ?? session('active_dairy_id') ?? auth()->user()?->dairy_id ?? 1);
    }

    public function index(Request $request)
    {
        $dairyId = $this->activeDairyId();

        $query = User::where('dairy_id', $dairyId)
            ->whereNotIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_DAIRY_ADMIN, User::ROLE_CUSTOMER, User::ROLE_FARMER])
            ->when(auth()->check(), fn ($q) => $q->where('id', '!=', auth()->id()))
            ->with('branch');

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $users = $query->latest()->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();
        $branches = Branch::where('status', 'active')->get();

        return view('users.index', compact('users', 'branches'));
    }

    public function create()
    {
        $branches = Branch::where('status', 'active')->get();
        return view('users.create', compact('branches'));
    }

    public function store(Request $request)
    {
        $dairyId = $this->activeDairyId();

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $allowedRoles = [
            User::ROLE_DAIRY_ADMIN,
            User::ROLE_BRANCH_MANAGER,
            User::ROLE_COLLECTION_MANAGER,
            User::ROLE_COLLECTION_OPERATOR,
            User::ROLE_ACCOUNTANT,
            User::ROLE_DELIVERY_MANAGER,
            User::ROLE_DELIVERY_BOY,
            User::ROLE_SALES_OPERATOR,
            User::ROLE_INVENTORY_MANAGER,
            User::ROLE_SUPPORT_STAFF,
        ];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', Rule::unique('users', 'phone')->whereNull('deleted_at')],
            'role' => ['required', Rule::in($allowedRoles)],
            'branch_id' => 'nullable|exists:branches,id',
            'password' => 'required|string|min:6',
        ]);

        $validated['dairy_id'] = $dairyId;
        $validated['status'] = 'active';
        $validated['password'] = Hash::make($validated['password']);
        $validated['permissions'] = $validated['role'] === User::ROLE_DAIRY_ADMIN ? null : [];

        $user = User::create($validated);

        AuditLog::log('Created User', 'User', $user->id, ['role' => $user->role, 'dairy_id' => $dairyId]);

        return redirect()->route('staff.index')->with('success', "Staff {$user->name} created for this dairy!");
    }

    public function matrix()
    {
        $matrix = [
            'Dashboard' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'View', 'collection_operator' => 'View', 'accountant' => 'View', 'delivery_manager' => 'View', 'delivery_boy' => 'View', 'customer' => 'View'],
            'Farmers' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'Center', 'collection_operator' => 'View', 'accountant' => 'None', 'delivery_manager' => 'View', 'delivery_boy' => 'None', 'customer' => 'None'],
            'Milk Collection' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'Full', 'collection_operator' => 'Create/Edit', 'accountant' => 'None', 'delivery_manager' => 'View', 'delivery_boy' => 'None', 'customer' => 'None'],
            'Customers' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'Full', 'collection_operator' => 'View', 'accountant' => 'None', 'delivery_manager' => 'View', 'delivery_boy' => 'None', 'customer' => 'Self'],
            'Subscriptions' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'View', 'collection_operator' => 'None', 'accountant' => 'None', 'delivery_manager' => 'View', 'delivery_boy' => 'None', 'customer' => 'Self'],
            'Delivery' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'View', 'collection_operator' => 'None', 'accountant' => 'None', 'delivery_manager' => 'Manage', 'delivery_boy' => 'Execute', 'customer' => 'Self'],
            'POS Counter' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'View', 'collection_operator' => 'None', 'accountant' => 'None', 'delivery_manager' => 'View', 'delivery_boy' => 'None', 'customer' => 'Self'],
            'Inventory' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'Center', 'collection_operator' => 'None', 'accountant' => 'Manage', 'delivery_manager' => 'View', 'delivery_boy' => 'None', 'customer' => 'Limited'],
            'Payments/Accounts' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'View', 'collection_operator' => 'Full', 'accountant' => 'None', 'delivery_manager' => 'Collect', 'delivery_boy' => 'Collect', 'customer' => 'Self'],
            'Reports' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'Center', 'collection_operator' => 'Finance', 'accountant' => 'Inventory', 'delivery_manager' => 'Delivery', 'delivery_boy' => 'Own', 'customer' => 'Own'],
            'Users/Roles' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'Limited', 'collection_operator' => 'None', 'accountant' => 'None', 'delivery_manager' => 'None', 'delivery_boy' => 'None', 'customer' => 'None'],
            'Settings' => ['super_admin' => 'Full', 'dairy_admin' => 'Full', 'branch_manager' => 'Center', 'collection_operator' => 'None', 'accountant' => 'None', 'delivery_manager' => 'None', 'delivery_boy' => 'None', 'customer' => 'Self'],
        ];

        return view('users.matrix', compact('matrix'));
    }
}
