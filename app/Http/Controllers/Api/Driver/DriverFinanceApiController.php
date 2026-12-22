<?php

namespace App\Http\Controllers\Api\Driver;

use App\Models\AuditLog;
use App\Models\DailyDelivery;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\StaffAdvance;
use App\Models\VehicleAdvance;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DriverFinanceApiController extends BaseDriverApiController
{
    public function cashSummary(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);
        $scope = $this->resolveDriverScope($user, $driver);

        $date = $request->get('date', Carbon::today()->format('Y-m-d'));
        $month = Carbon::parse($date);

        $baseQuery = DailyDelivery::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
            });

        $todayCash = (float) (clone $baseQuery)->whereDate('delivery_date', $date)->sum('cash_collected');
        $monthCash = (float) (clone $baseQuery)
            ->whereMonth('delivery_date', $month->month)
            ->whereYear('delivery_date', $month->year)
            ->sum('cash_collected');

        $recentCollections = (clone $baseQuery)
            ->with('customer:id,name,customer_code')
            ->where('cash_collected', '>', 0)
            ->orderByDesc('delivery_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get(['id', 'customer_id', 'delivery_date', 'shift', 'cash_collected', 'delivered_at']);

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'today_cash' => round($todayCash, 2),
                'month_cash' => round($monthCash, 2),
                'recent_collections' => $recentCollections,
            ],
        ]);
    }

    public function advances(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);

        $vehicleAdvances = collect();
        if ($driver) {
            $vehicleAdvances = VehicleAdvance::withoutGlobalScope('dairy_scope')
                ->with(['vehicle:id,vehicle_number', 'repayments'])
                ->where('driver_id', $driver->id)
                ->latest('advance_date')
                ->get();
        }

        $staffAdvances = StaffAdvance::withoutGlobalScope('dairy_scope')
            ->where('user_id', $user->id)
            ->latest('advance_date')
            ->get();

        $totalBalance = (float) $vehicleAdvances->sum('balance_amount') + (float) $staffAdvances->where('status', '!=', 'settled')->sum('amount');

        return response()->json([
            'success' => true,
            'data' => [
                'total_pending_balance' => round($totalBalance, 2),
                'vehicle_advances' => $vehicleAdvances,
                'staff_advances' => $staffAdvances,
            ],
        ]);
    }

    public function expenses(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);

        $expenses = Expense::withoutGlobalScope('dairy_scope')
            ->with('category:id,name')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where('recorded_by', $user->id)
            ->latest('expense_date')
            ->latest('id')
            ->paginate((int) $request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $expenses,
            'meta' => [
                'categories' => ExpenseCategory::orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function storeExpense(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);

        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:1',
            'expense_date' => 'nullable|date',
            'payment_mode' => 'required|in:cash,upi,bank_transfer',
            'vendor_name' => 'nullable|string|max:150',
            'description' => 'required|string|max:500',
        ]);

        $expense = Expense::create([
            'dairy_id' => $user->dairy_id,
            'branch_id' => $user->branch_id,
            'expense_category_id' => $validated['expense_category_id'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'] ?? Carbon::today()->format('Y-m-d'),
            'payment_mode' => $validated['payment_mode'],
            'vendor_name' => $validated['vendor_name'] ?? null,
            'description' => $validated['description'],
            'recorded_by' => $user->id,
            'status' => 'pending',
        ]);

        AuditLog::log('Driver Submitted Expense (App)', 'Expense', $expense->id);

        return response()->json([
            'success' => true,
            'message' => 'Expense submitted for approval.',
            'data' => $expense->load('category:id,name'),
        ], 201);
    }
}
