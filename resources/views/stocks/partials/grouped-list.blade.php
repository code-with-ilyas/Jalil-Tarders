<div class="space-y-3">
    @forelse($groupedStocks as $group)
        @php
            $loc = $group['location'];
            $items = $group['items'];
            $itemsCount = $group['items_count'];
            $totalQty = $group['total_quantity'];
            $totalVal = $group['total_value'];
            $isWarehouse = $loc->type === 'warehouse';
        @endphp

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-md" x-data="{ open: false }">
            {{-- HEADER ROW --}}
            <div @click="open = !open"
                 class="p-5 cursor-pointer hover:bg-slate-50 transition flex items-center justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0 flex-1">

                    {{-- Location Icon --}}
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 {{ $isWarehouse ? 'bg-[#0A2540] text-white' : 'bg-[#00A651] text-white' }} shadow-sm">
                        @if($isWarehouse)
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        @else
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                            </svg>
                        @endif
                    </div>

                    {{-- Location Name & Type --}}
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-black text-base text-[#0A2540] truncate">{{ $loc->name }}</h3>
                            <span class="text-[9px] font-black uppercase tracking-widest px-2.5 py-0.5 rounded-full
                                {{ $isWarehouse ? 'bg-blue-50 text-[#0A2540] border border-slate-200' : 'bg-green-50 text-[#00A651] border border-green-200' }}">
                                {{ $loc->type }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $itemsCount }} {{ $itemsCount === 1 ? 'item' : 'items' }} available
                        </div>
                    </div>
                </div>

                {{-- Stats + Toggle --}}
                <div class="flex items-center gap-4 shrink-0">
                    <div class="text-right hidden sm:block">
                        <div class="text-[9px] font-black uppercase text-gray-400 tracking-widest">Total Units</div>
                        <div class="font-black text-base text-[#0A2540] tabular-nums">{{ number_format($totalQty, 2) }}</div>
                    </div>
                    <div class="text-right hidden md:block">
                        <div class="text-[9px] font-black uppercase text-gray-400 tracking-widest">Value</div>
                        <div class="font-black text-sm text-[#00A651] tabular-nums">Rs. {{ number_format($totalVal, 0) }}</div>
                    </div>
                    <div class="w-9 h-9 rounded-full flex items-center justify-center transition-all"
                         :class="open ? 'bg-[#E11D2E] text-white rotate-180' : 'bg-slate-100 text-[#0A2540]'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- DROPDOWN: Items List --}}
            <div x-show="open" x-transition.opacity.duration.200ms class="border-t border-slate-200" style="display: none;">
                @if($itemsCount > 0)
                    <div class="p-4 bg-slate-50">
                        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                            <table class="w-full">
                                <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">#</th>
                                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                                        <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">SKU</th>
                                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Quantity</th>
                                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Value</th>
                                        <th class="px-4 py-2.5 text-center text-[10px] font-black uppercase tracking-widest">Status</th>
                                        <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($items as $index => $stock)
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="px-4 py-3 text-xs font-bold text-[#0A2540] tabular-nums">{{ $index + 1 }}</td>
                                            <td class="px-4 py-3">
                                                <div class="font-bold text-sm text-[#0A2540]">{{ $stock->product->name }}</div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="font-mono text-[10px] text-[#0A2540] bg-slate-100 px-2 py-0.5 rounded border border-slate-200">{{ $stock->product->sku ?? '—' }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <span class="font-black text-sm tabular-nums {{ $stock->quantity > 10 ? 'text-[#00A651]' : ($stock->quantity > 0 ? 'text-amber-700' : 'text-[#E11D2E]') }}">
                                                    {{ number_format($stock->quantity, 2) }}
                                                </span>
                                                <span class="text-[10px] text-gray-400 font-bold ml-1">{{ $stock->product->displayUnit() }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-right font-semibold text-xs text-slate-600 tabular-nums">
                                                Rs. {{ number_format($stock->quantity * ($stock->product->retailPrice() ?? 0), 0) }}
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                @if($stock->quantity > 10)
                                                    <span class="inline-flex items-center bg-green-50 text-[#00A651] text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full border border-green-200">In Stock</span>
                                                @elseif($stock->quantity > 0)
                                                    <span class="inline-flex items-center bg-amber-50 text-amber-700 text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full border border-amber-200">Low Stock</span>
                                                @else
                                                    <span class="inline-flex items-center bg-red-50 text-red-600 text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full border border-red-200">Out of Stock</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <a href="{{ route('stocks.edit', $stock) }}"
                                                   class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-lg font-bold text-[10px] transition">
                                                    Edit
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div class="p-8 text-center">
                        <div class="w-16 h-16 mx-auto mb-2 rounded-full bg-slate-100 flex items-center justify-center">
                            <span class="text-2xl">📦</span>
                        </div>
                        <div class="font-black text-[#0A2540] text-sm">No items in this location</div>
                        <p class="text-xs text-gray-400 mt-1">Click "Adjust Stock" to add items</p>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-16 text-center shadow-sm">
            <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                <span class="text-3xl">📊</span>
            </div>
            <div class="text-lg font-black text-[#0A2540]">No results found</div>
            <p class="text-sm text-gray-400 mt-1" x-data>
                <span x-show="$store.stockSearch && $store.stockSearch.search">Try a different search or clear filters</span>
                <span x-show="!$store.stockSearch || !$store.stockSearch.search">No locations available</span>
            </p>
        </div>
    @endforelse

    {{-- Pagination --}}
    @if($groupedStocks->hasPages())
        <div class="bg-white rounded-xl border border-slate-200 px-4 py-3 shadow-sm">
            {{ $groupedStocks->links() }}
        </div>
    @endif
</div>
