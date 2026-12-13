<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Sales Report · {{ $rangeLabel }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm 16mm 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px; color: #000; margin: 0; padding: 0;
        }

        /* ═══════ HEADER (CENTERED + LOGO) ═══════ */
        .header { text-align: center; border-bottom: 3px solid #000; padding-bottom: 12px; margin-bottom: 16px; }
        .logo-wrap { text-align: center; margin-bottom: 8px; }
        .company-logo {
            width: 75px; height: 75px; object-fit: cover;
            border-radius: 50%; border: 2px solid #000; padding: 3px;
            display: inline-block; background: #fff;
        }
        .company { font-size: 24px; font-weight: 900; color: #000; letter-spacing: 0.5px; text-align: center; }
        .company-sub { font-size: 9px; color: #000; letter-spacing: 3px; text-transform: uppercase; margin-top: 2px; font-weight: 700; text-align: center; }
        .report-title { font-size: 16px; font-weight: 900; color: #000; margin-top: 10px; text-align: center; text-transform: uppercase; }
        .report-meta { font-size: 10px; color: #000; margin-top: 3px; text-align: center; }
        .report-meta b { color: #000; }

        /* ═══════ KPI BAND ═══════ */
        .kpi-band { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin-bottom: 14px; }
        .kpi { padding: 8px 6px; text-align: center; border-radius: 4px; border: 1px solid #000; background: #f0f0f0; }
        .kpi .label { font-size: 8px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; color: #000; }
        .kpi .value { font-size: 14px; font-weight: 900; margin-top: 4px; color: #000; }

        /* ═══════ SECTION ═══════ */
        .section { margin-top: 16px; page-break-inside: auto; }
        .section-head {
            background: #000; color: #fff; padding: 6px 10px;
            font-size: 10px; font-weight: 900; text-transform: uppercase;
            letter-spacing: 1.5px; border-radius: 2px 2px 0 0; text-align: center;
        }

        /* ═══════ TABLE ═══════ */
        table.data { width: 100%; border-collapse: collapse; font-size: 9px; }
        table.data thead { display: table-header-group; }
        table.data thead tr { background: #e8e8e8; }
        table.data th {
            padding: 5px 6px; text-align: left; font-size: 8px; font-weight: 900;
            text-transform: uppercase; letter-spacing: 0.5px; color: #000;
            border-bottom: 2px solid #000;
        }
        table.data td {
            padding: 4px 6px; border-bottom: 1px solid #000; vertical-align: middle; color: #000;
        }
        table.data tbody tr:nth-child(even) td { background: #f5f5f5; }
        table.data td.num { text-align: right; }
        table.data td.strong { font-weight: 900; color: #000; }
        table.data td.muted { color: #555; }

        table.data tr { page-break-inside: avoid; }

        /* Footer row */
        table.data tfoot td {
            font-weight: 900; background: #000; color: #fff;
            padding: 8px; font-size: 10px; border-top: 2px solid #000;
        }

        /* ═══════ FOOTER ═══════ */
        .footer {
            position: fixed; bottom: -11mm; left: 0; right: 0; height: 9mm;
            font-size: 8px; color: #000; text-align: center;
            border-top: 1px solid #000; padding-top: 4px;
        }
        .footer .pagenum::after { content: "Page " counter(page) " of " counter(pages); }
        .footer .brand { font-weight: 900; }

        /* ═══════ FORCE DARK BLACK PRINT ═══════ */
        @media print {
            * { color: #000 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .section-head, .section-head *, table.data tfoot, table.data tfoot * { color: #fff !important; }
            .section-head, table.data tfoot { background: #000 !important; }
            table.data thead tr { background: #e8e8e8 !important; }
            table.data tbody tr:nth-child(even) td { background: #f5f5f5 !important; }
            .kpi { background: #f0f0f0 !important; border: 1px solid #000 !important; }
            tr { break-inside: avoid; }
            thead { display: table-header-group; }
        }
    </style>
</head>
<body>
@php $rBrand = \App\Models\SiteSetting::brandContext(); @endphp

    {{-- ═══════ HEADER (CENTERED + LOGO) ═══════ --}}
    <div class="header">
        @if($rBrand['logo_url'])
        <div class="logo-wrap">
            <img src="{{ $rBrand['logo_url'] }}" alt="{{ $rBrand['full_name'] }}" class="company-logo">
        </div>
        @endif
        <div class="company">{{ $rBrand['upper_name'] }}</div>
        <div class="company-sub">{{ $rBrand['tagline'] }}</div>
        @if($rBrand['phone'] || $rBrand['email'] || $rBrand['address'])
            <div style="font-size:10px;color:#475569;margin-top:2px;">{{ collect([$rBrand['phone'], $rBrand['email'], $rBrand['address']])->filter()->implode(' · ') }}</div>
        @endif
        <div class="report-title">Sales Report</div>
        <div class="report-meta"><b>{{ $rangeLabel }}</b></div>
        <div class="report-meta">Generated {{ now()->format('d M, Y · h:i A') }}</div>
    </div>

    {{-- ═══════ KPI BAND ═══════ --}}
    <table class="kpi-band">
        <tr>
            <td class="kpi">
                <div class="label">Billed</div>
                <div class="value">Rs. {{ number_format($periodStats['billed'], 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Paid</div>
                <div class="value">Rs. {{ number_format($periodStats['paid'], 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Due</div>
                <div class="value">Rs. {{ number_format($periodStats['due'], 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Invoices</div>
                <div class="value">{{ $periodStats['invoices'] }}</div>
            </td>
            <td class="kpi">
                <div class="label">Avg Invoice</div>
                <div class="value">Rs. {{ number_format($periodStats['avg'], 0) }}</div>
            </td>
        </tr>
    </table>

    {{-- ═══════ TOP CUSTOMERS ═══════ --}}
    @if($byCustomer->count() > 0)
        <div class="section">
            <div class="section-head">Top Customers</div>
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 24px;">#</th>
                        <th>Customer</th>
                        <th style="width: 45px;" class="num">Invoices</th>
                        <th style="width: 65px;" class="num">Billed</th>
                        <th style="width: 60px;" class="num">Paid</th>
                        <th style="width: 55px;" class="num">Due</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byCustomer as $i => $row)
                        <tr>
                            <td class="muted">{{ $i + 1 }}</td>
                            <td class="strong">{{ $row->customer->name ?? 'Walk-in' }}</td>
                            <td class="num">{{ $row->invoices }}</td>
                            <td class="num">{{ number_format($row->billed, 0) }}</td>
                            <td class="num">{{ number_format($row->paid, 0) }}</td>
                            <td class="num">{{ number_format($row->due, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ═══════ TOP DRIVERS ═══════ --}}
    @if($byDriver->count() > 0)
        <div class="section">
            <div class="section-head">Top Drivers</div>
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 24px;">#</th>
                        <th>Driver</th>
                        <th style="width: 45px;" class="num">Invoices</th>
                        <th style="width: 65px;" class="num">Billed</th>
                        <th style="width: 60px;" class="num">Paid</th>
                        <th style="width: 55px;" class="num">Due</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byDriver as $i => $row)
                        <tr>
                            <td class="muted">{{ $i + 1 }}</td>
                            <td class="strong">{{ $row->driver->name ?? 'Unknown' }}</td>
                            <td class="num">{{ $row->invoices }}</td>
                            <td class="num">{{ number_format($row->billed, 0) }}</td>
                            <td class="num">{{ number_format($row->paid, 0) }}</td>
                            <td class="num">{{ number_format($row->due, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ═══════ TOP PRODUCTS ═══════ --}}
    @if($byProduct->count() > 0)
        <div class="section">
            <div class="section-head">Top Products</div>
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 24px;">#</th>
                        <th>Product</th>
                        <th style="width: 60px;" class="num">Qty Sold</th>
                        <th style="width: 75px;" class="num">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byProduct as $i => $row)
                        <tr>
                            <td class="muted">{{ $i + 1 }}</td>
                            <td class="strong">{{ $row->product->name ?? 'Unknown' }}</td>
                            <td class="num">{{ number_format($row->qty, 2) }}</td>
                            <td class="num">{{ number_format($row->revenue, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ═══════ PAYMENT BREAKDOWN ═══════ --}}
    @if($byPayment->count() > 0)
        <div class="section">
            <div class="section-head">Payment Methods</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Method</th>
                        <th style="width: 60px;" class="num">Invoices</th>
                        <th style="width: 80px;" class="num">Billed</th>
                        <th style="width: 60px;" class="num">Share</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalBilled = $byPayment->sum('billed'); @endphp
                    @foreach($byPayment as $row)
                        @php $pct = $totalBilled > 0 ? ($row->billed / $totalBilled * 100) : 0; @endphp
                        <tr>
                            <td>{{ strtoupper($row->payment_type ?? '—') }}</td>
                            <td class="num">{{ $row->invoices }}</td>
                            <td class="num">{{ number_format($row->billed, 0) }}</td>
                            <td class="num strong">{{ number_format($pct, 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ═══════ DAILY BREAKDOWN ═══════ --}}
    @if($byDay->count() > 0)
        <div class="section">
            <div class="section-head">Daily Breakdown</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th style="width: 55px;" class="num">Invoices</th>
                        <th style="width: 75px;" class="num">Billed</th>
                        <th style="width: 75px;" class="num">Paid</th>
                        <th style="width: 65px;" class="num">Due</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($byDay as $row)
                        <tr>
                            <td class="strong">{{ \Carbon\Carbon::parse($row->d)->format('D · d M, Y') }}</td>
                            <td class="num">{{ $row->invoices }}</td>
                            <td class="num">{{ number_format($row->billed, 0) }}</td>
                            <td class="num">{{ number_format($row->paid, 0) }}</td>
                            <td class="num">{{ number_format($row->due, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>TOTAL · {{ $rangeLabel }}</td>
                        <td class="num">{{ $periodStats['invoices'] }}</td>
                        <td class="num">Rs. {{ number_format($periodStats['billed'], 0) }}</td>
                        <td class="num">Rs. {{ number_format($periodStats['paid'], 0) }}</td>
                        <td class="num">Rs. {{ number_format($periodStats['due'], 0) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif

    {{-- ═══════ FOOTER ═══════ --}}
    <div class="footer">
        <span class="brand">{{ $rBrand['upper_name'] }}</span> · Sales Report · {{ $rangeLabel }} · Generated {{ now()->format('d M, Y h:i A') }}
        &nbsp;·&nbsp; <span class="pagenum"></span>
    </div>

</body>
</html>