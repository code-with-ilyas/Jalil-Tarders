{{-- Payments Table — Reusable Partial (for AJAX) --}}
<div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
    <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">S.No</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Date</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Customer</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Amount</th>
                    <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Method</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Received By</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Reference</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Notes</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($payments as $payment)
                <tr data-row class="hover:bg-slate-50 transition-colors">
                    <td class="px-4 py-3 text-sm font-black text-[#0A2540] tabular-nums">
                        {{ $payments->firstItem() + $loop->index }}
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                        <div class="font-semibold">{{ $payment->created_at->format('d M, Y') }}</div>
                        <div class="text-xs text-gray-400">{{ $payment->created_at->format('h:i A') }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <a href="{{ route('customers.ledger', $payment->customer_id) }}" class="hover:text-[#E11D2E] transition">
                            <div class="font-bold text-sm text-gray-900">{{ $payment->customer->name ?? '—' }}</div>
                            <div class="text-xs text-gray-500">{{ $payment->customer->phone ?? '' }}</div>
                        </a>
                    </td>
                    <td class="px-4 py-3 text-right font-black text-sm text-[#00A651] tabular-nums">
                        Rs. {{ number_format($payment->amount, 2) }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider">
                            {{ $payment->payment_method }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        @if($payment->receivedByName())
                            <div class="font-bold text-sm text-gray-900">{{ $payment->receivedByName() }}</div>
                            @if($payment->receiver)
                                <div class="text-xs text-[#00A651] font-semibold">System user</div>
                            @else
                                <div class="text-xs text-gray-400">Free text</div>
                            @endif
                        @else
                            <span class="text-gray-400 italic text-xs">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs font-mono text-gray-600">{{ $payment->reference_no ?? '—' }}</td>
                    <td class="px-4 py-3 text-xs text-gray-600 max-w-xs truncate" title="{{ $payment->notes }}">
                        {{ $payment->notes ?? '—' }}
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-1.5">
                            <a href="{{ route('payments.print', ['payment' => $payment->id, 'back' => url()->current()]) }}"
                               class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                Print
                            </a>
                            <a href="{{ route('payments.edit', $payment) }}"
                               class="inline-flex items-center gap-1 bg-slate-50 text-[#0A2540] border border-slate-300 hover:bg-[#0A2540] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('payments.destroy', $payment) }}"
                                  onsubmit="return confirm('Delete this payment? The related sales\' due will NOT be reversed automatically.')"
                                  class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 px-3 py-1.5 rounded-lg font-black text-xs transition">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="px-6 py-16 text-center">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                            <span class="text-3xl">💰</span>
                        </div>
                        <div class="text-lg font-black text-gray-500">No payments found</div>
                        <p class="text-sm text-gray-400 mt-1">Try changing filters or search.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($payments->hasPages())
    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
        {{ $payments->links() }}
    </div>
    @endif
</div>