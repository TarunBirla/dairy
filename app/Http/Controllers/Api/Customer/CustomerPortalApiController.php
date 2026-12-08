<?php

namespace App\Http\Controllers\Api\Customer;

use App\Models\BottleTracking;
use App\Models\CustomerAddress;
use App\Models\CustomerVacation;
use App\Models\DailyDelivery;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CustomerPortalApiController extends BaseCustomerApiController
{
    /**
     * GET /api/v1/customer/dashboard
     */
    public function dashboard(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $today = Carbon::today()->toDateString();

        $todayDeliveries = DailyDelivery::withoutGlobalScope('dairy_scope')
            ->with('product')
            ->where('customer_id', $customer->id)
            ->whereDate('delivery_date', $today)
            ->orderBy('shift')
            ->get();

        $activeSubscriptions = Subscription::withoutGlobalScope('dairy_scope')
            ->with('product')
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['active', 'paused'])
            ->latest()
            ->get();

        $activeVacation = CustomerVacation::where('customer_id', $customer->id)
            ->where('status', 'active')
            ->whereDate('to_date', '>=', $today)
            ->orderBy('from_date')
            ->first();

        $unpaidInvoices = Invoice::withoutGlobalScope('dairy_scope')
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->orderByDesc('invoice_date')
            ->take(5)
            ->get();

        $bottleTracking = BottleTracking::where('customer_id', $customer->id)->first();

        $unreadNotifications = Notification::where('dairy_id', $customer->dairy_id)
            ->where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => $this->formatCustomerProfile($customer),
                'summary' => [
                    'current_balance' => (float) ($customer->current_balance ?? 0),
                    'account_type' => $customer->account_type ?? 'postpaid',
                    'credit_limit' => (float) ($customer->credit_limit ?? 0),
                    'min_balance' => (float) ($customer->min_balance ?? 0),
                    'stop_delivery_on_min_balance' => (bool) ($customer->stop_delivery_on_min_balance ?? false),
                    'active_subscriptions_count' => $activeSubscriptions->where('status', 'active')->count(),
                    'balance_bottles' => (int) ($bottleTracking->balance_bottles ?? 0),
                    'unread_notifications' => $unreadNotifications,
                ],
                'today_deliveries' => $todayDeliveries->map(fn ($d) => [
                    'id' => $d->id,
                    'delivery_date' => $d->delivery_date?->format('Y-m-d') ?? $today,
                    'shift' => $d->shift,
                    'product_id' => $d->product_id,
                    'product_name' => $d->product?->name ?? 'Milk',
                    'unit' => $d->product?->unit ?? 'Ltr',
                    'quantity' => (float) $d->quantity,
                    'extra_quantity' => (float) ($d->extra_quantity ?? 0),
                    'delivered_quantity' => (float) ($d->delivered_quantity ?? 0),
                    'unit_price' => (float) $d->unit_price,
                    'total_amount' => (float) $d->total_amount,
                    'status' => $d->status,
                    'failure_reason' => $d->failure_reason,
                ])->values()->all(),
                'subscriptions' => $activeSubscriptions->map(fn ($s) => $this->formatSubscription($s))->values()->all(),
                'active_vacation' => $activeVacation ? [
                    'id' => $activeVacation->id,
                    'from_date' => $activeVacation->from_date?->format('Y-m-d'),
                    'to_date' => $activeVacation->to_date?->format('Y-m-d'),
                    'shift' => $activeVacation->shift,
                    'reason' => $activeVacation->reason,
                ] : null,
                'unpaid_invoices' => $unpaidInvoices->map(fn ($inv) => [
                    'id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'invoice_date' => $inv->invoice_date?->format('Y-m-d'),
                    'due_date' => $inv->due_date?->format('Y-m-d'),
                    'total_amount' => (float) $inv->total_amount,
                    'balance_due' => (float) $inv->balance_due,
                    'status' => $inv->status,
                ])->values()->all(),
            ],
        ]);
    }

    /**
     * GET /api/v1/customer/profile
     */
    public function profile(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        return response()->json([
            'success' => true,
            'data' => $this->formatCustomerProfile($customer),
        ]);
    }

    /**
     * POST /api/v1/customer/profile
     */
    public function updateProfile(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'locality' => 'nullable|string|max:255',
            'delivery_instructions' => 'nullable|string|max:500',
        ]);

        $customer->fill($validated);
        $customer->save();

        if (isset($validated['name'])) {
            $user = $request->user();
            $user->name = $validated['name'];
            $user->saveQuietly();
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => $this->formatCustomerProfile($customer->fresh(['dairy', 'branch', 'route', 'addresses'])),
        ]);
    }

    /**
     * GET /api/v1/customer/addresses
     */
    public function addresses(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        return response()->json([
            'success' => true,
            'data' => $customer->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    /**
     * POST /api/v1/customer/addresses
     */
    public function storeAddress(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $validated = $request->validate([
            'address_type' => 'required|string|max:50',
            'address_line' => 'required|string|max:500',
            'landmark' => 'nullable|string|max:255',
            'pincode' => 'nullable|string|max:20',
            'is_default' => 'boolean',
        ]);

        if (!empty($validated['is_default'])) {
            $customer->addresses()->update(['is_default' => false]);
        }

        $address = $customer->addresses()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Address added.',
            'data' => $address,
        ], 201);
    }

    /**
     * PUT /api/v1/customer/addresses/{id}
     */
    public function updateAddress(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $address = $customer->addresses()->findOrFail($id);

        $validated = $request->validate([
            'address_type' => 'sometimes|required|string|max:50',
            'address_line' => 'sometimes|required|string|max:500',
            'landmark' => 'nullable|string|max:255',
            'pincode' => 'nullable|string|max:20',
            'is_default' => 'boolean',
        ]);

        if (!empty($validated['is_default'])) {
            $customer->addresses()->where('id', '!=', $id)->update(['is_default' => false]);
        }

        $address->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Address updated.',
            'data' => $address->fresh(),
        ]);
    }

    /**
     * DELETE /api/v1/customer/addresses/{id}
     */
    public function deleteAddress(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $address = $customer->addresses()->findOrFail($id);
        $address->delete();

        return response()->json([
            'success' => true,
            'message' => 'Address removed.',
        ]);
    }

    /**
     * GET /api/v1/customer/deliveries
     */
    public function deliveries(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);

        $fromDate = $request->query('from_date', Carbon::now()->startOfMonth()->toDateString());
        $toDate = $request->query('to_date', Carbon::now()->endOfMonth()->toDateString());
        $shift = $request->query('shift');

        $query = DailyDelivery::withoutGlobalScope('dairy_scope')
            ->with('product')
            ->where('customer_id', $customer->id)
            ->whereDate('delivery_date', '>=', $fromDate)
            ->whereDate('delivery_date', '<=', $toDate);

        if ($shift && in_array($shift, ['morning', 'evening'], true)) {
            $query->where('shift', $shift);
        }

        $rows = $query->orderByDesc('delivery_date')->orderBy('shift')->get();

        return response()->json([
            'success' => true,
            'summary' => [
                'total_delivered_qty' => round((float) $rows->where('status', 'delivered')->sum('delivered_quantity'), 2),
                'total_amount' => round((float) $rows->where('status', 'delivered')->sum('total_amount'), 2),
                'delivered_count' => $rows->where('status', 'delivered')->count(),
                'skipped_count' => $rows->where('status', 'skipped')->count(),
            ],
            'data' => $rows->map(fn ($d) => [
                'id' => $d->id,
                'delivery_date' => $d->delivery_date?->format('Y-m-d'),
                'shift' => $d->shift,
                'product_id' => $d->product_id,
                'product_name' => $d->product?->name ?? 'Milk',
                'unit' => $d->product?->unit ?? 'Ltr',
                'quantity' => (float) $d->quantity,
                'extra_quantity' => (float) ($d->extra_quantity ?? 0),
                'delivered_quantity' => (float) ($d->delivered_quantity ?? 0),
                'unit_price' => (float) $d->unit_price,
                'total_amount' => (float) $d->total_amount,
                'cash_collected' => (float) ($d->cash_collected ?? 0),
                'status' => $d->status,
                'failure_reason' => $d->failure_reason,
                'notes' => $d->notes,
            ])->values()->all(),
        ]);
    }

    /**
     * GET /api/v1/customer/subscriptions
     */
    public function subscriptions(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $subs = Subscription::withoutGlobalScope('dairy_scope')
            ->with('product')
            ->where('customer_id', $customer->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $subs->map(fn ($s) => $this->formatSubscription($s))->values()->all(),
        ]);
    }

    /**
     * POST /api/v1/customer/subscriptions
     */
    public function storeSubscription(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);

        $validated = $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'required|numeric|min:0.25|max:100',
            'frequency' => 'required|in:daily,alternate_day,every_3rd_day,weekdays,custom_days',
            'custom_days' => 'nullable|array',
            'shift' => 'required|in:morning,evening,both',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $product = Product::withoutGlobalScope('dairy_scope')
            ->where('dairy_id', $customer->dairy_id)
            ->where('status', 'active')
            ->where('show_on_customer_app', true)
            ->findOrFail($validated['product_id']);

        if (!$product->allow_subscription) {
            return response()->json([
                'success' => false,
                'message' => 'This product is not eligible for subscriptions.',
            ], 422);
        }

        $cutoffDay = $validated['shift'] === 'evening'
            ? $product->subscription_cutoff_evening_day
            : $product->subscription_cutoff_morning_day;
        $cutoffTime = $validated['shift'] === 'evening'
            ? $product->subscription_cutoff_evening_time
            : $product->subscription_cutoff_morning_time;

        if ($err = $this->checkCutoffWindow($validated['start_date'], $validated['shift'], $cutoffDay, $cutoffTime)) {
            return response()->json(['success' => false, 'message' => $err], 422);
        }

        $unitPrice = $this->resolveEffectivePrice($customer, $product, true);

        $sub = Subscription::create([
            'dairy_id' => $customer->dairy_id,
            'subscription_code' => 'SUB-' . strtoupper(uniqid()),
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'route_id' => $customer->route_id,
            'quantity' => $validated['quantity'],
            'frequency' => $validated['frequency'],
            'custom_days' => $validated['custom_days'] ?? null,
            'shift' => $validated['shift'],
            'unit_price' => $unitPrice,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'] ?? null,
            'status' => 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Subscription created successfully.',
            'data' => $this->formatSubscription($sub->load('product')),
        ], 201);
    }

    /**
     * PUT /api/v1/customer/subscriptions/{id}
     */
    public function updateSubscription(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $sub = Subscription::withoutGlobalScope('dairy_scope')
            ->with('product')
            ->where('customer_id', $customer->id)
            ->findOrFail($id);

        if ($sub->product && !$sub->product->allow_subscription_change) {
            return response()->json([
                'success' => false,
                'message' => 'Modifying this subscription is not permitted by dairy policy.',
            ], 403);
        }

        $validated = $request->validate([
            'quantity' => 'sometimes|numeric|min:0.25|max:100',
            'frequency' => 'sometimes|in:daily,alternate_day,every_3rd_day,weekdays,custom_days',
            'custom_days' => 'nullable|array',
            'shift' => 'sometimes|in:morning,evening,both',
            'end_date' => 'nullable|date',
        ]);

        $sub->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Subscription updated.',
            'data' => $this->formatSubscription($sub->fresh('product')),
        ]);
    }

    /**
     * POST /api/v1/customer/subscriptions/{id}/toggle-pause
     */
    public function togglePauseSubscription(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $sub = Subscription::withoutGlobalScope('dairy_scope')
            ->with('product')
            ->where('customer_id', $customer->id)
            ->findOrFail($id);

        if ($sub->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Cancelled subscriptions cannot be paused or resumed.',
            ], 422);
        }

        if ($sub->status === 'active') {
            $validated = $request->validate([
                'pause_from' => 'nullable|date',
                'pause_until' => 'nullable|date|after_or_equal:pause_from',
            ]);
            $sub->status = 'paused';
            $sub->pause_from = $validated['pause_from'] ?? Carbon::tomorrow()->toDateString();
            $sub->pause_until = $validated['pause_until'] ?? null;
        } else {
            $sub->status = 'active';
            $sub->pause_from = null;
            $sub->pause_until = null;
        }

        $sub->save();

        return response()->json([
            'success' => true,
            'message' => $sub->status === 'paused' ? 'Subscription paused.' : 'Subscription resumed.',
            'data' => $this->formatSubscription($sub),
        ]);
    }

    /**
     * DELETE /api/v1/customer/subscriptions/{id}
     */
    public function cancelSubscription(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $sub = Subscription::withoutGlobalScope('dairy_scope')
            ->with('product')
            ->where('customer_id', $customer->id)
            ->findOrFail($id);

        if ($sub->product && !$sub->product->allow_subscription_cancellation) {
            return response()->json([
                'success' => false,
                'message' => 'Cancellation of this subscription is restricted. Please contact support.',
            ], 403);
        }

        $sub->status = 'cancelled';
        $sub->save();

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled.',
        ]);
    }

    /**
     * GET /api/v1/customer/vacations
     */
    public function vacations(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $vacations = CustomerVacation::where('customer_id', $customer->id)
            ->orderByDesc('from_date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $vacations->map(fn ($v) => [
                'id' => $v->id,
                'from_date' => $v->from_date?->format('Y-m-d'),
                'to_date' => $v->to_date?->format('Y-m-d'),
                'shift' => $v->shift,
                'reason' => $v->reason,
                'added_by' => $v->added_by,
                'status' => $v->status,
            ])->values()->all(),
        ]);
    }

    /**
     * POST /api/v1/customer/vacations
     */
    public function storeVacation(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $validated = $request->validate([
            'from_date' => 'required|date|after_or_equal:today',
            'to_date' => 'required|date|after_or_equal:from_date',
            'shift' => 'required|in:full_day,morning,evening,both',
            'reason' => 'nullable|string|max:255',
        ]);

        $vacation = CustomerVacation::create([
            'customer_id' => $customer->id,
            'from_date' => $validated['from_date'],
            'to_date' => $validated['to_date'],
            'shift' => $validated['shift'],
            'reason' => $validated['reason'] ?? null,
            'added_by' => 'customer',
            'status' => 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Vacation leave scheduled.',
            'data' => $vacation,
        ], 201);
    }

    /**
     * DELETE /api/v1/customer/vacations/{id}
     */
    public function deleteVacation(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $vacation = CustomerVacation::where('customer_id', $customer->id)->findOrFail($id);
        $vacation->status = 'cancelled';
        $vacation->save();

        return response()->json([
            'success' => true,
            'message' => 'Vacation leave cancelled.',
        ]);
    }

    private function formatSubscription(Subscription $s): array
    {
        return [
            'id' => $s->id,
            'subscription_code' => $s->subscription_code,
            'product_id' => $s->product_id,
            'product_name' => $s->product?->name ?? 'Milk',
            'unit' => $s->product?->unit ?? 'Ltr',
            'pack_size' => $s->product?->pack_size,
            'quantity' => (float) $s->quantity,
            'frequency' => $s->frequency,
            'custom_days' => $s->custom_days,
            'shift' => $s->shift,
            'unit_price' => (float) $s->unit_price,
            'start_date' => $s->start_date?->format('Y-m-d'),
            'end_date' => $s->end_date?->format('Y-m-d'),
            'pause_from' => $s->pause_from?->format('Y-m-d'),
            'pause_until' => $s->pause_until?->format('Y-m-d'),
            'status' => $s->status,
            'allow_change' => (bool) ($s->product?->allow_subscription_change ?? true),
            'allow_cancellation' => (bool) ($s->product?->allow_subscription_cancellation ?? true),
        ];
    }
}
