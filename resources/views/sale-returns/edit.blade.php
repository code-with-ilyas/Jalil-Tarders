<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Sale Return</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $saleReturn->return_no }} — Invoice {{ $sale->invoice_no ?? '' }} · {{ $saleReturn->customer->name ?? 'Walk-in' }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('sale-returns.show', $saleReturn) }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="edit-return-form"
                        class="bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-red-200 hover:-translate-y-0.5 text-sm">
                    Update Return
                </button>
            </div>
        </div>
    </x-slot>

    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="w-full max-w-4xl mx-auto">
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="h-1.5 bg-[#0A2540]"></div>

                <div class="p-6 sm:p-8">

                    @if($errors->any())
                        <div class="mb-5 bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-3 rounded-xl text-sm">
                            <ul class="list-disc list-inside font-semibold space-y-0.5">
                                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('sale-returns.update', $saleReturn) }}" id="edit-return-form" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="bg-blue-50 border-l-4 border-[#0A2540] text-[#0A2540] px-4 py-3 rounded-xl text-sm font-semibold flex items-start gap-2.5">
                            <svg class="w-5 h-5 shrink-0 text-[#0A2540] mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Quantity badalne par stock aur customer ka baqaya khud dobara calculate ho jayega. Quantity asal sale se zyada nahi ho sakti.</span>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full">
                                <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Sold Qty</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Already Returned (Other)</th>
                                        <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Unit Price</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Return Qty (Edit)</th>
                                        <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Line Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($sale->items as $index => $saleItem)
                                        @php
                                            $maxReturnable = (float) $saleItem->quantity - (float) ($returnedByOthers[$saleItem->id] ?? 0);
                                            $curQty = (float) ($currentQty[$saleItem->id] ?? 0);
                                        @endphp
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="px-4 py-3">
                                                <div class="font-bold text-[#0A2540]">{{ $saleItem->product->name ?? 'N/A' }}</div>
                                                <div class="text-xs text-slate-500">{{ $saleItem->product->sku ?? '' }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-center font-bold text-[#0A2540] tabular-nums">{{ $saleItem->quantity }}</td>
                                            <td class="px-4 py-3 text-center font-bold text-slate-500 tabular-nums">{{ number_format((float) ($returnedByOthers[$saleItem->id] ?? 0), 2) }}</td>
                                            <td class="px-4 py-3 text-right font-semibold text-gray-600 tabular-nums">Rs. {{ number_format($saleItem->unit_price, 2) }}</td>
                                            <td class="px-4 py-3 text-center">
                                                <input type="hidden" name="items[{{ $index }}][sale_item_id]" value="{{ $saleItem->id }}">
                                                <input type="number" step="0.01" min="0" max="{{ $maxReturnable }}"
                                                       name="items[{{ $index }}][quantity]"
                                                       value="{{ old('items.' . $index . '.quantity', $curQty) }}"
                                                       data-price="{{ (float) $saleItem->unit_price }}"
                                                       class="return-qty w-28 px-2 py-1.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-lg font-black text-center bg-slate-50 focus:bg-white text-gray-900 text-sm">
                                                <div class="text-[10px] text-slate-400 font-semibold mt-0.5">Max {{ number_format($maxReturnable, 2) }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-right font-black text-[#E11D2E] tabular-nums line-total">Rs. {{ number_format($curQty * (float) $saleItem->unit_price, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-slate-50 border-t-2 border-slate-200">
                                    <tr>
                                        <td colspan="5" class="px-4 py-3 text-right font-black text-sm uppercase text-[#0A2540] tracking-wider">Total Return Amount</td>
                                        <td class="px-4 py-3 text-right font-black text-lg text-[#E11D2E] tabular-nums" id="grand-total">Rs. {{ number_format($saleReturn->total_return_amount, 2) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Refund Method</label>
                                <select name="refund_method" required
                                        class="mt-1 w-full px-3 py-2.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                                    <option value="cash" {{ old('refund_method', $saleReturn->refund_method) === 'cash' ? 'selected' : '' }}>Cash</option>
                                    <option value="bank" {{ old('refund_method', $saleReturn->refund_method) === 'bank' ? 'selected' : '' }}>Bank</option>
                                    <option value="udhaar" {{ old('refund_method', $saleReturn->refund_method) === 'udhaar' ? 'selected' : '' }}>Udhaar (Baqaya Adjust)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Notes</label>
                                <input type="text" name="notes" value="{{ old('notes', $saleReturn->notes) }}" placeholder="Reason for return..."
                                       class="mt-1 w-full px-3 py-2.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function recalcReturnTotals() {
            let grand = 0;
            document.querySelectorAll('.return-qty').forEach(input => {
                const qty = parseFloat(input.value) || 0;
                const price = parseFloat(input.dataset.price) || 0;
                const line = qty * price;
                grand += line;
                const cell = input.closest('tr').querySelector('.line-total');
                if (cell) cell.textContent = 'Rs. ' + line.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            });
            const gt = document.getElementById('grand-total');
            if (gt) gt.textContent = 'Rs. ' + grand.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
        document.querySelectorAll('.return-qty').forEach(i => i.addEventListener('input', recalcReturnTotals));
        recalcReturnTotals();
    </script>
</x-app-layout>
