<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class SalesReportController extends Controller
{
    public function index(Request $request)
    {
        $range = $request->get('range', 'this_month');
        $today = Carbon::today();

        [$from, $to, $rangeLabel] = $this->resolveRange($range, $request);

        $todayStats = $this->statsFor($today->copy()->startOfDay(), $today->copy()->endOfDay());
        $periodStats = $this->statsFor($from, $to);

        $byCustomer = Sale::whereBetween('created_at', [$from, $to])
            ->select('customer_id', DB::raw('COUNT(*) as invoices'), DB::raw('SUM(total_amount) as billed'), DB::raw('SUM(paid_amount) as paid'), DB::raw('SUM(due_amount) as due'))
            ->groupBy('customer_id')->with('customer')->orderByDesc('billed')->limit(20)->get();

        $byDriver = Sale::whereBetween('created_at', [$from, $to])
            ->whereNotNull('driver_id')
            ->select('driver_id', DB::raw('COUNT(*) as invoices'), DB::raw('SUM(total_amount) as billed'), DB::raw('SUM(paid_amount) as paid'), DB::raw('SUM(due_amount) as due'))
            ->groupBy('driver_id')->with('driver')->orderByDesc('billed')->limit(20)->get();

        $byProduct = SaleItem::whereHas('sale', fn($q) => $q->whereBetween('created_at', [$from, $to]))
            ->select('product_id', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(total) as revenue'))
            ->groupBy('product_id')->with('product')->orderByDesc('revenue')->limit(20)->get();

        $byPayment = Sale::whereBetween('created_at', [$from, $to])
            ->select('payment_type', DB::raw('COUNT(*) as invoices'), DB::raw('SUM(total_amount) as billed'), DB::raw('SUM(paid_amount) as paid'), DB::raw('SUM(due_amount) as due'))
            ->groupBy('payment_type')->orderByDesc('billed')->get();

        $byDay = Sale::whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) as d, COUNT(*) as invoices, SUM(total_amount) as billed, SUM(paid_amount) as paid, SUM(due_amount) as due')
            ->groupBy('d')->orderBy('d')->get();

        // AJAX partial return
        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('reports.sales.partials.content', compact(
                    'range', 'rangeLabel', 'from', 'to',
                    'todayStats', 'periodStats',
                    'byCustomer', 'byDriver', 'byProduct', 'byPayment', 'byDay'
                ))
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        return view('reports.sales.index', compact(
            'range', 'rangeLabel', 'from', 'to',
            'todayStats', 'periodStats',
            'byCustomer', 'byDriver', 'byProduct', 'byPayment', 'byDay'
        ));
    }

    public function pdf(Request $request)
    {
        $data = $this->getReportData($request);
        $filename = 'sales-report-' . $data['from']->format('Y-m-d') . '-to-' . $data['to']->format('Y-m-d') . '.pdf';

        $pdf = Pdf::loadView('reports.sales.pdf', $data)->setPaper('a4', 'portrait');
        return $pdf->download($filename);
    }

    // ✅ PRINT METHOD (Clean - No filters/buttons)
    public function print(Request $request)
    {
        $data = $this->getReportData($request);
        return view('reports.sales.print', $data);
    }

    // ✅ Helper: Get all report data (used by PDF and Print)
    private function getReportData(Request $request): array
    {
        $range = $request->get('range', 'this_month');
        $today = Carbon::today();

        [$from, $to, $rangeLabel] = $this->resolveRange($range, $request);

        $todayStats = $this->statsFor($today->copy()->startOfDay(), $today->copy()->endOfDay());
        $periodStats = $this->statsFor($from, $to);

        $byCustomer = Sale::whereBetween('created_at', [$from, $to])
            ->select('customer_id', DB::raw('COUNT(*) as invoices'), DB::raw('SUM(total_amount) as billed'), DB::raw('SUM(paid_amount) as paid'), DB::raw('SUM(due_amount) as due'))
            ->groupBy('customer_id')->with('customer')->orderByDesc('billed')->limit(30)->get();

        $byDriver = Sale::whereBetween('created_at', [$from, $to])
            ->whereNotNull('driver_id')
            ->select('driver_id', DB::raw('COUNT(*) as invoices'), DB::raw('SUM(total_amount) as billed'), DB::raw('SUM(paid_amount) as paid'), DB::raw('SUM(due_amount) as due'))
            ->groupBy('driver_id')->with('driver')->orderByDesc('billed')->limit(30)->get();

        $byProduct = SaleItem::whereHas('sale', fn($q) => $q->whereBetween('created_at', [$from, $to]))
            ->select('product_id', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(total) as revenue'))
            ->groupBy('product_id')->with('product')->orderByDesc('revenue')->limit(30)->get();

        $byPayment = Sale::whereBetween('created_at', [$from, $to])
            ->select('payment_type', DB::raw('COUNT(*) as invoices'), DB::raw('SUM(total_amount) as billed'), DB::raw('SUM(paid_amount) as paid'), DB::raw('SUM(due_amount) as due'))
            ->groupBy('payment_type')->orderByDesc('billed')->get();

        $byDay = Sale::whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) as d, COUNT(*) as invoices, SUM(total_amount) as billed, SUM(paid_amount) as paid, SUM(due_amount) as due')
            ->groupBy('d')->orderBy('d')->get();

        return compact(
            'range', 'rangeLabel', 'from', 'to',
            'todayStats', 'periodStats',
            'byCustomer', 'byDriver', 'byProduct', 'byPayment', 'byDay'
        );
    }

    private function resolveRange(string $range, Request $request): array
    {
        $today = Carbon::today();

        switch ($range) {
            case 'today':
                return [$today->copy()->startOfDay(), $today->copy()->endOfDay(), 'Today · ' . $today->format('d M, Y')];
            case 'yesterday':
                $d = $today->copy()->subDay();
                return [$d->copy()->startOfDay(), $d->copy()->endOfDay(), 'Yesterday · ' . $d->format('d M, Y')];
            case 'this_week':
                return [$today->copy()->startOfWeek(), $today->copy()->endOfDay(), 'This Week · ' . $today->copy()->startOfWeek()->format('d M') . ' – ' . $today->format('d M')];
            case 'last_7':
                return [$today->copy()->subDays(6)->startOfDay(), $today->copy()->endOfDay(), 'Last 7 Days'];
            case 'last_month':
                $lm = $today->copy()->subMonthNoOverflow();
                return [$lm->copy()->startOfMonth(), $lm->copy()->endOfMonth(), 'Last Month · ' . $lm->format('F Y')];
            case 'custom':
                $fromStr = $request->get('from');
                $toStr   = $request->get('to');
                try {
                    $from = $fromStr ? Carbon::parse($fromStr)->startOfDay() : $today->copy()->startOfMonth();
                    $to   = $toStr   ? Carbon::parse($toStr)->endOfDay()     : $today->copy()->endOfDay();
                } catch (\Throwable $e) {
                    $from = $today->copy()->startOfMonth();
                    $to   = $today->copy()->endOfDay();
                }
                if ($from->gt($to)) {
                    [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                }
                return [$from, $to, $from->format('d M, Y') . ' – ' . $to->format('d M, Y')];
            case 'this_month':
            default:
                return [$today->copy()->startOfMonth(), $today->copy()->endOfDay(), 'This Month · ' . $today->format('F Y')];
        }
    }

    private function statsFor(Carbon $from, Carbon $to): array
    {
        $base = Sale::whereBetween('created_at', [$from, $to]);
        $billed   = (float) (clone $base)->sum('total_amount');
        $paid     = (float) (clone $base)->sum('paid_amount');
        $due      = (float) (clone $base)->sum('due_amount');
        $invoices = (clone $base)->count();
        $avg      = $invoices > 0 ? $billed / $invoices : 0;

        $returnsAmount = (float) SaleReturn::whereBetween('created_at', [$from, $to])->sum('total_return_amount');
        $returnsCount  = (int) SaleReturn::whereBetween('created_at', [$from, $to])->count();

        $netBilled = $billed - $returnsAmount;

        return [
            'billed'       => $billed,
            'paid'         => $paid,
            'due'          => $due,
            'invoices'     => $invoices,
            'avg'          => $avg,
            'returns'      => $returnsAmount,
            'return_count' => $returnsCount,
            'net_billed'   => $netBilled,
            'net'          => $netBilled,
        ];
    }
}