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
            font-size: 9px; color: #1a1a1a; margin: 0; padding: 0;
        }

        /* ═══════ BRANDED HEADER (CENTERED + LOGO) ═══════ */
        .header { text-align: center; margin-bottom: 10px; }
        .logo-wrap { text-align: center; margin-bottom: 8px; }
        .company-logo {
            width: 70px; height: 70px; object-fit: cover;
            border-radius: 12px; border: 2px solid #0A2540; padding: 2px;
            display: inline-block; background: #fff;
        }
        .company {
            font-size: 22px; font-weight: bold; color: #0A2540;
            letter-spacing: -0.5px; line-height: 1; text-align: center;
        }
        .company-sub {
            font-size: 8px; color: #E11D2E; letter-spacing: 3px;
            text-transform: uppercase; margin-top: 3px; font-weight: 700;
            text-align: center;
        }
        .report-title {
            font-size: 15px; font-weight: bold; color: #0A2540;
            margin-top: 8px; text-align: center;
        }
        .report-meta {
            font-size: 8px; color: #64748b; margin-top: 2px; text-align: center;
        }

        .accent-line {
            height: 3px;
            background: #E11D2E;
            margin: 10px 0 14px; border-radius: 2px;
        }

        /* ═══════ KPI BAND ═══════ */
        .kpi-band { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin-bottom: 14px; }
        .kpi { padding: 10px 6px; text-align: center; border-radius: 6px; }
        .kpi .label {
            font-size: 7px; font-weight: bold; text-transform: uppercase;
            letter-spacing: 1px; opacity: 0.9;
        }
        .kpi .value { font-size: 13px; font-weight: bold; margin-top: 4px; }

        .kpi-blue    { background: #eff6ff; color: #0A2540; border: 1px solid #cbd5e1; }
        .kpi-green   { background: #ecfdf5; color: #007A3D; border: 1px solid #a7f3d0; }
        .kpi-red     { background: #fef2f2; color: #E11D2E; border: 1px solid #fecaca; }
        .kpi-gray    { background: #f1f5f9; color: #0A2540; border: 1px solid #cbd5e1; }
        .kpi-purple  { background: #0A2540; color: #ffffff; border: 1px solid #0A2540; }

        /* ═══════ SECTION ═══════ */
        .section { margin-top: 16px; page-break-inside: auto; }
        .section-head {
            background: #0A2540; color: #fff; padding: 6px 10px;
            font-size: 9px; font-weight: bold; text-transform: uppercase;
            letter-spacing: 1.5px; border-radius: 4px 4px 0 0;
        }
        .section-head.blue   { background: #0A2540; }
        .section-head.orange { background: #E11D2E; color: #fff; }
        .section-head.green  { background: #00A651; }
        .section-head.purple { background: #123A62; color: #fff; }
        .section-head.dark   { background: #0A2540; }

        /* ═══════ TABLE ═══════ */
        table.data { width: 100%; border-collapse: collapse; font-size: 8px; }
        table.data thead { display: table-header-group; }
        table.data thead tr { background: #f1f5f9; }
        table.data th {
            padding: 5px 6px; text-align: left; font-size: 7px; font-weight: bold;
            text-transform: uppercase; letter-spacing: 0.8px; color: #0A2540;
            border-bottom: 1.5px solid #E11D2E;
        }
        table.data td {
            padding: 4px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: middle;
        }
        table.data tbody tr:nth-child(even) td { background: #f8fafc; }
        table.data td.num { text-align: right; }
        table.data td.strong { font-weight: bold; color: #0A2540; }
        table.data td.muted { color: #94a3b8; }

        table.data td.accent-red     { color: #E11D2E; font-weight: bold; }
        table.data td.accent-green   { color: #00A651; font-weight: bold; }
        table.data td.accent-blue    { color: #0A2540; font-weight: bold; }
        table.data td.accent-orange  { color: #123A62; font-weight: bold; }
        table.data td.accent-purple  { color: #0A2540; font-weight: bold; }

        table.data tr { page-break-inside: avoid; }

        /* Footer row */
        table.data tfoot td {
            font-weight: bold; background: #0A2540; color: #fff;
            padding: 6px; font-size: 9px; border-top: 2px solid #E11D2E;
        }

        /* ═══════ BADGES ═══════ */
        .badge {
            display: inline-block; padding: 2px 7px; border-radius: 10px;
            font-size: 7px; font-weight: bold; text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-cash     { background: #ecfdf5; color: #00A651; border: 1px solid #a7f3d0; }
        .badge-credit   { background: #fef2f2; color: #E11D2E; border: 1px solid #fecaca; }
        .badge-partial  { background: #eff6ff; color: #0A2540; border: 1px solid #cbd5e1; }

        /* ═══════ FOOTER ═══════ */
        .footer {
            position: fixed; bottom: -11mm; left: 0; right: 0; height: 9mm;
            font-size: 7px; color: #64748b; text-align: center;
            border-top: 1px solid #cbd5e1; padding-top: 4px;
        }
        .footer .pagenum::after { content: "Page " counter(page) " of " counter(pages); }
        .footer .brand { color: #0A2540; font-weight: bold; }
    </style>
</head>
<body>
@php $rBrand = \App\Models\SiteSetting::brandContext(); @endphp

    {{-- ════════ BRANDED HEADER (CENTERED + LOGO) ════════ --}}
    <div class="header">
        @if($rBrand['logo_path'])
        <div class="logo-wrap">
            <img src="{{ $rBrand['logo_path'] }}" alt="{{ $rBrand['full_name'] }}" class="company-logo">
        </div>
        @endif

        <div class="company">{{ $rBrand['upper_name'] }}</div>
        <div class="company-sub">{{ $rBrand['tagline'] }}</div>
        @if($rBrand['phone'] || $rBrand['email'] || $rBrand['address'])
            <div style="font-size:8.5px;color:#475569;margin-top:2px;">{{ collect([$rBrand['phone'], $rBrand['email'], $rBrand['address']])->filter()->implode(' · ') }}</div>
        @endif

        <div class="report-title">Sales Report</div>
        <div class="report-meta"><b>{{ $rangeLabel }}</b></div>
        <div class="report-meta">Generated {{ now()->format('d M, Y · h:i A') }}</div>
    </div>
    <div class="accent-line"></div>

    {{-- ════════ KPI BAND ════════ --}}
    <table class="kpi-band">
        <tr>
            <td class="kpi kpi-blue">
                <div class="label">Net Sales</div>
                <div class="value">Rs. {{ number_format($periodStats['net_billed'], 0) }}</div>
            </td>
            <td class="kpi kpi-red">
                <div class="label">Returns</div>
                <div class="value">Rs. {{ number_format($periodStats['returns'], 0) }}</div>
            </td>
            <td class="kpi kpi-green">
                <div class="label">Paid</div>
                <div class="value">Rs. {{ number_format($periodStats['paid'], 0) }}</div>
            </td>
            <td class="kpi kpi-red">
                <div class="label">Due</div>
                <div class="value">Rs. {{ number_format($periodStats['due'], 0) }}</div>
            </td>
            <td class="kpi kpi-purple">
                <div class="label">Invoices</div>
                <div class="value">{{ $periodStats['invoices'] }}</div>
            </td>
        </tr>
    </table>

    {{-- ════════ TOP CUSTOMERS ════════ --}}
    @if($byCustomer->count() > 0)
        <div class="section">
            <div class="section-head blue">Top Customers</div>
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
                            <td class="num accent-blue">{{ number_format($row->billed, 0) }}</td>
                            <td class="num accent-green">{{ number_format($row->paid, 0) }}</td>
                            <td class="num {{ $row->due > 0 ? 'accent-red' : 'muted' }}">{{ number_format($row->due, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ════════ TOP DRIVERS ════════ --}}
    @if($byDriver->count() > 0)
        <div class="section">
            <div class="section-head orange">Top Drivers</div>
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
                            <td class="num accent-orange">{{ number_format($row->billed, 0) }}</td>
                            <td class="num accent-green">{{ number_format($row->paid, 0) }}</td>
                            <td class="num {{ $row->due > 0 ? 'accent-red' : 'muted' }}">{{ number_format($row->due, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ════════ TOP PRODUCTS ════════ --}}
    @if($byProduct->count() > 0)
        <div class="section">
            <div class="section-head green">Top Products</div>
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
                            <td class="num accent-green">{{ number_format($row->revenue, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ════════ PAYMENT BREAKDOWN ════════ --}}
    @if($byPayment->count() > 0)
        <div class="section">
            <div class="section-head purple">Payment Methods</div>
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
                            <td>
                                <span class="badge badge-{{ $row->payment_type === 'cash' ? 'cash' : ($row->payment_type === 'credit' ? 'credit' : 'partial') }}">
                                    {{ $row->payment_type ?? '—' }}
                                </span>
                            </td>
                            <td class="num">{{ $row->invoices }}</td>
                            <td class="num accent-purple">{{ number_format($row->billed, 0) }}</td>
                            <td class="num strong">{{ number_format($pct, 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ════════ DAILY BREAKDOWN ════════ --}}
    @if($byDay->count() > 0)
        <div class="section">
            <div class="section-head dark">Daily Breakdown</div>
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
                            <td class="num accent-blue">{{ number_format($row->billed, 0) }}</td>
                            <td class="num accent-green">{{ number_format($row->paid, 0) }}</td>
                            <td class="num {{ $row->due > 0 ? 'accent-red' : 'muted' }}">{{ number_format($row->due, 0) }}</td>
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

    {{-- ════════ FOOTER ════════ --}}
    <div class="footer">
        <span class="brand">{{ $rBrand['upper_name'] }}</span> · Sales Report · {{ $rangeLabel }} · Generated {{ now()->format('d M, Y h:i A') }}
        &nbsp;·&nbsp; <span class="pagenum"></span>
    </div>

</body>
</html>