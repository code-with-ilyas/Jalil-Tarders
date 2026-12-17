<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleReturn extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'branch_id',
        'return_no', 'sale_id', 'customer_id', 'location_id',
        'total_return_amount', 'refund_method', 'notes', 'created_by', 'client_ref'
    ];

    public function sale() { return $this->belongsTo(Sale::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function items() { return $this->hasMany(SaleReturnItem::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
}