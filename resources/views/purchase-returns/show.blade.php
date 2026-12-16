<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('purchase-returns.index') }}"
                   class="w-9 h-9 flex items-center justify-center bg-white border-2 border-slate-200 hover:bg-gray-50 rounded-lg transition">
                    <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </a>
                <div>
                    <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Purchase Return Details</h2>
                    <p class="text-sm text-slate-500 mt-0.5">{{ $purchaseReturn->return_no }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('purchase-returns.edit', $purchaseReturn) }}"
                   class="px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-lg font-black text-sm transition inline-flex items-center gap-1.5 shadow-sm">
                    Edit
                </a>
                <form method="POST" action="{{ route('purchase-returns.destroy', $purchaseReturn) }}"
                      onsubmit="return confirm('Ye return delete karne se stock aur supplier due wapas pehle jaisa ho jayega. Pakka delete karein?')"
                      class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-4 py-2 bg-white border-2 border-red-200 text-red-600 hover:bg-red-600 hover:text-white rounded-lg font-black text-sm transition inline-flex items-center gap-1.5 shadow-sm">
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Return Info --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-lg grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Return #</span><div class="font-black text-[#0A2540] font-mono">{{ $purchaseReturn->return_no }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Return Date</span><div class="font-black text-gray-900">{{ $purchaseReturn->return_date->format('d M, Y') }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Supplier</span><div class="font-black text-gray-900">{{ $purchaseReturn->supplier->name ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Purchase</span>
                <div class="font-black text-gray-900">
                    @if($purchaseReturn->purchase)
                        <a href="{{ route('purchases.show', $purchaseReturn->purchase) }}" class="text-[#0A2540] hover:underline font-mono">{{ $purchaseReturn->purchase->purchase_no }}</a>
                    @else — @endif
                </div>
            </div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Stock Location</span><div class="font-black text-gray-900">{{ $purchaseReturn->location->name ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Adjustment Method</span><div class="font-black text-gray-900">{{ ucwords(str_replace('_', ' ', $purchaseReturn->refund_method)) }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Created By</span><div class="font-black text-gray-900">{{ $purchaseReturn->createdBy->name ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Notes</span><div class="font-black text-gray-900">{{ $purchaseReturn->notes ?? '—' }}</div></div>
        </div>

        {{-- Amount Stats --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Return Amount</div>
                <div class="text-2xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($purchaseReturn->total_amount, 0) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Purchase Total</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($purchaseReturn->purchase->total_amount ?? 0, 0) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest mb-1">Purchase Due (Ab)</div>
                <div class="text-2xl font-black text-[#00A651] tabular-nums">Rs. {{ number_format($purchaseReturn->purchase->due_amount ?? 0, 0) }}</div>
            </div>
        </div>

        {{-- Items --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">Returned Items</h3>
                <span class="text-xs text-slate-500 font-bold">{{ $purchaseReturn->items->count() }} item(s)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Product</th>
                            <th class="px-4 py-3 text-center text-[10px] font-black uppercase text-white">Qty</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white">Unit Price</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white">Total</th>
                            <th class="px-4 py-3 text-center text-[10px] font-black uppercase text-white">Stock</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($purchaseReturn->items as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-bold text-sm text-[#0A2540]">{{ $item->product_name }}</td>
                            <td class="px-4 py-3 text-center font-black text-sm text-gray-900 tabular-nums">{{ number_format((float) $item->quantity, 2) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-sm text-gray-600 tabular-nums">Rs. {{ number_format($item->unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">Rs. {{ number_format($item->total, 2) }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($item->product_id)
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase border bg-green-100 text-green-700 border-green-200">Adjusted</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase border bg-orange-100 text-orange-700 border-orange-200" title="Product catalog mein match nahi mila">No Match</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
