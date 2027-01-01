<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('sale-returns.index') }}"
               class="w-9 h-9 flex items-center justify-center bg-white border-2 border-slate-200 hover:bg-gray-50 rounded-lg transition">
                <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">New Sale Return</h2>
                <p class="text-sm text-slate-500 mt-0.5">Search invoice to start a return</p>
            </div>
        </div>
    </x-slot>

    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ route('sale-returns.index') }}" class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="min-w-0">
                <div class="text-base font-black text-[#0A2540] truncate">New Sale Return</div>
                <div class="text-[11px] text-slate-500">Invoice select karein ya search karein</div>
            </div>
        </div>
    </div>

    <div class="w-full max-w-5xl mx-auto bg-[#F1F5F9] p-3 sm:p-5 lg:-m-6 lg:p-6 pb-24 lg:pb-6 rounded-xl">

        @if($errors->any())
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 p-3 rounded-xl font-semibold text-xs sm:text-sm mb-4">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- STEP 1: Search Invoice --}}
        <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-lg border border-slate-200 mb-4">
            <div class="hidden sm:block h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E] -mt-6 -mx-6 mb-5 rounded-t-2xl"></div>
            <form method="GET" action="{{ route('sale-returns.create') }}" class="flex flex-col sm:flex-row gap-3 sm:items-center">
                <div class="flex-1 w-full">
                    <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Original Invoice Number</label>
                    <input type="text" name="invoice_no" value="{{ $invoiceNo }}" placeholder="e.g. INV-01"
                           class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none font-semibold text-sm transition bg-slate-50 focus:bg-white text-gray-900" required>
                </div>
                <button type="submit" class="w-full sm:w-auto sm:mt-5 bg-[#0A2540] hover:bg-[#123A62] text-white px-5 py-2.5 rounded-xl font-black text-sm transition-all duration-300 shadow-lg shadow-slate-300">
                    Find Sale
                </button>
            </form>

            @if(isset($recentSales) && $recentSales->count() > 0 && !$sale)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Recent Invoices (Tap to Select)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                        @foreach($recentSales as $rs)
                            <a href="{{ route('sale-returns.create', ['sale_id' => $rs->id]) }}"
                               class="flex items-center justify-between gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white hover:border-[#0A2540] transition">
                                <div class="min-w-0">
                                    <div class="font-black text-xs text-[#0A2540] font-mono truncate">{{ $rs->invoice_no }}</div>
                                    <div class="text-[11px] font-semibold text-gray-600 truncate">{{ $rs->customer->name ?? 'Walk-in Customer' }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $rs->created_at->format('d M, Y') }}</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="font-black text-xs text-[#0A2540] tabular-nums">Rs. {{ number_format($rs->total_amount, 0) }}</div>
                                    <span class="inline-block text-[10px] font-black text-[#E11D2E]">Select →</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- STEP 2: Show Items --}}
        @if($sale)
            <form method="POST" action="{{ route('sale-returns.store') }}" class="bg-white p-4 sm:p-6 rounded-2xl shadow-lg border border-slate-200 space-y-5">
                @csrf
                <input type="hidden" name="sale_id" value="{{ $sale->id }}">

                {{-- Sale Info --}}
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pb-4 border-b-2 border-slate-200">
                    <div>
                        <div class="font-black text-base sm:text-lg text-[#0A2540] font-mono">{{ $sale->invoice_no }}</div>
                        <div class="text-xs text-gray-500 font-semibold mt-0.5">{{ $sale->customer->name ?? 'Walk-in Customer' }} · {{ $sale->created_at->format('d M, Y') }}</div>
                    </div>
                    <div class="sm:text-right">
                        <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Original Total</div>
                        <div class="font-black text-[#0A2540] text-lg tabular-nums">Rs. {{ number_format($sale->total_amount, 2) }}</div>
                    </div>
                </div>

                {{-- Items List (Single Form Input Per Item: Mobile Card + Desktop Table Row) --}}
                <div class="rounded-xl border border-slate-200 overflow-hidden">
                    <div class="hidden lg:grid lg:grid-cols-12 gap-3 px-4 py-2.5 bg-[#0A2540] text-white border-b-2 border-[#E11D2E] text-[10px] font-black uppercase tracking-widest">
                        <div class="col-span-5">Product</div>
                        <div class="col-span-1 text-center">Bought</div>
                        <div class="col-span-2 text-center">Returned</div>
                        <div class="col-span-2 text-center text-red-100">Return Qty</div>
                        <div class="col-span-2 text-right">Price</div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach($sale->items as $index => $item)
                            @php
                                $alreadyReturned = $sale->getReturnedQuantity($item->id);
                                $availableToReturn = $item->quantity - $alreadyReturned;
                            @endphp
                            <div class="p-3 lg:px-6 lg:py-3 {{ $availableToReturn <= 0 ? 'opacity-50 bg-slate-50' : 'bg-white hover:bg-slate-50' }} transition lg:grid lg:grid-cols-12 lg:items-center gap-3">
                                {{-- Product --}}
                                <div class="lg:col-span-5 mb-2 lg:mb-0">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-bold text-sm text-gray-900">{{ $item->product->name }}</div>
                                            @if($item->product->sku)
                                                <div class="text-[10px] text-gray-500 font-mono">{{ $item->product->sku }}</div>
                                            @endif
                                        </div>
                                        <div class="lg:hidden font-black text-xs text-[#0A2540] shrink-0 tabular-nums">
                                            Rs. {{ number_format($item->unit_price, 0) }}
                                        </div>
                                    </div>
                                </div>

                                {{-- Bought & Returned Badges --}}
                                <div class="lg:col-span-1 flex lg:block items-center justify-between text-xs lg:text-center mb-1 lg:mb-0">
                                    <span class="lg:hidden text-[10px] font-bold text-slate-400 uppercase">Bought</span>
                                    <span class="font-bold text-sm text-gray-700 tabular-nums">{{ $item->quantity }}</span>
                                </div>

                                <div class="lg:col-span-2 flex lg:block items-center justify-between text-xs lg:text-center mb-2 lg:mb-0">
                                    <span class="lg:hidden text-[10px] font-bold text-slate-400 uppercase">Already Returned</span>
                                    <span class="font-bold text-sm text-[#0A2540] tabular-nums">{{ $alreadyReturned }}</span>
                                </div>

                                {{-- Single Return Qty Input --}}
                                <div class="lg:col-span-2 flex items-center justify-between lg:justify-center gap-2 pt-2 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                                    <span class="lg:hidden text-xs font-black text-[#0A2540]">Return Qty (Max: {{ $availableToReturn }})</span>
                                    <input type="hidden" name="items[{{ $index }}][sale_item_id]" value="{{ $item->id }}">
                                    @if($availableToReturn > 0)
                                        <input type="number" step="0.01" name="items[{{ $index }}][quantity]" max="{{ $availableToReturn }}" min="0" value="" placeholder=""
                                               class="w-24 text-center border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 rounded-lg p-1.5 font-black text-sm bg-slate-50 focus:bg-white text-gray-900 outline-none tabular-nums">
                                    @else
                                        <span class="inline-flex bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider">Fully Returned</span>
                                        <input type="hidden" name="items[{{ $index }}][quantity]" value="0">
                                    @endif
                                </div>

                                {{-- Desktop Unit Price --}}
                                <div class="hidden lg:block lg:col-span-2 text-right font-bold text-sm text-gray-700 tabular-nums">
                                    Rs. {{ number_format($item->unit_price, 2) }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Refund Details --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t-2 border-slate-200">
                    <div>
                        <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Refund Method</label>
                        <select name="refund_method"
                                class="w-full px-4 py-2.5 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                            <option value="cash">Cash Refund</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="udhaar">Adjust in Udhaar</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-black text-[#0A2540] uppercase tracking-widest mb-1.5">Notes (Optional)</label>
                        <input type="text" name="notes" placeholder="Reason for return..."
                               class="w-full px-4 py-2.5 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-semibold text-sm">
                    </div>
                </div>

                {{-- Submit --}}
                <div class="pt-4 border-t-2 border-slate-200 flex justify-end">
                    <button type="submit"
                            class="bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-2.5 rounded-lg font-black shadow-lg shadow-green-200 transition-all duration-300 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        Process Return
                    </button>
                </div>
            </form>
        @if(!empty($invoiceMatches) && $invoiceMatches->count())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg p-4 mb-4">
                <div class="font-black text-sm text-[#0A2540] mb-2">Matching invoices — select karein</div>
                <div class="flex flex-wrap gap-2">
                    @foreach($invoiceMatches as $match)
                        <a href="{{ route('sale-returns.create', ['invoice_no' => $match->invoice_no]) }}" class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 font-mono text-xs font-bold text-[#0A2540] hover:bg-slate-100">{{ $match->invoice_no }} · {{ $match->customer->name ?? 'Walk-in' }} · Rs. {{ number_format($match->total_amount, 0) }}</a>
                    @endforeach
                </div>
            </div>
        @endif

        @elseif($invoiceNo)
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg font-bold text-sm flex items-start gap-2">
                <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>Is invoice number ke sath koi sale nahi mili. Dobara check karein.</span>
            </div>
        @endif
    </div>
</x-app-layout>