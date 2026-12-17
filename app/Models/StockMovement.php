<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'branch_id',
        'from_location_id', 'to_location_id', 'product_id', 
        'quantity', 'type', 'reference_type', 'reference_id', 
        'created_by', 'notes', 'client_ref'
    ];

    public function fromLocation()
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation()
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}