<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Category extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'slug',
        'description',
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

    public static function defaultSeedNames(): array
    {
        return ['Beverages', 'Grocery & Staples', 'Dairy & Bakery', 'Oil & Ghee', 'Snacks & Confectionery'];
    }

    /**
     * Sync existing product categories or seed defaults if categories table is empty.
     */
    public static function ensureDefaultsExist(): void
    {
        if (!Schema::hasTable('categories')) {
            return;
        }

        if (static::count() === 0) {
            $existing = Schema::hasTable('products')
                ? Product::whereNotNull('category')->where('category', '!=', '')->distinct()->pluck('category')
                : collect();

            $names = $existing->isNotEmpty() ? $existing : collect(static::defaultSeedNames());

            foreach ($names as $name) {
                $clean = trim((string) $name);
                if ($clean === '') continue;

                $slug = Str::slug($clean) ?: ('cat-' . uniqid());
                static::firstOrCreate(
                    ['name' => $clean],
                    ['slug' => $slug, 'is_active' => true]
                );
            }
        }
    }

    /**
     * Return active categories collection for Product dropdowns with safe fallback.
     */
    public static function forProductDropdown(): Collection
    {
        if (Schema::hasTable('categories')) {
            static::ensureDefaultsExist();
            return static::active()->orderBy('name')->get();
        }

        $productCats = Schema::hasTable('products')
            ? Product::whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category')
            : collect();

        $names = $productCats->isNotEmpty() ? $productCats : collect(static::defaultSeedNames());

        return $names->map(fn ($name) => (object) [
            'name'        => $name,
            'description' => '',
        ])->values();
    }
}
