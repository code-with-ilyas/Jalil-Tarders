<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Return Stock to Warehouse</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $stockAssignment->assignment_no }} — {{ $stockAssignment->fromLocation->name ?? '—' }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('stock-assignments.show', $stockAssignment) }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="return-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Process Return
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

                    <form method="POST" action="{{ route('stock-assignments.return', $stockAssignment) }}" id="return-form" class="space-y-4">
                        @csrf

                        {{-- Info Banner --}}
                        <div class="bg-blue-50 border-l-4 border-[#0A2540] text-[#0A2540] px-4 py-3 rounded-xl text-sm font-semibold flex items-start gap-2.5">
                            <svg class="w-5 h-5 shrink-0 text-[#0A2540] mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Jitni quantity wapas warehouse mein bhejni hai, utni likhein. Baaki stock gaari/shop par rahega.</span>
                        </div>

                        {{-- Table --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full">
                                <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">S.No</th>
                                        <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Assigned</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Sold</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Returned</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">On Vehicle</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Return Now</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($stockAssignment->items as $item)
                                        @php
                                            $onVeh = max(0, (float) ($vehicleStockMap[$item->product_id] ?? 0));
                                            $bookRem = max(0, (float) $item->quantity - (float) ($item->returned_quantity ?? 0));
                                            $remaining = min($bookRem, $onVeh);
                                            $soldQty = max(0, $bookRem - $remaining);
                                            $unit = $item->product?->displayUnit() ?? '';
                                        @endphp
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="px-4 py-3 text-sm font-bold text-[#0A2540] tabular-nums">{{ $loop->iteration }}</td>
                                            <td class="px-4 py-3">
                                                <div class="font-bold text-[#0A2540]">{{ $item->product->name ?? 'N/A' }}</div>
                                                <div class="text-xs text-slate-500">{{ $item->product->sku ?? '' }} ({{ $unit }})</div>
                                            </td>
                                            <td class="px-4 py-3 text-center font-black text-[#0A2540] tabular-nums">{{ $item->quantity }} {{ $unit }}</td>
                                            <td class="px-4 py-3 text-center font-bold text-slate-500 tabular-nums">{{ number_format($soldQty, 2) }} {{ $unit }}</td>
                                            <td class="px-4 py-3 text-center font-bold text-[#00A651] tabular-nums">{{ $item->returned_quantity ?? 0 }} {{ $unit }}</td>
                                            <td class="px-4 py-3 text-center font-black text-[#E11D2E] tabular-nums">{{ number_format($remaining, 2) }} {{ $unit }}</td>
                                            <td class="px-4 py-3 text-center">
                                                <input type="number"
                                                    name="quantities[{{ $item->id }}]"
                                                    value="{{ $remaining }}"
                                                    min="0"
                                                    max="{{ $remaining }}"
                                                    step="0.01"
                                                    data-max="{{ $remaining }}"
                                                    {{ $remaining <= 0 ? 'disabled' : '' }}
                                                    class="w-24 px-2 py-1.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-lg font-black text-center bg-slate-50 focus:bg-white text-gray-900 text-sm disabled:bg-gray-100 disabled:text-gray-400">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('return-form').addEventListener('submit', function(e) {
            let ok = true;
            document.querySelectorAll('input[data-max]').forEach(input => {
                const max = parseFloat(input.dataset.max);
                const val = parseFloat(input.value) || 0;
                if (val > max) {
                    alert(`Cannot return ${val} — only ${max} remaining on this row.`);
                    ok = false;
                } else if (val < 0) {
                    alert('Return quantity cannot be negative.');
                    ok = false;
                }
            });
            if (!ok) e.preventDefault();
        });
    </script>
</x-app-layout>
