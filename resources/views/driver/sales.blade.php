<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-2">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">My Sales</h2>
                <p class="text-sm text-slate-500">Your sales history</p>
            </div>
            <a href="{{ route('driver.dashboard') }}" class="px-4 py-2 bg-white border-2 border-slate-200 hover:bg-gray-50 text-[#0A2540] rounded-lg font-bold text-sm transition">Back to Dashboard</a>
        </div>
    </x-slot>

    @php
        $salesJson = $sales->getCollection()->map(function ($sale) {
            return [
                'id'           => $sale->id,
                'invoice_no'   => $sale->invoice_no,
                'customer_id'  => $sale->customer_id,
                'customer'     => $sale->customer->name ?? 'Walk-in',
                'phone'        => $sale->customer->phone ?? '',
                'total'        => (float) $sale->total_amount,
                'paid'         => (float) $sale->paid_amount,
                'due'          => (float) $sale->due_amount,
                'payment_type' => $sale->payment_type,
                'date_display' => $sale->created_at->format('d M, H:i'),
                'date_raw'     => $sale->created_at->format('Y-m-d H:i'),
                'date_long'    => $sale->created_at->format('d M Y, h:i A'),
                'view_url'     => route('driver.sale.show', $sale->id),
                'items'        => $sale->items->map(function ($i) {
                    return [
                        'name'       => $i->product->name ?? 'N/A',
                        'qty'        => (float) $i->quantity,
                        'unit'       => \App\Models\Product::cleanUnitLabel($i->unit),
                        'unit_price' => (float) $i->unit_price,
                        'total'      => (float) $i->total,
                    ];
                })->values()->all(),
            ];
        })->values()->all();
    @endphp

    <div class="lg:hidden bg-white border-b border-slate-200 px-3.5 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('driver.dashboard') }}" class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <div class="text-base font-black text-[#0A2540] leading-tight">My Sales</div>
                <div class="text-[11px] font-semibold text-slate-500">Sales &amp; Baqaya recovery</div>
            </div>
        </div>
        <a href="{{ route('driver.pos') }}" class="px-3 py-1.5 rounded-full bg-[#E11D2E] text-white text-xs font-black">+ New Sale</a>
    </div>

    <div class="py-4 lg:py-8 bg-[#F1F5F9] lg:-m-6 lg:p-6 px-3.5 pb-24 lg:pb-6 rounded-xl" x-data="salesFilter()">
        <div class="max-w-7xl mx-auto lg:px-8">
            @if(session('success'))
                <div class="mb-5 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm flex items-center justify-between gap-3 flex-wrap">
                    <span>{{ session('success') }}</span>
                    @if(session('print_payment_id'))
                        <a href="{{ route('payments.print', ['payment' => session('print_payment_id'), 'back' => url()->current()]) }}"
                           class="px-3.5 py-1.5 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white font-black text-xs transition">
                            Print Receipt →
                        </a>
                    @endif
                </div>
            @endif
            @if(session('error'))
                <div class="mb-5 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
            @endif

            {{-- Search & filter bar --}}
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 mb-5 flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <svg class="w-5 h-5 text-[#0A2540] absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text"
                           x-model="search"
                           placeholder="Search by invoice, customer, date..."
                           class="w-full pl-10 pr-4 py-2.5 text-base sm:text-sm border-2 border-slate-200 rounded-xl focus:ring-4 focus:ring-red-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white transition" />
                </div>
                <select x-model="paymentFilter"
                        class="px-4 py-2.5 text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:bg-white font-bold text-gray-800 outline-none focus:border-[#E11D2E]">
                    <option value="">All Payments</option>
                    <option value="cash">Cash</option>
                    <option value="credit">Credit</option>
                    <option value="partial">Partial</option>
                </select>
                <select x-model="dueFilter"
                        class="px-4 py-2.5 text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:bg-white font-bold text-gray-800 outline-none focus:border-[#E11D2E]">
                    <option value="">Both Tables (Due &amp; Cleared)</option>
                    <option value="due">Due Only</option>
                    <option value="cleared">Cleared Only</option>
                </select>
            </div>

            {{-- MOBILE CARD LIST (< 1024px — NO CRAMPED HORIZONTAL TABLES) --}}
            <div class="lg:hidden space-y-3">
                <div class="grid grid-cols-2 gap-2.5 bg-white p-2 rounded-2xl border border-slate-200">
                    <button type="button" @click="mobileTab = 'due'"
                            :class="mobileTab === 'due' ? 'bg-red-50 border-[#E11D2E] text-[#0A2540] font-black' : 'bg-white border-slate-200 text-slate-500 font-bold'"
                            class="py-2 rounded-full border text-xs transition">
                        Due (<span x-text="dueList.length"></span>)
                    </button>
                    <button type="button" @click="mobileTab = 'cleared'"
                            :class="mobileTab === 'cleared' ? 'bg-green-50 border-[#00A651] text-[#0A2540] font-black' : 'bg-white border-slate-200 text-slate-500 font-bold'"
                            class="py-2 rounded-full border text-xs transition">
                        Cleared (<span x-text="clearedList.length"></span>)
                    </button>
                </div>

                {{-- Due Mobile Cards --}}
                <div x-show="mobileTab === 'due'" class="space-y-2.5">
                    <template x-if="dueList.length === 0">
                        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-[#00A651] font-black text-sm">🎉 All due bills are cleared!</div>
                    </template>
                    <template x-for="sale in dueList" :key="'mdue-' + sale.id">
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <a :href="sale.view_url" class="text-sm font-black text-[#0A2540] truncate" x-text="sale.customer"></a>
                                <div class="text-right shrink-0">
                                    <div class="text-[11px] font-bold text-slate-400 font-mono" x-text="'#' + sale.invoice_no"></div>
                                    <div class="text-[11px] text-slate-400" x-text="sale.date_display"></div>
                                </div>
                            </div>
                            <div>
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-red-50 text-[#E11D2E]"
                                      x-text="sale.payment_type + ' · DUE'"></span>
                            </div>
                            <div class="flex items-end justify-between gap-2 pt-1">
                                <div class="flex items-center gap-5">
                                    <div>
                                        <div class="text-[10px] font-bold text-slate-400">Total</div>
                                        <div class="text-sm font-black text-[#0A2540] tabular-nums" x-text="'Rs. ' + sale.total.toFixed(0)"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-bold text-slate-400">Due</div>
                                        <div class="text-sm font-black text-[#E11D2E] tabular-nums" x-text="'Rs. ' + sale.due.toFixed(0)"></div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" x-show="sale.customer_id"
                                            @click="openReceivePaymentModal({ customerId: sale.customer_id, customerName: sale.customer, dueAmount: sale.due })"
                                            class="px-2.5 py-1.5 rounded-lg bg-[#00A651] text-white font-black text-[11px]">
                                        + Receive
                                    </button>
                                    <button type="button" @click="printReceipt(sale)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#E11D2E] hover:bg-[#B80A1A] text-white font-black text-[11px] transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        Print
                                    </button>
                                    <a :href="sale.view_url" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-[#0A2540] font-black text-[11px]">View</a>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Cleared Mobile Cards --}}
                <div x-show="mobileTab === 'cleared'" style="display:none;" class="space-y-2.5">
                    <template x-if="clearedList.length === 0">
                        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-400 font-bold text-sm">No cleared sales yet.</div>
                    </template>
                    <template x-for="sale in pagedCleared" :key="'mclr-' + sale.id">
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <a :href="sale.view_url" class="text-sm font-black text-[#0A2540] truncate" x-text="sale.customer"></a>
                                <div class="text-right shrink-0">
                                    <div class="text-[11px] font-bold text-slate-400 font-mono" x-text="'#' + sale.invoice_no"></div>
                                    <div class="text-[11px] text-slate-400" x-text="sale.date_display"></div>
                                </div>
                            </div>
                            <div>
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-green-50 text-[#00A651]">SALE · CLEARED</span>
                            </div>
                            <div class="flex items-end justify-between gap-2 pt-1">
                                <div class="flex items-center gap-5">
                                    <div>
                                        <div class="text-[10px] font-bold text-slate-400">Total</div>
                                        <div class="text-sm font-black text-[#0A2540] tabular-nums" x-text="'Rs. ' + sale.total.toFixed(0)"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-bold text-slate-400">Paid</div>
                                        <div class="text-sm font-black text-[#00A651] tabular-nums" x-text="'Rs. ' + sale.paid.toFixed(0)"></div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" @click="printReceipt(sale)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#E11D2E] hover:bg-[#B80A1A] text-white font-black text-[11px] transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        Print
                                    </button>
                                    <a :href="sale.view_url" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-[#0A2540] font-black text-[11px]">View</a>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- DESKTOP TABLE 1: DUE / PENDING SALES (>= 1024px) --}}
            <div x-show="dueFilter !== 'cleared'" class="hidden lg:block bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200 mb-6">
                <div class="px-5 py-3 border-b border-slate-200 bg-red-50 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E]"></span>
                        <h3 class="font-black text-sm sm:text-base text-[#0A2540]">Due / Pending Sales (<span x-text="dueList.length"></span>)</h3>
                    </div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-[#E11D2E]">Due Table</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <tr>
                                <th class="px-3 py-3 text-left text-[10px] font-black uppercase text-white">#</th>
                                <th class="px-3 py-3 text-left text-[10px] font-black uppercase text-white">Invoice</th>
                                <th class="px-3 py-3 text-left text-[10px] font-black uppercase text-white">Customer</th>
                                <th class="px-3 py-3 text-right text-[10px] font-black uppercase text-white">Total</th>
                                <th class="px-3 py-3 text-right text-[10px] font-black uppercase text-white">Paid</th>
                                <th class="px-3 py-3 text-right text-[10px] font-black uppercase text-white">Due</th>
                                <th class="px-3 py-3 text-right text-[10px] font-black uppercase text-white">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-if="dueList.length === 0">
                                <tr><td colspan="7" class="px-6 py-10 text-center text-[#00A651] font-black text-sm">🎉 All due bills are cleared!</td></tr>
                            </template>
                            <template x-for="(sale, idx) in dueList" :key="'due-' + sale.id">
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-3 font-bold text-gray-500 text-xs" x-text="idx + 1"></td>
                                    <td class="px-3 py-3 font-mono font-bold text-xs text-[#0A2540]" x-text="sale.invoice_no"></td>
                                    <td class="px-3 py-3 font-bold text-xs">
                                        <div x-text="sale.customer"></div>
                                        <div class="text-[10px] text-gray-400" x-show="sale.phone" x-text="sale.phone"></div>
                                    </td>
                                    <td class="px-3 py-3 text-right font-bold text-xs whitespace-nowrap" x-text="'Rs. ' + sale.total.toFixed(2)"></td>
                                    <td class="px-3 py-3 text-right font-bold text-[#00A651] text-xs whitespace-nowrap" x-text="'Rs. ' + sale.paid.toFixed(2)"></td>
                                    <td class="px-3 py-3 text-right font-black text-[#E11D2E] text-xs whitespace-nowrap" x-text="'Rs. ' + sale.due.toFixed(2)"></td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button" x-show="sale.customer_id"
                                                    @click="openReceivePaymentModal({ customerId: sale.customer_id, customerName: sale.customer, dueAmount: sale.due })"
                                                    class="bg-[#00A651] hover:bg-[#007A3D] text-white px-2.5 py-1 rounded-md font-black text-[10px] transition">
                                                + Receive
                                            </button>
                                            <a :href="sale.view_url" class="bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2 py-1 rounded-md font-bold text-[10px] transition">View</a>
                                            <button type="button" @click="printReceipt(sale)" class="inline-flex items-center gap-1 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-2.5 py-1 rounded-md font-black text-[10px] transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                Print
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- DESKTOP TABLE 2: CLEARED / PAID SALES (>= 1024px) --}}
            <div x-show="dueFilter !== 'due'" class="hidden lg:block bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="px-5 py-3 border-b border-slate-200 bg-green-50 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00A651]"></span>
                        <h3 class="font-black text-sm sm:text-base text-[#0A2540]">Cleared Sales (<span x-text="clearedList.length"></span>)</h3>
                    </div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-[#00A651]">✓ Cleared Table</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-[#0A2540] text-white border-b-2 border-[#00A651]">
                            <tr>
                                <th class="px-3 py-3 text-left text-[10px] font-black uppercase text-white">#</th>
                                <th class="px-3 py-3 text-left text-[10px] font-black uppercase text-white">Invoice</th>
                                <th class="px-3 py-3 text-left text-[10px] font-black uppercase text-white">Customer</th>
                                <th class="px-3 py-3 text-right text-[10px] font-black uppercase text-white">Total</th>
                                <th class="px-3 py-3 text-right text-[10px] font-black uppercase text-white">Paid</th>
                                <th class="px-3 py-3 text-center text-[10px] font-black uppercase text-white">Status</th>
                                <th class="px-3 py-3 text-right text-[10px] font-black uppercase text-white">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-if="clearedList.length === 0">
                                <tr><td colspan="7" class="px-6 py-10 text-center text-gray-400 font-bold text-sm">No cleared sales yet.</td></tr>
                            </template>
                            <template x-for="(sale, idx) in pagedCleared" :key="'cleared-' + sale.id">
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-3 py-3 font-bold text-gray-500 text-xs" x-text="(page - 1) * perPage + idx + 1"></td>
                                    <td class="px-3 py-3 font-mono font-bold text-xs text-[#0A2540]" x-text="sale.invoice_no"></td>
                                    <td class="px-3 py-3 font-bold text-xs">
                                        <div x-text="sale.customer"></div>
                                        <div class="text-[10px] text-gray-400" x-show="sale.phone" x-text="sale.phone"></div>
                                    </td>
                                    <td class="px-3 py-3 text-right font-black text-xs whitespace-nowrap" x-text="'Rs. ' + sale.total.toFixed(2)"></td>
                                    <td class="px-3 py-3 text-right font-bold text-[#00A651] text-xs whitespace-nowrap" x-text="'Rs. ' + sale.paid.toFixed(2)"></td>
                                    <td class="px-3 py-3 text-center">
                                        <span class="inline-block px-2 py-0.5 rounded-full bg-green-100 text-green-700 text-[9px] font-black uppercase">✓ Cleared</span>
                                    </td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <a :href="sale.view_url" class="bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2 py-1 rounded-md font-bold text-[10px] transition">View</a>
                                            <button type="button" @click="printReceipt(sale)" class="inline-flex items-center gap-1 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-2.5 py-1 rounded-md font-black text-[10px] transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                Print
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Cleared table pagination --}}
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between flex-wrap gap-2">
                    <div class="text-xs text-gray-500">
                        Showing <span class="font-bold text-[#0A2540]" x-text="clearedList.length === 0 ? 0 : ((page - 1) * perPage + 1)"></span>
                        – <span class="font-bold text-[#0A2540]" x-text="Math.min(page * perPage, clearedList.length)"></span>
                        of <span class="font-bold text-[#0A2540]" x-text="clearedList.length"></span>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="page = Math.max(1, page - 1)" :disabled="page === 1"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 disabled:opacity-40 transition">← Prev</button>
                        <button type="button" @click="page = Math.min(totalPages, page + 1)" :disabled="page === totalPages"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 disabled:opacity-40 transition">Next →</button>
                    </div>
                </div>
            </div>

            @if($sales->hasPages())
                <div class="mt-5 bg-white rounded-xl border border-slate-200 px-4 py-3 shadow-sm">
                    {{ $sales->links() }}
                </div>
            @endif
        </div>

        @include('payments.partials.receive-modal')

        {{-- Hidden print iframe --}}
        <iframe id="sales-receipt-frame" style="position:fixed;right:0;bottom:0;width:0;height:0;border:0;"></iframe>
    </div>

    <script>
        function salesFilter() {
            return {
                search: '',
                paymentFilter: '',
                dueFilter: '',
                mobileTab: 'due',
                page: 1,
                perPage: 15,
                all: @json($salesJson),

                get filtered() {
                    const s = this.search.trim().toLowerCase();
                    return this.all.filter(sale => {
                        if (this.paymentFilter && sale.payment_type !== this.paymentFilter) return false;
                        if (!s) return true;
                        return sale.invoice_no.toLowerCase().includes(s)
                            || sale.customer.toLowerCase().includes(s)
                            || (sale.phone || '').toLowerCase().includes(s)
                            || sale.date_raw.includes(s)
                            || sale.date_display.toLowerCase().includes(s);
                    });
                },

                get dueList() {
                    return this.filtered.filter(sale => sale.due > 0);
                },

                get clearedList() {
                    return this.filtered.filter(sale => sale.due <= 0);
                },

                get pagedCleared() {
                    const start = (this.page - 1) * this.perPage;
                    return this.clearedList.slice(start, start + this.perPage);
                },

                get totalPages() {
                    return Math.max(1, Math.ceil(this.clearedList.length / this.perPage));
                },

                init() {
                    this.$watch('search',        () => this.page = 1);
                    this.$watch('paymentFilter', () => this.page = 1);
                    this.$watch('dueFilter',     () => this.page = 1);
                },

                printReceipt(sale) {
                    const printFallback = () => {
                        this.printReceiptIframe(sale);
                    };

                    if (window.JTThermalPrinter && window.JTThermalPrinter.getMode() !== 'browser') {
                        @php $dSalesBrand = \App\Models\SiteSetting::brandContext(); @endphp
                        const payload = {
                            kind:         'sale',
                            brand_name:   @json($dSalesBrand['upper_name']),
                            tagline:      @json($dSalesBrand['tagline']) + ' · Driver Sales Receipt',
                            brand_phone:  @json($dSalesBrand['phone'] ?: ''),
                            powered_by:   @json($dSalesBrand['full_name']),
                            invoice_no:   sale.invoice_no,
                            date:         sale.date_long || sale.date_display,
                            driver:       @json(auth()->user()->name),
                            vehicle:      '',
                            customer:     sale.customer,
                            phone:        sale.phone || '',
                            payment_type: sale.payment_type || 'cash',
                            discount:     0,
                            total:        sale.total,
                            paid:         sale.paid,
                            due:          sale.due,
                            items:        sale.items || []
                        };
                        window.JTThermalPrinter.printReceipt(payload, printFallback);
                        return;
                    }

                    printFallback();
                },

                printReceiptIframe(sale) {
                    const esc = (v) => String(v ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');

                    const rows = sale.items.map(i => `
                        <tr>
                            <td>${esc(i.name)}</td>
                            <td style="text-align:center">${i.qty} ${esc(i.unit)}</td>
                            <td style="text-align:right">${i.unit_price.toFixed(2)}</td>
                            <td style="text-align:right">${i.total.toFixed(2)}</td>
                        </tr>
                    `).join('');

                    const html = `
                        <!doctype html>
                        <html>
                        <head>
                            <meta charset="utf-8">
                            <title>Receipt ${esc(sale.invoice_no)}</title>
                            <style>
                                * { font-family: 'Courier New', monospace; }
                                body { width: 80mm; padding: 6px; margin: 0; color: #000; font-size: 12px; }
                                h1 { font-size: 16px; margin: 0 0 2px; text-align: center; }
                                .muted { color: #555; }
                                .center { text-align: center; }
                                .right { text-align: right; }
                                .bold { font-weight: bold; }
                                hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
                                table { width: 100%; border-collapse: collapse; font-size: 11px; }
                                th, td { padding: 2px 0; }
                                .totals td { padding: 2px 0; }
                                .footer { text-align: center; font-size: 10px; margin-top: 8px; }
                            </style>
                        </head>
                        @php $dSalesBrand = \App\Models\SiteSetting::brandContext(); @endphp
                        <body>
                            <h1>${esc(@json($dSalesBrand['upper_name']))}</h1>
                            <div class="center muted">${esc(@json($dSalesBrand['tagline']))} · Driver Sales Receipt</div>
                            ${@json($dSalesBrand['phone'] ?: '') ? `<div class="center muted" style="font-size:10px;">${esc(@json($dSalesBrand['phone']))}</div>` : ''}
                            <hr>
                            <div><span class="bold">Invoice:</span> ${esc(sale.invoice_no)}</div>
                            <div><span class="bold">Date:</span> ${esc(sale.date_long)}</div>
                            <div><span class="bold">Customer:</span> ${esc(sale.customer)}</div>
                            ${sale.phone ? `<div><span class="bold">Phone:</span> ${esc(sale.phone)}</div>` : ''}
                            <hr>
                            <table>
                                <thead>
                                    <tr>
                                        <th style="text-align:left">Item</th>
                                        <th style="text-align:center">Qty</th>
                                        <th style="text-align:right">Rate</th>
                                        <th style="text-align:right">Amt</th>
                                    </tr>
                                </thead>
                                <tbody>${rows}</tbody>
                            </table>
                            <hr>
                            <table class="totals">
                                <tr><td class="bold">Total</td><td class="right bold">Rs. ${sale.total.toFixed(2)}</td></tr>
                                <tr><td>Paid (${esc(sale.payment_type)})</td><td class="right">Rs. ${sale.paid.toFixed(2)}</td></tr>
                                <tr><td>Balance Due</td><td class="right">Rs. ${sale.due.toFixed(2)}</td></tr>
                            </table>
                            <hr>
                            <div class="footer">
                                Thank you for your business!<br>
                                Powered by ${esc(@json($dSalesBrand['full_name']))}
                            </div>
                            <script>
                                window.onload = function() {
                                    window.focus();
                                    window.print();
                                };
                                window.onafterprint = function() {
                                    window.close();
                                };
                            <\/script>
                        </body>
                        </html>
                    `;

                    const frame = document.getElementById('sales-receipt-frame');
                    const doc = frame.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();
                }
            }
        }
    </script>
</x-app-layout>