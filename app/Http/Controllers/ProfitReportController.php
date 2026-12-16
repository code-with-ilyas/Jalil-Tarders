<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleReturn;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProfitReportController extends Controller
{
    public function index()
    {
        $payload = $this->computeData();

        if (request()->ajax() || request()->wantsJson() || request()->has('ajax')) {
            return response()
                ->view('reports.profit.partials.content', $payload)
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        return view('reports.profit.index', $payload);
    }

    public function pdf()
    {
        $data = $this->computeData();
        $filename = 'profit-report-' . $data['from']->format('Y-m-d') . '-to-' . $data['to']->format('Y-m-d') . '.pdf';

        $pdf = Pdf::loadView('reports.profit.pdf', $data)->setPaper('a4', 'portrait');
        return $pdf->download($filename);
    }

    public function print()
    {
        $data = $this->computeData();
        return view('reports.profit.print', $data);
    }

    /**
     * Screen, PDF aur print — teeno ke liye aik hi calculation.
     */
    private function computeData(): array
    {
        // ── Date filter (same pattern as DashboardController) ──
        $from   = Carbon::today()->startOfDay();
        $to     = Carbon::today()->endOfDay();
        $preset = 'today';

        try {
            if (request()->filled('from') && request()->filled('to')) {
                $from   = Carbon::parse(request('from'))->startOfDay();
                $to     = Carbon::parse(request('to'))->endOfDay();
                $preset = 'custom';
            } elseif (request('range') === 'week') {
                $from   = Carbon::now()->startOfWeek();
                $to     = Carbon::now()->endOfDay();
                $preset = 'week';
            } elseif (request('range') === 'month') {
                $from   = Carbon::now()->startOfMonth();
                $to     = Carbon::now()->endOfDay();
                $preset = 'month';
            }
        } catch (\Throwable) {
            // fall back to today
        }

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $rangeLabel = $from->isSameDay($to)
            ? $from->format('d M Y')
            : $from->format('d M Y') . ' – ' . $to->format('d M Y');

        // ── Revenue (Gross Sales - Returns) ──
        $grossRevenue = (float) Sale::whereBetween('created_at', [$from, $to])
            ->sum('total_amount');

        $returnsAmount = (float) SaleReturn::whereBetween('created_at', [$from, $to])
            ->sum('total_return_amount');

        $revenue = $grossRevenue - $returnsAmount;

        $saleCount   = Sale::whereBetween('created_at', [$from, $to])->count();
        $returnCount = SaleReturn::whereBetween('created_at', [$from, $to])->count();

        // ── COGS (cash-basis: what you purchased in the range) ──
        $cogs = (float) Purchase::whereBetween('purchase_date', [
            $from->toDateString(),
            $to->toDateString(),
        ])->sum('total_amount');

        // ── Operating expenses ──
        $opex = (float) Expense::whereBetween('expense_date', [
            $from->toDateString(),
            $to->toDateString(),
        ])->sum('amount');

        // ── Derived P&L numbers ──
        $grossProfit = $revenue - $cogs;
        $netProfit   = $grossProfit - $opex;

        $baseRev     = max(0, $revenue);
        $grossMargin = $baseRev > 0 ? ($grossProfit / $baseRev) * 100 : 0;
        $netMargin   = $baseRev > 0 ? ($netProfit   / $baseRev) * 100 : 0;
        $cogsRatio   = $baseRev > 0 ? ($cogs        / $baseRev) * 100 : 0;
        $opexRatio   = $baseRev > 0 ? ($opex        / $baseRev) * 100 : 0;

        // ── Expense breakdown by string category ──
        $expenseBreakdown = Expense::whereBetween('expense_date', [
            $from->toDateString(),
            $to->toDateString(),
        ])
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn($r) => [
                'name'  => ucfirst(str_replace('_', ' ', $r->category ?: 'Uncategorised')),
                'value' => (float) $r->total,
            ])->all();

        // ── Daily trend (Revenue vs COGS vs Net Profit) ──
        $chartEnd   = $to->copy();
        $chartStart = $from->isSameDay($to)
            ? $to->copy()->subDays(6)->startOfDay()
            : $from->copy()->startOfDay();

        $capStart = $chartEnd->copy()->subDays(61)->startOfDay();
        if ($chartStart->lt($capStart)) {
            $chartStart = $capStart;
        }

        $salesDaily = Sale::whereBetween('created_at', [$chartStart, $chartEnd])
            ->selectRaw('DATE(created_at) as d, SUM(total_amount) as v')
            ->groupBy('d')->get()->keyBy('d');

        $returnsDaily = SaleReturn::whereBetween('created_at', [$chartStart, $chartEnd])
            ->selectRaw('DATE(created_at) as d, SUM(total_return_amount) as v')
            ->groupBy('d')->get()->keyBy('d');

        $purchaseDaily = Purchase::whereBetween('purchase_date', [
            $chartStart->toDateString(),
            $chartEnd->toDateString(),
        ])
            ->selectRaw('DATE(purchase_date) as d, SUM(total_amount) as v')
            ->groupBy('d')->get()->keyBy('d');

        $expenseDaily = Expense::whereBetween('expense_date', [
            $chartStart->toDateString(),
            $chartEnd->toDateString(),
        ])
            ->selectRaw('DATE(expense_date) as d, SUM(amount) as v')
            ->groupBy('d')->get()->keyBy('d');

        $trend = [];
        $cursor = $chartStart->copy();
        while ($cursor->lte($chartEnd)) {
            $key = $cursor->toDateString();
            $grossDay = (float) ($salesDaily[$key]->v ?? 0);
            $retDay   = (float) ($returnsDaily[$key]->v ?? 0);
            $r   = $grossDay - $retDay;
            $c   = (float) ($purchaseDaily[$key]->v ?? 0);
            $e   = (float) ($expenseDaily[$key]->v  ?? 0);

            $trend[] = [
                'label'   => $cursor->format('D'),
                'date'    => $cursor->format('d M'),
                'revenue' => $r,
                'cogs'    => $c,
                'opex'    => $e,
                'net'     => $r - $c - $e,
            ];
            $cursor->addDay();
        }

        $trendMax = max(
            max(array_column($trend, 'revenue') ?: [1]),
            max(array_column($trend, 'cogs')    ?: [1]),
            max(array_column($trend, 'opex')    ?: [1]),
            abs(min(array_column($trend, 'net') ?: [0]))
        ) ?: 1;

        // ── Top profitable products (case-insensitive normalized name matching) ──
        $revenueByProduct = Sale::whereBetween('sales.created_at', [$from, $to])
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->select('products.name as product_name', DB::raw('SUM(sale_items.total) as revenue'))
            ->groupBy('products.name')
            ->get();

        $costByProduct = PurchaseItem::whereBetween('purchases.purchase_date', [
            $from->toDateString(),
            $to->toDateString(),
        ])
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->select('purchase_items.product_name', DB::raw('SUM(purchase_items.total) as cost'))
            ->groupBy('purchase_items.product_name')
            ->get();

        $mergedProducts = [];
        foreach ($revenueByProduct as $row) {
            $normKey = mb_strtolower(trim((string) $row->product_name));
            if ($normKey === '') continue;
            if (!isset($mergedProducts[$normKey])) {
                $mergedProducts[$normKey] = ['name' => trim((string) $row->product_name), 'revenue' => 0.0, 'cost' => 0.0];
            }
            $mergedProducts[$normKey]['revenue'] += (float) $row->revenue;
        }
        foreach ($costByProduct as $row) {
            $normKey = mb_strtolower(trim((string) $row->product_name));
            if ($normKey === '') continue;
            if (!isset($mergedProducts[$normKey])) {
                $mergedProducts[$normKey] = ['name' => trim((string) $row->product_name), 'revenue' => 0.0, 'cost' => 0.0];
            }
            $mergedProducts[$normKey]['cost'] += (float) $row->cost;
        }

        $topProducts = collect($mergedProducts)->map(function ($p) {
            $rev  = $p['revenue'];
            $cost = $p['cost'];
            return [
                'name'    => $p['name'],
                'revenue' => $rev,
                'cost'    => $cost,
                'profit'  => $rev - $cost,
                'margin'  => $rev > 0 ? (($rev - $cost) / $rev) * 100 : 0,
            ];
        })
            ->sortByDesc('profit')
            ->take(10)
            ->values()
            ->all();

        $payload = compact(
            'from',
            'to',
            'preset',
            'rangeLabel',
            'grossRevenue',
            'returnsAmount',
            'returnCount',
            'revenue',
            'saleCount',
            'cogs',
            'opex',
            'grossProfit',
            'netProfit',
            'grossMargin',
            'netMargin',
            'cogsRatio',
            'opexRatio',
            'expenseBreakdown',
            'trend',
            'trendMax',
            'topProducts'
        );

        return $payload;
    }
}
