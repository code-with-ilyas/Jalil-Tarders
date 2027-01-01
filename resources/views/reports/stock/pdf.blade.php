<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Stock Report — {{ $report->monthLabel() }} — {{ $report->lensLabel($lens) }}</title>
    <style>
        @page { size: A4 portrait; margin: 15mm 12mm 18mm 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 10px; color: #000; margin: 0; padding: 0;
        }

        /* ==========================================
           HEADER (CENTERED + LOGO)
           ========================================== */
        .header {
            border-bottom: 3px solid #000;
            padding-bottom: 10px;
            margin-bottom: 14px;
            text-align: center;
        }

        .logo-wrap { text-align: center; margin-bottom: 6px; }
        .company-logo {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #000;
            padding: 2px;
            display: inline-block;
            background: #fff;
        }

        .company {
            font-size: 22px;
            font-weight: bold;
            color: #000;
            letter-spacing: 0.5px;
            text-align: center;
        }
        .company-sub {
            font-size: 8px;
            color: #000;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-top: 1px;
            text-align: center;
            font-weight: 700;
        }
        .title {
            font-size: 15px;
            font-weight: bold;
            margin-top: 10px;
            text-align: center;
            color: #000;
        }
        .subtitle {
            font-size: 10px;
            color: #000;
            margin-top: 2px;
            text-align: center;
        }

        .meta {
            margin-top: 10px;
            font-size: 9px;
            color: #000;
            width: 100%;
            border-top: 1px dashed #000;
            padding-top: 6px;
        }
        .meta td {
            padding: 2px 10px;
            text-align: center;
            color: #000;
        }
        .meta b { color: #000; }

        /* ==========================================
           SECTION HEADING (BLACK BG, WHITE TEXT)
           ========================================== */
        .section {
            background: #000;
            color: #fff;
            padding: 6px 10px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 1px;
            margin-top: 14px;
            text-align: center;
        }

        /* ==========================================
           TABLE (DARK BLACK BORDERS + TEXT)
           ========================================== */
        table.items {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
            margin-top: 0;
        }
        table.items thead tr { background: #e8e8e8; }
        table.items th {
            padding: 5px 6px;
            text-align: left;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #000;
            border-bottom: 2px solid #000;
            border-top: 1px solid #000;
        }
        table.items td {
            padding: 4px 6px;
            border-bottom: 1px solid #000;
            vertical-align: top;
            color: #000;
        }
        table.items td.num { text-align: right; }
        table.items td.strong { font-weight: bold; color: #000; }
        table.items tbody tr:nth-child(even) td { background: #f5f5f5; }

        /* Subtotal */
        table.items tr.subtotal td {
            background: #e8e8e8;
            font-weight: bold;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            color: #000;
        }

        /* ==========================================
           GRAND TOTAL (BLACK BG)
           ========================================== */
        table.grand {
            margin-top: 16px;
            background: #000;
            color: #fff;
            width: 100%;
            border-collapse: collapse;
        }
        table.grand td {
            padding: 12px 14px;
            font-weight: bold;
        }
        table.grand .label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #fff;
        }
        table.grand .value {
            font-size: 13px;
            text-align: right;
            color: #fff;
        }

        /* ==========================================
           FOOTER
           ========================================== */
        .footer {
            position: fixed;
            bottom: -12mm;
            left: 0;
            right: 0;
            height: 10mm;
            font-size: 8px;
            color: #000;
            text-align: center;
            border-top: 1px solid #000;
            padding-top: 4px;
        }
        .footer .page-num::after {
            content: "Page " counter(page) " of " counter(pages);
        }

        .empty {
            padding: 40px 20px;
            text-align: center;
            color: #000;
            font-size: 11px;
            border: 1px dashed #000;
        }

        .section { page-break-after: avoid; }
        table.items thead { display: table-header-group; }
        table.items tr { page-break-inside: avoid; }

        /* ==========================================
           FORCE DARK BLACK EVERYWHERE
           ========================================== */
        @media print {
            * {
                color: #000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .section, .section *,
            table.grand, table.grand * {
                color: #fff !important;
            }
            .section, table.grand {
                background: #000 !important;
            }
            table.items thead tr {
                background: #e8e8e8 !important;
            }
            table.items tr.subtotal td {
                background: #e8e8e8 !important;
            }
            table.items tbody tr:nth-child(even) td {
                background: #f5f5f5 !important;
            }
        }
    </style>
</head>
<body>
@php $rBrand = \App\Models\SiteSetting::brandContext($report->tenant_id ?? null); @endphp

    {{-- ✅ HEADER WITH LOGO (CENTERED) --}}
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

        <div class="title">Stock Report — {{ $report->monthLabel() }}</div>
        <div class="subtitle">
            <b>{{ $report->lensLabel($lens) }}</b> lens · {{ $report->report_no }}
        </div>

        <table class="meta">
            <tr>
                <td>Month: <b>{{ $report->month }}</b></td>
                <td>Generated: <b>{{ $report->generated_at?->format('d M, Y h:i A') ?? '—' }}</b></td>
                <td>By: <b>{{ $report->generator->name ?? 'System' }}</b></td>
                <td>Rows: <b>{{ $items->count() }}</b></td>
            </tr>
        </table>
    </div>

    @php
        $groupOrder = ['warehouse' => 0, 'shop' => 1, 'vehicle' => 2];
        $grouped = $items->groupBy('location_type')->sortBy(fn($g, $k) => $groupOrder[$k] ?? 99);
        $groupLabels = [
            'warehouse' => 'Warehouses',
            'shop'      => 'Shops',
            'vehicle'   => 'Vehicles',
        ];
        $sno = 1;
    @endphp

    @forelse($grouped as $type => $groupItems)
        @php
            $groupOpening = (float) $groupItems->sum('opening');
            $groupIn      = (float) $groupItems->sum('in_qty');
            $groupOut     = (float) $groupItems->sum('out_qty');
            $groupClosing = (float) $groupItems->sum('closing');
            $groupValue   = (float) $groupItems->sum('value');
        @endphp

        <div class="section">
            {{ $groupLabels[$type] ?? ucfirst($type) }} — {{ $groupItems->count() }} rows
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th style="width:24px">#</th>
                    <th>Location</th>
                    <th>Product</th>
                    <th style="width:50px; text-align:right">Opening</th>
                    <th style="width:40px; text-align:right">In</th>
                    <th style="width:40px; text-align:right">Out</th>
                    <th style="width:55px; text-align:right">Closing</th>
                    <th style="width:32px">Unit</th>
                    <th style="width:45px; text-align:right">Rate</th>
                    <th style="width:60px; text-align:right">Value</th>
                </tr>
            </thead>
            <tbody>
                @foreach($groupItems as $item)
                    <tr>
                        <td>{{ $sno++ }}</td>
                        <td class="strong">{{ $item->location_name }}</td>
                        <td><b>{{ $item->product_name }}</b>@if($item->product_sku) <span style="color:#000; font-size:8px">({{ $item->product_sku }})</span>@endif</td>
                        <td class="num">{{ number_format($item->opening, 2) }}</td>
                        <td class="num">{{ number_format($item->in_qty, 2) }}</td>
                        <td class="num">{{ number_format($item->out_qty, 2) }}</td>
                        <td class="num strong">{{ number_format($item->closing, 2) }}</td>
                        <td>{{ \App\Models\Product::cleanUnitLabel($item->unit) }}</td>
                        <td class="num">{{ number_format($item->rate, 2) }}</td>
                        <td class="num">{{ number_format($item->value, 2) }}</td>
                    </tr>
                @endforeach

                <tr class="subtotal">
                    <td colspan="3">Subtotal — {{ $groupLabels[$type] ?? ucfirst($type) }}</td>
                    <td class="num">{{ number_format($groupOpening, 2) }}</td>
                    <td class="num">{{ number_format($groupIn, 2) }}</td>
                    <td class="num">{{ number_format($groupOut, 2) }}</td>
                    <td class="num">{{ number_format($groupClosing, 2) }}</td>
                    <td></td>
                    <td></td>
                    <td class="num">{{ number_format($groupValue, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @empty
        <div class="empty">
            No items in this lens for {{ $report->monthLabel() }}.
        </div>
    @endforelse

    @if($items->count() > 0)
        <table class="grand">
            <tr>
                <td class="label">Grand Total · {{ $report->lensLabel($lens) }}</td>
                <td class="value">
                    {{ number_format($totals['closing'], 2) }} units ·
                    Rs. {{ number_format($totals['value'], 2) }}
                </td>
            </tr>
        </table>
    @endif

    <div class="footer">
        {{ $rBrand['full_name'] }} · {{ $report->monthLabel() }} · {{ $report->lensLabel($lens) }} &nbsp;·&nbsp; <span class="page-num"></span>
    </div>

</body>
</html>