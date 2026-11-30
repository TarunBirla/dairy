<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DairySubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'dairy_id',
        'plan_name',
        'modules',
        'start_date',
        'end_date',
        'price_per_month',
        'total_amount',
        'payment_status',
        'status',
        'notes',
    ];

    protected $casts = [
        'modules' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'price_per_month' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function dairy()
    {
        return $this->belongsTo(Dairy::class);
    }

    public function payments()
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function hasModule(string $moduleCode): bool
    {
        $modules = $this->modules ?? [];
        if (is_string($modules)) {
            $modules = json_decode($modules, true) ?: [];
        }
        if (!is_array($modules)) {
            return false;
        }
        $target = strtolower(trim($moduleCode));
        foreach ($modules as $m) {
            if (strtolower(trim((string)$m)) === $target) {
                return true;
            }
        }
        return false;
    }

    /**
     * Resiliently ensure tables exist and initial default modules & Dairy #1 are seeded
     */
    public static function ensureTablesAndSeed(): array
    {
        $logs = [];

        try {
            // 1. Subscription Modules Table
            if (!Schema::hasTable('subscription_modules')) {
                Schema::create('subscription_modules', function (Blueprint $table) {
                    $table->id();
                    $table->string('code')->unique();
                    $table->string('name');
                    $table->string('name_hi')->nullable();
                    $table->text('description')->nullable();
                    $table->string('icon')->default('box');
                    $table->decimal('monthly_price', 10, 2)->default(300.00);
                    $table->string('status', 20)->default('active');
                    $table->timestamps();
                });
                $logs[] = "✅ Table `subscription_modules` created.";
            }

            // Seed modules if empty
            if (DB::table('subscription_modules')->count() === 0) {
                $modules = [
                    [
                        'code' => 'procurement',
                        'name' => 'Milk Procurement & Farmers',
                        'name_hi' => 'दूध संकलन व किसान मास्टर',
                        'description' => 'Milk Collection, Farmers Master, Smart Dairy Suite 8-in-1, Rate Charts, Settlements, Advances, Deductions & Invoices',
                        'icon' => 'milk',
                        'monthly_price' => 500.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'code' => 'milk_sales',
                        'name' => 'Milk Wholesale Sales & Buyers',
                        'name_hi' => 'दूध थोक बिक्री व खरीदार',
                        'description' => 'Milk Sales Slips, Buyer Master, Buyer Khata, Customer Bill, Sale Rate Charts & Sales Reports',
                        'icon' => 'shopping-cart',
                        'monthly_price' => 300.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'code' => 'pos_billing',
                        'name' => 'POS Counter Billing & Retail Sales',
                        'name_hi' => 'POS काउंटर बिलिंग व बिक्री',
                        'description' => 'POS Terminal, Counter Cashbook, Customers List, Customer Groups, Vacations, Product Pre-booking & Invoices',
                        'icon' => 'store',
                        'monthly_price' => 400.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'code' => 'delivery',
                        'name' => 'Home Delivery & Milk Dispatch',
                        'name_hi' => 'घर-घर डिलीवरी व डिस्पैच',
                        'description' => 'Vehicle Loading/Unloading, Bulk Milk Dispatch, Live Delivery Board, Delivery Boy Mobile App & Routes',
                        'icon' => 'truck',
                        'monthly_price' => 400.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'code' => 'products',
                        'name' => 'Products & Inventory Ledger',
                        'name_hi' => 'उत्पाद व इन्वेंटरी स्टॉक',
                        'description' => 'Products Catalog, Product Categories, Purchase/Inward, Product Sales, Stock Ledger, Bottle Tracking & Dealers',
                        'icon' => 'boxes',
                        'monthly_price' => 300.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'code' => 'fleet',
                        'name' => 'Fleet, Vehicles & Drivers',
                        'name_hi' => 'वाहन व ड्राइवर प्रबंधन',
                        'description' => 'Driver Master, Vehicle Master, Fleet Tracking & Vehicle Advance/Repayments',
                        'icon' => 'car',
                        'monthly_price' => 200.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'code' => 'expenses',
                        'name' => 'Finance & Daily Expenses',
                        'name_hi' => 'खर्च व लाभ-हानि रिपोर्ट',
                        'description' => 'Daily Dairy Expenses, Expense Categories & Profit / Loss Statement',
                        'icon' => 'credit-card',
                        'monthly_price' => 200.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'code' => 'staff',
                        'name' => 'Staff & HR Management',
                        'name_hi' => 'कर्मचारी, हाजिरी व वेतन',
                        'description' => 'Staff Members, Daily Attendance, Staff Advance Loans & Monthly Salary Generation',
                        'icon' => 'users',
                        'monthly_price' => 200.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'code' => 'reports',
                        'name' => 'Reports & Analytics',
                        'name_hi' => 'रिपोर्ट्स व ऑडिट लॉग्स',
                        'description' => 'Collection Analytics, Financial Summaries, Support Tickets & Full Audit Trails',
                        'icon' => 'bar-chart-3',
                        'monthly_price' => 200.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ];
                DB::table('subscription_modules')->insert($modules);
                $logs[] = "✅ 9 Standard Subscription Modules seeded.";
            }

            // 2. Dairy Subscriptions Table
            if (!Schema::hasTable('dairy_subscriptions')) {
                Schema::create('dairy_subscriptions', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('dairy_id')->index();
                    $table->string('plan_name')->default('Enterprise Full Suite');
                    $table->json('modules');
                    $table->date('start_date');
                    $table->date('end_date');
                    $table->decimal('price_per_month', 10, 2)->default(0.00);
                    $table->decimal('total_amount', 10, 2)->default(0.00);
                    $table->string('payment_status', 20)->default('paid');
                    $table->string('status', 20)->default('active');
                    $table->text('notes')->nullable();
                    $table->timestamps();
                });
                $logs[] = "✅ Table `dairy_subscriptions` created.";
            }

            // Ensure Dairy #1 has full active subscription
            $dairy1Sub = DB::table('dairy_subscriptions')->where('dairy_id', 1)->first();
            $allModuleCodes = ['procurement', 'milk_sales', 'pos_billing', 'delivery', 'products', 'fleet', 'expenses', 'staff', 'reports'];
            if (!$dairy1Sub) {
                DB::table('dairy_subscriptions')->insert([
                    'dairy_id' => 1,
                    'plan_name' => 'Full Enterprise Suite (Primary Dairy)',
                    'modules' => json_encode($allModuleCodes),
                    'start_date' => Carbon::now()->subMonths(6)->toDateString(),
                    'end_date' => Carbon::now()->addYears(5)->toDateString(),
                    'price_per_month' => 2700.00,
                    'total_amount' => 0.00,
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'notes' => 'Primary Dairy #1 Lifetime Unlimited Plan',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $logs[] = "✅ Dairy #1 (Gopal Dudh Dairy) assigned Full Lifetime Subscription for all 9 modules.";
            }

            // 3. Subscription Payments Table
            if (!Schema::hasTable('subscription_payments')) {
                Schema::create('subscription_payments', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('dairy_id')->index();
                    $table->unsignedBigInteger('dairy_subscription_id')->nullable()->index();
                    $table->string('payment_number')->unique();
                    $table->decimal('amount', 10, 2);
                    $table->date('payment_date');
                    $table->string('payment_method', 30)->default('cash');
                    $table->string('transaction_id')->nullable();
                    $table->string('status', 20)->default('completed');
                    $table->text('notes')->nullable();
                    $table->unsignedBigInteger('received_by')->nullable();
                    $table->timestamps();
                });
                $logs[] = "✅ Table `subscription_payments` created.";
            }

            return [
                'status' => 'success',
                'message' => 'Subscription tables and default modules setup executed successfully!',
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
