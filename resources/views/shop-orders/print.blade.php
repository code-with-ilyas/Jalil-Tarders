<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Order Slip — {{ $shopOrder->order_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
        body { background: #e2e8f0; padding: 24px; }
        .slip { background: #fff; max-width: 720px; margin: 0 auto; padding: 32px; border-radius: 8px; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #0A2540; padding-bottom: 14px; }
        .head h1 { font-size: 22px; color: #0A2540; }
        .head .no { font-size: 20px; font-weight: bold; color: #00A651; }
        .meta { display: flex; gap: 24px; margin: 16px 0; font-size: 13px; color: #334155; }
        .meta b { color: #0A2540; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #0A2540; color: #fff; text-align: left; padding: 9px 10px; font-size: 12px; text-transform: uppercase; }
        td { padding: 9px 10px; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        .r { text-align: right; }
        .total { font-size: 17px; font-weight: bold; }
        .foot { margin-top: 22px; display: flex; justify-content: space-between; font-size: 12px; color: #64748b; }
        .sign { margin-top: 48px; display: flex; justify-content: space-between; font-size: 12px; color: #475569; }
        .sign div { border-top: 1px solid #94a3b8; padding-top: 6px; width: 200px; text-align: center; }
        .print-btn { display: block; margin: 18px auto 0; background: #0A2540; color: #fff; border: none; padding: 12px 28px; font-size: 15px; font-weight: bold; border-radius: 8px; cursor: pointer; }
        @media print {
            body { background: #fff; padding: 0; }
            .slip { box-shadow: none; max-width: none; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
<div class="slip">
    <div class="head">
        <div>
            <h1>ORDER SLIP — Packing List</h1>
            <p style="font-size:12px;color:#64748b;margin-top:4px;">Godam ke liye: neeche wala maal pack karke dispatch karein</p>
        </div>
        <div class="no">{{ $shopOrder->order_no }}</div>
    </div>

    <div class="meta">
        <div><b>Shop:</b> {{ $shopOrder->customer?->name }}<br>
            @if($shopOrder->customer?->phone){{ $shopOrder->customer->phone }}<br>@endif
            @if($shopOrder->customer?->area){{ $shopOrder->customer->area }}@endif
        </div>
        <div><b>Driver:</b> {{ $shopOrder->driver?->name ?? '—' }}<br>
            <b>Status:</b> {{ $shopOrder->statusLabel() }}<br>
            @if($shopOrder->delivery_date)<b>Delivery:</b> {{ $shopOrder->delivery_date->format('d M Y') }}@endif
        </div>
        <div><b>Order date:</b> {{ $shopOrder->created_at?->format('d M Y, h:i A') }}<br>
            <b>Source:</b> {{ $shopOrder->sourceLabel() }}
        </div>
    </div>

    <table>
        <thead>
            <tr><th style="width:36px;">#</th><th>Product</th><th class="r" style="width:90px;">Qty</th><th class="r" style="width:110px;">Price</th><th class="r" style="width:120px;">Total</th></tr>
        </thead>
        <tbody>
            @foreach($shopOrder->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td class="r">{{ rtrim(rtrim(number_format((float) $item->qty, 2), '0'), '.') }}</td>
                    <td class="r">Rs {{ number_format((float) $item->price, 0) }}</td>
                    <td class="r">Rs {{ number_format((float) $item->total, 0) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="total">Kul Total ({{ $shopOrder->itemsCount() }} items • {{ rtrim(rtrim(number_format($shopOrder->totalPieces(), 2), '0'), '.') }} pcs)</td>
                <td class="r total">Rs {{ number_format((float) $shopOrder->total, 0) }}</td>
            </tr>
        </tfoot>
    </table>

    @if($shopOrder->notes)
        <p style="margin-top:14px;font-size:13px;color:#334155;"><b>Note:</b> {{ $shopOrder->notes }}</p>
    @endif

    <div class="sign">
        <div>Pack karne wala</div>
        <div>Driver ke dastakhat</div>
        <div>Shop ke dastakhat</div>
    </div>

    <div class="foot">
        <span>{{ $shopOrder->order_no }} • {{ now()->format('d M Y h:i A') }} ko print hua</span>
        <span>Banaya: {{ $shopOrder->creator?->name ?? '—' }}</span>
    </div>

    <button class="print-btn" onclick="window.print()">🖨 Print karo</button>
</div>
</body>
</html>
