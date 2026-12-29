<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'purchase_no',
        'supplier_id',
        'supplier_invoice_no',
        'purchase_date',
        'items_summary',
        'total_amount',
        'paid_amount',
        'due_amount',
        'status',
        'stock_applied',
        'notes',
        'created_by',
        'client_ref', // Offline sync idempotency key (online purchase par null)
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'total_amount'  => 'decimal:2',
        'paid_amount'   => 'decimal:2',
        'due_amount'    => 'decimal:2',
        'stock_applied' => 'boolean',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class)->orderByDesc('paid_at');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class)->latest();
    }

    /** Supplier ko wapas kiye gaye maal ki kul qeemat. */
    public function returnedAmount(): float
    {
        return (float) $this->returns()->sum('total_amount');
    }

    /** Kisi purchase item ki kul returned quantity. */
    public function getReturnedQuantity(int $purchaseItemId): float
    {
        return PurchaseReturn::returnedQuantityForItem($purchaseItemId);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Recalculate paid/due/status based on payments and purchase returns.
    // Supplier due har jagah purchases.due_amount se banta hai, is liye
    // returns yahin minus hote hain taake supplier list/show, dashboard
    // aur reports sab jagah due sahi rahe.
    public function recalculate(): void
    {
        $paid     = (float) $this->payments()->sum('amount');
        $returned = $this->returnedAmount();
        $total    = (float) $this->total_amount;
        $due      = max(0, $total - $returned - $paid);

        if ($total > 0 && $returned >= $total) {
            $status = 'returned';
        } elseif ($due <= 0 && $paid > 0) {
            $status = 'paid';
        } elseif ($paid > 0 || $returned > 0) {
            $status = 'partial';
        } else {
            $status = 'unpaid';
        }

        $this->update([
            'paid_amount' => $paid,
            'due_amount'  => $due,
            'status'      => $status,
        ]);
    }

    public function scopeForRange($query, $from, $to)
    {
        return $query->whereBetween('purchase_date', [$from, $to]);
    }

    public static function generateNumber(): string
    {
        $prefix = 'PO-' . now()->format('Ym') . '-';
        $last   = static::where('purchase_no', 'like', $prefix . '%')
            ->orderByDesc('id')->value('purchase_no');
        $seq    = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}