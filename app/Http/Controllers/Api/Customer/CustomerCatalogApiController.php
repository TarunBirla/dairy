<?php

namespace App\Http\Controllers\Api\Customer;

use App\Models\PosOrder;
use App\Models\Product;
use App\Models\ProductBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CustomerCatalogApiController extends BaseCustomerApiController
{
    /**
     * GET /api/v1/customer/products
     */
    public function products(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $categoryId = $request->query('category_id');
        $search = trim((string) $request->query('search', ''));

        $query = Product::withoutGlobalScope('dairy_scope')
            ->with('category')
            ->where('dairy_id', $customer->dairy_id)
            ->where('status', 'active')
            ->where('show_on_customer_app', true);

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $products = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $products->map(function (Product $p) use ($customer) {
                $effectivePrice = $this->resolveEffectivePrice($customer, $p, false);
                $effectiveSubPrice = $this->resolveEffectivePrice($customer, $p, true);

                return [
                    'id' => $p->id,
                    'category_id' => $p->category_id,
                    'category_name' => $p->category?->name,
                    'name' => $p->name,
                    'code' => $p->code,
                    'product_type' => $p->product_type,
                    'unit' => $p->unit,
                    'pack_size' => $p->pack_size,
                    'price' => $effectivePrice,
                    'base_price' => (float) $p->price,
                    'subscription_price' => $effectiveSubPrice,
                    'tax_percent' => (float) ($p->tax_percent ?? 0),
                    'in_stock' => (bool) $p->in_stock,
                    'allow_onetime_orders' => (bool) $p->allow_onetime_orders,
                    'allow_subscription' => (bool) $p->allow_subscription,
                    'allow_booking_after_subscription' => (bool) $p->allow_booking_after_subscription,
                    'schedule_booking_cutoff' => (bool) $p->schedule_booking_cutoff,
                    'booking_cutoff_morning_day' => $p->booking_cutoff_morning_day,
                    'booking_cutoff_morning_time' => $p->booking_cutoff_morning_time,
                    'booking_cutoff_evening_day' => $p->booking_cutoff_evening_day,
                    'booking_cutoff_evening_time' => $p->booking_cutoff_evening_time,
                    'image_url' => $p->image ? asset('storage/' . ltrim($p->image, '/')) : null,
                    'description' => $p->description,
                ];
            })->values()->all(),
        ]);
    }

    /**
     * GET /api/v1/customer/bookings
     */
    public function bookings(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $bookings = ProductBooking::withoutGlobalScope('dairy_scope')
            ->with('product')
            ->where('customer_id', $customer->id)
            ->orderByDesc('delivery_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bookings->map(fn ($b) => [
                'id' => $b->id,
                'booking_number' => $b->booking_number,
                'product_id' => $b->product_id,
                'product_name' => $b->product?->name ?? 'Product',
                'unit' => $b->product?->unit ?? 'Unit',
                'quantity' => (float) $b->quantity,
                'unit_price' => (float) $b->unit_price,
                'total_amount' => (float) $b->total_amount,
                'advance_paid' => (float) $b->advance_paid,
                'booking_date' => $b->booking_date?->format('Y-m-d'),
                'delivery_date' => $b->delivery_date?->format('Y-m-d'),
                'shift' => $b->shift,
                'status' => $b->status,
                'delivery_address' => $b->delivery_address,
                'notes' => $b->notes,
            ])->values()->all(),
        ]);
    }

    /**
     * POST /api/v1/customer/bookings
     */
    public function storeBooking(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);

        $validated = $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'required|numeric|min:0.05|max:500',
            'delivery_date' => 'required|date',
            'shift' => 'required|in:morning,evening,any',
            'delivery_address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        $product = Product::withoutGlobalScope('dairy_scope')
            ->where('dairy_id', $customer->dairy_id)
            ->where('status', 'active')
            ->where('show_on_customer_app', true)
            ->findOrFail($validated['product_id']);

        if (!$product->in_stock) {
            return response()->json([
                'success' => false,
                'message' => 'This product is currently out of stock.',
            ], 422);
        }

        if (!$product->allow_onetime_orders) {
            return response()->json([
                'success' => false,
                'message' => 'One-time orders are not enabled for this product.',
            ], 422);
        }

        if (!$product->allow_booking_after_subscription && $this->hasActiveSubscriptionForProduct($customer, $product->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Extra one-time booking is disabled because you already have an active subscription for this product.',
            ], 422);
        }

        if ($product->schedule_booking_cutoff) {
            $cutoffDay = $validated['shift'] === 'evening'
                ? $product->booking_cutoff_evening_day
                : $product->booking_cutoff_morning_day;
            $cutoffTime = $validated['shift'] === 'evening'
                ? $product->booking_cutoff_evening_time
                : $product->booking_cutoff_morning_time;

            if ($err = $this->checkCutoffWindow($validated['delivery_date'], $validated['shift'], $cutoffDay, $cutoffTime)) {
                return response()->json(['success' => false, 'message' => $err], 422);
            }
        }

        $unitPrice = $this->resolveEffectivePrice($customer, $product, false);
        $totalAmount = round($unitPrice * (float) $validated['quantity'], 2);

        if ($customer->stop_delivery_on_min_balance && $customer->credit_limit > 0) {
            if (($customer->current_balance + $totalAmount) > $customer->credit_limit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Booking exceeds your credit limit. Please clear your outstanding balance.',
                ], 422);
            }
        }

        $booking = ProductBooking::create([
            'dairy_id' => $customer->dairy_id,
            'booking_number' => 'BK-' . strtoupper(uniqid()),
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone ?? '',
            'product_id' => $product->id,
            'quantity' => $validated['quantity'],
            'unit_price' => $unitPrice,
            'total_amount' => $totalAmount,
            'advance_paid' => 0,
            'booking_date' => Carbon::today()->toDateString(),
            'delivery_date' => $validated['delivery_date'],
            'shift' => $validated['shift'],
            'status' => 'confirmed',
            'delivery_address' => $validated['delivery_address'] ?? $customer->address,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Order booked successfully.',
            'data' => [
                'id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'product_id' => $booking->product_id,
                'product_name' => $product->name,
                'unit' => $product->unit,
                'quantity' => (float) $booking->quantity,
                'unit_price' => (float) $booking->unit_price,
                'total_amount' => (float) $booking->total_amount,
                'delivery_date' => $booking->delivery_date?->format('Y-m-d'),
                'shift' => $booking->shift,
                'status' => $booking->status,
            ],
        ], 201);
    }

    /**
     * POST /api/v1/customer/bookings/{id}/cancel
     */
    public function cancelBooking(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $booking = ProductBooking::withoutGlobalScope('dairy_scope')
            ->where('customer_id', $customer->id)
            ->findOrFail($id);

        if (!in_array($booking->status, ['confirmed', 'processing'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This booking can no longer be cancelled.',
            ], 422);
        }

        $booking->status = 'cancelled';
        $booking->save();

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled.',
        ]);
    }

    /**
     * GET /api/v1/customer/pos-orders
     */
    public function posOrders(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $orders = PosOrder::withoutGlobalScope('dairy_scope')
            ->with('items.product')
            ->where('customer_id', $customer->id)
            ->latest()
            ->take(50)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $orders->map(fn ($o) => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'created_at' => $o->created_at?->toIso8601String(),
                'subtotal' => (float) $o->subtotal,
                'discount_amount' => (float) $o->discount_amount,
                'tax_amount' => (float) $o->tax_amount,
                'grand_total' => (float) $o->grand_total,
                'payment_mode' => $o->payment_mode,
                'payment_status' => $o->payment_status,
                'items' => $o->items->map(fn ($i) => [
                    'product_name' => $i->product?->name ?? 'Item',
                    'quantity' => (float) $i->quantity,
                    'unit_price' => (float) $i->unit_price,
                    'total_price' => (float) $i->total_price,
                ])->values()->all(),
            ])->values()->all(),
        ]);
    }
}
