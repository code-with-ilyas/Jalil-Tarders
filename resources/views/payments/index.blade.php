<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Payments Received</h2>
                <p class="text-sm text-slate-500 mt-1">Track received payments &amp; who collected them</p>
            </div>
            <button type="button" onclick="openReceivePaymentModal()"
                    class="inline-flex items-center gap-2 bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-green-200 hover:-translate-y-0.5">
                + Receive Payment
            </button>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="livePaymentsSearch()" x-init="init()">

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
        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm flex items-start gap-2">
                <svg class="w-5 h-5 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Stats Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white p-5 rounded-xl border border-slate-200 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest">Total Received</div>
                <div class="text-2xl font-black text-[#00A651] mt-1 tabular-nums">Rs. {{ number_format($totalAmount, 2) }}</div>
            </div>
            <div class="bg-white p-5 rounded-xl border border-slate-200 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Payments Count</div>
                <div class="text-2xl font-black text-[#0A2540] mt-1 tabular-nums">{{ $totalCount }}</div>
            </div>
        </div>

        {{-- Collector / Receiver Breakdown ("Kon Kon Receive Karta Hai") --}}
        @if(isset($collectorStats) && $collectorStats->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-[#00A651] rounded-full"></span>
                    <h3 class="text-sm font-black text-[#0A2540]">Received By Summary (Collectors)</h3>
                </div>
                <button type="button" x-show="receiver" @click="receiver = ''; doSearch()" style="display:none"
                        class="text-xs font-bold text-[#E11D2E] hover:underline">
                    Show All Collectors
                </button>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                @foreach($collectorStats as $cs)
                    <button type="button"
                            @if($cs['user_id']) @click="receiver = '{{ $cs['user_id'] }}'; doSearch()" @endif
                            :class="receiver == '{{ $cs['user_id'] }}' ? 'border-[#E11D2E] bg-red-50' : 'border-slate-200 bg-slate-50 hover:border-[#0A2540]'"
                            class="text-left p-3 rounded-xl border transition">
                        <div class="text-xs font-black text-[#0A2540] truncate">{{ $cs['name'] }}</div>
                        <div class="text-sm font-black text-[#00A651] tabular-nums mt-0.5">Rs. {{ number_format($cs['total'], 0) }}</div>
                        <div class="text-[10px] font-bold text-slate-500 mt-0.5">{{ $cs['count'] }} {{ $cs['count'] === 1 ? 'payment' : 'payments' }}</div>
                    </button>
                @endforeach
            </div>
        </div>
        @endif

        {{-- LIVE SEARCH Bar (No Filter Button) --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-4 sm:p-5">
                {{-- Search input --}}
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-[#0A2540]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </span>
                    <input type="text"
                           x-model="search"
                           @input.debounce.300ms="doSearch()"
                           placeholder="Search by customer name, phone, reference, or notes..."
                           class="w-full pl-12 pr-12 py-3.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">

                    {{-- Loading spinner --}}
                    <span x-show="loading" class="absolute right-4 top-1/2 -translate-y-1/2 text-[#E11D2E]" style="display: none;">
                        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>

                    {{-- Clear button --}}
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

                {{-- Instant filters --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3">
                    <div>
                        <label class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest">Period</label>
                        <select x-model="filter" @change="doSearch()"
                                class="w-full mt-1 px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                            <option value="all">All time</option>
                            <option value="today">Today</option>
                            <option value="this_month">This month</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest">Received By</label>
                        <select x-model="receiver" @change="doSearch()"
                                class="w-full mt-1 px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                            <option value="">All receivers</option>
                            @foreach($receivers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest">Method</label>
                        <select x-model="method" @change="doSearch()"
                                class="w-full mt-1 px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                            <option value="">All methods</option>
                            @foreach(['cash','bank','easypaisa','jazzcash','cheque'] as $m)
                                <option value="{{ $m }}">{{ ucfirst($m) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Result count --}}
                <div x-show="search.length > 0 || filter !== 'all' || receiver || method" class="mt-2 text-xs text-gray-500 font-semibold" style="display: none;">
                    <span x-text="resultCount"></span> result(s) found
                    <template x-if="search.length > 0">
                        <span> for "<span x-text="search" class="text-[#0A2540] font-bold"></span>"</span>
                    </template>
                </div>
            </div>
        </div>

        {{-- RESULTS AREA — re-rendered by AJAX --}}
        <div id="payments-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200">
            @include('payments.partials.table')
        </div>

        {{-- ═════════════ DUE VS CLEARED ACCOUNTS SPLIT TABLES ═════════════ --}}
        @if(isset($dueAccounts) && isset($clearedAccounts))
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 pt-2">

            {{-- Table 1: Pending Due Accounts --}}
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="h-1 bg-gradient-to-r from-[#E11D2E] to-[#0A2540]"></div>
                <div class="px-5 py-3.5 border-b border-slate-200 bg-red-50 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E]"></span>
                        <h3 class="font-black text-sm sm:text-base text-[#0A2540]">Pending Dues ({{ $dueAccounts->total() }})</h3>
                    </div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-[#E11D2E]">Due Table</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">Customer</th>
                                <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Due</th>
                                <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($dueAccounts as $da)
                            @php $daDue = (float) ($da->sales_sum_due_amount ?? 0); @endphp
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3">
                                    <a href="{{ route('customers.ledger', $da) }}" class="font-bold text-sm text-[#0A2540] hover:text-[#E11D2E] transition">{{ $da->name }}</a>
                                    <div class="text-[11px] text-slate-500">{{ $da->phone ?? 'No phone' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">
                                    Rs. {{ number_format($daDue, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button"
                                            onclick="openReceivePaymentModal({ customerId: {{ $da->id }}, customerName: @js($da->name), dueAmount: {{ $daDue }} })"
                                            class="bg-[#00A651] hover:bg-[#007A3D] text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                        + Receive
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="px-4 py-10 text-center text-sm font-black text-[#00A651]">🎉 All dues cleared!</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($dueAccounts->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $dueAccounts->links() }}</div>
                @endif
            </div>

            {{-- Table 2: Cleared Accounts --}}
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#0A2540]"></div>
                <div class="px-5 py-3.5 border-b border-slate-200 bg-green-50 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#00A651]"></span>
                        <h3 class="font-black text-sm sm:text-base text-[#0A2540]">Cleared Accounts ({{ $clearedAccounts->total() }})</h3>
                    </div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-[#00A651]">✓ Cleared Table</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#00A651]">
                                <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase tracking-widest">Customer</th>
                                <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Total Paid</th>
                                <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase tracking-widest">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($clearedAccounts as $ca)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3">
                                    <a href="{{ route('customers.ledger', $ca) }}" class="font-bold text-sm text-[#0A2540] hover:text-[#00A651] transition">{{ $ca->name }}</a>
                                    <div class="text-[11px] text-slate-500">{{ $ca->phone ?? 'No phone' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-black text-sm text-[#00A651] tabular-nums">
                                    Rs. {{ number_format($ca->sales_sum_paid_amount ?? 0, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[10px] font-black">✓ Cleared</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="px-4 py-10 text-center text-sm font-bold text-gray-400">No cleared accounts yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($clearedAccounts->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $clearedAccounts->links() }}</div>
                @endif
            </div>

        </div>
        @endif

    </div>

    @include('payments.partials.receive-modal')

    <script>
        function livePaymentsSearch() {
            return {
                search: '{{ request('search', '') }}',
                filter: '{{ request('filter', 'all') }}',
                receiver: '{{ request('receiver', '') }}',
                method: '{{ request('method', '') }}',
                loading: false,
                resultCount: 0,
                timer: null,

                init() {
                    this.updateCount();
                },

                doSearch() {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.performSearch(), 250);
                },

                async performSearch() {
                    this.loading = true;

                    const params = new URLSearchParams();
                    if (this.search) params.set('search', this.search);
                    if (this.filter && this.filter !== 'all') params.set('filter', this.filter);
                    if (this.receiver) params.set('receiver', this.receiver);
                    if (this.method) params.set('method', this.method);

                    try {
                        const url = `{{ route('payments.index') }}?${params.toString()}&ajax=1`;
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        if (!response.ok) throw new Error('Network error');

                        const html = await response.text();
                        document.getElementById('payments-results').innerHTML = html;
                        this.updateCount();

                        const newUrl = params.toString() ? `?${params.toString()}` : window.location.pathname;
                        window.history.replaceState({}, '', newUrl);

                    } catch (error) {
                        console.error('Search failed:', error);
                    } finally {
                        this.loading = false;
                    }
                },

                updateCount() {
                    const rows = document.querySelectorAll('#payments-results tbody tr[data-row]');
                    this.resultCount = rows.length;
                }
            }
        }
    </script>
</x-app-layout>