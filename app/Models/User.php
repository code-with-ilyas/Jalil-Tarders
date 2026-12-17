<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'email',
        'profile_photo',
        'password',
        'is_driver',
        'is_active',
        'phone',
        'client_ref',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'offline_pin_salt',
        'offline_pin_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_driver' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    // ============================================
    // Multi-Tenant & Role Relationships
    // ============================================

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    // ============================================
    // Offline Device PIN (Phase 4)
    // ============================================
    // PIN kabhi plaintext save nahi hota. Server per-user salt +
    // SHA-256 verifier rakhta hai; yehi verifier bootstrap snapshot
    // mein device ko jata hai taake PIN offline bhi check ho sake.
    // Yeh sirf shared device par casual lock hai, encryption nahi.

    public function hasOfflinePin(): bool
    {
        return !empty($this->offline_pin_salt) && !empty($this->offline_pin_hash);
    }

    public function setOfflinePin(string $pin): void
    {
        $salt = bin2hex(random_bytes(16));
        $this->offline_pin_salt = $salt;
        $this->offline_pin_hash = hash('sha256', $salt . ':' . $pin);
        $this->save();
    }

    public function clearOfflinePin(): void
    {
        $this->offline_pin_salt = null;
        $this->offline_pin_hash = null;
        $this->save();
    }

    public function verifyOfflinePin(string $pin): bool
    {
        if (!$this->hasOfflinePin()) {
            return false;
        }

        return hash_equals($this->offline_pin_hash, hash('sha256', $this->offline_pin_salt . ':' . $pin));
    }

    /** Device ko bhejne wala verifier (PIN set ho tabhi). */
    public function offlinePinVerifier(): ?array
    {
        if (!$this->hasOfflinePin()) {
            return null;
        }

        return [
            'salt' => $this->offline_pin_salt,
            'hash' => $this->offline_pin_hash,
        ];
    }

    public function avatarUrl(): ?string
    {
        if (empty($this->profile_photo)) {
            return null;
        }

        if (str_starts_with($this->profile_photo, 'http://') || str_starts_with($this->profile_photo, 'https://')) {
            return $this->profile_photo;
        }

        return asset($this->profile_photo);
    }

    // ============================================
    // Driver Relationships
    // ============================================

    public function vehicle()
    {
        return $this->hasOne(Vehicle::class, 'driver_id');
    }

    public function driverSales()
    {
        return $this->hasMany(Sale::class, 'driver_id');
    }

    public function isDriver(): bool
    {
        return $this->is_driver || $this->hasRole('Driver');
    }
}