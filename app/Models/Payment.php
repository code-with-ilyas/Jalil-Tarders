<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'sale_id',
        'amount',
        'payment_method',
        'reference_no',
        'notes',
        'created_by',
        'received_by_name',
        'received_by_user_id',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * User who created/logged this payment (auth()->id() at save time).
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * User who physically received the money (system user, optional).
     */
    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    /**
     * Display name for "Received By":
     *   - linked user's name if a system user was selected
     *   - otherwise the free-text name (helper / non-user)
     *   - otherwise null
     */
    public function receivedByName(): ?string
    {
        return $this->receiver?->name ?? $this->received_by_name;
    }
}