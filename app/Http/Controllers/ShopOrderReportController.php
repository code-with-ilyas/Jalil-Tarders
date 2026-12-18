<?php

namespace App\Http\Controllers;

use App\Models\ShopOrder;
use App\Models\ShopOrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Shop Orders reports — driver-wise, shop-wise aur product demand.
 *
 * Hisab ke usool (har jagah aik jaisay):
 * - "Kul Value" mein Cancelled orders shamil NAHI hote.
 * - Cancelled orders sirf apne "Cancelled" column/count mein gine jate hain.
 * - Sale Conversion % = sale bani hui orders / cancelled ke ilawa kul orders.
 * - Product demand sirf ghair-cancelled orders ke items se banti hai.
 */
class ShopOrderReportController extends Controller
{
    public const RANGES = [
        'today'      => 'Aaj',
        'week'       => 'Is Hafta',
        'month'      => 'Is Mahina',
        'last_month' => 'Pichla Mahina',
        'all'        => 'Sab',
        'custom'     => 'Apni Date',
    ];

    public function index(Request $request)
    {
        $data = $this->reportData($request);

        return view('shop-orders.reports', $data);
    }

    /** Reports ka CSV download — type: drivers|shops|products (date filters wohi jo page par hain). */
    public function export(Request $request)
    {
        $type = $request->get('type', 'drivers');
        if (!in_array($type, ['drivers', 'shops', 'products'], true)) {
            $type = 'drivers';
        }

        $data = $this->reportData($request);

        $filename = 'shop-orders-' . $type . '-' . $data['from']->format('Y-m-d') . '-to-' . $data['to']->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($type, $data) {
            $out = fopen('php://output', 'w');

            if ($type === 'drivers') {
                fputcsv($out, ['Driver', 'Kul Orders', 'Delivered', 'Cancelled', 'Kul Value (Rs)', 'Avg Order Value (Rs)', 'Sale Bani']);
                foreach ($data['driverRows'] as $row) {
                    fputcsv($out, [
                        $row['name'],
                        $row['orders'],
                        $row['delivered'],
                        $row['cancelled'],
                        number_format($row['value'], 2, '.', ''),
                        number_format($row['avg'], 2, '.', ''),
                        $row['converted'],
                    ]);
                }
            } elseif ($type === 'shops') {
                fputcsv($out, ['Shop', 'Area', 'Kul Orders', 'Delivered', 'Cancelled', 'Kul Value (Rs)', 'Aakhri Order']);
                foreach ($data['shopRows'] as $row) {
                    fputcsv($out, [
                        $row['name'],
                        $row['area'] ?? '',
                        $row['orders'],
                        $row['delivered'],
                        $row['cancelled'],
                        number_format($row['value'], 2, '.', ''),
                        $row['last_order']?->format('Y-m-d H:i') ?? '',
                    ]);
                }
            } else {
                fputcsv($out, ['Product', 'SKU', 'Kul Qty', 'Kitni Dafa Order Hua', 'Kul Value (Rs)']);
                foreach ($data['productRows'] as $row) {
                    fputcsv($out, [
                        $row['name'],
                        $row['sku'] ?? '',
                        number_format($row['qty'], 2, '.', ''),
                        $row['orders'],
                        number_format($row['value'], 2, '.', ''),
                    ]);
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    // ── Report data ──────────────────────────────────────────────

    private function reportData(Request $request): array
    {
        $range = $request->get('range', 'month');
        if (!array_key_exists($range, self::RANGES)) {
            $range = 'month';
        }

        [$from, $to, $rangeLabel] = $this->resolveRange($range, $request);

        return [
            'range'       => $range,
            'rangeLabel'  => $rangeLabel,
            'from'        => $from,
            'to'          => $to,
            'summary'     => $this->summary($from, $to),
            'driverRows'  => $this->driverRows($from, $to),
            'shopRows'    => $this->shopRows($from, $to),
            'productRows' => $this->productRows($from, $to),
        ];
    }

    private function resolveRange(string $range, Request $request): array
    {
        $today = Carbon::today();

        switch ($range) {
            case 'today':
                return [$today->copy()->startOfDay(), $today->copy()->endOfDay(), 'Aaj · ' . $today->format('d M, Y')];
            case 'week':
                return [$today->copy()->startOfWeek(), $today->copy()->endOfDay(),
                    'Is Hafta · ' . $today->copy()->startOfWeek()->format('d M') . ' – ' . $today->format('d M')];
            case 'last_month':
                $lm = $today->copy()->subMonthNoOverflow();
                return [$lm->copy()->startOfMonth(), $lm->copy()->endOfMonth(), 'Pichla Mahina · ' . $lm->format('F Y')];
            case 'all':
                $first = ShopOrder::min('created_at');
                $from  = $first ? Carbon::parse($first)->startOfDay() : $today->copy()->startOfMonth();
                return [$from, $today->copy()->endOfDay(), 'Sab Orders'];
            case 'custom':
                try {
                    $from = $request->filled('from') ? Carbon::parse($request->get('from'))->startOfDay() : $today->copy()->startOfMonth();
                    $to   = $request->filled('to') ? Carbon::parse($request->get('to'))->endOfDay() : $today->copy()->endOfDay();
                } catch (\Throwable $e) {
                    $from = $today->copy()->startOfMonth();
                    $to   = $today->copy()->endOfDay();
                }
                if ($from->gt($to)) {
                    [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                }
                return [$from, $to, $from->format('d M, Y') . ' – ' . $to->format('d M, Y')];
            case 'month':
            default:
                return [$today->copy()->startOfMonth(), $today->copy()->endOfDay(), 'Is Mahina · ' . $today->format('F Y')];
        }
    }

    private function baseQuery(Carbon $from, Carbon $to)
    {
        return ShopOrder::whereBetween('created_at', [$from, $to]);
    }

    private function summary(Carbon $from, Carbon $to): array
    {
        $base = $this->baseQuery($from, $to);

        $totalOrders   = (clone $base)->count();
        $cancelled     = (clone $base)->where('status', ShopOrder::STATUS_CANCELLED)->count();
        $nonCancelled  = $totalOrders - $cancelled;
        $converted     = (clone $base)->whereNotNull('converted_sale_id')->count();

        return [
            'total_orders'     => $totalOrders,
            'total_value'      => (float) (clone $base)->where('status', '!=', ShopOrder::STATUS_CANCELLED)->sum('total'),
            'delivered_value'  => (float) (clone $base)->where('status', ShopOrder::STATUS_DELIVERED)->sum('total'),
            'delivered_count'  => (clone $base)->where('status', ShopOrder::STATUS_DELIVERED)->count(),
            'converted'        => $converted,
            'conversion_pct'   => $nonCancelled > 0 ? round(($converted / $nonCancelled) * 100, 1) : 0.0,
            'cancelled'        => $cancelled,
        ];
    }

    private function driverRows(Carbon $from, Carbon $to): array
    {
        $rows = $this->baseQuery($from, $to)
            ->select(
                'driver_id',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw("SUM(CASE WHEN status = '" . ShopOrder::STATUS_DELIVERED . "' THEN 1 ELSE 0 END) as delivered_count"),
                DB::raw("SUM(CASE WHEN status = '" . ShopOrder::STATUS_CANCELLED . "' THEN 1 ELSE 0 END) as cancelled_count"),
                DB::raw("SUM(CASE WHEN status != '" . ShopOrder::STATUS_CANCELLED . "' THEN total ELSE 0 END) as total_value"),
                DB::raw('SUM(CASE WHEN converted_sale_id IS NOT NULL THEN 1 ELSE 0 END) as converted_count')
            )
            ->groupBy('driver_id')
            ->with('driver')
            ->orderByDesc('total_value')
            ->get();

        return $rows->map(function ($row) {
            $orders    = (int) $row->orders_count;
            $cancelled = (int) $row->cancelled_count;
            $value     = (float) $row->total_value;
            $active    = $orders - $cancelled;

            return [
                'name'      => $row->driver_id === null ? 'Office (phone orders)' : ($row->driver?->name ?? 'Driver #' . $row->driver_id),
                'orders'    => $orders,
                'delivered' => (int) $row->delivered_count,
                'cancelled' => $cancelled,
                'value'     => $value,
                'avg'       => $active > 0 ? round($value / $active, 2) : 0.0,
                'converted' => (int) $row->converted_count,
            ];
        })->values()->all();
    }

    private function shopRows(Carbon $from, Carbon $to): array
    {
        $rows = $this->baseQuery($from, $to)
            ->select(
                'customer_id',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw("SUM(CASE WHEN status = '" . ShopOrder::STATUS_DELIVERED . "' THEN 1 ELSE 0 END) as delivered_count"),
                DB::raw("SUM(CASE WHEN status = '" . ShopOrder::STATUS_CANCELLED . "' THEN 1 ELSE 0 END) as cancelled_count"),
                DB::raw("SUM(CASE WHEN status != '" . ShopOrder::STATUS_CANCELLED . "' THEN total ELSE 0 END) as total_value"),
                DB::raw('MAX(created_at) as last_order_at')
            )
            ->groupBy('customer_id')
            ->with('customer')
            ->orderByDesc('total_value')
            ->limit(50)
            ->get();

        return $rows->map(fn ($row) => [
            'name'       => $row->customer?->name ?? 'Shop #' . $row->customer_id,
            'area'       => $row->customer?->area,
            'orders'     => (int) $row->orders_count,
            'delivered'  => (int) $row->delivered_count,
            'cancelled'  => (int) $row->cancelled_count,
            'value'      => (float) $row->total_value,
            'last_order' => $row->last_order_at ? Carbon::parse($row->last_order_at) : null,
        ])->values()->all();
    }

    private function productRows(Carbon $from, Carbon $to): array
    {
        // Sirf ghair-cancelled orders ke items — product delete ho chuka ho to
        // snapshot naam (product_name) se row banti rehti hai.
        $rows = ShopOrderItem::whereHas('order', fn ($q) => $q
                ->whereBetween('created_at', [$from, $to])
                ->where('status', '!=', ShopOrder::STATUS_CANCELLED))
            ->select(
                'product_id',
                'product_name',
                DB::raw('SUM(qty) as total_qty'),
                DB::raw('COUNT(DISTINCT shop_order_id) as orders_count'),
                DB::raw('SUM(total) as total_value')
            )
            ->groupBy('product_id', 'product_name')
            ->with('product')
            ->orderByDesc('total_qty')
            ->limit(20)
            ->get();

        return $rows->map(fn ($row) => [
            'name'   => $row->product?->name ?? $row->product_name,
            'sku'    => $row->product?->sku,
            'qty'    => (float) $row->total_qty,
            'orders' => (int) $row->orders_count,
            'value'  => (float) $row->total_value,
        ])->values()->all();
    }
}
