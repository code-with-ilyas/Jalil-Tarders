@php
    $srShowBrand = \App\Models\SiteSetting::brandContext($saleReturn->tenant_id ?? null);
    $btReturnShowPayload = [
        'kind'         => 'sale',
        'brand_name'   => $srShowBrand['upper_name'],
        'tagline'      => $srShowBrand['tagline'] . ' - Sale Return',
        'brand_phone'  => $srShowBrand['phone'] ?: '',
        'powered_by'   => $srShowBrand['full_name'],
        'invoice_no'   => $saleReturn->return_no,
        'date'         => $saleReturn->created_at->format('d M Y, h:i A'),
        'customer'     => $saleReturn->customer->name ?? 'Walk-in',
        'phone'        => $saleReturn->customer->phone ?? '',
        'payment_type' => 'RETURN (' . strtoupper($saleReturn->refund_method) . ')',
        'discount'     => 0,
        'total'        => (float) $saleReturn->total_return_amount,
        'paid'         => (float) $saleReturn->total_return_amount,
        'due'          => 0,
        'items'        => $saleReturn->items->map(fn ($i) => [
            'name'       => $i->product->name ?? 'Product',
            'qty'        => (float) $i->quantity,
            'unit'       => \App\Models\Product::cleanUnitLabel($i->product->unit ?? 'pcs'),
            'unit_price' => (float) $i->unit_price,
            'total'      => (float) $i->total,
        ])->values(),
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('sale-returns.index') }}"
                   class="w-9 h-9 flex items-center justify-center bg-white border-2 border-slate-200 hover:bg-gray-50 rounded-lg transition">
                    <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </a>
                <div>
                    <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Return Details</h2>
                    <p class="text-sm text-slate-500 mt-0.5">{{ $saleReturn->return_no }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('sale-returns.edit', $saleReturn) }}"
                   class="px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-lg font-black text-sm transition inline-flex items-center gap-1.5 shadow-sm">
                    Edit
                </a>
                <form method="POST" action="{{ route('sale-returns.destroy', $saleReturn) }}"
                      onsubmit="return confirm('Ye return delete karne se stock aur baqaya wapas pehle jaisa ho jayega. Pakka delete karein?')"
                      class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-4 py-2 bg-white border-2 border-red-200 text-red-600 hover:bg-red-600 hover:text-white rounded-lg font-black text-sm transition inline-flex items-center gap-1.5 shadow-sm">
                        Delete
                    </button>
                </form>
                <button type="button"
                        onclick='window.JTThermalPrinter.directPrintUrl(@json(route("sale-returns.print", $saleReturn)), @json($btReturnShowPayload))'
                        class="px-4 py-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white rounded-lg font-black text-sm transition inline-flex items-center gap-1.5 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print
                </button>
            </div>
        </div>
    </x-slot>

    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ route('sale-returns.index') }}" class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="min-w-0">
                <div class="text-base font-black text-[#0A2540] truncate">Return Details</div>
                <div class="text-[11px] text-slate-500 font-mono truncate">{{ $saleReturn->return_no }}</div>
            </div>
        </div>
        <button type="button"
                onclick='window.JTThermalPrinter.directPrintUrl(@json(route("sale-returns.print", $saleReturn)), @json($btReturnShowPayload))'
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#E11D2E] hover:bg-[#B80A1A] text-white text-xs font-black shrink-0 transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Print
        </button>
    </div>

    <div class="w-full max-w-4xl mx-auto bg-[#F1F5F9] p-3 sm:p-5 lg:-m-6 lg:p-6 pb-24 lg:pb-6 rounded-xl">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">

            {{-- Status Bar --}}
            <div class="bg-[#0A2540] text-white p-4 sm:p-5 flex justify-between items-center border-b-2 border-[#E11D2E] relative overflow-hidden">
                <div class="relative">
                    <div class="text-[10px] font-black text-blue-200 uppercase tracking-widest">Return Status</div>
                    <div class="text-lg sm:text-xl font-black mt-0.5">Processed</div>
                </div>
                <div class="text-right">
                    <div class="text-[10px] font-black text-blue-200 uppercase tracking-widest">Total Refund</div>
                    <div class="text-lg sm:text-xl font-black text-white tabular-nums">Rs. {{ number_format($saleReturn->total_return_amount, 2) }}</div>
                </div>
            </div>

            {{-- Info Grid --}}
            <div class="p-4 sm:p-6 grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 border-b border-slate-200 bg-slate-50">
                <div>
                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-0.5">Original Invoice</div>
                    <div class="font-black text-xs sm:text-sm text-[#0A2540] font-mono break-all">{{ $saleReturn->sale->invoice_no ?? 'N/A' }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-0.5">Customer</div>
                    <div class="font-black text-xs sm:text-sm text-gray-900">{{ $saleReturn->customer->name ?? 'Walk-in' }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-0.5">Date</div>
                    <div class="font-black text-xs sm:text-sm text-gray-900">{{ $saleReturn->created_at->format('d M, Y h:i A') }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-0.5">Refund Method</div>
                    <div class="font-black text-xs sm:text-sm text-[#00A651] uppercase">{{ $saleReturn->refund_method }}</div>
                </div>
            </div>

            {{-- Items --}}
            <div class="p-4 sm:p-6">
                <h3 class="font-black text-sm text-[#0A2540] mb-3 flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#E11D2E] rounded-full"></span>
                    Returned Items
                </h3>

                {{-- Mobile Item Cards --}}
                <div class="lg:hidden space-y-2">
                    @foreach($saleReturn->items as $item)
                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <div class="font-bold text-sm text-gray-900">{{ $item->product->name }}</div>
                                <div class="font-black text-sm text-[#E11D2E] tabular-nums shrink-0">Rs. {{ number_format($item->total, 2) }}</div>
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-500 font-semibold">
                                <span>Qty: <strong class="text-[#0A2540]">{{ $item->quantity }}</strong></span>
                                <span class="tabular-nums">Rate: Rs. {{ number_format($item->unit_price, 2) }}</span>
                            </div>
                        </div>
                    @endforeach
                    <div class="p-3 rounded-xl bg-red-50 border border-red-200 flex items-center justify-between">
                        <span class="text-xs font-black uppercase tracking-wider text-[#0A2540]">Total Refund Amount</span>
                        <span class="text-base font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($saleReturn->total_return_amount, 2) }}</span>
                    </div>
                </div>

                {{-- Desktop Table --}}
                <div class="hidden lg:block overflow-x-auto rounded-lg border border-slate-200">
                    <table class="w-full">
                        <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <tr>
                                <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest text-white">Product</th>
                                <th class="px-4 py-2.5 text-center text-[10px] font-black uppercase tracking-widest text-white">Qty Returned</th>
                                <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest text-white">Unit Price</th>
                                <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest text-white">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($saleReturn->items as $item)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3 font-bold text-sm text-gray-900">{{ $item->product->name }}</td>
                                <td class="px-4 py-3 text-center font-bold text-sm tabular-nums">{{ $item->quantity }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-xs text-gray-600 tabular-nums">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">Rs. {{ number_format($item->total, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50 border-t-2 border-slate-200">
                            <tr>
                                <td colspan="3" class="px-4 py-3 text-right font-black text-sm uppercase text-[#0A2540] tracking-wider">Total Refund Amount</td>
                                <td class="px-4 py-3 text-right font-black text-lg text-[#E11D2E] tabular-nums">Rs. {{ number_format($saleReturn->total_return_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Notes --}}
            @if($saleReturn->notes)
            <div class="px-6 pb-6">
                <div class="bg-slate-50 border border-slate-200 rounded-lg p-3">
                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-0.5">Notes</div>
                    <div class="text-sm text-[#0A2540] font-medium">{{ $saleReturn->notes }}</div>
                </div>
            </div>
            @endif

        </div>
    </div>
</x-app-layout>