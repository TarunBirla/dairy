<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'dairy_id',
        'user_id',
        'title',
        'message',
        'channel',
        'type',
        'module',
        'action_type',
        'model_type',
        'model_id',
        'ref_code',
        'actor_name',
        'actor_id',
        'recipient_phone',
        'status',
        'is_read',
        'is_archived',
        'is_critical',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'is_archived' => 'boolean',
        'is_critical' => 'boolean',
        'read_at' => 'datetime',
    ];

    protected static ?bool $hasInboxColumnsCache = null;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function dairy()
    {
        return $this->belongsTo(Dairy::class);
    }

    public function scopeForCurrentDairy($query)
    {
        if (!self::hasInboxColumns()) {
            return $query;
        }

        $dairyId = session('active_dairy_id')
            ?? (auth()->check() ? auth()->user()->dairy_id : null)
            ?? 1;

        if (auth()->check() && auth()->user()->isSuperAdmin() && !session()->has('active_dairy_id')) {
            return $query;
        }

        return $query->where(function ($q) use ($dairyId) {
            $q->where('dairy_id', $dairyId)
              ->orWhereNull('dairy_id');
        });
    }

    public function scopeUnread($query)
    {
        if (self::hasInboxColumns()) {
            return $query->where('is_read', false);
        }
        return $query->where('status', '!=', 'read');
    }

    public function scopeUnarchived($query)
    {
        if (self::hasInboxColumns()) {
            return $query->where('is_archived', false);
        }
        return $query;
    }

    public static function hasInboxColumns(): bool
    {
        if (self::$hasInboxColumnsCache !== null) {
            return self::$hasInboxColumnsCache;
        }

        try {
            self::$hasInboxColumnsCache = Schema::hasTable('notifications')
                && Schema::hasColumn('notifications', 'dairy_id')
                && Schema::hasColumn('notifications', 'is_read')
                && Schema::hasColumn('notifications', 'is_archived')
                && Schema::hasColumn('notifications', 'module');
        } catch (\Throwable $e) {
            self::$hasInboxColumnsCache = false;
        }

        return self::$hasInboxColumnsCache;
    }

    public static function resetColumnsCache(): void
    {
        self::$hasInboxColumnsCache = null;
    }

    /**
     * Get live unread notification count for the navbar bell & sidebar badge
     */
    public static function unreadCountForCurrentContext(): int
    {
        try {
            if (!Schema::hasTable('notifications')) {
                return 0;
            }
            return self::forCurrentDairy()->unarchived()->unread()->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Resiliently ensure notifications table has all inbox & multi-dairy columns
     */
    public static function ensureNotificationTable(): array
    {
        $logs = [];

        try {
            if (!Schema::hasTable('notifications')) {
                Schema::create('notifications', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('dairy_id')->nullable()->index();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->string('title');
                    $table->text('message');
                    $table->string('channel')->default('web');
                    $table->string('type')->default('info');
                    $table->string('module', 50)->default('general')->index();
                    $table->string('action_type', 30)->default('info')->index();
                    $table->string('model_type', 100)->nullable();
                    $table->unsignedBigInteger('model_id')->nullable();
                    $table->string('ref_code', 40)->nullable();
                    $table->string('actor_name', 120)->nullable();
                    $table->unsignedBigInteger('actor_id')->nullable();
                    $table->string('recipient_phone')->nullable();
                    $table->string('status')->default('unread');
                    $table->boolean('is_read')->default(false)->index();
                    $table->boolean('is_archived')->default(false)->index();
                    $table->boolean('is_critical')->default(false);
                    $table->timestamp('read_at')->nullable();
                    $table->timestamps();
                });
                $logs[] = '✅ Created `notifications` table with full Dairy Inbox schema.';
            } else {
                $added = [];
                Schema::table('notifications', function (Blueprint $table) use (&$added) {
                    if (!Schema::hasColumn('notifications', 'dairy_id')) {
                        $table->unsignedBigInteger('dairy_id')->nullable()->index()->after('id');
                        $added[] = 'dairy_id';
                    }
                    if (!Schema::hasColumn('notifications', 'module')) {
                        $table->string('module', 50)->default('general')->index()->after('type');
                        $added[] = 'module';
                    }
                    if (!Schema::hasColumn('notifications', 'action_type')) {
                        $table->string('action_type', 30)->default('info')->index()->after('module');
                        $added[] = 'action_type';
                    }
                    if (!Schema::hasColumn('notifications', 'model_type')) {
                        $table->string('model_type', 100)->nullable()->after('action_type');
                        $added[] = 'model_type';
                    }
                    if (!Schema::hasColumn('notifications', 'model_id')) {
                        $table->unsignedBigInteger('model_id')->nullable()->after('model_type');
                        $added[] = 'model_id';
                    }
                    if (!Schema::hasColumn('notifications', 'ref_code')) {
                        $table->string('ref_code', 40)->nullable()->after('model_id');
                        $added[] = 'ref_code';
                    }
                    if (!Schema::hasColumn('notifications', 'actor_name')) {
                        $table->string('actor_name', 120)->nullable()->after('ref_code');
                        $added[] = 'actor_name';
                    }
                    if (!Schema::hasColumn('notifications', 'actor_id')) {
                        $table->unsignedBigInteger('actor_id')->nullable()->after('actor_name');
                        $added[] = 'actor_id';
                    }
                    if (!Schema::hasColumn('notifications', 'is_read')) {
                        $table->boolean('is_read')->default(false)->index()->after('status');
                        $added[] = 'is_read';
                    }
                    if (!Schema::hasColumn('notifications', 'is_archived')) {
                        $table->boolean('is_archived')->default(false)->index()->after('is_read');
                        $added[] = 'is_archived';
                    }
                    if (!Schema::hasColumn('notifications', 'is_critical')) {
                        $table->boolean('is_critical')->default(false)->after('is_archived');
                        $added[] = 'is_critical';
                    }
                    if (!Schema::hasColumn('notifications', 'read_at')) {
                        $table->timestamp('read_at')->nullable()->after('is_critical');
                        $added[] = 'read_at';
                    }
                });

                if (!empty($added)) {
                    $logs[] = '✅ Added columns to `notifications`: ' . implode(', ', $added);
                } else {
                    $logs[] = 'ℹ️ `notifications` table already has all required columns.';
                }

                // Backfill existing rows safely
                DB::table('notifications')->whereNull('dairy_id')->update(['dairy_id' => 1]);
                DB::table('notifications')->where('status', 'read')->where('is_read', false)->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
                DB::table('notifications')->whereNull('ref_code')->orderBy('id')->chunk(200, function ($rows) {
                    foreach ($rows as $row) {
                        DB::table('notifications')->where('id', $row->id)->update([
                            'ref_code' => 'NTF-' . str_pad((string)$row->id, 5, '0', STR_PAD_LEFT),
                        ]);
                    }
                });
                $logs[] = '✅ Backfilled existing notification records with dairy_id and ref_code.';
            }

            self::resetColumnsCache();

            return [
                'status' => 'success',
                'message' => 'Notifications Inbox database schema updated successfully!',
                'logs' => $logs,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'message' => 'Migration error: ' . $e->getMessage(),
                'logs' => $logs,
            ];
        }
    }

    /**
     * Section metadata for tabs & badges
     */
    public static function sections(): array
    {
        return [
            'all' => ['label' => 'All', 'icon' => 'bell', 'color' => 'brand'],
            'procurement' => ['label' => 'Procurement', 'icon' => 'milk', 'color' => 'emerald'],
            'pos_sales' => ['label' => 'POS & Sales', 'icon' => 'store', 'color' => 'blue'],
            'customers' => ['label' => 'Customers', 'icon' => 'users', 'color' => 'indigo'],
            'products' => ['label' => 'Products & Stock', 'icon' => 'boxes', 'color' => 'amber'],
            'delivery' => ['label' => 'Delivery & Fleet', 'icon' => 'truck', 'color' => 'cyan'],
            'finance' => ['label' => 'Finance & Expenses', 'icon' => 'credit-card', 'color' => 'rose'],
            'staff' => ['label' => 'Staff & HR', 'icon' => 'user-check', 'color' => 'purple'],
            'settings' => ['label' => 'Settings & System', 'icon' => 'settings', 'color' => 'slate'],
        ];
    }
}
