<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAssignmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_assignment_id',
        'product_id',
        'quantity',
        'returned_quantity',
    ];

    public function stockAssignment()
    {
        return $this->belongsTo(StockAssignment::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Bachi hui quantity (jo abhi gaari/shop par hai)
    public function remainingQuantity()
    {
        return $this->quantity - $this->returned_quantity;
    }
}