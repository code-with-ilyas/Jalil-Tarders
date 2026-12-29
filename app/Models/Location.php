<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = ['tenant_id', 'branch_id', 'name', 'type', 'warehouse_id', 'client_ref', 'is_active'];

    // Agar location warehouse hai to uski details
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    // ... existing code ...

    /**
     * Sirf Main Warehouse — saara stock yahin hota hai, drivers ko
     * assignment aur shop POS sale bhi yahin se hoti hai.
     * Naam mein "main" wala pehle, warna sab se pehla active warehouse.
     */
    public static function mainWarehouse(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where('type', 'warehouse')
            ->orderByRaw("CASE WHEN LOWER(name) LIKE '%main%' THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN warehouse_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->first();
    }

    // Location ke stocks
    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }
}
