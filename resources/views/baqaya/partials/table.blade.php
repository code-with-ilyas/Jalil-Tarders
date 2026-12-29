{{-- TABLE 1: DUE / PENDING BAQAYA --}}
<div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200 mb-6">
    <div class="h-1 bg-gradient-to-r from-[#E11D2E] via-[#123A62] to-[#0A2540]"></div>
    <div class="px-5 py-3 border-b border-slate-200 bg-red-50 flex items-center justify-between flex-wrap gap-2">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E]"></span>
            <h3 class="font-black text-sm sm:text-base text-[#0A2540]">Pending Baqaya (Due Table)</h3>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            <span class="text-[10px] font-black uppercase tracking-widest text-[#E11D2E]">{{ $customers->total() }} Pending</span>
            <a href="{{ route('baqaya.print-pending', array_filter(['search' => request('search')])) }}"
               target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 bg-[#0A2540] hover:bg-[#123A62] text-white px-3.5 py-1.5 rounded-lg font-black text-[11px] transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print A4
            </a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Customer</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Phone</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Baqaya Amount</th>
                    <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($customers as $customer)
                @php $due = $customer->sales_sum_due_amount ?? 0; @endphp
                <tr data-row class="hover:bg-slate-50 transition-colors">
                    <td class="px-4 py-3">
                        <div class="font-bold text-sm text-gray-900">{{ $customer->name }}</div>
                        <div class="text-[10px] text-slate-500 uppercase font-black tracking-wider">{{ $customer->type }}</div>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">{{ $customer->phone ?? 'N/A' }}</td>
                    <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">
                        Rs. {{ number_format($due, 2) }}
                    </td>

                    {{-- Actions --}}
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                            <button type="button"
                                    onclick="openReceivePaymentModal({ customerId: {{ $customer->id }}, customerName: @js($customer->name), dueAmount: {{ (float) $due }} })"
                                    class="inline-flex items-center gap-1 bg-[#00A651] hover:bg-[#007A3D] text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                + Receive
                            </button>

                            <a href="{{ route('baqaya.show', $customer) }}"
                               class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                View
                            </a>

                            <a href="{{ route('baqaya.whatsapp', $customer) }}"
                               class="inline-flex items-center gap-1 bg-slate-100 text-[#0A2540] border border-slate-200 hover:bg-[#0A2540] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition"
                               title="View Khata Register Table & Print/WhatsApp">
                                Khata Slip
                            </a>

                            @if($customer->phone)
                                <a href="{{ route('baqaya.whatsapp.send', $customer) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="inline-flex items-center gap-1 bg-green-50 text-[#00A651] border border-green-200 hover:bg-[#007A3D] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition"
                                   title="Open WhatsApp Directly (One Click)">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                    WhatsApp
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="px-6 py-16 text-center">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                            <span class="text-3xl">🎉</span>
                        </div>
                        <div class="text-lg font-black text-gray-500">No outstanding balances!</div>
                        <p class="text-sm text-gray-400 mt-1">All customers are cleared.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
        {{ $customers->links() }}
    </div>
    @endif
</div>

{{-- TABLE 2: CLEARED BAQAYA ACCOUNTS --}}
@if(isset($clearedCustomers))
<div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
    <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#0A2540]"></div>
    <div class="px-5 py-3 border-b border-slate-200 bg-green-50 flex items-center justify-between flex-wrap gap-2">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-[#00A651]"></span>
            <h3 class="font-black text-sm sm:text-base text-[#0A2540]">Cleared Accounts (Paid Table)</h3>
        </div>
        <span class="text-[10px] font-black uppercase tracking-widest text-[#00A651]">✓ {{ $clearedCustomers->total() }} Cleared</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#0A2540] text-white border-b-2 border-[#00A651]">
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Customer</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Phone</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Total Billed</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Total Paid</th>
                    <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Status</th>
                    <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($clearedCustomers as $cc)
                <tr data-row class="hover:bg-slate-50 transition-colors">
                    <td class="px-4 py-3">
                        <div class="font-bold text-sm text-gray-900">{{ $cc->name }}</div>
                        <div class="text-[10px] text-slate-500 uppercase font-black tracking-wider">{{ $cc->type }}</div>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">{{ $cc->phone ?? 'N/A' }}</td>
                    <td class="px-4 py-3 text-right font-bold text-sm text-[#0A2540] tabular-nums">
                        Rs. {{ number_format($cc->sales_sum_total_amount ?? 0, 2) }}
                    </td>
                    <td class="px-4 py-3 text-right font-black text-sm text-[#00A651] tabular-nums">
                        Rs. {{ number_format($cc->sales_sum_paid_amount ?? 0, 2) }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[10px] font-black uppercase">
                            ✓ Cleared
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                            <a href="{{ route('baqaya.show', $cc) }}"
                               class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                Statement
                            </a>
                            <a href="{{ route('customers.ledger', $cc) }}"
                               class="inline-flex items-center bg-slate-100 text-[#0A2540] border border-slate-200 hover:bg-[#0A2540] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">
                                Ledger
                            </a>
                            @if($cc->phone)
                                <a href="{{ route('baqaya.whatsapp.send', $cc) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="inline-flex items-center gap-1 bg-green-50 text-[#00A651] border border-green-200 hover:bg-[#007A3D] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition"
                                   title="Open WhatsApp Directly (One Click)">
                                    WhatsApp
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-10 text-center text-sm font-bold text-gray-400">
                        No cleared customer accounts found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($clearedCustomers->hasPages())
    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
        {{ $clearedCustomers->links() }}
    </div>
    @endif
</div>
@endif
