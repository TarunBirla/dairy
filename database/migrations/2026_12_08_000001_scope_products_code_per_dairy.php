<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        if (!Schema::hasColumn('products', 'dairy_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedBigInteger('dairy_id')->default(1)->after('id')->index();
            });
        }

        DB::table('products')->whereNull('dairy_id')->orWhere('dairy_id', 0)->update(['dairy_id' => 1]);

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
                }
                if ($cols === ['dairy_id', 'code']) {
                    $hasComposite = true;
                }
            }

            if (!$hasComposite) {
                DB::statement('ALTER TABLE `products` ADD UNIQUE INDEX `products_dairy_code_unique` (`dairy_id`, `code`)');
            }
        }
    }

    public function down(): void
    {
        // Keep per-dairy unique index non-destructive
    }
};
