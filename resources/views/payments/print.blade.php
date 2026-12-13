@php $brand = \App\Models\SiteSetting::brandContext($payment->tenant_id ?? null); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt #PAY-{{ $payment->id }} — {{ $brand['full_name'] }}</title>
    <style>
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
            line-height: 1.4;
            font-weight: 700;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: 900; }

        .logo-wrap { text-align: center; margin-bottom: 4px; }
        .logo {
            display: inline-block;
            width: 16mm;
            height: 16mm;
            border-radius: 6px;
            object-fit: cover;
            border: 1.5px solid #000;
            background: #fff;
        }

        .shop-name {
            text-align: center;
            font-size: 16px;
            font-weight: 900;
            letter-spacing: 1px;
        }

        .shop-tagline {
            text-align: center;
            font-size: 9px;
            letter-spacing: 1.5px;
        }

        .doc-title {
            text-align: center;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: 1px;
            margin: 6px 0;
            padding: 3px 0;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
        }

        .dashed {
            border: 0;
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        td { padding: 2px 0; vertical-align: top; }

        .highlight-box {
            border: 1.5px solid #000;
            padding: 5px 6px;
            margin: 6px 0;
        }

        .no-print {
            margin-top: 14px;
            display: flex;
            gap: 8px;
        }

        .btn {
            flex: 1;
            padding: 8px 10px;
            border-radius: 6px;
            font-family: system-ui, sans-serif;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            border: none;
        }

        .btn-print { background: #0A2540; color: #fff; }
        .btn-back { background: #e2e8f0; color: #0A2540; }

        @media print {
            .no-print { display: none !important; }
            body { padding: 3mm 3mm; }
        }
    </style>
</head>
<body>

    @if($brand['logo_url'])
    <div class="logo-wrap">
        <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['full_name'] }}" class="logo" onerror="this.style.display='none';">
    </div>
    @endif

    <div class="shop-name">{{ $brand['upper_name'] }}</div>
    <div class="shop-tagline">{{ $brand['upper_tagline'] }}</div>
    @if($brand['phone'] || $brand['address'])
        <div style="text-align:center;font-size:9px;margin-bottom:3px;">{{ collect([$brand['phone'], $brand['address']])->filter()->implode(' | ') }}</div>
    @endif
    <div class="doc-title">PAYMENT RECEIPT / وصولی رسید</div>

    <table>
        <tr>
            <td>Receipt No:</td>
            <td class="text-right bold">#PAY-{{ str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT) }}</td>
        </tr>
        <tr>
            <td>Date:</td>
            <td class="text-right">{{ $payment->created_at->format('d M Y, h:i A') }}</td>
        </tr>
        <tr>
            <td>Customer:</td>
            <td class="text-right bold">{{ $payment->customer->name ?? 'Walk-in' }}</td>
        </tr>
        @if($payment->customer?->phone)
        <tr>
            <td>Phone:</td>
            <td class="text-right">{{ $payment->customer->phone }}</td>
        </tr>
        @endif
        <tr>
            <td>Method:</td>
            <td class="text-right bold">{{ strtoupper($payment->payment_method) }}</td>
        </tr>
        <tr>
            <td>Received By:</td>
            <td class="text-right bold">{{ $payment->receivedByName() ?? ($payment->creator->name ?? 'Staff') }}</td>
        </tr>
        @if($payment->reference_no)
        <tr>
            <td>Ref #:</td>
            <td class="text-right">{{ $payment->reference_no }}</td>
        </tr>
        @endif
    </table>

    <hr class="dashed">

    <div class="highlight-box">
        <table>
            <tr>
                <td>Previous Total Due:</td>
                <td class="text-right">Rs. {{ number_format($previousDue, 2) }}</td>
            </tr>
            <tr>
                <td class="bold" style="font-size: 13px; padding-top: 3px;">AMOUNT RECEIVED:</td>
                <td class="text-right bold" style="font-size: 13px; padding-top: 3px;">Rs. {{ number_format($payment->amount, 2) }}</td>
            </tr>
            <tr>
                <td style="padding-top: 3px; border-top: 1px dashed #000;" class="bold">Remaining Baqaya:</td>
                <td class="text-right bold" style="padding-top: 3px; border-top: 1px dashed #000;">Rs. {{ number_format($remainingDue, 2) }}</td>
            </tr>
        </table>
    </div>

    @if($payment->notes)
        <div style="font-size: 10px; margin-bottom: 6px;">
            <span class="bold">Notes:</span> {{ $payment->notes }}
        </div>
    @endif

    <hr class="dashed">
    <div class="text-center" style="font-size: 10px;">
        Thank you for your payment!<br>
        Powered by {{ $brand['full_name'] }}@if($brand['email'])<br>{{ $brand['email'] }}@endif
    </div>

    <script src="{{ asset('js/thermal-printer.js') }}?v=1"></script>
    <div class="no-print">
        <a href="{{ route('payments.index') }}" class="btn btn-back">← Back</a>
        <button type="button" onclick="btPrintPaymentReceipt()" class="btn" style="background:#0A2540;color:#fff;">BT Print</button>
        <button type="button" onclick="window.print()" class="btn btn-print">Print Receipt</button>
    </div>

    @php
        $btPayPayload = [
            'kind'         => 'payment',
            'brand_name'   => $brand['upper_name'],
            'tagline'      => $brand['tagline'],
            'brand_phone'  => $brand['phone'] ?: '',
            'powered_by'   => $brand['full_name'],
            'invoice_no'   => $payment->reference_no ?: ('PAY-' . $payment->id),
            'date'         => $payment->created_at->format('d/m/Y h:i A'),
            'driver'       => $payment->receivedByName() ?? auth()->user()?->name,
            'customer'     => $payment->customer->name ?? 'Customer',
            'phone'        => $payment->customer->phone ?? '',
            'method'       => $payment->payment_method ?: 'cash',
            'previous_due' => (float) $previousDue,
            'paid'         => (float) $payment->amount,
            'total'        => (float) $payment->amount,
            'due'          => (float) $remainingDue,
            'notes'        => $payment->notes ?? '',
        ];
    @endphp
    <script>
        function btPrintPaymentReceipt() {
            const payload = @json($btPayPayload);
            if (window.JTThermalPrinter && window.JTThermalPrinter.getMode() !== 'browser') {
                window.JTThermalPrinter.printReceipt(payload, () => window.print());
            } else {
                window.print();
            }
        }
        (function () {
            var redirectUrl = @json($backUrl ?? route('payments.index'));
            var redirected = false;

            function goToIndex() {
                if (redirected) return;
                redirected = true;
                window.location.replace(redirectUrl);
            }

            window.addEventListener('afterprint', goToIndex);

            window.addEventListener('load', function () {
                setTimeout(function () {
                    if (window.JTThermalPrinter && window.JTThermalPrinter.getMode() === 'rawbt') {
                        window.JTThermalPrinter.printReceipt(@json($btPayPayload), () => window.print());
                        setTimeout(goToIndex, 1300);
                        return;
                    }
                    window.print();
                    setTimeout(goToIndex, 1000);
                }, 250);
            });
        })();
    </script>
</body>
</html>
