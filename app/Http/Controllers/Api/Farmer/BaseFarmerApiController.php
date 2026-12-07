<?php

namespace App\Http\Controllers\Api\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Dairy;
use App\Models\Farmer;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Base controller for all Farmer-facing mobile app APIs.
 * Enforces strict farmer role checks and ownership scoping.
 */
abstract class BaseFarmerApiController extends Controller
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
     * Resolve the authenticated farmer record owned by the current user.
     * Aborts with 403/404 if the user is not a farmer or no farmer profile is linked.
     */
    protected function resolveAuthenticatedFarmer(Request $request): Farmer
    {
        /** @var User|null $user */
        $user = $request->user();

        if (!$user || !$user->isFarmer()) {
            abort(response()->json([
                'success' => false,
                'message' => 'Access denied. Farmer account required.',
            ], 403));
        }

        $farmer = Farmer::withoutGlobalScope('dairy_scope')
            ->with(['dairy', 'branch', 'collectionCenter', 'rateChart'])
            ->where('user_id', $user->id)
            ->first();

        // Fallback: if user_id wasn't linked yet, match safely by phone + dairy_id and link it
        if (!$farmer && !empty($user->phone)) {
            $normalized = $this->normalizePhone($user->phone);
            $farmer = Farmer::withoutGlobalScope('dairy_scope')
                ->with(['dairy', 'branch', 'collectionCenter', 'rateChart'])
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

            if ($farmer && !$farmer->user_id) {
                $farmer->user_id = $user->id;
                $farmer->saveQuietly();
            }
        }

        if (!$farmer) {
            abort(response()->json([
                'success' => false,
                'message' => 'No farmer profile is linked to this account. Please contact your dairy administrator.',
            ], 404));
        }

        if (($farmer->status ?? 'active') === 'blocked') {
            abort(response()->json([
                'success' => false,
                'message' => 'Your farmer account is currently blocked. Please contact your dairy administrator.',
            ], 403));
        }

        return $farmer;
    }

    /**
     * Format a consistent farmer profile payload for the mobile app.
     */
    protected function formatFarmerProfile(Farmer $farmer): array
    {
        $dairy = $farmer->dairy ?? ($farmer->dairy_id ? Dairy::find($farmer->dairy_id) : null);
        $center = $farmer->collectionCenter;

        return [
            'id' => $farmer->id,
            'farmer_code' => $farmer->farmer_code,
            'dairy_id' => $farmer->dairy_id,
            'name' => $farmer->name,
            'name_hi' => $farmer->name_hi,
            'phone' => $farmer->phone,
            'photo' => $farmer->photo,
            'photo_url' => $farmer->photo ? asset('storage/' . ltrim($farmer->photo, '/')) : null,
            'village' => $farmer->village,
            'address' => $farmer->address,
            'animal_type' => $farmer->animal_type,
            'supplier_type' => $farmer->supplier_type,
            'pricing_type' => $farmer->pricing_type,
            'cow_milk_rate' => (float) ($farmer->cow_milk_rate ?? 0),
            'buffalo_milk_rate' => (float) ($farmer->buffalo_milk_rate ?? 0),
            'custom_rate_override' => $farmer->custom_rate_override !== null ? (float) $farmer->custom_rate_override : null,
            'status' => $farmer->status,
            'bank_details' => [
                'bank_name' => $farmer->bank_name,
                'branch_name' => $farmer->branch_name,
                'account_number' => $farmer->account_number,
                'ifsc_code' => $farmer->ifsc_code,
                'upi_id' => $farmer->upi_id,
            ],
            'branch' => $farmer->branch ? [
                'id' => $farmer->branch->id,
                'name' => $farmer->branch->name,
                'code' => $farmer->branch->code,
            ] : null,
            'collection_center' => $center ? [
                'id' => $center->id,
                'name' => $center->name,
                'code' => $center->code,
                'location' => $center->location,
                'morning_shift_time' => $center->morning_shift_time,
                'evening_shift_time' => $center->evening_shift_time,
            ] : null,
            'dairy' => $dairy ? [
                'id' => $dairy->id,
                'name' => $dairy->name,
                'code' => $dairy->code,
                'phone' => $dairy->phone,
                'city' => $dairy->city,
                'state' => $dairy->state,
                'morning_shift_time' => $dairy->morning_shift_time,
                'evening_shift_time' => $dairy->evening_shift_time,
            ] : null,
        ];
    }
}
