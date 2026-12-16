<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Profit Report · {{ $rangeLabel }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm 16mm 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px; color: #000; margin: 0; padding: 0;
        }

        /* ═══════ BRANDED HEADER (CENTERED + LOGO) ═══════ */
        .header { text-align: center; margin-bottom: 10px; }
        .logo-wrap { text-align: center; margin-bottom: 6px; }
        .company-logo {
            width: 70px; height: 70px; object-fit: cover;
            border-radius: 50%; border: 2px solid #000; padding: 2px;
            display: inline-block; background: #fff;
        }
        .company {
            font-size: 22px; font-weight: bold; color: #000;
            letter-spacing: -0.5px; line-height: 1; text-align: center;
        }
        .company-sub {
            font-size: 8px; color: #000; letter-spacing: 2px;
            text-transform: uppercase; margin-top: 2px; font-weight: bold; text-align: center;
        }
        .report-title {
            font-size: 15px; font-weight: bold; color: #000;
            margin-top: 8px; text-align: center; text-transform: uppercase;
        }
        .report-meta { font-size: 9px; color: #475569; margin-top: 2px; text-align: center; }
        .report-meta b { color: #000; }
        .header-rule { border-bottom: 3px solid #000; margin-bottom: 12px; }

        /* ═══════ KPI BAND ═══════ */
        .kpi-band { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin-bottom: 12px; }
        .kpi { padding: 8px 6px; text-align: center; border-radius: 6px; border: 1px solid #cbd5e1; background: #f8fafc; }
        .kpi .label { font-size: 7px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #64748b; }
        .kpi .value { font-size: 13px; font-weight: bold; margin-top: 4px; color: #000; }
        .kpi .value.red { color: #000; }
        .kpi .value.green { color: #000; }

        /* ═══════ SECTION ═══════ */
        .section { margin-top: 14px; page-break-inside: auto; }
        .section-head {
            background: #000; color: #fff; padding: 6px 10px;
            font-size: 9px; font-weight: bold; text-transform: uppercase;
            letter-spacing: 1.5px; border-radius: 4px 4px 0 0; text-align: center;
            border-bottom: 2px solid #000;
        }

        /* ═══════ TABLE ═══════ */
        table.data { width: 100%; border-collapse: collapse; font-size: 9px; }
        table.data thead { display: table-header-group; }
        table.data thead tr { background: #eef2f7; }
        table.data th {
            padding: 5px 6px; text-align: left; font-size: 7px; font-weight: bold;
            text-transform: uppercase; letter-spacing: 0.5px; color: #000;
            border-bottom: 2px solid #000;
        }
        table.data td {
            padding: 4px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; color: #1a1a1a;
        }
        table.data tbody tr:nth-child(even) td { background: #f8fafc; }
        table.data td.num, table.data th.num { text-align: right; }
        table.data td.strong { font-weight: bold; color: #000; }
        table.data td.muted { color: #64748b; }
        table.data td.red { color: #000; font-weight: bold; }
        table.data td.green { color: #000; font-weight: bold; }
        table.data tr { page-break-inside: avoid; }

        /* P&L summary rows */
        table.pl td { font-size: 10px; padding: 6px 8px; }
        table.pl tr.total td { background: #000; color: #fff; font-weight: bold; font-size: 11px; }
        table.pl tr.subtotal td { background: #eef2f7; font-weight: bold; }

        /* ═══════ FOOTER ═══════ */
        .footer {
            position: fixed; bottom: -11mm; left: 0; right: 0; height: 9mm;
            font-size: 8px; color: #64748b; text-align: center;
            border-top: 1px solid #cbd5e1; padding-top: 4px;
        }
        .footer .pagenum::after { content: "Page " counter(page) " of " counter(pages); }
        .footer .brand { font-weight: bold; color: #000; }
    </style>
</head>
<body>
@php $rBrand = \App\Models\SiteSetting::brandContext(); @endphp

    {{-- ═══════ HEADER ═══════ --}}
    <div class="header">
        @if($rBrand['logo_url'])
        <div class="logo-wrap">
            <img src="{{ $rBrand['logo_url'] }}" alt="{{ $rBrand['full_name'] }}" class="company-logo">
        </div>
        @endif
        <div class="company">{{ $rBrand['upper_name'] }}</div>
        <div class="company-sub">{{ $rBrand['tagline'] }}</div>
        @if($rBrand['phone'] || $rBrand['email'] || $rBrand['address'])
            <div style="font-size:9px;color:#475569;margin-top:2px;">{{ collect([$rBrand['phone'], $rBrand['email'], $rBrand['address']])->filter()->implode(' · ') }}</div>
        @endif
        <div class="report-title">Profit Report (P&amp;L)</div>
        <div class="report-meta"><b>{{ $rangeLabel }}</b></div>
        <div class="report-meta">Generated {{ now()->format('d M, Y · h:i A') }}</div>
    </div>
    <div class="header-rule"></div>

    {{-- ═══════ KPI BAND ═══════ --}}
    <table class="kpi-band">
        <tr>
            <td class="kpi">
                <div class="label">Revenue</div>
                <div class="value">Rs. {{ number_format($revenue, 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">COGS</div>
                <div class="value">Rs. {{ number_format($cogs, 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Expenses</div>
                <div class="value">Rs. {{ number_format($opex, 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Gross Profit</div>
                <div class="value {{ $grossProfit >= 0 ? 'green' : 'red' }}">Rs. {{ number_format($grossProfit, 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Net Profit</div>
                <div class="value {{ $netProfit >= 0 ? 'green' : 'red' }}">Rs. {{ number_format($netProfit, 0) }}</div>
            </td>
        </tr>
    </table>

    {{-- ═══════ P&L SUMMARY ═══════ --}}
    <div class="section">
        <div class="section-head">Profit &amp; Loss Summary</div>
        <table class="data pl">
            <tbody>
                <tr>
                    <td>Gross Sales ({{ $saleCount }} invoices)</td>
                    <td class="num">Rs. {{ number_format($grossRevenue, 2) }}</td>
                </tr>
                <tr>
                    <td>Less: Sale Returns ({{ $returnCount }})</td>
                    <td class="num red">− Rs. {{ number_format($returnsAmount, 2) }}</td>
                </tr>
                <tr class="subtotal">
                    <td>Net Revenue</td>
                    <td class="num">Rs. {{ number_format($revenue, 2) }}</td>
                </tr>
                <tr>
                    <td>Less: Cost of Goods Sold (Sold Items Cost)</td>
                    <td class="num red">− Rs. {{ number_format($cogs, 2) }}</td>
                </tr>
                <tr class="subtotal">
                    <td>Gross Profit ({{ number_format($grossMargin, 1) }}%)</td>
                    <td class="num {{ $grossProfit >= 0 ? 'green' : 'red' }}">Rs. {{ number_format($grossProfit, 2) }}</td>
                </tr>
                <tr>
                    <td>Less: Operating Expenses</td>
                    <td class="num red">− Rs. {{ number_format($opex, 2) }}</td>
                </tr>
                <tr class="total">
                    <td>Net Profit ({{ number_format($netMargin, 1) }}%)</td>
                    <td class="num">Rs. {{ number_format($netProfit, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- ═══════ EXPENSE BREAKDOWN ═══════ --}}
    @if(!empty($expenseBreakdown))
        <div class="section">
            <div class="section-head">Expense Breakdown</div>
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 24px;">#</th>
                        <th>Category</th>
                        <th style="width: 90px;" class="num">Amount</th>
                        <th style="width: 60px;" class="num">Share</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expenseBreakdown as $i => $row)
                        <tr>
                            <td class="muted">{{ $i + 1 }}</td>
                            <td class="strong">{{ $row['name'] }}</td>
                            <td class="num">Rs. {{ number_format($row['value'], 0) }}</td>
                            <td class="num">{{ $opex > 0 ? number_format(($row['value'] / $opex) * 100, 1) : '0.0' }}%</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="total" style="background:#000;color:#fff;">
                        <td colspan="2" style="background:#000;color:#fff;font-weight:bold;">Total Expenses</td>
                        <td class="num" style="background:#000;color:#fff;font-weight:bold;">Rs. {{ number_format($opex, 0) }}</td>
                        <td style="background:#000;color:#fff;"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif

    {{-- ═══════ TOP PROFITABLE PRODUCTS ═══════ --}}
    @if(!empty($topProducts))
        <div class="section">
            <div class="section-head">Top Profitable Products</div>
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 24px;">#</th>
                        <th>Product</th>
                        <th style="width: 80px;" class="num">Revenue</th>
                        <th style="width: 80px;" class="num">Cost</th>
                        <th style="width: 80px;" class="num">Profit</th>
                        <th style="width: 55px;" class="num">Margin</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topProducts as $i => $row)
                        <tr>
                            <td class="muted">{{ $i + 1 }}</td>
                            <td class="strong">{{ $row['name'] }}</td>
                            <td class="num">{{ number_format($row['revenue'], 0) }}</td>
                            <td class="num">{{ number_format($row['cost'], 0) }}</td>
                            <td class="num {{ $row['profit'] >= 0 ? 'green' : 'red' }}">{{ number_format($row['profit'], 0) }}</td>
                            <td class="num">{{ number_format($row['margin'], 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ═══════ DAILY TREND ═══════ --}}
    @if(!empty($trend))
        <div class="section">
            <div class="section-head">Daily Trend</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="num">Revenue</th>
                        <th class="num">COGS</th>
                        <th class="num">Expenses</th>
                        <th class="num">Net</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($trend as $row)
                        <tr>
                            <td class="strong">{{ $row['date'] }} ({{ $row['label'] }})</td>
                            <td class="num">{{ number_format($row['revenue'], 0) }}</td>
                            <td class="num">{{ number_format($row['cogs'], 0) }}</td>
                            <td class="num">{{ number_format($row['opex'], 0) }}</td>
                            <td class="num {{ $row['net'] >= 0 ? 'green' : 'red' }}">{{ number_format($row['net'], 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="footer">
        <span class="brand">{{ $rBrand['full_name'] }}</span> · Profit Report · {{ $rangeLabel }} · <span class="pagenum"></span>
    </div>

    <div class="no-print" style="text-align:center;margin-top:16px;">
        <button onclick="window.print()" style="padding:8px 24px;background:#000;color:#fff;border:none;border-radius:6px;font-weight:bold;cursor:pointer;">Print</button>
    </div>
    <style>@media print { .no-print { display: none !important; } }</style>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
