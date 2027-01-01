<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-2">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">Return Stock to Warehouse</h2>
                <p class="text-sm text-slate-500">{{ $stockAssignment->assignment_no }} — {{ $stockAssignment->fromLocation->name ?? '—' }}</p>
            </div>
            <a href="{{ route('driver.stock.show', $stockAssignment) }}" class="px-4 py-2 bg-white border-2 border-slate-200 hover:bg-gray-50 text-[#0A2540] rounded-lg font-bold text-sm transition">Cancel</a>
        </div>
    </x-slot>

    <div class="lg:hidden bg-white border-b border-slate-200 px-3.5 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <a href="{{ route('driver.stock.show', $stockAssignment) }}" class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="min-w-0">
                <div class="text-base font-black text-[#0A2540] leading-tight truncate">Return Stock</div>
                <div class="text-[11px] font-semibold text-slate-500 truncate">{{ $stockAssignment->assignment_no }} · {{ $stockAssignment->fromLocation->name ?? '—' }}</div>
            </div>
        </div>
    </div>

    <div class="py-4 lg:py-8 bg-[#F1F5F9] lg:-m-6 lg:p-6 px-3.5 pb-24 lg:pb-6 rounded-xl">
        <div class="max-w-4xl mx-auto lg:px-8">
            @if($errors->any())
                <div class="mb-5 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('driver.stock.return', $stockAssignment) }}" id="driver-return-form">
                @csrf
                <div class="bg-white p-4 lg:p-6 rounded-2xl shadow-lg border border-slate-200 space-y-4">

                    <div class="bg-blue-50 border-l-4 border-[#0A2540] text-[#0A2540] px-4 py-3 rounded-lg text-sm font-semibold leading-relaxed">
                        💡 Sirf woh stock likhein jo aapki gaari par <strong>abhi mojood</strong> hai — jo bech diya gaya woh wapas nahi hoga.
                    </div>

                    {{-- Responsive Item Cards on Mobile, Clean Table Grid on Desktop (Single Input per Item!) --}}
                    <div class="space-y-3">
                        <div class="hidden lg:grid grid-cols-12 gap-2 px-4 py-3 bg-[#0A2540] text-white rounded-xl text-[10px] font-black uppercase tracking-wider border-b-2 border-[#E11D2E]">
                            <div class="col-span-5">Product</div>
                            <div class="col-span-2 text-center">Loaded</div>
                            <div class="col-span-1 text-center">Ret.</div>
                            <div class="col-span-2 text-center">On Vehicle</div>
                            <div class="col-span-2 text-center">Return Now</div>
                        </div>

                        @foreach($stockAssignment->items as $item)
                            @php
                                $unit     = $item->product?->displayUnit() ?? '';
                                $loaded   = (float) $item->quantity;
                                $returned = (float) ($item->returned_quantity ?? 0);
                                $onVeh    = (float) (\App\Models\Stock::where('location_id', $stockAssignment->to_location_id)
                                                ->where('product_id', $item->product_id)
                                                ->value('quantity') ?? 0);
                            @endphp
                            <div class="border border-slate-200 rounded-xl p-3.5 lg:p-3 bg-white lg:grid lg:grid-cols-12 lg:items-center lg:gap-2 space-y-2.5 lg:space-y-0">
                                <div class="lg:col-span-5 min-w-0">
                                    <div class="font-black text-sm text-[#0A2540] truncate">{{ $item->product->name ?? 'N/A' }}</div>
                                    <div class="text-[11px] font-semibold text-slate-400 truncate">{{ $item->product->sku ?? '' }} ({{ $unit }})</div>
                                </div>

                                <div class="grid grid-cols-3 gap-2 text-center bg-[#F1F5F9] lg:bg-transparent rounded-xl p-2 lg:p-0 lg:col-span-5 lg:grid-cols-3 lg:items-center">
                                    <div>
                                        <div class="lg:hidden text-[9px] font-bold uppercase text-slate-400">Loaded</div>
                                        <div class="font-bold text-xs text-gray-700">{{ number_format($loaded, 1) }} {{ $unit }}</div>
                                    </div>
                                    <div>
                                        <div class="lg:hidden text-[9px] font-bold uppercase text-slate-400">Returned</div>
                                        <div class="font-bold text-xs text-orange-600">{{ number_format($returned, 1) }} {{ $unit }}</div>
                                    </div>
                                    <div>
                                        <div class="lg:hidden text-[9px] font-bold uppercase text-slate-400">On Van</div>
                                        <div class="font-black text-xs text-[#0A2540]">{{ number_format($onVeh, 1) }} {{ $unit }}</div>
                                    </div>
                                </div>

                                <div class="lg:col-span-2 flex items-center justify-between lg:justify-center gap-2 pt-1 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                                    <span class="lg:hidden text-xs font-black text-[#0A2540]">Return Qty ({{ $unit }}):</span>
                                    <div class="text-right lg:text-center">
                                        <input type="number"
                                            name="quantities[{{ $item->id }}]"
                                            value="{{ $onVeh > 0 ? $onVeh : 0 }}"
                                            min="0"
                                            max="{{ $onVeh }}"
                                            step="0.01"
                                            inputmode="decimal"
                                            data-max="{{ $onVeh }}"
                                            {{ $onVeh <= 0 ? 'disabled' : '' }}
                                            class="w-24 px-2.5 py-2 border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none rounded-lg font-black text-center text-sm bg-slate-50 focus:bg-white disabled:bg-gray-100 disabled:text-gray-400 transition">
                                        @if($onVeh <= 0)
                                            <div class="text-[9px] text-gray-400 mt-0.5">nothing on vehicle</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-700 px-4 py-3 rounded-lg text-xs leading-relaxed">
                        ℹ️ Return quantity is capped at what's physically on the vehicle. Sold stock cannot be returned.
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t-2 border-slate-200">
                        <a href="{{ route('driver.stock.show', $stockAssignment) }}" class="w-full sm:w-1/2 text-center border-2 border-slate-200 hover:bg-gray-50 text-[#0A2540] py-3 rounded-xl font-bold transition">Cancel</a>
                        <button type="submit" class="w-full sm:w-1/2 bg-[#00A651] hover:bg-[#007A3D] text-white py-3 rounded-xl font-black shadow-lg shadow-green-200 transition">
                            Process Return
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('driver-return-form').addEventListener('submit', function(e) {
            let ok = true;
            let anyEntered = false;
            document.querySelectorAll('input[data-max]').forEach(input => {
                if (input.disabled) return;
                const max = parseFloat(input.dataset.max);
                const val = parseFloat(input.value) || 0;
                if (val > 0) anyEntered = true;
                if (val > max) {
                    alert(`Cannot return ${val} — only ${max} on vehicle.`);
                    ok = false;
                } else if (val < 0) {
                    alert('Return quantity cannot be negative.');
                    ok = false;
                }
            });
            if (!anyEntered) {
                alert('Enter at least one quantity to return.');
                ok = false;
            }
            if (!ok) e.preventDefault();
        });
    </script>
</x-app-layout>