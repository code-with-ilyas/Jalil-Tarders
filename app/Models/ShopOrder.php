<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ShopOrder extends Model
{
    use BelongsToTenant;

    public const STATUS_PENDING    = 'pending';
    public const STATUS_CONFIRMED  = 'confirmed';
    public const STATUS_DISPATCHED = 'dispatched';
    public const STATUS_DELIVERED  = 'delivered';
    public const STATUS_CANCELLED  = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_PENDING    => 'Naya',
        self::STATUS_CONFIRMED  => 'Confirm',
        self::STATUS_DISPATCHED => 'Dispatch',
        self::STATUS_DELIVERED  => 'Delivered',
        self::STATUS_CANCELLED  => 'Cancelled',
    ];

    /** Badge rang (approved mockup): Naya=red, Confirm=blue, Dispatch=amber, Delivered=green, Cancelled=grey */
    public const STATUS_BADGE_CLASSES = [
        self::STATUS_PENDING    => 'bg-red-100 text-red-700',
        self::STATUS_CONFIRMED  => 'bg-blue-100 text-blue-700',
        self::STATUS_DISPATCHED => 'bg-amber-100 text-amber-700',
        self::STATUS_DELIVERED  => 'bg-green-100 text-green-700',
        self::STATUS_CANCELLED  => 'bg-slate-200 text-slate-500',
    ];

    /** Agla status action: current => [next status => Roman Urdu button label] */
    public const NEXT_ACTIONS = [
        self::STATUS_PENDING    => [self::STATUS_CONFIRMED => 'Confirm karo'],
        self::STATUS_CONFIRMED  => [self::STATUS_DISPATCHED => 'Dispatch karo'],
        self::STATUS_DISPATCHED => [self::STATUS_DELIVERED => 'Delivered karo'],
    ];

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'order_no',
        'customer_id',
        'driver_id',
        'source',
        'status',
        'total',
        'notes',
        'delivery_date',
        'client_ref',
        'converted_sale_id',
        'created_by',
        'confirmed_at',
        'dispatched_at',
        'delivered_at',
        'cancelled_at',
        'cancelled_reason',
    ];

    protected $casts = [
        'total'         => 'decimal:2',
        'delivery_date' => 'date',
        'confirmed_at'  => 'datetime',
        'dispatched_at' => 'datetime',
        'delivered_at'  => 'datetime',
        'cancelled_at'  => 'datetime',
    ];

    // ── Relations ────────────────────────────────────────────────

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function items()
    {
        return $this->hasMany(ShopOrderItem::class);
    }

    public function convertedSale()
    {
        return $this->belongsTo(Sale::class, 'converted_sale_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    // ── Helpers ──────────────────────────────────────────────────

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function statusBadgeClass(): string
    {
        return self::STATUS_BADGE_CLASSES[$this->status] ?? 'bg-slate-200 text-slate-500';
    }

    public function sourceLabel(): string
    {
        return $this->source === 'driver' ? 'Driver app se' : 'Office (phone order)';
    }

    public function isConverted(): bool
    {
        return $this->converted_sale_id !== null;
    }

    /** Edit sirf pending/confirmed aur sale na bani ho tab. */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true)
            && !$this->isConverted();
    }

    /** Delete sirf pending ya cancelled order. */
    public function isDeletable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CANCELLED], true)
            && !$this->isConverted();
    }

    /** Sale banana sirf confirmed/dispatched aur pehle sale na bani ho. */
    public function canConvertToSale(): bool
    {
        return in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_DISPATCHED], true)
            && !$this->isConverted();
    }

    public function canTransitionTo(string $next): bool
    {
        if ($next === self::STATUS_CANCELLED) {
            return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true)
                && !$this->isConverted();
        }

        return isset(self::NEXT_ACTIONS[$this->status][$next]);
    }

    public function itemsCount(): int
    {
        return $this->relationLoaded('items') ? $this->items->count() : $this->items()->count();
    }

    public function totalPieces(): float
    {
        $qty = $this->relationLoaded('items')
            ? $this->items->sum('qty')
            : $this->items()->sum('qty');

        return (float) $qty;
    }

    /**
     * Pending order 24 ghante se purana ho to aging badge ka text,
     * warna null. 24–48 ghante: "1+ Din Purana", us se zyada: "{n} Din Purana".
     */
    public function agingBadge(): ?string
    {
        if ($this->status !== self::STATUS_PENDING || !$this->created_at) {
            return null;
        }

        if ($this->created_at->gt(now()->subDay())) {
            return null;
        }

        $days = (int) $this->created_at->diffInDays(now());

        return $days >= 2 ? "⏰ {$days} Din Purana" : '⏰ 1+ Din Purana';
    }

    /** 24 ghante se purane pending orders ki tadaad (board summary ke liye). */
    public static function pendingAgingCount(): int
    {
        return static::where('status', self::STATUS_PENDING)
            ->where('created_at', '<=', now()->subDay())
            ->count();
    }

    /** Items ke total se order total dobara calculate karke save karein. */
    public function recalculateTotal(): void
    {
        $this->total = round((float) $this->items()->sum('total'), 2);
        $this->save();
    }

    /**
     * Per-tenant sequence: ORD-0001, ORD-0002 ...
     * Caller transaction ke andar ho to lock race-safe rehta hai.
     */
    public static function generateOrderNo(int $tenantId): string
    {
        $last = static::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('order_no');

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last, $m)) {
            $next = (int) $m[1] + 1;
        }

        return 'ORD-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /** Sidebar badge ke liye pending orders ki tadaad. */
    public static function pendingCountForTenant(int $tenantId): int
    {
        return static::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('status', self::STATUS_PENDING)
            ->count();
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }
}
