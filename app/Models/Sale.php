<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'invoice_no',
        'client_ref',          // Offline sync idempotency key (online sale par null)
        'customer_id',
        'customer_phone',      // ⭐ NEW
        'customer_email',      // ⭐ NEW
        'whatsapp_number',     // ⭐ NEW
        'whatsapp_sent_at',    // ⭐ NEW
        'email_sent_at',       // ⭐ NEW
        'location_id',
        'driver_id',
        'type',
        'sub_total',           // ⭐ NEW
        'discount',            // ⭐ NEW
        'total_amount',
        'paid_amount',
        'due_amount',
        'payment_type',
        'is_driver_sale',
        'notes',               // ⭐ NEW
        'sale_date',           // ⭐ NEW
        'created_by',
    ];

    protected $casts = [
        'is_driver_sale'   => 'boolean',
        'total_amount'     => 'decimal:2',
        'paid_amount'      => 'decimal:2',
        'due_amount'       => 'decimal:2',
        'sub_total'        => 'decimal:2',
        'discount'         => 'decimal:2',
        'whatsapp_sent_at' => 'datetime',
        'email_sent_at'    => 'datetime',
        'sale_date'        => 'date',
    ];

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function returns()
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function offlineReviews()
    {
        return $this->hasMany(OfflineSyncReview::class);
    }

    /** Kya yeh sale offline mode se sync hui thi? */
    public function isOfflineSale(): bool
    {
        return !empty($this->client_ref);
    }

    // ============================================
    // HELPERS
    // ============================================

    public function isCash()
    {
        return $this->payment_type === 'cash';
    }

    public function isCredit()
    {
        return $this->payment_type === 'credit';
    }

    public function getReturnedQuantity($saleItemId)
    {
        return \App\Models\SaleReturnItem::where('sale_item_id', $saleItemId)->sum('quantity');
    }

    // ============================================
    // NEW HELPERS
    // ============================================

    /**
     * WhatsApp bhejne ke liye ready phone number
     * Priority: whatsapp_number > customer_phone > customer->phone
     */
    public function whatsappPhone()
    {
        return $this->whatsapp_number
            ?? $this->customer_phone
            ?? $this->customer->phone
            ?? null;
    }

    /**
     * Email bhejne ke liye ready email
     * Priority: customer_email > customer->email
     */
    public function contactEmail()
    {
        return $this->customer_email
            ?? $this->customer->email
            ?? null;
    }

    /**
     * Kya WhatsApp bheja ja chuka hai?
     */
    public function whatsappSent()
    {
        return $this->whatsapp_sent_at !== null;
    }

    /**
     * Kya email bheja ja chuka hai?
     */
    public function emailSent()
    {
        return $this->email_sent_at !== null;
    }
}