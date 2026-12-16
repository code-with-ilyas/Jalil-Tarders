<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Customer Statement · {{ $customer->name }} · {{ $rangeLabel }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm 16mm 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px; color: #000; margin: 0; padding: 0;
        }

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

        .cust-box { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .cust-box td { border: 1px solid #cbd5e1; padding: 6px 8px; background: #f8fafc; }
        .cust-box .label { font-size: 7px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #64748b; }
        .cust-box .value { font-size: 11px; font-weight: bold; color: #000; margin-top: 2px; }

        .kpi-band { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin-bottom: 12px; }
        .kpi { padding: 8px 6px; text-align: center; border-radius: 6px; border: 1px solid #cbd5e1; background: #f8fafc; }
        .kpi .label { font-size: 7px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #64748b; }
        .kpi .value { font-size: 12px; font-weight: bold; margin-top: 4px; color: #000; }
        .kpi .value.red { color: #000; }
        .kpi .value.green { color: #000; }

        .section { margin-top: 14px; page-break-inside: auto; }
        .section-head {
            background: #000; color: #fff; padding: 6px 10px;
            font-size: 9px; font-weight: bold; text-transform: uppercase;
            letter-spacing: 1.5px; border-radius: 4px 4px 0 0; text-align: center;
            border-bottom: 2px solid #000;
        }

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
        table.data td.green { color: #000; }
        table.data tr { page-break-inside: avoid; }
        table.data tr.opening td { background: #eef2f7; font-weight: bold; }
        table.data tfoot td {
            font-weight: bold; background: #000; color: #fff;
            padding: 7px 6px; font-size: 10px;
        }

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
        <div class="report-title">Customer Statement</div>
        <div class="report-meta"><b>{{ $rangeLabel }}</b></div>
        <div class="report-meta">Generated {{ $statement->created_at->format('d M, Y · h:i A') }}</div>
    </div>
    <div class="header-rule"></div>

    <table class="cust-box">
        <tr>
            <td style="width: 40%;">
                <div class="label">Customer</div>
                <div class="value">{{ $customer->name }}</div>
            </td>
            <td style="width: 30%;">
                <div class="label">Phone</div>
                <div class="value">{{ $customer->phone ?? '—' }}</div>
            </td>
            <td style="width: 30%;">
                <div class="label">Closing Baqaya</div>
                <div class="value" style="color:#000;">Rs. {{ number_format($closingBalance, 2) }}</div>
            </td>
        </tr>
    </table>

    <table class="kpi-band">
        <tr>
            <td class="kpi">
                <div class="label">Opening</div>
                <div class="value">Rs. {{ number_format($openingBalance, 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Sales</div>
                <div class="value">Rs. {{ number_format($totalSales, 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Payments</div>
                <div class="value green">Rs. {{ number_format($totalPayments, 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Returns</div>
                <div class="value">Rs. {{ number_format($totalReturns, 0) }}</div>
            </td>
            <td class="kpi">
                <div class="label">Closing</div>
                <div class="value red">Rs. {{ number_format($closingBalance, 0) }}</div>
            </td>
        </tr>
    </table>

    <div class="section">
        <div class="section-head">Statement Details</div>
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 70px;">Date</th>
                    <th>Description</th>
                    <th style="width: 80px;">Reference</th>
                    <th style="width: 75px;" class="num">Debit</th>
                    <th style="width: 75px;" class="num">Credit</th>
                    <th style="width: 80px;" class="num">Balance</th>
                </tr>
            </thead>
            <tbody>
                <tr class="opening">
                    <td>{{ $statement->period_from->format('d M, Y') }}</td>
                    <td colspan="4">Opening Balance</td>
                    <td class="num">Rs. {{ number_format($openingBalance, 2) }}</td>
                </tr>
                @foreach($lines as $line)
                    <tr>
                        <td class="muted">{{ $line['date']->format('d M, Y') }}</td>
                        <td class="strong">
                            {{ $line['description'] }}
                            @if($line['type'] === 'sale' && $line['credit'] > 0)
                                <div style="font-size:8px;color:#000;">Counter par mila: Rs. {{ number_format($line['credit'], 2) }}</div>
                            @endif
                        </td>
                        <td class="muted">{{ $line['reference'] }}</td>
                        <td class="num">{{ $line['debit'] > 0 ? number_format($line['debit'], 2) : '—' }}</td>
                        <td class="num green">{{ $line['credit'] > 0 ? number_format($line['credit'], 2) : '—' }}</td>
                        <td class="num strong">{{ number_format($line['balance'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="num">Closing Baqaya</td>
                    <td class="num">Rs. {{ number_format($closingBalance, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="footer">
        <span class="brand">{{ $rBrand['full_name'] }}</span> · Customer Statement · {{ $customer->name }} · {{ $rangeLabel }} · <span class="pagenum"></span>
    </div>
<div class="no-print" style="text-align:center;margin-top:16px;"><button onclick="window.print()" style="padding:8px 24px;background:#000;color:#fff;border:none;border-radius:6px;font-weight:bold;cursor:pointer;">Print</button></div><style>@media print { .no-print { display: none !important; } }</style><script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script></body>
</html>
