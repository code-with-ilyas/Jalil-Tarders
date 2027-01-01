<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">Sale {{ $sale->invoice_no }}</h2>
                <p class="text-sm text-slate-500">{{ $sale->created_at->format('d M, Y H:i') }}</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @can('view sale returns')
                    <a href="{{ route('sale-returns.create', ['sale_id' => $sale->id]) }}"
                       class="px-4 py-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white rounded-lg font-black text-sm shadow-md transition">
                        + Return Items
                    </a>
                @endcan
                @if($sale->due_amount > 0 && $sale->customer)
                    <button type="button"
                            onclick="openReceivePaymentModal({ customerId: {{ $sale->customer->id }}, customerName: @js($sale->customer->name), dueAmount: {{ (float) $sale->due_amount }} })"
                            class="px-4 py-2 bg-[#00A651] hover:bg-[#007A3D] text-white rounded-lg font-black text-sm shadow-md transition">
                        + Receive Payment
                    </button>
                @endif
                <a href="{{ route('driver.sales') }}" class="px-4 py-2 bg-white border-2 border-slate-200 hover:bg-gray-50 text-[#0A2540] rounded-lg font-bold text-sm transition">Back</a>
                <button type="button" onclick="btPrintThisSale()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white rounded-lg font-black text-sm shadow-md transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print
                </button>
            </div>
        </div>
    </x-slot>

    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ route('driver.sales') }}" class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="min-w-0">
                <div class="text-base font-black text-[#0A2540] truncate">{{ $sale->invoice_no }}</div>
                <div class="text-[11px] text-slate-500">{{ $sale->created_at->format('d M, Y H:i') }}</div>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @can('view sale returns')
                <a href="{{ route('sale-returns.create', ['sale_id' => $sale->id]) }}"
                   class="px-2 py-1.5 rounded-full bg-[#E11D2E] text-white text-xs font-black">
                    + Return
                </a>
            @endcan
            <button type="button" onclick="btPrintThisSale()" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#E11D2E] text-white text-xs font-black">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Print
            </button>
        </div>
    </div>

    <div class="py-4 lg:py-6 bg-[#F1F5F9] lg:-m-6 lg:p-6 px-3 pb-24 lg:pb-6 rounded-xl">
        <div class="max-w-4xl mx-auto lg:px-8 space-y-4">
            @if(session('success'))
                <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-center justify-between gap-3 flex-wrap shadow-sm">
                    <span>{{ session('success') }}</span>
                    @if(session('print_payment_id'))
                        <a href="{{ route('payments.print', ['payment' => session('print_payment_id'), 'back' => url()->current()]) }}"
                           class="px-3.5 py-1.5 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white font-black text-xs transition">
                            Print Receipt →
                        </a>
                    @endif
                </div>
            @endif
            <div class="bg-white p-6 rounded-2xl shadow-lg border border-slate-200 grid grid-cols-2 gap-4">
                <div><span class="text-xs font-bold text-slate-500 uppercase">Customer</span><div class="font-black text-[#0A2540]">{{ $sale->customer->name ?? 'Walk-in' }}</div></div>
                <div><span class="text-xs font-bold text-slate-500 uppercase">Payment Type</span><div class="font-black uppercase text-[#0A2540]">{{ $sale->payment_type }}</div></div>
                <div><span class="text-xs font-bold text-slate-500 uppercase">Total</span><div class="font-black text-[#0A2540]">Rs. {{ number_format($sale->total_amount, 2) }}</div></div>
                <div><span class="text-xs font-bold text-[#00A651] uppercase">Paid</span><div class="font-black text-[#00A651]">Rs. {{ number_format($sale->paid_amount, 2) }}</div></div>
                <div><span class="text-xs font-bold text-red-700 uppercase">Due</span><div class="font-black text-[#E11D2E]">Rs. {{ number_format($sale->due_amount, 2) }}</div></div>
            </div>

            {{-- Items Mobile Cards (< 1024px) --}}
            <div class="lg:hidden space-y-2.5">
                @foreach($sale->items as $idx => $item)
                <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-sm font-black text-[#0A2540] truncate">#{{ $idx + 1 }} {{ $item->product->name ?? 'Product' }}</div>
                        <div class="text-xs font-semibold text-slate-500 mt-0.5">
                            {{ $item->quantity }} {{ \App\Models\Product::cleanUnitLabel($item->unit) }} × Rs. {{ number_format($item->unit_price, 2) }}
                        </div>
                    </div>
                    <div class="text-sm font-black text-[#0A2540] tabular-nums shrink-0">Rs. {{ number_format($item->total, 2) }}</div>
                </div>
                @endforeach
            </div>

            {{-- Items Desktop Table (>= 1024px) --}}
            <div class="hidden lg:block bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
                <table class="w-full">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-black uppercase text-white">Product</th>
                            <th class="px-6 py-3 text-right text-xs font-black uppercase text-white">Qty</th>
                            <th class="px-6 py-3 text-right text-xs font-black uppercase text-white">Price</th>
                            <th class="px-6 py-3 text-right text-xs font-black uppercase text-white">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($sale->items as $item)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-3 font-bold text-gray-900">{{ $item->product->name }}</td>
                            <td class="px-6 py-3 text-right font-bold text-gray-700">{{ $item->quantity }} {{ \App\Models\Product::cleanUnitLabel($item->unit) }}</td>
                            <td class="px-6 py-3 text-right text-gray-700">Rs. {{ number_format($item->unit_price, 2) }}</td>
                            <td class="px-6 py-3 text-right font-black text-[#0A2540]">Rs. {{ number_format($item->total, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('payments.partials.receive-modal')
    @php
        $saleBrand = \App\Models\SiteSetting::brandContext($sale->tenant_id ?? null);
        $btSalePayload = [
            'kind'         => 'sale',
            'brand_name'   => $saleBrand['upper_name'],
            'tagline'      => $saleBrand['tagline'] . ' - Driver Sales',
            'brand_phone'  => $saleBrand['phone'] ?: '',
            'powered_by'   => $saleBrand['full_name'],
            'invoice_no'   => $sale->invoice_no,
            'date'         => $sale->created_at->format('d M Y, h:i A'),
            'driver'       => $sale->driver?->name ?? auth()->user()->name,
            'vehicle'      => $sale->location?->name ?? '',
            'customer'     => $sale->customer->name ?? 'Walk-in Customer',
            'phone'        => $sale->customer_phone ?: ($sale->customer->phone ?? ''),
            'payment_type' => $sale->payment_type,
            'discount'     => (float) ($sale->discount ?? 0),
            'total'        => (float) $sale->total_amount,
            'paid'         => (float) $sale->paid_amount,
            'due'          => (float) $sale->due_amount,
            'items'        => $sale->items->map(fn ($i) => [
                'name'       => $i->product->name ?? 'Product',
                'qty'        => (float) $i->quantity,
                'unit'       => \App\Models\Product::cleanUnitLabel($i->unit),
                'unit_price' => (float) $i->unit_price,
                'total'      => (float) $i->total,
            ])->values(),
        ];
    @endphp
    <script>
        function btPrintThisSale() {
            const payload = @json($btSalePayload);
            if (window.JTThermalPrinter && window.JTThermalPrinter.getMode() !== 'browser') {
                window.JTThermalPrinter.printReceipt(payload, () => window.print());
            } else {
                window.print();
            }
        }
    </script>
    @if(request('print'))
        <script>window.addEventListener('load', () => btPrintThisSale());</script>
    @endif
</x-app-layout>