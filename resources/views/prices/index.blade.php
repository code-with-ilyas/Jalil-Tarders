<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Product Prices</h2>
            <p class="text-sm text-slate-500 mt-1">Manage retail and wholesale prices</p>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Success Alert --}}
        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-start gap-2.5 shadow-sm">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Table Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">S.No</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Product Name</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Unit</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Retail Price</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Wholesale Price</th>
                            <th class="px-6 py-4 text-right text-[11px] font-black uppercase tracking-widest">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $product)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 text-sm font-black text-[#0A2540] tabular-nums">
                                {{ $products->firstItem() + $loop->index }}
                            </td>
                            <td class="px-6 py-4 font-bold text-[#0A2540]">{{ $product->name }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600">
                                {{ $product->unitLabel() }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1 bg-green-50 text-[#00A651] text-sm font-black px-2.5 py-1 rounded-md border border-green-200 tabular-nums">
                                    {{ $product->hasRetail() ? 'Rs. ' . number_format($product->retailPrice(), 2) : '—' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] text-sm font-black px-2.5 py-1 rounded-md border border-slate-200 tabular-nums">
                                    {{ $product->hasWholesale() ? 'Rs. ' . number_format($product->wholesalePrice(), 2) : '—' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('prices.edit', $product) }}"
                                       class="group inline-flex items-center gap-2 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-4 py-2 rounded-lg font-black text-xs transition-all duration-200 shadow-sm">
                                        <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                                        </svg>
                                        Update Price
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                                    <span class="text-3xl">💰</span>
                                </div>
                                <div class="text-lg font-black text-[#0A2540]">No products found</div>
                                <p class="text-sm text-gray-500 mt-1">Add products first to manage their prices</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($products->hasPages())
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
                {{ $products->links() }}
            </div>
            @endif
        </div>

    </div>
</x-app-layout>
