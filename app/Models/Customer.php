<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToDairy;

class Customer extends Model
{
    use HasFactory, SoftDeletes, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'customer_code',
        'user_id',
        'branch_id',
        'route_id',
        'name',
        'phone',
        'email',
        'address',
        'locality',
        'category',
        'billing_period',
        'account_type',
        'credit_limit',
        'stop_delivery_on_min_balance',
        'min_balance',
        'current_balance',
        'delivery_sequence',
        'delivery_instructions',
        'rate_chart_id',
        'status',
    ];

    public function rateChart()
    {
        return $this->belongsTo(RateChart::class);
    }

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'min_balance' => 'decimal:2',
        'stop_delivery_on_min_balance' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function route()
    {
        return $this->belongsTo(DeliveryRoute::class, 'route_id');
    }

    public function addresses()
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function dailyDeliveries()
    {
        return $this->hasMany(DailyDelivery::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function ledgers()
    {
        return $this->hasMany(CustomerLedger::class);
    }

    public function bottleTracking()
    {
        return $this->hasOne(BottleTracking::class);
    }

    public function groups()
    {
        return $this->belongsToMany(CustomerGroup::class, 'customer_group_pivot');
    }

    public function specialRates()
    {
        return $this->hasMany(CustomerSpecialRate::class);
    }

    public function bottleOpenings()
    {
        return $this->hasMany(CustomerBottleOpening::class);
    }

    public function vacations()
    {
        return $this->hasMany(CustomerVacation::class);
    }

    /**
     * Determine if customer is on vacation for a given date and optional shift.
     */
    public function isOnVacation($date, $shift = null): bool
    {
        $d = \Carbon\Carbon::parse($date)->toDateString();

        return $this->vacations()
            ->where('status', 'active')
            ->whereDate('from_date', '<=', $d)
            ->whereDate('to_date', '>=', $d)
            ->when($shift && $shift !== 'both', function ($q) use ($shift) {
                $q->where(function ($sub) use ($shift) {
                    $sub->where('shift', 'full_day')
                        ->orWhere('shift', 'both')
                        ->orWhere('shift', $shift);
                });
            })
            ->exists();
    }

    /**
     * Get the active vacation covering a date.
     */
    public function getVacationOn($date, $shift = null)
    {
        $d = \Carbon\Carbon::parse($date)->toDateString();

        return $this->vacations()
            ->where('status', 'active')
            ->whereDate('from_date', '<=', $d)
            ->whereDate('to_date', '>=', $d)
            ->when($shift && $shift !== 'both', function ($q) use ($shift) {
                $q->where(function ($sub) use ($shift) {
                    $sub->where('shift', 'full_day')
                        ->orWhere('shift', 'both')
                        ->orWhere('shift', $shift);
                });
            })
            ->first();
    }

    /**
     * Validate that the customer's phone is valid and not tied to a non-customer user.
     */
    public static function validateLoginPasswordPhone(?string $phone, ?int $existingUserId = null): ?string
    {
        $cleanPhone = trim((string) $phone);
        if ($cleanPhone === '') {
            return 'Customer mobile number (Phone) is required to set a login password.';
        }

        $digits = preg_replace('/\D+/', '', $cleanPhone);
        $normalized = strlen($digits) > 10 ? substr($digits, -10) : $digits;

        $user = $existingUserId ? User::find($existingUserId) : null;
        if (!$user) {
            $user = User::where(function ($q) use ($cleanPhone, $normalized) {
                $q->where('phone', $cleanPhone);
                if (strlen($normalized) === 10) {
                    $q->orWhere('phone', $normalized)
                      ->orWhere('phone', '+91' . $normalized);
                }
            })->first();
        }

        if ($user && !$user->isCustomer()) {
            return 'This phone number is already used by a non-customer account.';
        }

        return null;
    }

    /**
     * Create or update the linked customer User account with the given login password.
     */
    public function syncLoginPassword(?string $password, ?string $phoneOverride = null): ?string
    {
        $cleanPassword = trim((string) $password);
        if ($cleanPassword === '') {
            return null;
        }

        $phone = trim((string) ($phoneOverride ?? $this->phone ?? ''));
        $err = self::validateLoginPasswordPhone($phone, $this->user_id ? (int) $this->user_id : null);
        if ($err !== null) {
            return $err;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        $normalized = strlen($digits) > 10 ? substr($digits, -10) : $digits;

        $user = $this->user_id ? User::find($this->user_id) : null;
        if (!$user) {
            $user = User::where(function ($q) use ($phone, $normalized) {
                $q->where('phone', $phone);
                if (strlen($normalized) === 10) {
                    $q->orWhere('phone', $normalized)
                      ->orWhere('phone', '+91' . $normalized);
                }
            })->first();
        }

        $userStatus = ($this->status === 'active') ? 'active' : 'inactive';
        $hashedPassword = \Illuminate\Support\Facades\Hash::make($cleanPassword);

        if ($user) {
            $user->phone = $phone;
            $user->name = $this->name;
            $user->dairy_id = $this->dairy_id;
            $user->branch_id = $this->branch_id;
            $user->password = $hashedPassword;
            $user->status = $userStatus;
            if (!empty($this->email) && !User::where('email', $this->email)->where('id', '!=', $user->id)->exists()) {
                $user->email = $this->email;
            }
            $user->save();
        } else {
            $email = trim((string) ($this->email ?? ''));
            if ($email === '' || User::where('email', $email)->exists()) {
                $email = 'customer.' . ($normalized ?: $this->id) . '@smartdairywala.com';
                if (User::where('email', $email)->exists()) {
                    $email = 'customer.' . $this->id . '.' . time() . '@smartdairywala.com';
                }
            }

            $user = User::create([
                'name' => $this->name,
                'email' => $email,
                'phone' => $phone,
                'role' => User::ROLE_CUSTOMER,
                'dairy_id' => $this->dairy_id,
                'branch_id' => $this->branch_id,
                'status' => $userStatus,
                'password' => $hashedPassword,
            ]);
        }

        if ((int) $this->user_id !== (int) $user->id) {
            $this->user_id = $user->id;
            $this->saveQuietly();
        }

        return null;
    }
}
