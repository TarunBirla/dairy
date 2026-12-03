<?php

namespace App\Models;

use App\Traits\BelongsToDairy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffSalary extends Model
{
    use HasFactory, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'user_id',
        'salary_month',
        'base_salary',
        'total_days',
        'present_days',
        'allowances',
        'advance_deduction',
        'other_deductions',
        'net_payable',
        'payment_status',
        'disbursed_at',
        'payment_mode',
        'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
