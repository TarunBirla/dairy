<?php

namespace App\Http\Controllers\Api\Driver;

use App\Models\AuditLog;
use App\Models\BottleTracking;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\DailyDelivery;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriverDeliveryApiController extends BaseDriverApiController
{
    public function board(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);
        $scope = $this->resolveDriverScope($user, $driver);

        $date = $request->get('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->get('shift', (date('H') >= 14) ? 'evening' : 'morning');
        $carbonDate = Carbon::parse($date);

        $query = DailyDelivery::withoutGlobalScope('dairy_scope')
            ->with(['customer.vacations', 'customer.addresses', 'customer.bottleTracking', 'product', 'route'])
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->whereDate('delivery_date', $date)
            ->where('shift', $shift)
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
            });

        if ($request->filled('route_id')) {
            $query->where('route_id', (int) $request->route_id);
        }

        $deliveries = $query->get()->sortBy(fn ($d) => $d->customer->delivery_sequence ?? 999999);

        $customersData = [];
        foreach ($deliveries as $del) {
            $c = $del->customer;
            if (!$c) {
                continue;
            }
            $cId = $c->id;
            if (!isset($customersData[$cId])) {
                $isVac = method_exists($c, 'isOnVacation') ? $c->isOnVacation($carbonDate, $shift) : false;
                $defaultAddr = $c->addresses?->firstWhere('is_default', true) ?? $c->addresses?->first();
                $bottleBalance = (int) ($c->bottleTracking?->balance_bottles ?? 0);

                $customersData[$cId] = [
                    'id' => $c->id,
                    'code' => $c->customer_code,
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'address' => $defaultAddr?->address_line ?? $c->address,
                    'landmark' => $defaultAddr?->landmark,
                    'locality' => $c->locality ?: ($c->route->name ?? ''),
                    'delivery_sequence' => $c->delivery_sequence,
                    'current_balance' => (float) ($c->current_balance ?? 0),
                    'bottle_balance' => $bottleBalance,
                    'route_id' => $del->route_id ?? $c->route_id,
                    'route_name' => $del->route->name ?? ($c->route->name ?? ''),
                    'is_on_vacation' => $isVac,
                    'items' => [],
                    'status' => 'pending',
                    'cash_collected' => 0.0,
                ];
            }

            $customersData[$cId]['items'][] = [
                'id' => $del->id,
                'product_id' => $del->product_id,
                'product_name' => $del->product->name ?? 'Milk',
                'product_unit' => $del->product->unit ?? 'Ltr',
                'quantity' => (float) $del->quantity,
                'delivered_quantity' => (float) ($del->delivered_quantity ?? 0),
                'unit_price' => (float) $del->unit_price,
                'total_amount' => (float) $del->total_amount,
                'status' => $del->status,
                'cash_collected' => (float) $del->cash_collected,
                'failure_reason' => $del->failure_reason,
            ];
            $customersData[$cId]['cash_collected'] += (float) $del->cash_collected;
        }

        foreach ($customersData as &$cd) {
            $statuses = array_unique(array_column($cd['items'], 'status'));
            if ($cd['is_on_vacation']) {
                $cd['status'] = 'on_leave';
            } elseif (count($statuses) === 1 && $statuses[0] === 'delivered') {
                $cd['status'] = 'delivered';
            } elseif (in_array('skipped', $statuses, true)) {
                $cd['status'] = 'skipped';
            }
        }
        unset($cd);

        $list = array_values($customersData);

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'shift' => $shift,
                'customers' => $list,
                'stats' => [
                    'total' => count($list),
                    'delivered' => count(array_filter($list, fn ($x) => $x['status'] === 'delivered')),
                    'pending' => count(array_filter($list, fn ($x) => $x['status'] === 'pending')),
                    'on_leave' => count(array_filter($list, fn ($x) => in_array($x['status'], ['on_leave', 'skipped'], true))),
                    'cash_collected' => round((float) $deliveries->sum('cash_collected'), 2),
                    'total_quantity' => round((float) $deliveries->sum('quantity'), 2),
                ],
            ],
        ]);
    }

    public function deliverCustomer(Request $request, $customerId)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);
        $scope = $this->resolveDriverScope($user, $driver);

        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->input('shift', (date('H') >= 14) ? 'evening' : 'morning');
        $cash = max(0, (float) $request->input('cash_collected', 0));
        $customQty = $request->filled('delivered_quantity') ? (float) $request->input('delivered_quantity') : null;

        $deliveries = DailyDelivery::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where('customer_id', (int) $customerId)
            ->whereDate('delivery_date', $date)
            ->where('shift', $shift)
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
            })
            ->get();

        if ($deliveries->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No assigned delivery found for this customer on the selected date/shift.',
            ], 404);
        }

        $customer = Customer::withoutGlobalScope('dairy_scope')->findOrFail($customerId);

        DB::transaction(function () use ($deliveries, $customer, $cash, $customQty, $date, $request) {
            foreach ($deliveries as $index => $del) {
                $qty = ($index === 0 && $customQty !== null) ? $customQty : (float) $del->quantity;
                $del->update([
                    'status' => 'delivered',
                    'delivered_quantity' => $qty,
                    'delivered_at' => Carbon::now(),
                    'notes' => $request->input('notes', $del->notes),
                ]);
            }

            if ($cash > 0) {
                $newBal = (float) ($customer->current_balance ?? 0) - $cash;
                $customer->update(['current_balance' => $newBal]);

                CustomerLedger::create([
                    'customer_id' => $customer->id,
                    'transaction_date' => $date,
                    'type' => 'credit',
                    'amount' => $cash,
                    'balance' => $newBal,
                    'reference_type' => 'delivery_cash',
                    'reference_id' => $deliveries->first()->id,
                    'description' => 'Cash collected on doorstep delivery (Driver App)',
                ]);

                $deliveries->first()->update(['cash_collected' => $cash]);
            }

            $issued = (int) $request->input('bottles_issued', 0);
            $returned = (int) $request->input('bottles_returned', 0);
            $broken = (int) $request->input('bottles_broken', 0);
            if ($issued > 0 || $returned > 0 || $broken > 0) {
                $this->recordBottleMovement($customer->id, $issued, $returned, $broken, $request->input('bottle_notes'));
            }
        });

        AuditLog::log('Driver Delivered Customer (App)', 'Customer', $customer->id, [
            'date' => $date,
            'shift' => $shift,
            'cash_collected' => $cash,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Marked as delivered.',
            'data' => [
                'new_balance' => (float) $customer->fresh()->current_balance,
            ],
        ]);
    }

    public function skipCustomer(Request $request, $customerId)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);
        $scope = $this->resolveDriverScope($user, $driver);

        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->input('shift', (date('H') >= 14) ? 'evening' : 'morning');
        $reason = $request->input('reason', 'Skipped by driver');

        $updated = DailyDelivery::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where('customer_id', (int) $customerId)
            ->whereDate('delivery_date', $date)
            ->where('shift', $shift)
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
            })
            ->update([
                'status' => 'skipped',
                'failure_reason' => $reason,
            ]);

        if ($updated === 0) {
            return response()->json([
                'success' => false,
                'message' => 'No assigned delivery found for this customer.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Customer delivery skipped.',
        ]);
    }

    public function undoCustomer(Request $request, $customerId)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);
        $scope = $this->resolveDriverScope($user, $driver);

        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->input('shift', (date('H') >= 14) ? 'evening' : 'morning');

        $updated = DailyDelivery::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where('customer_id', (int) $customerId)
            ->whereDate('delivery_date', $date)
            ->where('shift', $shift)
            ->whereIn('status', ['delivered', 'skipped'])
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
            })
            ->update([
                'status' => 'pending',
                'delivered_quantity' => 0,
                'delivered_at' => null,
                'failure_reason' => null,
            ]);

        return response()->json([
            'success' => true,
            'message' => $updated > 0 ? 'Delivery reset to pending.' : 'No delivered/skipped items to reset.',
        ]);
    }

    public function bulkDeliver(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);
        $scope = $this->resolveDriverScope($user, $driver);

        $customerIds = $request->input('customer_ids', []);
        if (empty($customerIds) || !is_array($customerIds)) {
            return response()->json(['success' => false, 'message' => 'No customers selected.'], 422);
        }

        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->input('shift', (date('H') >= 14) ? 'evening' : 'morning');

        $count = DailyDelivery::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->whereIn('customer_id', array_map('intval', $customerIds))
            ->whereDate('delivery_date', $date)
            ->where('shift', $shift)
            ->where('status', 'pending')
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
            })
            ->update([
                'status' => 'delivered',
                'delivered_quantity' => DB::raw('quantity'),
                'delivered_at' => Carbon::now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => "{$count} items delivered.",
            'data' => ['count' => $count],
        ]);
    }

    public function recordBottles(Request $request, $customerId)
    {
        $this->resolveAuthenticatedDriverUser($request);

        $validated = $request->validate([
            'issued_count' => 'nullable|integer|min:0',
            'returned_count' => 'nullable|integer|min:0',
            'broken_count' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $issued = (int) ($validated['issued_count'] ?? 0);
        $returned = (int) ($validated['returned_count'] ?? 0);
        $broken = (int) ($validated['broken_count'] ?? 0);

        if ($issued === 0 && $returned === 0 && $broken === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter at least one bottle count.',
            ], 422);
        }

        $record = $this->recordBottleMovement((int) $customerId, $issued, $returned, $broken, $validated['notes'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Bottle tracking updated.',
            'data' => $record,
        ]);
    }

    private function recordBottleMovement(int $customerId, int $issued, int $returned, int $broken, ?string $notes = null): BottleTracking
    {
        $prevBalance = (int) BottleTracking::where('customer_id', $customerId)
            ->latest('id')
            ->value('balance_bottles');

        $newBalance = max(0, $prevBalance + $issued - $returned - $broken);

        return BottleTracking::create([
            'customer_id' => $customerId,
            'issued_count' => $issued,
            'returned_count' => $returned,
            'broken_count' => $broken,
            'deposit_rate_per_bottle' => 50.00,
            'total_deposit_amount' => $newBalance * 50.00,
            'balance_bottles' => $newBalance,
            'notes' => $notes ?: 'Updated via Driver App',
        ]);
    }
}
