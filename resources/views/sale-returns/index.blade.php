<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Sale Returns</h2>
                <p class="text-sm text-slate-500 mt-1">
                    @if(auth()->user()->hasRole('Driver'))
                        Aapki sale returns
                    @else
                        Manage all returned invoices
                    @endif
                </p>
            </div>
            <a href="{{ route('sale-returns.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                New Return
            </a>
        </div>
    </x-slot>

    {{-- Mobile Header (visible for Driver & Admin < 1024px) --}}
    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ auth()->user()->hasRole('Driver') ? route('driver.dashboard') : route('dashboard') }}"
               class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="min-w-0">
                <div class="text-base font-black text-[#0A2540] leading-tight truncate">Sale Returns</div>
                <div class="text-[11px] font-semibold text-slate-500 truncate">
                    {{ auth()->user()->hasRole('Driver') ? 'Aapki sale returns' : 'Manage returned invoices' }}
                </div>
            </div>
        </div>
        <a href="{{ route('sale-returns.create') }}"
           class="px-3 py-1.5 rounded-full bg-[#E11D2E] text-white text-xs font-black shrink-0 shadow-sm">
            + New Return
        </a>
    </div>

    <div class="space-y-4 sm:space-y-5 bg-[#F1F5F9] p-3 sm:p-5 lg:-m-6 lg:p-6 pb-24 lg:pb-6 rounded-xl" x-data="liveSaleReturnSearch()" x-init="init()">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm flex items-start gap-2">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Source filters --}}
        @if(!auth()->user()->hasRole('Driver'))
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('sale-returns.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition border-2
                      {{ !request('source') ? 'bg-[#0A2540] text-white border-[#0A2540] shadow-lg shadow-slate-300' : 'bg-white border-slate-200 text-[#0A2540] hover:bg-gray-50' }}">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 10h16M4 14h16M4 18h10"></path></svg>
                All Returns
            </a>
            <a href="{{ route('sale-returns.index', ['source' => 'driver']) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition border-2
                      {{ request('source') === 'driver' ? 'bg-orange-500 text-white border-orange-500 shadow-lg shadow-orange-200' : 'bg-white border-orange-300 text-orange-600 hover:bg-orange-50' }}">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                Driver Returns
            </a>
            <a href="{{ route('sale-returns.index', ['source' => 'shop']) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition border-2
                      {{ request('source') === 'shop' ? 'bg-[#00A651] text-white border-[#00A651] shadow-lg shadow-green-200' : 'bg-white border-green-300 text-green-700 hover:bg-green-50' }}">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Shop Returns
            </a>
        </div>
        @endif

        {{-- Summary Cards (Clean 2-Column Symmetrical Boxes on Both Mobile & Desktop) --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Total Returns</div>
                <div class="text-lg sm:text-2xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($totalReturnsAmount, 0) }}</div>
                <div class="text-[10px] font-semibold text-gray-400 mt-1">{{ $totalReturnsCount }} return invoices</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Today's Returns</div>
                <div class="text-lg sm:text-2xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($todayReturnsAmount, 0) }}</div>
                <div class="text-[10px] font-semibold text-gray-400 mt-1">{{ $todayReturnsCount }} return invoices</div>
            </div>
        </div>

        {{-- LIVE SEARCH --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-4 sm:p-5">
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-[#0A2540]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </span>
                    <input type="text"
                           x-model="search"
                           @input.debounce.300ms="doSearch()"
                           placeholder="Search by Return #, Invoice, or Customer... (results update as you type)"
                           class="w-full pl-12 pr-12 py-3.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">

                    <span x-show="loading" class="absolute right-4 top-1/2 -translate-y-1/2 text-[#E11D2E]" style="display: none;">
                        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>

                    <button x-show="search.length > 0"
                            @click="search = ''; doSearch()"
                            type="button"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#E11D2E] transition"
                            style="display: none;">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="text-[10px] font-bold text-[#0A2540] uppercase tracking-widest">From Date</label>
                        <input type="date" x-model="fromDate" @change="doSearch()"
                               class="w-full mt-1 px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-semibold text-sm">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-[#0A2540] uppercase tracking-widest">To Date</label>
                        <input type="date" x-model="toDate" @change="doSearch()"
                               class="w-full mt-1 px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-semibold text-sm">
                    </div>
                </div>

                <div x-show="search.length > 0 || fromDate || toDate" class="mt-2 text-xs text-gray-500 font-semibold" style="display: none;">
                    <span x-text="resultCount"></span> result(s) found
                    <template x-if="search.length > 0">
                        <span> for "<span x-text="search" class="text-[#0A2540] font-bold"></span>"</span>
                    </template>
                </div>
            </div>
        </div>

        {{-- RESULTS --}}
        <div id="return-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200">
            @include('sale-returns.partials.table', ['returns' => $returns])
        </div>

        {{-- Floating Mobile New Return Button --}}
        <a href="{{ route('sale-returns.create') }}"
           class="lg:hidden fixed z-30 h-11 px-5 rounded-full bg-[#E11D2E] text-white font-black text-xs inline-flex items-center gap-2 shadow-xl"
           style="bottom: 72px; left: 50%; transform: translateX(-50%); white-space: nowrap;">
            + Add New Return
        </a>
    </div>

{{-- PRINT MODAL — compact, overlay, does not take over full page --}}
@if($saleReturnForPrint)
<div id="print-modal"
     class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/60 backdrop-blur-sm p-3 sm:p-6"
     style="display:none;">

    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl
                overflow-hidden border border-slate-200
                flex flex-col"
         style="max-height:88vh;">

        {{-- HEADER --}}
        <div class="bg-[#0A2540] px-5 py-3 border-b-2 border-[#E11D2E]
                    flex justify-between items-center shrink-0">
            <div>
                <h3 class="font-black text-base text-white">Sale Return Print Preview</h3>
                <p class="text-[11px] text-blue-200 mt-0.5">
                    Return No: {{ $saleReturnForPrint->return_no }}
                </p>
            </div>

            <button type="button"
                    onclick="closePrintModal()"
                    class="text-blue-200 hover:text-white transition p-2"
                    title="Close Preview">
                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          stroke-width="2"
                          d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        {{-- PREVIEW --}}
        <div class="flex-1 overflow-y-auto bg-gray-100 p-4">

            {{-- THERMAL PREVIEW --}}
            <div class="flex justify-center">
                <div id="print-receipt"
                     style="width:80mm; max-width:100%; padding:12px;
                            background:white; color:#000;
                            font-family:'Courier New',monospace;
                            font-weight:700; font-size:10px;
                            line-height:1.4;
                            box-shadow:0 2px 12px rgba(0,0,0,.12);">

                    @php $srBrand = \App\Models\SiteSetting::brandContext($saleReturnForPrint->tenant_id ?? null); @endphp
                    @if($srBrand['logo_url'])
                    <div style="text-align:center; margin-bottom:5px;">
                        <img src="{{ $srBrand['logo_url'] }}"
                             alt="{{ $srBrand['full_name'] }}"
                             style="display:inline-block;width:55px;height:55px;
                                    border-radius:50%;border:1.5px solid #000;
                                    padding:2px;object-fit:cover;">
                    </div>
                    @endif

                    <div style="text-align:center;font-size:16px;
                                font-weight:900;letter-spacing:1px;">
                        {{ $srBrand['upper_name'] }}
                    </div>

                    <div style="text-align:center;font-size:9px;
                                letter-spacing:1.5px;">
                        {{ $srBrand['upper_tagline'] }}
                    </div>
                    @if($srBrand['phone'])
                    <div style="text-align:center;font-size:8px;margin-top:2px;">{{ $srBrand['phone'] }}</div>
                    @endif

                    <div style="text-align:center;font-size:11px;
                                font-weight:900;margin-top:6px;
                                padding:4px 0;border-top:2px solid #000;
                                border-bottom:2px solid #000;">
                        SALE RETURN RECEIPT
                    </div>

                    <div style="margin-top:7px;font-size:10px;">
                        <div style="display:flex;justify-content:space-between;margin:3px 0;">
                            <span>Return No:</span>
                            <span>{{ $saleReturnForPrint->return_no }}</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin:3px 0;">
                            <span>Date:</span>
                            <span>{{ $saleReturnForPrint->created_at->format('d M, Y h:i A') }}</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin:3px 0;">
                            <span>Invoice:</span>
                            <span>{{ $saleReturnForPrint->sale->invoice_no ?? 'N/A' }}</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin:3px 0;gap:5px;">
                            <span>Customer:</span>
                            <span style="text-align:right;">{{ $saleReturnForPrint->customer->name ?? 'Walk-in' }}</span>
                        </div>
                        @if($saleReturnForPrint->customer && $saleReturnForPrint->customer->phone)
                        <div style="display:flex;justify-content:space-between;margin:3px 0;">
                            <span>Contact:</span>
                            <span>{{ $saleReturnForPrint->customer->phone }}</span>
                        </div>
                        @endif
                        <div style="display:flex;justify-content:space-between;margin:3px 0;">
                            <span>Processed By:</span>
                            <span>{{ $saleReturnForPrint->createdBy->name ?? 'Admin' }}</span>
                        </div>
                    </div>

                    <div style="border-top:1px dashed #000;margin:7px 0;"></div>

                    <table style="width:100%;border-collapse:collapse;font-size:9px;table-layout:fixed;">
                        <thead>
                            <tr>
                                <th style="text-align:left;width:45%;padding:3px 1px;border-top:2px solid #000;border-bottom:2px solid #000;">Item</th>
                                <th style="text-align:center;width:12%;padding:3px 1px;border-top:2px solid #000;border-bottom:2px solid #000;">Qty</th>
                                <th style="text-align:right;width:20%;padding:3px 1px;border-top:2px solid #000;border-bottom:2px solid #000;">Rate</th>
                                <th style="text-align:right;width:23%;padding:3px 1px;border-top:2px solid #000;border-bottom:2px solid #000;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($saleReturnForPrint->items as $item)
                            <tr>
                                <td style="padding:3px 1px;vertical-align:top;border-bottom:1px dotted #000;">
                                    <div style="font-weight:900;">{{ $item->product->name }}</div>
                                    @if($item->product->sku)
                                    <div style="font-size:8px;">SKU: {{ $item->product->sku }}</div>
                                    @endif
                                </td>
                                <td style="padding:3px 1px;text-align:center;border-bottom:1px dotted #000;">
                                    {{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }}
                                </td>
                                <td style="padding:3px 1px;text-align:right;border-bottom:1px dotted #000;">
                                    {{ number_format($item->unit_price, 2) }}
                                </td>
                                <td style="padding:3px 1px;text-align:right;border-bottom:1px dotted #000;">
                                    {{ number_format($item->total, 2) }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div style="border-top:1px dashed #000;margin:7px 0;"></div>

                    <div style="font-size:10px;">
                        <div style="display:flex;justify-content:space-between;margin:3px 0;">
                            <span>Total Items</span>
                            <span>{{ $saleReturnForPrint->items->count() }}</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin:3px 0;">
                            <span>Total Quantity</span>
                            <span>{{ rtrim(rtrim(number_format($saleReturnForPrint->items->sum('quantity'), 2, '.', ''), '0'), '.') }}</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;
                                    border-top:2px solid #000;border-bottom:2px solid #000;
                                    padding:6px 0;margin:5px 0;font-size:12px;">
                            <strong>TOTAL REFUND</strong>
                            <strong>Rs. {{ number_format($saleReturnForPrint->total_return_amount, 2) }}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin:3px 0;">
                            <span>Refund Method</span>
                            <span style="text-transform:uppercase;">{{ $saleReturnForPrint->refund_method }}</span>
                        </div>
                    </div>

                    @if($saleReturnForPrint->notes)
                    <div style="border-top:1px dashed #000;margin:7px 0;"></div>
                    <div style="border:1px dashed #000;padding:5px;font-size:9px;">
                        <strong>NOTES</strong>
                        <div>{{ $saleReturnForPrint->notes }}</div>
                    </div>
                    @endif

                    <div style="border-top:3px double #000;margin:9px 0;"></div>

                    <div style="text-align:center;">
                        <div style="display:inline-block;border:2px solid #000;
                                    padding:3px 8px;font-size:9px;">
                            RETURN PROCESSED
                        </div>
                        <div style="font-size:11px;font-weight:900;margin-top:5px;">
                            Thank you for your business!
                        </div>
                        <div style="font-size:8px;margin-top:3px;">
                            Powered by {{ $srBrand['full_name'] }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- A4 hidden in screen preview --}}
            <div id="sale-return-a4" class="hidden">
                <div class="a4-invoice">
                    <div class="a4-header">
                        @if($srBrand['logo_url'])
                            <img src="{{ $srBrand['logo_url'] }}" alt="{{ $srBrand['full_name'] }}" class="a4-logo">
                        @endif
                        <h1>{{ $srBrand['upper_name'] }}</h1>
                        <p>{{ $srBrand['upper_tagline'] }}</p>
                        @if($srBrand['phone'] || $srBrand['email'] || $srBrand['address'])
                            <p style="font-size:10px;letter-spacing:0;margin-top:2px;">{{ collect([$srBrand['phone'], $srBrand['email'], $srBrand['address']])->filter()->implode(' · ') }}</p>
                        @endif
                        <div class="a4-heading">SALE RETURN INVOICE</div>
                    </div>

                    <div class="a4-info">
                        <div class="a4-info-box">
                            <h3>RETURN DETAILS</h3>
                            <p><strong>Return No:</strong> {{ $saleReturnForPrint->return_no }}</p>
                            <p><strong>Date:</strong> {{ $saleReturnForPrint->created_at->format('d M, Y h:i A') }}</p>
                            <p><strong>Original Invoice:</strong> {{ $saleReturnForPrint->sale->invoice_no ?? 'N/A' }}</p>
                            <p><strong>Processed By:</strong> {{ $saleReturnForPrint->createdBy->name ?? 'Admin' }}</p>
                        </div>
                        <div class="a4-info-box">
                            <h3>CUSTOMER DETAILS</h3>
                            <p><strong>Customer:</strong> {{ $saleReturnForPrint->customer->name ?? 'Walk-in' }}</p>
                            @if($saleReturnForPrint->customer && $saleReturnForPrint->customer->phone)
                                <p><strong>Contact:</strong> {{ $saleReturnForPrint->customer->phone }}</p>
                            @endif
                            <p><strong>Refund Method:</strong> {{ strtoupper($saleReturnForPrint->refund_method) }}</p>
                        </div>
                    </div>

                    <h3 class="a4-section-title">RETURNED PRODUCTS</h3>
                    <table class="a4-table">
                        <thead>
                            <tr>
                                <th style="width:7%;">#</th>
                                <th style="width:43%;text-align:left;">Product Description</th>
                                <th style="width:15%;">Quantity</th>
                                <th style="width:17%;">Unit Rate</th>
                                <th style="width:18%;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($saleReturnForPrint->items as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td style="text-align:left;">
                                    <strong>{{ $item->product->name }}</strong>
                                    @if($item->product->sku)
                                        <div class="a4-sku">SKU: {{ $item->product->sku }}</div>
                                    @endif
                                </td>
                                <td>{{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }}</td>
                                <td>Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td><strong>Rs. {{ number_format($item->total, 2) }}</strong></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="a4-summary">
                        <div class="a4-summary-row">
                            <span>Total Items</span>
                            <strong>{{ $saleReturnForPrint->items->count() }}</strong>
                        </div>
                        <div class="a4-summary-row">
                            <span>Total Quantity</span>
                            <strong>{{ rtrim(rtrim(number_format($saleReturnForPrint->items->sum('quantity'), 2, '.', ''), '0'), '.') }}</strong>
                        </div>
                        <div class="a4-summary-row a4-grand-total">
                            <span>TOTAL REFUND</span>
                            <strong>Rs. {{ number_format($saleReturnForPrint->total_return_amount, 2) }}</strong>
                        </div>
                        <div class="a4-summary-row">
                            <span>Refund Method</span>
                            <strong>{{ strtoupper($saleReturnForPrint->refund_method) }}</strong>
                        </div>
                    </div>

                    @if($saleReturnForPrint->notes)
                    <div class="a4-notes">
                        <strong>NOTES</strong>
                        <p>{{ $saleReturnForPrint->notes }}</p>
                    </div>
                    @endif

                    <div class="a4-signatures">
                        <div><span></span><p>Customer Signature</p></div>
                        <div><span></span><p>Authorized Signature</p></div>
                    </div>

                    <div class="a4-footer">
                        <strong>RETURN PROCESSED</strong>
                        <p>Thank you for your business!</p>
                        <small>Powered by {{ $srBrand['full_name'] }}</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- ACTION BUTTONS --}}
        <div class="p-4 bg-slate-50 border-t border-slate-200 shrink-0">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <button type="button" onclick="printReceipt()"
                        class="bg-[#E11D2E] hover:bg-[#B80A1A]
                               text-white py-3 px-4 rounded-xl font-black
                               text-sm shadow-lg shadow-red-200 transition flex items-center
                               justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                    </svg>
                    THERMAL PRINT (80mm)
                </button>

                <button type="button" onclick="printA4Receipt()"
                        class="bg-[#0A2540] hover:bg-[#123A62]
                               text-white py-3 px-4 rounded-xl font-black
                               text-sm shadow-lg shadow-slate-300 transition flex items-center
                               justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 3h7l5 5v13H7z M14 3v5h5 M10 13h6 M10 17h6"></path>
                    </svg>
                    A4 PRINT (HP LASERJET)
                </button>
            </div>
            <p class="text-center text-xs text-gray-500 mt-2">
                Select preferred printer format. The modal will close automatically after printing.
            </p>
        </div>
    </div>
</div>

<style>
    .a4-invoice { width:100%; background:#fff; color:#111; font-family:Arial, Helvetica, sans-serif; font-size:13px; padding:15px; }
    .a4-header { text-align:center; border-bottom:2px solid #222; padding-bottom:18px; }
    .a4-logo { width:75px; height:75px; object-fit:cover; border-radius:50%; border:2px solid #222; padding:3px; }
    .a4-header h1 { font-size:27px; font-weight:900; letter-spacing:2px; margin-top:8px; }
    .a4-header > p { font-size:12px; letter-spacing:3px; margin-top:4px; }
    .a4-heading { display:inline-block; margin-top:18px; padding:9px 30px; border:2px solid #222; font-size:17px; font-weight:900; letter-spacing:1.5px; }
    .a4-info { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin:25px 0; }
    .a4-info-box { border:1px solid #bbb; padding:15px; line-height:1.9; overflow-wrap:anywhere; }
    .a4-info-box h3 { font-size:12px; font-weight:900; border-bottom:1px solid #aaa; padding-bottom:7px; margin-bottom:8px; }
    .a4-info-box p { margin:3px 0; }
    .a4-section-title { font-size:14px; font-weight:900; margin:20px 0 10px; }
    .a4-table { width:100%; border-collapse:collapse; table-layout:fixed; font-size:12px; }
    .a4-table th { background:#eee; border:1px solid #555; padding:11px 7px; text-align:center; font-weight:900; }
    .a4-table td { border:1px solid #bbb; padding:11px 7px; text-align:center; overflow-wrap:anywhere; vertical-align:top; }
    .a4-sku { font-size:10px; color:#555; margin-top:4px; }
    .a4-summary { width:55%; margin:20px 0 20px auto; border-top:2px solid #333; }
    .a4-summary-row { display:flex; justify-content:space-between; gap:15px; padding:9px 10px; border-bottom:1px solid #ccc; }
    .a4-grand-total { font-size:17px; font-weight:900; background:#eee; border-top:2px solid #222; border-bottom:2px solid #222; padding:13px 10px; }
    .a4-notes { border:1px dashed #555; padding:12px; margin-top:20px; overflow-wrap:anywhere; }
    .a4-notes p { margin-top:7px; }
    .a4-signatures { display:flex; justify-content:space-between; gap:50px; margin-top:75px; text-align:center; }
    .a4-signatures > div { flex:1; }
    .a4-signatures span { display:block; border-top:1px solid #333; margin-bottom:8px; }
    .a4-signatures p { font-size:11px; font-weight:700; }
    .a4-footer { text-align:center; border-top:1px solid #aaa; margin-top:35px; padding-top:15px; line-height:1.8; }
    .a4-footer strong { font-size:14px; letter-spacing:1px; }

    @media print {
        .a4-table tr { break-inside: avoid; }
    }
</style>

<script>
    /* ---------- MODAL CONTROL (no page reload!) ---------- */
    function openPrintModal() {
        const modal = document.getElementById('print-modal');
        if (modal) modal.style.display = 'flex';
    }

    function closePrintModal() {
        const modal = document.getElementById('print-modal');
        if (modal) modal.style.display = 'none';
    }

    /* Direct print immediately without showing preview modal */
    document.addEventListener('DOMContentLoaded', function () {
        closePrintModal();
        printReceipt();
    });

    /* Optional: click backdrop to close */
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('print-modal');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closePrintModal();
            });
        }
    });

    /* ---------- PRINT ENGINE ---------- */
    function createPrintFrame(content, type, onDone) {
        const iframe = document.createElement('iframe');
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        iframe.style.opacity = '0';
        iframe.style.pointerEvents = 'none';
        iframe.setAttribute('aria-hidden', 'true');

        document.body.appendChild(iframe);

        const doc = iframe.contentWindow.document;

        let printCSS = '';

        if (type === 'thermal') {
            printCSS = `
                @page { size: 80mm auto; margin: 0; }
                html, body {
                    width: 80mm; margin: 0 auto; padding: 0;
                    background: #fff; color: #000;
                    font-family: 'Courier New', monospace;
                    font-size: 10px; line-height: 1.4; font-weight: 700;
                    -webkit-print-color-adjust: exact; print-color-adjust: exact;
                }
                body { padding: 4mm 3mm; }
                * { box-sizing: border-box; }
                table { width: 100%; border-collapse: collapse; table-layout: fixed; }
                img { max-width: 100%; }
                @media print {
                    body { padding: 3mm; }
                    tr { break-inside: avoid; }
                }
            `;
        } else {
            printCSS = `
                @page { size: A4 portrait; margin: 12mm; }
                * { box-sizing: border-box; }
                html, body {
                    margin: 0; padding: 0;
                    background: #fff; color: #111;
                    font-family: Arial, Helvetica, sans-serif;
                    -webkit-print-color-adjust: exact; print-color-adjust: exact;
                }
                .a4-invoice { width: 100%; font-size: 13px; padding: 0; }
                .a4-header { text-align: center; border-bottom: 2px solid #222; padding-bottom: 18px; }
                .a4-logo { width: 75px; height: 75px; object-fit: cover; border-radius: 50%; border: 2px solid #222; padding: 3px; }
                .a4-header h1 { font-size: 27px; font-weight: 900; letter-spacing: 2px; margin-top: 8px; }
                .a4-header > p { font-size: 12px; letter-spacing: 3px; margin-top: 4px; }
                .a4-heading { display: inline-block; margin-top: 18px; padding: 9px 30px; border: 2px solid #222; font-size: 17px; font-weight: 900; }
                .a4-info { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 25px 0; }
                .a4-info-box { border: 1px solid #bbb; padding: 15px; line-height: 1.9; overflow-wrap: anywhere; }
                .a4-info-box h3 { font-size: 12px; font-weight: 900; border-bottom: 1px solid #aaa; padding-bottom: 7px; margin-bottom: 8px; }
                .a4-info-box p { margin: 3px 0; }
                .a4-section-title { font-size: 14px; font-weight: 900; margin: 20px 0 10px; }
                .a4-table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 12px; }
                .a4-table th { background: #eee; border: 1px solid #555; padding: 11px 7px; text-align: center; font-weight: 900; }
                .a4-table td { border: 1px solid #bbb; padding: 11px 7px; text-align: center; vertical-align: top; overflow-wrap: anywhere; }
                .a4-sku { font-size: 10px; color: #555; margin-top: 4px; }
                .a4-summary { width: 55%; margin: 20px 0 20px auto; border-top: 2px solid #333; }
                .a4-summary-row { display: flex; justify-content: space-between; gap: 15px; padding: 9px 10px; border-bottom: 1px solid #ccc; }
                .a4-grand-total { font-size: 17px; font-weight: 900; background: #eee; border-top: 2px solid #222; border-bottom: 2px solid #222; padding: 13px 10px; }
                .a4-notes { border: 1px dashed #555; padding: 12px; margin-top: 20px; }
                .a4-signatures { display: flex; justify-content: space-between; gap: 50px; margin-top: 75px; text-align: center; }
                .a4-signatures > div { flex: 1; }
                .a4-signatures span { display: block; border-top: 1px solid #333; margin-bottom: 8px; }
                .a4-footer { text-align: center; border-top: 1px solid #aaa; margin-top: 35px; padding-top: 15px; line-height: 1.8; }
                .a4-footer strong { font-size: 14px; }
                @media print {
                    .a4-table thead { display: table-header-group; }
                    .a4-table tr { break-inside: avoid; }
                }
            `;
        }

        doc.open();
        doc.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <title>${type === 'a4' ? 'A4 Sale Return Invoice' : 'Thermal Return Receipt'}</title>
                <style>${printCSS}</style>
            </head>
            <body>${content}</body>
            </html>
        `);
        doc.close();

        /* Wait for all images */
        const images = Array.from(doc.images);
        const imagePromises = images.map(img => {
            if (img.complete) return Promise.resolve();
            return new Promise(resolve => {
                img.onload = resolve;
                img.onerror = resolve;
                setTimeout(resolve, 1500);
            });
        });

        Promise.all(imagePromises).then(() => {
            setTimeout(() => {
                iframe.contentWindow.focus();

                let cleaned = false;
                const cleanup = () => {
                    if (cleaned) return;
                    cleaned = true;
                    if (iframe.parentNode) iframe.parentNode.removeChild(iframe);
                    if (typeof onDone === 'function') onDone();
                };

                iframe.contentWindow.addEventListener('afterprint', cleanup, { once: true });

                /* Fallback: if afterprint isn't fired (some browsers), force cleanup after 60s */
                setTimeout(cleanup, 60000);

                iframe.contentWindow.print();
            }, 300);
        });
    }

    function printReceipt() {
        const receipt = document.getElementById('print-receipt');
        if (!receipt) { alert('Thermal receipt was not found.'); return; }
        createPrintFrame(receipt.innerHTML, 'thermal', closePrintModal);
    }

    function printA4Receipt() {
        const invoice = document.getElementById('sale-return-a4');
        if (!invoice) { alert('A4 invoice was not found.'); return; }
        createPrintFrame(invoice.innerHTML, 'a4', closePrintModal);
    }
</script>
@endif

</x-app-layout>