<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'file_name',
        'file_path',
        'file_size',
        'sales_summary',
        'products_summary',
        'system_summary', // ✅ NEW
    ];

    protected $casts = [
        'sales_summary'    => 'array',
        'products_summary' => 'array',
        'system_summary'   => 'array', // ✅ NEW
    ];
}