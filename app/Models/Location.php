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

    // Location ke stocks
    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }
}
