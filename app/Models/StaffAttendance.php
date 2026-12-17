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

            if (Schema::hasTable('users')) {
                if (!Schema::hasColumn('users', 'permissions')) {
                    Schema::table('users', function (Blueprint $table) {
                        $table->json('permissions')->nullable()->after('avatar');
                    });
                    $logs[] = "✅ Added `permissions` column to `users`.";
                }

                $staffProfileColumns = [
                    'address' => fn (Blueprint $t) => $t->text('address')->nullable()->after('avatar'),
                    'work' => fn (Blueprint $t) => $t->string('work', 120)->nullable()->after('address'),
                    'joining_date' => fn (Blueprint $t) => $t->date('joining_date')->nullable()->after('work'),
                    'salary' => fn (Blueprint $t) => $t->decimal('salary', 12, 2)->default(0)->after('joining_date'),
                    'salary_type' => fn (Blueprint $t) => $t->string('salary_type', 50)->nullable()->after('salary'),
                    'salary_cycle' => fn (Blueprint $t) => $t->string('salary_cycle', 50)->nullable()->after('salary_type'),
                    'opening_balance_type' => fn (Blueprint $t) => $t->string('opening_balance_type', 40)->nullable()->after('salary_cycle'),
                    'opening_balance' => fn (Blueprint $t) => $t->decimal('opening_balance', 12, 2)->default(0)->after('opening_balance_type'),
                    'assigned_shift' => fn (Blueprint $t) => $t->string('assigned_shift', 40)->nullable()->after('opening_balance'),
                    'bank_branch' => fn (Blueprint $t) => $t->string('bank_branch', 150)->nullable()->after('assigned_shift'),
                    'bank_name' => fn (Blueprint $t) => $t->string('bank_name', 150)->nullable()->after('bank_branch'),
                    'account_number' => fn (Blueprint $t) => $t->string('account_number', 80)->nullable()->after('bank_name'),
                    'ifsc_code' => fn (Blueprint $t) => $t->string('ifsc_code', 40)->nullable()->after('account_number'),
                ];

                $addedUserCols = 0;
                foreach ($staffProfileColumns as $col => $callback) {
                    if (!Schema::hasColumn('users', $col)) {
                        Schema::table('users', $callback);
                        $addedUserCols++;
                        $logs[] = "✅ Added `{$col}` column to `users`.";
                    }
                }
                if ($addedUserCols === 0) {
                    $logs[] = "ℹ️ All staff profile & bank columns already exist on `users`.";
                }
            }

            return ['status' => 'success', 'logs' => $logs];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'message' => $e->getMessage(), 'logs' => $logs];
        }
    }
}
