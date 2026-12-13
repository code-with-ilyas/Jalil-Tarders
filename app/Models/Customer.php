<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'phone',
        'email',
        'address',
        'type',
        'area',
        'is_active',
        'whatsapp_number',
        'last_whatsapp_sent_at',
        'baqaya_amount',
    ];

    protected $casts = [
        'last_whatsapp_sent_at' => 'datetime',
        'is_active'             => 'boolean',
        'baqaya_amount'         => 'decimal:2',
    ];

    /**
     * Sales relationship
     */
    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Payments relationship
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Total due calculation
     * (Total Billed - Total Payments Received)
     */
    public function totalDue()
    {
        $totalBilled = (float) $this->sales()->sum('total_amount');
        $totalPaid   = (float) $this->payments()->sum('amount');

        return $totalBilled - $totalPaid;
    }

    // Customer.php ke andar relations ke saath yeh add karein
    public function statements()
    {
        return $this->hasMany(CustomerStatement::class);
    }

    // Latest statement nikalne ke liye helper
    public function latestStatement()
    {
        return $this->hasOne(CustomerStatement::class)->latestOfMany();
    }
}
