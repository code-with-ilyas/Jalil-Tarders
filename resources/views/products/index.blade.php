<x-app-layout>

    {{-- Sara page aik hi table card mein: heading, buttons, Live search aur table sab andar --}}
    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-3 sm:p-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="px-3 sm:px-4 py-3">
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-black text-xl leading-tight text-[#0A2540] tracking-tight">Products</h2>
                <p class="text-xs text-slate-500">Manage your inventory products and pricing</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                {{-- Sidebar nahi hai is page par, wapas janay ke liye Dashboard link --}}
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center gap-2 bg-white hover:bg-slate-50 text-[#0A2540] border border-slate-200 px-5 py-2.5 rounded-xl font-black text-sm transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                    Dashboard
                </a>
                <a href="{{ route('products.create') }}"
                   class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    Add Product
                </a>
            </div>
        </div>
            </div>
            <div class="px-3 sm:px-4 pb-3">
                <input type="text" name="search" data-live-search placeholder="Live search..."
                       class="w-full max-w-md px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-white text-sm font-medium">
            </div>

        {{-- Success Alert --}}
        @if(session('success'))
            <div class="mx-3 sm:mx-4 mb-3 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-3 py-2 rounded-xl font-semibold text-sm flex items-start gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Mobile Product Cards (< 1024px) --}}
        <div class="lg:hidden space-y-2 px-3 pb-3">
            @forelse($products as $product)
                @php
                    $totalStock = (float) $product->stocks->sum('quantity');
                    $activeStocks = $product->stocks->filter(fn ($s) => (float) $s->quantity > 0 && $s->location);
                @endphp
                <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-black text-sm text-[#0A2540] truncate">{{ $product->name }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $product->sku ?? 'No SKU' }} · {{ $product->category ?? 'General' }}
                            </div>
                        </div>
                        <span class="shrink-0 px-2 py-0.5 rounded-full text-xs font-black tabular-nums {{ $totalStock > 10 ? 'bg-green-50 text-[#00A651] border border-green-200' : ($totalStock > 0 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-red-50 text-[#E11D2E] border border-red-200') }}">
                            Stock: {{ $product->formatBaseQuantity($totalStock) }}
                        </span>
                    </div>
                    @if($activeStocks->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach($activeStocks as $st)
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 text-[#0A2540]">
                                    {{ $st->location->name }}: {{ rtrim(rtrim(number_format($st->quantity, 2, '.', ''), '0'), '.') }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                    <div class="flex items-center justify-between pt-1.5 border-t border-slate-100 text-xs">
                        <div class="space-x-2">
                            @if($product->hasRetail())<span class="font-bold text-[#00A651]">R: Rs. {{ number_format($product->retailPrice(), 0) }} Cotton</span>@endif
                            @if($product->hasWholesale())<span class="font-bold text-[#0A2540]">W: Rs. {{ number_format($product->wholesalePrice(), 0) }} Cotton</span>@endif
                        </div>
                        <a href="{{ route('products.show', $product) }}" class="px-3 py-1 rounded-lg bg-blue-50 text-[#0A2540] border border-slate-200 font-black text-xs">View</a>
                        <a href="{{ route('products.edit', $product) }}" class="px-3 py-1 rounded-lg bg-[#0A2540] text-white font-black text-xs">Edit</a>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm font-bold text-slate-400">No products found</div>
            @endforelse
            @if($products->hasPages())
                <div class="bg-white rounded-2xl border border-slate-200 p-3 shadow-sm">{{ $products->links() }}</div>
            @endif
        </div>

        {{-- Desktop Table Card (>= 1024px) --}}
        <div class="hidden lg:block">
            <div class="overflow-x-auto">
                <table class="w-full text-[13px] leading-tight">
                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="px-3 py-2 text-left text-[11px] whitespace-nowrap font-black uppercase tracking-widest">S.No</th>
                            <th class="px-3 py-2 text-left text-[11px] whitespace-nowrap font-black uppercase tracking-widest">Product Name</th>
                            <th class="px-3 py-2 text-left text-[11px] whitespace-nowrap font-black uppercase tracking-widest">SKU / Category</th>
                            <th class="px-3 py-2 text-left text-[11px] whitespace-nowrap font-black uppercase tracking-widest">Current Stock</th>
                            <th class="px-3 py-2 text-left text-[11px] whitespace-nowrap font-black uppercase tracking-widest">Cost Price</th>
                            <th class="px-3 py-2 text-left text-[11px] whitespace-nowrap font-black uppercase tracking-widest">Retail Price</th>
                            <th class="px-3 py-2 text-left text-[11px] whitespace-nowrap font-black uppercase tracking-widest">Wholesale Price</th>
                            <th class="px-3 py-2 text-left text-[11px] whitespace-nowrap font-black uppercase tracking-widest">Status</th>
                            <th class="px-3 py-2 text-right text-[11px] whitespace-nowrap font-black uppercase tracking-widest">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $product)
                        @php
                            $totalStock = (float) $product->stocks->sum('quantity');
                            $activeStocks = $product->stocks->filter(fn ($s) => (float) $s->quantity > 0 && $s->location);
                        @endphp
                        <tr class="odd:bg-white even:bg-[#eef6f3] hover:bg-slate-100 transition-colors">
                            <td class="px-3 py-1.5 text-[13px] font-black text-[#0A2540] tabular-nums">
                                {{ $products->firstItem() + $loop->index }}
                            </td>
                            <td class="px-3 py-1.5 align-middle">
                                <div class="font-bold text-[#0A2540] leading-tight whitespace-nowrap">{{ $product->name }}</div>
                                <div class="text-[11px] text-slate-500 leading-tight whitespace-nowrap">
                                    @if($product->hasConversion()) Wholesale: Cotton | Retail: {{ $product->displayUnit() }} (1 Cotton = {{ rtrim(rtrim(number_format($product->unit_size,2),'0'),'.') }} {{ $product->displayUnit() }}) @else Unit: {{ $product->displayUnit() }} @endif
                                </div>
                            </td>
                            <td class="px-3 py-1.5 text-[13px] text-slate-600 whitespace-nowrap">
                                {{ $product->sku ?? 'N/A' }} <span class="text-[11px] text-gray-400">· {{ $product->category ?? 'No Category' }}</span>
                            </td>
                            <td class="px-3 py-1.5 align-middle">
                                <span class="inline-flex items-center gap-1 text-xs font-black px-2 py-0.5 rounded-full tabular-nums {{ $totalStock > 10 ? 'bg-green-50 text-[#00A651] border border-green-200' : ($totalStock > 0 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-red-50 text-[#E11D2E] border border-red-200') }}">
                                    {{ $product->formatBaseQuantity($totalStock) }}
                                </span>
                                @if($activeStocks->isNotEmpty())
                                    <div class="text-[10px] text-slate-500 leading-tight">
                                        @foreach($activeStocks as $st)
                                            <span class="whitespace-nowrap">{{ $st->location->name }}: <strong>{{ rtrim(rtrim(number_format($st->quantity, 2, '.', ''), '0'), '.') }}</strong></span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-1.5 align-middle">
                                @if($product->cost_price !== null)
                                    <span class="inline-flex items-center gap-1 bg-amber-50 text-amber-700 text-[13px] font-black px-1.5 py-0.5 rounded-md whitespace-nowrap border border-amber-200 tabular-nums">
                                        Rs. {{ number_format($product->cost_price, 2) }}
                                    </span>
                                @else
                                    <span class="text-xs font-bold text-gray-400">Not set</span>
                                @endif
                            </td>
                            <td class="px-3 py-1.5 align-middle">
                                @if($product->hasRetail())<span class="inline-flex items-center gap-1 bg-green-50 text-[#00A651] text-[13px] font-black px-1.5 py-0.5 rounded-md whitespace-nowrap border border-green-200 tabular-nums">Rs. {{ number_format($product->retailPrice(), 2) }} <span class="text-[11px]">Cotton</span></span>@else<span class="text-xs font-bold text-gray-400">—</span>@endif
                            </td>
                            <td class="px-3 py-1.5 align-middle">
                                @if($product->hasWholesale())<span class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] text-[13px] font-black px-1.5 py-0.5 rounded-md whitespace-nowrap border border-slate-200 tabular-nums">Rs. {{ number_format($product->wholesalePrice(), 2) }} <span class="text-[11px]">Cotton</span></span>@else<span class="text-xs font-bold text-gray-400">—</span>@endif
                            </td>
                            <td class="px-3 py-1.5 align-middle">
                                @if($product->is_active)
                                    <span class="inline-flex items-center gap-1.5 bg-green-50 text-[#00A651] text-xs font-black uppercase tracking-wider px-2 py-0.5 rounded-full border border-green-200">
                                        <span class="w-1.5 h-1.5 bg-[#00A651] rounded-full"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-500 text-xs font-black uppercase tracking-wider px-2 py-0.5 rounded-full border border-gray-200">
                                        <span class="w-1.5 h-1.5 bg-gray-400 rounded-full"></span>
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-1.5 align-middle">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('products.show', $product) }}"
                                       class="group flex items-center justify-center w-7 h-7 rounded-md bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white transition-all duration-200 shadow-sm"
                                       title="View Product">
                                        <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    <a href="{{ route('products.edit', $product) }}"
                                       class="group flex items-center justify-center w-7 h-7 rounded-md bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white transition-all duration-200 shadow-sm"
                                       title="Edit Product">
                                        <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </a>
                                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Are you sure you want to delete this product?');" class="inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="group flex items-center justify-center w-7 h-7 rounded-md bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 transition-all duration-200 shadow-sm"
                                                title="Delete Product">
                                            <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="px-6 py-10 text-center">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                                    <span class="text-3xl">📦</span>
                                </div>
                                <div class="text-lg font-black text-[#0A2540]">No products found</div>
                                <p class="text-sm text-gray-500 mt-1">Click "Add Product" to create one</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($products->hasPages())
            <div class="px-4 py-2 bg-slate-50 border-t border-slate-200">
                {{ $products->links() }}
            </div>
            @endif
        </div>
        </div>
    </div>
</x-app-layout>
