<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class Dairy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'owner_name',
        'phone',
        'email',
        'address',
        'city',
        'state',
        'pincode',
        'morning_shift_time',
        'evening_shift_time',
        'status', // active, inactive, suspended
        'subscription_end_date',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'subscription_end_date' => 'date',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function farmers()
    {
        return $this->hasMany(Farmer::class);
    }

    public function collections()
    {
        return $this->hasMany(MilkCollection::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function posOrders()
    {
        return $this->hasMany(PosOrder::class);
    }

    public function rateCharts()
    {
        return $this->hasMany(RateChart::class);
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(DairySubscription::class);
    }

    public function activeSubscription(): ?DairySubscription
    {
        $sub = $this->subscriptions()
            ->where('status', 'active')
            ->whereDate('end_date', '>=', \Carbon\Carbon::today())
            ->latest('id')
            ->first();

        if (!$sub) {
            $sub = $this->subscriptions()
                ->where('status', 'active')
                ->latest('id')
                ->first();
        }

        return $sub;
    }

    public function hasSubscribedModule(string $moduleCode): bool
    {
        $sub = $this->activeSubscription();
        if (!$sub) {
            // If this is Dairy #1 and no subscription record has been created yet, allow full access as default
            if ($this->id == 1 && \App\Models\DairySubscription::where('dairy_id', 1)->count() === 0) {
                return true;
            }
            return false;
        }

        return $sub->hasModule($moduleCode);
    }

    /**
     * Get the currently active Dairy instance
     */
    public static function current(): ?self
    {
        $id = null;
        $headerDairyId = request()?->header('X-Active-Dairy-Id');
        if (session()->has('active_dairy_id')) {
            $id = (int) session('active_dairy_id');
        } elseif (!empty($headerDairyId) && is_numeric($headerDairyId) && (!auth()->check() || auth()->user()->isSuperAdmin())) {
            $id = (int) $headerDairyId;
        } elseif (auth()->check()) {
            $user = auth()->user();
            if ($user->dairy_id) {
                $id = (int) $user->dairy_id;
            }
        }

        if (!$id) {
            $id = 1; // Fallback to default dairy
        }

        try {
            return self::find($id) ?? self::first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Resiliently ensure multi-dairy table, columns, Dairy #1, and backfills are complete
     */
    public static function ensureMultiDairySetup(): array
    {
        $logs = [];

        try {
            // 1. Create dairies table if not exists
            if (!Schema::hasTable('dairies')) {
                Schema::create('dairies', function (Blueprint $table) {
                    $table->id();
                    $table->string('name');
                    $table->string('code')->unique();
                    $table->string('owner_name')->nullable();
                    $table->string('phone')->nullable();
                    $table->string('email')->nullable();
                    $table->text('address')->nullable();
                    $table->string('city')->nullable();
                    $table->string('state')->nullable();
                    $table->string('pincode')->nullable();
                    $table->string('morning_shift_time')->default('06:00 - 09:30')->nullable();
                    $table->string('evening_shift_time')->default('17:00 - 20:30')->nullable();
                    $table->string('status', 20)->default('active');
                    $table->date('subscription_end_date')->nullable();
                    $table->json('settings')->nullable();
                    $table->timestamps();
                    $table->softDeletes();
                });
                $logs[] = "✅ Table `dairies` created successfully.";
            } else {
                $logs[] = "ℹ️ Table `dairies` already exists.";
            }

            // 2. Ensure default Dairy #1 exists
            $dairy1 = self::withTrashed()->find(1);
            if (!$dairy1) {
                // Get existing dairy name from SystemSetting if available
                $dairyName = 'SmartDairyWala';
                $ownerName = 'Narendra Malviya';
                $phone = '9000000002';
                $email = 'admin@smartdairywala.com';
                $address = 'Plot 42, Dairy Processing Zone, Industrial Area';

                try {
                    if (class_exists(SystemSetting::class)) {
                        $dairyName = SystemSetting::get('dairy_name', $dairyName);
                        $ownerName = SystemSetting::get('owner_name', $ownerName);
                        $phone = SystemSetting::get('phone', $phone);
                        $email = SystemSetting::get('email', $email);
                        $address = SystemSetting::get('address', $address);
                    }
                } catch (\Throwable $ignored) {}

                DB::table('dairies')->insert([
                    'id' => 1,
                    'name' => $dairyName,
                    'code' => 'SMART-01',
                    'owner_name' => $ownerName,
                    'phone' => $phone,
                    'email' => $email,
                    'address' => $address,
                    'morning_shift_time' => '06:00 - 09:30',
                    'evening_shift_time' => '17:00 - 20:30',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $logs[] = "✅ Default Dairy #1 ('{$dairyName}') created.";
            } else {
                if ($dairy1->trashed()) {
                    $dairy1->restore();
                }
                $logs[] = "ℹ️ Default Dairy #1 exists: '{$dairy1->name}'.";
            }

            // 3. Add dairy_id column to all tenant tables & backfill
            $tenantTables = [
                'users',
                'branches',
                'collection_centers',
                'pos_counters',
                'rate_charts',
                'farmers',
                'milk_collections',
                'farmer_advances',
                'farmer_settlements',
                'delivery_routes',
                'customers',
                'subscriptions',
                'daily_deliveries',
                'categories',
                'products',
                'pos_orders',
                'counter_cashbooks',
                'invoices',
                'payments',
                'expense_categories',
                'expenses',
                'support_tickets',
                'customer_groups',
                'milk_dispatches',
                'product_bookings',
                'dealers',
                'dealer_purchases',
                'dealer_payments',
                'product_sales',
                'farmer_deductions',
                'farmer_invoices',
                'milk_sales',
                'vehicles',
                'buyers',
                'buyer_invoices',
                'buyer_payments',
                'drivers',
                'vehicle_advances',
                'product_loads',
                'farmer_emergency_funds',
                'farmer_wallets',
                'deduction_categories',
                'system_settings',
            ];

            $updatedTables = 0;
            $addedColumns = 0;

            foreach ($tenantTables as $table) {
                if (Schema::hasTable($table)) {
                    if (!Schema::hasColumn($table, 'dairy_id')) {
                        Schema::table($table, function (Blueprint $t) {
                            $t->unsignedBigInteger('dairy_id')->nullable()->default(1)->index();
                        });
                        $addedColumns++;
                    }

                    // Backfill existing records with null or 0 to Dairy #1
                    $affected = DB::table($table)
                        ->whereNull('dairy_id')
                        ->orWhere('dairy_id', 0)
                        ->update(['dairy_id' => 1]);

                    if ($affected > 0) {
                        $updatedTables++;
                    }
                }
            }

            $logs[] = "✅ Verified {$addedColumns} new column(s); backfilled records across {$updatedTables} table(s) to Dairy #1.";

            // 4. Ensure Super Admin account
            if (Schema::hasTable('users')) {
                // Ensure super_admin has dairy_id = null
                DB::table('users')->where('role', 'super_admin')->update(['dairy_id' => null]);

                $hasSuperAdmin = DB::table('users')->where('role', 'super_admin')->exists();
                if (!$hasSuperAdmin) {
                    DB::table('users')->insert([
                        'name' => 'System SuperAdmin',
                        'email' => 'superadmin@simpledairy.com',
                        'phone' => '9000000001',
                        'role' => 'super_admin',
                        'password' => Hash::make('password'),
                        'status' => 'active',
                        'dairy_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $logs[] = "✅ Created default Super Admin user: superadmin@simpledairy.com / password";
                } else {
                    $logs[] = "ℹ️ Super Admin user exists.";
                }

                // Ensure existing dairy admin has dairy_id = 1
                DB::table('users')
                    ->whereIn('role', ['dairy_admin', 'branch_manager', 'collection_operator', 'accountant', 'delivery_manager', 'delivery_boy', 'sales_operator'])
                    ->whereNull('dairy_id')
                    ->update(['dairy_id' => 1]);
            }

            return [
                'status' => 'success',
                'message' => 'Multi-Dairy setup executed successfully! All tables and default Dairy #1 are ready.',
                'logs' => $logs,
                'dairies_count' => self::count(),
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
