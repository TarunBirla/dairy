<?php

namespace App\Models;

use App\Traits\BelongsToDairy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    use HasFactory, BelongsToDairy;

    protected static ?bool $hasDairyColumn = null;

    protected $fillable = [
        'dairy_id',
        'key',
        'value',
        'group',
    ];

    /**
     * Check (and auto-upgrade once if needed) whether system_settings has dairy_id scoping.
     */
    public static function hasDairyScopeColumn(): bool
    {
        if (self::$hasDairyColumn !== null) {
            return self::$hasDairyColumn;
        }

        try {
            if (!Schema::hasTable('system_settings')) {
                self::$hasDairyColumn = false;
                return false;
            }
            if (!Schema::hasColumn('system_settings', 'dairy_id')) {
                self::ensureScopedSettingsSchema();
            }
            self::$hasDairyColumn = Schema::hasColumn('system_settings', 'dairy_id');
        } catch (\Throwable $e) {
            self::$hasDairyColumn = false;
        }

        return self::$hasDairyColumn;
    }

    /**
     * Upgrade system_settings to support per-dairy isolation:
     * - Add dairy_id column
     * - Drop old global unique constraint on `key`
     * - Backfill existing rows to Dairy #1
     * - Add composite unique constraint on (dairy_id, key)
     */
    public static function ensureScopedSettingsSchema(): array
    {
        $logs = [];

        try {
            if (!Schema::hasTable('system_settings')) {
                Schema::create('system_settings', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('dairy_id')->default(1)->index();
                    $table->string('key');
                    $table->text('value')->nullable();
                    $table->string('group')->default('general');
                    $table->timestamps();
                    $table->unique(['dairy_id', 'key'], 'system_settings_dairy_key_unique');
                });
                self::$hasDairyColumn = true;
                $logs[] = '✅ Table `system_settings` created with per-dairy scoping (`dairy_id`).';
                return ['status' => 'success', 'logs' => $logs];
            }

            if (!Schema::hasColumn('system_settings', 'dairy_id')) {
                Schema::table('system_settings', function (Blueprint $table) {
                    $table->unsignedBigInteger('dairy_id')->default(1)->after('id')->index();
                });
                $logs[] = '✅ Added `dairy_id` column to `system_settings`.';
            } else {
                $logs[] = 'ℹ️ Column `dairy_id` already exists on `system_settings`.';
            }

            $backfilled = DB::table('system_settings')
                ->whereNull('dairy_id')
                ->orWhere('dairy_id', 0)
                ->update(['dairy_id' => 1]);
            if ($backfilled > 0) {
                $logs[] = "✅ Backfilled {$backfilled} existing global setting row(s) to Dairy #1.";
            }

            // Safely replace single-column unique index on `key` with composite unique (dairy_id, key)
            $driver = DB::getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $indexes = DB::select('SHOW INDEX FROM `system_settings` WHERE Non_unique = 0');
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
                    if ($cols === ['key']) {
                        DB::statement("ALTER TABLE `system_settings` DROP INDEX `{$keyName}`");
                        $logs[] = "✅ Dropped old global unique index `{$keyName}` on `system_settings.key`.";
                    }
                    if ($cols === ['dairy_id', 'key']) {
                        $hasCompositeUnique = true;
                    }
                }

                if (!$hasCompositeUnique) {
                    DB::statement('ALTER TABLE `system_settings` ADD UNIQUE INDEX `system_settings_dairy_key_unique` (`dairy_id`, `key`)');
                    $logs[] = '✅ Added composite unique index (`dairy_id`, `key`) on `system_settings`.';
                } else {
                    $logs[] = 'ℹ️ Composite unique index (`dairy_id`, `key`) already active.';
                }
            }

            self::$hasDairyColumn = true;
            return ['status' => 'success', 'logs' => $logs];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'message' => $e->getMessage(), 'logs' => $logs];
        }
    }

    public static function resolveTargetDairyId(?int $dairyId = null): int
    {
        if ($dairyId !== null && $dairyId > 0) {
            return $dairyId;
        }
        return (int) (self::resolveCurrentDairyId() ?? 1);
    }

    public static function get(string $key, $default = null, ?int $dairyId = null)
    {
        try {
            if (self::hasDairyScopeColumn()) {
                $targetDairyId = self::resolveTargetDairyId($dairyId);
                $setting = self::withoutGlobalScope('dairy_scope')
                    ->where('dairy_id', $targetDairyId)
                    ->where('key', $key)
                    ->first();
                return $setting ? $setting->value : $default;
            }

            $setting = self::withoutGlobalScope('dairy_scope')->where('key', $key)->first();
            return $setting ? $setting->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Alias for get()
     */
    public static function getValue(string $key, $default = null, ?int $dairyId = null)
    {
        return self::get($key, $default, $dairyId);
    }

    public static function set(string $key, $value, string $group = 'general', ?int $dairyId = null)
    {
        if (self::hasDairyScopeColumn()) {
            $targetDairyId = self::resolveTargetDairyId($dairyId);
            return self::withoutGlobalScope('dairy_scope')->updateOrCreate(
                ['dairy_id' => $targetDairyId, 'key' => $key],
                ['value' => $value, 'group' => $group]
            );
        }

        return self::withoutGlobalScope('dairy_scope')->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );
    }
}
