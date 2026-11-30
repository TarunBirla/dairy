<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'dairy_id',
        'dairy_subscription_id',
        'payment_number',
        'amount',
        'payment_date',
        'payment_method',
        'transaction_id',
        'status',
        'notes',
        'received_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function dairy()
    {
        return $this->belongsTo(Dairy::class);
    }

    public function subscription()
    {
        return $this->belongsTo(DairySubscription::class, 'dairy_subscription_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
