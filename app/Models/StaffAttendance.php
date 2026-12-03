<?php

namespace App\Models;

use App\Traits\BelongsToDairy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StaffAttendance extends Model
{
    use HasFactory, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'user_id',
        'date',
        'status',
        'check_in',
        'check_out',
        'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Ensure multi-dairy columns exist on staff_attendances, staff_advances, staff_salaries
     * and backfill dairy_id from each user's dairy_id.
     */
    public static function ensureStaffTables(): array
    {
        $logs = [];
        try {
            foreach (['staff_attendances', 'staff_advances', 'staff_salaries'] as $tableName) {
                if (Schema::hasTable($tableName)) {
                    if (!Schema::hasColumn($tableName, 'dairy_id')) {
                        Schema::table($tableName, function (Blueprint $table) {
                            $table->unsignedBigInteger('dairy_id')->nullable()->index()->after('id');
                        });
                        $logs[] = "✅ Added `dairy_id` column to `{$tableName}`.";
                    } else {
                        $logs[] = "ℹ️ `{$tableName}` already has `dairy_id`.";
                    }

                    // Backfill dairy_id from users table where missing
                    DB::statement("
                        UPDATE `{$tableName}` t
                        LEFT JOIN `users` u ON u.id = t.user_id
                        SET t.dairy_id = COALESCE(u.dairy_id, 1)
                        WHERE t.dairy_id IS NULL
                    ");
                }
            }

            if (Schema::hasTable('users') && !Schema::hasColumn('users', 'permissions')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->json('permissions')->nullable()->after('avatar');
                });
                $logs[] = "✅ Added `permissions` column to `users`.";
            }

            return ['status' => 'success', 'logs' => $logs];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'message' => $e->getMessage(), 'logs' => $logs];
        }
    }
}
