<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseReturn extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'branch_id',
        'return_no', 'purchase_id', 'supplier_id', 'location_id',
        'return_date', 'total_amount', 'refund_method', 'status',
        'notes', 'created_by',
    ];

    protected $casts = [
        'return_date'  => 'date',
        'total_amount' => 'decimal:2',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Kisi purchase item ki kul returned quantity (is return ko exclude karke bhi). */
    public static function returnedQuantityForItem(int $purchaseItemId, ?int $excludeReturnId = null): float
    {
        return (float) PurchaseReturnItem::where('purchase_item_id', $purchaseItemId)
            ->when($excludeReturnId, fn ($q) => $q->where('purchase_return_id', '!=', $excludeReturnId))
            ->sum('quantity');
    }
}
