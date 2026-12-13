<?php

namespace App\Console\Commands;

use App\Models\Location;
use App\Models\MonthlyStockReport;
use App\Models\MonthlyStockReportItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateMonthlyStockReport extends Command
{
    protected $signature = 'stock:generate-monthly-report
                            {--tenant= : Generate report for a specific tenant ID}
                            {--month= : Specific month YYYY-MM (default = previous month)}
                            {--all   : Backfill every month that has movement data}';

    protected $description = 'Generate monthly stock report snapshots';

    public function handle(): int
    {
        $tenantOpt = $this->option('tenant');
        if ($tenantOpt !== null && $tenantOpt !== '') {
            $tenantIds = [(int) $tenantOpt];
        } else {
            $active = Tenant::where('is_active', true)->pluck('id')->all();
            $tenantIds = !empty($active) ? $active : [null];
        }

        if ($this->option('all')) {
            foreach ($tenantIds as $tid) {
                $this->backfillAll($tid);
            }
            return self::SUCCESS;
        }

        $month = $this->option('month')
            ?? Carbon::now()->subMonthNoOverflow()->format('Y-m');

        foreach ($tenantIds as $tid) {
            $res = $this->generateForMonth($month, $tid);
            if ($res !== self::SUCCESS) {
                return $res;
            }
        }

        return self::SUCCESS;
    }

    /**
     * Generate the report for one specific month (idempotent).
     */
    private function generateForMonth(string $month, ?int $tenantId = null): int
    {
        try {
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Throwable $e) {
            $this->error("Invalid month format: {$month}. Expected YYYY-MM.");
            return self::FAILURE;
        }

        $end = $start->copy()->endOfMonth();

        $scopeT = fn ($q) => $tenantId !== null ? $q->where('tenant_id', $tenantId) : $q;

        // ---------- Opening balances BEFORE month start ----------
        $openingIn = $scopeT(StockMovement::withoutGlobalScope('tenant'))
            ->whereNotNull('to_location_id')
            ->where('created_at', '<', $start)
            ->selectRaw('to_location_id as loc_id, product_id, SUM(quantity) as total')
            ->groupBy('loc_id', 'product_id')
            ->get();

        $openingOut = $scopeT(StockMovement::withoutGlobalScope('tenant'))
            ->whereNotNull('from_location_id')
            ->where('created_at', '<', $start)
            ->selectRaw('from_location_id as loc_id, product_id, SUM(quantity) as total')
            ->groupBy('loc_id', 'product_id')
            ->get();

        $openingMap = [];
        foreach ($openingIn as $r) {
            $openingMap["{$r->loc_id}|{$r->product_id}"] = (float) $r->total;
        }
        foreach ($openingOut as $r) {
            $k = "{$r->loc_id}|{$r->product_id}";
            $openingMap[$k] = ($openingMap[$k] ?? 0) - (float) $r->total;
        }

        // ---------- In / Out DURING the month ----------
        $inMap = $scopeT(StockMovement::withoutGlobalScope('tenant'))
            ->whereNotNull('to_location_id')
            ->whereBetween('created_at', [$start, $end->copy()->endOfDay()])
            ->selectRaw('to_location_id as loc_id, product_id, SUM(quantity) as total')
            ->groupBy('loc_id', 'product_id')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->loc_id}|{$r->product_id}" => (float) $r->total])
            ->toArray();

        $outMap = $scopeT(StockMovement::withoutGlobalScope('tenant'))
            ->whereNotNull('from_location_id')
            ->whereBetween('created_at', [$start, $end->copy()->endOfDay()])
            ->selectRaw('from_location_id as loc_id, product_id, SUM(quantity) as total')
            ->groupBy('loc_id', 'product_id')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->loc_id}|{$r->product_id}" => (float) $r->total])
            ->toArray();

        // ---------- Build rows ----------
        $allKeys = array_unique(array_merge(
            array_keys($openingMap),
            array_keys($inMap),
            array_keys($outMap)
        ));

        if (empty($allKeys)) {
            $this->warn("No stock movement data for {$month} (tenant=" . ($tenantId ?? 'global') . "). Skipping.");
            return self::SUCCESS;
        }

        $products  = $scopeT(Product::withoutGlobalScope('tenant'))->get()->keyBy('id');
        $locations = $scopeT(Location::withoutGlobalScope('tenant'))->get()->keyBy('id');

        $rows = [];
        $totals = ['opening' => 0, 'in' => 0, 'out' => 0, 'closing' => 0, 'value' => 0];

        foreach ($allKeys as $key) {
            [$locId, $productId] = explode('|', $key);

            $loc     = $locations->get((int) $locId);
            $product = $products->get((int) $productId);

            if (!$loc || !$product) {
                continue;
            }

            $opening = (float) ($openingMap[$key] ?? 0);
            $in      = (float) ($inMap[$key] ?? 0);
            $out     = (float) ($outMap[$key] ?? 0);
            $closing = $opening + $in - $out;

            if ($opening == 0 && $in == 0 && $out == 0 && $closing == 0) {
                continue;
            }

            $rate  = (float) ($product->retailPrice() ?? 0);
            $value = $closing * $rate;

            $rows[] = [
                'location_id'   => $loc->id,
                'location_name' => $loc->name,
                'location_type' => $loc->type,
                'product_id'    => $product->id,
                'product_name'  => $product->name,
                'product_sku'   => $product->sku,
                'unit'          => $product->unit,
                'rate'          => $rate,
                'opening'       => $opening,
                'in_qty'        => $in,
                'out_qty'       => $out,
                'closing'       => $closing,
                'value'         => $value,
            ];

            $totals['opening'] += $opening;
            $totals['in']      += $in;
            $totals['out']     += $out;
            $totals['closing'] += $closing;
            $totals['value']   += $value;
        }

        if (empty($rows)) {
            $this->warn("No meaningful rows for {$month}. Skipping.");
            return self::SUCCESS;
        }

        // ---------- Save (idempotent) ----------
        DB::transaction(function () use ($month, $rows, $totals, $tenantId) {
            $reportNo = ($tenantId !== null && $tenantId > 1)
                ? "SR-T{$tenantId}-{$month}"
                : "SR-{$month}";

            $report = MonthlyStockReport::withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => $tenantId, 'month' => $month],
                [
                    'report_no'     => $reportNo,
                    'status'        => 'finalized',
                    'total_opening' => $totals['opening'],
                    'total_in'      => $totals['in'],
                    'total_out'     => $totals['out'],
                    'total_closing' => $totals['closing'],
                    'total_value'   => $totals['value'],
                    'generated_by'  => auth()->id(),
                    'generated_at'  => now(),
                ]
            );

            $report->items()->delete();

            foreach ($rows as $row) {
                MonthlyStockReportItem::create(array_merge(
                    $row,
                    ['monthly_stock_report_id' => $report->id]
                ));
            }
        });

        logger()->info("Monthly stock report generated: {$month} (tenant=" . ($tenantId ?? 'global') . ", items=" . $this->rowCount($rows) . ")");
        $this->info("✓ {$month}  ({$this->rowCount($rows)} items, closing {$totals['closing']} units, value Rs. " . number_format($totals['value'], 2) . ")");

        return self::SUCCESS;
    }

    /**
     * Backfill every month that has movement data.
     */
    private function backfillAll(?int $tenantId = null): int
    {
        $base = StockMovement::withoutGlobalScope('tenant')
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId));
        $min = (clone $base)->min('created_at');
        $max = (clone $base)->max('created_at');

        if (!$min || !$max) {
            $this->warn('No stock movements in the database yet.');
            return self::SUCCESS;
        }

        $cursor = Carbon::parse($min)->startOfMonth();
        $end    = Carbon::parse($max)->startOfMonth();
        $count  = 0;

        $this->info("Backfilling from {$cursor->format('Y-m')} → {$end->format('Y-m')}");

        while ($cursor->lte($end)) {
            $this->generateForMonth($cursor->format('Y-m'), $tenantId);
            $cursor->addMonth();
            $count++;
        }

        $this->info("Backfill complete: {$count} months processed.");
        return self::SUCCESS;
    }

    private function rowCount(array $rows): int
    {
        return count($rows);
    }
}