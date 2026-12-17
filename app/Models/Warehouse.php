<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = ['tenant_id', 'branch_id', 'name', 'address', 'phone', 'client_ref', 'is_active'];

    // Ek warehouse ki ek location hoti hai (stock ke liye)
    public function location()
    {
        return $this->hasOne(Location::class);
    }
}