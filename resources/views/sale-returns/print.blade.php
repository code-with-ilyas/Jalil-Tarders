<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Return Receipt {{ $saleReturn->return_no }}</title>

    <style>
        * { box-sizing: border-box; }

        @page { size: 80mm auto; margin: 0; }

        html, body {
            width: 80mm;
            margin: 0 auto;
            padding: 0;
            background: #fff;
            color: #000;
            font-family: 'Courier New', 'Lucida Console', monospace;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.4;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body { padding: 5mm 4mm; }

        .receipt { width: 100%; }

        .logo-wrap { text-align: center; margin-bottom: 4px; }

        .logo {
            width: 18mm;
            height: 18mm;
            object-fit: cover;
            border: 2px solid #000;
            border-radius: 50%;
            padding: 2px;
            display: inline-block;
        }

        /* Fallback text logo if image fails */
        .logo-fallback {
            width: 18mm;
            height: 18mm;
            border: 2px solid #000;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 900;
            background: #f0f0f0;
        }

        .shop-name {
            text-align: center;
            font-size: 16px;
            font-weight: 900;
            letter-spacing: 1.5px;
            line-height: 1.2;
        }

        .shop-tagline {
            text-align: center;
            font-size: 9px;
            letter-spacing: 2px;
            margin-top: 2px;
        }

        .doc-title {
            text-align: center;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: 1px;
            margin-top: 7px;
            padding: 4px 0;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 3px;
            width: 100%;
            margin: 3px 0;
            font-size: 10.5px;
            line-height: 1.5;
        }

        .info-label {
            width: 42%;
            flex-shrink: 0;
            white-space: nowrap;
            font-weight: 900;
        }

        .info-value {
            width: 58%;
            text-align: right;
            overflow-wrap: anywhere;
            font-weight: 900;
        }

        .dashed { border: 0; border-top: 1px dashed #000; margin: 7px 0; }
        .double { border: 0; border-top: 3px double #000; margin: 9px 0; }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 10px;
            margin: 4px 0;
        }

        .items-table th,
        .items-table td {
            padding: 3px 2px;
            vertical-align: top;
            color: #000;
        }

        .items-table th {
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            font-size: 9px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .items-table tbody tr:not(:last-child) td {
            border-bottom: 1px dotted #000;
        }

        .item-name {
            font-weight: 900;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }

        .item-sku {
            font-size: 8.5px;
            margin-top: 2px;
            overflow-wrap: anywhere;
        }

        .grand-row {
            font-size: 12px;
            font-weight: 900;
            border-top: 3px solid #000;
            border-bottom: 3px solid #000;
            padding: 6px 0;
            margin-top: 3px;
        }

        .notes-box {
            border: 1.5px dashed #000;
            padding: 5px 6px;
            font-size: 10px;
            margin-top: 5px;
            overflow-wrap: anywhere;
        }

        .notes-label {
            font-size: 9px;
            font-weight: 900;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .footer {
            text-align: center;
            margin-top: 10px;
            font-size: 9.5px;
            line-height: 1.5;
        }

        .stamp {
            display: inline-block;
            border: 2px solid #000;
            padding: 3px 10px;
            border-radius: 3px;
            font-size: 9.5px;
            font-weight: 900;
            letter-spacing: 1.5px;
            margin: 4px 0;
            transform: rotate(-2deg);
        }

        .thanks { font-weight: 900; margin-top: 4px; font-size: 10.5px; }
        .powered { margin-top: 3px; font-size: 8.5px; letter-spacing: 0.5px; }

        @media print {
            html, body {
                width: 80mm !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .receipt { padding: 3mm 3mm; }

            .items-table thead { display: table-header-group; }
            .items-table tr { break-inside: avoid; }

            img {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>
@php $brand = \App\Models\SiteSetting::brandContext($saleReturn->tenant_id ?? null); @endphp

<div class="receipt">

    {{-- LOGO --}}
    <div class="logo-wrap">
        @if($brand['logo_url'])
            <img src="{{ $brand['logo_url'] }}"
                 alt="{{ $brand['full_name'] }}"
                 class="logo"
                 id="shopLogo"
                 onerror="this.style.display='none'; document.getElementById('logoFallback').style.display='inline-flex';">
            <div id="logoFallback" class="logo-fallback" style="display:none;">{{ $brand['initials'] }}</div>
        @else
            <div id="logoFallback" class="logo-fallback">{{ $brand['initials'] }}</div>
        @endif
    </div>

    {{-- HEADER --}}
    <div class="shop-name">{{ $brand['upper_name'] }}</div>
    <div class="shop-tagline">{{ $brand['upper_tagline'] }}</div>
    @if($brand['phone'] || $brand['address'])
        <div style="text-align:center;font-size:9px;margin-top:2px;">{{ collect([$brand['phone'], $brand['address']])->filter()->implode(' | ') }}</div>
    @endif
    <div class="doc-title">SALE RETURN RECEIPT</div>

    {{-- RETURN INFORMATION --}}
    <div class="info-row">
        <span class="info-label">Return No:</span>
        <span class="info-value">{{ $saleReturn->return_no }}</span>
    </div>

    <div class="info-row">
        <span class="info-label">Date:</span>
        <span class="info-value">{{ $saleReturn->created_at->format('d M, Y h:i A') }}</span>
    </div>

    <div class="info-row">
        <span class="info-label">Invoice:</span>
        <span class="info-value">{{ $saleReturn->sale->invoice_no ?? 'N/A' }}</span>
    </div>

    <div class="info-row">
        <span class="info-label">Customer:</span>
        <span class="info-value">{{ $saleReturn->customer->name ?? 'Walk-in' }}</span>
    </div>

    @if($saleReturn->customer && $saleReturn->customer->phone)
        <div class="info-row">
            <span class="info-label">Contact:</span>
            <span class="info-value">{{ $saleReturn->customer->phone }}</span>
        </div>
    @endif

    <div class="info-row">
        <span class="info-label">Processed By:</span>
        <span class="info-value">{{ $saleReturn->createdBy->name ?? 'Admin' }}</span>
    </div>

    <hr class="dashed">

    {{-- ITEMS TABLE --}}
    <table class="items-table">
        <colgroup>
            <col style="width:45%">
            <col style="width:12%">
            <col style="width:20%">
            <col style="width:23%">
        </colgroup>

        <thead>
            <tr>
                <th style="text-align:left;">Item</th>
                <th style="text-align:center;">Qty</th>
                <th style="text-align:right;">Rate</th>
                <th style="text-align:right;">Total</th>
            </tr>
        </thead>

        <tbody>
            @foreach($saleReturn->items as $item)
                <tr>
                    <td>
                        <div class="item-name">{{ $item->product->name }}</div>
                        @if($item->product->sku)
                            <div class="item-sku">SKU: {{ $item->product->sku }}</div>
                        @endif
                    </td>
                    <td style="text-align:center;">
                        {{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }}
                    </td>
                    <td style="text-align:right;">{{ number_format($item->unit_price, 2) }}</td>
                    <td style="text-align:right;font-weight:900;">{{ number_format($item->total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <hr class="dashed">

    {{-- TOTALS --}}
    <div class="info-row">
        <span class="info-label">Total Items</span>
        <span class="info-value">{{ $saleReturn->items->count() }}</span>
    </div>

    <div class="info-row">
        <span class="info-label">Total Quantity</span>
        <span class="info-value">
            {{ rtrim(rtrim(number_format($saleReturn->items->sum('quantity'), 2, '.', ''), '0'), '.') }}
        </span>
    </div>

    <div class="info-row grand-row">
        <span class="info-label">TOTAL REFUND</span>
        <span class="info-value">Rs. {{ number_format($saleReturn->total_return_amount, 2) }}</span>
    </div>

    <div class="info-row">
        <span class="info-label">Refund Method</span>
        <span class="info-value" style="text-transform:uppercase;">{{ $saleReturn->refund_method }}</span>
    </div>

    {{-- NOTES --}}
    @if($saleReturn->notes)
        <hr class="dashed">
        <div class="notes-box">
            <div class="notes-label">Notes</div>
            <div>{{ $saleReturn->notes }}</div>
        </div>
    @endif

    <hr class="double">

    {{-- FOOTER --}}
    <div class="footer">
        <div class="stamp">RETURN PROCESSED</div>
        <div class="thanks">Thank you for your business!</div>
        <div class="powered">Powered by {{ $brand['full_name'] }}</div>
        @if($brand['email'] || $brand['phone'])
            <div style="font-size:8px;margin-top:2px;">{{ collect([$brand['phone'], $brand['email']])->filter()->implode(' · ') }}</div>
        @endif
    </div>

</div>

<script src="{{ asset('js/thermal-printer.js') }}?v=2"></script>
@php
    $btReturnPayload = [
        'kind'         => 'sale',
        'brand_name'   => $brand['upper_name'],
        'tagline'      => $brand['tagline'] . ' - Sale Return',
        'brand_phone'  => $brand['phone'] ?: '',
        'powered_by'   => $brand['full_name'],
        'invoice_no'   => $saleReturn->return_no,
        'date'         => $saleReturn->created_at->format('d M Y, h:i A'),
        'customer'     => $saleReturn->customer->name ?? 'Walk-in',
        'phone'        => $saleReturn->customer->phone ?? '',
        'payment_type' => 'RETURN (' . strtoupper($saleReturn->refund_method) . ')',
        'discount'     => 0,
        'total'        => (float) $saleReturn->total_return_amount,
        'paid'         => (float) $saleReturn->total_return_amount,
        'due'          => 0,
        'items'        => $saleReturn->items->map(fn ($i) => [
            'name'       => $i->product->name ?? 'Product',
            'qty'        => (float) $i->quantity,
            'unit'       => $i->product->unit ?? 'pcs',
            'unit_price' => (float) $i->unit_price,
            'total'      => (float) $i->total,
        ])->values(),
    ];
@endphp
<script>
    window.__jtAutoPrintHandled = true;
    // Wait for images to load BEFORE printing
    window.addEventListener('load', function () {
        const logo = document.getElementById('shopLogo');

        const waitForLogo = new Promise((resolve) => {
            if (!logo || logo.complete) {
                resolve();
            } else {
                logo.onload = resolve;
                logo.onerror = resolve;
                setTimeout(resolve, 1500); // safety timeout
            }
        });

        waitForLogo.then(() => {
            setTimeout(() => {
                if (window.self === window.top && window.JTThermalPrinter && window.JTThermalPrinter.getMode() !== 'browser') {
                    window.JTThermalPrinter.printReceipt(@json($btReturnPayload), () => window.print());
                } else {
                    window.print();
                }
            }, 300);
        });
    });

    // Close the window after printing (helps when opened in new tab)
    window.addEventListener('afterprint', function () {
        if (window.opener || window.history.length === 1) {
            window.close();
        }
    });
</script>

</body>
</html>