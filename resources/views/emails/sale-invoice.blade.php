@php
    $brand = \App\Models\SiteSetting::brandContext($sale->tenant_id ?? null);
    $contactLine = collect([$brand['address'], $brand['phone'], $brand['email']])->filter()->implode(' | ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $sale->invoice_no }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f5f5f5; font-family: Arial, Helvetica, sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f5f5f5; padding: 24px 12px;">
        <tr>
            <td align="center">

                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 600px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">

                    {{-- ═══════════ HEADER ═══════════ --}}
                    <tr>
                        <td style="background-color: #8B5E34; padding: 32px 20px 24px 20px; text-align: center;">

                            {{-- CIRCULAR LOGO --}}
                            @if($brand['logo_url'])
                                <img src="{{ $brand['logo_url'] }}"
                                     alt="{{ $brand['full_name'] }}"
                                     width="90" height="90"
                                     style="display: block; margin: 0 auto 14px auto; width: 90px; height: 90px; border-radius: 50%; -webkit-border-radius: 50%; -moz-border-radius: 50%; border: 3px solid rgba(255,255,255,0.6); background-color: #ffffff; object-fit: cover; padding: 3px; box-sizing: border-box;">
                            @endif

                            <h1 style="color: #ffffff; font-size: 26px; font-weight: 900; margin: 0; letter-spacing: 1.5px;">
                                {{ $brand['upper_name'] }}
                            </h1>
                            <p style="color: rgba(255,255,255,0.9); font-size: 11px; font-weight: 700; margin: 6px 0 0 0; letter-spacing: 3px; text-transform: uppercase;">
                                {{ $brand['tagline'] }}
                            </p>
                        </td>
                    </tr>

                    {{-- DOC TITLE --}}
                    <tr>
                        <td style="background-color: #1a1a1a; padding: 14px 20px; text-align: center;">
                            <p style="color: #E5C7A3; font-size: 13px; font-weight: 900; margin: 0; letter-spacing: 3px; text-transform: uppercase;">
                                Sales Invoice
                            </p>
                        </td>
                    </tr>

                    {{-- GREETING --}}
                    <tr>
                        <td style="padding: 28px 32px 8px 32px;">
                            <p style="font-size: 15px; font-weight: 700; color: #1a1a1a; margin: 0 0 10px 0;">
                                Assalam-o-Alaikum <span style="color: #8B5E34;">{{ $sale->customer->name ?? 'Customer' }}</span>,
                            </p>
                            <p style="font-size: 13px; color: #666; margin: 0;">
                                Aapki invoice ki details neeche di gayi hain. Shukriya!
                            </p>
                        </td>
                    </tr>

                    {{-- INFO --}}
                    <tr>
                        <td style="padding: 20px 32px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #faf6f0; border-radius: 8px; border: 1px solid #e8dcc8;">
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="padding: 4px 0; font-size: 12px; color: #666; font-weight: 600;">Invoice No:</td>
                                                <td style="padding: 4px 0; font-size: 12px; font-weight: 900; text-align: right; color: #1a1a1a; font-family: monospace;">
                                                    {{ $sale->invoice_no }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 4px 0; font-size: 12px; color: #666; font-weight: 600;">Date:</td>
                                                <td style="padding: 4px 0; font-size: 12px; font-weight: 700; text-align: right; color: #1a1a1a;">
                                                    {{ $sale->created_at->format('d M, Y h:i A') }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 4px 0; font-size: 12px; color: #666; font-weight: 600;">Location:</td>
                                                <td style="padding: 4px 0; font-size: 12px; font-weight: 700; text-align: right; color: #1a1a1a;">
                                                    {{ $sale->location->name ?? '—' }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 4px 0; font-size: 12px; color: #666; font-weight: 600;">Type:</td>
                                                <td style="padding: 4px 0; font-size: 12px; font-weight: 900; text-align: right; text-transform: uppercase; color: #8B5E34;">
                                                    {{ $sale->type }}
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- ITEMS --}}
                    <tr>
                        <td style="padding: 8px 32px 12px 32px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
                                <thead>
                                    <tr style="background-color: #e8dcc8;">
                                        <th style="padding: 12px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: left;">Item</th>
                                        <th style="padding: 12px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: center;">Qty</th>
                                        <th style="padding: 12px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: right;">Rate</th>
                                        <th style="padding: 12px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: right;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sale->items as $item)
                                    <tr>
                                        <td style="padding: 10px 8px; font-size: 12px; color: #1a1a1a; border-bottom: 1px solid #e8dcc8; font-weight: 700;">
                                            {{ $item->product->name }}
                                        </td>
                                        <td style="padding: 10px 8px; font-size: 12px; color: #1a1a1a; border-bottom: 1px solid #e8dcc8; text-align: center; font-weight: 700;">
                                            {{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }} {{ $item->unit }}
                                        </td>
                                        <td style="padding: 10px 8px; font-size: 12px; color: #666; border-bottom: 1px solid #e8dcc8; text-align: right;">
                                            {{ number_format($item->unit_price, 2) }}
                                        </td>
                                        <td style="padding: 10px 8px; font-size: 12px; color: #8B5E34; border-bottom: 1px solid #e8dcc8; text-align: right; font-weight: 900;">
                                            {{ number_format($item->total, 2) }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>

                    {{-- TOTALS --}}
                    <tr>
                        <td style="padding: 12px 32px 24px 32px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #faf6f0; border-radius: 8px; border: 1px solid #e8dcc8;">
                                <tr>
                                    <td style="padding: 16px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="padding: 4px 0; font-size: 12px; color: #666; font-weight: 600;">Sub Total:</td>
                                                <td style="padding: 4px 0; font-size: 12px; text-align: right; font-weight: 700; color: #1a1a1a;">
                                                    Rs. {{ number_format($sale->sub_total ?? $sale->total_amount, 2) }}
                                                </td>
                                            </tr>
                                            @if(($sale->discount ?? 0) > 0)
                                            <tr>
                                                <td style="padding: 4px 0; font-size: 12px; color: #666; font-weight: 600;">Discount:</td>
                                                <td style="padding: 4px 0; font-size: 12px; text-align: right; font-weight: 700; color: #dc2626;">
                                                    - Rs. {{ number_format($sale->discount, 2) }}
                                                </td>
                                            </tr>
                                            @endif
                                            <tr>
                                                <td style="padding: 10px 0 6px 0; border-top: 2px solid #8B5E34; font-size: 14px; font-weight: 900; color: #1a1a1a;">
                                                    TOTAL:
                                                </td>
                                                <td style="padding: 10px 0 6px 0; border-top: 2px solid #8B5E34; font-size: 20px; text-align: right; font-weight: 900; color: #8B5E34;">
                                                    Rs. {{ number_format($sale->total_amount, 2) }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 4px 0; font-size: 12px; color: #666; font-weight: 600;">Paid:</td>
                                                <td style="padding: 4px 0; font-size: 12px; text-align: right; font-weight: 700; color: #8B5E34;">
                                                    Rs. {{ number_format($sale->paid_amount, 2) }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 13px; font-weight: 900; color: {{ $sale->due_amount > 0 ? '#dc2626' : '#8B5E34' }};">Due:</td>
                                                <td style="padding: 6px 0; font-size: 13px; text-align: right; font-weight: 900; color: {{ $sale->due_amount > 0 ? '#dc2626' : '#8B5E34' }};">
                                                    Rs. {{ number_format($sale->due_amount, 2) }}
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- FOOTER --}}
                    <tr>
                        <td style="background-color: #1a1a1a; padding: 28px 20px; text-align: center;">
                            <p style="color: #E5C7A3; font-size: 14px; font-weight: 900; margin: 0 0 8px 0;">
                                Thank you for your business!
                            </p>
                            <p style="color: #999; font-size: 11px; margin: 0 0 12px 0;">
                                Powered by <strong style="color: #C59B6D;">{{ $brand['full_name'] }}</strong>
                            </p>
                            @if($contactLine)
                            <p style="color: #999; font-size: 10px; margin: 0; border-top: 1px solid #333; padding-top: 12px;">
                                {{ $contactLine }}
                            </p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>