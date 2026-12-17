<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'driver_id',
        'name', 
        'plate_number', 
        'driver_name', 
        'driver_phone', 
        'location_id',
        'client_ref',
        'is_active'
    ];

    // Vehicle ki location
    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    // Vehicle ka driver (user account)
    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    // Vehicle ki saari sales
    public function sales()
    {
        return $this->hasMany(Sale::class, 'location_id', 'location_id');
    }
}