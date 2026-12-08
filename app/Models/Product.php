<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Traits\BelongsToDairy;

class Product extends Model
{
    use HasFactory, SoftDeletes, BelongsToDairy;

    /**
     * Scope products.code uniqueness per dairy_id so every dairy can have PRD-001 independently.
     */
    public static function ensureScopedCodeSchema(): array
    {
        $logs = [];

        try {
            if (!Schema::hasTable('products')) {
                $logs[] = 'ℹ️ Table `products` does not exist yet.';
                return ['status' => 'success', 'logs' => $logs];
            }

            if (!Schema::hasColumn('products', 'dairy_id')) {
                Schema::table('products', function (Blueprint $table) {
                    $table->unsignedBigInteger('dairy_id')->default(1)->after('id')->index();
                });
                $logs[] = '✅ Added `dairy_id` column to `products` table.';
            } else {
                $logs[] = 'ℹ️ Column `dairy_id` already exists on `products` table.';
            }

            $backfilled = DB::table('products')
                ->whereNull('dairy_id')
                ->orWhere('dairy_id', 0)
                ->update(['dairy_id' => 1]);
            if ($backfilled > 0) {
                $logs[] = "✅ Backfilled {$backfilled} product row(s) with default dairy_id = 1.";
            }

            $driver = DB::getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $indexes = DB::select('SHOW INDEX FROM `products` WHERE Non_unique = 0');
                $byKeyName = [];
                foreach ($indexes as $idx) {
                    $keyName = $idx->Key_name ?? '';
                    if ($keyName === 'PRIMARY') {
                        continue;
                    }
                    $byKeyName[$keyName][] = $idx->Column_name ?? '';
                }

                $hasComposite = false;
                foreach ($byKeyName as $keyName => $cols) {
                    if ($cols === ['code']) {
                        DB::statement("ALTER TABLE `products` DROP INDEX `{$keyName}`");
                        $logs[] = "✅ Dropped old global unique index `{$keyName}` on `products.code`.";
                    }
                    if ($cols === ['dairy_id', 'code']) {
                        $hasComposite = true;
                    }
                }

                if (!$hasComposite) {
                    DB::statement('ALTER TABLE `products` ADD UNIQUE INDEX `products_dairy_code_unique` (`dairy_id`, `code`)');
                    $logs[] = '✅ Added per-dairy composite unique index (`dairy_id`, `code`) on `products`.';
                } else {
                    $logs[] = 'ℹ️ Composite unique index (`dairy_id`, `code`) already active on `products`.';
                }
            }

            return ['status' => 'success', 'logs' => $logs];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'message' => $e->getMessage(), 'logs' => $logs];
        }
    }

    protected $fillable = [
        'dairy_id',
        'category_id',
        'name',
        'code',
        'product_for',
        'product_type',
        'unit',
        'pack_size',
        'price',
        'subscription_price',
        'cost_price',
        'tax_percent',
        'current_stock',
        'min_stock_alert',
        'manage_stock',
        'allow_counter_sales',
        'show_on_customer_app',
        'in_stock',
        'allow_onetime_orders',
        'schedule_booking_cutoff',
        'booking_cutoff_morning_day',
        'booking_cutoff_morning_time',
        'booking_cutoff_evening_day',
        'booking_cutoff_evening_time',
        'allow_subscription',
        'allow_subscription_change',
        'allow_subscription_cancellation',
        'allow_booking_after_subscription',
        'subscription_cutoff_morning_day',
        'subscription_cutoff_morning_time',
        'subscription_cutoff_evening_day',
        'subscription_cutoff_evening_time',
        'image',
        'description',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'subscription_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'current_stock' => 'decimal:2',
        'min_stock_alert' => 'decimal:2',
        'manage_stock' => 'boolean',
        'allow_counter_sales' => 'boolean',
        'show_on_customer_app' => 'boolean',
        'in_stock' => 'boolean',
        'allow_onetime_orders' => 'boolean',
        'schedule_booking_cutoff' => 'boolean',
        'allow_subscription' => 'boolean',
        'allow_subscription_change' => 'boolean',
        'allow_subscription_cancellation' => 'boolean',
        'allow_booking_after_subscription' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function transactions()
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->min_stock_alert;
    }

    /**
     * Determine if this product uses bottle packaging / returnable bottles.
     */
    public function isBottleProduct(): bool
    {
        $unit = strtolower($this->unit ?? '');
        $name = mb_strtolower($this->name ?? '');
        $pack = mb_strtolower($this->pack_size ?? '');

        return $unit === 'bottle'
            || str_contains($unit, 'bottle')
            || str_contains($name, 'bottle')
            || str_contains($name, 'बोतल')
            || str_contains($name, 'chaas')
            || str_contains($name, 'छाछ')
            || str_contains($name, 'buttermilk')
            || str_contains($pack, 'bottle')
            || str_contains($pack, 'बोतल');
    }
}
