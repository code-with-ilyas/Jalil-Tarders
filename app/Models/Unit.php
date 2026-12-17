<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Unit extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'code',
        'applies_to',
        'client_ref',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForRetail($query)
    {
        return $query->whereIn('applies_to', ['retail', 'both']);
    }

    public function scopeForWholesale($query)
    {
        return $query->whereIn('applies_to', ['wholesale', 'both']);
    }

    public static function defaultSeedRows(): array
    {
        return [
            ['name' => 'Liters (L)',    'code' => 'liter',      'applies_to' => 'retail',    'is_active' => true],
            ['name' => 'Kilogram (kg)', 'code' => 'kg',         'applies_to' => 'retail',    'is_active' => true],
            ['name' => 'Pieces (pcs)',  'code' => 'pcs',        'applies_to' => 'retail',    'is_active' => true],
            ['name' => 'Cotton (KG)',   'code' => 'cotton_kg',  'applies_to' => 'wholesale', 'is_active' => true],
            ['name' => 'Cotton (Bag)',  'code' => 'cotton_bag', 'applies_to' => 'wholesale', 'is_active' => true],
            ['name' => 'Cotton (Box)',  'code' => 'cotton_box', 'applies_to' => 'wholesale', 'is_active' => true],
        ];
    }

    /**
     * Ensure default units exist if table exists and is empty.
     */
    public static function ensureDefaultsExist(): void
    {
        if (!Schema::hasTable('units')) {
            return;
        }

        if (static::count() === 0) {
            foreach (static::defaultSeedRows() as $row) {
                static::firstOrCreate(['code' => $row['code']], $row);
            }
        }
    }

    /**
     * Return [retail, wholesale] unit collections for Product dropdowns with safe fallback.
     */
    public static function forProductDropdown(): array
    {
        if (Schema::hasTable('units')) {
            static::ensureDefaultsExist();

            return [
                'retail'    => static::active()->forRetail()->orderBy('name')->get(),
                'wholesale' => static::active()->forWholesale()->orderBy('name')->get(),
            ];
        }

        $defaults = Collection::make(static::defaultSeedRows())->map(fn ($r) => (object) $r);

        return [
            'retail'    => $defaults->whereIn('applies_to', ['retail', 'both'])->values(),
            'wholesale' => $defaults->whereIn('applies_to', ['wholesale', 'both'])->values(),
        ];
    }
}
