<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'billing_cycle',
        'duration_days',
        'badge',
        'subtitle',
        'features',
        'modules',
        'is_trial',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'duration_days' => 'integer',
        'features' => 'array',
        'modules' => 'array',
        'is_trial' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Create subscription_plans table if missing and seed default plans once.
     */
    public static function ensurePlansTableAndSeed(): array
    {
        $logs = [];

        try {
            if (!Schema::hasTable('subscription_plans')) {
                Schema::create('subscription_plans', function (Blueprint $table) {
                    $table->id();
                    $table->string('name');
                    $table->decimal('price', 10, 2)->default(0.00);
                    $table->string('billing_cycle', 60)->default('One Year');
                    $table->integer('duration_days')->default(365);
                    $table->string('badge', 60)->nullable();
                    $table->string('subtitle')->nullable();
                    $table->json('features')->nullable();
                    $table->json('modules')->nullable();
                    $table->boolean('is_trial')->default(false);
                    $table->boolean('is_active')->default(true);
                    $table->integer('sort_order')->default(0);
                    $table->timestamps();
                });
                $logs[] = '✅ Table `subscription_plans` created successfully.';
            } else {
                $logs[] = 'ℹ️ Table `subscription_plans` already exists.';
            }

            if (DB::table('subscription_plans')->count() === 0) {
                $allModules = ['procurement', 'milk_sales', 'fleet', 'products', 'expenses', 'pos_billing', 'delivery', 'staff', 'reports'];
                $coreModules = ['procurement', 'milk_sales', 'pos_billing', 'reports'];

                $defaults = [
                    [
                        'name' => '7 Days Free Trial',
                        'price' => 0.00,
                        'billing_cycle' => '7 Days',
                        'duration_days' => 7,
                        'badge' => 'Free Trial',
                        'subtitle' => 'Try SmartDairyWala risk-free for 7 days',
                        'features' => json_encode([
                            '7 days trial with standard plan all features',
                        ]),
                        'modules' => json_encode($allModules),
                        'is_trial' => true,
                        'is_active' => true,
                        'sort_order' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Standard Plan - One Year - 2500',
                        'price' => 2500.00,
                        'billing_cycle' => 'One Year',
                        'duration_days' => 365,
                        'badge' => 'Standard',
                        'subtitle' => 'Essential dairy collection and billing suite',
                        'features' => json_encode([
                            'One year subscription with core collection & billing features',
                        ]),
                        'modules' => json_encode($coreModules),
                        'is_trial' => false,
                        'is_active' => true,
                        'sort_order' => 2,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Advance Plan - One Year - 3200',
                        'price' => 3200.00,
                        'billing_cycle' => 'One Year',
                        'duration_days' => 365,
                        'badge' => 'Popular',
                        'subtitle' => 'Complete multi-module dairy automation suite',
                        'features' => json_encode([
                            'Standard Plan all features',
                            'Multiple Collection',
                            'Multiple Rate Chart (Fat/SNF)',
                            'Ratechart Download & Print',
                            'Advance, Loans & Deductions',
                            'POS Counter & Can Management',
                            '8-in-1 Smart Dairy Suite',
                            'Staff Role Permissions',
                        ]),
                        'modules' => json_encode($allModules),
                        'is_trial' => false,
                        'is_active' => true,
                        'sort_order' => 3,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ];

                DB::table('subscription_plans')->insert($defaults);
                $logs[] = '✅ Seeded 3 default Subscription Plans (7 Days Free Trial, Standard Plan 2500, Advance Plan 3200).';
            } else {
                $logs[] = 'ℹ️ `subscription_plans` already has ' . DB::table('subscription_plans')->count() . ' plan(s).';
            }

            return [
                'status' => 'success',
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
