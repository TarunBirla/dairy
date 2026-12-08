<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToDairy;

class MilkCollection extends Model
{
    use HasFactory, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'receipt_number',
        'slip_number',
        'farmer_id',
        'collection_center_id',
        'operator_id',
        'collected_by',
        'collection_date',
        'shift',
        'milk_type',
        'quantity_liters',
        'fat',
        'fat_percentage',
        'snf',
        'snf_percentage',
        'clr',
        'calculated_rate',
        'applied_rate',
        'pricing_type',
        'rate_chart_id',
        'gross_amount',
        'bonus',
        'bonus_amount',
        'deduction',
        'deduction_amount',
        'net_amount',
        'payment_status',
        'farmer_invoice_id',
        'notes',
        'deduction_reason',
    ];

    protected $casts = [
        'collection_date' => 'date',
        'quantity_liters' => 'decimal:2',
        'fat' => 'decimal:2',
        'snf' => 'decimal:2',
        'clr' => 'decimal:2',
        'calculated_rate' => 'decimal:2',
        'applied_rate' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'bonus' => 'decimal:2',
        'deduction' => 'decimal:2',
        'net_amount' => 'decimal:2',
    ];

    protected $appends = [
        'slip_number',
        'fat_percentage',
        'snf_percentage',
        'bonus_amount',
        'deduction_amount',
    ];

    public static function generateNextReceiptNumber(): string
    {
        $maxId = (int) (\Illuminate\Support\Facades\DB::table('milk_collections')->max('id') ?? 0);
        $num = $maxId + 1001;
        $candidate = 'COL-' . $num;
        while (\Illuminate\Support\Facades\DB::table('milk_collections')->where('receipt_number', $candidate)->exists()) {
            $num++;
            $candidate = 'COL-' . $num;
        }
        return $candidate;
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->receipt_number)) {
                $model->receipt_number = static::generateNextReceiptNumber();
            }
        });
    }

    public function farmer()
    {
        return $this->belongsTo(Farmer::class);
    }

    public function farmerInvoice()
    {
        return $this->belongsTo(FarmerInvoice::class, 'farmer_invoice_id');
    }

    public function scopeUninvoiced($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('farmer_invoice_id')
              ->orWhere('payment_status', 'pending');
        });
    }

    public function scopeInvoiced($query)
    {
        return $query->whereNotNull('farmer_invoice_id');
    }

    public function collectionCenter()
    {
        return $this->belongsTo(CollectionCenter::class);
    }

    public function rateChart()
    {
        return $this->belongsTo(RateChart::class, 'rate_chart_id');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    /**
     * Backward-compatible alias for operator relationship
     */
    public function collector()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Compatibility Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    public function getSlipNumberAttribute()
    {
        return $this->attributes['receipt_number'] ?? null;
    }

    public function setSlipNumberAttribute($value)
    {
        $this->attributes['receipt_number'] = $value;
    }

    public function getFatPercentageAttribute()
    {
        return $this->attributes['fat'] ?? null;
    }

    public function setFatPercentageAttribute($value)
    {
        $this->attributes['fat'] = $value;
    }

    public function getSnfPercentageAttribute()
    {
        return $this->attributes['snf'] ?? null;
    }

    public function setSnfPercentageAttribute($value)
    {
        $this->attributes['snf'] = $value;
    }

    public function getBonusAmountAttribute()
    {
        return $this->attributes['bonus'] ?? 0;
    }

    public function setBonusAmountAttribute($value)
    {
        $this->attributes['bonus'] = $value;
    }

    public function getDeductionAmountAttribute()
    {
        return $this->attributes['deduction'] ?? 0;
    }

    public function setDeductionAmountAttribute($value)
    {
        $this->attributes['deduction'] = $value;
    }

    public function setCollectedByAttribute($value)
    {
        $this->attributes['operator_id'] = $value;
    }

    public function setDeductionReasonAttribute($value)
    {
        $this->attributes['notes'] = $value;
    }
}
