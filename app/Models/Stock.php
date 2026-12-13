<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = ['tenant_id', 'branch_id', 'location_id', 'product_id', 'quantity', 'reserved_quantity'];

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Move stock from one location to another safely.
     * Returns the amount actually moved (may be less than $qty
     * if the source doesn't hold that much).
     *
     * Prevents negative stock, ever.
     */
    public static function move(
        int $fromLocationId,
        int $toLocationId,
        int $productId,
        float $qty
    ): float {
        if ($qty <= 0) {
            return 0.0;
        }

        $source = static::firstOrCreate(
            ['location_id' => $fromLocationId, 'product_id' => $productId],
            ['quantity' => 0]
        );

        // Cap: never let source go below zero
        $actual = min((float) $source->quantity, $qty);

        if ($actual <= 0) {
            return 0.0;
        }

        $source->decrement('quantity', $actual);

        static::firstOrCreate(
            ['location_id' => $toLocationId, 'product_id' => $productId],
            ['quantity' => 0]
        )->increment('quantity', $actual);

        return $actual;
    }
}