<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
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
                $table->string('status', 20)->default('active'); // active, inactive, suspended
                $table->date('subscription_end_date')->nullable();
                $table->json('settings')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 2. Ensure default Dairy #1 exists
        $dairyExists = DB::table('dairies')->where('id', 1)->exists();
        if (!$dairyExists) {
            DB::table('dairies')->insert([
                'id' => 1,
                'name' => 'Gopal Dudh Dairy',
                'code' => 'GOPAL-01',
                'owner_name' => 'Narendra Malviya',
                'phone' => '9000000002',
                'email' => 'admin@simpledairy.com',
                'address' => 'Plot 42, Dairy Processing Zone, Industrial Area',
                'morning_shift_time' => '06:00 - 09:30',
                'evening_shift_time' => '17:00 - 20:30',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. List of all tenant tables to add dairy_id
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
        ];

        foreach ($tenantTables as $table) {
            if (Schema::hasTable($table)) {
                if (!Schema::hasColumn($table, 'dairy_id')) {
                    Schema::table($table, function (Blueprint $t) {
                        $t->unsignedBigInteger('dairy_id')->nullable()->default(1)->index();
                    });
                }

                // Backfill existing records to Dairy #1
                DB::table($table)->whereNull('dairy_id')->orWhere('dairy_id', 0)->update(['dairy_id' => 1]);
            }
        }

        // Keep super admin users without dairy_id so they can manage all dairies
        if (Schema::hasTable('users')) {
            DB::table('users')->where('role', 'super_admin')->update(['dairy_id' => null]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // We do not drop columns in down to prevent accidental data loss in production
    }
};
