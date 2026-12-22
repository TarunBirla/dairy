<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use App\Traits\BelongsToDairy;

class Driver extends Model
{
    use HasFactory, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'user_id',
        'driver_code',
        'name',
        'phone',
        'license_number',
        'aadhaar_card_no',
        'pan_card_no',
        'account_holder',
        'account_number',
        'bank_name',
        'ifsc_code',
        'bank_branch',
        'status',
        'address',
        'created_by',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function dairy()
    {
        return $this->belongsTo(Dairy::class);
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class);
    }

    public function advances()
    {
        return $this->hasMany(VehicleAdvance::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Validate that the phone number does not collide with another User account.
     *
     * @throws ValidationException
     */
    public static function assertUniquePhoneForLogin(string $phone, ?int $ignoreUserId = null): void
    {
        $trimmed = trim($phone);
        if ($trimmed === '') {
            return;
        }

        $existing = User::withTrashed()
            ->where('phone', $trimmed)
            ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
            ->first();

        if (!$existing) {
            return;
        }

        $canLink = !$existing->trashed()
            && in_array($existing->role, [User::ROLE_DRIVER, User::ROLE_DELIVERY_BOY], true)
            && !self::withoutGlobalScope('dairy_scope')->where('user_id', $existing->id)->exists();

        if (!$canLink) {
            $roleLabel = ucwords(str_replace('_', ' ', (string) $existing->role));
            $statusNote = $existing->trashed() ? ' (deleted account)' : '';
            throw ValidationException::withMessages([
                'phone' => ["Phone {$trimmed} is already used by {$roleLabel} ({$existing->name}){$statusNote}. Please use a different phone number."],
            ]);
        }
    }

    /**
     * Create or update the linked User login account for the Driver App.
     */
    public function syncLoginAccount(?string $password = null, ?int $dairyId = null, ?int $branchId = null): ?User
    {
        $cleanPassword = $password !== null ? trim($password) : '';
        $phone = trim((string) $this->phone);

        if ($this->user_id) {
            $user = User::find($this->user_id);
            if ($user) {
                $updates = [
                    'name' => $this->name,
                    'status' => $this->status ?? 'active',
                    'address' => $this->address,
                ];
                if ($phone !== '' && !User::withTrashed()->where('phone', $phone)->where('id', '!=', $user->id)->exists()) {
                    $updates['phone'] = $phone;
                }
                if ($cleanPassword !== '') {
                    $updates['password'] = Hash::make($cleanPassword);
                }
                $user->update($updates);
                return $user;
            }
        }

        if ($cleanPassword === '' || $phone === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        $last10 = strlen($digits) > 10 ? substr($digits, -10) : $digits;

        $existingUser = User::whereIn('role', [User::ROLE_DRIVER, User::ROLE_DELIVERY_BOY])
            ->where(function ($q) use ($phone, $last10) {
                $q->where('phone', $phone);
                if (strlen($last10) === 10) {
                    $q->orWhere('phone', 'like', "%{$last10}");
                }
            })
            ->first();

        if ($existingUser && !self::withoutGlobalScope('dairy_scope')->where('user_id', $existingUser->id)->where('id', '!=', $this->id)->exists()) {
            $existingUser->update([
                'name' => $this->name,
                'status' => $this->status ?? 'active',
                'password' => Hash::make($cleanPassword),
            ]);
            if (Schema::hasColumn('drivers', 'user_id')) {
                $this->user_id = $existingUser->id;
                $this->saveQuietly();
            }
            return $existingUser;
        }

        $baseEmail = 'driver.' . ($digits !== '' ? $digits : $this->id) . '@smartdairywala.com';
        $email = User::withTrashed()->where('email', $baseEmail)->exists()
            ? 'driver.' . ($digits !== '' ? $digits : $this->id) . '.' . $this->id . '@smartdairywala.com'
            : $baseEmail;

        $user = User::create([
            'name' => $this->name,
            'phone' => $phone,
            'email' => $email,
            'role' => User::ROLE_DRIVER,
            'dairy_id' => $this->dairy_id ?? $dairyId,
            'branch_id' => $branchId,
            'status' => $this->status ?? 'active',
            'address' => $this->address,
            'password' => Hash::make($cleanPassword),
        ]);

        if (Schema::hasColumn('drivers', 'user_id')) {
            $this->user_id = $user->id;
            $this->saveQuietly();
        }

        return $user;
    }
}
