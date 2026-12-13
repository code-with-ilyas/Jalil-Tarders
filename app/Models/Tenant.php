<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    use HasFactory;

    public const AVAILABLE_MODULES = [
        'inventory' => [
            'label' => 'Inventory & Catalog',
            'desc'  => 'Warehouses, Locations, Products, Units, Categories, Prices & Stock',
        ],
        'fleet' => [
            'label' => 'Fleet & Dispatch',
            'desc'  => 'Vehicles & Stock Assignments to Drivers',
        ],
        'pos' => [
            'label' => 'POS & Sales',
            'desc'  => 'Counter POS, Sales History, 80mm Thermal & A4 Prints',
        ],
        'returns' => [
            'label' => 'Sale Returns',
            'desc'  => 'Customer & Driver Sale Returns',
        ],
        'baqaya' => [
            'label' => 'Customers, Baqaya & Payments',
            'desc'  => 'Customers, Ledgers, Baqaya Udhaar, Recovery & Urdu WhatsApp',
        ],
        'purchases' => [
            'label' => 'Suppliers & Purchases',
            'desc'  => 'Suppliers, Purchase Orders & Supplier Payments',
        ],
        'expenses' => [
            'label' => 'Expenses',
            'desc'  => 'Daily Operational Expense Tracking',
        ],
        'reports' => [
            'label' => 'Reports & P&L',
            'desc'  => 'Stock Reports, Sales Reports & Profit Report',
        ],
        'drivers' => [
            'label' => 'Drivers Monitoring',
            'desc'  => 'Drivers Overview, Driver Sales & Driver Ledger',
        ],
        'users' => [
            'label' => 'Users & Roles',
            'desc'  => 'Staff Accounts, Roles & Permissions',
        ],
        'backups' => [
            'label' => 'System Settings & Backups',
            'desc'  => 'Automated Task Schedule & Database Backups',
        ],
    ];

    protected $fillable = [
        'name',
        'slug',
        'owner_name',
        'email',
        'phone',
        'mode',
        'branch_limit',
        'is_active',
        'subscription_type',
        'subscription_amount',
        'subscription_starts_at',
        'subscription_expires_at',
        'grace_days',
        'enabled_modules',
    ];

    protected $casts = [
        'is_active'               => 'boolean',
        'branch_limit'            => 'integer',
        'subscription_amount'     => 'decimal:2',
        'subscription_starts_at'  => 'datetime',
        'subscription_expires_at' => 'datetime',
        'grace_days'              => 'integer',
        'enabled_modules'         => 'array',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function primaryBranch(): HasOne
    {
        return $this->hasOne(Branch::class)->where('is_primary', true);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function siteSettings(): HasMany
    {
        return $this->hasMany(SiteSetting::class);
    }

    public static function defaultModules(): array
    {
        return array_keys(self::AVAILABLE_MODULES);
    }

    public function isLifetime(): bool
    {
        return $this->subscription_type === 'lifetime';
    }

    public function isMultiBranch(): bool
    {
        return $this->mode === 'multiple';
    }

    public function graceEndsAt(): ?Carbon
    {
        if ($this->isLifetime() || !$this->subscription_expires_at) {
            return null;
        }

        return $this->subscription_expires_at->copy()->addDays(max(0, (int) $this->grace_days));
    }

    public function isInGracePeriod(): bool
    {
        if ($this->isLifetime() || !$this->subscription_expires_at) {
            return false;
        }

        $now = now();
        $graceEnd = $this->graceEndsAt();

        return $now->gt($this->subscription_expires_at) && $graceEnd && $now->lte($graceEnd);
    }

    public function isHardExpired(): bool
    {
        if ($this->isLifetime() || !$this->subscription_expires_at) {
            return false;
        }

        $graceEnd = $this->graceEndsAt();
        return $graceEnd ? now()->gt($graceEnd) : now()->gt($this->subscription_expires_at);
    }

    public function isExpiringSoon(int $days = 7): bool
    {
        if ($this->isLifetime() || !$this->subscription_expires_at) {
            return false;
        }

        $now = now();
        return $now->lte($this->subscription_expires_at) && $now->diffInDays($this->subscription_expires_at, false) <= $days;
    }

    public function canAccessPlatform(): bool
    {
        return $this->is_active && !$this->isHardExpired();
    }

    public function canAddBranch(): bool
    {
        if (!$this->isMultiBranch()) {
            return false;
        }

        if ($this->branch_limit === null) {
            return true;
        }

        return $this->branches()->count() < $this->branch_limit;
    }

    public function hasModule(string $module): bool
    {
        $modules = $this->enabled_modules;
        if (!is_array($modules) || empty($modules)) {
            return true;
        }

        return in_array($module, $modules, true);
    }

    public function statusLabel(): string
    {
        if (!$this->is_active) {
            return 'SUSPENDED';
        }
        if ($this->isLifetime()) {
            return 'LIFETIME';
        }
        if ($this->isHardExpired()) {
            return 'EXPIRED';
        }
        if ($this->isInGracePeriod()) {
            return 'GRACE PERIOD';
        }
        if ($this->isExpiringSoon()) {
            return 'EXPIRING SOON';
        }

        return 'ACTIVE';
    }

    public function branchLimitLabel(): string
    {
        if (!$this->isMultiBranch()) {
            return '1';
        }

        return $this->branch_limit === null ? 'Unlimited' : (string) $this->branch_limit;
    }
}
