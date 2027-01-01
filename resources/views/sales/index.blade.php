<x-app-layout>
    @php
        $salesIdxBrand = \App\Models\SiteSetting::brandContext();
        $buildSalePrintPayload = function ($s) use ($salesIdxBrand) {
            return [
                'kind'         => 'sale',
                'brand_name'   => $salesIdxBrand['upper_name'],
                'tagline'      => $salesIdxBrand['tagline'],
                'brand_phone'  => $salesIdxBrand['phone'] ?: '',
                'powered_by'   => $salesIdxBrand['full_name'],
                'invoice_no'   => $s->invoice_no,
                'date'         => $s->created_at->format('d/m/Y h:i A'),
                'location'     => $s->location->name ?? '',
                'customer'     => $s->customer->name ?? 'Walk-in',
                'phone'        => $s->customer_phone ?: ($s->customer->phone ?? ''),
                'payment_type' => $s->payment_type,
                'discount'     => (float) ($s->discount ?? 0),
                'total'        => (float) $s->total_amount,
                'paid'         => (float) $s->paid_amount,
                'due'          => (float) $s->due_amount,
                'items'        => $s->items->map(fn ($i) => [
                    'name'       => $i->product->name ?? 'Product',
                    'qty'        => (float) $i->quantity,
                    'unit'       => \App\Models\Product::cleanUnitLabel($i->unit ?? ($i->product->unit ?? 'pcs')),
                    'unit_price' => (float) $i->unit_price,
                    'total'      => (float) $i->total,
                ])->values(),
            ];
        };
    @endphp
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Sales</h2>
                <p class="text-sm text-slate-500 mt-1">Manage invoices and outstanding payments</p>
            </div>
            <a href="{{ route('sales.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                New Sale
            </a>
        </div>
    </x-slot>

    @push('styles')
    <style>
        .sidx-m-tabs {
            background: #ffffff; padding: 8px 14px 12px; display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; border-bottom: 1px solid #e2e8f0;
        }
        .sidx-m-pill {
            height: 38px; border-radius: 9999px; font-size: 12.5px; font-weight: 700;
            display: inline-flex; align-items: center; justify-content: center;
            border: 1.5px solid #cbd5e1; background: #ffffff; color: var(--theme-primary, #0A2540); cursor: pointer;
        }
        .sidx-m-pill.active {
            background: rgba(225, 29, 46, 0.08); border-color: var(--theme-accent, #E11D2E);
            color: var(--theme-primary, #0A2540); font-weight: 800;
        }
        .sidx-m-card {
            background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(10, 37, 64, 0.05);
        }
        .sidx-badge-due {
            display: inline-block; padding: 2px 10px; border-radius: 9999px;
            font-size: 10px; font-weight: 800; letter-spacing: .04em;
            background: rgba(225, 29, 46, 0.11); color: var(--theme-accent, #E11D2E);
        }
        .sidx-badge-paid {
            display: inline-block; padding: 2px 10px; border-radius: 9999px;
            font-size: 10px; font-weight: 800; letter-spacing: .04em;
            background: rgba(0, 166, 81, 0.12); color: var(--theme-highlight, #00A651);
        }
        .sidx-fab {
            position: fixed; left: 50%; transform: translateX(-50%); bottom: 74px; z-index: 38;
            height: 44px; padding: 0 22px; border-radius: 9999px;
            background: var(--theme-accent, #E11D2E); color: #ffffff;
            font-size: 13.5px; font-weight: 800; display: inline-flex; align-items: center; gap: 8px;
            box-shadow: 0 10px 24px -4px rgba(225, 29, 46, 0.45); text-decoration: none; white-space: nowrap;
        }
    </style>
    @endpush

    <div x-data="salesFilter()" x-init="init()">
        {{-- ═════════════ MOBILE SALES FEED (< 1024px ONLY) ═════════════ --}}
        <div class="lg:hidden" style="background: var(--theme-bg, #F1F5F9); min-height: calc(100vh - 4rem);">
            @if(session('success'))
                <div class="mx-3.5 mt-3 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-3.5 py-2.5 rounded-xl font-semibold text-xs flex items-center justify-between gap-2 flex-wrap shadow-sm">
                    <span>{{ session('success') }}</span>
                    @if(session('print_payment_id'))
                        <a href="{{ route('payments.print', ['payment' => session('print_payment_id'), 'back' => url()->current()]) }}"
                           class="px-3 py-1 rounded-lg bg-[#0A2540] text-white font-black text-xs">Print Receipt →</a>
                    @endif
                </div>
            @endif

            {{-- Segmented Top Pills --}}
            <div class="sidx-m-tabs">
                <button type="button" @click="mobileTab = 'due'" :class="mobileTab === 'due' ? 'active' : ''" class="sidx-m-pill">
                    Due / Unpaid ({{ $dueSales->total() }})
                </button>
                <button type="button" @click="mobileTab = 'paid'" :class="mobileTab === 'paid' ? 'active' : ''" class="sidx-m-pill">
                    Cleared ({{ $clearedSales->total() }})
                </button>
            </div>

            <div style="padding: 12px 14px 96px;" class="space-y-3">
                {{-- Compact 2-Card Summary --}}
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="sidx-m-card p-3 border-t-2 border-t-[#0A2540]">
                        <div class="text-[10px] font-black uppercase text-slate-400">Today's Net</div>
                        <div class="text-base font-black text-[#0A2540] tabular-nums mt-0.5">Rs. {{ number_format($todayNetSales, 0) }}</div>
                    </div>
                    <div class="sidx-m-card p-3 border-t-2 border-t-[#E11D2E]">
                        <div class="text-[10px] font-black uppercase text-slate-400">Total Due</div>
                        <div class="text-base font-black text-[#E11D2E] tabular-nums mt-0.5">Rs. {{ number_format($totalDue, 0) }}</div>
                    </div>
                </div>

                {{-- Search + Filter Toggle --}}
                <form method="GET" action="{{ route('sales.index') }}" id="mobile-filter-form" class="space-y-2">
                    <input type="hidden" name="filter" value="{{ request('filter', 'both') }}">
                    <div class="flex items-center gap-2">
                        <div class="flex-1 relative">
                            <svg class="w-4 h-4 text-[#0A2540] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search invoice or customer..."
                                   class="w-full h-10 pl-10 pr-3 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-[#0A2540] outline-none focus:border-[#E11D2E]">
                        </div>
                        <button type="button" @click="mobileFilterOpen = !mobileFilterOpen"
                                class="w-10 h-10 rounded-xl border border-slate-300 bg-white text-[#0A2540] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        </button>
                    </div>

                    <div x-show="mobileFilterOpen" style="display:none;" class="sidx-m-card p-3 space-y-2.5">
                        <select name="customer_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-bold bg-slate-50">
                            <option value="">All Customers</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ (string) request('customer_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="date" name="from_date" value="{{ request('from_date') }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold bg-slate-50">
                            <input type="date" name="to_date" value="{{ request('to_date') }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold bg-slate-50">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="flex-1 py-2 rounded-lg bg-[#0A2540] text-white text-xs font-black">Apply</button>
                            <a href="{{ route('sales.index') }}" class="px-4 py-2 rounded-lg bg-slate-100 text-[#0A2540] text-xs font-bold">Reset</a>
                        </div>
                    </div>
                </form>

                {{-- Due Sales Mobile Cards --}}
                <div x-show="mobileTab === 'due'" class="space-y-2.5">
                    @forelse($dueSales as $sale)
                        <div class="sidx-m-card p-4">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('sales.show', $sale) }}" class="text-sm font-extrabold text-[#0A2540] truncate">{{ $sale->customer->name ?? 'Walk-in' }}</a>
                                <div class="text-right shrink-0">
                                    <div class="text-[11px] font-bold text-slate-400">#{{ $sale->invoice_no }}</div>
                                    <div class="text-[11px] font-semibold text-slate-400">{{ $sale->created_at->format('d M, y') }}</div>
                                </div>
                            </div>
                            <div class="mt-1.5 flex items-center gap-2">
                                <span class="sidx-badge-due">{{ $sale->paid_amount > 0 ? 'PARTIAL DUE' : 'UNPAID SALE' }}</span>
                                @if($sale->client_ref)<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-black uppercase tracking-wider">Offline</span>@endif
                                <span class="text-[10px] font-bold uppercase text-slate-400">{{ $sale->type }}</span>
                            </div>
                            <div class="mt-3 flex items-end justify-between gap-2">
                                <div class="flex items-center gap-6">
                                    <div>
                                        <div class="text-[11px] font-semibold text-slate-400">Total</div>
                                        <div class="text-sm font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($sale->total_amount, 2) }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[11px] font-semibold text-slate-400">Balance Due</div>
                                        <div class="text-sm font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($sale->due_amount, 2) }}</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if($sale->customer)
                                        <button type="button"
                                                onclick="openReceivePaymentModal({ customerId: {{ $sale->customer->id }}, customerName: @js($sale->customer->name), dueAmount: {{ (float) $sale->due_amount }} })"
                                                class="px-2.5 py-1.5 rounded-lg bg-[#00A651] text-white text-[10px] font-black">
                                            + Receive
                                        </button>
                                    @endif
                                    <button type="button"
                                            onclick='window.JTThermalPrinter.directPrintUrl(@json(route("sales.print", ["sale" => $sale->id, "auto" => 1])), @json($buildSalePrintPayload($sale)))'
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#E11D2E] hover:bg-[#B80A1A] text-white text-[10px] font-black transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        Print
                                    </button>
                                    <a href="{{ route('sales.show', $sale) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-[#0A2540] text-[10px] font-black">View</a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="sidx-m-card p-8 text-center text-sm font-black text-[#00A651]">🎉 All invoices are cleared!</div>
                    @endforelse

                    @if($dueSales->hasPages())
                        <div class="sidx-m-card px-3 py-2.5">{{ $dueSales->links() }}</div>
                    @endif
                </div>

                {{-- Cleared Sales Mobile Cards --}}
                <div x-show="mobileTab === 'paid'" style="display:none;" class="space-y-2.5">
                    @forelse($clearedSales as $sale)
                        <div class="sidx-m-card p-4">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('sales.show', $sale) }}" class="text-sm font-extrabold text-[#0A2540] truncate">{{ $sale->customer->name ?? 'Walk-in' }}</a>
                                <div class="text-right shrink-0">
                                    <div class="text-[11px] font-bold text-slate-400">#{{ $sale->invoice_no }}</div>
                                    <div class="text-[11px] font-semibold text-slate-400">{{ $sale->created_at->format('d M, y') }}</div>
                                </div>
                            </div>
                            <div class="mt-1.5 flex items-center gap-2">
                                <span class="sidx-badge-paid">SALE · CLEARED</span>
                                @if($sale->client_ref)<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-black uppercase tracking-wider">Offline</span>@endif
                                <span class="text-[10px] font-bold uppercase text-slate-400">{{ $sale->type }}</span>
                            </div>
                            <div class="mt-3 flex items-end justify-between gap-2">
                                <div class="flex items-center gap-6">
                                    <div>
                                        <div class="text-[11px] font-semibold text-slate-400">Total</div>
                                        <div class="text-sm font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($sale->total_amount, 2) }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[11px] font-semibold text-slate-400">Paid</div>
                                        <div class="text-sm font-black text-[#00A651] tabular-nums">Rs. {{ number_format($sale->paid_amount, 2) }}</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <button type="button"
                                            onclick='window.JTThermalPrinter.directPrintUrl(@json(route("sales.print", ["sale" => $sale->id, "auto" => 1])), @json($buildSalePrintPayload($sale)))'
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#E11D2E] hover:bg-[#B80A1A] text-white text-[10px] font-black transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        Print
                                    </button>
                                    <a href="{{ route('sales.show', $sale) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-[#0A2540] text-[10px] font-black">View</a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="sidx-m-card p-8 text-center text-sm font-bold text-slate-400">No cleared sales found.</div>
                    @endforelse

                    @if($clearedSales->hasPages())
                        <div class="sidx-m-card px-3 py-2.5">{{ $clearedSales->links() }}</div>
                    @endif
                </div>
            </div>

            <a href="{{ route('sales.create') }}" class="sidx-fab">+ Add New Sale (POS)</a>
        </div>

        {{-- ═════════════ DESKTOP SALES TABLES (UNCHANGED) ═════════════ --}}
        <div class="hidden lg:block space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

            @if(session('success'))
                <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-start gap-2">
                        <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    @if(session('print_payment_id'))
                        <a href="{{ route('payments.print', ['payment' => session('print_payment_id'), 'back' => url()->current()]) }}"
                           class="px-3.5 py-1.5 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white font-black text-xs transition">
                            Print Receipt →
                        </a>
                    @endif
                </div>
            @endif

            {{-- Summary Cards — 6 Boxes --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">

                {{-- 1. Overall Sale --}}
                <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#0A2540] shadow-sm">
                    <div class="text-[9px] font-black text-slate-500 uppercase tracking-widest mb-1">Overall Sale</div>
                    <div class="text-xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($totalSales, 0) }}</div>
                    <div class="text-[9px] font-semibold text-gray-400 mt-1">{{ $totalCount }} invoices</div>
                </div>

                {{-- 2. Total Returns --}}
                <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                    <div class="text-[9px] font-black text-red-700 uppercase tracking-widest mb-1">Total Returns</div>
                    <div class="text-xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($totalReturns, 0) }}</div>
                    <div class="text-[9px] font-semibold text-gray-400 mt-1">{{ $returnCount }} return invoices</div>
                </div>

                {{-- 3. Net Sales — Navy Hero card --}}
                <div class="bg-gradient-to-br from-[#0A2540] to-[#123A62] rounded-xl p-4 border-t-[3px] border-t-[#E11D2E] shadow-lg">
                    <div class="text-[9px] font-black text-blue-200 uppercase tracking-widest mb-1">Net Sales (Actual)</div>
                    <div class="text-xl font-black text-white tabular-nums">Rs. {{ number_format($netSales, 0) }}</div>
                    <div class="text-[9px] font-semibold text-blue-200 mt-1">Overall - Returns</div>
                </div>

                {{-- 4. Today's Net Sales --}}
                <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#0A2540] shadow-sm">
                    <div class="text-[9px] font-black text-slate-500 uppercase tracking-widest mb-1">Today's Net Sales</div>
                    <div class="text-xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($todayNetSales, 0) }}</div>
                    <div class="text-[9px] font-semibold text-gray-400 mt-1">{{ $todayCount }} transactions</div>
                </div>

                {{-- 5. Total Paid --}}
                <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#00A651] shadow-sm">
                    <div class="text-[9px] font-black text-[#00A651] uppercase tracking-widest mb-1">Total Paid</div>
                    <div class="text-xl font-black text-[#00A651] tabular-nums">Rs. {{ number_format($totalPaid, 0) }}</div>
                    <div class="text-[9px] font-semibold text-gray-400 mt-1">Collected amount</div>
                </div>

                {{-- 6. Outstanding Due --}}
                <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                    <div class="text-[9px] font-black text-red-700 uppercase tracking-widest mb-1">Outstanding Due</div>
                    <div class="text-xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($totalDue, 0) }}</div>
                    <div class="text-[9px] font-semibold text-gray-400 mt-1">{{ $unpaidCount }} unpaid invoices</div>
                </div>
            </div>

            {{-- Filters (Live) --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

                <div class="p-4">
                    <form method="GET" action="{{ route('sales.index') }}" id="filter-form" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">

                        {{-- Payment Status --}}
                        <div class="lg:col-span-2">
                            <label class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest">Payment Status</label>
                            <select name="filter" x-model="filter" @change="submitNow()"
                                    class="w-full mt-1 px-3 py-2 rounded-lg border-2 border-slate-200 text-sm font-semibold focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900">
                                <option value="both">📋 Both Tables (Due &amp; Cleared)</option>
                                <option value="unpaid">🔴 Due / Unpaid Only ({{ $dueSales->total() }})</option>
                                <option value="paid">🟢 Cleared Only ({{ $clearedSales->total() }})</option>
                            </select>
                        </div>

                        {{-- Search --}}
                        <div class="relative">
                            <label class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest">Search</label>
                            <input type="text" name="search" x-model="search" @input.debounce.400ms="submitNow()"
                                   placeholder="Invoice or Customer..."
                                   class="w-full mt-1 px-3 py-2 pr-8 rounded-lg border-2 border-slate-200 text-sm font-semibold focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900">
                            <span x-show="loading" class="absolute right-3 bottom-2.5 animate-spin" style="display: none;">
                                <svg class="w-4 h-4 text-[#E11D2E]" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </span>
                        </div>

                        {{-- Customer --}}
                        <div>
                            <label class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest">Customer</label>
                            <select name="customer_id" x-model="customerId" @change="submitNow()"
                                    class="w-full mt-1 px-3 py-2 rounded-lg border-2 border-slate-200 text-sm font-semibold focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900">
                                <option value="">All Customers</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Reset --}}
                        <div class="flex items-end">
                            <button type="button" @click="resetFilters()"
                                    class="w-full bg-slate-100 hover:bg-gray-200 text-[#0A2540] border border-slate-200 px-4 py-2 rounded-lg font-black text-sm transition flex items-center justify-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                Reset
                            </button>
                        </div>

                        {{-- Hidden Date inputs --}}
                        <input type="hidden" name="from_date" x-model="fromDate">
                        <input type="hidden" name="to_date" x-model="toDate">
                    </form>

                    {{-- Advanced Date Range Toggle --}}
                    <div class="mt-3 pt-3 border-t border-slate-200 flex items-center justify-between">
                        <button type="button" @click="showDates = !showDates"
                                class="text-xs font-bold text-[#0A2540] hover:text-[#E11D2E] transition flex items-center gap-1">
                            <svg class="w-3 h-3" :class="showDates ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="transition: transform 0.2s;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path>
                            </svg>
                            Date Range Filter
                        </button>
                        <span x-show="loading" class="text-[10px] font-black text-[#E11D2E] uppercase tracking-widest" style="display: none;">Loading...</span>
                    </div>

                    {{-- Date Range Inputs --}}
                    <div x-show="showDates" x-transition class="mt-3 grid grid-cols-2 gap-3" style="display: none;">
                        <div>
                            <label class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest">From Date</label>
                            <input type="date" x-model="fromDate" @change="submitNow()"
                                   class="w-full mt-1 px-3 py-2 rounded-lg border-2 border-slate-200 text-sm font-semibold focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900">
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest">To Date</label>
                            <input type="date" x-model="toDate" @change="submitNow()"
                                   class="w-full mt-1 px-3 py-2 rounded-lg border-2 border-slate-200 text-sm font-semibold focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900">
                        </div>
                    </div>
                </div>
            </div>

            {{-- TABLE 1: DUE / UNPAID SALES --}}
            @if(($filter ?? 'both') !== 'paid')
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200 relative">
                <div class="h-1 bg-gradient-to-r from-[#E11D2E] via-[#123A62] to-[#0A2540]"></div>
                <div class="px-5 py-3 border-b border-slate-200 bg-red-50 flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E]"></span>
                        <h3 class="font-black text-sm sm:text-base text-[#0A2540]">Due / Unpaid Sales ({{ $dueSales->total() }})</h3>
                    </div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-[#E11D2E]">Moves to Cleared when Due = 0</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">#</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Invoice</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Customer</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Date</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Total</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Paid</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Due</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Status</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($dueSales as $sale)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3 text-xs font-black text-[#0A2540] tabular-nums">{{ $dueSales->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3"><span class="font-mono font-black text-xs text-[#0A2540] bg-blue-50 px-2 py-1 rounded border border-slate-200">{{ $sale->invoice_no }}</span>@if($sale->client_ref)<span class="ml-1.5 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-black uppercase tracking-wider">Offline</span>@endif</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-sm text-gray-900">{{ $sale->customer->name ?? 'Walk-in' }}</div>
                                    <div class="text-[10px] text-slate-500 uppercase font-black tracking-wider">{{ $sale->type }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    <div class="font-semibold">{{ $sale->created_at->format('d M, Y') }}</div>
                                    <div class="text-[10px] text-gray-400">{{ $sale->created_at->format('h:i A') }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-black text-sm text-gray-900 tabular-nums">Rs. {{ number_format($sale->total_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-sm text-[#00A651] tabular-nums">Rs. {{ number_format($sale->paid_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">Rs. {{ number_format($sale->due_amount, 2) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center bg-red-50 text-red-600 text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md border border-red-200">
                                        {{ $sale->paid_amount > 0 ? 'Partial' : 'Unpaid' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($sale->customer)
                                            <button type="button"
                                                    onclick="openReceivePaymentModal({ customerId: {{ $sale->customer->id }}, customerName: @js($sale->customer->name), dueAmount: {{ (float) $sale->due_amount }} })"
                                                    class="bg-[#00A651] hover:bg-[#007A3D] text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                                + Receive
                                            </button>
                                        @endif
                                        <button type="button"
                                                onclick='window.JTThermalPrinter.directPrintUrl(@json(route("sales.print", ["sale" => $sale->id, "auto" => 1])), @json($buildSalePrintPayload($sale)))'
                                                class="inline-flex items-center gap-1 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            Print
                                        </button>
                                        <a href="{{ route('sales.show', $sale) }}"
                                           class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1 rounded-lg font-black text-[10px] transition">
                                            View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center">
                                    <div class="text-base font-black text-[#00A651]">🎉 All invoices are cleared! No pending dues.</div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($dueSales->hasPages())
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $dueSales->links() }}</div>
                @endif
            </div>
            @endif

            {{-- TABLE 2: CLEARED / PAID SALES --}}
            @if(($filter ?? 'both') !== 'unpaid')
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200 relative">
                <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#0A2540]"></div>
                <div class="px-5 py-3 border-b border-slate-200 bg-green-50 flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00A651]"></span>
                        <h3 class="font-black text-sm sm:text-base text-[#0A2540]">Cleared / Paid Sales ({{ $clearedSales->total() }})</h3>
                    </div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-[#00A651]">✓ Fully Paid Invoices</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#00A651]">
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">#</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Invoice</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Customer</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Date</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Total</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Paid</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Status</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($clearedSales as $sale)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3 text-xs font-black text-[#0A2540] tabular-nums">{{ $clearedSales->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3"><span class="font-mono font-black text-xs text-[#0A2540] bg-blue-50 px-2 py-1 rounded border border-slate-200">{{ $sale->invoice_no }}</span>@if($sale->client_ref)<span class="ml-1.5 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-black uppercase tracking-wider">Offline</span>@endif</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-sm text-gray-900">{{ $sale->customer->name ?? 'Walk-in' }}</div>
                                    <div class="text-[10px] text-slate-500 uppercase font-black tracking-wider">{{ $sale->type }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    <div class="font-semibold">{{ $sale->created_at->format('d M, Y') }}</div>
                                    <div class="text-[10px] text-gray-400">{{ $sale->created_at->format('h:i A') }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-black text-sm text-gray-900 tabular-nums">Rs. {{ number_format($sale->total_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right font-black text-sm text-[#00A651] tabular-nums">Rs. {{ number_format($sale->paid_amount, 2) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center bg-green-50 text-[#00A651] text-[9px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full border border-green-200">✓ Cleared</span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                onclick='window.JTThermalPrinter.directPrintUrl(@json(route("sales.print", ["sale" => $sale->id, "auto" => 1])), @json($buildSalePrintPayload($sale)))'
                                                class="inline-flex items-center gap-1 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            Print
                                        </button>
                                        <a href="{{ route('sales.show', $sale) }}"
                                           class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1 rounded-lg font-black text-[10px] transition">
                                            View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-6 py-10 text-center text-sm font-bold text-gray-400">No cleared sales found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($clearedSales->hasPages())
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $clearedSales->links() }}</div>
                @endif
            </div>
            @endif

        </div>
    </div>

    @include('payments.partials.receive-modal')

    <script>
        function salesFilter() {
            return {
                filter: '{{ request('filter', 'both') }}',
                search: '{{ request('search', '') }}',
                customerId: '{{ request('customer_id', '') }}',
                fromDate: '{{ request('from_date', '') }}',
                toDate: '{{ request('to_date', '') }}',
                showDates: {{ request('from_date') || request('to_date') ? 'true' : 'false' }},
                loading: false,
                mobileTab: '{{ request('filter') === 'paid' ? 'paid' : 'due' }}',
                mobileFilterOpen: false,
                debounceTimer: null,

                init() {},

                submitNow() {
                    this.loading = true;
                    document.getElementById('filter-form').submit();
                },

                resetFilters() {
                    this.filter = 'both';
                    this.search = '';
                    this.customerId = '';
                    this.fromDate = '';
                    this.toDate = '';
                    this.loading = true;
                    window.location.href = '{{ route('sales.index') }}';
                }
            }
        }
    </script>
</x-app-layout>