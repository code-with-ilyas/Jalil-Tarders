<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Purchase;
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

        // ── COGS (sold-items cost basis) ──
        // Har product ki unit cost: pehle product ki Cost Price, warna
        // purchases se weighted-average khareed qeemat (naam match), warna 0.
        // COGS = (sold qty − returned qty) × unit cost.
        $unitCosts = $this->unitCostsByProduct($from, $to);

        $soldByProduct = Sale::whereBetween('sales.created_at', [$from, $to])
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->select('sale_items.product_id', DB::raw("SUM(sale_items.quantity * CASE WHEN sales.type = 'wholesale' THEN COALESCE(NULLIF(products.unit_size, 0), 1) ELSE 1 END) as qty"), DB::raw('SUM(sale_items.total) as revenue'))
            ->groupBy('sale_items.product_id')
            ->get()->keyBy('product_id');

        $returnedByProduct = SaleReturn::whereBetween('sale_returns.created_at', [$from, $to])
            ->join('sale_return_items', 'sale_return_items.sale_return_id', '=', 'sale_returns.id')
            ->leftJoin('sales', 'sales.id', '=', 'sale_returns.sale_id')
            ->leftJoin('products', 'products.id', '=', 'sale_return_items.product_id')
            ->select('sale_return_items.product_id', DB::raw("SUM(sale_return_items.quantity * CASE WHEN sales.type = 'wholesale' THEN COALESCE(NULLIF(products.unit_size, 0), 1) ELSE 1 END) as qty"))
            ->groupBy('sale_return_items.product_id')
            ->get()->keyBy('product_id');

        $netQtyByProduct = [];
        $cogs = 0.0;
        foreach ($soldByProduct as $productId => $row) {
            $netQty = (float) $row->qty - (float) ($returnedByProduct[$productId]->qty ?? 0);
            $netQtyByProduct[$productId] = $netQty;
            $cogs += $netQty * ($unitCosts[$productId] ?? 0.0);
        }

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

        // Daily COGS bhi sold-cost basis par: roz ki net sold qty × unit cost
        $soldDaily = Sale::whereBetween('sales.created_at', [$chartStart, $chartEnd])
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->selectRaw("DATE(sales.created_at) as d, sale_items.product_id, SUM(sale_items.quantity * CASE WHEN sales.type = 'wholesale' THEN COALESCE(NULLIF(products.unit_size, 0), 1) ELSE 1 END) as qty")
            ->groupBy('d', 'sale_items.product_id')
            ->get();

        $returnedDaily = SaleReturn::whereBetween('sale_returns.created_at', [$chartStart, $chartEnd])
            ->join('sale_return_items', 'sale_return_items.sale_return_id', '=', 'sale_returns.id')
            ->leftJoin('sales', 'sales.id', '=', 'sale_returns.sale_id')
            ->leftJoin('products', 'products.id', '=', 'sale_return_items.product_id')
            ->selectRaw("DATE(sale_returns.created_at) as d, sale_return_items.product_id, SUM(sale_return_items.quantity * CASE WHEN sales.type = 'wholesale' THEN COALESCE(NULLIF(products.unit_size, 0), 1) ELSE 1 END) as qty")
            ->groupBy('d', 'sale_return_items.product_id')
            ->get();

        $cogsDaily = [];
        foreach ($soldDaily as $row) {
            $cogsDaily[$row->d] = ($cogsDaily[$row->d] ?? 0) + (float) $row->qty * ($unitCosts[$row->product_id] ?? 0.0);
        }
        foreach ($returnedDaily as $row) {
            $cogsDaily[$row->d] = ($cogsDaily[$row->d] ?? 0) - (float) $row->qty * ($unitCosts[$row->product_id] ?? 0.0);
        }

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
            $c   = (float) ($cogsDaily[$key] ?? 0);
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

        // ── Top profitable products (cost = net sold qty × unit cost) ──
        $productNames = \App\Models\Product::whereIn('id', array_keys($netQtyByProduct))
            ->pluck('name', 'id');

        $topProducts = collect($netQtyByProduct)->map(function ($netQty, $productId) use ($soldByProduct, $unitCosts, $productNames) {
            $rev  = (float) ($soldByProduct[$productId]->revenue ?? 0);
            $cost = $netQty * ($unitCosts[$productId] ?? 0.0);
            return [
                'name'    => $productNames[$productId] ?? 'Product #' . $productId,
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

    /**
     * Har product ki unit cost: pehle Cost Price, warna range ki purchases
     * se weighted-average, warna tamam purchases se average, warna 0.
     * Purchase items free-text naam hain — match normalized naam par hota hai.
     * Purchase query se shuru karte hain taake tenant scope lage.
     */
    private function unitCostsByProduct(Carbon $from, Carbon $to): array
    {
        $avgByName = function ($query) {
            return $query
                ->leftJoin('products', 'products.id', '=', 'purchase_items.product_id')
                ->select('purchase_items.product_name', DB::raw('SUM(purchase_items.total) as total'), DB::raw("SUM(purchase_items.quantity * CASE WHEN LOWER(purchase_items.unit) = LOWER(products.wholesale_unit) AND LOWER(purchase_items.unit) <> LOWER(products.unit) THEN COALESCE(NULLIF(products.unit_size, 0), 1) ELSE 1 END) as qty"))
                ->groupBy('purchase_items.product_name')
                ->get()
                ->mapWithKeys(function ($row) {
                    $key = mb_strtolower(trim((string) $row->product_name));
                    $avg = (float) $row->qty > 0 ? (float) $row->total / (float) $row->qty : 0.0;
                    return [$key => $avg];
                })
                ->all();
        };

        $rangeAvg = $avgByName(
            Purchase::whereBetween('purchases.purchase_date', [$from->toDateString(), $to->toDateString()])
                ->join('purchase_items', 'purchase_items.purchase_id', '=', 'purchases.id')
        );
        $allTimeAvg = $avgByName(
            Purchase::join('purchase_items', 'purchase_items.purchase_id', '=', 'purchases.id')
        );

        $costs = [];
        foreach (\App\Models\Product::all(['id', 'name', 'cost_price']) as $product) {
            if ($product->cost_price !== null) {
                $costs[$product->id] = (float) $product->cost_price;
                continue;
            }
            $key = mb_strtolower(trim((string) $product->name));
            $costs[$product->id] = $rangeAvg[$key] ?? $allTimeAvg[$key] ?? 0.0;
        }

        return $costs;
    }
}
