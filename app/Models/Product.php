<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'sku',
        'unit',
        'wholesale_unit',
        'unit_size',
        'category',
        'cost_price',
        'client_ref',
        'is_active'
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'is_active'  => 'boolean',
    ];

    public function prices()
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function retailPrice()
    {
        return $this->prices->where('type', 'retail')->first()?->price ?? 0;
    }

    public function wholesalePrice()
    {
        return $this->prices->where('type', 'wholesale')->first()?->price ?? 0;
    }

    /** Retail price par margin % (cost price set ho to), warna null. */
    public function retailMarginPercent(): ?float
    {
        $retail = (float) $this->retailPrice();
        if ($this->cost_price === null || $retail <= 0) {
            return null;
        }

        return (($retail - (float) $this->cost_price) / $retail) * 100;
    }

    /** Wholesale price par margin % (cost price set ho to), warna null. */
    public function wholesaleMarginPercent(): ?float
    {
        $wholesale = (float) $this->wholesalePrice();
        if ($this->cost_price === null || $wholesale <= 0) {
            return null;
        }

        return (($wholesale - (float) $this->cost_price) / $wholesale) * 100;
    }

    /**
     * Purchase item ke free-text naam se product dhoondein
     * (case/space-insensitive, tenant scope khud lagta hai).
     */
    public static function findByPurchaseName(?string $name): ?self
    {
        $normalized = mb_strtolower(trim((string) $name));
        if ($normalized === '') {
            return null;
        }

        return static::whereRaw('LOWER(TRIM(name)) = ?', [$normalized])->first();
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    // Kisi location par current stock nikalne ke liye
    public function currentStock($locationId = null)
    {
        if ($locationId) {
            $stock = $this->stocks->where('location_id', $locationId)->first();
            return $stock ? $stock->quantity : 0;
        }
        return $this->stocks->sum('quantity');
    }
}