<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Database\QueryException;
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

    /** Sirf ye unit names istemal hongi — Cotton, Liters, Pieces. Extra units (Bag/KG/Box) nahi. */
    public const ALLOWED_CODES = ['cotton', 'liter', 'pcs'];

    public static function defaultSeedRows(): array
    {
        return [
            ['name' => 'Cotton',  'code' => 'cotton', 'applies_to' => 'wholesale', 'is_active' => true],
            ['name' => 'Cotton',  'code' => 'cotton', 'applies_to' => 'retail',    'is_active' => true],
            ['name' => 'Liters',  'code' => 'liter',  'applies_to' => 'retail',    'is_active' => true],
            ['name' => 'Pieces',  'code' => 'pcs',    'applies_to' => 'retail',    'is_active' => true],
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

        foreach (static::defaultSeedRows() as $row) {
            // Cotton Wholesale aur Cotton Retail alag entries hain, is liye
            // code ke saath applies_to bhi match hoga — dobara duplicate nahi banega.
            try {
                static::firstOrCreate(
                    ['code' => $row['code'], 'applies_to' => $row['applies_to']],
                    $row
                );
            } catch (QueryException $e) {
                // Purani database par migrate se pehle page 500 na ho.
                // php artisan migrate ke baad Cotton Retail entry ban jayegi.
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

            // Sirf Cotton/Liters/Pieces — purani extra units dropdown mein nahi ayengi
            // (data delete nahi hota). Cotton Retail Only entry ki wajah se
            // Retail dropdown mein bhi Cotton ayega, Wholesale mein Wholesale Cotton.
            // Ek hi type ki duplicate rows dropdown mein ek hi dafa ayengi.
            return [
                'retail'    => static::active()->forRetail()->whereIn('code', ['cotton', 'liter', 'pcs'])->orderBy('name')->get()->unique('code')->values(),
                'wholesale' => static::active()->forWholesale()->where('code', 'cotton')->orderBy('name')->get()->unique('code')->values(),
            ];
        }

        $defaults = Collection::make(static::defaultSeedRows())->map(fn ($r) => (object) $r);

        return [
            'retail'    => $defaults->whereIn('applies_to', ['retail', 'both'])->values(),
            'wholesale' => $defaults->whereIn('applies_to', ['wholesale', 'both'])->values(),
        ];
    }
}
