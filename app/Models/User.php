<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    const ROLE_SUPER_ADMIN = 'super_admin';
    const ROLE_DAIRY_ADMIN = 'dairy_admin';
    const ROLE_BRANCH_MANAGER = 'branch_manager';
    const ROLE_COLLECTION_MANAGER = 'collection_manager';
    const ROLE_COLLECTION_OPERATOR = 'collection_operator';
    const ROLE_ACCOUNTANT = 'accountant';
    const ROLE_DELIVERY_MANAGER = 'delivery_manager';
    const ROLE_DELIVERY_BOY = 'delivery_boy';
    const ROLE_DRIVER = 'driver';
    const ROLE_SALES_OPERATOR = 'sales_operator';
    const ROLE_INVENTORY_MANAGER = 'inventory_manager';
    const ROLE_FARMER = 'farmer';
    const ROLE_CUSTOMER = 'customer';
    const ROLE_SUPPORT_STAFF = 'support_staff';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'dairy_id',
        'branch_id',
        'status',
        'avatar',
        'address',
        'work',
        'joining_date',
        'salary',
        'salary_type',
        'salary_cycle',
        'opening_balance_type',
        'opening_balance',
        'assigned_shift',
        'bank_branch',
        'bank_name',
        'account_number',
        'ifsc_code',
        'permissions',
        'theme_mode',
        'two_factor_otp',
        'otp_expires_at',
        'password',
        'fcm_token',
        'fcm_token_updated_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_otp',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'joining_date' => 'date',
        'salary' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'permissions' => 'array',
    ];

    public function dairy()
    {
        return $this->belongsTo(Dairy::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function farmer()
    {
        return $this->hasOne(Farmer::class);
    }

    public function customer()
    {
        return $this->hasOne(Customer::class);
    }

    public function driver()
    {
        return $this->hasOne(Driver::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isDairyAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_DAIRY_ADMIN]);
    }

    public function isBranchManager(): bool
    {
        return $this->role === self::ROLE_BRANCH_MANAGER;
    }

    public function isCollectionStaff(): bool
    {
        return in_array($this->role, [self::ROLE_COLLECTION_MANAGER, self::ROLE_COLLECTION_OPERATOR]);
    }

    public function isDeliveryStaff(): bool
    {
        return in_array($this->role, [self::ROLE_DELIVERY_MANAGER, self::ROLE_DELIVERY_BOY]);
    }

    public function isAccountant(): bool
    {
        return $this->role === self::ROLE_ACCOUNTANT;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isFarmer(): bool
    {
        return $this->role === self::ROLE_FARMER;
    }

    public function isDriver(): bool
    {
        return in_array($this->role, [self::ROLE_DRIVER, self::ROLE_DELIVERY_BOY]);
    }

    public function hasRole(string|array $roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role, $roles);
        }
        return $this->role === $roles;
    }

    public function canAccessModule(string $moduleCode): bool
    {
        if (!$this->isDairySubscribedTo($moduleCode)) {
            return false;
        }

        // Super Admin (impersonating) & Dairy Admin get full access to all subscribed modules
        if ($this->isDairyAdmin()) {
            return true;
        }

        // Staff users: module is visible in sidebar ONLY if at least 1 sub-module under it is granted
        $catalog = config("permissions.modules.{$moduleCode}.submodules", []);
        foreach (array_keys($catalog) as $subCode) {
            if ($this->hasSubPermission($subCode, 'view')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check strictly whether the active dairy has subscribed to $moduleCode
     */
    public function isDairySubscribedTo(string $moduleCode): bool
    {
        $headerDairyId = request()?->header('X-Active-Dairy-Id');
        $activeDairyId = session('active_dairy_id') ?? ($this->isSuperAdmin() && is_numeric($headerDairyId) ? (int) $headerDairyId : null);

        if ($this->isSuperAdmin() && !$activeDairyId) {
            return false;
        }

        $dairyId = $activeDairyId ?? $this->dairy_id ?? 1;

        $dairy = Dairy::find($dairyId);
        if (!$dairy) {
            return false;
        }

        return $dairy->hasSubscribedModule($moduleCode);
    }

    /**
     * Normalize stored permissions JSON to associative array
     */
    public function getNormalizedPermissions(): array
    {
        $perms = $this->permissions;
        if (is_string($perms)) {
            $perms = json_decode($perms, true) ?: [];
        }
        return is_array($perms) ? $perms : [];
    }

    /**
     * Find parent module code for a given sub-module code
     */
    public static function findParentModuleForSub(string $subCode): ?string
    {
        $modules = config('permissions.modules', []);
        foreach ($modules as $modCode => $modMeta) {
            if (isset($modMeta['submodules'][$subCode])) {
                return $modCode;
            }
        }
        return null;
    }

    /**
     * Granular check for a specific sub-module and action (view, create, edit, delete)
     */
    public function hasSubPermission(string $subCode, string $action = 'view'): bool
    {
        $parentModule = self::findParentModuleForSub($subCode);
        if (!$parentModule || !$this->isDairySubscribedTo($parentModule)) {
            return false;
        }

        if ($this->isDairyAdmin()) {
            return true;
        }

        $perms = $this->getNormalizedPermissions();
        $entry = $perms[$subCode] ?? [];
        if (!is_array($entry)) {
            return false;
        }

        if ($action === 'view') {
            return !empty($entry['view']) || !empty($entry['create']) || !empty($entry['edit']) || !empty($entry['delete']);
        }

        return !empty($entry[$action]);
    }

    /**
     * Check if staff has ONLY view access on a sub-module
     */
    public function isReadOnlyOnSubModule(string $subCode): bool
    {
        if ($this->isDairyAdmin()) {
            return false;
        }
        return $this->hasSubPermission($subCode, 'view')
            && !$this->hasSubPermission($subCode, 'create')
            && !$this->hasSubPermission($subCode, 'edit')
            && !$this->hasSubPermission($subCode, 'delete');
    }

    /**
     * Resolve sub-module permission context for the active HTTP route
     */
    public function resolveRoutePermissionContext(?string $routeName = null): ?array
    {
        $routeName = $routeName ?? request()->route()?->getName();
        if (!$routeName) {
            return null;
        }

        $modules = config('permissions.modules', []);
        foreach ($modules as $modCode => $modMeta) {
            foreach (($modMeta['submodules'] ?? []) as $subCode => $subMeta) {
                foreach (($subMeta['routes'] ?? []) as $pattern) {
                    if (\Illuminate\Support\Str::is($pattern, $routeName)) {
                        $canView = $this->hasSubPermission($subCode, 'view');
                        $canCreate = $this->hasSubPermission($subCode, 'create');
                        $canEdit = $this->hasSubPermission($subCode, 'edit');
                        $canDelete = $this->hasSubPermission($subCode, 'delete');

                        return [
                            'module' => $modCode,
                            'sub_module' => $subCode,
                            'label' => $subMeta['label'] ?? $subCode,
                            'view' => $canView,
                            'create' => $canCreate,
                            'edit' => $canEdit,
                            'delete' => $canDelete,
                            'read_only' => !$this->isDairyAdmin() && $canView && !$canCreate && !$canEdit && !$canDelete,
                        ];
                    }
                }
            }
        }

        return null;
    }

    /**
     * Human-readable summary of staff permissions for table display
     */
    public function getPermissionsSummary(): string
    {
        if ($this->isDairyAdmin()) {
            return 'Full Dairy Access';
        }
        $perms = $this->getNormalizedPermissions();
        $granted = [];
        $modules = config('permissions.modules', []);
        foreach ($modules as $modMeta) {
            foreach (($modMeta['submodules'] ?? []) as $subCode => $subMeta) {
                $entry = $perms[$subCode] ?? [];
                if (!empty($entry['view']) || !empty($entry['create']) || !empty($entry['edit']) || !empty($entry['delete'])) {
                    $actions = [];
                    if (!empty($entry['view'])) $actions[] = 'V';
                    if (!empty($entry['create'])) $actions[] = 'C';
                    if (!empty($entry['edit'])) $actions[] = 'E';
                    if (!empty($entry['delete'])) $actions[] = 'D';
                    $granted[] = ($subMeta['label'] ?? $subCode) . ' [' . implode('/', $actions) . ']';
                }
            }
        }

        if (empty($granted)) {
            return 'No Modules Assigned';
        }
        if (count($granted) <= 2) {
            return implode(', ', $granted);
        }
        return $granted[0] . ', ' . $granted[1] . ' +' . (count($granted) - 2) . ' more';
    }

    public function getRoleBadgeClassAttribute(): string
    {
        return match($this->role) {
            'super_admin' => 'bg-purple-100 text-purple-800 border-purple-200',
            'dairy_admin' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'branch_manager', 'collection_manager' => 'bg-blue-100 text-blue-800 border-blue-200',
            'collection_operator' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
            'accountant' => 'bg-amber-100 text-amber-800 border-amber-200',
            'delivery_manager', 'delivery_boy' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            'sales_operator' => 'bg-teal-100 text-teal-800 border-teal-200',
            'farmer' => 'bg-lime-100 text-lime-800 border-lime-200',
            'customer' => 'bg-gray-100 text-gray-800 border-gray-200',
            default => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    }

    protected static ?bool $hasThemeColCache = null;

    public static function hasThemeColumn(): bool
    {
        if (self::$hasThemeColCache !== null) {
            return self::$hasThemeColCache;
        }
        try {
            return self::$hasThemeColCache = \Illuminate\Support\Facades\Schema::hasTable('users')
                && \Illuminate\Support\Facades\Schema::hasColumn('users', 'theme_mode');
        } catch (\Throwable $e) {
            return self::$hasThemeColCache = false;
        }
    }

    /**
     * Resolve effective theme mode ('light' by default) for the logged-in user/dairy.
     */
    public function resolvedThemeMode(): string
    {
        try {
            $mode = $this->theme_mode ?? null;
            if (in_array($mode, ['light', 'dark'], true)) {
                return $mode;
            }
            if ($this->dairy_id && \Illuminate\Support\Facades\Schema::hasColumn('dairies', 'theme_mode')) {
                $dairyMode = Dairy::where('id', $this->dairy_id)->value('theme_mode');
                if (in_array($dairyMode, ['light', 'dark'], true)) {
                    return $dairyMode;
                }
            }
        } catch (\Throwable $e) {
            // Safe fallback before migration runs
        }
        return 'light';
    }

    /**
     * Add theme_mode ('light' default) to users and dairies tables safely.
     */
    public static function ensureThemeSchema(): array
    {
        $logs = [];
        try {
            foreach (['users', 'dairies'] as $tableName) {
                if (\Illuminate\Support\Facades\Schema::hasTable($tableName)) {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn($tableName, 'theme_mode')) {
                        \Illuminate\Support\Facades\Schema::table($tableName, function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->string('theme_mode', 10)->default('light');
                        });
                        $logs[] = "✅ Added `theme_mode` column (default: 'light') to `{$tableName}`.";
                    } else {
                        $logs[] = "ℹ️ Column `theme_mode` already exists on `{$tableName}`.";
                    }

                    $backfilled = \Illuminate\Support\Facades\DB::table($tableName)
                        ->whereNull('theme_mode')
                        ->orWhereNotIn('theme_mode', ['light', 'dark'])
                        ->update(['theme_mode' => 'light']);
                    if ($backfilled > 0) {
                        $logs[] = "✅ Set default 'light' theme on {$backfilled} record(s) in `{$tableName}`.";
                    }
                }
            }
            self::$hasThemeColCache = true;
            return [
                'status' => 'success',
                'message' => 'Theme mode columns (light/dark) synced successfully!',
                'logs' => $logs,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'logs' => $logs,
            ];
        }
    }
}
