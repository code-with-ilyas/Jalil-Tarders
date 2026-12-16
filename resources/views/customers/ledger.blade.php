<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Customer Ledger</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $customer->name }} ({{ ucfirst($customer->type) }})</p>
            </div>
            <div class="flex items-center gap-3 flex-wrap">
                <a href="{{ route('customers.ledger.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Back
                </a>

                <a href="{{ route('customers.statements.index', $customer) }}"
                   class="inline-flex items-center gap-1.5 bg-[#0A2540] text-white hover:bg-[#123A62] px-4 py-2 rounded-xl font-black transition text-sm">
                    Statement
                </a>

                <a href="{{ route('baqaya.whatsapp', $customer) }}"
                   class="inline-flex items-center gap-1.5 bg-green-50 text-[#00A651] border-2 border-green-200 hover:bg-[#00A651] hover:text-white px-4 py-2 rounded-xl font-black transition text-sm">
                    💬 WhatsApp Slip
                </a>

                @if($totalDue > 0)
                    <button type="button"
                            onclick="openReceivePaymentModal({ customerId: {{ $customer->id }}, customerName: @js($customer->name), dueAmount: {{ (float) $totalDue }} })"
                            class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 text-sm">
                        + Receive Payment
                    </button>
                @else
                    <span class="bg-green-50 text-[#00A651] px-6 py-2.5 rounded-xl font-black text-sm border-2 border-green-200">
                        ✓ Account Cleared
                    </span>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-center justify-between gap-3 flex-wrap shadow-sm">
                <div class="flex items-start gap-2.5">
                    <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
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

        {{-- Stats Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-[#0A2540] p-5 rounded-2xl shadow-xl shadow-slate-300 text-white text-center">
                <div class="text-[11px] font-bold text-blue-200 uppercase tracking-widest">Total Billed</div>
                <div class="text-2xl font-black text-white mt-1 tabular-nums">Rs. {{ number_format($totalBilled, 2) }}</div>
            </div>
            <div class="bg-[#00A651] p-5 rounded-2xl shadow-xl shadow-green-200 text-white text-center">
                <div class="text-[11px] font-bold text-green-100 uppercase tracking-widest">Total Paid</div>
                <div class="text-2xl font-black text-white mt-1 tabular-nums">Rs. {{ number_format($totalPaid, 2) }}</div>
            </div>
            <div class="bg-[#E11D2E] p-5 rounded-2xl shadow-xl shadow-red-200 text-white text-center">
                <div class="text-[11px] font-bold text-red-100 uppercase tracking-widest">Current Due (Bakaya)</div>
                <div class="text-2xl font-black text-white mt-1 tabular-nums">Rs. {{ number_format($totalDue, 2) }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

            {{-- Sales History (With Due / Cleared Switcher) --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden" x-data="{ billTab: 'all' }">
                <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50 flex flex-wrap justify-between items-center gap-2">
                    <div>
                        <h3 class="font-black text-[#0A2540]">Sales History</h3>
                        <span class="text-[11px] text-slate-500 font-semibold">{{ $sales->total() }} Invoices</span>
                    </div>
                    <div class="flex gap-1 bg-white p-1 rounded-full border border-slate-200">
                        <button type="button" @click="billTab = 'all'" :class="billTab === 'all' ? 'bg-[#0A2540] text-white' : 'text-slate-600'" class="px-2.5 py-1 rounded-full text-[10px] font-black transition">All</button>
                        <button type="button" @click="billTab = 'due'" :class="billTab === 'due' ? 'bg-[#E11D2E] text-white' : 'text-slate-600'" class="px-2.5 py-1 rounded-full text-[10px] font-black transition">Due</button>
                        <button type="button" @click="billTab = 'cleared'" :class="billTab === 'cleared' ? 'bg-[#00A651] text-white' : 'text-slate-600'" class="px-2.5 py-1 rounded-full text-[10px] font-black transition">Cleared</button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">S.No</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Invoice</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Total</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Paid</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Due</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($sales as $sale)
                            <tr x-show="billTab === 'all' || (billTab === 'due' && {{ $sale->due_amount > 0 ? 'true' : 'false' }}) || (billTab === 'cleared' && {{ $sale->due_amount <= 0 ? 'true' : 'false' }})"
                                class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3 text-xs font-black text-[#0A2540] tabular-nums">{{ $sales->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#0A2540] font-mono">{{ $sale->invoice_no }}</div>
                                    <div class="text-xs text-slate-500">{{ $sale->created_at->format('d M, Y') }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-[#0A2540] tabular-nums">Rs. {{ number_format($sale->total_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-[#00A651] tabular-nums">Rs. {{ number_format($sale->paid_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right font-black tabular-nums {{ $sale->due_amount > 0 ? 'text-[#E11D2E]' : 'text-gray-400' }}">Rs. {{ number_format($sale->due_amount, 2) }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if($sale->due_amount <= 0)
                                        <span class="px-2 py-0.5 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[10px] font-black">✓ Cleared</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-red-50 text-[#E11D2E] border border-red-200 text-[10px] font-black">Due</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center">
                                <div class="text-sm font-bold text-gray-400">No sales yet</div>
                            </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($sales->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $sales->links() }}</div>
                @endif
            </div>

            {{-- Payments History --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
                    <h3 class="font-black text-[#0A2540]">Payments History</h3>
                    <span class="text-xs text-[#00A651] font-black uppercase tracking-wider">{{ $payments->total() }} Entries</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#00A651]">
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">S.No</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Date</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Method</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Received By</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Amount</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Print</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($payments as $payment)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3 text-xs font-black text-[#0A2540] tabular-nums">{{ $payments->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $payment->created_at->format('d M, Y') }}</td>
                                <td class="px-4 py-3">
                                    <span class="bg-blue-50 text-[#0A2540] text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md border border-slate-200">
                                        {{ $payment->payment_method }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $payment->receivedByName() ?? '—' }}</td>
                                <td class="px-4 py-3 text-right font-black text-[#00A651] tabular-nums">Rs. {{ number_format($payment->amount, 2) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('payments.print', ['payment' => $payment->id, 'back' => url()->current()]) }}"
                                       class="inline-flex items-center px-2.5 py-1 rounded-lg bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white font-black text-[10px] transition">
                                        Print
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center">
                                <div class="text-sm font-bold text-gray-400">No payments yet</div>
                            </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($payments->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $payments->links() }}</div>
                @endif
            </div>

        </div>
    </div>

    {{-- Shared Receive Payment & WhatsApp Modals --}}
    @include('payments.partials.receive-modal')
    @include('customers.partials.whatsapp-modal')
</x-app-layout>
