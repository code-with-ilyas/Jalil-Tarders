<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Daily Operations (Roznamcha) · {{ $dateLabel }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm 16mm 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5px; color: #000; margin: 0; padding: 12px;
        }
        .no-print { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 10px; }
        .no-print a,
        .no-print button {
            background: #0A2540; color: #fff; border: 0; padding: 7px 14px;
            font-weight: 700; border-radius: 6px; cursor: pointer; font-size: 11px;
            text-decoration: none; display: inline-block;
        }
        .no-print a.btn-back { background: #64748b; }
        .header { text-align: center; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 14px; }
        .company { font-size: 20px; font-weight: 900; color: #000; }
        .report-title { font-size: 14px; font-weight: 900; text-transform: uppercase; margin-top: 6px; }
        .report-meta { font-size: 9.5px; margin-top: 3px; }
        .kpi-band { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin-bottom: 12px; }
        .kpi { padding: 7px 6px; text-align: center; border: 1px solid #000; background: #f3f3f3; }
        .kpi .label { font-size: 7.5px; font-weight: 900; text-transform: uppercase; }
        .kpi .value { font-size: 12.5px; font-weight: 900; margin-top: 3px; }
        .section { margin-top: 12px; }
        .section-head {
            background: #000; color: #fff; padding: 5px 8px; font-size: 9px;
            font-weight: 900; text-transform: uppercase; letter-spacing: 1px;
        }
        table.data { width: 100%; border-collapse: collapse; font-size: 8.5px; }
        table.data thead tr { background: #e8e8e8; }
        table.data th {
            padding: 4px 6px; text-align: left; font-size: 7.5px; font-weight: 900;
            text-transform: uppercase; border-bottom: 1.5px solid #000;
        }
        table.data td { padding: 4px 6px; border-bottom: 1px solid #ccc; }
        table.data th.num, table.data td.num { text-align: right; }
        table.data tfoot td { font-weight: 900; background: #eee; border-top: 1.5px solid #000; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .section-head { background: #000 !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
@php $rBrand = \App\Models\SiteSetting::brandContext(); @endphp

@if(empty($isPdf))
    <div class="no-print">
        <a href="{{ route('reports.daily.index', ['date' => $dateStr, 'branch_id' => $branchId]) }}" class="btn-back">&larr; Back</a>
        <button type="button" onclick="window.print()">Print Report</button>
    </div>
@endif

<div class="header">
    <div class="company">{{ $rBrand['name'] ?? config('app.name', 'Jalil Traders') }}</div>
    <div class="report-title">Daily Operations Report (Roznamcha)</div>
    <div class="report-meta">
        <b>Date:</b> {{ $dateLabel }} &nbsp;|&nbsp;
        <b>Scope:</b> {{ $branchLabel }} &nbsp;|&nbsp;
        <b>Generated:</b> {{ now()->format('d M Y h:i A') }}
    </div>
</div>

<table class="kpi-band">
    <tr>
        <td class="kpi">
            <div class="label">Net Sales ({{ $summary['total_invoices'] }} Bills)</div>
            <div class="value">PKR {{ number_format($summary['net_sales'], 0) }}</div>
        </td>
        <td class="kpi">
            <div class="label">Main Shop Billed</div>
            <div class="value">PKR {{ number_format($summary['main_billed'], 0) }}</div>
        </td>
        <td class="kpi">
            <div class="label">Drivers Billed</div>
            <div class="value">PKR {{ number_format($summary['driver_billed'], 0) }}</div>
        </td>
        <td class="kpi">
            <div class="label">Baqaya Received</div>
            <div class="value">PKR {{ number_format($summary['baqaya_received'], 0) }}</div>
        </td>
        <td class="kpi">
            <div class="label">Expenses + Sup. Paid</div>
            <div class="value">PKR {{ number_format($summary['cash_outflow'], 0) }}</div>
        </td>
    </tr>
</table>

<div class="section">
    <div class="section-head">Main System vs Drivers Side Summary</div>
    <table class="data">
        <thead>
            <tr>
                <th>Section</th>
                <th class="num">Invoices</th>
                <th class="num">Billed (PKR)</th>
                <th class="num">Paid (PKR)</th>
                <th class="num">Due / Udhar (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Main System (POS / Office)</td>
                <td class="num">{{ $summary['main_count'] }}</td>
                <td class="num">{{ number_format($summary['main_billed'], 2) }}</td>
                <td class="num">{{ number_format($summary['main_paid'], 2) }}</td>
                <td class="num">{{ number_format($summary['main_due'], 2) }}</td>
            </tr>
            <tr>
                <td>Drivers Side (Van Delivery)</td>
                <td class="num">{{ $summary['driver_count'] }}</td>
                <td class="num">{{ number_format($summary['driver_billed'], 2) }}</td>
                <td class="num">{{ number_format($summary['driver_paid'], 2) }}</td>
                <td class="num">{{ number_format($summary['driver_due'], 2) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td>Total Gross Sales</td>
                <td class="num">{{ $summary['total_invoices'] }}</td>
                <td class="num">{{ number_format($summary['gross_sales'], 2) }}</td>
                <td class="num">{{ number_format($summary['sales_paid'], 2) }}</td>
                <td class="num">{{ number_format($summary['sales_due'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</div>

<div class="section">
    <div class="section-head">Drivers Daily Performance ({{ $driverSummary->count() }})</div>
    <table class="data">
        <thead>
            <tr>
                <th>S.No</th>
                <th>Driver</th>
                <th>Vehicle</th>
                <th class="num">Loaded Qty</th>
                <th class="num">Invoices</th>
                <th class="num">Billed</th>
                <th class="num">Paid</th>
                <th class="num">Due</th>
                <th class="num">Baqaya Coll.</th>
            </tr>
        </thead>
        <tbody>
            @forelse($driverSummary as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row['driver']->name }}</td>
                    <td>{{ $row['vehicle']?->plate_number ?? '—' }}</td>
                    <td class="num">{{ number_format($row['loaded_qty'], 2) }}</td>
                    <td class="num">{{ $row['invoices'] }}</td>
                    <td class="num">{{ number_format($row['billed'], 2) }}</td>
                    <td class="num">{{ number_format($row['paid'], 2) }}</td>
                    <td class="num">{{ number_format($row['due'], 2) }}</td>
                    <td class="num">{{ number_format($row['recoveries_amount'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;">No driver activity.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-head">All Sales Invoices ({{ $allSales->count() }})</div>
    <table class="data">
        <thead>
            <tr>
                <th>S.No</th>
                <th>Time</th>
                <th>Invoice #</th>
                <th>Channel</th>
                <th>Customer</th>
                <th>By</th>
                <th class="num">Total</th>
                <th class="num">Paid</th>
                <th class="num">Due</th>
            </tr>
        </thead>
        <tbody>
            @forelse($allSales as $sale)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $sale->created_at?->format('h:i A') }}</td>
                    <td>{{ $sale->invoice_no }}</td>
                    <td>{{ ($sale->driver_id || $sale->is_driver_sale) ? 'Driver: ' . ($sale->driver?->name ?? '—') : 'Main POS' }}</td>
                    <td>{{ $sale->customer?->name ?? 'Walk-in' }}</td>
                    <td>{{ $sale->creator?->name ?? '—' }}</td>
                    <td class="num">{{ number_format($sale->total_amount, 2) }}</td>
                    <td class="num">{{ number_format($sale->paid_amount, 2) }}</td>
                    <td class="num">{{ number_format($sale->due_amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;">No sales recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-head">Baqaya Recoveries ({{ $payments->count() }}) &amp; Daily Expenses ({{ $expenses->count() }})</div>
    <table class="data">
        <thead>
            <tr>
                <th>S.No</th>
                <th>Type</th>
                <th>Party / Title</th>
                <th>By / Method</th>
                <th class="num">Inflow (PKR)</th>
                <th class="num">Outflow (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @php $cashFlowSno = 1; @endphp
            @foreach($payments as $pay)
                <tr>
                    <td>{{ $cashFlowSno++ }}</td>
                    <td>Recovery</td>
                    <td>{{ $pay->customer?->name ?? 'Customer #' . $pay->customer_id }}</td>
                    <td>{{ $pay->receivedByName() ?? $pay->creator?->name ?? '—' }} ({{ $pay->payment_method ?? 'cash' }})</td>
                    <td class="num">{{ number_format($pay->amount, 2) }}</td>
                    <td class="num">—</td>
                </tr>
            @endforeach
            @foreach($expenses as $exp)
                <tr>
                    <td>{{ $cashFlowSno++ }}</td>
                    <td>Expense</td>
                    <td>{{ $exp->title }} ({{ $exp->category_label }})</td>
                    <td>{{ $exp->creator?->name ?? '—' }} ({{ $exp->payment_method ?? 'cash' }})</td>
                    <td class="num">—</td>
                    <td class="num">{{ number_format($exp->amount, 2) }}</td>
                </tr>
            @endforeach
            @foreach($purchasePayments as $pp)
                <tr>
                    <td>{{ $cashFlowSno++ }}</td>
                    <td>Supplier Payment</td>
                    <td>{{ $pp->supplier?->name ?? '—' }} ({{ $pp->purchase?->purchase_no ?? '' }})</td>
                    <td>{{ $pp->createdBy?->name ?? '—' }} ({{ $pp->payment_method }})</td>
                    <td class="num">—</td>
                    <td class="num">{{ number_format($pp->amount, 2) }}</td>
                </tr>
            @endforeach
            @if($payments->isEmpty() && $expenses->isEmpty() && $purchasePayments->isEmpty())
                <tr><td colspan="6" style="text-align:center;">No recoveries, expenses, or supplier payments recorded.</td></tr>
            @endif
        </tbody>
    </table>
</div>

@if(empty($isPdf))
    <script>
        (function () {
            var returnUrl = @json(route('reports.daily.index', ['date' => $dateStr, 'branch_id' => $branchId]));
            var redirected = false;

            function returnToPage() {
                if (redirected) return;
                redirected = true;
                window.location.replace(returnUrl);
            }

            window.addEventListener('afterprint', returnToPage);

            window.addEventListener('load', function () {
                setTimeout(function () {
                    window.print();
                    setTimeout(returnToPage, 1000);
                }, 250);
            });
        })();
    </script>
@endif
</body>
</html>
