<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Traits\BelongsToDairy;

class Dealer extends Model
{
    use HasFactory, SoftDeletes, BelongsToDairy;

    protected static bool $uniqueScopeChecked = false;

    protected $fillable = [
        'dairy_id',
        'code',
        'name',
        'phone',
        'email',
        'address',
        'details',
        'bank_name',
        'account_number',
        'ifsc_code',
        'branch',
        'status',
    ];

    /**
     * Upgrade old global unique index on `code` to composite unique (`dairy_id`, `code`)
     * so each dairy can independently use dealer codes like 001, 002, etc.
     */
    public static function ensurePerDairyCodeUnique(): void
    {
        if (self::$uniqueScopeChecked) {
            return;
        }
        self::$uniqueScopeChecked = true;

        try {
            if (!Schema::hasTable('dealers') || !Schema::hasColumn('dealers', 'dairy_id')) {
                return;
            }

            $driver = DB::getDriverName();
            if (!in_array($driver, ['mysql', 'mariadb'], true)) {
                return;
            }

            $indexes = DB::select('SHOW INDEX FROM `dealers` WHERE Non_unique = 0');
            $byKeyName = [];
            foreach ($indexes as $idx) {
                $keyName = $idx->Key_name ?? '';
                if ($keyName === 'PRIMARY') {
                    continue;
                }
                $byKeyName[$keyName][] = $idx->Column_name ?? '';
            }

            $hasCompositeUnique = false;
            foreach ($byKeyName as $keyName => $cols) {
                if ($cols === ['code']) {
                    DB::statement("ALTER TABLE `dealers` DROP INDEX `{$keyName}`");
                }
                if ($cols === ['dairy_id', 'code']) {
                    $hasCompositeUnique = true;
                }
            }

            if (!$hasCompositeUnique) {
                DB::statement('ALTER TABLE `dealers` ADD UNIQUE INDEX `dealers_dairy_code_unique` (`dairy_id`, `code`)');
            }
        } catch (\Throwable $e) {
            // Ignore if already migrated or lacking DDL privileges
        }
    }

    /**
     * Generate the next unique sequential dealer code for the current dairy.
     */
    public static function generateNextCode(?int $dairyId = null): string
    {
        self::ensurePerDairyCodeUnique();
        $dairyId = $dairyId ?? self::resolveCurrentDairyId() ?? 1;

        $count = self::withoutGlobalScopes()->withTrashed()->where('dairy_id', $dairyId)->count();
        $nextNum = $count + 1;
        do {
            $code = str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            $exists = self::withoutGlobalScopes()
                ->withTrashed()
                ->where('dairy_id', $dairyId)
                ->where('code', $code)
                ->exists();
            $nextNum++;
        } while ($exists);

        return $code;
    }

    public function purchases()
    {
        return $this->hasMany(ProductPurchase::class);
    }

    public function payments()
    {
        return $this->hasMany(DealerPayment::class);
    }

    /**
     * Total amount purchased from this dealer
     */
    public function getTotalPurchasedAttribute()
    {
        return (float) $this->purchases()->sum('total_amount');
    }

    /**
     * Total amount paid to this dealer across purchase receipts and payment entries
     */
    public function getTotalPaidAttribute()
    {
        $purchasePaid = (float) $this->purchases()->sum('paid_amount');
        $directPayments = (float) $this->payments()->sum('pay_amount');
        return $purchasePaid + $directPayments;
    }

    /**
     * Current outstanding dues payable to dealer
     */
    public function getDuesAmountAttribute()
    {
        $dues = $this->total_purchased - $this->total_paid;
        return max(0, $dues);
    }
}
