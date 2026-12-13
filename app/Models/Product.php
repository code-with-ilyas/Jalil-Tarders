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
        'is_active'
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