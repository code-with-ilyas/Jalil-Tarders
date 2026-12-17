<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Har offline sync batch ka audit record — kis user/device ne kab
 * kitne records bheje aur un ka nateeja kya raha.
 */
class OfflineSyncLog extends Model
{
    use BelongsToTenant;

    public const SOURCE_MAIN   = 'main';
    public const SOURCE_DRIVER = 'driver';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'device_id',
        'device_label',
        'source',
        'ops_count',
        'synced_count',
        'duplicate_count',
        'review_count',
        'error_count',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'ops_count'       => 'integer',
        'synced_count'    => 'integer',
        'duplicate_count' => 'integer',
        'review_count'    => 'integer',
        'error_count'     => 'integer',
        'started_at'      => 'datetime',
        'finished_at'     => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourceLabel(): string
    {
        return $this->source === self::SOURCE_DRIVER ? 'Driver App' : 'Main System';
    }

    public function hasErrors(): bool
    {
        return $this->error_count > 0;
    }
}
