<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Edit Stock Assignment</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $stockAssignment->assignment_no }} — {{ $stockAssignment->fromLocation->name ?? '—' }} → {{ $stockAssignment->toLocation->name ?? '—' }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('stock-assignments.show', $stockAssignment) }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="edit-form"
                        class="bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-red-200 hover:-translate-y-0.5 text-sm">
                    Update Assignment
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

                    <form method="POST" action="{{ route('stock-assignments.update', $stockAssignment) }}" id="edit-form" class="space-y-5">
                        @csrf
                        @method('PUT')

                        {{-- Info Banner --}}
                        <div class="bg-blue-50 border-l-4 border-[#0A2540] text-[#0A2540] px-4 py-3 rounded-xl text-sm font-semibold flex items-start gap-2.5">
                            <svg class="w-5 h-5 shrink-0 text-[#0A2540] mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Quantity barhane par warehouse se stock gaari par jayega, kam karne par fazil stock warehouse wapas ayega. Jo quantity pehle bik ya wapas ho chuki hai, us se kam nahi ho sakti.</span>
                        </div>

                        {{-- Vehicle / Date / Notes --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Vehicle</label>
                                <select name="vehicle_id" required
                                        class="mt-1 w-full px-3 py-2.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                                    @foreach($vehicles as $vehicle)
                                        <option value="{{ $vehicle->id }}" {{ (int) old('vehicle_id', $stockAssignment->vehicle_id) === (int) $vehicle->id ? 'selected' : '' }}>
                                            {{ $vehicle->plate_number }}{{ $vehicle->location ? ' — ' . $vehicle->location->name : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Assignment Date</label>
                                <input type="date" name="assignment_date" required
                                       value="{{ old('assignment_date', $stockAssignment->assignment_date?->format('Y-m-d')) }}"
                                       class="mt-1 w-full px-3 py-2.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Notes</label>
                                <textarea name="notes" rows="2"
                                          class="mt-1 w-full px-3 py-2.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">{{ old('notes', $stockAssignment->notes) }}</textarea>
                            </div>
                        </div>

                        {{-- Items Table --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full">
                                <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">S.No</th>
                                        <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Sold</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Returned</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">On Vehicle</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Warehouse Stock</th>
                                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Assigned Qty (Edit)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($stockAssignment->items as $item)
                                        @php
                                            $onVeh = max(0, (float) ($vehicleStockMap[$item->product_id] ?? 0));
                                            $bookRem = max(0, (float) $item->quantity - (float) ($item->returned_quantity ?? 0));
                                            $remaining = min($bookRem, $onVeh);
                                            $soldQty = max(0, $bookRem - $remaining);
                                            $minAllowed = (float) ($item->returned_quantity ?? 0) + $soldQty;
                                            $unit = $item->product?->displayUnit() ?? '';
                                        @endphp
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="px-4 py-3 text-sm font-bold text-[#0A2540] tabular-nums">{{ $loop->iteration }}</td>
                                            <td class="px-4 py-3">
                                                <div class="font-bold text-[#0A2540]">{{ $item->product->name ?? 'N/A' }}</div>
                                                <div class="text-xs text-slate-500">{{ $item->product->sku ?? '' }} ({{ $unit }})</div>
                                            </td>
                                            <td class="px-4 py-3 text-center font-bold text-slate-500 tabular-nums">{{ number_format($soldQty, 2) }}</td>
                                            <td class="px-4 py-3 text-center font-bold text-[#00A651] tabular-nums">{{ $item->returned_quantity ?? 0 }}</td>
                                            <td class="px-4 py-3 text-center font-black text-[#E11D2E] tabular-nums">{{ number_format($remaining, 2) }}</td>
                                            <td class="px-4 py-3 text-center font-bold text-[#0A2540] tabular-nums">{{ number_format((float) ($warehouseStockMap[$item->product_id] ?? 0), 2) }}</td>
                                            <td class="px-4 py-3 text-center">
                                                <input type="number"
                                                    name="items[{{ $item->id }}][quantity]"
                                                    value="{{ old('items.' . $item->id . '.quantity', $item->quantity) }}"
                                                    min="{{ $minAllowed }}"
                                                    step="0.01"
                                                    data-min="{{ $minAllowed }}"
                                                    data-name="{{ $item->product->name ?? 'Product' }}"
                                                    class="w-28 px-2 py-1.5 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none rounded-lg font-black text-center bg-slate-50 focus:bg-white text-gray-900 text-sm">
                                                <div class="text-[10px] text-slate-400 font-semibold mt-0.5">Kam az kam {{ number_format($minAllowed, 2) }}</div>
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
        document.getElementById('edit-form').addEventListener('submit', function(e) {
            let ok = true;
            document.querySelectorAll('input[data-min]').forEach(input => {
                const min = parseFloat(input.dataset.min);
                const val = parseFloat(input.value) || 0;
                if (val < min) {
                    alert(`${input.dataset.name} ki quantity ${min} se kam nahi ho sakti — itni pehle hi bik/wapas ho chuki hai.`);
                    ok = false;
                }
            });
            if (!ok) e.preventDefault();
        });
    </script>
</x-app-layout>
