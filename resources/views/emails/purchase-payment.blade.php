@php
    $brand = \App\Models\SiteSetting::brandContext($payment->tenant_id ?? ($payment->purchase->tenant_id ?? null));
    $contactLine = collect([$brand['address'], $brand['phone'], $brand['email']])->filter()->implode(' · ');
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; color: #1a1a1a; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .header { background: linear-gradient(135deg, #E5C7A3 0%, #C59B6D 50%, #8B5E34 100%); padding: 30px; text-align: center; color: #1a1a1a; }
        .header h1 { margin: 0; font-size: 24px; font-weight: 900; letter-spacing: 1px; }
        .header p { margin: 6px 0 0; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; }
        .body { padding: 30px; }
        .greeting { font-size: 16px; font-weight: 700; margin-bottom: 20px; }
        .info-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .info-table td { padding: 10px 0; border-bottom: 1px solid #eee; font-size: 14px; }
        .info-table td:first-child { color: #8B5E34; font-weight: 700; width: 40%; }
        .info-table td:last-child { text-align: right; font-weight: 900; color: #1a1a1a; }
        .amount-box { background: linear-gradient(135deg, #faf6f0, #f0e8dc); border-left: 4px solid #C59B6D; padding: 20px; border-radius: 8px; margin: 25px 0; text-align: center; }
        .amount-box .label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #8B5E34; }
        .amount-box .value { font-size: 32px; font-weight: 900; color: #1a1a1a; margin-top: 5px; }
        .footer { background: #faf6f0; padding: 20px; text-align: center; font-size: 12px; color: #666; }
        .badge { display: inline-block; background: #10b981; color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ $brand['upper_name'] }}</h1>
            <p>Payment Receipt</p>
        </div>

        <div class="body">
            <div class="greeting">Dear {{ $payment->supplier->name }},</div>

            <p style="font-size: 14px; line-height: 1.6; color: #555;">
                This is a confirmation that we have processed a payment against purchase <strong>{{ $payment->purchase->purchase_no }}</strong>.
            </p>

            <div class="amount-box">
                <div class="label">Amount Paid</div>
                <div class="value">Rs. {{ number_format($payment->amount, 2) }}</div>
            </div>

            <table class="info-table">
                <tr><td>Purchase No</td><td>{{ $payment->purchase->purchase_no }}</td></tr>
                @if($payment->purchase->supplier_invoice_no)
                <tr><td>Invoice No</td><td>{{ $payment->purchase->supplier_invoice_no }}</td></tr>
                @endif
                <tr><td>Items</td><td style="font-size: 12px;">{{ $payment->purchase->items_summary }}</td></tr>
                <tr><td>Payment Date</td><td>{{ $payment->paid_at->format('d M Y, h:i A') }}</td></tr>
                <tr><td>Payment Method</td><td>{{ strtoupper($payment->payment_method) }}</td></tr>
                @if($payment->reference_no)
                <tr><td>Reference</td><td>{{ $payment->reference_no }}</td></tr>
                @endif
                <tr><td>Purchase Total</td><td>Rs. {{ number_format($payment->purchase->total_amount, 2) }}</td></tr>
                <tr><td>Total Paid So Far</td><td>Rs. {{ number_format($payment->purchase->paid_amount, 2) }}</td></tr>
                <tr><td>Remaining Balance</td><td style="color: {{ $payment->purchase->due_amount > 0 ? '#dc2626' : '#10b981' }};">Rs. {{ number_format($payment->purchase->due_amount, 2) }}</td></tr>
            </table>

            @if($payment->notes)
            <div style="background: #faf6f0; border-left: 3px solid #C59B6D; padding: 12px 16px; margin-top: 20px; border-radius: 6px;">
                <div style="font-size: 11px; font-weight: 900; color: #8B5E34; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">Notes</div>
                <div style="font-size: 13px; color: #555;">{{ $payment->notes }}</div>
            </div>
            @endif

            <div style="text-align: center; margin-top: 25px;">
                <span class="badge">✓ Payment Recorded</span>
            </div>
        </div>

        <div class="footer">
            <p style="margin: 0; font-weight: 900; color: #8B5E34;">{{ $brand['full_name'] }}</p>
            <p style="margin: 4px 0 0;">{{ $brand['tagline'] }}</p>
            @if($contactLine)
                <p style="margin: 4px 0 0; font-size: 11px; color: #555;">{{ $contactLine }}</p>
            @endif
            <p style="margin: 4px 0 0; font-size: 10px;">This is a system-generated email.</p>
        </div>
    </div>
</body>
</html>