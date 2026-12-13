<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Invoice - {{ $sale->invoice_no }}</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            color: #000;
        }

        @page {
            size: auto;
            margin: 8mm;
        }

        body {
            background: #fff;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #000;
        }

        .invoice {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
            background: #fff;
        }

        /* HEADER */
        .header {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            border: 1.5px solid #000;
            padding: 9px 8px;
        }

        .header-left,
        .header-right {
            width: 31%;
            min-width: 0;
        }

        .header-center {
            width: 38%;
            min-width: 0;
            text-align: center;
        }

        .header-left {
            text-align: left;
        }

        .header-right {
            text-align: right;
        }

        .logo-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 5px;
        }

        .logo {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #000;
            display: block;
        }

        .shop-name {
            font-size: 17px;
            font-weight: 900;
            letter-spacing: 1px;
            text-transform: uppercase;
            overflow-wrap: anywhere;
        }

        .shop-subtitle {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-top: 3px;
        }

        .header-label {
            font-size: 10.5px;
            font-weight: bold;
            margin-bottom: 10px;
            overflow-wrap: anywhere;
        }

        .header-label:last-child {
            margin-bottom: 0;
        }

        .header-value {
            font-size: 10.5px;
            font-weight: bold;
            border-bottom: 1px dotted #555;
            padding-bottom: 2px;
            overflow-wrap: anywhere;
        }

        /* PRODUCTS TABLE */
        .items-section {
            width: 100%;
            margin-top: 10px;
        }

        .items {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1.5px solid #000;
        }

        .items thead {
            display: table-header-group;
        }

        .items th {
            padding: 9px 6px;
            border: 1.5px solid #000;
            background: #e5e5e5 !important;
            color: #000 !important;
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            text-align: center;
        }

        .items td {
            padding: 8px 6px;
            border: 1px solid #000;
            color: #000 !important;
            font-size: 11px;
            font-weight: 700;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .items tbody tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .serial {
            width: 9%;
            text-align: center !important;
        }

        .product {
            width: 35%;
            text-align: left !important;
        }

        .quantity {
            width: 18%;
            text-align: center !important;
        }

        .rate {
            width: 18%;
            text-align: right !important;
        }

        .amount {
            width: 20%;
            text-align: right !important;
        }

        /* BOTTOM SECTION */
        .bottom-section {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 15px;
            margin-top: 16px;
            padding-top: 5px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .signature-area {
            width: 45%;
            padding-bottom: 8px;
        }

        .signature-title {
            font-size: 15px;
            font-weight: 900;
            text-decoration: underline;
            margin-bottom: 35px;
        }

        .signature-line {
            width: 80%;
            border-bottom: 1px solid #000;
        }

        .totals-area {
            width: 50%;
        }

        .totals {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #000;
        }

        .totals td {
            padding: 5px 7px;
            border: 1px solid #000;
            font-size: 11px;
            font-weight: 800;
            color: #000;
        }

        .totals td:first-child {
            text-align: left;
        }

        .totals td:last-child {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .grand-total td {
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 8px 7px;
            font-size: 13px;
            font-weight: 900;
            background: #e5e5e5 !important;
        }

        /* FOOTER */
        .footer {
            width: 100%;
            text-align: center;
            border-top: 1px solid #000;
            padding: 7px 0 3px;
            margin-top: 12px;
            font-size: 9px;
            font-weight: 900;
        }

        /* PRINT BUTTON */
        .no-print {
            text-align: center;
            margin: 15px auto;
        }

        .print-btn {
            background: #111;
            color: #fff;
            border: none;
            padding: 10px 25px;
            font-size: 13px;
            cursor: pointer;
            border-radius: 4px;
        }

        @media print {

            html,
            body {
                width: 100%;
                height: auto;
                margin: 0;
                padding: 0;
                background: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .no-print {
                display: none !important;
            }

            .invoice {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 0;
            }

            .items thead {
                display: table-header-group;
            }

            .items tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .bottom-section {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .logo {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        /* MOBILE VIEW */
        @media screen and (max-width: 480px) {
            body {
                font-size: 10px;
            }

            .header {
                gap: 4px;
                padding: 6px 4px;
            }

            .header-left,
            .header-right {
                width: 32%;
            }

            .header-center {
                width: 36%;
            }

            .logo {
                width: 48px;
                height: 48px;
            }

            .shop-name {
                font-size: 11px;
                letter-spacing: 0;
            }

            .shop-subtitle {
                font-size: 7px;
            }

            .header-label,
            .header-value {
                font-size: 8px;
            }

            .items th,
            .items td {
                padding: 5px 3px;
                font-size: 9px;
            }

            .bottom-section {
                gap: 8px;
            }

            .signature-title {
                font-size: 12px;
            }

            .totals td {
                padding: 4px;
                font-size: 9px;
            }

            .grand-total td {
                font-size: 10px;
            }
        }
    </style>
</head>

<body>

    <div class="no-print">
        <button class="print-btn" onclick="window.print()">
            Print Invoice
        </button>
    </div>

    <div class="invoice" id="invoice">

        <!-- HEADER -->
        <div class="header">

            <div class="header-left">
                <div class="header-label">
                    Name:
                    <span class="header-value">
                        {{ $sale->customer->name ?? 'Walk-in Customer' }}
                    </span>
                </div>

                <div class="header-label">
                    Mobile No:
                    <span class="header-value">
                        {{ $sale->customer->phone ?? '—' }}
                    </span>
                </div>
            </div>

            @php $brand = \App\Models\SiteSetting::brandContext($sale->tenant_id ?? null); @endphp
            <div class="header-center">
                @if($brand['logo_url'])
                <div class="logo-wrapper">
                    <img
                        src="{{ $brand['logo_url'] }}"
                        alt="{{ $brand['full_name'] }} Logo"
                        class="logo">
                </div>
                @endif

                <div class="shop-name">{{ $brand['upper_name'] }}</div>
                <div class="shop-subtitle">{{ $brand['upper_tagline'] }}</div>
                @if($brand['phone'] || $brand['email'] || $brand['address'])
                <div style="font-size:10px;color:#475569;margin-top:2px;">{{ collect([$brand['phone'], $brand['email'], $brand['address']])->filter()->implode(' · ') }}</div>
                @endif
            </div>

            <div class="header-right">
                <div class="header-label">
                    Date:
                    <span class="header-value">
                        {{ $sale->created_at->format('d/m/Y') }}
                    </span>
                </div>

                <div class="header-label">
                    Invoice:
                    <span class="header-value">
                        {{ $sale->invoice_no }}
                    </span>
                </div>
            </div>

        </div>

        <!-- PRODUCTS TABLE -->
        <div class="items-section">

            <table class="items">

                <thead>
                    <tr>
                        <th class="serial">S.NO</th>
                        <th class="product">Product Description</th>
                        <th class="quantity">Quantity</th>
                        <th class="rate">Rate</th>
                        <th class="amount">Amount</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($sale->items as $index => $item)
                    <tr>
                        <td class="serial">
                            {{ $index + 1 }}
                        </td>

                        <td class="product">
                            {{ $item->product->name }}
                        </td>

                        <td class="quantity">
                            {{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }}
                            {{ $item->unit }}
                        </td>

                        <td class="rate">
                            Rs. {{ number_format($item->unit_price, 2) }}
                        </td>

                        <td class="amount">
                            Rs. {{ number_format($item->total, 2) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>

            </table>

        </div>

        <!-- SIGNATURE AND TOTALS -->
        <div class="bottom-section">

            <div class="signature-area">
                <div class="signature-title">
                    Signature:
                </div>

                <div class="signature-line"></div>
            </div>

            <div class="totals-area">

                <table class="totals">

                    <tr>
                        <td>Total Items:</td>
                        <td>{{ $sale->items->count() }}</td>
                    </tr>

                    <tr>
                        <td>Total Quantity:</td>
                        <td>
                            {{ rtrim(rtrim(number_format($sale->items->sum('quantity'), 2, '.', ''), '0'), '.') }}
                        </td>
                    </tr>

                    <tr>
                        <td>Total Bill:</td>
                        <td>
                            Rs. {{ number_format($sale->sub_total ?? $sale->total_amount, 2) }}
                        </td>
                    </tr>

                    @if(($sale->discount ?? 0) > 0)
                    <tr>
                        <td>Discount:</td>
                        <td>
                            Rs. {{ number_format($sale->discount, 2) }}
                        </td>
                    </tr>
                    @endif

                    <tr>
                        <td>Payment:</td>
                        <td>
                            Rs. {{ number_format($sale->paid_amount, 2) }}
                        </td>
                    </tr>

                    <tr>
                        <td>Due:</td>
                        <td>
                            Rs. {{ number_format($sale->due_amount, 2) }}
                        </td>
                    </tr>

                    <tr class="grand-total">
                        <td>TOTAL BILL:</td>
                        <td>
                            Rs. {{ number_format($sale->total_amount, 2) }}
                        </td>
                    </tr>

                </table>

            </div>

        </div>

        <div class="footer">
            Thank You For Your Business! | {{ $brand['full_name'] }}
            @if($brand['phone']) · {{ $brand['phone'] }} @endif
            @if($brand['email']) · {{ $brand['email'] }} @endif
        </div>

    </div>

    <script>
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 500);
        });

        window.addEventListener('afterprint', function() {
            window.location.href = "{{ route('sales.create') }}";
        });
    </script>

</body>

</html>