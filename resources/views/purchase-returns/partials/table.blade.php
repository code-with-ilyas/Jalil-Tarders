<div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
    <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Return #</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Purchase</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Supplier</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Items</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Amount</th>
                    <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Method</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($returns as $r)
                <tr class="hover:bg-slate-50 transition">
                    <td class="px-4 py-3">
                        <div class="font-mono text-xs font-bold text-[#0A2540]">{{ $r->return_no }}</div>
                        <div class="text-[10px] text-gray-500">{{ $r->return_date->format('d M, Y') }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-mono text-xs font-bold text-gray-900">{{ $r->purchase->purchase_no ?? '—' }}</div>
                        @if($r->purchase?->supplier_invoice_no)
                            <div class="text-[10px] text-gray-500">Inv: {{ $r->purchase->supplier_invoice_no }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-bold text-sm text-gray-900">{{ $r->supplier->name ?? '—' }}</div>
                        @if($r->location)
                            <div class="text-[10px] text-slate-500">{{ $r->location->name }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-700 max-w-[220px] truncate" title="{{ $r->items->pluck('product_name')->implode(', ') }}">
                        {{ \Illuminate\Support\Str::limit($r->items->pluck('product_name')->implode(', '), 50) }}
                    </td>
                    <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">Rs. {{ number_format($r->total_amount, 0) }}</td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase border bg-blue-100 text-blue-700 border-blue-200">{{ str_replace('_', ' ', $r->refund_method) }}</span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('purchase-returns.show', $r) }}" class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">View</a>
                            <a href="{{ route('purchase-returns.edit', $r) }}" class="inline-flex items-center bg-[#0A2540] text-white hover:bg-[#123A62] px-2.5 py-1 rounded-lg font-black text-[10px] transition">Edit</a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-6 py-16 text-center">
                        <div class="text-4xl mb-3">📦</div>
                        <div class="text-lg font-black text-gray-500">No purchase returns found</div>
                        <p class="text-sm text-gray-400 mt-1">Click "New Purchase Return" to return goods to a supplier</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($returns->hasPages())
        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $returns->links() }}</div>
    @endif
</div>
