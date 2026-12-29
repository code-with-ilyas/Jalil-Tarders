<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pending Dues (Baqaya Udhar) · {{ now()->format('d M Y') }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm 14mm 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 15px; color: #0f172a; margin: 0; padding: 24px;
            background: #f1f5f9;
        }
        .sheet {
            max-width: 820px; margin: 0 auto; background: #fff;
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 10px 30px rgba(10, 37, 64, .14);
        }
        .no-print {
            max-width: 820px; margin: 0 auto 14px;
            display: flex; justify-content: space-between; gap: 10px;
        }
        .no-print a, .no-print button {
            background: #0A2540; color: #fff; border: 0; padding: 11px 20px;
            font-weight: 800; border-radius: 10px; cursor: pointer; font-size: 14px;
            text-decoration: none; display: inline-block;
        }
        .no-print a.btn-back { background: #fff; color: #0A2540; border: 2px solid #0A2540; }
        .header {
            background: #0A2540; color: #fff; text-align: center;
            padding: 26px 20px 22px;
        }
        .company { font-size: 32px; font-weight: 900; letter-spacing: .3px; line-height: 1.15; }
        .report-title {
            font-size: 21px; font-weight: 900; text-transform: uppercase;
            letter-spacing: 1.5px; margin-top: 8px; color: #7dd3fc;
        }
        .report-meta { font-size: 14px; margin-top: 10px; color: #e2e8f0; }
        .report-meta b { color: #fff; }
        .content { padding: 22px 24px 26px; }
        .kpi-band { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin: 0 -10px 18px; }
        .kpi {
            width: 50%; padding: 16px 12px; text-align: center;
            border: 2px solid #dbeafe; border-radius: 14px; background: #eff6ff;
        }
        .kpi.red { border-color: #fecdd3; background: #fff1f2; }
        .kpi .label { font-size: 13px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; color: #475569; }
        .kpi .value { font-size: 28px; font-weight: 900; margin-top: 6px; color: #0A2540; }
        .kpi.red .value { color: #be123c; }
        table.data { width: 100%; border-collapse: collapse; font-size: 15px; }
        table.data thead tr { background: #0A2540; color: #fff; }
        table.data th {
            padding: 12px 12px; text-align: left; font-size: 13px; font-weight: 900;
            text-transform: uppercase; letter-spacing: .8px;
        }
        table.data th:first-child { border-radius: 10px 0 0 0; }
        table.data th:last-child { border-radius: 0 10px 0 0; }
        table.data td { padding: 11px 12px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        table.data tbody tr:nth-child(even) td { background: #f8fafc; }
        table.data td.name { font-weight: 800; color: #0A2540; font-size: 16px; }
        table.data th.num, table.data td.num { text-align: right; }
        table.data td.num { font-weight: 900; color: #be123c; font-size: 16px; white-space: nowrap; }
        table.data tfoot td {
            font-weight: 900; font-size: 17px; background: #0A2540; color: #fff;
            padding: 14px 12px;
        }
        table.data tfoot td.num { color: #fff; font-size: 19px; }
        .empty { text-align: center; padding: 28px 12px; font-size: 16px; font-weight: 700; color: #64748b; }
        .footer-note { text-align: center; margin-top: 18px; font-size: 13px; color: #64748b; font-weight: 700; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; background: #fff; }
            .sheet { max-width: none; box-shadow: none; border-radius: 0; }
            .header, .kpi, table.data thead tr, table.data tfoot td {
                -webkit-print-color-adjust: exact; print-color-adjust: exact;
            }
            table.data thead { display: table-header-group; }
            table.data tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
@php $rBrand = \App\Models\SiteSetting::brandContext(); @endphp

<div class="no-print">
    <a href="{{ route('baqaya.index', array_filter(['search' => $search])) }}" class="btn-back">&larr; Back to Baqaya Udhar</a>
    <button type="button" onclick="window.print()">Print A4</button>
</div>

<div class="sheet">
    <div class="header">
        <div class="company">{{ $rBrand['name'] ?? config('app.name', 'Jalil Traders') }}</div>
        <div class="report-title">Pending Dues (Baqaya Udhar)</div>
        <div class="report-meta">
            <b>Date:</b> {{ now()->format('d M Y') }}
            @if($search !== '')
                &nbsp;|&nbsp; <b>Search:</b> {{ $search }}
            @endif
        </div>
    </div>

    <div class="content">
        <table class="kpi-band">
            <tr>
                <td class="kpi">
                    <div class="label">Pending Customers</div>
                    <div class="value">{{ $customers->count() }}</div>
                </td>
                <td class="kpi red">
                    <div class="label">Total Pending Dues</div>
                    <div class="value">PKR {{ number_format($totalPending, 0) }}</div>
                </td>
            </tr>
        </table>

        <table class="data">
            <thead>
                <tr>
                    <th style="width:64px;">S.No</th>
                    <th>Customer Name</th>
                    <th style="width:170px;">Phone</th>
                    <th class="num" style="width:190px;">Pending Amount (PKR)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="name">{{ $customer->name }}</td>
                        <td>{{ $customer->phone ?? '—' }}</td>
                        <td class="num">{{ number_format((float) ($customer->sales_sum_due_amount ?? 0), 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No pending dues.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3">Total Pending Dues</td>
                    <td class="num">{{ number_format($totalPending, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-note">Generated: {{ now()->format('d M Y h:i A') }}</div>
    </div>
</div>

@php $baqayaUrl = route('baqaya.index', array_filter(['search' => $search])); @endphp
<script>
    // Direct print: page khulte hi print dialog aye, new tab nahi.
    // Print ho jaye ya cancel, us ke baad khud Baqaya Udhar page par wapas.
    var baqayaUrl = @json($baqayaUrl);
    var printDone = false;

    function backToBaqaya() {
        if (printDone) return;
        printDone = true;
        window.location.href = baqayaUrl;
    }

    window.addEventListener('afterprint', function () {
        setTimeout(backToBaqaya, 300);
    });

    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 350);
    });
</script>
</body>
</html>
