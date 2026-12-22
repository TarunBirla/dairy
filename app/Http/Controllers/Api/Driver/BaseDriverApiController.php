<?php

namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Controller;
use App\Models\Dairy;
use App\Models\DeliveryRoute;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Base controller for all Driver / Delivery-Boy mobile app APIs.
 * Enforces strict driver/delivery_boy role checks and ownership scoping.
 */
abstract class BaseDriverApiController extends Controller
{
    protected function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) > 10) {
            return substr($digits, -10);
        }

        return $digits;
    }

    protected function resolveAuthenticatedDriverUser(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user();

        if (!$user || !$user->isDriver()) {
            abort(response()->json([
                'success' => false,
                'message' => 'Access denied. Driver or delivery account required.',
            ], 403));
        }

        if (($user->status ?? 'active') !== 'active') {
            abort(response()->json([
                'success' => false,
                'message' => 'Your driver account is currently inactive or suspended.',
            ], 403));
        }

        return $user;
    }

    protected function resolveLinkedDriver(User $user): ?Driver
    {
        $driver = Driver::withoutGlobalScope('dairy_scope')
            ->with(['dairy', 'vehicles.route'])
            ->where('user_id', $user->id)
            ->first();

        if (!$driver && !empty($user->phone)) {
            $normalized = $this->normalizePhone($user->phone);
            $driver = Driver::withoutGlobalScope('dairy_scope')
                ->with(['dairy', 'vehicles.route'])
                ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
                ->where(function ($q) use ($user, $normalized) {
                    $q->where('phone', $user->phone);
                    if (strlen($normalized) === 10) {
                        $q->orWhere('phone', 'like', "%{$normalized}");
                    }
                })
                ->first();

            if ($driver && !$driver->user_id) {
                $driver->user_id = $user->id;
                $driver->saveQuietly();
            }
        }

        if ($driver && ($driver->status ?? 'active') !== 'active') {
            abort(response()->json([
                'success' => false,
                'message' => 'Your driver profile is currently inactive. Please contact your dairy administrator.',
            ], 403));
        }

        return $driver;
    }

    /**
     * Resolve all DeliveryRoute IDs and Vehicle numbers assigned to this driver/user.
     */
    protected function resolveDriverScope(User $user, ?Driver $driver): array
    {
        $routeIds = DeliveryRoute::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where('delivery_boy_id', $user->id)
            ->pluck('id')
            ->all();

        $vehicleNumbers = [];
        if ($driver) {
            foreach ($driver->vehicles as $vehicle) {
                if (!empty($vehicle->vehicle_number)) {
                    $vehicleNumbers[] = $vehicle->vehicle_number;
                }
                if (!empty($vehicle->route_id)) {
                    $routeIds[] = (int) $vehicle->route_id;
                }
            }
        }

        return [
            'route_ids' => array_values(array_unique(array_map('intval', $routeIds))),
            'vehicle_numbers' => array_values(array_unique($vehicleNumbers)),
        ];
    }

    protected function formatDriverProfile(User $user, ?Driver $driver): array
    {
        $dairy = $driver?->dairy ?? ($user->dairy_id ? Dairy::find($user->dairy_id) : null);
        $routes = DeliveryRoute::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where('delivery_boy_id', $user->id)
            ->get(['id', 'name', 'code', 'area_name', 'status']);

        $vehicles = $driver ? $driver->vehicles->map(fn ($v) => [
            'id' => $v->id,
            'vehicle_number' => $v->vehicle_number,
            'vehicle_type' => $v->vehicle_type,
            'capacity' => (float) ($v->capacity ?? 0),
            'current_km' => (float) ($v->current_km ?? 0),
            'per_km_rate' => (float) ($v->per_km_rate ?? 0),
            'route_id' => $v->route_id,
            'route_name' => $v->route?->name ?? $v->assigned_route,
            'status' => $v->status,
        ])->values()->all() : [];

        return [
            'user_id' => $user->id,
            'driver_id' => $driver?->id,
            'driver_code' => $driver?->driver_code ?? ('DRV-' . $user->id),
            'dairy_id' => $user->dairy_id,
            'branch_id' => $user->branch_id,
            'name' => $driver?->name ?? $user->name,
            'phone' => $driver?->phone ?? $user->phone,
            'email' => $user->email,
            'role' => $user->role,
            'assigned_shift' => $user->assigned_shift,
            'license_number' => $driver?->license_number,
            'aadhaar_card_no' => $driver?->aadhaar_card_no,
            'pan_card_no' => $driver?->pan_card_no,
            'address' => $driver?->address ?? $user->address,
            'status' => $driver?->status ?? $user->status,
            'bank_details' => [
                'account_holder' => $driver?->account_holder,
                'bank_name' => $driver?->bank_name ?? $user->bank_name,
                'bank_branch' => $driver?->bank_branch ?? $user->bank_branch,
                'account_number' => $driver?->account_number ?? $user->account_number,
                'ifsc_code' => $driver?->ifsc_code ?? $user->ifsc_code,
            ],
            'vehicles' => $vehicles,
            'routes' => $routes,
            'dairy' => $dairy ? [
                'id' => $dairy->id,
                'name' => $dairy->name,
                'phone' => $dairy->phone ?? null,
                'address' => $dairy->address ?? null,
            ] : null,
        ];
    }
}
