<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToDairy;

class CollectionCenter extends Model
{
    use HasFactory, SoftDeletes, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'branch_id',
        'name',
        'code',
        'location',
        'morning_shift_time',
        'evening_shift_time',
        'operator_id',
        'rate_chart_id',
        'status',
    ];

    public function rateChart()
    {
        return $this->belongsTo(RateChart::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function collections()
    {
        return $this->hasMany(MilkCollection::class);
    }

    public function farmers()
    {
        return $this->hasMany(Farmer::class);
    }
}
