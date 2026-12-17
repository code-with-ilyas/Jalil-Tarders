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

    public const TYPE_STOCK_SHORT         = 'stock_short';
    public const TYPE_ASSIGNMENT_SHORT    = 'assignment_short';
    public const TYPE_RETURN_EXCESS       = 'return_excess';
    public const TYPE_STOCK_RETURN_EXCESS = 'stock_return_excess';
    public const TYPE_ADJUSTMENT_SHORT    = 'adjustment_short';

    public const TYPE_LABELS = [
        self::TYPE_STOCK_SHORT         => 'Sale par stock kam',
        self::TYPE_ASSIGNMENT_SHORT    => 'Assignment par stock kam',
        self::TYPE_RETURN_EXCESS       => 'Sale return zyada',
        self::TYPE_STOCK_RETURN_EXCESS => 'Stock return zyada',
        self::TYPE_ADJUSTMENT_SHORT    => 'Stock adjustment zyada',
    ];

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'type',
        'sale_id',
        'reference_type',
        'reference_id',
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

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? 'Stock kami';
    }

    /** Review se jura record (assignment / sale return waghera), agar ho. */
    public function referenceRecord()
    {
        if (!$this->reference_type || !$this->reference_id) {
            return null;
        }

        $class = $this->reference_type;
        if (!class_exists($class)) {
            return null;
        }

        return $class::find($this->reference_id);
    }

    /** Review ki reference ka display label (invoice / assignment no waghera). */
    public function referenceLabel(): ?string
    {
        if ($this->sale) {
            return $this->sale->invoice_no;
        }

        $record = $this->referenceRecord();
        if (!$record) {
            return null;
        }

        return $record->assignment_no ?? $record->return_no ?? $record->purchase_no ?? ('#' . $record->id);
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
