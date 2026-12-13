@php
    $brand = \App\Models\SiteSetting::brandContext($tenantId ?? null);
    $contactLine = collect([$brand['address'], $brand['phone'], $brand['email']])->filter()->implode(' | ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Report — {{ $dateLabel ?? now()->format('d M, Y') }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f5f5f5; font-family: Arial, Helvetica, sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f5f5f5; padding: 24px 12px;">
        <tr>
            <td align="center">

                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 620px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">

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
                                Daily Performance Report
                            </p>
                        </td>
                    </tr>

                    {{-- DATE BADGE --}}
                    <tr>
                        <td style="padding: 20px 32px 10px 32px; text-align: center;">
                            <p style="display: inline-block; background-color: #faf6f0; border: 1px solid #e8dcc8; color: #8B5E34; padding: 8px 18px; border-radius: 99px; font-size: 12px; font-weight: 800; margin: 0;">
                                📅 {{ $dateLabel ?? now()->format('d M, Y') }} &nbsp;·&nbsp; 🕒 Sent at {{ now()->format('h:i A') }}
                            </p>
                        </td>
                    </tr>

                    {{-- GREETING --}}
                    <tr>
                        <td style="padding: 12px 32px 4px 32px;">
                            <p style="font-size: 14px; font-weight: 700; color: #1a1a1a; margin: 0;">
                                Assalam-o-Alaikum,
                            </p>
                            <p style="font-size: 12px; color: #666; margin: 6px 0 0 0;">
                                Aaj ki sales ka complete report neeche diya gaya hai.
                            </p>
                        </td>
                    </tr>

                    {{-- ═══════════ KPI CARDS ═══════════ --}}
                    <tr>
                        <td style="padding: 20px 32px 8px 32px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    {{-- Card 1: Total Sales --}}
                                    <td width="50%" style="padding-right: 6px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #faf6f0; border-radius: 10px; border: 1px solid #e8dcc8;">
                                            <tr>
                                                <td style="padding: 16px;">
                                                    <div style="font-size: 10px; font-weight: 800; color: #8B5E34; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">
                                                        Total Sales
                                                    </div>
                                                    <div style="font-size: 22px; font-weight: 900; color: #8B5E34;">
                                                        Rs. {{ number_format($totalSales ?? 0, 0) }}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>

                                    {{-- Card 2: Cash Collected --}}
                                    <td width="50%" style="padding-left: 6px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #faf6f0; border-radius: 10px; border: 1px solid #e8dcc8;">
                                            <tr>
                                                <td style="padding: 16px;">
                                                    <div style="font-size: 10px; font-weight: 800; color: #5c3d1e; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">
                                                        Cash Collected
                                                    </div>
                                                    <div style="font-size: 22px; font-weight: 900; color: #5c3d1e;">
                                                        Rs. {{ number_format(($totalPaid ?? 0) + ($totalPaymentsReceived ?? 0), 0) }}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>

                                <tr><td colspan="2" style="height: 12px; line-height: 12px; font-size: 1px;">&nbsp;</td></tr>

                                <tr>
                                    {{-- Card 3: New Udhaar --}}
                                    <td width="50%" style="padding-right: 6px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #fef3c7; border-radius: 10px; border: 1px solid #fde68a;">
                                            <tr>
                                                <td style="padding: 16px;">
                                                    <div style="font-size: 10px; font-weight: 800; color: #92400e; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">
                                                        New Udhaar
                                                    </div>
                                                    <div style="font-size: 22px; font-weight: 900; color: #92400e;">
                                                        Rs. {{ number_format($totalDue ?? 0, 0) }}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>

                                    {{-- Card 4: Total Invoices --}}
                                    <td width="50%" style="padding-left: 6px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #faf6f0; border-radius: 10px; border: 1px solid #e8dcc8;">
                                            <tr>
                                                <td style="padding: 16px;">
                                                    <div style="font-size: 10px; font-weight: 800; color: #8B5E34; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">
                                                        Total Invoices
                                                    </div>
                                                    <div style="font-size: 22px; font-weight: 900; color: #8B5E34;">
                                                        {{ $totalInvoices ?? 0 }}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- ═══════════ OUTSTANDING HIGHLIGHT ═══════════ --}}
                    <tr>
                        <td style="padding: 16px 32px 8px 32px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #fef2f2; border-radius: 10px; border-left: 4px solid #dc2626; border-top: 1px solid #fecaca; border-right: 1px solid #fecaca; border-bottom: 1px solid #fecaca;">
                                <tr>
                                    <td style="padding: 16px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="font-size: 11px; font-weight: 800; color: #991b1b; text-transform: uppercase; letter-spacing: 0.5px;">
                                                    ⚠️ Overall Outstanding Baqaya
                                                </td>
                                                <td style="text-align: right; font-size: 22px; font-weight: 900; color: #dc2626;">
                                                    Rs. {{ number_format($overallDue ?? 0, 0) }}
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- RETURNS NOTICE --}}
                    @if(($returnCount ?? 0) > 0)
                    <tr>
                        <td style="padding: 8px 32px;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #fef2f2; border-radius: 8px; border: 1px solid #fecaca;">
                                <tr>
                                    <td style="padding: 12px; text-align: center; font-size: 12px; color: #dc2626; font-weight: 700;">
                                        Aaj {{ $returnCount }} bills return hue hain, total value Rs. {{ number_format($totalReturns ?? 0, 2) }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @endif

                    {{-- ═══════════ USER PERFORMANCE ═══════════ --}}
                    @if(($userSales ?? collect())->count() > 0)
                    <tr>
                        <td style="padding: 24px 32px 8px 32px;">
                            <div style="font-size: 12px; font-weight: 900; color: #8B5E34; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 2px solid #8B5E34;">
                                User Performance
                            </div>
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
                                <thead>
                                    <tr style="background-color: #e8dcc8;">
                                        <th style="padding: 10px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: left;">User</th>
                                        <th style="padding: 10px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: center;">Role</th>
                                        <th style="padding: 10px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: center;">Bills</th>
                                        <th style="padding: 10px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: right;">Sales (Rs)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($userSales as $us)
                                    <tr>
                                        <td style="padding: 10px 8px; font-size: 12px; color: #1a1a1a; border-bottom: 1px solid #e8dcc8; font-weight: 700;">
                                            {{ $us['name'] }}
                                        </td>
                                        <td style="padding: 10px 8px; font-size: 11px; color: #8B5E34; border-bottom: 1px solid #e8dcc8; text-align: center; font-weight: 800; text-transform: uppercase;">
                                            {{ $us['role'] }}
                                        </td>
                                        <td style="padding: 10px 8px; font-size: 12px; color: #1a1a1a; border-bottom: 1px solid #e8dcc8; text-align: center; font-weight: 700;">
                                            {{ $us['invoice_count'] }}
                                        </td>
                                        <td style="padding: 10px 8px; font-size: 12px; border-bottom: 1px solid #e8dcc8; text-align: right; font-weight: 900; color: {{ $us['total_sales'] > 0 ? '#8B5E34' : '#999' }};">
                                            {{ number_format($us['total_sales'], 0) }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    @endif

                    {{-- ═══════════ TOP PRODUCTS ═══════════ --}}
                    @if(($topProducts ?? collect())->count() > 0)
                    <tr>
                        <td style="padding: 24px 32px 8px 32px;">
                            <div style="font-size: 12px; font-weight: 900; color: #8B5E34; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 2px solid #8B5E34;">
                                Top Selling Products
                            </div>
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
                                <thead>
                                    <tr style="background-color: #e8dcc8;">
                                        <th style="padding: 10px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: left;">Product</th>
                                        <th style="padding: 10px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: center;">Qty</th>
                                        <th style="padding: 10px 8px; font-size: 10px; font-weight: 900; text-transform: uppercase; color: #5c3d1e; border-bottom: 2px solid #8B5E34; text-align: right;">Revenue (Rs)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($topProducts as $p)
                                    <tr>
                                        <td style="padding: 10px 8px; font-size: 12px; color: #1a1a1a; border-bottom: 1px solid #e8dcc8; font-weight: 700;">
                                            {{ $p->product->name ?? 'Unknown' }}
                                        </td>
                                        <td style="padding: 10px 8px; font-size: 12px; color: #1a1a1a; border-bottom: 1px solid #e8dcc8; text-align: center; font-weight: 700;">
                                            {{ number_format($p->qty, 2) }}
                                        </td>
                                        <td style="padding: 10px 8px; font-size: 12px; border-bottom: 1px solid #e8dcc8; text-align: right; font-weight: 900; color: #8B5E34;">
                                            {{ number_format($p->revenue, 0) }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    @endif

                    {{-- Spacer before footer --}}
                    <tr><td style="height: 20px;">&nbsp;</td></tr>

                    {{-- ═══════════ FOOTER ═══════════ --}}
                    <tr>
                        <td style="background-color: #1a1a1a; padding: 28px 20px; text-align: center;">
                            <p style="color: #E5C7A3; font-size: 14px; font-weight: 900; margin: 0 0 8px 0;">
                                {{ $brand['full_name'] }} — Daily Report
                            </p>
                            <p style="color: #999; font-size: 11px; margin: 0 0 12px 0;">
                                Automatically generated on {{ now()->format('d M, Y \a\t h:i A') }}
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