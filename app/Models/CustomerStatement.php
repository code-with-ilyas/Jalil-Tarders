<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerStatement extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'image_path',
        'due_amount',
        'period_from',
        'period_to',
        'opening_balance',
        'total_sales',
        'total_payments',
        'total_returns',
        'closing_balance',
        'generated_by',
    ];

    protected $casts = [
        'period_from'     => 'date',
        'period_to'       => 'date',
        'opening_balance' => 'decimal:2',
        'total_sales'     => 'decimal:2',
        'total_payments'  => 'decimal:2',
        'total_returns'   => 'decimal:2',
        'closing_balance' => 'decimal:2',
        'due_amount'      => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
