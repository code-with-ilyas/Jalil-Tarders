@php
    $brand = \App\Models\SiteSetting::brandContext($supplier->tenant_id ?? null);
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
            <div class="greeting">Dear {{ $supplier->name }},</div>

            <p style="font-size: 14px; line-height: 1.6; color: #555;">
                This confirms our payment against purchase <strong>{{ $supplier->purchase_no ?? 'N/A' }}</strong>. Details below.
            </p>

            <div class="amount-box">
                <div class="label">Amount Paid</div>
                <div class="value">Rs. {{ number_format($supplier->paid_amount, 2) }}</div>
            </div>

            <table class="info-table">
                <tr><td>Purchase No</td><td>{{ $supplier->purchase_no ?? '—' }}</td></tr>
                @if($supplier->supplier_invoice_no)
                <tr><td>Invoice No</td><td>{{ $supplier->supplier_invoice_no }}</td></tr>
                @endif
                <tr><td>Purchase Date</td><td>{{ $supplier->purchase_date?->format('d M Y') ?? '—' }}</td></tr>
                <tr><td>Payment Method</td><td>{{ strtoupper($supplier->payment_method ?? '—') }}</td></tr>
                @if($supplier->payment_reference)
                <tr><td>Reference</td><td>{{ $supplier->payment_reference }}</td></tr>
                @endif
                <tr><td>Purchase Total</td><td>Rs. {{ number_format($supplier->total_amount, 2) }}</td></tr>
                <tr><td>Remaining Balance</td><td style="color: {{ $supplier->due_amount > 0 ? '#dc2626' : '#10b981' }};">Rs. {{ number_format($supplier->due_amount, 2) }}</td></tr>
            </table>

            @if($supplier->items_description)
            <div style="background: #faf6f0; border-left: 3px solid #C59B6D; padding: 12px 16px; margin-top: 20px; border-radius: 6px;">
                <div style="font-size: 11px; font-weight: 900; color: #8B5E34; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">Items</div>
                <div style="font-size: 13px; color: #555;">{{ $supplier->items_description }}</div>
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
        </div>
    </div>
</body>
</html>