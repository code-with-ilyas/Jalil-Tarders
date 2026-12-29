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

    /** 1 wholesale unit (carton/bag) mein kitni retail/base quantity hai. */
    public function unitFactor(): float
    {
        $f = (float) ($this->unit_size ?? 0);
        return $f > 0 ? $f : 1.0;
    }

    public function hasConversion(): bool
    {
        return $this->unitFactor() > 1
            && mb_strtolower(trim((string) $this->wholesale_unit)) !== mb_strtolower(trim((string) $this->unit));
    }

    /** Quantity ko stock wali base (retail) quantity mein badlein. */
    public function toBaseQuantity(float $qty, ?string $unitTypeOrUnit = null): float
    {
        $u = mb_strtolower(trim((string) $unitTypeOrUnit));
        $isWholesale = $u === 'wholesale'
            || ($u !== '' && $u !== 'retail' && $u === mb_strtolower(trim((string) $this->wholesale_unit))
                && $u !== mb_strtolower(trim((string) $this->unit)));
        return round($qty * ($isWholesale ? $this->unitFactor() : 1.0), 2);
    }

    public function isWholesaleUnit(?string $unit): bool
    {
        $u = mb_strtolower(trim((string) $unit));
        return $u === 'wholesale'
            || ($u !== '' && $u === mb_strtolower(trim((string) $this->wholesale_unit))
                && $u !== mb_strtolower(trim((string) $this->unit)));
    }

    /** Base stock ko dono surat mein: "91 pcs (7 carton + 7 pcs)" */
    public function formatBaseQuantity(float $baseQty): string
    {
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $base = $fmt($baseQty) . ' ' . $this->unit;
        if (!$this->hasConversion()) {
            return $base;
        }
        $factor = $this->unitFactor();
        $full = (int) floor($baseQty / $factor);
        $rest = round($baseQty - $full * $factor, 2);
        $whole = $full . ' ' . $this->wholesale_unit . ($rest > 0 ? ' + ' . $fmt($rest) . ' ' . $this->unit : '');
        return $base . ' (' . $whole . ')';
    }

    /** Pieces wali base unit hai to decimal quantity nahi chalegi. */
    public function baseIsPieces(): bool
    {
        return in_array(mb_strtolower(trim((string) $this->unit)), ['pcs', 'pc', 'piece', 'pieces', 'unit', 'units', 'item', 'items'], true);
    }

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