<?php

namespace App\Http\Controllers\Api\Customer;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CustomerAuthApiController extends BaseCustomerApiController
{
    /**
     * POST /api/v1/customer/auth/login
     * Authenticate a customer using phone number or email and password.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'login' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $identifier = trim((string) ($validated['login'] ?? $validated['phone'] ?? ''));
        if ($identifier === '') {
            return response()->json([
                'success' => false,
                'message' => 'Phone number or email is required.',
            ], 422);
        }

        $normalized = $this->normalizePhone($identifier);

        $user = User::where('role', 'customer')
            ->where(function ($q) use ($identifier, $normalized) {
                $q->where('email', $identifier)
                  ->orWhere('phone', $identifier);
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
                'message' => 'Invalid credentials.',
            ], 401);
        }

        if (($user->status ?? 'active') !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is currently inactive or suspended.',
            ], 403);
        }

        $customer = Customer::withoutGlobalScope('dairy_scope')
            ->with(['dairy', 'branch', 'route', 'addresses'])
            ->where('user_id', $user->id)
            ->first();

        if (!$customer && strlen($normalized) === 10) {
            $customer = Customer::withoutGlobalScope('dairy_scope')
                ->with(['dairy', 'branch', 'route', 'addresses'])
                ->where(function ($q) use ($user) {
                    if ($user->dairy_id) {
                        $q->where('dairy_id', $user->dairy_id);
                    }
                })
                ->where('phone', 'like', "%{$normalized}")
                ->first();

            if ($customer && !$customer->user_id) {
                $customer->user_id = $user->id;
                $customer->saveQuietly();
            }
        }

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'No customer profile is linked to this account.',
            ], 404);
        }

        if (in_array(($customer->status ?? 'active'), ['blocked', 'inactive'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Your customer account is inactive or blocked. Please contact your dairy.',
            ], 403);
        }

        $deviceName = $validated['device_name'] ?? 'CustomerApp-Mobile';
        $token = $user->createToken($deviceName, ['customer:read', 'customer:write'])->plainTextToken;

        AuditLog::log('Customer App Login', 'User', $user->id, [
            'device_name' => $deviceName,
            'customer_id' => $customer->id,
            'customer_code' => $customer->customer_code,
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
            'customer' => $this->formatCustomerProfile($customer),
        ]);
    }

    /**
     * GET /api/v1/customer/auth/me
     */
    public function me(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $user = $request->user();

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'role' => $user->role,
                'dairy_id' => $user->dairy_id,
                'status' => $user->status,
            ],
            'customer' => $this->formatCustomerProfile($customer),
        ]);
    }

    /**
     * PUT /api/v1/customer/auth/change-password
     */
    public function changePassword(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:4|confirmed',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        $user->password = Hash::make($validated['new_password']);
        $user->save();

        AuditLog::log('Customer Changed Password', 'Customer', $customer->id);

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    /**
     * POST /api/v1/customer/auth/logout
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            if ($request->boolean('all_devices')) {
                $user->tokens()->delete();
            } elseif ($user->currentAccessToken()) {
                $user->currentAccessToken()->delete();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }
}
