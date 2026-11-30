<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionModule extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'name_hi',
        'description',
        'icon',
        'monthly_price',
        'status',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
    ];
}
