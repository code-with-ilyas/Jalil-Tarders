@php
    $showBrand = \App\Models\SiteSetting::brandContext($sale->tenant_id ?? null);
    $btSaleShowPayload = [
        'kind'         => 'sale',
        'brand_name'   => $showBrand['upper_name'],
        'tagline'      => $showBrand['tagline'],
        'brand_phone'  => $showBrand['phone'] ?: '',
        'powered_by'   => $showBrand['full_name'],
        'invoice_no'   => $sale->invoice_no,
        'date'         => $sale->created_at->format('d/m/Y h:i A'),
        'location'     => $sale->location->name ?? '',
        'customer'     => $sale->customer->name ?? 'Walk-in',
        'phone'        => $sale->customer_phone ?: ($sale->customer->phone ?? ''),
        'payment_type' => $sale->payment_type,
        'discount'     => (float) ($sale->discount ?? 0),
        'total'        => (float) $sale->total_amount,
        'paid'         => (float) $sale->paid_amount,
        'due'          => (float) $sale->due_amount,
        'items'        => $sale->items->map(fn ($i) => [
            'name'       => $i->product->name ?? 'Product',
            'qty'        => (float) $i->quantity,
            'unit'       => \App\Models\Product::cleanUnitLabel($i->unit ?? ($i->product->unit ?? 'pcs')),
            'unit_price' => (float) $i->unit_price,
            'total'      => (float) $i->total,
        ])->values(),
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Invoice: {{ $sale->invoice_no }}</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $sale->created_at->format('d M, Y h:i A') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('sales.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Back
                </a>
                <button type="button"
                        onclick='window.JTThermalPrinter.directPrintUrl(@json(route("sales.print", ["sale" => $sale->id, "auto" => 1])), @json($btSaleShowPayload))'
                        class="bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black transition-all duration-300 shadow-lg shadow-red-200 text-sm inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    Print
                </button>
                <a href="{{ route('sales.invoicePrint', $sale) }}"
                   class="bg-[#0A2540] hover:bg-[#123A62] text-white px-5 py-2.5 rounded-xl font-black transition-all duration-300 shadow-lg shadow-slate-300 text-sm inline-flex items-center gap-2">
                    A4 Print
                </a>
            </div>
        </div>
    </x-slot>

    <div class="w-full max-w-4xl mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="bg-white shadow-xl rounded-3xl border border-slate-200 overflow-hidden">

            {{-- Invoice Header — Navy Gradient --}}
            <div class="bg-gradient-to-r from-[#0A2540] to-[#123A62] p-8 text-white relative overflow-hidden border-b-4 border-[#E11D2E]">
                <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full blur-3xl -mr-20 -mt-20"></div>
                <div class="absolute bottom-0 left-0 w-48 h-48 bg-white/5 rounded-full blur-2xl -ml-16 -mb-16"></div>

                @php $brand = \App\Models\SiteSetting::brandContext($sale->tenant_id ?? null); @endphp
                <div class="relative flex justify-between items-start gap-4 flex-wrap">
                    <div class="flex items-center gap-4">
                        {{-- Circular Logo --}}
                        <div class="w-16 h-16 rounded-full overflow-hidden ring-4 ring-white/40 shadow-xl shrink-0 bg-[#E11D2E] flex items-center justify-center">
                            @if($brand['logo_url'])
                                <img src="{{ $brand['logo_url'] }}"
                                     alt="{{ $brand['full_name'] }}"
                                     class="w-full h-full object-cover"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';">
                                <span style="display:none;" class="text-white font-black text-xl">{{ $brand['initials'] }}</span>
                            @else
                                <span class="text-white font-black text-xl">{{ $brand['initials'] }}</span>
                            @endif
                        </div>
                        <div>
                            <h1 class="text-3xl sm:text-4xl font-black tracking-tight">{{ $brand['full_name'] }}</h1>
                            <p class="text-blue-200 text-sm mt-1 font-semibold">{{ $brand['tagline'] }}</p>
                            @if($brand['phone'] || $brand['email'])
                                <p class="text-blue-200/90 text-xs mt-0.5">{{ collect([$brand['phone'], $brand['email'], $brand['address']])->filter()->implode(' · ') }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-[10px] font-black text-blue-200 uppercase tracking-widest">Invoice No</div>
                        <div class="text-xl sm:text-2xl font-black font-mono mt-1">{{ $sale->invoice_no }}</div>
                        <div class="text-sm text-blue-200 mt-2 font-semibold">{{ $sale->created_at->format('d M, Y') }}</div>
                    </div>
                </div>
            </div>

            <div class="p-6 sm:p-8">

                {{-- Customer & Location Info --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-8">
                    <div class="bg-slate-50 rounded-xl p-5 border border-slate-200">
                        <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Billed To</div>
                        <div class="font-black text-gray-900 text-lg">{{ $sale->customer->name ?? 'Walk-in' }}</div>
                        @if($sale->customer && $sale->customer->phone)
                            <div class="text-sm text-gray-600 mt-1 font-semibold">📞 {{ $sale->customer->phone }}</div>
                        @endif
                        @if($sale->customer && $sale->customer->email)
                            <div class="text-sm text-gray-600 font-semibold">✉️ {{ $sale->customer->email }}</div>
                        @endif
                        @if($sale->customer && $sale->customer->address)
                            <div class="text-sm text-gray-600 mt-1">{{ $sale->customer->address }}</div>
                        @endif
                        <div class="inline-flex mt-2 bg-blue-50 text-[#0A2540] text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md border border-slate-200">
                            {{ $sale->customer->type ?? 'retail' }}
                        </div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-5 border border-slate-200">
                        <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">From Location</div>
                        <div class="font-black text-gray-900 text-lg">{{ $sale->location->name ?? '—' }}</div>
                        <div class="text-xs text-gray-500 mt-1 uppercase font-black tracking-wider">{{ $sale->location->type ?? '' }}</div>
                    </div>
                </div>

                {{-- Search Bar for Items --}}
                <div class="mb-4">
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-[#0A2540]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </span>
                        <input type="text" id="itemSearch" placeholder="Search items in this invoice..."
                               class="w-full pl-12 pr-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                    </div>
                </div>

                {{-- Items Table --}}
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full mb-2" id="itemsTable">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="py-3 px-4 text-left text-[10px] font-black uppercase tracking-widest text-white">S.No</th>
                                <th class="py-3 px-4 text-left text-[10px] font-black uppercase tracking-widest text-white">Item</th>
                                <th class="py-3 px-4 text-center text-[10px] font-black uppercase tracking-widest text-white">Qty</th>
                                <th class="py-3 px-4 text-right text-[10px] font-black uppercase tracking-widest text-white">Price</th>
                                <th class="py-3 px-4 text-right text-[10px] font-black uppercase tracking-widest text-white">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($sale->items as $item)
                            <tr class="hover:bg-slate-50 transition-colors item-row">
                                <td class="py-4 px-4 text-sm font-black text-[#0A2540] tabular-nums">{{ $loop->iteration }}</td>
                                <td class="py-4 px-4 font-bold text-gray-900 item-name">{{ $item->product->name }}</td>
                                <td class="py-4 px-4 text-center font-bold text-gray-800 tabular-nums">{{ number_format($item->quantity, 2) }} <span class="text-xs text-slate-500 font-black">{{ \App\Models\Product::cleanUnitLabel($item->unit) }}</span></td>
                                <td class="py-4 px-4 text-right text-gray-600 font-semibold tabular-nums">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td class="py-4 px-4 text-right font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($item->total, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="py-8 text-center text-gray-400 font-bold">No items in this invoice.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Totals --}}
                <div class="w-full sm:w-1/2 ml-auto mt-6">
                    <div class="bg-slate-50 rounded-2xl p-6 border border-slate-200">
                        <div class="flex justify-between py-2">
                            <span class="text-gray-600 font-bold">Total Amount:</span>
                            <span class="font-black text-gray-900 tabular-nums">Rs. {{ number_format($sale->total_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-2">
                            <span class="text-gray-600 font-bold">Paid Amount:</span>
                            <span class="font-black text-[#00A651] tabular-nums">Rs. {{ number_format($sale->paid_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-3 border-t-2 border-slate-200 mt-2">
                            <span class="font-black text-[#0A2540] text-lg">Due Amount:</span>
                            <span class="font-black {{ $sale->due_amount > 0 ? 'text-[#E11D2E]' : 'text-[#00A651]' }} text-lg tabular-nums">Rs. {{ number_format($sale->due_amount, 2) }}</span>
                        </div>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="text-center text-xs text-gray-400 mt-10 pt-6 border-t border-slate-200">
                    Thank you for your business!<br>
                    <span class="font-black text-[#0A2540]">{{ $brand['full_name'] }}</span> — {{ $brand['tagline'] }}
                    @if($brand['phone'] || $brand['email'])
                        <div class="mt-1 text-[11px] text-gray-500">{{ collect([$brand['phone'], $brand['email'], $brand['address']])->filter()->implode(' · ') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Search JS --}}
    <script>
        document.getElementById('itemSearch').addEventListener('keyup', function() {
            let searchValue = this.value.toLowerCase();
            let rows = document.querySelectorAll('.item-row');

            rows.forEach(row => {
                let itemName = row.querySelector('.item-name').textContent.toLowerCase();
                if (itemName.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    </script>
</x-app-layout>