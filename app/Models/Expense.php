<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'title',
        'category',
        'amount',
        'expense_date',
        'payment_method',
        'reference',
        'notes',
        'created_by',
        'client_ref', // Offline sync idempotency key (online expense par null)
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Alias used on dashboard: $expense->creator
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Convenience accessors
    public function getCategoryLabelAttribute(): string
    {
        return $this->category ? ucfirst(str_replace('_', ' ', $this->category)) : 'Uncategorised';
    }

    public function scopeForRange($query, $from, $to)
    {
        return $query->whereBetween('expense_date', [$from, $to]);
    }
}