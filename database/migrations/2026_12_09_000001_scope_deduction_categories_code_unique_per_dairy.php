<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
            Schema::table('deduction_categories', function (Blueprint $table) {
                $table->unique(['dairy_id', 'code'], 'deduction_categories_dairy_code_unique');
            });
        }
    }

    public function down(): void
    {
        // Keep per-dairy composite unique index intact
    }
};
