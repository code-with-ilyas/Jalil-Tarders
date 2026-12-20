<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'address',
        'phone',
        'enabled_modules',
        'is_primary',
        'is_active',
    ];

    protected $casts = [
        'enabled_modules' => 'array',
        'is_primary'      => 'boolean',
        'is_active'       => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function hasModule(string $module): bool
    {
        if ($this->tenant && !$this->tenant->hasModule($module)) {
            return false;
        }

        // Offline Mode tenant-level opt-in hai — purani branches ki
        // enabled_modules list (module banne se pehle ki) isay block nahi karti.
        if (in_array($module, Tenant::OPT_IN_MODULES, true)) {
            return $this->tenant ? $this->tenant->hasModule($module) : true;
        }

        // Khali list ([]) bhi null ki tarah hai — Tenant wali legacy
        // semantics: khali list ka matlab "sab ON" nahi, balke branch
        // tenant ki setting follow karti hai. Sirf bhari hui explicit
        // list hi branch-level faisla karti hai.
        $modules = $this->enabled_modules;
        if (is_array($modules) && !empty($modules)) {
            return in_array($module, $modules, true);
        }

        return $this->tenant ? $this->tenant->hasModule($module) : true;
    }
}
