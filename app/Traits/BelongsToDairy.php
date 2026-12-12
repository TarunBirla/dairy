<?php

namespace App\Traits;

use App\Models\Dairy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

trait BelongsToDairy
{
    protected static array $tableHasDairyColumnCache = [];

    protected static function modelTableHasDairyColumn(string $table): bool
    {
        if (array_key_exists($table, self::$tableHasDairyColumnCache)) {
            return self::$tableHasDairyColumnCache[$table];
        }
        try {
            return self::$tableHasDairyColumnCache[$table] = Schema::hasColumn($table, 'dairy_id');
        } catch (\Throwable $e) {
            return self::$tableHasDairyColumnCache[$table] = false;
        }
    }

    /**
     * Boot the BelongsToDairy trait for the model.
     */
    public static function bootBelongsToDairy(): void
    {
        // 1. Auto-assign dairy_id on creation if not explicitly set
        static::creating(function ($model) {
            if (self::modelTableHasDairyColumn($model->getTable()) && empty($model->dairy_id)) {
                $dairyId = self::resolveCurrentDairyId();
                if ($dairyId) {
                    $model->dairy_id = $dairyId;
                }
            }
        });

        // 2. Global scope to automatically filter records by active dairy
        static::addGlobalScope('dairy_scope', function (Builder $builder) {
            $table = $builder->getModel()->getTable();
            if (!self::modelTableHasDairyColumn($table)) {
                return;
            }

            $headerDairyId = request()?->header('X-Active-Dairy-Id');
            // If Super Admin is viewing all dairies (no dairy impersonation active in session or header), bypass scope
            if (auth()->check() && auth()->user()->isSuperAdmin() && !session()->has('active_dairy_id') && empty($headerDairyId)) {
                return;
            }

            $dairyId = self::resolveCurrentDairyId();
            if ($dairyId) {
                // For shared master tables like deduction_categories, allow both dairy-specific & global (null) items
                if ($table === 'deduction_categories') {
                    $builder->where(function ($query) use ($table, $dairyId) {
                        $query->where($table . '.dairy_id', $dairyId)
                              ->orWhereNull($table . '.dairy_id');
                    });
                } else {
                    $builder->where($table . '.dairy_id', $dairyId);
                }
            }
        });
    }

    /**
     * Determine active dairy ID from session, authenticated user, or fallback to default Dairy 1
     */
    public static function resolveCurrentDairyId(): ?int
    {
        // 1. Priority: Active impersonation in session (Super Admin clicked 'Login as Dairy') or API header
        if (session()->has('active_dairy_id')) {
            return (int) session('active_dairy_id');
        }

        $headerDairyId = request()?->header('X-Active-Dairy-Id');
        if (!empty($headerDairyId) && is_numeric($headerDairyId)) {
            if (!auth()->check() || auth()->user()->isSuperAdmin()) {
                return (int) $headerDairyId;
            }
        }

        // 2. Authenticated user's dairy_id
        if (auth()->check()) {
            $user = auth()->user();
            if ($user->dairy_id) {
                return (int) $user->dairy_id;
            }
            // Super Admin with no active impersonation session sees global data
            if ($user->isSuperAdmin()) {
                return null;
            }
        }

        // 3. Fallback to default Dairy #1 so existing single-dairy operations NEVER break
        return 1;
    }

    /**
     * Relationship to the Dairy model
     */
    public function dairy()
    {
        return $this->belongsTo(Dairy::class, 'dairy_id');
    }

    /**
     * Scope a query to only include records for a specific dairy
     */
    public function scopeForDairy($query, int $dairyId)
    {
        return $query->withoutGlobalScope('dairy_scope')->where($this->getTable() . '.dairy_id', $dairyId);
    }
}
