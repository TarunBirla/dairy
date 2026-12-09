<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;
use App\Traits\BelongsToDairy;

class DeductionCategory extends Model
{
    use HasFactory, BelongsToDairy;

    protected static bool $uniqueScopeChecked = false;

    protected $fillable = [
        'dairy_id',
        'name',
        'name_hi',
        'code',
        'description',
        'status',
        'created_by',
    ];

    /**
     * Upgrade old global unique index on `code` to composite unique (`dairy_id`, `code`)
     * so each dairy can independently have categories like `cash`, `cattle_feed`, etc.
     */
    public static function ensurePerDairyCodeUnique(): void
    {
        if (self::$uniqueScopeChecked) {
            return;
        }
        self::$uniqueScopeChecked = true;

        try {
            if (!Schema::hasTable('deduction_categories') || !Schema::hasColumn('deduction_categories', 'dairy_id')) {
                return;
            }

            $driver = DB::getDriverName();
            if (!in_array($driver, ['mysql', 'mariadb'], true)) {
                return;
            }

            $indexes = DB::select('SHOW INDEX FROM `deduction_categories` WHERE Non_unique = 0');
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
                    DB::statement("ALTER TABLE `deduction_categories` DROP INDEX `{$keyName}`");
                }
                if ($cols === ['dairy_id', 'code']) {
                    $hasCompositeUnique = true;
                }
            }

            if (!$hasCompositeUnique) {
                DB::statement('ALTER TABLE `deduction_categories` ADD UNIQUE INDEX `deduction_categories_dairy_code_unique` (`dairy_id`, `code`)');
            }
        } catch (\Throwable $e) {
            // Ignore if already migrated or lacking DDL privileges
        }
    }

    /**
     * Resiliently ensure deduction_categories table exists and default data is seeded
     */
    public static function ensureTableExistsAndSeeded(): void
    {
        try {
            if (!Schema::hasTable('deduction_categories')) {
                Schema::create('deduction_categories', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('dairy_id')->default(1)->index();
                    $table->string('name');
                    $table->string('name_hi')->nullable();
                    $table->string('code');
                    $table->text('description')->nullable();
                    $table->string('status', 20)->default('active'); // active, inactive
                    $table->unsignedBigInteger('created_by')->nullable();
                    $table->timestamps();
                    $table->unique(['dairy_id', 'code'], 'deduction_categories_dairy_code_unique');
                });
                self::$uniqueScopeChecked = true;
            } else {
                self::ensurePerDairyCodeUnique();
            }

            // Seed default categories if table is empty
            if (self::count() === 0) {
                $defaults = [
                    ['name' => 'Cattle Feed', 'name_hi' => 'पशु आहार', 'code' => 'cattle_feed', 'description' => 'Khalli, chokar, cattle feed rations'],
                    ['name' => 'Medicine', 'name_hi' => 'दवाई', 'code' => 'medicine', 'description' => 'Veterinary medicines and supplements'],
                    ['name' => 'Ghee / Butter', 'name_hi' => 'घी / मक्खन', 'code' => 'ghee_butter', 'description' => 'Dairy products taken on credit'],
                    ['name' => 'Doctor Fee', 'name_hi' => 'डॉक्टर शुल्क', 'code' => 'doctor_fee', 'description' => 'Veterinary visit and treatment fees'],
                    ['name' => 'Insurance', 'name_hi' => 'बीमा', 'code' => 'insurance', 'description' => 'Cattle and livestock insurance deduction'],
                    ['name' => 'Advance Recovery', 'name_hi' => 'अग्रिम वसूली', 'code' => 'advance_recovery', 'description' => 'Installment and advance recovery deduction'],
                    ['name' => 'Store Purchase', 'name_hi' => 'स्टोर खरीद', 'code' => 'store_purchase', 'description' => 'Purchases from dairy cooperative store'],
                    ['name' => 'Equipment', 'name_hi' => 'उपकरण / बर्तन', 'code' => 'equipment', 'description' => 'Milk cans, strainers, and dairy equipments'],
                ];

                foreach ($defaults as $item) {
                    self::create([
                        'name' => $item['name'],
                        'name_hi' => $item['name_hi'],
                        'code' => $item['code'],
                        'description' => $item['description'],
                        'status' => 'active',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Ignore in background
        }
    }

    /**
     * Get active categories list formatted for dropdowns
     */
    public static function getActiveList(): array
    {
        self::ensureTableExistsAndSeeded();
        try {
            $categories = self::where('status', 'active')->orderBy('name')->get();
            $list = [];
            foreach ($categories as $cat) {
                $label = $cat->name;
                if (!empty($cat->name_hi)) {
                    $label .= " ({$cat->name_hi})";
                }
                $list[$cat->code] = $label;
            }
            return $list;
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deductions()
    {
        return $this->hasMany(FarmerDeduction::class, 'deduction_type', 'code');
    }
}
