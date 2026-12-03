<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Dairy;
use App\Models\DairySubscription;
use App\Models\SubscriptionModule;
use App\Models\AuditLog;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Carbon\Carbon;

class AuthApiController extends Controller
{
    public function __construct()
    {
        $this->ensureSanctumTableExists();
    }

    /**
     * Defensively ensure personal_access_tokens table exists for Bearer tokens.
     */
    private function ensureSanctumTableExists(): void
    {
        try {
            if (!Schema::hasTable('personal_access_tokens')) {
                Schema::create('personal_access_tokens', function (Blueprint $table) {
                    $table->id();
                    $table->morphs('tokenable');
                    $table->string('name');
                    $table->string('token', 64)->unique();
                    $table->text('abilities')->nullable();
                    $table->timestamp('last_used_at')->nullable();
                    $table->timestamp('expires_at')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Ignore in constructor
        }
    }

    /**
     * Build rich user payload matching web session capabilities & module subscriptions.
     */
    protected function buildUserPayload(User $user, ?int $impersonatedDairyId = null): array
    {
        $allModuleCodes = [
            'procurement', 'milk_sales', 'fleet', 'products',
            'expenses', 'pos_billing', 'delivery', 'staff', 'reports',
        ];

        $effectiveDairyId = null;
        if ($user->isSuperAdmin() && $impersonatedDairyId) {
            $effectiveDairyId = $impersonatedDairyId;
        } elseif ($user->dairy_id) {
            $effectiveDairyId = (int) $user->dairy_id;
        } elseif (!$user->isSuperAdmin()) {
            $effectiveDairyId = 1;
        }

        $dairy = $effectiveDairyId ? Dairy::find($effectiveDairyId) : null;

        $subscribedModules = [];
        if ($user->isSuperAdmin() && !$impersonatedDairyId) {
            $subscribedModules = [];
        } elseif ($dairy) {
            foreach ($allModuleCodes as $code) {
                if ($dairy->hasSubscribedModule($code)) {
                    $subscribedModules[] = $code;
                }
            }
        } else {
            $subscribedModules = $allModuleCodes;
        }

        $unreadNotifications = 0;
        try {
            if (Schema::hasTable('notifications')) {
                $unreadNotifications = Notification::where('status', '!=', 'read')->count();
            }
        } catch (\Throwable $e) {}

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'is_super_admin' => $user->isSuperAdmin(),
            'is_dairy_admin' => $user->isDairyAdmin(),
            'dairy_id' => $user->dairy_id,
            'active_dairy_id' => $effectiveDairyId,
            'dairy_name' => $dairy ? $dairy->name : 'Smart Dairy Platform',
            'dairy_code' => $dairy ? $dairy->code : null,
            'dairy' => $dairy ? [
                'id' => $dairy->id,
                'name' => $dairy->name,
                'code' => $dairy->code,
                'city' => $dairy->city,
                'state' => $dairy->state,
                'status' => $dairy->status,
            ] : null,
            'branch_id' => $user->branch_id,
            'status' => $user->status,
            'permissions' => $user->permissions ?? [],
            'subscribed_modules' => $subscribedModules,
            'unread_notifications_count' => $unreadNotifications,
        ];
    }

    /**
     * POST /api/v1/auth/login
     * Authenticate user (email or phone) and issue a Sanctum Bearer Token.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'login' => 'nullable|string',
            'email' => 'nullable|string',
            'phone' => 'nullable|string',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $loginIdentifier = trim($validated['login'] ?? $validated['email'] ?? $validated['phone'] ?? '');
        if ($loginIdentifier === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please provide login (email or phone) and password.',
            ], 422);
        }

        $user = User::where('email', $loginIdentifier)
            ->orWhere('phone', $loginIdentifier)
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials provided.',
            ], 401);
        }

        if (($user->status ?? 'active') !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is currently inactive or suspended.',
            ], 403);
        }

        $deviceName = $validated['device_name'] ?? 'DairyAdmin-API';
        $abilities = $user->isDairyAdmin() ? ['*'] : ['procurement:read', 'procurement:write'];
        $token = $user->createToken($deviceName, $abilities)->plainTextToken;

        AuditLog::log('API Bearer Token Issued', 'User', $user->id, [
            'device_name' => $deviceName,
            'role' => $user->role,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Authenticated successfully.',
            'token_type' => 'Bearer',
            'access_token' => $token,
            'user' => $this->buildUserPayload($user),
        ]);
    }

    /**
     * POST /api/v1/auth/register
     * Register a new Dairy + Dairy Admin account with 14-day full trial.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:users,phone',
            'email' => 'nullable|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'dairy_name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'device_name' => 'nullable|string|max:100',
        ]);

        $email = !empty($validated['email'])
            ? $validated['email']
            : ('dairy.' . preg_replace('/[^0-9]/', '', $validated['phone']) . '@smartdairywala.com');

        if (User::where('email', $email)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'An account with this email or phone already exists.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            Dairy::ensureMultiDairySetup();
            DairySubscription::ensureTablesAndSeed();

            $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['dairy_name']), 0, 5)) . '-' . rand(100, 999);
            $dairy = Dairy::create([
                'name' => $validated['dairy_name'],
                'code' => $code,
                'owner_name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $email,
                'city' => $validated['location'] ?? null,
                'status' => 'active',
                'subscription_end_date' => Carbon::today()->addDays(14)->toDateString(),
            ]);

            $allModules = SubscriptionModule::where('status', 'active')->pluck('code')->toArray();
            if (empty($allModules)) {
                $allModules = ['procurement', 'milk_sales', 'fleet', 'products', 'expenses', 'pos_billing', 'delivery', 'staff', 'reports'];
            }

            DairySubscription::create([
                'dairy_id' => $dairy->id,
                'plan_name' => '14-Day Free Trial (Full Suite)',
                'modules' => $allModules,
                'start_date' => Carbon::today()->toDateString(),
                'end_date' => Carbon::today()->addDays(14)->toDateString(),
                'price_per_month' => 0.00,
                'total_amount' => 0.00,
                'payment_status' => 'paid',
                'status' => 'active',
                'notes' => 'Self-registered via Mobile App',
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $email,
                'phone' => $validated['phone'],
                'role' => User::ROLE_DAIRY_ADMIN,
                'dairy_id' => $dairy->id,
                'status' => 'active',
                'password' => Hash::make($validated['password']),
            ]);

            $token = $user->createToken($validated['device_name'] ?? 'DairyWalaApp', ['*'])->plainTextToken;

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Dairy registered successfully!',
                'token_type' => 'Bearer',
                'access_token' => $token,
                'user' => $this->buildUserPayload($user),
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/v1/auth/me
     * Return currently authenticated user profile & active dairy modules.
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $headerDairyId = $request->header('X-Active-Dairy-Id');
        $impersonatedId = ($user->isSuperAdmin() && is_numeric($headerDairyId)) ? (int) $headerDairyId : null;

        return response()->json([
            'success' => true,
            'user' => $this->buildUserPayload($user, $impersonatedId),
        ]);
    }

    /**
     * PUT /api/v1/auth/profile
     * Update authenticated user's name, phone, and optionally password.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20|unique:users,phone,' . $user->id,
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $user->name = $validated['name'];
        if (!empty($validated['phone'])) {
            $user->phone = $validated['phone'];
        }
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();

        AuditLog::log('Profile Updated (API)', 'User', $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'user' => $this->buildUserPayload($user),
        ]);
    }

    /**
     * POST /api/v1/auth/logout
     * Revoke current Bearer token (or all tokens if all_devices=true).
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        if ($request->boolean('all_devices')) {
            $user->tokens()->delete();
        } else {
            $user->currentAccessToken()?->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out and Bearer token revoked successfully.',
        ]);
    }
}
