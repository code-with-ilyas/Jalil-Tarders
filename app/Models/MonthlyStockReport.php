<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyStockReport extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'report_no',
        'month',
        'status',
        'total_opening',
        'total_in',
        'total_out',
        'total_closing',
        'total_value',
        'generated_by',
        'generated_at',
    ];

    protected $casts = [
        'total_opening' => 'decimal:2',
        'total_in'      => 'decimal:2',
        'total_out'     => 'decimal:2',
        'total_closing' => 'decimal:2',
        'total_value'   => 'decimal:2',
        'generated_at'  => 'datetime',
    ];

    // ============================================
    // Relations
    // ============================================
    public function items()
    {
        return $this->hasMany(MonthlyStockReportItem::class);
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    // ============================================
    // Helpers
    // ============================================

    /**
     * Human month label, e.g. "October 2026"
     */
    public function monthLabel(): string
    {
        try {
            return \Carbon\Carbon::createFromFormat('Y-m', $this->month)->format('F Y');
        } catch (\Throwable $e) {
            return $this->month;
        }
    }

    /**
     * Items filtered by lens: combined | shops | vehicles
     */
    public function itemsForLens(string $lens = 'combined')
    {
        $q = $this->items();

        if ($lens === 'shops') {
            $q->whereIn('location_type', ['shop', 'warehouse']);
        } elseif ($lens === 'vehicles') {
            $q->where('location_type', 'vehicle');
        }

        return $q;
    }

    /**
     * Lens-specific totals (recomputed from items).
     * Header totals are combined-only; lens totals must be derived.
     */
    public function totalsForLens(string $lens = 'combined'): array
    {
        $rows = $this->itemsForLens($lens)->get();

        return [
            'opening' => (float) $rows->sum('opening'),
            'in'      => (float) $rows->sum('in_qty'),
            'out'     => (float) $rows->sum('out_qty'),
            'closing' => (float) $rows->sum('closing'),
            'value'   => (float) $rows->sum('value'),
        ];
    }

    /**
     * Lens label for display
     */
    public function lensLabel(string $lens): string
    {
        return match ($lens) {
            'shops'    => 'Main POS / Shops',
            'vehicles' => 'Vehicles',
            default    => 'Combined',
        };
    }
}