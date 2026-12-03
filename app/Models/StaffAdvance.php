<?php

namespace App\Models;

use App\Traits\BelongsToDairy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffAdvance extends Model
{
    use HasFactory, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'user_id',
        'amount',
        'advance_date',
        'payment_mode',
        'status',
        'reason',
        'approved_by',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
