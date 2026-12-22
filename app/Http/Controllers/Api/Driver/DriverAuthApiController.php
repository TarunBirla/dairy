<?php

namespace App\Http\Controllers\Api\Driver;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DriverAuthApiController extends BaseDriverApiController
{
    /**
     * POST /api/v1/driver/auth/login
     * Authenticate a driver or delivery boy using phone number and password.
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

        $user = User::whereIn('role', [User::ROLE_DRIVER, User::ROLE_DELIVERY_BOY])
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

        $driver = $this->resolveLinkedDriver($user);

        $deviceName = $validated['device_name'] ?? 'DriverApp-Mobile';
        $token = $user->createToken($deviceName, ['driver:read', 'driver:write'])->plainTextToken;

        AuditLog::log('Driver App Login', 'User', $user->id, [
            'device_name' => $deviceName,
            'driver_id' => $driver?->id,
            'driver_code' => $driver?->driver_code,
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
                'branch_id' => $user->branch_id,
                'status' => $user->status,
            ],
            'driver' => $this->formatDriverProfile($user, $driver),
        ]);
    }

    public function me(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'role' => $user->role,
                'dairy_id' => $user->dairy_id,
                'branch_id' => $user->branch_id,
                'status' => $user->status,
            ],
            'driver' => $this->formatDriverProfile($user, $driver),
        ]);
    }

    public function changePassword(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);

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

        $user->update(['password' => Hash::make($validated['new_password'])]);
        AuditLog::log('Driver Changed Password (App)', 'User', $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    public function updateFcmToken(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $validated = $request->validate([
            'fcm_token' => 'required|string|max:500',
        ]);

        $user->update([
            'fcm_token' => $validated['fcm_token'],
            'fcm_token_updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification token registered.',
        ]);
    }

    public function clearFcmToken(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $user->update([
            'fcm_token' => null,
            'fcm_token_updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification token cleared.',
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }
}
