<div class="space-y-2">
    @forelse($groupedStocks as $group)
        @php
            $loc = $group['location'];
            $items = $group['items'];
            $itemsCount = $group['items_count'];
            $totalQty = $group['total_quantity'];
            $totalVal = $group['total_value'];
            $isWarehouse = $loc->type === 'warehouse';
        @endphp

        {{-- Compact B: pehla location khula, baqi click par khulte hain --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm" x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }">
            {{-- Location strip: naam, type, items, total units, value --}}
            <div @click="open = !open"
                 class="px-3 py-1.5 cursor-pointer hover:bg-slate-50 transition flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="font-black text-[13px] text-[#0A2540] truncate">{{ $loc->name }}</h3>
                    <span class="text-[9px] font-black uppercase tracking-widest px-2 py-0.5 rounded-full shrink-0
                        {{ $isWarehouse ? 'bg-blue-50 text-[#0A2540] border border-slate-200' : 'bg-green-50 text-[#00A651] border border-green-200' }}">
                        {{ $loc->type }}
                    </span>
                    <span class="text-xs text-slate-500 font-semibold whitespace-nowrap">{{ $itemsCount }} {{ $itemsCount === 1 ? 'item' : 'items' }}</span>
                </div>
                <div class="flex items-center gap-4 shrink-0 text-[13px]">
                    <span class="font-black text-[#0A2540] tabular-nums hidden sm:inline">{{ rtrim(rtrim(number_format($totalQty, 2), '0'), '.') }} units</span>
                    <span class="font-black text-[#00A651] tabular-nums">Rs. {{ number_format($totalVal, 0) }}</span>
                    <span class="w-6 h-6 rounded-full flex items-center justify-center transition-all"
                          :class="open ? 'bg-[#E11D2E] text-white rotate-180' : 'bg-slate-100 text-[#0A2540]'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </span>
                </div>
            </div>

            <div x-show="open" x-transition.opacity.duration.200ms class="border-t border-slate-200" @unless($loop->first) style="display: none;" @endunless>
                @if($itemsCount > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-[#0A2540] text-white">
                                <tr>
                                    <th class="px-3 py-1.5 text-left text-[10px] font-black uppercase tracking-widest w-12">S.No</th>
                                    <th class="px-3 py-1.5 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                                    <th class="px-3 py-1.5 text-left text-[10px] font-black uppercase tracking-widest">SKU</th>
                                    <th class="px-3 py-1.5 text-right text-[10px] font-black uppercase tracking-widest">Quantity</th>
                                    <th class="px-3 py-1.5 text-right text-[10px] font-black uppercase tracking-widest">Value</th>
                                    <th class="px-3 py-1.5 text-center text-[10px] font-black uppercase tracking-widest">Status</th>
                                    <th class="px-3 py-1.5 text-right text-[10px] font-black uppercase tracking-widest">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $index => $stock)
                                    <tr class="even:bg-[#eef6f3] hover:bg-slate-100 transition-colors">
                                        <td class="px-3 py-1 text-[13px] font-bold text-[#0A2540] tabular-nums">{{ $index + 1 }}</td>
                                        <td class="px-3 py-1 font-bold text-[13px] text-[#0A2540]">{{ $stock->product->name }}</td>
                                        <td class="px-3 py-1 text-xs text-slate-500 font-medium">{{ $stock->product->sku ?? '—' }}</td>
                                        <td class="px-3 py-1 text-right whitespace-nowrap">
                                            <span class="font-black text-[13px] tabular-nums {{ $stock->quantity > 10 ? 'text-[#00A651]' : ($stock->quantity > 0 ? 'text-amber-700' : 'text-[#E11D2E]') }}">{{ rtrim(rtrim(number_format($stock->quantity, 2), '0'), '.') }} {{ $stock->product->displayUnit() }}</span>
                                        </td>
                                        <td class="px-3 py-1 text-right font-semibold text-[13px] text-slate-600 tabular-nums whitespace-nowrap">Rs. {{ number_format($stock->quantity * ($stock->product->retailPrice() ?? 0), 0) }}</td>
                                        <td class="px-3 py-1 text-center whitespace-nowrap">
                                            @if($stock->quantity > 10)
                                                <span class="inline-flex items-center bg-green-100 text-[#00A651] text-[10px] font-black px-2 py-0.5 rounded-full">In Stock</span>
                                            @elseif($stock->quantity > 0)
                                                <span class="inline-flex items-center bg-amber-100 text-amber-700 text-[10px] font-black px-2 py-0.5 rounded-full">Low Stock</span>
                                            @else
                                                <span class="inline-flex items-center bg-red-100 text-red-600 text-[10px] font-black px-2 py-0.5 rounded-full">Out of Stock</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-1 text-right">
                                            <a href="{{ route('stocks.edit', $stock) }}" class="font-black text-xs text-[#0A2540] hover:text-[#E11D2E] transition">Edit</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-6 text-center">
                        <div class="font-black text-[#0A2540] text-sm">No items in this location</div>
                        <p class="text-xs text-gray-400 mt-1">Click "Adjust Stock" to add items</p>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="bg-white rounded-xl border border-slate-200 p-10 text-center shadow-sm">
            <div class="text-lg font-black text-[#0A2540]">No results found</div>
            <p class="text-sm text-gray-400 mt-1" x-data>
                <span x-show="$store.stockSearch && $store.stockSearch.search">Try a different search or clear filters</span>
                <span x-show="!$store.stockSearch || !$store.stockSearch.search">No locations available</span>
            </p>
        </div>
    @endforelse

    {{-- Pagination --}}
    @if($groupedStocks->hasPages())
        <div class="bg-white rounded-xl border border-slate-200 px-3 py-2 shadow-sm">
            {{ $groupedStocks->links() }}
        </div>
    @endif
</div>
