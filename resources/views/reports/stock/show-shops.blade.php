{{-- Shops Stock Report (standalone file, invoice style). Needs: $report, $items, $totals --}}
@php
    $scope = 'shops';

    // Toolbar tabs
    $tabs = [
        'combined' => 'Combined',
        'shops'    => 'Main POS / Shops',
        'vehicles' => 'Vehicles',
    ];

    // This report's settings
    $cfg = [
        'title'  => 'Shops Stock Report',
        'badge'  => 'Main POS · Shops · Warehouses',
        'groups' => ['warehouse' => 'Warehouses', 'shop' => 'Shops'],
        'grand'  => 'Grand Total · Main POS / Shops',
        'icon'   => '🏪',
        'empty'  => 'No shop or warehouse data for',
    ];

    $order     = array_flip(array_keys($cfg['groups']));
    $grouped   = $items->groupBy('location_type')->sortBy(fn ($g, $k) => $order[$k] ?? 99);
    $generated = $report->generated_at?->format('d M, Y h:i A') ?? now()->format('d M, Y h:i A');
    $sno       = 1;
@endphp
@php $rBrand = \App\Models\SiteSetting::brandContext($report->tenant_id ?? null); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $cfg['title'] }} · {{ $report->monthLabel() }} · {{ $rBrand['full_name'] }}</title>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; color: #000; }

        @page { size: A4 portrait; margin: 8mm; }

        body {
            background: #F1F5F9;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.4;
        }

        .report { width: 100%; max-width: 1100px; margin: 0 auto 24px; padding: 18px 20px 24px; background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 10px 25px rgba(10,37,64,0.08); }

        /* TOOLBAR (screen only) */
        .no-print {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 8px;
            max-width: 1100px; margin: 0 auto; padding: 14px 4px;
        }
        .no-print .group { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn {
            display: inline-block; padding: 9px 18px; border-radius: 10px;
            border: 1.5px solid #cbd5e1; background: #fff; color: #0A2540;
            font-size: 12px; font-weight: 800; text-decoration: none; cursor: pointer;
            transition: all .15s;
        }
        .btn:hover { background: #e2e8f0; }
        .btn.solid { background: #0A2540; border-color: #0A2540; color: #fff; }
        .btn.solid:hover { background: #123A62; }
        .btn.solid, .btn.solid:hover { color: #fff; }
        .btn.active { background: #00A651; border-color: #00A651; color: #fff; }

        /* HEADER */
        .head {
            width: 100%; border-collapse: collapse; table-layout: fixed;
            border: 1.5px solid #000;
        }
        .head td { padding: 10px 8px; vertical-align: middle; }
        .head .hl { width: 31%; text-align: left; }
        .head .hc { width: 38%; text-align: center; }
        .head .hr { width: 31%; text-align: right; }

        .row-label { font-size: 10.5px; font-weight: 700; margin-bottom: 10px; overflow-wrap: anywhere; }
        .row-label:last-child { margin-bottom: 0; }
        .row-value {
            display: block; margin-top: 2px; padding-bottom: 2px;
            border-bottom: 1px dotted #555; font-size: 10.5px; font-weight: 700;
            overflow-wrap: anywhere;
        }

        .logo {
            width: 68px; height: 68px; border-radius: 50%; object-fit: cover;
            border: 1px solid #000; display: block; margin: 0 auto 5px;
        }
        .shop-name { font-size: 17px; font-weight: 900; letter-spacing: 1px; text-transform: uppercase; }
        .shop-sub { font-size: 9px; font-weight: 700; letter-spacing: 1px; margin-top: 3px; }
        .badge {
            display: inline-block; margin-top: 7px; padding: 3px 10px;
            border: 1.5px solid #000; font-size: 9px; font-weight: 900;
            letter-spacing: 1px; text-transform: uppercase;
        }

        .title-bar {
            border: 1.5px solid #000; border-top: 0; background: #e5e5e5 !important;
            padding: 8px; text-align: center; font-size: 13px; font-weight: 900;
            text-transform: uppercase; letter-spacing: .5px;
        }

        /* TABLES */
        .section-title {
            margin-top: 14px; padding: 7px 8px;
            border: 1.5px solid #000; border-bottom: 0;
            background: #000 !important; color: #fff;
            font-size: 11px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px;
        }
        .items {
            width: 100%; border-collapse: collapse; table-layout: fixed;
            border: 1.5px solid #000;
        }
        .items th {
            padding: 8px 5px; border: 1.5px solid #000; background: #e5e5e5 !important;
            font-size: 10px; font-weight: 900; text-transform: uppercase; text-align: center;
        }
        .items td {
            padding: 6px 5px; border: 1px solid #000;
            font-size: 10.5px; font-weight: 700; vertical-align: middle; overflow-wrap: anywhere;
        }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; break-inside: avoid; }
        .num { text-align: right !important; font-variant-numeric: tabular-nums; }
        .ctr { text-align: center !important; }
        .sku { font-size: 9px; font-weight: 400; }

        .subtotal td {
            background: #f0f0f0 !important; font-weight: 900;
            border-top: 2px solid #000; border-bottom: 2px solid #000;
        }

        /* GRAND TOTAL */
        .grand-wrap { margin-top: 14px; display: flex; justify-content: flex-end; page-break-inside: avoid; break-inside: avoid; }
        .grand { width: 55%; border-collapse: collapse; border: 1.5px solid #000; }
        .grand td { padding: 7px 8px; border: 1px solid #000; font-size: 11px; font-weight: 800; }
        .grand td:last-child { text-align: right; }
        .grand .final td {
            border-top: 2px solid #000; border-bottom: 2px solid #000;
            background: #e5e5e5 !important; font-size: 13px; font-weight: 900; padding: 9px 8px;
        }

        .empty { padding: 50px 20px; text-align: center; border: 1.5px solid #000; border-top: 0; font-weight: 700; }
        .empty .ic { font-size: 48px; margin-bottom: 10px; }

        .footer {
            margin-top: 14px; padding: 7px 0 3px; border-top: 1px solid #000;
            text-align: center; font-size: 9px; font-weight: 900;
        }

        @media print {
            html, body { background: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .report { max-width: none; padding: 0; }
            .section-title, .section-title * { color: #fff !important; }
            .items th, .items td { font-size: 10px; }
        }

        @media screen and (max-width: 640px) {
            body { font-size: 10px; }
            .shop-name { font-size: 12px; letter-spacing: 0; }
            .logo { width: 48px; height: 48px; }
            .row-label, .row-value { font-size: 8px; }
            .items { font-size: 9px; }
            .items th, .items td { padding: 4px 3px; font-size: 8.5px; }
            .grand { width: 100%; }
        }
    </style>
</head>
<body>

@if(empty($pdf))
<div class="no-print">
    <div class="group">
        <a href="{{ route('reports.stock.index') }}" class="btn">← All Reports</a>
        @foreach($tabs as $key => $label)
            <a href="{{ route('reports.stock.show', [$report->month, $key]) }}"
               class="btn {{ $key === $scope ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="group">
        <button class="btn solid" onclick="window.print()">🖨 Print</button>
        <a href="{{ route('reports.stock.pdf', [$report->month, $scope]) }}" class="btn solid">↓ Download PDF</a>
    </div>
</div>
@endif

<div class="report">

    {{-- HEADER --}}
    <table class="head">
        <tr>
            <td class="hl">
                <div class="row-label">Report No:<span class="row-value">{{ $report->report_no }}</span></div>
                <div class="row-label">Month:<span class="row-value">{{ $report->month }}</span></div>
            </td>

            <td class="hc">
                @if($rBrand['logo_url'])
                    <img src="{{ $rBrand['logo_url'] }}" alt="{{ $rBrand['full_name'] }}" class="logo">
                @endif
                <div class="shop-name">{{ $rBrand['upper_name'] }}</div>
                <div class="shop-sub">{{ $rBrand['upper_tagline'] }}</div>
                <div class="badge">{{ $cfg['badge'] }}</div>
            </td>

            <td class="hr">
                <div class="row-label">Generated:<span class="row-value">{{ $generated }}</span></div>
                <div class="row-label">By:<span class="row-value">{{ $report->generator->name ?? 'System' }} · {{ $items->count() }} rows</span></div>
            </td>
        </tr>
    </table>
    <div class="title-bar">{{ $cfg['title'] }} — {{ $report->monthLabel() }}</div>

    {{-- GROUPS --}}
    @forelse($grouped as $type => $groupItems)
        <div class="section-title">
            {{ $cfg['groups'][$type] ?? ucfirst($type) }} — {{ $groupItems->count() }} rows
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th style="width:5%">#</th>
                    <th style="width:14%">Location</th>
                    <th style="width:21%">Product</th>
                    <th style="width:8%">Opening</th>
                    <th style="width:8%">In</th>
                    <th style="width:8%">Out</th>
                    <th style="width:8%">Closing</th>
                    <th style="width:6%">Unit</th>
                    <th style="width:9%">Rate</th>
                    <th style="width:13%">Value (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($groupItems as $item)
                    <tr>
                        <td class="ctr">{{ $sno++ }}</td>
                        <td>{{ $item->location_name }}</td>
                        <td>
                            {{ $item->product_name }}
                            @if($item->product_sku)<span class="sku">({{ $item->product_sku }})</span>@endif
                        </td>
                        <td class="num">{{ number_format($item->opening, 2) }}</td>
                        <td class="num">{{ number_format($item->in_qty, 2) }}</td>
                        <td class="num">{{ number_format($item->out_qty, 2) }}</td>
                        <td class="num">{{ number_format($item->closing, 2) }}</td>
                        <td class="ctr">{{ \App\Models\Product::cleanUnitLabel($item->unit) }}</td>
                        <td class="num">{{ number_format($item->rate, 2) }}</td>
                        <td class="num">{{ number_format($item->value, 2) }}</td>
                    </tr>
                @endforeach

                <tr class="subtotal">
                    <td colspan="3">Subtotal — {{ $cfg['groups'][$type] ?? ucfirst($type) }}</td>
                    <td class="num">{{ number_format($groupItems->sum('opening'), 2) }}</td>
                    <td class="num">{{ number_format($groupItems->sum('in_qty'), 2) }}</td>
                    <td class="num">{{ number_format($groupItems->sum('out_qty'), 2) }}</td>
                    <td class="num">{{ number_format($groupItems->sum('closing'), 2) }}</td>
                    <td></td>
                    <td></td>
                    <td class="num">{{ number_format($groupItems->sum('value'), 2) }}</td>
                </tr>
            </tbody>
        </table>
    @empty
        <div class="empty">
            <div class="ic">{{ $cfg['icon'] }}</div>
            {{ $cfg['empty'] }} {{ $report->monthLabel() }}
        </div>
    @endforelse

    {{-- GRAND TOTAL --}}
    @if($items->count() > 0)
        <div class="grand-wrap">
            <table class="grand">
                <tr>
                    <td>Total Rows:</td>
                    <td>{{ $items->count() }}</td>
                </tr>
                <tr>
                    <td>Total Closing (units):</td>
                    <td>{{ number_format($totals['closing'], 2) }}</td>
                </tr>
                <tr class="final">
                    <td>{{ $cfg['grand'] }}:</td>
                    <td>Rs. {{ number_format($totals['value'], 2) }}</td>
                </tr>
            </table>
        </div>
    @endif

    <div class="footer">
        {{ $rBrand['full_name'] }} · {{ $cfg['title'] }} · {{ $report->monthLabel() }} · Generated {{ $generated }}@if($rBrand['phone']) · {{ $rBrand['phone'] }}@endif
    </div>
</div>

</body>
</html>