<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Pending Dues (Baqaya Udhar) · {{ now()->format('d M Y') }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm 16mm 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5px; color: #000; margin: 0; padding: 12px;
        }
        .no-print { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 10px; }
        .no-print a,
        .no-print button {
            background: #0A2540; color: #fff; border: 0; padding: 7px 14px;
            font-weight: 700; border-radius: 6px; cursor: pointer; font-size: 11px;
            text-decoration: none; display: inline-block;
        }
        .no-print a.btn-back { background: #64748b; }
        .header { text-align: center; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 14px; }
        .company { font-size: 20px; font-weight: 900; color: #000; }
        .report-title { font-size: 14px; font-weight: 900; text-transform: uppercase; margin-top: 6px; }
        .report-meta { font-size: 9.5px; margin-top: 3px; }
        .kpi-band { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin-bottom: 12px; }
        .kpi { padding: 7px 6px; text-align: center; border: 1px solid #000; background: #f3f3f3; }
        .kpi .label { font-size: 7.5px; font-weight: 900; text-transform: uppercase; }
        .kpi .value { font-size: 12.5px; font-weight: 900; margin-top: 3px; }
        .section { margin-top: 12px; }
        .section-head {
            background: #000; color: #fff; padding: 5px 8px; font-size: 9px;
            font-weight: 900; text-transform: uppercase; letter-spacing: 1px;
        }
        table.data { width: 100%; border-collapse: collapse; font-size: 8.5px; }
        table.data thead tr { background: #e8e8e8; }
        table.data th {
            padding: 4px 6px; text-align: left; font-size: 7.5px; font-weight: 900;
            text-transform: uppercase; border-bottom: 1.5px solid #000;
        }
        table.data td { padding: 4px 6px; border-bottom: 1px solid #ccc; }
        table.data th.num, table.data td.num { text-align: right; }
        table.data tfoot td { font-weight: 900; background: #eee; border-top: 1.5px solid #000; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .section-head { background: #000 !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
@php $rBrand = \App\Models\SiteSetting::brandContext(); @endphp

<div class="no-print">
    <a href="{{ route('baqaya.index', array_filter(['search' => $search])) }}" class="btn-back">&larr; Back</a>
    <button type="button" onclick="window.print()">Print A4</button>
</div>

<div class="header">
    <div class="company">{{ $rBrand['name'] ?? config('app.name', 'Jalil Traders') }}</div>
    <div class="report-title">Pending Dues (Baqaya Udhar)</div>
    <div class="report-meta">
        <b>Date:</b> {{ now()->format('d M Y') }} &nbsp;|&nbsp;
        <b>Generated:</b> {{ now()->format('d M Y h:i A') }}
        @if($search !== '')
            &nbsp;|&nbsp; <b>Search:</b> {{ $search }}
        @endif
    </div>
</div>

<table class="kpi-band">
    <tr>
        <td class="kpi">
            <div class="label">Pending Customers</div>
            <div class="value">{{ $customers->count() }}</div>
        </td>
        <td class="kpi">
            <div class="label">Total Pending Dues</div>
            <div class="value">PKR {{ number_format($totalPending, 0) }}</div>
        </td>
    </tr>
</table>

<div class="section">
    <div class="section-head">Pending Dues ({{ $customers->count() }})</div>
    <table class="data">
        <thead>
            <tr>
                <th>S.No</th>
                <th>Customer Name</th>
                <th>Phone</th>
                <th class="num">Pending Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($customers as $customer)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $customer->name }}</td>
                    <td>{{ $customer->phone ?? '—' }}</td>
                    <td class="num">{{ number_format((float) ($customer->sales_sum_due_amount ?? 0), 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align:center;">No pending dues.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">Total Pending Dues</td>
                <td class="num">{{ number_format($totalPending, 2) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
</body>
</html>
