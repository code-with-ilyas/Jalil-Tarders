<tr class="border-b border-slate-100 align-top hover:bg-slate-50 {{ $order->status === \App\Models\ShopOrder::STATUS_PENDING ? 'bg-orange-50/60' : '' }}" data-order-id="{{ $order->id }}">
    <td class="px-4 py-3">
        <a href="{{ route('shop-orders.show', $order) }}" class="font-mono font-black text-xs text-[#0A2540] bg-blue-50 px-2 py-1 rounded border border-slate-200 hover:bg-blue-100">{{ $order->order_no }}</a>
        <div class="text-xs text-slate-500 mt-1">{{ $order->source === 'driver' ? '📱 Driver app se' : '☎ Office (phone order)' }}</div>
        @if($order->isConverted())
            <div class="text-xs mt-1"><a href="{{ route('sales.show', $order->converted_sale_id) }}" class="text-[#00A651] font-bold hover:underline">Sale {{ $order->convertedSale?->invoice_no }}</a></div>
        @endif
    </td>
    <td class="px-4 py-3">
        <span class="font-bold text-[#0A2540]">{{ $order->customer?->name ?? '—' }}</span>
        @if($order->customer?->area)
            <div class="text-xs text-slate-400">{{ $order->customer->area }}</div>
        @endif
    </td>
    <td class="px-4 py-3 text-slate-600">{{ $order->driver?->name ?? '—' }}</td>
    <td class="px-4 py-3 text-slate-600">{{ $order->itemsCount() }} items • {{ rtrim(rtrim(number_format($order->totalPieces(), 2), '0'), '.') }} pcs</td>
    <td class="px-4 py-3 text-right font-black text-[#0A2540]">Rs {{ number_format((float) $order->total, 0) }}</td>
    <td class="px-4 py-3">
        <span class="px-2.5 py-1 rounded-full {{ $order->statusBadgeClass() }} text-[10px] font-black uppercase tracking-wider whitespace-nowrap">
            {{ $order->status === \App\Models\ShopOrder::STATUS_PENDING ? '● ' : '' }}{{ $order->statusLabel() }}
        </span>
        @if($order->agingBadge())
            <span class="ml-1 px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-300 text-[10px] font-black uppercase tracking-wider whitespace-nowrap">{{ $order->agingBadge() }}</span>
        @endif
    </td>
    <td class="px-4 py-3 text-slate-500 text-xs whitespace-nowrap">{{ $order->created_at?->diffForHumans() }}</td>
    <td class="px-4 py-3 whitespace-nowrap">
        @php $next = \App\Models\ShopOrder::NEXT_ACTIONS[$order->status] ?? null; @endphp
        @if($next && auth()->user()->can('edit shop orders'))
            @php
                $nextStatus = array_key_first($next);
                $routeName = [
                    \App\Models\ShopOrder::STATUS_CONFIRMED => 'shop-orders.confirm',
                    \App\Models\ShopOrder::STATUS_DISPATCHED => 'shop-orders.dispatch',
                    \App\Models\ShopOrder::STATUS_DELIVERED => 'shop-orders.deliver',
                ][$nextStatus];
            @endphp
            <form method="POST" action="{{ route($routeName, $order) }}" class="inline">
                @csrf
                <button type="submit" class="text-xs font-black text-blue-600 hover:text-blue-800 hover:underline">{{ $next[$nextStatus] }} →</button>
            </form>
        @elseif($order->canConvertToSale() && auth()->user()->can('edit shop orders'))
            <a href="{{ route('shop-orders.show', $order) }}" class="text-xs font-black text-[#00A651] hover:underline">Sale Banao →</a>
        @else
            <a href="{{ route('shop-orders.show', $order) }}" class="text-xs font-black text-[#0A2540] hover:underline">Detail →</a>
        @endif
    </td>
</tr>
