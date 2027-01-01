{{-- resources/views/sale-returns/partials/table.blade.php --}}
@php $srListBrand = \App\Models\SiteSetting::brandContext(); @endphp
<div>
    {{-- MOBILE CARDS (< 1024px — CLEAN DATA DISPLAY FOR DRIVER & ADMIN) --}}
    <div class="lg:hidden space-y-3">
        @forelse($returns as $return)
            @php
                $badge = match($return->refund_method) {
                    'cash'   => 'bg-green-50 text-[#00A651] border border-green-200',
                    'bank'   => 'bg-blue-50 text-[#0A2540] border border-slate-200',
                    'udhaar' => 'bg-amber-50 text-amber-700 border border-amber-200',
                    default  => 'bg-gray-100 text-gray-500 border border-gray-200'
                };
                $btReturnPayload = [
                    'kind'         => 'sale',
                    'brand_name'   => $srListBrand['upper_name'],
                    'tagline'      => $srListBrand['tagline'] . ' - Sale Return',
                    'brand_phone'  => $srListBrand['phone'] ?: '',
                    'powered_by'   => $srListBrand['full_name'],
                    'invoice_no'   => $return->return_no,
                    'date'         => $return->created_at->format('d M Y, h:i A'),
                    'customer'     => $return->customer->name ?? 'Walk-in',
                    'phone'        => $return->customer->phone ?? '',
                    'payment_type' => 'RETURN (' . strtoupper($return->refund_method) . ')',
                    'discount'     => 0,
                    'total'        => (float) $return->total_return_amount,
                    'paid'         => (float) $return->total_return_amount,
                    'due'          => 0,
                    'items'        => $return->items->map(fn ($i) => [
                        'name'       => $i->product->name ?? 'Product',
                        'qty'        => (float) $i->quantity,
                        'unit'       => \App\Models\Product::cleanUnitLabel($i->product->unit ?? 'pcs'),
                        'unit_price' => (float) $i->unit_price,
                        'total'      => (float) $i->total,
                    ])->values(),
                ];
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <a href="{{ route('sale-returns.show', $return) }}" class="text-sm font-black text-[#0A2540] truncate block">
                            {{ $return->customer->name ?? 'Walk-in' }}
                        </a>
                        <div class="text-[11px] font-mono font-bold text-slate-500 mt-0.5">
                            Inv: {{ $return->sale->invoice_no ?? 'N/A' }}
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-[11px] font-mono font-black text-[#0A2540]">#{{ $return->return_no }}</div>
                        <div class="text-[11px] font-semibold text-slate-400 mt-0.5">{{ $return->created_at->format('d M, Y') }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="inline-flex items-center {{ $badge }} text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full">
                        {{ $return->refund_method }} Refund
                    </span>
                    @if(!auth()->user()->hasRole('Driver'))
                        @if($return->sale?->driver_id)
                            <span class="inline-flex items-center bg-orange-50 text-orange-700 border border-orange-200 px-2 py-0.5 rounded-full text-[10px] font-black uppercase">
                                Driver · {{ $return->sale->driver->name ?? '—' }}
                            </span>
                        @else
                            <span class="inline-flex items-center bg-green-50 text-green-700 border border-green-200 px-2 py-0.5 rounded-full text-[10px] font-black uppercase">
                                Shop
                            </span>
                        @endif
                    @endif
                </div>

                <div class="flex items-end justify-between gap-2 pt-2 border-t border-slate-100">
                    <div>
                        <div class="text-[10px] font-bold text-slate-400 uppercase">Return Amount</div>
                        <div class="text-base font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($return->total_return_amount, 2) }}</div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                onclick='window.JTThermalPrinter.directPrintUrl(@json(route("sale-returns.print", $return)), @json($btReturnPayload))'
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#E11D2E] hover:bg-[#B80A1A] text-white font-black text-[11px] transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            Print
                        </button>
                        <a href="{{ route('sale-returns.show', $return) }}"
                           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-[#0A2540] font-black text-[11px]">
                            View
                        </a>
                        <a href="{{ route('sale-returns.edit', $return) }}"
                           class="px-2.5 py-1.5 rounded-lg bg-[#0A2540] text-white font-black text-[11px]">
                            Edit
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
                <div class="text-2xl mb-2">🧾</div>
                <div class="text-sm font-black text-gray-500">No returns found</div>
                <p class="text-xs text-gray-400 mt-1">
                    {{ auth()->user()->hasRole('Driver') ? 'Aap ne abhi tak koi sale return nahi ki.' : 'Try changing filters or create a new return' }}
                </p>
            </div>
        @endforelse

        @if($returns->hasPages())
            <div class="bg-white rounded-2xl border border-slate-200 px-3 py-3 shadow-sm">{{ $returns->links() }}</div>
        @endif
    </div>

    {{-- DESKTOP TABLE (>= 1024px) --}}
    <div class="hidden lg:block bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Return #</th>
                        <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Invoice</th>
                        <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Customer</th>
                        @if(!auth()->user()->hasRole('Driver'))
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Source</th>
                        @endif
                        <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Amount</th>
                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Refund Via</th>
                        <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Date</th>
                        <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($returns as $return)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-4 py-3">
                            <span class="font-mono font-black text-xs text-[#0A2540] bg-blue-50 px-2 py-1 rounded border border-slate-200">{{ $return->return_no }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-mono font-bold text-xs text-gray-700">{{ $return->sale->invoice_no ?? 'N/A' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-sm text-gray-900">{{ $return->customer->name ?? 'Walk-in' }}</div>
                        </td>
                        @if(!auth()->user()->hasRole('Driver'))
                        <td class="px-4 py-3">
                            @if($return->sale?->driver_id)
                                <span class="inline-flex items-center gap-1 bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase border border-orange-200">
                                    Driver · {{ $return->sale->driver->name ?? '—' }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase border border-green-200">
                                    Shop
                                </span>
                            @endif
                        </td>
                        @endif
                        <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">
                            Rs. {{ number_format($return->total_return_amount, 2) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            @php
                                $badge = match($return->refund_method) {
                                    'cash' => 'bg-green-50 text-[#00A651] border border-green-200',
                                    'bank' => 'bg-blue-50 text-[#0A2540] border border-slate-200',
                                    'udhaar' => 'bg-amber-50 text-amber-700 border border-amber-200',
                                    default => 'bg-gray-100 text-gray-500 border border-gray-200'
                                };
                            @endphp
                            <span class="inline-flex items-center {{ $badge }} text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md">
                                {{ $return->refund_method }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center text-xs text-gray-600 font-semibold">
                            {{ $return->created_at->format('d M, Y') }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @php
                                $btReturnRowPayload = [
                                    'kind'         => 'sale',
                                    'brand_name'   => $srListBrand['upper_name'],
                                    'tagline'      => $srListBrand['tagline'] . ' - Sale Return',
                                    'brand_phone'  => $srListBrand['phone'] ?: '',
                                    'powered_by'   => $srListBrand['full_name'],
                                    'invoice_no'   => $return->return_no,
                                    'date'         => $return->created_at->format('d M Y, h:i A'),
                                    'customer'     => $return->customer->name ?? 'Walk-in',
                                    'phone'        => $return->customer->phone ?? '',
                                    'payment_type' => 'RETURN (' . strtoupper($return->refund_method) . ')',
                                    'discount'     => 0,
                                    'total'        => (float) $return->total_return_amount,
                                    'paid'         => (float) $return->total_return_amount,
                                    'due'          => 0,
                                    'items'        => $return->items->map(fn ($i) => [
                                        'name'       => $i->product->name ?? 'Product',
                                        'qty'        => (float) $i->quantity,
                                        'unit'       => \App\Models\Product::cleanUnitLabel($i->product->unit ?? 'pcs'),
                                        'unit_price' => (float) $i->unit_price,
                                        'total'      => (float) $i->total,
                                    ])->values(),
                                ];
                            @endphp
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <button type="button"
                                        onclick='window.JTThermalPrinter.directPrintUrl(@json(route("sale-returns.print", $return)), @json($btReturnRowPayload))'
                                        class="inline-flex items-center gap-1 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    Print
                                </button>
                                <a href="{{ route('sale-returns.show', $return) }}"
                                   class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                    View
                                </a>
                                <a href="{{ route('sale-returns.edit', $return) }}"
                                   class="inline-flex items-center gap-1 bg-slate-50 text-[#0A2540] border border-slate-300 hover:bg-[#0A2540] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('sale-returns.destroy', $return) }}"
                                      onsubmit="return confirm('Ye return delete karne se stock aur baqaya wapas pehle jaisa ho jayega. Pakka delete karein?')"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1 bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->hasRole('Driver') ? '7' : '8' }}" class="px-6 py-16 text-center">
                            <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                                <span class="text-3xl">🧾</span>
                            </div>
                            <div class="text-lg font-black text-gray-500">No returns found</div>
                            <p class="text-sm text-gray-400 mt-1">
                                @if(auth()->user()->hasRole('Driver'))
                                    Aap ne abhi tak koi sale return nahi ki.
                                @else
                                    Try changing filters or create a new return
                                @endif
                            </p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($returns->hasPages())
        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $returns->links() }}</div>
        @endif
    </div>
</div>