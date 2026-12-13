<div data-due-total="{{ $dueCustomers->total() }}" data-cleared-total="{{ $clearedCustomers->total() }}" class="space-y-6">
    {{-- Summary Counts --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#E11D2E] shadow-sm flex items-center justify-between">
            <div>
                <div class="text-[10px] font-black text-[#E11D2E] uppercase tracking-widest">Due / Pending Accounts</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums mt-0.5">{{ $dueCustomers->total() }}</div>
            </div>
            <span class="px-3 py-1 rounded-full bg-red-50 text-[#E11D2E] border border-red-200 text-xs font-black">Due Table</span>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#00A651] shadow-sm flex items-center justify-between">
            <div>
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest">Cleared Accounts</div>
                <div class="text-2xl font-black text-[#00A651] tabular-nums mt-0.5">{{ $clearedCustomers->total() }}</div>
            </div>
            <span class="px-3 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-xs font-black">Cleared Table</span>
        </div>
    </div>

    {{-- ═════════════ TABLE 1: DUE / PENDING CUSTOMERS ═════════════ --}}
    @if(($filter ?? 'both') !== 'paid')
    <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-[#E11D2E] to-[#0A2540]"></div>
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2 bg-red-50">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E]"></span>
                <h3 class="font-black text-base text-[#0A2540]">Due / Pending Ledger ({{ $dueCustomers->total() }})</h3>
            </div>
            <span class="text-[10px] font-black uppercase tracking-widest text-[#E11D2E]">Moves to Cleared when Due = 0</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <th class="px-5 py-3 text-left text-[10px] font-black uppercase tracking-widest">S.No</th>
                        <th class="px-5 py-3 text-left text-[10px] font-black uppercase tracking-widest">Customer</th>
                        <th class="px-5 py-3 text-left text-[10px] font-black uppercase tracking-widest">Type</th>
                        <th class="px-5 py-3 text-right text-[10px] font-black uppercase tracking-widest">Total Billed</th>
                        <th class="px-5 py-3 text-right text-[10px] font-black uppercase tracking-widest">Total Paid</th>
                        <th class="px-5 py-3 text-right text-[10px] font-black uppercase tracking-widest">Due (Bakaya)</th>
                        <th class="px-5 py-3 text-right text-[10px] font-black uppercase tracking-widest">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($dueCustomers as $customer)
                    @php
                        $totalBilled = $customer->sales->sum('total_amount');
                        $totalPaid = $customer->sales->sum('paid_amount');
                        $totalDue = $customer->sales->sum('due_amount');
                    @endphp
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-5 py-3.5 text-xs font-black text-[#0A2540] tabular-nums">{{ $dueCustomers->firstItem() + $loop->index }}</td>
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-sm text-[#0A2540]">{{ $customer->name }}</div>
                            <div class="text-xs text-slate-500">{{ $customer->phone }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="bg-blue-50 text-[#0A2540] text-[10px] font-black px-2.5 py-0.5 rounded-full border border-slate-200 uppercase">{{ $customer->type }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-right font-semibold text-sm text-[#0A2540] tabular-nums">Rs. {{ number_format($totalBilled, 2) }}</td>
                        <td class="px-5 py-3.5 text-right font-semibold text-sm text-[#00A651] tabular-nums">Rs. {{ number_format($totalPaid, 2) }}</td>
                        <td class="px-5 py-3.5 text-right font-black text-base text-[#E11D2E] tabular-nums">Rs. {{ number_format($totalDue, 2) }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                <button type="button"
                                        onclick="openReceivePaymentModal({ customerId: {{ $customer->id }}, customerName: @js($customer->name), dueAmount: {{ (float) $totalDue }} })"
                                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-3 py-1.5 rounded-lg font-black text-xs transition shadow-sm">
                                    + Receive
                                </button>
                                <a href="{{ route('customers.ledger', $customer) }}"
                                   class="bg-[#0A2540] hover:bg-[#123A62] text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                    Ledger
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="text-base font-black text-[#00A651]">🎉 No matching due balances found!</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($dueCustomers->hasPages())
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200">{{ $dueCustomers->links() }}</div>
        @endif
    </div>
    @endif

    {{-- ═════════════ TABLE 2: CLEARED CUSTOMERS ═════════════ --}}
    @if(($filter ?? 'both') !== 'due')
    <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#0A2540]"></div>
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2 bg-green-50">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#00A651]"></span>
                <h3 class="font-black text-base text-[#0A2540]">Cleared Accounts ({{ $clearedCustomers->total() }})</h3>
            </div>
            <span class="text-[10px] font-black uppercase tracking-widest text-[#00A651]">✓ Account Cleared (Rs. 0 Due)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-[#0A2540] text-white border-b-2 border-[#00A651]">
                        <th class="px-5 py-3 text-left text-[10px] font-black uppercase tracking-widest">S.No</th>
                        <th class="px-5 py-3 text-left text-[10px] font-black uppercase tracking-widest">Customer</th>
                        <th class="px-5 py-3 text-left text-[10px] font-black uppercase tracking-widest">Type</th>
                        <th class="px-5 py-3 text-right text-[10px] font-black uppercase tracking-widest">Total Billed</th>
                        <th class="px-5 py-3 text-right text-[10px] font-black uppercase tracking-widest">Total Paid</th>
                        <th class="px-5 py-3 text-center text-[10px] font-black uppercase tracking-widest">Status</th>
                        <th class="px-5 py-3 text-right text-[10px] font-black uppercase tracking-widest">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($clearedCustomers as $customer)
                    @php
                        $totalBilled = $customer->sales->sum('total_amount');
                        $totalPaid = $customer->sales->sum('paid_amount');
                    @endphp
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-5 py-3.5 text-xs font-black text-[#0A2540] tabular-nums">{{ $clearedCustomers->firstItem() + $loop->index }}</td>
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-sm text-[#0A2540]">{{ $customer->name }}</div>
                            <div class="text-xs text-slate-500">{{ $customer->phone }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="bg-blue-50 text-[#0A2540] text-[10px] font-black px-2.5 py-0.5 rounded-full border border-slate-200 uppercase">{{ $customer->type }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-right font-semibold text-sm text-[#0A2540] tabular-nums">Rs. {{ number_format($totalBilled, 2) }}</td>
                        <td class="px-5 py-3.5 text-right font-black text-sm text-[#00A651] tabular-nums">Rs. {{ number_format($totalPaid, 2) }}</td>
                        <td class="px-5 py-3.5 text-center">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[10px] font-black uppercase">✓ Cleared</span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('customers.ledger', $customer) }}"
                               class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                View Ledger
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-sm font-bold text-gray-400">No cleared customer accounts found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($clearedCustomers->hasPages())
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200">{{ $clearedCustomers->links() }}</div>
        @endif
    </div>
    @endif
</div>
