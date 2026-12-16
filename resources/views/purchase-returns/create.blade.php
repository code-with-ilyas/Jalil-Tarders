<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('purchase-returns.index') }}"
               class="w-9 h-9 flex items-center justify-center bg-white border-2 border-slate-200 hover:bg-gray-50 rounded-lg transition">
                <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">New Purchase Return</h2>
                <p class="text-sm text-slate-500 mt-0.5">Purchase select karke supplier ko maal wapas karein</p>
            </div>
        </div>
    </x-slot>

    <div class="w-full max-w-5xl mx-auto bg-[#F1F5F9] p-3 sm:p-5 lg:-m-6 lg:p-6 pb-24 lg:pb-6 rounded-xl">

        @if($errors->any())
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 p-3 rounded-xl font-semibold text-xs sm:text-sm mb-4">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                </ul>
            </div>
        @endif

        {{-- STEP 1: Purchase select karein --}}
        <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-lg border border-slate-200 mb-4">
            <div class="hidden sm:block h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E] -mt-6 -mx-6 mb-5 rounded-t-2xl"></div>
            <form method="GET" action="{{ route('purchase-returns.create') }}" class="flex flex-col sm:flex-row gap-3 sm:items-center">
                <div class="flex-1 w-full">
                    <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Purchase Number / Supplier Invoice</label>
                    <input type="text" name="purchase_no" value="{{ request('purchase_no') }}" placeholder="e.g. PUR-..."
                           class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900" required>
                </div>
                <button type="submit" class="w-full sm:w-auto sm:mt-5 bg-[#0A2540] hover:bg-[#123A62] text-white px-8 py-3 rounded-xl font-black text-sm transition-all duration-300 shadow-lg shadow-slate-300">
                    Find Purchase
                </button>
            </form>

            @if($recentPurchases->count() > 0 && !$purchase)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Recent Purchases (Tap to Select)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                        @foreach($recentPurchases as $rp)
                            <a href="{{ route('purchase-returns.create', ['purchase_id' => $rp->id]) }}"
                               class="flex items-center justify-between gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white hover:border-[#0A2540] transition">
                                <div class="min-w-0">
                                    <div class="font-black text-xs text-[#0A2540] font-mono truncate">{{ $rp->purchase_no }}</div>
                                    <div class="text-[11px] font-semibold text-gray-600 truncate">{{ $rp->supplier->name ?? '—' }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $rp->purchase_date->format('d M, Y') }}</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="font-black text-xs text-[#0A2540] tabular-nums">Rs. {{ number_format($rp->total_amount, 0) }}</div>
                                    <span class="inline-block text-[10px] font-black text-[#E11D2E]">Select →</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- STEP 2: Items + return details --}}
        @if($purchase)
            <form method="POST" action="{{ route('purchase-returns.store') }}" class="bg-white p-4 sm:p-6 rounded-2xl shadow-lg border border-slate-200 space-y-5">
                @csrf
                <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">

                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pb-4 border-b-2 border-slate-200">
                    <div>
                        <div class="font-black text-base sm:text-lg text-[#0A2540] font-mono">{{ $purchase->purchase_no }}</div>
                        <div class="text-xs text-gray-500 font-semibold mt-0.5">{{ $purchase->supplier->name ?? '—' }} · {{ $purchase->purchase_date->format('d M, Y') }}</div>
                    </div>
                    <div class="sm:text-right">
                        <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Purchase Total / Due</div>
                        <div class="font-black text-[#0A2540] text-lg tabular-nums">Rs. {{ number_format($purchase->total_amount, 2) }} <span class="text-[#E11D2E] text-sm">/ Due Rs. {{ number_format($purchase->due_amount, 2) }}</span></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Stock Location (jahan se maal jayega)</label>
                        <select name="location_id" class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" @selected($locationId == $loc->id)>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-400 font-semibold mt-1">Location badalne par stock column refresh karne ke liye page dobara kholein.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Return Date</label>
                        <input type="date" name="return_date" value="{{ old('return_date', today()->toDateString()) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                    </div>
                    <div>
                        <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Adjustment Method</label>
                        <select name="refund_method" class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">
                            <option value="due_adjustment" @selected(old('refund_method') === 'due_adjustment')>Due Adjustment (Baqaya kam)</option>
                            <option value="cash" @selected(old('refund_method') === 'cash')>Cash Refund</option>
                            <option value="bank" @selected(old('refund_method') === 'bank')>Bank Refund</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full">
                        <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <tr>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Purchased</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Already Returned</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Stock Available</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Unit Price</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Return Qty</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($itemRows as $index => $row)
                                @php $item = $row['item']; @endphp
                                <tr class="hover:bg-slate-50 transition {{ $row['maxReturnable'] <= 0 ? 'opacity-50 bg-slate-50' : '' }}">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-[#0A2540]">{{ $item->product_name }}</div>
                                        @if($row['product'])
                                            <div class="text-[10px] text-[#00A651] font-bold">Stock adjust hoga</div>
                                        @else
                                            <div class="text-[10px] text-orange-600 font-bold">Product match nahi — stock adjust nahi hoga</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center font-bold text-[#0A2540] tabular-nums">{{ number_format((float) $item->quantity, 2) }}</td>
                                    <td class="px-4 py-3 text-center font-bold text-slate-500 tabular-nums">{{ number_format($row['returned'], 2) }}</td>
                                    <td class="px-4 py-3 text-center font-bold tabular-nums {{ $row['stockAvailable'] !== null && $row['stockAvailable'] <= 0 ? 'text-[#E11D2E]' : 'text-gray-700' }}">
                                        {{ $row['stockAvailable'] === null ? '—' : number_format($row['stockAvailable'], 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-600 tabular-nums">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <input type="hidden" name="items[{{ $index }}][purchase_item_id]" value="{{ $item->id }}">
                                        <input type="number" step="0.01" min="0" max="{{ $row['maxReturnable'] }}"
                                               name="items[{{ $index }}][quantity]"
                                               value="{{ old('items.' . $index . '.quantity', 0) }}"
                                               data-price="{{ (float) $item->unit_price }}"
                                               class="return-qty w-28 px-2 py-1.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-lg font-black text-center bg-slate-50 focus:bg-white text-gray-900 text-sm">
                                        <div class="text-[10px] text-slate-400 font-semibold mt-0.5">Max {{ number_format($row['maxReturnable'], 2) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-black text-[#0A2540] tabular-nums line-total">Rs. 0</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>
                    <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Notes</label>
                    <textarea name="notes" rows="2" placeholder="Return ki wajah (damaged, wrong item, extra stock...)"
                              class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900">{{ old('notes') }}</textarea>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                    <div class="text-sm font-bold text-gray-600">Total Return Amount:
                        <span id="return-total" class="font-black text-[#E11D2E] text-lg tabular-nums">Rs. 0</span>
                    </div>
                    <button type="submit" class="w-full sm:w-auto bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-8 py-3 rounded-xl font-black text-sm transition shadow-lg shadow-red-200">
                        Process Return
                    </button>
                </div>
            </form>
        @endif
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
