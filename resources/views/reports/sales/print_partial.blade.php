{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- PRINT PARTIAL — Professional Style (Like Shops Report)   --}}
{{-- ═══════════════════════════════════════════════════════════ --}}

@php $rBrand = \App\Models\SiteSetting::brandContext(); @endphp
<div style="font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; padding: 0;">

    {{-- ═══════════ HEADER (CENTERED + LOGO) ═══════════ --}}
    <div style="text-align: center; border-bottom: 3px solid #000; padding-bottom: 12px; margin-bottom: 16px;">
        @if($rBrand['logo_url'])
        <div style="text-align: center; margin-bottom: 8px;">
            <img src="{{ $rBrand['logo_url'] }}" alt="{{ $rBrand['full_name'] }}"
                 style="width:75px; height:75px; object-fit:cover; border-radius:50%; border:2px solid #000; padding:3px; display:inline-block; background:#fff;">
        </div>
        @endif
        <div style="font-size:24px; font-weight:900; color:#000; letter-spacing:0.5px;">{{ $rBrand['upper_name'] }}</div>
        <div style="font-size:9px; color:#000; letter-spacing:3px; text-transform:uppercase; margin-top:2px; font-weight:700;">{{ $rBrand['tagline'] }}</div>
        @if($rBrand['phone'] || $rBrand['email'])
            <div style="font-size:9px; color:#475569; margin-top:3px;">{{ collect([$rBrand['phone'], $rBrand['email'], $rBrand['address']])->filter()->implode(' · ') }}</div>
        @endif
        <div style="font-size:16px; font-weight:900; color:#000; margin-top:10px; text-transform:uppercase;">Sales Report</div>
        <div style="font-size:11px; color:#000; margin-top:6px; font-weight:700;">{{ $rangeLabel }}</div>
        <div style="font-size:9px; color:#000; margin-top:2px;">Generated {{ now()->format('d M, Y · h:i A') }}</div>
    </div>

    {{-- ═══════════ KPI BAND ═══════════ --}}
    <table style="width:100%; border-collapse:separate; border-spacing:6px 0; margin-bottom:18px;">
        <tr>
            <td style="padding:10px 6px; text-align:center; border:1px solid #0A2540; background:#F1F5F9; border-radius:6px;">
                <div style="font-size:8px; font-weight:900; text-transform:uppercase; letter-spacing:1px; color:#0A2540;">GROSS BILLED</div>
                <div style="font-size:14px; font-weight:900; margin-top:4px; color:#000;">Rs. {{ number_format($periodStats['billed'], 0) }}</div>
            </td>
            <td style="padding:10px 6px; text-align:center; border:1px solid #E11D2E; background:#fef2f2; border-radius:6px;">
                <div style="font-size:8px; font-weight:900; text-transform:uppercase; letter-spacing:1px; color:#E11D2E;">RETURNS</div>
                <div style="font-size:14px; font-weight:900; margin-top:4px; color:#000;">Rs. {{ number_format($periodStats['returns'], 0) }}</div>
            </td>
            <td style="padding:10px 6px; text-align:center; border:1px solid #0A2540; background:#eff6ff; border-radius:6px;">
                <div style="font-size:8px; font-weight:900; text-transform:uppercase; letter-spacing:1px; color:#0A2540;">NET SALES</div>
                <div style="font-size:14px; font-weight:900; margin-top:4px; color:#000;">Rs. {{ number_format($periodStats['net_billed'], 0) }}</div>
            </td>
            <td style="padding:10px 6px; text-align:center; border:1px solid #00A651; background:#ecfdf5; border-radius:6px;">
                <div style="font-size:8px; font-weight:900; text-transform:uppercase; letter-spacing:1px; color:#00A651;">PAID</div>
                <div style="font-size:14px; font-weight:900; margin-top:4px; color:#000;">Rs. {{ number_format($periodStats['paid'], 0) }}</div>
            </td>
            <td style="padding:10px 6px; text-align:center; border:1px solid #E11D2E; background:#fef2f2; border-radius:6px;">
                <div style="font-size:8px; font-weight:900; text-transform:uppercase; letter-spacing:1px; color:#E11D2E;">DUE</div>
                <div style="font-size:14px; font-weight:900; margin-top:4px; color:#000;">Rs. {{ number_format($periodStats['due'], 0) }}</div>
            </td>
        </tr>
    </table>

    {{-- ═══════════ TOP CUSTOMERS ═══════════ --}}
    @if($byCustomer->count() > 0)
    <div style="margin-top:20px; page-break-inside:auto;">
        <div style="background:#8B5E34; color:#fff; padding:8px 12px; font-size:10px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; border-radius:4px 4px 0 0;">TOP CUSTOMERS</div>
        <table style="width:100%; border-collapse:collapse; font-size:10px; border:1px solid #d4c4a8; border-top:none;">
            <thead style="display:table-header-group;">
                <tr style="background:#e8dcc8;">
                    <th style="padding:7px 8px; text-align:left; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:30px;">#</th>
                    <th style="padding:7px 8px; text-align:left; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8;">CUSTOMER</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:60px;">INVOICES</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:80px;">BILLED</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:75px;">PAID</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; width:75px;">DUE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byCustomer as $i => $row)
                    <tr>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#999; font-weight:700;">{{ $i + 1 }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; font-weight:900;">{{ $row->customer->name ?? 'Walk-in' }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; text-align:right;">{{ $row->invoices }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#5c3d1e; text-align:right; font-weight:900;">{{ number_format($row->billed, 0) }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#8B5E34; text-align:right; font-weight:900;">{{ number_format($row->paid, 0) }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; color:{{ $row->due > 0 ? '#dc2626' : '#999' }}; text-align:right; font-weight:900;">{{ number_format($row->due, 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- ═══════════ TOP DRIVERS ═══════════ --}}
    @if($byDriver->count() > 0)
    <div style="margin-top:20px; page-break-inside:auto;">
        <div style="background:#C59B6D; color:#1a1a1a; padding:8px 12px; font-size:10px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; border-radius:4px 4px 0 0;">TOP DRIVERS</div>
        <table style="width:100%; border-collapse:collapse; font-size:10px; border:1px solid #d4c4a8; border-top:none;">
            <thead style="display:table-header-group;">
                <tr style="background:#e8dcc8;">
                    <th style="padding:7px 8px; text-align:left; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:30px;">#</th>
                    <th style="padding:7px 8px; text-align:left; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8;">DRIVER</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:60px;">INVOICES</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:80px;">BILLED</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:75px;">PAID</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; width:75px;">DUE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byDriver as $i => $row)
                    <tr>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#999; font-weight:700;">{{ $i + 1 }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; font-weight:900;">{{ $row->driver->name ?? 'Unknown' }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; text-align:right;">{{ $row->invoices }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#5c3d1e; text-align:right; font-weight:900;">{{ number_format($row->billed, 0) }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#8B5E34; text-align:right; font-weight:900;">{{ number_format($row->paid, 0) }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; color:{{ $row->due > 0 ? '#dc2626' : '#999' }}; text-align:right; font-weight:900;">{{ number_format($row->due, 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- ═══════════ TOP PRODUCTS ═══════════ --}}
    @if($byProduct->count() > 0)
    <div style="margin-top:20px; page-break-inside:auto;">
        <div style="background:#5c3d1e; color:#fff; padding:8px 12px; font-size:10px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; border-radius:4px 4px 0 0;">TOP PRODUCTS</div>
        <table style="width:100%; border-collapse:collapse; font-size:10px; border:1px solid #d4c4a8; border-top:none;">
            <thead style="display:table-header-group;">
                <tr style="background:#e8dcc8;">
                    <th style="padding:7px 8px; text-align:left; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:30px;">#</th>
                    <th style="padding:7px 8px; text-align:left; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8;">PRODUCT</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:80px;">QTY SOLD</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; width:100px;">REVENUE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byProduct as $i => $row)
                    <tr>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#999; font-weight:700;">{{ $i + 1 }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; font-weight:900;">{{ $row->product->name ?? 'Unknown' }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; text-align:right;">{{ number_format($row->qty, 2) }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; color:#8B5E34; text-align:right; font-weight:900;">{{ number_format($row->revenue, 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- ═══════════ PAYMENT METHODS ═══════════ --}}
    @if($byPayment->count() > 0)
    <div style="margin-top:20px; page-break-inside:auto;">
        <div style="background:#C59B6D; color:#1a1a1a; padding:8px 12px; font-size:10px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; border-radius:4px 4px 0 0;">PAYMENT METHODS</div>
        <table style="width:100%; border-collapse:collapse; font-size:10px; border:1px solid #d4c4a8; border-top:none;">
            <thead style="display:table-header-group;">
                <tr style="background:#e8dcc8;">
                    <th style="padding:7px 8px; text-align:left; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8;">METHOD</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:80px;">INVOICES</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:100px;">BILLED</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; width:70px;">SHARE</th>
                </tr>
            </thead>
            <tbody>
                @php $totalBilled = $byPayment->sum('billed'); @endphp
                @foreach($byPayment as $row)
                    @php $pct = $totalBilled > 0 ? ($row->billed / $totalBilled * 100) : 0; @endphp
                    <tr>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; font-weight:900; text-transform:uppercase;">{{ $row->payment_type ?? '—' }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; text-align:right;">{{ $row->invoices }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#5c3d1e; text-align:right; font-weight:900;">{{ number_format($row->billed, 0) }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; color:#8B5E34; text-align:right; font-weight:900;">{{ number_format($pct, 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- ═══════════ DAILY BREAKDOWN ═══════════ --}}
    @if($byDay->count() > 0)
    <div style="margin-top:20px; page-break-inside:auto;">
        <div style="background:#1a1a1a; color:#fff; padding:8px 12px; font-size:10px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; border-radius:4px 4px 0 0;">DAILY BREAKDOWN</div>
        <table style="width:100%; border-collapse:collapse; font-size:10px; border:1px solid #d4c4a8; border-top:none;">
            <thead style="display:table-header-group;">
                <tr style="background:#e8dcc8;">
                    <th style="padding:7px 8px; text-align:left; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8;">DATE</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:70px;">INVOICES</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:90px;">BILLED</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; border-right:1px solid #d4c4a8; width:90px;">PAID</th>
                    <th style="padding:7px 8px; text-align:right; font-size:9px; font-weight:900; text-transform:uppercase; letter-spacing:0.5px; color:#5c3d1e; border-bottom:2px solid #8B5E34; width:80px;">DUE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byDay as $row)
                    <tr>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; font-weight:900;">{{ \Carbon\Carbon::parse($row->d)->format('D · d M, Y') }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#000; text-align:right;">{{ $row->invoices }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#5c3d1e; text-align:right; font-weight:900;">{{ number_format($row->billed, 0) }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; border-right:1px solid #f0e8dc; color:#8B5E34; text-align:right; font-weight:900;">{{ number_format($row->paid, 0) }}</td>
                        <td style="padding:6px 8px; border-bottom:1px solid #f0e8dc; color:{{ $row->due > 0 ? '#dc2626' : '#999' }}; text-align:right; font-weight:900;">{{ number_format($row->due, 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td style="padding:10px 8px; background:#1a1a1a; color:#fff; font-weight:900; font-size:11px; text-transform:uppercase; letter-spacing:1px; border-top:2px solid #C59B6D;">GRAND TOTAL</td>
                    <td style="padding:10px 8px; background:#1a1a1a; color:#fff; font-weight:900; font-size:11px; text-align:right; border-top:2px solid #C59B6D;">{{ $periodStats['invoices'] }}</td>
                    <td style="padding:10px 8px; background:#1a1a1a; color:#fff; font-weight:900; font-size:11px; text-align:right; border-top:2px solid #C59B6D;">Rs. {{ number_format($periodStats['billed'], 0) }}</td>
                    <td style="padding:10px 8px; background:#1a1a1a; color:#fff; font-weight:900; font-size:11px; text-align:right; border-top:2px solid #C59B6D;">Rs. {{ number_format($periodStats['paid'], 0) }}</td>
                    <td style="padding:10px 8px; background:#1a1a1a; color:#fff; font-weight:900; font-size:11px; text-align:right; border-top:2px solid #C59B6D;">Rs. {{ number_format($periodStats['due'], 0) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    {{-- ═══════════ FOOTER ═══════════ --}}
    <div style="margin-top:24px; border-top:2px solid #8B5E34; padding-top:10px; text-align:center; font-size:9px; color:#666;">
        <div style="font-weight:900; font-size:11px; letter-spacing:1px; color:#8B5E34;">{{ $rBrand['upper_name'] }}</div>
        <div style="margin-top:3px; color:#555;">Sales Report · {{ $rangeLabel }} · Generated {{ now()->format('d M, Y h:i A') }}</div>
    </div>

</div>