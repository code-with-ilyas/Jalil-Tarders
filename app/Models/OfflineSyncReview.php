<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfflineSyncReview extends Model
{
    use HasFactory, BelongsToTenant;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_RESOLVED  = 'resolved';
    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'sale_id',
        'product_id',
        'location_id',
        'requested_qty',
        'available_qty',
        'shortfall_qty',
        'status',
        'resolved_by',
        'resolved_at',
        'note',
    ];

    protected $casts = [
        'requested_qty' => 'decimal:2',
        'available_qty' => 'decimal:2',
        'shortfall_qty' => 'decimal:2',
        'resolved_at'   => 'datetime',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public static function pendingCountForTenant(?int $tenantId): int
    {
        if ($tenantId === null || !\Illuminate\Support\Facades\Schema::hasTable('offline_sync_reviews')) {
            return 0;
        }

        return static::withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->where('status', self::STATUS_PENDING)
            ->count();
    }
}
