<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - {{ $sale->invoice_no }}</title>
    <style>
        /* ══════════════════════════════════════════════════════════════
           THERMAL RECEIPT — 80mm
           ══════════════════════════════════════════════════════════════ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            color: #000;
            font-family: 'Courier New', 'Lucida Console', monospace;
        }

        @page {
            size: 80mm auto;
            margin: 0;
        }

        body {
            width: 80mm;
            padding: 5mm 4mm;
            margin: 0 auto;
            background: #fff;
            font-size: 11px;
            line-height: 1.35;
            font-weight: 700;
            -webkit-font-smoothing: none;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: 900; }
        .uppercase { text-transform: uppercase; }

        /* LOGO */
        .logo-wrap {
            text-align: center;
            margin-bottom: 4px;
        }
        .logo {
            display: inline-block;
            width: 18mm;
            height: 18mm;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #000;
            padding: 2px;
            background: #fff;
        }

        /* HEADER */
        .shop-name {
            text-align: center;
            font-size: 16px;
            font-weight: 900;
            letter-spacing: 1.5px;
            line-height: 1.1;
            margin-top: 2px;
        }
        .shop-tagline {
            text-align: center;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-top: 1px;
        }
        .doc-title {
            text-align: center;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: 1px;
            margin-top: 6px;
            padding: 3px 0;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            background: #fff;
        }

        /* DIVIDERS */
        .dashed {
            border: 0;
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
        .double {
            border: 0;
            border-top: 3px double #000;
            margin: 8px 0;
        }

        /* INFO TABLE */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
            line-height: 1.5;
            margin-top: 6px;
        }
        .info-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .info-table td.label {
            font-weight: 900;
            width: 40%;
            white-space: nowrap;
        }
        .info-table td.value {
            font-weight: 900;
            text-align: right;
            width: 60%;
            word-break: break-word;
        }

        /* ITEMS TABLE */
        table.items {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
            margin: 4px 0;
        }
        table.items thead th {
            padding: 3px 2px;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            font-size: 9.5px;
            font-weight: 900;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            text-align: left;
        }
        table.items thead th.center { text-align: center; }
        table.items thead th.right { text-align: right; }
        table.items tbody td {
            padding: 3px 2px;
            vertical-align: top;
            font-weight: 700;
        }
        table.items tbody tr:not(:last-child) td {
            border-bottom: 1px dotted #000;
        }
        table.items tbody td.bold {
            font-weight: 900;
        }

        /* TOTALS */
        .totals-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-top: 6px;
        }
        .totals-table td {
            padding: 2.5px 0;
            vertical-align: middle;
        }
        .totals-table td.label {
            font-weight: 900;
            width: 55%;
        }
        .totals-table td.value {
            font-weight: 900;
            text-align: right;
            width: 45%;
        }
        .totals-table .grand td {
            font-size: 13px;
            font-weight: 900;
            border-top: 3px solid #000;
            border-bottom: 3px solid #000;
            padding: 6px 0;
            letter-spacing: 0.5px;
        }

        /* FOOTER */
        .footer {
            text-align: center;
            margin-top: 10px;
            font-size: 9.5px;
            font-weight: 700;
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
        .thanks {
            font-weight: 900;
            margin-top: 4px;
            font-size: 10.5px;
        }
        .powered {
            margin-top: 3px;
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        /* PRINT MEDIA */
        @media print {
            body { padding: 3mm 3mm; }
            * {
                color: #000 !important;
                font-weight: 700 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body onload="printAndReturn()">
@php $brand = \App\Models\SiteSetting::brandContext($sale->tenant_id ?? null); @endphp

    {{-- LOGO --}}
    @if($brand['logo_url'])
    <div class="logo-wrap">
        <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['full_name'] }}" class="logo">
    </div>
    @endif

    {{-- SHOP HEADER --}}
    <div class="shop-name">{{ $brand['upper_name'] }}</div>
    <div class="shop-tagline">{{ $brand['upper_tagline'] }}</div>
    @if($brand['phone'] || $brand['address'])
        <div style="text-align:center;font-size:9px;margin-top:2px;">{{ collect([$brand['phone'], $brand['address']])->filter()->implode(' | ') }}</div>
    @endif
    <div class="doc-title">SALES INVOICE</div>

    {{-- INFO --}}
    <table class="info-table">
        <tr>
            <td class="label">Invoice No:</td>
            <td class="value">{{ $sale->invoice_no }}</td>
        </tr>
        <tr>
            <td class="label">Date:</td>
            <td class="value">{{ $sale->created_at->format('d/m/Y h:i A') }}</td>
        </tr>
        <tr>
            <td class="label">Customer:</td>
            <td class="value">{{ $sale->customer->name ?? 'Walk-in' }}</td>
        </tr>
        @if($sale->customer && $sale->customer->phone)
        <tr>
            <td class="label">Phone:</td>
            <td class="value">{{ $sale->customer->phone }}</td>
        </tr>
        @endif
        <tr>
            <td class="label">Location:</td>
            <td class="value">{{ $sale->location->name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Type:</td>
            <td class="value uppercase">{{ $sale->type }}</td>
        </tr>
    </table>

    <hr class="dashed">

    {{-- ITEMS TABLE --}}
    <table class="items">
        <thead>
            <tr>
                <th style="width: 45%;">Item</th>
                <th class="center" style="width: 15%;">Qty</th>
                <th class="right" style="width: 20%;">Rate</th>
                <th class="right" style="width: 20%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
            <tr>
                <td>{{ $item->product->name }}</td>
                <td class="text-center bold">{{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }} {{ $item->unit }}</td>
                <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                <td class="text-right bold">{{ number_format($item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <hr class="dashed">

    {{-- TOTALS --}}
    <table class="totals-table">
        <tr>
            <td class="label">Total Items</td>
            <td class="value">{{ $sale->items->count() }}</td>
        </tr>
        <tr>
            <td class="label">Total Qty</td>
            <td class="value">{{ rtrim(rtrim(number_format($sale->items->sum('quantity'), 2, '.', ''), '0'), '.') }}</td>
        </tr>
        <tr>
            <td class="label">Sub Total</td>
            <td class="value">Rs. {{ number_format($sale->sub_total ?? $sale->total_amount, 2) }}</td>
        </tr>
        @if(($sale->discount ?? 0) > 0)
        <tr>
            <td class="label">Discount</td>
            <td class="value">- Rs. {{ number_format($sale->discount, 2) }}</td>
        </tr>
        @endif
        <tr class="grand">
            <td class="label">TOTAL</td>
            <td class="value">Rs. {{ number_format($sale->total_amount, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Paid</td>
            <td class="value">Rs. {{ number_format($sale->paid_amount, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Due</td>
            <td class="value" style="{{ $sale->due_amount > 0 ? 'font-size:12px;' : '' }}">Rs. {{ number_format($sale->due_amount, 2) }}</td>
        </tr>
    </table>

    <hr class="double">

    {{-- FOOTER --}}
    <div class="footer">
        <div class="stamp">PAID / BILLED</div>
        <div class="thanks">Thank you for your business!</div>
        <div class="powered">Powered by {{ $brand['full_name'] }}</div>
        @if($brand['email'] || $brand['phone'])
            <div style="font-size:8px;margin-top:2px;">{{ collect([$brand['phone'], $brand['email']])->filter()->implode(' · ') }}</div>
        @endif
    </div>

    <script src="{{ asset('js/thermal-printer.js') }}?v=2"></script>
    <div style="text-align:center;margin-top:10px;display:flex;gap:6px;justify-content:center;" class="no-print" media="screen">
        <button type="button" onclick="btPrintSaleReceipt()" style="padding:7px 14px;border-radius:8px;border:0;background:#0A2540;color:#fff;font-weight:900;font-size:11px;cursor:pointer;">BT Print</button>
        <button type="button" onclick="window.print()" style="padding:7px 14px;border-radius:8px;border:0;background:#E11D2E;color:#fff;font-weight:900;font-size:11px;cursor:pointer;">Print</button>
        <a href="{{ route('sales.create') }}" style="padding:7px 14px;border-radius:8px;background:#e2e8f0;color:#0A2540;text-decoration:none;font-weight:900;font-size:11px;">POS</a>
    </div>
    @php
        $btSalePayload = [
            'kind'         => 'sale',
            'brand_name'   => $brand['upper_name'],
            'tagline'      => $brand['tagline'],
            'brand_phone'  => $brand['phone'] ?: '',
            'powered_by'   => $brand['full_name'],
            'invoice_no'   => $sale->invoice_no,
            'date'         => $sale->created_at->format('d/m/Y h:i A'),
            'location'     => $sale->location->name ?? '',
            'customer'     => $sale->customer->name ?? 'Walk-in',
            'phone'        => $sale->customer_phone ?: ($sale->customer->phone ?? ''),
            'payment_type' => $sale->payment_type,
            'discount'     => (float) ($sale->discount ?? 0),
            'total'        => (float) $sale->total_amount,
            'paid'         => (float) $sale->paid_amount,
            'due'          => (float) $sale->due_amount,
            'items'        => $sale->items->map(fn ($i) => [
                'name'       => $i->product->name ?? 'Product',
                'qty'        => (float) $i->quantity,
                'unit'       => $i->unit,
                'unit_price' => (float) $i->unit_price,
                'total'      => (float) $i->total,
            ])->values(),
        ];
    @endphp
    <script>
        function btPrintSaleReceipt() {
            const payload = @json($btSalePayload);
            if (window.JTThermalPrinter && window.JTThermalPrinter.getMode() !== 'browser') {
                window.JTThermalPrinter.printReceipt(payload, () => window.print());
            } else {
                window.print();
            }
        }
        function printAndReturn() {
            if (window.JTThermalPrinter && window.JTThermalPrinter.getMode() === 'rawbt') {
                window.JTThermalPrinter.printReceipt(@json($btSalePayload), () => window.print());
                setTimeout(function() {
                    window.location.href = "{{ route('sales.create') }}";
                }, 1400);
                return;
            }
            window.print();
            setTimeout(function() {
                window.location.href = "{{ route('sales.create') }}";
            }, 1000);
        }
        @if(request('auto'))
            window.__jtAutoPrintHandled = true;
            window.addEventListener('load', function() {
                setTimeout(function() {
                    if (window.self === window.top && window.JTThermalPrinter && window.JTThermalPrinter.getMode() !== 'browser') {
                        btPrintSaleReceipt();
                    } else {
                        window.print();
                    }
                }, 250);
            });
        @endif
    </script>
</body>
</html>