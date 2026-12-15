<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Branch;
use App\Models\StaffAttendance;
use App\Models\StaffAdvance;
use App\Models\StaffSalary;
use App\Models\Farmer;
use App\Models\MilkCollection;
use App\Models\MilkSale;
use App\Models\Buyer;
use App\Models\BuyerPayment;
use App\Models\FarmerAdvance;
use App\Models\FarmerInvoice;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\ProductPurchase;
use App\Models\Dealer;
use App\Models\DealerPayment;
use App\Models\CollectionCenter;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Expense;
use App\Models\DeliveryRoute;
use App\Models\SystemSetting;
use App\Models\AuditLog;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use App\Models\Dairy;
use App\Models\DairySubscription;
use App\Models\SubscriptionModule;
use App\Models\SubscriptionPayment;

class AdminReportsApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | STAFF & HR
    |--------------------------------------------------------------------------
    */

    protected function activeDairyId(): int
    {
        return (int) (Dairy::current()?->id ?? Auth::user()?->dairy_id ?? 1);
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

    protected function subscribedPermissionCatalog(?Dairy $dairy): array
    {
        $allModules = config('permissions.modules', []);
        if (!$dairy) {
            return $allModules;
        }
        $filtered = [];
        foreach ($allModules as $modCode => $modMeta) {
            if ($dairy->hasSubscribedModule($modCode)) {
                $filtered[$modCode] = $modMeta;
            }
        }
        return $filtered;
    }

    protected function sanitizePermissions(?array $rawPerms, ?Dairy $dairy): array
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

    public function staffIndex(Request $request)
    {
        $dairyId = $this->activeDairyId();
        $dairy = Dairy::find($dairyId) ?? Dairy::current();

        $baseQuery = User::where('dairy_id', $dairyId)
            ->whereNotIn('role', [
                User::ROLE_SUPER_ADMIN,
                User::ROLE_DAIRY_ADMIN,
                User::ROLE_CUSTOMER,
                User::ROLE_FARMER,
            ])
            ->when(Auth::check(), fn($q) => $q->where('id', '!=', Auth::id()));

        $query = (clone $baseQuery)->with('branch')->latest('id');
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $staff = $query->get();
        $staffIds = (clone $baseQuery)->pluck('id');

        return response()->json([
            'success' => true,
            'data' => $staff,
            'summary' => [
                'total_staff' => $staffIds->count(),
                'today_present' => Schema::hasTable('staff_attendances')
                    ? StaffAttendance::whereIn('user_id', $staffIds)->whereDate('date', Carbon::today())->where('status', 'present')->count()
                    : 0,
                'pending_advances' => Schema::hasTable('staff_advances')
                    ? round((float) StaffAdvance::whereIn('user_id', $staffIds)->where('status', 'pending')->sum('amount'), 2)
                    : 0,
            ],
            'meta' => [
                'dairy' => [
                    'id' => $dairy?->id,
                    'name' => $dairy?->name ?? 'Smart Dairy Wala',
                    'code' => $dairy?->code ?? 'GOPAL-01',
                ],
                'roles' => $this->staffRoles(),
                'branches' => Branch::where('status', 'active')->orderBy('name')->get(['id', 'name']),
                'permission_catalog' => $this->subscribedPermissionCatalog($dairy),
            ],
        ]);
    }

    public function staffStore(Request $request)
    {
        $dairyId = $this->activeDairyId();
        $dairy = Dairy::find($dairyId) ?? Dairy::current();

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $allowedRoles = array_keys($this->staffRoles());
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:20', \Illuminate\Validation\Rule::unique('users', 'phone')->whereNull('deleted_at')],
            'role' => ['required', \Illuminate\Validation\Rule::in($allowedRoles)],
            'branch_id' => 'nullable|exists:branches,id',
            'password' => 'required|string|min:6',
            'status' => 'nullable|in:active,inactive,blocked',
            'permissions' => 'nullable|array',
        ]);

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

        $permissions = $this->sanitizePermissions($request->input('permissions', []), $dairy);

        $staff = User::create([
            'dairy_id' => $dairyId,
            'branch_id' => $validated['branch_id'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'status' => $validated['status'] ?? 'active',
            'password' => Hash::make($validated['password']),
            'permissions' => $permissions,
        ]);

        AuditLog::log('Created Dairy Staff', 'User', $staff->id, [
            'dairy_id' => $dairyId,
            'role' => $staff->role,
            'submodules_count' => count($permissions),
        ]);

        return response()->json(['success' => true, 'message' => "Staff '{$staff->name}' created.", 'data' => $staff->load('branch')], 201);
    }

    public function staffUpdate(Request $request, $id)
    {
        $dairyId = $this->activeDairyId();
        $dairy = Dairy::find($dairyId) ?? Dairy::current();
        $user = User::findOrFail($id);

        if ((int) $user->dairy_id !== $dairyId || $user->isSuperAdmin() || $user->role === User::ROLE_DAIRY_ADMIN || $user->id === Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to edit this user.'], 403);
        }

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $allowedRoles = array_keys($this->staffRoles());
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id)->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:20', \Illuminate\Validation\Rule::unique('users', 'phone')->ignore($user->id)->whereNull('deleted_at')],
            'role' => ['required', \Illuminate\Validation\Rule::in($allowedRoles)],
            'branch_id' => 'nullable|exists:branches,id',
            'password' => 'nullable|string|min:6',
            'status' => 'required|in:active,inactive,blocked',
            'permissions' => 'nullable|array',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->role = $validated['role'];
        $user->branch_id = $validated['branch_id'] ?? null;
        $user->status = $validated['status'];
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->permissions = $this->sanitizePermissions($request->input('permissions', []), $dairy);
        $user->save();

        AuditLog::log('Updated Dairy Staff & Permissions', 'User', $user->id, [
            'dairy_id' => $dairyId,
            'role' => $user->role,
        ]);

        return response()->json(['success' => true, 'message' => "Staff '{$user->name}' updated.", 'data' => $user->load('branch')]);
    }

    public function staffDestroy($id)
    {
        $dairyId = $this->activeDairyId();
        $user = User::findOrFail($id);

        if ((int) $user->dairy_id !== $dairyId || $user->isSuperAdmin() || $user->role === User::ROLE_DAIRY_ADMIN || $user->id === Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to delete this user.'], 403);
        }

        $user->status = 'blocked';
        $user->email = 'del_' . $user->id . '_' . time() . '_' . $user->email;
        $user->phone = null;
        $user->save();
        $user->delete();

        AuditLog::log('Deleted Dairy Staff', 'User', $user->id, ['dairy_id' => $dairyId]);

        return response()->json(['success' => true, 'message' => 'Staff member deleted.']);
    }

    public function staffAttendanceIndex(Request $request)
    {
        $dairyId = $this->activeDairyId();
        $date = $request->get('date', Carbon::today()->format('Y-m-d'));
        $staff = User::where('dairy_id', $dairyId)
            ->whereNotIn('role', [
                User::ROLE_SUPER_ADMIN,
                User::ROLE_DAIRY_ADMIN,
                User::ROLE_CUSTOMER,
                User::ROLE_FARMER,
            ])
            ->when(Auth::check(), fn($q) => $q->where('id', '!=', Auth::id()))
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'phone']);
        $attendances = StaffAttendance::whereDate('date', $date)->get()->keyBy('user_id');

        $rows = $staff->map(fn($u) => [
            'user_id' => $u->id,
            'name' => $u->name,
            'role' => $u->role,
            'phone' => $u->phone,
            'status' => $attendances->get($u->id)->status ?? 'present',
        ])->values();

        return response()->json(['success' => true, 'data' => ['date' => $date, 'attendance' => $rows]]);
    }

    public function staffAttendanceSave(Request $request)
    {
        $dairyId = $this->activeDairyId();
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $statuses = $request->input('status', []);
        $allowedIds = User::where('dairy_id', $dairyId)
            ->whereNotIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_DAIRY_ADMIN, User::ROLE_CUSTOMER, User::ROLE_FARMER])
            ->pluck('id')
            ->toArray();

        foreach ($statuses as $userId => $status) {
            if (!in_array((int) $userId, $allowedIds, true)) {
                continue;
            }
            StaffAttendance::updateOrCreate(
                ['user_id' => $userId, 'date' => $date],
                ['dairy_id' => $dairyId, 'status' => $status]
            );
        }
        AuditLog::log('Updated Staff Attendance', 'StaffAttendance', 0, ['date' => $date, 'dairy_id' => $dairyId]);
        return response()->json(['success' => true, 'message' => "Attendance saved for {$date}."]);
    }

    public function staffAdvancesIndex()
    {
        $dairyId = $this->activeDairyId();
        $staff = User::where('dairy_id', $dairyId)
            ->whereNotIn('role', [
                User::ROLE_SUPER_ADMIN,
                User::ROLE_DAIRY_ADMIN,
                User::ROLE_CUSTOMER,
                User::ROLE_FARMER,
            ])
            ->when(Auth::check(), fn($q) => $q->where('id', '!=', Auth::id()))
            ->orderBy('name')
            ->get(['id', 'name', 'role']);
        $staffIds = $staff->pluck('id');
        $totalApproved = (float) StaffAdvance::whereIn('user_id', $staffIds)->where('status', 'approved')->sum('amount');

        return response()->json([
            'success' => true,
            'data' => StaffAdvance::with('user')->whereIn('user_id', $staffIds)->latest()->paginate(30),
            'summary' => [
                'total_approved' => $totalApproved,
            ],
            'meta' => ['staff' => $staff],
        ]);
    }

    public function staffAdvancesStore(Request $request)
    {
        $dairyId = $this->activeDairyId();
        $validated = $request->validate([
            'user_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('users', 'id')->where(fn($q) => $q->where('dairy_id', $dairyId)->whereNotIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_DAIRY_ADMIN])),
            ],
            'amount' => 'required|numeric|min:10',
            'advance_date' => 'required|date',
            'payment_mode' => 'required|string',
            'reason' => 'nullable|string',
        ]);
        $adv = StaffAdvance::create(array_merge($validated, ['dairy_id' => $dairyId, 'status' => 'approved']));
        AuditLog::log('Created Staff Advance', 'StaffAdvance', $adv->id, ['amount' => $validated['amount'], 'dairy_id' => $dairyId]);
        return response()->json(['success' => true, 'message' => 'Staff advance recorded.', 'data' => $adv->load('user')], 201);
    }

    public function staffSalariesIndex(Request $request)
    {
        $month = $request->get('month', Carbon::today()->format('Y-m'));
        $salaries = StaffSalary::with('user')->where('salary_month', $month)->get();
        return response()->json([
            'success' => true,
            'data' => ['month' => $month, 'salaries' => $salaries],
        ]);
    }

    public function staffSalariesGenerate(Request $request)
    {
        $month = $request->input('month', Carbon::today()->format('Y-m'));
        $staff = User::whereNotIn('role', ['customer', 'farmer'])->get();
        foreach ($staff as $st) {
            $base = 15000;
            $advances = (float) StaffAdvance::where('user_id', $st->id)
                ->where('status', 'approved')
                ->whereBetween('advance_date', [Carbon::parse($month . '-01'), Carbon::parse($month . '-01')->endOfMonth()])
                ->sum('amount');

            StaffSalary::updateOrCreate(
                ['user_id' => $st->id, 'salary_month' => $month],
                [
                    'base_salary' => $base,
                    'present_days' => 28,
                    'advance_deduction' => $advances,
                    'net_payable' => max(0, $base - $advances),
                    'payment_status' => 'paid',
                    'disbursed_at' => Carbon::today(),
                ]
            );
        }
        return response()->json(['success' => true, 'message' => "Salaries generated for {$month}."]);
    }

    /*
    |--------------------------------------------------------------------------
    | REPORTS HUB & UNIFIED REPORT ENDPOINTS
    |--------------------------------------------------------------------------
    */

    public function reportsCatalog()
    {
        return response()->json([
            'success' => true,
            'data' => [
                [
                    'category' => 'COLLECTION REPORTS',
                    'reports' => [
                        ['slug' => 'collections-date-wise', 'title' => 'Date Wise', 'description' => 'Daily morning/evening shift milk collection register'],
                        ['slug' => 'collections-farmer-wise', 'title' => 'Farmer Wise', 'description' => 'Farmer-by-farmer quality, fat, SNF and amount log'],
                        ['slug' => 'collections-farmer-summary', 'title' => 'Farmer Wise Summary', 'description' => 'Aggregated liters & payout totals per farmer'],
                        ['slug' => 'collections-center-summary', 'title' => 'Center Wise Summary', 'description' => 'Center-wise procurement totals and averages'],
                        ['slug' => 'collections-window', 'title' => 'Collection Window Report', 'description' => 'Shift-wise collection window breakdown'],
                    ],
                ],
                [
                    'category' => 'BILL REPORTS',
                    'reports' => [
                        ['slug' => 'bills-date-wise', 'title' => 'Date Wise', 'description' => 'Generated and settled farmer billing cycles'],
                        ['slug' => 'bills-farmer-wise', 'title' => 'Farmer Wise', 'description' => 'Cycle payouts, additions, and deductions'],
                        ['slug' => 'bills-farmer-bills', 'title' => 'Farmer Wise Bills', 'description' => 'Detailed farmer settlement statements'],
                        ['slug' => 'bills-payment-register', 'title' => 'Payment Register', 'description' => 'Paid farmer bills & payment modes'],
                        ['slug' => 'bills-bank-file', 'title' => 'Bank Payment File', 'description' => 'NEFT/IFSC bank payout export list'],
                    ],
                ],
                [
                    'category' => 'CATTLE FEED SALE REPORTS',
                    'reports' => [
                        ['slug' => 'feed-sales-date-wise', 'title' => 'Date Wise', 'description' => 'Farmer cattle feed & product sales'],
                        ['slug' => 'feed-sales-farmer-wise', 'title' => 'Farmer Wise', 'description' => 'Feed sales grouped by farmer'],
                        ['slug' => 'feed-sales-summary', 'title' => 'Sale Summary', 'description' => 'Product-wise cattle feed sale totals'],
                        ['slug' => 'feed-sales-register', 'title' => 'Food Sale Register', 'description' => 'Complete cattle feed sale register'],
                    ],
                ],
                [
                    'category' => 'CATTLE FEED PURCHASE REPORTS',
                    'reports' => [
                        ['slug' => 'feed-stock-summary', 'title' => 'Stock Summary', 'description' => 'Current product inventory and stock valuation'],
                        ['slug' => 'feed-stock-purchase', 'title' => 'Food Stock Purchase Report', 'description' => 'Dealer product inward purchases'],
                        ['slug' => 'feed-dealer-summary', 'title' => 'Dealer Payment Summary', 'description' => 'Purchased, paid, and remaining dealer dues'],
                        ['slug' => 'feed-profit-loss', 'title' => 'Food Wise Profit Loss', 'description' => 'Product purchase vs sale margin'],
                    ],
                ],
                [
                    'category' => 'MILK SALE REPORTS',
                    'badge' => 'Commercial Buyers & Sales',
                    'reports' => [
                        ['slug' => 'milk-sales-date-wise', 'title' => 'Date Wise', 'description' => 'All wholesale buyer milk dispatches & receipts'],
                        ['slug' => 'milk-sales-customer-wise', 'title' => 'Customer Wise', 'description' => 'Summary grouped by buyer/society'],
                        ['slug' => 'milk-sales-bills', 'title' => 'Sale Bill Customer Wise', 'description' => 'Buyer billing summary'],
                        ['slug' => 'milk-sales-khata', 'title' => 'Customer Khata', 'description' => 'Sales vs payments and receivable balances'],
                    ],
                ],
                [
                    'category' => 'ADVANCE REPORTS',
                    'reports' => [
                        ['slug' => 'advances-farmer-wise', 'title' => 'Farmer Wise', 'description' => 'Issued advances, recoveries & outstanding balance'],
                        ['slug' => 'advances-farmer-advance-wise', 'title' => 'Farmer Advance Wise', 'description' => 'Farmer advance register'],
                        ['slug' => 'advances-loan-report', 'title' => 'Loan Report', 'description' => 'Farmer loan & installment tracking'],
                        ['slug' => 'advances-center-summary', 'title' => 'Center Loan Summary', 'description' => 'Center-wise advance totals'],
                        ['slug' => 'advances-farmer-summary', 'title' => 'Farmer Loan Summary', 'description' => 'Farmer-wise advance balance summary'],
                    ],
                ],
                [
                    'category' => 'MASTER REPORTS',
                    'reports' => [
                        ['slug' => 'master-farmer-list', 'title' => 'Farmer List', 'description' => 'Complete farmer directory with bank details'],
                        ['slug' => 'master-buyer-list', 'title' => 'Milk Sale Farmer List', 'description' => 'All registered milk buyers and rate modes'],
                        ['slug' => 'master-dealer-list', 'title' => 'Food Dealer List', 'description' => 'All registered cattle feed dealers'],
                    ],
                ],
                [
                    'category' => 'OTHER REPORTS',
                    'reports' => [
                        ['slug' => 'other-passbook', 'title' => 'Passbook', 'description' => 'Farmer collection & payout passbook'],
                        ['slug' => 'other-milk-sale-purchase', 'title' => 'Milk Sale Purchase Report', 'description' => 'Procurement vs sale volume & revenue'],
                        ['slug' => 'other-milk-profit-loss', 'title' => 'Milk Profit Loss', 'description' => 'Procurement cost vs sale revenue margin'],
                        ['slug' => 'other-dairy-expense', 'title' => 'Dairy Expense', 'description' => 'All operating expenses in date range'],
                        ['slug' => 'other-incentive-calculator', 'title' => 'Incentive Calculator', 'description' => 'Farmer bonus & incentive summary'],
                    ],
                ],
            ],
        ]);
    }

    public function reportData(Request $request, string $slug)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(7)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $shift = $request->get('shift');
        $milkType = $request->get('milk_type');
        $farmerId = $request->get('farmer_id');

        switch ($slug) {
            case 'collections-date-wise':
            case 'collections-farmer-wise':
            case 'collections-window':
            case 'other-passbook':
            case 'other-incentive-calculator':
                $q = MilkCollection::with('farmer')->whereBetween('collection_date', [$startDate, $endDate]);
                if ($shift && $shift !== 'all') $q->where('shift', $shift);
                if ($milkType && $milkType !== 'all') $q->where('milk_type', $milkType);
                if ($farmerId) $q->where('farmer_id', $farmerId);
                $items = $q->latest('collection_date')->limit(200)->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => $slug === 'collections-farmer-wise' ? 'Farmer Wise Collection' : 'Date Wise Collection',
                        'columns' => ['Date', 'Shift', 'Farmer', 'Type', 'Liters', 'FAT%', 'SNF%', 'Rate', 'Net Amount'],
                        'rows' => $items->map(fn($c) => [
                            $c->collection_date ? Carbon::parse($c->collection_date)->format('d/m/y') : '-',
                            ucfirst($c->shift),
                            ($c->farmer->name ?? '-') . ' (' . ($c->farmer->farmer_code ?? '') . ')',
                            ucfirst($c->milk_type),
                            number_format((float) $c->quantity_liters, 2),
                            number_format((float) $c->fat, 1),
                            number_format((float) $c->snf, 1),
                            '₹' . number_format((float) $c->rate, 2),
                            '₹' . number_format((float) $c->net_amount, 2),
                        ]),
                        'summary_cards' => [
                            ['label' => 'Total Liters', 'value' => number_format((float) $items->sum('quantity_liters'), 2) . ' L'],
                            ['label' => 'Avg FAT', 'value' => number_format((float) ($items->avg('fat') ?? 0), 2) . '%'],
                            ['label' => 'Total Payout', 'value' => '₹' . number_format((float) $items->sum('net_amount'), 2)],
                        ],
                    ],
                ]);

            case 'collections-farmer-summary':
                $items = MilkCollection::with('farmer')->whereBetween('collection_date', [$startDate, $endDate])->get()->groupBy('farmer_id');
                $rows = $items->map(function ($grp) {
                    $f = $grp->first()->farmer;
                    return [
                        $f->farmer_code ?? '-',
                        $f->name ?? 'Unknown',
                        $grp->count(),
                        number_format((float) $grp->sum('quantity_liters'), 2),
                        number_format((float) ($grp->avg('fat') ?? 0), 2),
                        '₹' . number_format((float) $grp->sum('net_amount'), 2),
                    ];
                })->values();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Farmer Summary Report',
                        'columns' => ['Code', 'Farmer', 'Entries', 'Total Liters', 'Avg FAT%', 'Total Amount'],
                        'rows' => $rows,
                        'summary_cards' => [
                            ['label' => 'Farmers', 'value' => $rows->count()],
                            ['label' => 'Period', 'value' => "{$startDate} to {$endDate}"],
                        ],
                    ],
                ]);

            case 'collections-center-summary':
                $items = MilkCollection::with('collectionCenter')->whereBetween('collection_date', [$startDate, $endDate])->get()->groupBy('collection_center_id');
                $rows = $items->map(fn($grp) => [
                    $grp->first()->collectionCenter->name ?? 'Main Center',
                    $grp->count(),
                    number_format((float) $grp->sum('quantity_liters'), 2),
                    '₹' . number_format((float) $grp->sum('net_amount'), 2),
                ])->values();
                return response()->json([
                    'success' => true,
                    'data' => ['title' => 'Center Summary', 'columns' => ['Center', 'Entries', 'Liters', 'Net Amount'], 'rows' => $rows, 'summary_cards' => []],
                ]);

            case 'milk-sales-date-wise':
            case 'milk-sales-customer-wise':
            case 'milk-sales-bills':
            case 'milk-sales-khata':
                $sales = MilkSale::with('buyer')->whereBetween('sale_date', [$startDate, $endDate])->latest('sale_date')->limit(200)->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Milk Sales Report',
                        'columns' => ['Date', 'Buyer', 'Shift', 'Type', 'Liters', 'Rate', 'Total', 'Paid', 'Balance'],
                        'rows' => $sales->map(fn($s) => [
                            $s->sale_date ? Carbon::parse($s->sale_date)->format('d/m/y') : '-',
                            $s->buyer->name ?? '-',
                            ucfirst($s->shift),
                            ucfirst($s->milk_type),
                            number_format((float) $s->quantity_liters, 2),
                            '₹' . number_format((float) $s->rate_per_liter, 2),
                            '₹' . number_format((float) $s->total_amount, 2),
                            '₹' . number_format((float) $s->paid_amount, 2),
                            '₹' . number_format((float) $s->balance_amount, 2),
                        ]),
                        'summary_cards' => [
                            ['label' => 'Total Sold', 'value' => number_format((float) $sales->sum('quantity_liters'), 2) . ' L'],
                            ['label' => 'Total Revenue', 'value' => '₹' . number_format((float) $sales->sum('total_amount'), 2)],
                            ['label' => 'Pending', 'value' => '₹' . number_format((float) $sales->sum('balance_amount'), 2)],
                        ],
                    ],
                ]);

            case 'bills-date-wise':
            case 'bills-farmer-wise':
            case 'bills-farmer-bills':
            case 'bills-payment-register':
            case 'bills-bank-file':
                $invs = FarmerInvoice::with('farmer')->whereDate('period_start', '>=', $startDate)->whereDate('period_end', '<=', $endDate)->latest()->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Farmer Bills Report',
                        'columns' => ['Invoice #', 'Farmer', 'Period', 'Qty (L)', 'Milk Amt', 'Deduction', 'Net Pay', 'Status'],
                        'rows' => $invs->map(fn($i) => [
                            $i->invoice_number,
                            $i->farmer->name ?? '-',
                            ($i->period_start ? Carbon::parse($i->period_start)->format('d/m') : '') . ' - ' . ($i->period_end ? Carbon::parse($i->period_end)->format('d/m') : ''),
                            number_format((float) $i->total_quantity, 2),
                            '₹' . number_format((float) $i->milk_amount, 2),
                            '₹' . number_format((float) $i->total_deduction, 2),
                            '₹' . number_format((float) $i->net_payment, 2),
                            strtoupper($i->status),
                        ]),
                        'summary_cards' => [
                            ['label' => 'Total Bills', 'value' => $invs->count()],
                            ['label' => 'Net Payable', 'value' => '₹' . number_format((float) $invs->sum('net_payment'), 2)],
                        ],
                    ],
                ]);

            case 'advances-farmer-wise':
            case 'advances-farmer-advance-wise':
            case 'advances-loan-report':
            case 'advances-center-summary':
            case 'advances-farmer-summary':
                $advs = FarmerAdvance::with('farmer')->latest()->limit(200)->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Farmer Advances Report',
                        'columns' => ['Code', 'Farmer', 'Date', 'Type', 'Amount', 'Recovered', 'Balance', 'Status'],
                        'rows' => $advs->map(fn($a) => [
                            $a->advance_code,
                            $a->farmer->name ?? '-',
                            $a->advance_date ? Carbon::parse($a->advance_date)->format('d/m/y') : '-',
                            ucfirst($a->type ?? 'advance'),
                            '₹' . number_format((float) $a->amount, 2),
                            '₹' . number_format((float) $a->recovered_amount, 2),
                            '₹' . number_format((float) $a->balance_amount, 2),
                            strtoupper($a->status),
                        ]),
                        'summary_cards' => [
                            ['label' => 'Total Issued', 'value' => '₹' . number_format((float) $advs->sum('amount'), 2)],
                            ['label' => 'Outstanding', 'value' => '₹' . number_format((float) $advs->sum('balance_amount'), 2)],
                        ],
                    ],
                ]);

            case 'feed-sales-date-wise':
            case 'feed-sales-farmer-wise':
            case 'feed-sales-summary':
            case 'feed-sales-register':
                $ps = ProductSale::whereBetween('sale_date', [$startDate, $endDate])->latest('sale_date')->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Feed & Product Sales Report',
                        'columns' => ['Sale #', 'Date', 'Farmer', 'Product', 'Qty', 'Total', 'Paid', 'Pending'],
                        'rows' => $ps->map(fn($s) => [
                            $s->sale_number,
                            $s->sale_date,
                            $s->farmer_name,
                            $s->product_name,
                            number_format((float) $s->quantity, 2),
                            '₹' . number_format((float) $s->total_amount, 2),
                            '₹' . number_format((float) $s->paid_amount, 2),
                            '₹' . number_format((float) $s->remaining_amount, 2),
                        ]),
                        'summary_cards' => [['label' => 'Total Sales', 'value' => '₹' . number_format((float) $ps->sum('total_amount'), 2)]],
                    ],
                ]);

            case 'feed-stock-summary':
                $prods = Product::with('category')->orderBy('name')->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Stock Summary Report',
                        'columns' => ['Code', 'Product', 'Category', 'Stock', 'Unit', 'Cost Price', 'Sale Price'],
                        'rows' => $prods->map(fn($p) => [$p->code, $p->name, $p->category->name ?? '-', $p->current_stock, $p->unit, '₹' . number_format((float) $p->cost_price, 2), '₹' . number_format((float) $p->price, 2)]),
                        'summary_cards' => [['label' => 'Products', 'value' => $prods->count()]],
                    ],
                ]);

            case 'feed-stock-purchase':
                $purs = ProductPurchase::whereBetween('purchase_date', [$startDate, $endDate])->latest('purchase_date')->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Purchase Register',
                        'columns' => ['Voucher', 'Date', 'Dealer', 'Product', 'Qty', 'Rate', 'Total', 'Paid', 'Remaining'],
                        'rows' => $purs->map(fn($p) => [$p->purchase_number, $p->purchase_date, $p->dealer_name, $p->product_name, $p->quantity, '₹' . $p->rate, '₹' . $p->total_amount, '₹' . $p->paid_amount, '₹' . $p->remaining_amount]),
                        'summary_cards' => [['label' => 'Total Purchases', 'value' => '₹' . number_format((float) $purs->sum('total_amount'), 2)]],
                    ],
                ]);

            case 'feed-dealer-summary':
            case 'master-dealer-list':
                $dealers = Dealer::all();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Dealer Summary',
                        'columns' => ['Code', 'Dealer', 'Phone', 'Purchased', 'Paid', 'Dues'],
                        'rows' => $dealers->map(fn($d) => [$d->code, $d->name, $d->phone ?? '-', '₹' . number_format($d->total_purchased, 2), '₹' . number_format($d->total_paid, 2), '₹' . number_format($d->dues_amount, 2)]),
                        'summary_cards' => [],
                    ],
                ]);

            case 'master-farmer-list':
                $farmers = Farmer::orderBy('farmer_code')->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Master Farmer Directory',
                        'columns' => ['Code', 'Name', 'Phone', 'Village', 'Animal', 'Bank Account', 'IFSC', 'Status'],
                        'rows' => $farmers->map(fn($f) => [$f->farmer_code, $f->name, $f->phone ?? '-', $f->village ?? '-', ucfirst($f->animal_type ?? 'cow'), $f->account_number ?? '-', $f->ifsc_code ?? '-', strtoupper($f->status)]),
                        'summary_cards' => [['label' => 'Total Farmers', 'value' => $farmers->count()]],
                    ],
                ]);

            case 'master-buyer-list':
                $buyers = Buyer::orderBy('name')->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Master Buyer List',
                        'columns' => ['Code', 'Name', 'Phone', 'Milk Type', 'Balance', 'Status'],
                        'rows' => $buyers->map(fn($b) => [$b->buyer_code, $b->name, $b->phone ?? '-', ucfirst($b->milk_type), '₹' . number_format((float) $b->current_balance, 2), strtoupper($b->status)]),
                        'summary_cards' => [['label' => 'Total Buyers', 'value' => $buyers->count()]],
                    ],
                ]);

            case 'other-milk-profit-loss':
            case 'other-milk-sale-purchase':
            case 'feed-profit-loss':
                $colLiters = (float) MilkCollection::whereBetween('collection_date', [$startDate, $endDate])->sum('quantity_liters');
                $colAmt = (float) MilkCollection::whereBetween('collection_date', [$startDate, $endDate])->sum('net_amount');
                $saleLiters = (float) MilkSale::whereBetween('sale_date', [$startDate, $endDate])->sum('quantity_liters');
                $saleAmt = (float) MilkSale::whereBetween('sale_date', [$startDate, $endDate])->sum('total_amount');
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Milk Purchase vs Sale P&L',
                        'columns' => ['Metric', 'Quantity (Ltr)', 'Amount (₹)'],
                        'rows' => [
                            ['Milk Procured (Inward)', number_format($colLiters, 2), '₹' . number_format($colAmt, 2)],
                            ['Milk Sold (Outward)', number_format($saleLiters, 2), '₹' . number_format($saleAmt, 2)],
                            ['Gross Margin', number_format($saleLiters - $colLiters, 2), '₹' . number_format($saleAmt - $colAmt, 2)],
                        ],
                        'summary_cards' => [
                            ['label' => 'Purchase Cost', 'value' => '₹' . number_format($colAmt, 2)],
                            ['label' => 'Sale Revenue', 'value' => '₹' . number_format($saleAmt, 2)],
                            ['label' => 'Net Margin', 'value' => '₹' . number_format($saleAmt - $colAmt, 2)],
                        ],
                    ],
                ]);

            case 'other-dairy-expense':
            default:
                $exps = Expense::with('category')->whereBetween('expense_date', [$startDate, $endDate])->latest('expense_date')->get();
                return response()->json([
                    'success' => true,
                    'data' => [
                        'title' => 'Dairy Expense Report',
                        'columns' => ['Date', 'Category', 'Vendor', 'Mode', 'Description', 'Amount'],
                        'rows' => $exps->map(fn($e) => [$e->expense_date, $e->category->name ?? '-', $e->vendor_name ?? '-', strtoupper($e->payment_mode), $e->description, '₹' . number_format((float) $e->amount, 2)]),
                        'summary_cards' => [['label' => 'Total Expenses', 'value' => '₹' . number_format((float) $exps->sum('amount'), 2)]],
                    ],
                ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SETTINGS & CENTER INFORMATION
    |--------------------------------------------------------------------------
    */

    public function settingsIndex()
    {
        $settings = SystemSetting::all()->pluck('value', 'key');
        $branches = Branch::orderBy('name')->get(['id', 'name', 'code', 'city', 'phone']);
        return response()->json([
            'success' => true,
            'data' => $settings,
            'meta' => ['branches' => $branches],
        ]);
    }

    public function settingsUpdate(Request $request)
    {
        foreach ($request->except(['_token', '_method']) as $key => $val) {
            SystemSetting::set($key, is_array($val) ? json_encode($val) : $val, 'general');
        }
        return response()->json(['success' => true, 'message' => 'Settings updated successfully.']);
    }

    public function centerInfoIndex()
    {
        $dairy = Dairy::current();
        $dairyId = (int) ($dairy?->id ?? auth()->user()?->dairy_id ?? 1);
        $dairyMeta = is_array($dairy?->settings) ? $dairy->settings : [];
        $activeSub = $dairy?->activeSubscription();

        if (SystemSetting::hasDairyScopeColumn()) {
            $settings = SystemSetting::withoutGlobalScope('dairy_scope')
                ->where('dairy_id', $dairyId)
                ->pluck('value', 'key');
        } else {
            $settings = SystemSetting::all()->pluck('value', 'key');
        }

        $center = CollectionCenter::with('operator')->first();
        $routes = DeliveryRoute::orderBy('name')->get();
        $defaultVehicleRoute = $routes->isNotEmpty() ? $routes->pluck('name')->implode(', ') : '-';

        $centerDetailsRaw = json_decode($settings['center_details'] ?? '{}', true) ?: [];
        $centerDetails = array_merge([
            'unique_id' => $center->code ?? $dairy?->code ?? 'SDW-01',
            'name_mother_tongue' => $dairy?->name ?? 'SmartDairyWala',
            'name_english' => $center->name ?? $dairy?->name ?? 'SmartDairyWala',
            'village' => $dairyMeta['village'] ?? ($dairy?->city ?? '-'),
            'taluka' => $dairyMeta['taluka'] ?? '-',
            'district' => $dairyMeta['district'] ?? ($dairy?->city ?? '-'),
            'state' => $dairyMeta['state'] ?? ($dairy?->state ?? '-'),
            'status' => ucfirst($dairy?->status ?? 'active'),
            'address_mother_tongue' => $dairy?->address ?? '-',
            'address_english' => $dairy?->address ?? '-',
            'chilling_center' => '-',
            'vehicle_route' => $defaultVehicleRoute,
            'block' => '-',
        ], $centerDetailsRaw);
        if (empty($centerDetails['vehicle_route']) || $centerDetails['vehicle_route'] === '-') {
            $centerDetails['vehicle_route'] = $defaultVehicleRoute;
        }

        $billingInfoRaw = json_decode($settings['center_billing_info'] ?? '{}', true) ?: [];
        $billingInfo = array_merge([
            'name' => strtoupper((string) ($dairy?->name ?? 'SMARTDAIRYWALA')),
            'address' => $dairy?->address ?? '-',
            'pincode' => $dairy?->pincode ?? '-',
            'phone' => $dairy?->phone ?? '-',
            'email' => $dairy?->email ?? '-',
            'gstin' => '-',
        ], $billingInfoRaw);

        $subscriptionInfoRaw = json_decode($settings['center_subscription_info'] ?? '{}', true) ?: [];
        $subPeriod = $activeSub
            ? ($activeSub->start_date?->format('d/m/y') . ' To ' . $activeSub->end_date?->format('d/m/y'))
            : '-';
        $subscriptionInfo = array_merge([
            'plan' => $activeSub?->plan_name ?? '7 Days Free Trial',
            'period' => $subPeriod,
            'status' => ucfirst($activeSub?->status ?? 'active'),
        ], $subscriptionInfoRaw);

        $locationInfoRaw = json_decode($settings['center_location_info'] ?? '{}', true) ?: [];
        $locationInfo = array_merge([
            'latitude' => '',
            'longitude' => '',
        ], $locationInfoRaw);

        $centerUsers = User::where('dairy_id', $dairyId)
            ->whereIn('role', [
                User::ROLE_DAIRY_ADMIN,
                User::ROLE_BRANCH_MANAGER,
                User::ROLE_COLLECTION_MANAGER,
                User::ROLE_COLLECTION_OPERATOR,
            ])
            ->get(['id', 'name', 'email', 'phone', 'role', 'status']);
        if ($centerUsers->isEmpty()) {
            $centerUsers = User::where('dairy_id', $dairyId)
                ->whereNotIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_CUSTOMER, User::ROLE_FARMER])
                ->take(10)
                ->get(['id', 'name', 'email', 'phone', 'role', 'status']);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'settings' => $settings,
                'center' => $center,
                'center_details' => $centerDetails,
                'billing_info' => $billingInfo,
                'subscription_info' => $subscriptionInfo,
                'location_info' => $locationInfo,
                'default_vehicle_route' => $defaultVehicleRoute,
                'print_setting' => json_decode($settings['collection_print_settings'] ?? '{}', true) ?: new \stdClass(),
                'bonus_penalty' => json_decode($settings['bonus_penalty_settings'] ?? '{}', true) ?: new \stdClass(),
                'invoice_print_setting' => json_decode($settings['invoice_print_settings'] ?? '{}', true) ?: new \stdClass(),
                'payment_register_setting' => json_decode($settings['payment_register_print_settings'] ?? '{}', true) ?: new \stdClass(),
                'addition_types' => \App\Services\CenterAdditionDeductionService::getAdditionTypes(),
                'deduction_types' => \App\Services\CenterAdditionDeductionService::getDeductionTypes(),
                'routes' => $routes,
                'center_users' => $centerUsers,
            ],
        ]);
    }

    public function centerInfoSave(Request $request)
    {
        $dairyId = (int) (Dairy::current()?->id ?? auth()->user()?->dairy_id ?? 1);
        $settingKey = $request->input('setting_key');
        if ($settingKey) {
            if ($request->has('setting_value')) {
                $val = $request->input('setting_value');
                SystemSetting::set($settingKey, is_array($val) ? json_encode($val) : $val, 'collection_setting', $dairyId);
            } else {
                $data = $request->except(['_token', 'setting_key']);
                SystemSetting::set($settingKey, json_encode($data), 'collection_setting', $dairyId);
                if ($settingKey === 'center_details' && !empty($data['vehicle_route']) && trim($data['vehicle_route']) !== '-') {
                    $rName = trim($data['vehicle_route']);
                    if (!DeliveryRoute::where('name', $rName)->exists()) {
                        DeliveryRoute::create([
                            'dairy_id' => $dairyId,
                            'name' => $rName,
                            'code' => 'RT-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $rName), 0, 4)) . rand(10, 99),
                            'area_name' => $data['address_english'] ?? 'Center Route',
                            'status' => 'active',
                        ]);
                    }
                }
            }
        } else {
            foreach ($request->except(['_token']) as $key => $val) {
                SystemSetting::set($key, is_array($val) ? json_encode($val) : $val, 'collection_setting', $dairyId);
            }
        }
        try {
            AuditLog::log('Updated Center Settings', 'SystemSetting');
        } catch (\Throwable $e) {
        }
        return response()->json(['success' => true, 'message' => 'Setting updated successfully!']);
    }

    public function centerInfoAddUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'mobile' => 'required|string|max:20',
            'role' => 'required|string',
            'email' => 'nullable|email',
            'password' => 'nullable|string|min:4',
        ]);

        $dairyId = (int) (Dairy::current()?->id ?? auth()->user()?->dairy_id ?? 1);
        $user = User::create([
            'dairy_id' => $dairyId,
            'name' => $validated['name'],
            'phone' => $validated['mobile'],
            'email' => !empty($validated['email'])
                ? $validated['email']
                : strtolower(preg_replace('/\s+/', '', $validated['name'])) . rand(100, 999) . '@dairy.local',
            'role' => $validated['role'],
            'password' => Hash::make(!empty($validated['password']) ? $validated['password'] : '123456'),
            'status' => 'active',
        ]);

        try {
            AuditLog::log("Added Center User: {$user->name}", 'User', $user->id);
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Center user added successfully!',
            'data' => $user,
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | USERS, AUDIT LOGS, SUPPORT & SMS
    |--------------------------------------------------------------------------
    */

    public function usersIndex(Request $request)
    {
        $query = User::with('branch')->latest();
        if ($request->filled('role')) $query->where('role', $request->role);
        return response()->json([
            'success' => true,
            'data' => $query->paginate(30),
            'meta' => ['branches' => Branch::all()],
        ]);
    }

    public function usersStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|string',
            'branch_id' => 'nullable|exists:branches,id',
            'password' => 'required|string|min:6',
        ]);
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'branch_id' => $validated['branch_id'] ?? null,
            'dairy_id' => Auth::user()?->dairy_id,
            'password' => Hash::make($validated['password']),
            'status' => 'active',
        ]);
        return response()->json(['success' => true, 'message' => "User {$user->name} created.", 'data' => $user], 201);
    }

    public function auditLogsIndex()
    {
        return response()->json([
            'success' => true,
            'data' => AuditLog::with('user')->latest()->paginate(40),
        ]);
    }

    public function supportIndex()
    {
        return response()->json([
            'success' => true,
            'data' => SupportTicket::with(['customer', 'assignee'])->latest()->paginate(30),
            'meta' => ['customers' => Customer::orderBy('name')->get(['id', 'name', 'customer_code'])],
        ]);
    }

    public function supportStore(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'category' => 'required|in:delivery,billing,milk_quality,product,general',
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:low,medium,high,urgent',
        ]);
        $ticket = SupportTicket::create(array_merge($validated, [
            'ticket_number' => 'TCK-' . date('Ym') . '-' . sprintf('%03d', (SupportTicket::max('id') ?? 0) + 1),
            'status' => 'open',
        ]));
        return response()->json(['success' => true, 'message' => "Ticket {$ticket->ticket_number} created.", 'data' => $ticket], 201);
    }

    public function supportShow($id)
    {
        $ticket = SupportTicket::with(['customer', 'replies.user', 'assignee'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $ticket]);
    }

    public function supportReply(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $validated = $request->validate(['message' => 'required|string', 'status' => 'nullable|in:open,in_progress,resolved,closed']);
        TicketReply::create(['support_ticket_id' => $ticket->id, 'user_id' => Auth::id(), 'message' => $validated['message']]);
        if (!empty($validated['status'])) $ticket->update(['status' => $validated['status']]);
        return response()->json(['success' => true, 'message' => 'Reply sent.', 'data' => $ticket->fresh(['replies.user'])]);
    }

    public function smsIndex()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'groups' => CustomerGroup::withCount('customers')->get(),
                'total_customers' => Customer::where('status', 'active')->count(),
            ],
        ]);
    }

    public function smsSend(Request $request)
    {
        $validated = $request->validate([
            'recipient_type' => 'required|in:all,group,individual',
            'group_id' => 'nullable|exists:customer_groups,id',
            'phone' => 'nullable|string',
            'template_type' => 'required|string',
            'message' => 'required|string|max:500',
        ]);
        $count = 1;
        if ($validated['recipient_type'] === 'all') $count = Customer::where('status', 'active')->count();
        elseif ($validated['recipient_type'] === 'group' && !empty($validated['group_id'])) {
            $count = CustomerGroup::find($validated['group_id'])?->customers()->count() ?? 0;
        }
        AuditLog::log("Sent SMS Broadcast (API): {$validated['template_type']}", 'SMS', 0, ['count' => $count]);
        return response()->json(['success' => true, 'message' => "SMS broadcast queued for {$count} recipient(s)."]);
    }

    /*
    |--------------------------------------------------------------------------
    | SUPER ADMIN PORTAL
    |--------------------------------------------------------------------------
    */

    private function authorizeSuperAdmin()
    {
        if (!Auth::user() || !Auth::user()->isSuperAdmin()) {
            abort(response()->json(['success' => false, 'message' => 'Super Admin access required.'], 403));
        }
    }

    public function saDairiesIndex(Request $request)
    {
        $this->authorizeSuperAdmin();
        DairySubscription::ensureTablesAndSeed();

        $query = Dairy::withCount(['farmers', 'users'])->with(['subscriptions' => fn($q) => $q->where('status', 'active')->latest('id')]);
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")->orWhere('owner_name', 'like', "%{$s}%"));
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest('id')->paginate(30),
            'summary' => [
                'total_dairies' => Dairy::count(),
                'active_dairies' => Dairy::where('status', 'active')->count(),
                'total_farmers' => Farmer::withoutGlobalScopes()->count(),
            ],
        ]);
    }

    public function saDairiesStore(Request $request)
    {
        $this->authorizeSuperAdmin();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:dairies,code',
            'owner_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:6',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'status' => 'nullable|in:active,inactive,suspended',
        ]);

        $dairy = Dairy::create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'owner_name' => $validated['owner_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'status' => $validated['status'] ?? 'active',
        ]);

        $loginEmail = !empty($validated['email']) ? $validated['email'] : (strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $validated['code'])) . '@smartdairywala.com');
        if (!User::where('email', $loginEmail)->exists()) {
            User::create([
                'name' => $validated['owner_name'] ?: ($validated['name'] . ' Admin'),
                'email' => $loginEmail,
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($request->input('password', 'password123')),
                'role' => User::ROLE_DAIRY_ADMIN,
                'dairy_id' => $dairy->id,
                'status' => 'active',
            ]);
        }

        return response()->json(['success' => true, 'message' => "Dairy '{$dairy->name}' created.", 'data' => $dairy], 201);
    }

    public function saDairiesUpdate(Request $request, $id)
    {
        $this->authorizeSuperAdmin();
        $dairy = Dairy::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => "required|string|max:50|unique:dairies,code,{$dairy->id}",
            'owner_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'status' => 'nullable|in:active,inactive,suspended',
        ]);
        $dairy->update($validated);
        return response()->json(['success' => true, 'message' => "Dairy '{$dairy->name}' updated.", 'data' => $dairy->fresh()]);
    }

    public function saDairiesDestroy($id)
    {
        $this->authorizeSuperAdmin();
        $dairy = Dairy::findOrFail($id);
        $dairy->delete();
        return response()->json(['success' => true, 'message' => 'Dairy deleted.']);
    }

    public function saUsersIndex(Request $request)
    {
        $this->authorizeSuperAdmin();
        $query = User::with('dairy')->latest('id');
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
        }
        return response()->json([
            'success' => true,
            'data' => $query->paginate(30),
            'meta' => ['dairies' => Dairy::orderBy('name')->get(['id', 'name', 'code'])],
        ]);
    }

    public function saUsersStore(Request $request)
    {
        $this->authorizeSuperAdmin();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20|unique:users,phone',
            'role' => 'required|string',
            'dairy_id' => 'nullable|exists:dairies,id',
            'password' => 'required|string|min:6',
            'status' => 'nullable|in:active,inactive,blocked',
        ]);
        if ($validated['role'] === User::ROLE_SUPER_ADMIN) $validated['dairy_id'] = null;
        $validated['password'] = Hash::make($validated['password']);
        $validated['status'] = $validated['status'] ?? 'active';
        $user = User::create($validated);
        return response()->json(['success' => true, 'message' => "User '{$user->name}' created.", 'data' => $user->load('dairy')], 201);
    }

    public function saUsersUpdate(Request $request, $id)
    {
        $this->authorizeSuperAdmin();
        $user = User::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => "required|email|unique:users,email,{$user->id}",
            'phone' => "nullable|string|max:20|unique:users,phone,{$user->id}",
            'role' => 'required|string',
            'dairy_id' => 'nullable|exists:dairies,id',
            'status' => 'nullable|in:active,inactive,blocked',
            'password' => 'nullable|string|min:6',
        ]);
        if (!empty($validated['password'])) $validated['password'] = Hash::make($validated['password']);
        else unset($validated['password']);
        if ($validated['role'] === User::ROLE_SUPER_ADMIN) $validated['dairy_id'] = null;
        $user->update($validated);
        return response()->json(['success' => true, 'message' => "User '{$user->name}' updated.", 'data' => $user->fresh('dairy')]);
    }

    public function saUsersDestroy($id)
    {
        $this->authorizeSuperAdmin();
        User::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'User deleted.']);
    }

    public function saSubscriptionsIndex()
    {
        $this->authorizeSuperAdmin();
        DairySubscription::ensureTablesAndSeed();

        return response()->json([
            'success' => true,
            'data' => [
                'dairies' => Dairy::with(['subscriptions' => fn($q) => $q->latest('id')])->orderBy('name')->get(),
                'modules' => SubscriptionModule::orderBy('sort_order')->get(),
            ],
        ]);
    }

    public function saSubscriptionsAssign(Request $request, $dairyId)
    {
        $this->authorizeSuperAdmin();
        $dairy = Dairy::findOrFail($dairyId);
        $validated = $request->validate([
            'plan_name' => 'required|string|max:255',
            'modules' => 'required|array|min:1',
            'modules.*' => 'string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|in:paid,pending,partial',
        ]);

        DairySubscription::where('dairy_id', $dairy->id)->update(['status' => 'inactive']);
        $monthly = SubscriptionModule::whereIn('code', $validated['modules'])->sum('monthly_price');
        $sub = DairySubscription::create([
            'dairy_id' => $dairy->id,
            'plan_name' => $validated['plan_name'],
            'modules' => $validated['modules'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'price_per_month' => $monthly,
            'total_amount' => $validated['total_amount'] ?? $monthly,
            'payment_status' => $validated['payment_status'],
            'status' => 'active',
        ]);
        $dairy->update(['subscription_end_date' => $validated['end_date']]);

        return response()->json(['success' => true, 'message' => "Plan assigned to {$dairy->name}.", 'data' => $sub], 201);
    }

    public function saSubscriptionsUpdatePrice(Request $request, $moduleId)
    {
        $this->authorizeSuperAdmin();
        $mod = SubscriptionModule::findOrFail($moduleId);
        $validated = $request->validate(['monthly_price' => 'required|numeric|min:0']);
        $mod->update(['monthly_price' => $validated['monthly_price']]);
        return response()->json(['success' => true, 'message' => "Module '{$mod->name}' price updated.", 'data' => $mod]);
    }

    public function saPaymentsIndex()
    {
        $this->authorizeSuperAdmin();
        DairySubscription::ensureTablesAndSeed();

        return response()->json([
            'success' => true,
            'data' => SubscriptionPayment::with(['dairy', 'subscription', 'receiver'])->latest('payment_date')->paginate(30),
            'summary' => [
                'total_collected' => round((float) SubscriptionPayment::where('status', 'completed')->sum('amount'), 2),
                'this_month' => round((float) SubscriptionPayment::where('status', 'completed')->whereMonth('payment_date', now()->month)->sum('amount'), 2),
            ],
            'meta' => ['dairies' => Dairy::orderBy('name')->get(['id', 'name', 'code'])],
        ]);
    }

    public function saPaymentsStore(Request $request)
    {
        $this->authorizeSuperAdmin();
        $validated = $request->validate([
            'dairy_id' => 'required|exists:dairies,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:cash,upi,bank_transfer,cheque,online',
            'transaction_id' => 'nullable|string|max:100',
            'status' => 'required|in:completed,pending,failed',
            'notes' => 'nullable|string',
        ]);
        $sub = DairySubscription::where('dairy_id', $validated['dairy_id'])->latest('id')->first();
        $payment = SubscriptionPayment::create(array_merge($validated, [
            'dairy_subscription_id' => $sub?->id,
            'payment_number' => 'PAY-' . date('Ymd') . '-' . rand(1000, 9999),
            'received_by' => Auth::id(),
        ]));
        return response()->json(['success' => true, 'message' => 'Subscription payment recorded.', 'data' => $payment->load('dairy')], 201);
    }

    public function saPaymentsDestroy($id)
    {
        $this->authorizeSuperAdmin();
        SubscriptionPayment::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Subscription payment deleted.']);
    }
}
