<?php

namespace App\Http\Controllers\Api\Farmer;

use App\Models\AuditLog;
use App\Models\Farmer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class FarmerAuthApiController extends BaseFarmerApiController
{
    /**
     * POST /api/v1/farmer/auth/login
     * Authenticate a farmer using phone number and password.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:30',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $rawPhone = trim($validated['phone']);
        $normalized = $this->normalizePhone($rawPhone);

        // Find matching farmer user by exact phone or normalized 10-digit suffix
        $user = User::where('role', 'farmer')
            ->where(function ($q) use ($rawPhone, $normalized) {
                $q->where('phone', $rawPhone);
                if (strlen($normalized) === 10) {
                    $q->orWhere('phone', $normalized)
                      ->orWhere('phone', '+91' . $normalized)
                      ->orWhere('phone', 'like', "%{$normalized}");
                }
            })
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid phone number or password.',
            ], 401);
        }

        if (($user->status ?? 'active') !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is currently inactive or suspended.',
            ], 403);
        }

        $farmer = Farmer::withoutGlobalScope('dairy_scope')
            ->with(['dairy', 'branch', 'collectionCenter', 'rateChart'])
            ->where('user_id', $user->id)
            ->first();

        if (!$farmer && strlen($normalized) === 10) {
            $farmer = Farmer::withoutGlobalScope('dairy_scope')
                ->with(['dairy', 'branch', 'collectionCenter', 'rateChart'])
                ->where(function ($q) use ($user) {
                    if ($user->dairy_id) {
                        $q->where('dairy_id', $user->dairy_id);
                    }
                })
                ->where('phone', 'like', "%{$normalized}")
                ->first();

            if ($farmer && !$farmer->user_id) {
                $farmer->user_id = $user->id;
                $farmer->saveQuietly();
            }
        }

        if (!$farmer) {
            return response()->json([
                'success' => false,
                'message' => 'No farmer profile is linked to this phone number.',
            ], 404);
        }

        if (($farmer->status ?? 'active') === 'blocked') {
            return response()->json([
                'success' => false,
                'message' => 'Your farmer account is blocked. Please contact your dairy.',
            ], 403);
        }

        $deviceName = $validated['device_name'] ?? 'FarmerApp-Mobile';
        $token = $user->createToken($deviceName, ['farmer:read', 'farmer:write'])->plainTextToken;

        AuditLog::log('Farmer App Login', 'User', $user->id, [
            'device_name' => $deviceName,
            'farmer_id' => $farmer->id,
            'farmer_code' => $farmer->farmer_code,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Authenticated successfully.',
            'token_type' => 'Bearer',
            'access_token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'role' => $user->role,
                'dairy_id' => $user->dairy_id,
                'status' => $user->status,
            ],
            'farmer' => $this->formatFarmerProfile($farmer),
        ]);
    }

    /**
     * GET /api/v1/farmer/auth/me
     */
    public function me(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'role' => $user->role,
                    'dairy_id' => $user->dairy_id,
                    'status' => $user->status,
                ],
                'farmer' => $this->formatFarmerProfile($farmer),
            ],
        ]);
    }

    /**
     * PUT /api/v1/farmer/auth/change-password
     */
    public function changePassword(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        $user->password = Hash::make($validated['new_password']);
        $user->save();

        AuditLog::log('Farmer Password Changed', 'User', $user->id, [
            'farmer_id' => $farmer->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    /**
     * POST /api/v1/farmer/auth/fcm-token
     * Store or refresh the authenticated farmer's Firebase Cloud Messaging token.
     */
    public function updateFcmToken(Request $request)
    {
        $this->resolveAuthenticatedFarmer($request);

        $validated = $request->validate([
            'fcm_token' => 'required|string|min:20|max:512',
        ]);

        $user = $request->user();
        $user->forceFill([
            'fcm_token' => $validated['fcm_token'],
            'fcm_token_updated_at' => now(),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'FCM token saved successfully.',
        ]);
    }

    /**
     * DELETE /api/v1/farmer/auth/fcm-token
     * Clear the authenticated farmer's FCM token (e.g., on logout).
     */
    public function clearFcmToken(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->forceFill([
                'fcm_token' => null,
                'fcm_token_updated_at' => null,
            ])->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'FCM token cleared.',
        ]);
    }

    /**
     * POST /api/v1/farmer/auth/logout
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            // Clear FCM token on logout so logged-out devices don't keep receiving alerts
            if ($request->boolean('clear_fcm_token', true)) {
                $user->forceFill([
                    'fcm_token' => null,
                    'fcm_token_updated_at' => null,
                ])->save();
            }

            if ($request->boolean('all_devices')) {
                $user->tokens()->delete();
            } else {
                $user->currentAccessToken()?->delete();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * POST /api/v1/procurement/farmers/{farmer}/provision-login
     * Admin endpoint to create/link a farmer's Phone + Password login account.
     */
    public function provisionLogin(Request $request, int $farmerId)
    {
        $admin = $request->user();
        if (!$admin || $admin->isFarmer() || $admin->role === 'customer') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Dairy staff/admin access required.',
            ], 403);
        }

        $farmer = Farmer::find($farmerId);
        if (!$farmer) {
            return response()->json([
                'success' => false,
                'message' => 'Farmer not found.',
            ], 404);
        }

        $validated = $request->validate([
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:6|max:100',
        ]);

        $phone = trim($validated['phone'] ?? $farmer->phone ?? '');
        if ($phone === '') {
            return response()->json([
                'success' => false,
                'message' => 'Farmer phone number is required to enable app login.',
            ], 422);
        }

        $normalized = $this->normalizePhone($phone);
        $user = $farmer->user_id ? User::find($farmer->user_id) : null;

        if (!$user) {
            $user = User::where(function ($q) use ($phone, $normalized) {
                $q->where('phone', $phone);
                if (strlen($normalized) === 10) {
                    $q->orWhere('phone', $normalized)
                      ->orWhere('phone', '+91' . $normalized);
                }
            })->first();
        }

        if ($user && !$user->isFarmer()) {
            return response()->json([
                'success' => false,
                'message' => 'This phone number is already used by a non-farmer staff/admin account.',
            ], 422);
        }

        if ($user) {
            $user->phone = $phone;
            $user->name = $farmer->name;
            $user->dairy_id = $farmer->dairy_id;
            $user->password = Hash::make($validated['password']);
            $user->status = 'active';
            $user->save();
        } else {
            $email = 'farmer.' . ($normalized ?: $farmer->id) . '@smartdairywala.com';
            if (User::where('email', $email)->exists()) {
                $email = 'farmer.' . $farmer->id . '.' . time() . '@smartdairywala.com';
            }

            $user = User::create([
                'name' => $farmer->name,
                'email' => $email,
                'phone' => $phone,
                'role' => 'farmer',
                'dairy_id' => $farmer->dairy_id,
                'branch_id' => $farmer->branch_id,
                'status' => 'active',
                'password' => Hash::make($validated['password']),
            ]);
        }

        $farmer->user_id = $user->id;
        if (empty($farmer->phone)) {
            $farmer->phone = $phone;
        }
        $farmer->saveQuietly();

        AuditLog::log('Farmer App Login Provisioned', 'Farmer', $farmer->id, [
            'farmer_code' => $farmer->farmer_code,
            'user_id' => $user->id,
            'phone' => $phone,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Farmer app login enabled successfully.',
            'data' => [
                'farmer_id' => $farmer->id,
                'farmer_code' => $farmer->farmer_code,
                'user_id' => $user->id,
                'phone' => $user->phone,
            ],
        ]);
    }
}
