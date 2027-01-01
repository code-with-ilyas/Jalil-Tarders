<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">{{ $product->name }}</h2>
                <p class="text-sm text-slate-500">{{ $product->sku ?? $product->category ?? '' }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('products.edit', $product) }}" class="px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-lg font-bold text-sm transition">Edit</a>
                <a href="{{ route('products.index') }}" class="px-4 py-2 bg-white border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 rounded-lg font-bold text-sm transition">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Product Info --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-lg grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Name</span><div class="font-black text-[#0A2540]">{{ $product->name }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">SKU</span><div class="font-black text-gray-900">{{ $product->sku ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Category</span><div class="font-black text-gray-900">{{ $product->category ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Status</span><div class="font-black {{ $product->is_active ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Retail Unit</span><div class="font-black text-gray-900">{{ $product->displayUnit() }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Wholesale Unit</span><div class="font-black text-gray-900">{{ $product->displayWholesaleUnit() }}{{ $product->hasConversion() ? ' (1 Cotton = ' . rtrim(rtrim(number_format($product->unit_size, 2), '0'), '.') . ' ' . $product->displayUnit() . ')' : '' }}</div></div>
        </div>

        {{-- Prices + Stock Stats --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-amber-500 shadow-sm">
                <div class="text-[10px] font-black text-amber-600 uppercase tracking-widest mb-1">Cost Price (Khareed)</div>
                <div class="text-2xl font-black text-amber-600 tabular-nums">{{ $product->cost_price !== null ? 'Rs. ' . number_format($product->cost_price, 0) : 'Not set' }}</div>
                @if($product->retailMarginPercent() !== null)
                    <div class="text-xs font-bold text-slate-500 mt-1">Retail margin {{ number_format($product->retailMarginPercent(), 1) }}% · Wholesale margin {{ number_format($product->wholesaleMarginPercent() ?? 0, 1) }}%</div>
                @endif
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Retail Price</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($product->retailPrice(), 0) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest mb-1">Wholesale Price</div>
                <div class="text-2xl font-black text-[#00A651] tabular-nums">Rs. {{ number_format($product->wholesalePrice(), 0) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Total Stock</div>
                <div class="text-2xl font-black text-[#E11D2E] tabular-nums">{{ number_format($product->currentStock(), 0) }}</div>
            </div>
        </div>

        {{-- Stock by Location --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">Stock by Location</h3>
                <span class="text-xs text-slate-500 font-bold">{{ $product->stocks->count() }} location(s)</span>
            </div>

            @if($product->stocks->isEmpty())
                <div class="px-6 py-16 text-center">
                    <div class="text-4xl mb-3">📦</div>
                    <div class="text-lg font-black text-gray-500">No stock recorded yet</div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Location</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white">Quantity</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white">Reserved</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($product->stocks as $stock)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-bold text-xs text-[#0A2540]">{{ $stock->location->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right font-black text-xs text-gray-900 tabular-nums">{{ number_format($stock->quantity, 0) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-xs text-gray-600 tabular-nums">{{ number_format($stock->reserved_quantity ?? 0, 0) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
