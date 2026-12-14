<?php

namespace App\Models;

use App\Traits\BelongsToDairy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchRequest extends Model
{
    use HasFactory, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'requested_by',
        'branch_name',
        'branch_code',
        'manager_name',
        'phone',
        'email',
        'password_encrypted',
        'address',
        'city',
        'state',
        'pincode',
        'morning_shift_time',
        'evening_shift_time',
        'notes',
        'status', // pending, approved, rejected
        'admin_remark',
        'created_branch_dairy_id',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    protected $hidden = [
        'password_encrypted',
    ];

    public function parentDairy()
    {
        return $this->belongsTo(Dairy::class, 'dairy_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function createdBranchDairy()
    {
        return $this->belongsTo(Dairy::class, 'created_branch_dairy_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
