<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Offline istemal karne wala device (browser profile).
 * device_id client par generate hota hai aur localStorage mein rehta hai.
 */
class OfflineDevice extends Model
{
    use BelongsToTenant;

    public const SOURCE_MAIN   = 'main';
    public const SOURCE_DRIVER = 'driver';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'device_id',
        'label',
        'source',
        'last_seen_at',
        'last_snapshot_at',
    ];

    protected $casts = [
        'last_seen_at'     => 'datetime',
        'last_snapshot_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourceLabel(): string
    {
        return $this->source === self::SOURCE_DRIVER ? 'Driver App' : 'Main System';
    }
}
