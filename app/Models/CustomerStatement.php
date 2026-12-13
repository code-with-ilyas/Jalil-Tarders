<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerStatement extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'image_path',
        'due_amount',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}