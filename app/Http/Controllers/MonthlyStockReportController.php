<?php

namespace App\Http\Controllers;

use App\Models\MonthlyStockReport;
use App\Models\Product;
use App\Models\StockMovement;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MonthlyStockReportController extends Controller
{
    /**
     * List all finalized reports + live preview of current (unclosed) month.
     */
    public function index(Request $request)
    {
        // ⭐ Search — month ya report no
        $query = MonthlyStockReport::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('month', 'LIKE', "%{$search}%")
                  ->orWhere('report_no', 'LIKE', "%{$search}%");
            });
        }

        $reports = $query->latest('month')
            ->paginate(100, ['*'], 'reports_page')
            ->withQueryString();

        $currentMonth   = Carbon::now()->format('Y-m');
        $currentPreview = $this->buildPreview($currentMonth);

        // ⭐ AJAX — sirf partial return karein (live search ke liye)
        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('reports.stock.partials.grid', compact('reports'))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        return view('reports.stock.index', compact(
            'reports',
            'currentPreview',
            'currentMonth'
        ));
    }

    /**
     * Show one report — dispatches to a dedicated view per lens.
     */
    public function show(string $month, string $lens = 'combined')
    {
        $report = MonthlyStockReport::where('month', $month)->firstOrFail();
        $lens   = $this->normalizeLens($lens);

        $items = $report->itemsForLens($lens)
            ->orderBy('location_type')
            ->orderBy('location_name')
            ->orderBy('product_name')
            ->get();

        $totals = $report->totalsForLens($lens);

        $viewName = match ($lens) {
            'shops'    => 'reports.stock.show-shops',
            'vehicles' => 'reports.stock.show-vehicles',
            default    => 'reports.stock.show',
        };

        return view($viewName, compact('report', 'items', 'totals', 'lens'));
    }

    /**
     * Download PDF — dispatches to a dedicated PDF template per lens.
     */
    public function pdf(string $month, string $lens = 'combined')
    {
        $report = MonthlyStockReport::where('month', $month)->firstOrFail();
        $lens   = $this->normalizeLens($lens);

        $items = $report->itemsForLens($lens)
            ->orderBy('location_type')
            ->orderBy('location_name')
            ->orderBy('product_name')
            ->get();

        $totals = $report->totalsForLens($lens);

        $viewName = match ($lens) {
            'shops'    => 'reports.stock.pdf-shops',
            'vehicles' => 'reports.stock.pdf-vehicles',
            default    => 'reports.stock.pdf',
        };

        $filename = 'stock-report-' . $month . '-' . $lens . '.pdf';

        $pdf = Pdf::loadView($viewName, compact('report', 'items', 'totals', 'lens'))
            ->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    /**
     * Sanitise the lens parameter.
     */
    private function normalizeLens(string $lens): string
    {
        return in_array($lens, ['combined', 'shops', 'vehicles'], true)
            ? $lens
            : 'combined';
    }

    /**
     * Live preview for the current (unclosed) month.
     */
    private function buildPreview(string $month)
    {
        try {
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Throwable $e) {
            return null;
        }
        $end = $start->copy()->endOfMonth();

        $openingIn = StockMovement::whereNotNull('to_location_id')
            ->where('created_at', '<', $start)
            ->selectRaw('to_location_id as loc_id, product_id, SUM(quantity) as total')
            ->groupBy('loc_id', 'product_id')
            ->get();

        $openingOut = StockMovement::whereNotNull('from_location_id')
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

        $inMap = StockMovement::whereNotNull('to_location_id')
            ->whereBetween('created_at', [$start, $end->copy()->endOfDay()])
            ->selectRaw('to_location_id as loc_id, product_id, SUM(quantity) as total')
            ->groupBy('loc_id', 'product_id')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->loc_id}|{$r->product_id}" => (float) $r->total])
            ->toArray();

        $outMap = StockMovement::whereNotNull('from_location_id')
            ->whereBetween('created_at', [$start, $end->copy()->endOfDay()])
            ->selectRaw('from_location_id as loc_id, product_id, SUM(quantity) as total')
            ->groupBy('loc_id', 'product_id')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->loc_id}|{$r->product_id}" => (float) $r->total])
            ->toArray();

        $allKeys = array_unique(array_merge(
            array_keys($openingMap),
            array_keys($inMap),
            array_keys($outMap)
        ));

        $totals = [
            'opening'  => 0.0,
            'in'       => 0.0,
            'out'      => 0.0,
            'closing'  => 0.0,
            'value'    => 0.0,
            'products' => 0,
        ];

        $productsById = Product::with('prices')->get()->keyBy('id');

        foreach ($allKeys as $key) {
            $opening = (float) ($openingMap[$key] ?? 0);
            $in      = (float) ($inMap[$key]      ?? 0);
            $out     = (float) ($outMap[$key]     ?? 0);
            $closing = $opening + $in - $out;

            if ($opening == 0 && $in == 0 && $out == 0 && $closing == 0) {
                continue;
            }

            [, $prodId] = explode('|', $key);
            $prod = $productsById->get((int) $prodId);
            $unitRate = $prod ? (float) ($prod->retailPrice() ?? 0) : 0.0;

            $totals['opening']  += $opening;
            $totals['in']       += $in;
            $totals['out']      += $out;
            $totals['closing']  += $closing;
            $totals['value']    += max(0, $closing) * $unitRate;
            $totals['products']++;
        }

        if ($totals['products'] === 0) {
            return null;
        }

        return (object) [
            'month'      => $month,
            'monthLabel' => Carbon::createFromFormat('Y-m', $month)->format('F Y'),
            'totals'     => $totals,
        ];
    }
}