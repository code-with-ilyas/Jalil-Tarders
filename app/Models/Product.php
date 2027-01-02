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

    /** 1 Cotton mein kitni Pieces/Liters quantity hai (conversion factor). */
    public function unitFactor(): float
    {
        $f = (float) ($this->unit_size ?? 0);
        return $f > 0 ? $f : 1.0;
    }

    /** Poore software mein sirf Cotton / Liters / Pieces nazar ayega. Purane kg/bag/carton naam Cotton mein dikhenge, data delete nahi hoga. */
    public static function cleanUnitLabel(?string $unit): string
    {
        $u = mb_strtolower(trim((string) $unit));
        if ($u === '') return '';
        if (in_array($u, ['pcs','pc','piece','pieces'], true)) return 'Pieces';
        if (in_array($u, ['liter','liters','litre','litres','l'], true)) return 'Liters';
        if ($u === 'cotton') return 'Cotton';
        // User ki banayi hui unit hai to usi ka naam, warna purana naam Cotton.
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('units')) {
                $name = Unit::where('code', $u)->value('name');
                if ($name) return $name;
            }
        } catch (\Throwable $e) {
        }
        return 'Cotton';
    }

    public function displayUnit(): string { return static::cleanUnitLabel($this->unit); }
    public function displayWholesaleUnit(): string { return static::cleanUnitLabel($this->wholesale_unit ?: $this->unit); }
    public function hasLegacyUnit(): bool
    {
        $allowed = ['cotton','liter','liters','pcs','pieces',''];
        return !in_array(mb_strtolower(trim((string) $this->unit)), $allowed, true)
            || !in_array(mb_strtolower(trim((string) $this->wholesale_unit)), $allowed, true);
    }

    public function hasConversion(): bool
    {
        return $this->unitFactor() > 1
            && $this->displayWholesaleUnit() !== $this->displayUnit()
            && $this->displayWholesaleUnit() === 'Cotton';
    }

    /** Quantity ko stock wali base (retail) quantity mein badlein. */
    public function toBaseQuantity(float $qty, ?string $unitTypeOrUnit = null): float
    {
        $u = mb_strtolower(trim((string) $unitTypeOrUnit));
        $isWholesale = $this->hasConversion() && ($u === 'wholesale'
            || ($u !== '' && $u !== 'retail' && static::cleanUnitLabel($u) === $this->displayWholesaleUnit()
                && static::cleanUnitLabel($u) !== $this->displayUnit()));
        return round($qty * ($isWholesale ? $this->unitFactor() : 1.0), 2);
    }

    public function isWholesaleUnit(?string $unit): bool
    {
        $u = mb_strtolower(trim((string) $unit));
        return $this->hasConversion() && ($u === 'wholesale'
            || ($u !== '' && static::cleanUnitLabel($u) === $this->displayWholesaleUnit()
                && static::cleanUnitLabel($u) !== $this->displayUnit()));
    }

    /** Base stock: "91 Pieces (7 Cotton + 7 Pieces)" ya sirf "80 Cotton" */
    public function formatBaseQuantity(float $baseQty): string
    {
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $base = $fmt($baseQty) . ' ' . $this->displayUnit();
        if (!$this->hasConversion()) {
            return $base;
        }
        $factor = $this->unitFactor();
        $full = (int) floor($baseQty / $factor);
        // 99 Pieces (0 Cotton + 99 Pieces) duplicate hai — sirf simple quantity.
        if ($full === 0) {
            return $base;
        }
        $rest = round($baseQty - $full * $factor, 2);
        $whole = $full . ' ' . $this->displayWholesaleUnit() . ($rest > 0 ? ' + ' . $fmt($rest) . ' ' . $this->displayUnit() : '');
        return $base . ' (' . $whole . ')';
    }

    /** Pieces wali base unit hai to decimal quantity nahi chalegi. */
    public function baseIsPieces(): bool
    {
        return in_array(mb_strtolower(trim((string) $this->unit)), ['pcs', 'pc', 'piece', 'pieces', 'unit', 'units', 'item', 'items'], true);
    }

    /** Sirf wholesale diya to wholesale only, dono+factor to dono, sirf retail to retail only. */
    public function hasWholesale(): bool { return $this->wholesalePrice() > 0; }
    public function hasRetail(): bool
    {
        return $this->retailPrice() > 0
            && ($this->hasConversion() || $this->displayUnit() !== 'Cotton' || !$this->hasWholesale());
    }
    /** Ek hi unit label: conversion hai to Cotton / Pieces, warna sirf ek unit (double nahi). */
    public function unitLabel(): string
    {
        return $this->hasConversion()
            ? $this->displayWholesaleUnit() . ' / ' . $this->displayUnit()
            : $this->displayUnit();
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