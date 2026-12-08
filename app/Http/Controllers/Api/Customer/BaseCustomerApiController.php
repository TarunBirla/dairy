<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerSpecialRate;
use App\Models\Dairy;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Base controller for all Customer-facing mobile app APIs.
 * Enforces strict customer role checks and ownership scoping.
 */
abstract class BaseCustomerApiController extends Controller
{
    /**
     * Normalize a phone number to its last 10 digits for flexible matching.
     */
    protected function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) > 10) {
            return substr($digits, -10);
        }

        return $digits;
    }

    /**
     * Resolve the authenticated customer record owned by the current user.
     * Aborts with 403/404 if the user is not a customer or no customer profile is linked.
     */
    protected function resolveAuthenticatedCustomer(Request $request): Customer
    {
        /** @var User|null $user */
        $user = $request->user();

        if (!$user || !$user->isCustomer()) {
            abort(response()->json([
                'success' => false,
                'message' => 'Access denied. Customer account required.',
            ], 403));
        }

        $customer = Customer::withoutGlobalScope('dairy_scope')
            ->with(['dairy', 'branch', 'route', 'addresses'])
            ->where('user_id', $user->id)
            ->first();

        // Fallback: if user_id wasn't linked yet, match safely by phone + dairy_id and link it
        if (!$customer && !empty($user->phone)) {
            $normalized = $this->normalizePhone($user->phone);
            $customer = Customer::withoutGlobalScope('dairy_scope')
                ->with(['dairy', 'branch', 'route', 'addresses'])
                ->where(function ($q) use ($user) {
                    if ($user->dairy_id) {
                        $q->where('dairy_id', $user->dairy_id);
                    }
                })
                ->where(function ($q) use ($user, $normalized) {
                    $q->where('phone', $user->phone);
                    if (strlen($normalized) === 10) {
                        $q->orWhere('phone', 'like', "%{$normalized}");
                    }
                })
                ->first();

            if ($customer && !$customer->user_id) {
                $customer->user_id = $user->id;
                $customer->saveQuietly();
            }
        }

        if (!$customer) {
            abort(response()->json([
                'success' => false,
                'message' => 'No customer profile is linked to this account. Please contact your dairy administrator.',
            ], 404));
        }

        if (in_array(($customer->status ?? 'active'), ['blocked', 'inactive'], true)) {
            abort(response()->json([
                'success' => false,
                'message' => 'Your customer account is currently inactive or blocked. Please contact your dairy administrator.',
            ], 403));
        }

        return $customer;
    }

    /**
     * Format a consistent customer profile payload for the mobile app.
     */
    protected function formatCustomerProfile(Customer $customer): array
    {
        $dairy = $customer->dairy ?? ($customer->dairy_id ? Dairy::find($customer->dairy_id) : null);

        return [
            'id' => $customer->id,
            'customer_code' => $customer->customer_code,
            'dairy_id' => $customer->dairy_id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'address' => $customer->address,
            'locality' => $customer->locality,
            'category' => $customer->category,
            'billing_period' => $customer->billing_period,
            'account_type' => $customer->account_type,
            'credit_limit' => (float) ($customer->credit_limit ?? 0),
            'min_balance' => (float) ($customer->min_balance ?? 0),
            'stop_delivery_on_min_balance' => (bool) ($customer->stop_delivery_on_min_balance ?? false),
            'current_balance' => (float) ($customer->current_balance ?? 0),
            'delivery_sequence' => (int) ($customer->delivery_sequence ?? 1),
            'delivery_instructions' => $customer->delivery_instructions,
            'status' => $customer->status ?? 'active',
            'branch' => $customer->branch ? [
                'id' => $customer->branch->id,
                'name' => $customer->branch->name,
            ] : null,
            'route' => $customer->route ? [
                'id' => $customer->route->id,
                'name' => $customer->route->name,
                'area_name' => $customer->route->area_name,
            ] : null,
            'dairy' => $dairy ? [
                'id' => $dairy->id,
                'name' => $dairy->name,
                'phone' => $dairy->phone,
                'address' => $dairy->address,
            ] : null,
            'addresses' => $customer->addresses->map(fn ($addr) => [
                'id' => $addr->id,
                'address_type' => $addr->address_type,
                'address_line' => $addr->address_line,
                'landmark' => $addr->landmark,
                'pincode' => $addr->pincode,
                'is_default' => (bool) $addr->is_default,
            ])->values()->all(),
        ];
    }

    /**
     * Resolve effective price for a customer & product, respecting special rates and subscription pricing.
     */
    protected function resolveEffectivePrice(Customer $customer, Product $product, bool $forSubscription = false): float
    {
        $basePrice = ($forSubscription && $product->subscription_price !== null && (float) $product->subscription_price > 0)
            ? (float) $product->subscription_price
            : (float) $product->price;

        $today = Carbon::today()->toDateString();
        $special = CustomerSpecialRate::where('customer_id', $customer->id)
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->first();

        if (!$special) {
            return round($basePrice, 2);
        }

        if ($special->rate_type === 'variable' || $special->rate_type === 'delta') {
            return round(max(0, $basePrice + (float) $special->delta_amount), 2);
        }

        return round((float) $special->special_price, 2);
    }

    /**
     * Validate cutoff window for booking or subscription changes.
     * Returns null if allowed, or an error string if the cutoff has passed.
     */
    protected function checkCutoffWindow(
        string $targetDate,
        string $shift,
        ?string $cutoffDay,
        ?string $cutoffTime
    ): ?string {
        $target = Carbon::parse($targetDate)->startOfDay();
        $now = Carbon::now();

        if ($target->lt($now->copy()->startOfDay())) {
            return 'Selected date cannot be in the past.';
        }

        if (empty($cutoffTime)) {
            return null;
        }

        $daysBefore = match ($cutoffDay) {
            'previous_day', '1_day_before' => 1,
            '2_days_before' => 2,
            default => 0, // same_day
        };

        $cutoffMoment = $target->copy()->subDays($daysBefore);
        [$hour, $minute] = array_pad(explode(':', $cutoffTime), 2, '00');
        $cutoffMoment->setTime((int) $hour, (int) $minute, 0);

        if ($now->gt($cutoffMoment)) {
            return "Cutoff time ({$cutoffMoment->format('d M Y h:i A')}) for {$shift} shift has passed.";
        }

        return null;
    }

    /**
     * Check if a customer has an active subscription for a product.
     */
    protected function hasActiveSubscriptionForProduct(Customer $customer, int $productId): bool
    {
        return Subscription::withoutGlobalScope('dairy_scope')
            ->where('customer_id', $customer->id)
            ->where('product_id', $productId)
            ->where('status', 'active')
            ->exists();
    }
}
