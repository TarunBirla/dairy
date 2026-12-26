<?php

namespace App\Models;

use App\Traits\BelongsToDairy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductBooking extends Model
{
    use HasFactory, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'booking_number',
        'customer_id',
        'customer_name',
        'customer_phone',
        'product_id',
        'quantity',
        'unit_price',
        'total_amount',
        'advance_paid',
        'booking_date',
        'delivery_date',
        'shift',
        'status',
        'delivery_address',
        'notes',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'delivery_date' => 'date',
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'advance_paid' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
