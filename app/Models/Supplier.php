<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'branch_id',
        'name', 'company_name', 'phone', 'email', 'address', 'notes', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function payments()
    {
        return $this->hasMany(PurchasePayment::class);
    }

    public function totalPurchased()
    {
        return (float) $this->purchases()->sum('total_amount');
    }

    public function totalPaid()
    {
        return (float) $this->purchases()->sum('paid_amount');
    }

    public function totalDue()
    {
        return (float) $this->purchases()->sum('due_amount');
    }

    /** Supplier ko wapas kiye gaye maal ki kul qeemat (tamam purchases). */
    public function totalReturned()
    {
        return (float) PurchaseReturn::where('supplier_id', $this->id)->sum('total_amount');
    }
}