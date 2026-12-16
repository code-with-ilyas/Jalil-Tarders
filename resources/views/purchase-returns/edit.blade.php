<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Purchase Return</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $purchaseReturn->return_no }} — Purchase {{ $purchase->purchase_no ?? '' }} · {{ $purchaseReturn->supplier->name ?? '—' }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('purchase-returns.show', $purchaseReturn) }}"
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

                    <form method="POST" action="{{ route('purchase-returns.update', $purchaseReturn) }}" id="edit-return-form" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="bg-blue-50 border-l-4 border-[#0A2540] text-[#0A2540] px-4 py-3 rounded-xl text-sm font-semibold flex items-start gap-2.5">
                            <svg class="w-5 h-5 shrink-0 text-[#0A2540] mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Quantity badalne par stock aur supplier ka due khud dobara calculate ho jayega. Quantity asal purchase se zyada nahi ho sakti.</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Stock Location</label>
                                <select name="location_id" class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}" @selected($locationId == $loc->id)>{{ $loc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Return Date</label>
                                <input type="date" name="return_date" value="{{ old('return_date', $purchaseReturn->return_date->toDateString()) }}" required
                                       class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                            </div>
                            <div>
                                <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Adjustment Method</label>
                                <select name="refund_method" class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                                    <option value="due_adjustment" @selected(old('refund_method', $purchaseReturn->refund_method) === 'due_adjustment')>Due Adjustment (Baqaya kam)</option>
                                    <option value="cash" @selected(old('refund_method', $purchaseReturn->refund_method) === 'cash')>Cash Refund</option>
                                    <option value="bank" @selected(old('refund_method', $purchaseReturn->refund_method) === 'bank')>Bank Refund</option>
                                </select>
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full">
                                <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Purchased Qty</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Already Returned (Other)</th>
                                        <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Unit Price</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Return Qty (Edit)</th>
                                        <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Line Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($purchase->items as $index => $purchaseItem)
                                        @php
                                            $maxReturnable = (float) $purchaseItem->quantity - (float) ($returnedByOthers[$purchaseItem->id] ?? 0);
                                            $curQty = (float) ($currentQty[$purchaseItem->id] ?? 0);
                                        @endphp
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="px-4 py-3">
                                                <div class="font-bold text-[#0A2540]">{{ $purchaseItem->product_name }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-center font-bold text-[#0A2540] tabular-nums">{{ number_format((float) $purchaseItem->quantity, 2) }}</td>
                                            <td class="px-4 py-3 text-center font-bold text-slate-500 tabular-nums">{{ number_format((float) ($returnedByOthers[$purchaseItem->id] ?? 0), 2) }}</td>
                                            <td class="px-4 py-3 text-right font-semibold text-gray-600 tabular-nums">Rs. {{ number_format($purchaseItem->unit_price, 2) }}</td>
                                            <td class="px-4 py-3 text-center">
                                                <input type="hidden" name="items[{{ $index }}][purchase_item_id]" value="{{ $purchaseItem->id }}">
                                                <input type="number" step="0.01" min="0" max="{{ $maxReturnable }}"
                                                       name="items[{{ $index }}][quantity]"
                                                       value="{{ old('items.' . $index . '.quantity', $curQty) }}"
                                                       data-price="{{ (float) $purchaseItem->unit_price }}"
                                                       class="return-qty w-28 px-2 py-1.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-lg font-black text-center bg-slate-50 focus:bg-white text-gray-900 text-sm">
                                                <div class="text-[10px] text-slate-400 font-semibold mt-0.5">Max {{ number_format($maxReturnable, 2) }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-right font-black text-[#0A2540] tabular-nums line-total">Rs. 0</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Notes</label>
                            <textarea name="notes" rows="2"
                                      class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">{{ old('notes', $purchaseReturn->notes) }}</textarea>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                            <div class="text-sm font-bold text-gray-600">Total Return Amount:
                                <span id="return-total" class="font-black text-[#E11D2E] text-lg tabular-nums">Rs. 0</span>
                            </div>
                            <button type="submit" class="w-full sm:w-auto bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-8 py-3 rounded-xl font-black text-sm transition shadow-lg shadow-red-200">
                                Update Return
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            function recalc() {
                let total = 0;
                document.querySelectorAll('.return-qty').forEach(function (input) {
                    const qty = parseFloat(input.value) || 0;
                    const price = parseFloat(input.dataset.price) || 0;
                    const line = qty * price;
                    total += line;
                    const cell = input.closest('tr')?.querySelector('.line-total');
                    if (cell) cell.textContent = 'Rs. ' + line.toLocaleString('en-PK', {maximumFractionDigits: 2});
                });
                const el = document.getElementById('return-total');
                if (el) el.textContent = 'Rs. ' + total.toLocaleString('en-PK', {maximumFractionDigits: 2});
            }
            document.querySelectorAll('.return-qty').forEach(function (input) {
                input.addEventListener('input', recalc);
            });
            recalc();
        })();
    </script>
</x-app-layout>
