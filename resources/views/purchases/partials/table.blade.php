<div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
    <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Purchase #</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Supplier</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Items</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Total</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Paid</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Due</th>
                    <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Status</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($purchases as $p)
                <tr class="hover:bg-slate-50 transition">
                    <td class="px-4 py-3">
                        <div class="font-mono text-xs font-bold text-[#0A2540]">{{ $p->purchase_no }}</div>
                        @if($p->supplier_invoice_no)
                            <div class="text-[10px] text-gray-500">Inv: {{ $p->supplier_invoice_no }}</div>
                        @endif
                        <div class="text-[10px] text-gray-500">{{ $p->purchase_date->format('d M, Y') }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-bold text-sm text-gray-900">{{ $p->supplier->name ?? '—' }}</div>
                        @if($p->supplier?->phone)
                            <div class="text-[10px] text-slate-500">{{ $p->supplier->phone }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-700 max-w-[220px] truncate" title="{{ $p->items_summary }}">
                        {{ \Illuminate\Support\Str::limit($p->items_summary, 50) }}
                    </td>
                    <td class="px-4 py-3 text-right font-black text-sm text-gray-900 tabular-nums">Rs. {{ number_format($p->total_amount, 0) }}</td>
                    <td class="px-4 py-3 text-right font-bold text-sm text-[#00A651] tabular-nums">Rs. {{ number_format($p->paid_amount, 0) }}</td>
                    <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">Rs. {{ number_format($p->due_amount, 0) }}</td>
                    <td class="px-4 py-3 text-center">
                        @php $badge = match($p->status) {
                            'paid' => 'bg-green-100 text-green-700 border-green-200',
                            'partial' => 'bg-orange-100 text-orange-700 border-orange-200',
                            'returned' => 'bg-blue-100 text-blue-700 border-blue-200',
                            default => 'bg-red-100 text-red-700 border-red-200',
                        }; @endphp
                        <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase border {{ $badge }}">{{ $p->status }}</span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('purchases.show', $p) }}" class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">View</a>
                            @if($p->status !== 'paid' && (float) $p->due_amount > 0)
                            <a href="{{ route('purchases.edit', $p) }}" class="inline-flex items-center bg-[#0A2540] text-white hover:bg-[#123A62] px-2.5 py-1 rounded-lg font-black text-[10px] transition">Edit</a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-6 py-16 text-center">
                        <div class="text-4xl mb-3">📦</div>
                        <div class="text-lg font-black text-gray-500">No purchases found</div>
                        <p class="text-sm text-gray-400 mt-1">Click "New Purchase" to add your first one</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($purchases->hasPages())
        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $purchases->links() }}</div>
    @endif
</div>