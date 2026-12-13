<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SystemTaskSetting extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'command',
        'recipient_email',
        'is_enabled',
        'frequency',
        'run_time',
        'day_of_month',
        'timezone',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'day_of_month' => 'integer',
    ];
}