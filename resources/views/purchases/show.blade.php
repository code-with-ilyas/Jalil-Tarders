<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">{{ $purchase->purchase_no }}</h2>
                <p class="text-sm text-slate-500">{{ $purchase->supplier->name ?? '—' }} · {{ $purchase->purchase_date->format('d M, Y') }}</p>
            </div>
            <div class="flex gap-2">
                @can('view purchase returns')
                    <a href="{{ route('purchase-returns.create', ['purchase_id' => $purchase->id]) }}" class="px-4 py-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white rounded-lg font-bold text-sm transition">Return Items</a>
                @endcan
                @if($purchase->status !== 'paid' && (float) $purchase->due_amount > 0 && $purchase->returns()->count() === 0)
                    <a href="{{ route('purchases.edit', $purchase) }}" class="px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-lg font-bold text-sm transition">Edit</a>
                @endif
                <a href="{{ route('purchases.index') }}" class="px-4 py-2 bg-white border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 rounded-lg font-bold text-sm transition">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="{ showPaymentModal: false }">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
        @endif

        {{-- Purchase Summary --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-lg">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-4">
                <div>
                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Total</div>
                    <div class="text-2xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($purchase->total_amount, 2) }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-black text-orange-600 uppercase tracking-widest">Returned</div>
                    <div class="text-2xl font-black text-orange-600 tabular-nums">Rs. {{ number_format($purchase->returnedAmount(), 2) }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest">Paid</div>
                    <div class="text-2xl font-black text-[#00A651] tabular-nums">Rs. {{ number_format($purchase->paid_amount, 2) }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-black text-red-700 uppercase tracking-widest">Due</div>
                    <div class="text-2xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($purchase->due_amount, 2) }}</div>
                </div>
            </div>

            {{-- Items Table --}}
            <div class="pt-4 border-t border-slate-200">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Items</div>
                @if($purchase->items->isNotEmpty())
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b-2 border-[#0A2540]">
                                <th class="text-left py-1.5 font-black text-[#0A2540] text-[10px] uppercase">Item</th>
                                <th class="text-center py-1.5 font-black text-[#0A2540] text-[10px] uppercase">Qty</th>
                                <th class="text-right py-1.5 font-black text-[#0A2540] text-[10px] uppercase">Rate</th>
                                <th class="text-right py-1.5 font-black text-[#0A2540] text-[10px] uppercase">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($purchase->items as $item)
                            <tr>
                                <td class="py-1.5 font-bold text-gray-800">{{ $item->product_name }}</td>
                                <td class="py-1.5 text-center font-bold text-gray-700">{{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }} {{ \App\Models\Product::cleanUnitLabel($item->unit) }}</td>
                                <td class="py-1.5 text-right font-semibold text-gray-600 tabular-nums">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td class="py-1.5 text-right font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($item->total, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-slate-200">
                                <td colspan="3" class="text-right py-2 text-xs font-black text-[#0A2540] uppercase tracking-widest">Total</td>
                                <td class="text-right py-2 font-black text-base text-[#0A2540] tabular-nums">Rs. {{ number_format($purchase->items->sum('total'), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @elseif($purchase->items_summary)
                    <div class="text-sm whitespace-pre-line text-gray-800">{{ $purchase->items_summary }}</div>
                @else
                    <div class="text-sm text-gray-400">No items</div>
                @endif
            </div>

            @if($purchase->supplier_invoice_no || $purchase->notes)
            <div class="mt-3 pt-3 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                @if($purchase->supplier_invoice_no)
                    <div><span class="font-bold text-[#0A2540]">Invoice:</span> {{ $purchase->supplier_invoice_no }}</div>
                @endif
                @if($purchase->notes)
                    <div class="sm:col-span-2"><span class="font-bold text-[#0A2540]">Notes:</span> {{ $purchase->notes }}</div>
                @endif
            </div>
            @endif

            <div class="mt-4 pt-4 border-t border-slate-200 flex items-center justify-between">
                @php $badge = match($purchase->status) {
                    'paid' => 'bg-green-100 text-green-700 border-green-200',
                    'partial' => 'bg-orange-100 text-orange-700 border-orange-200',
                    'returned' => 'bg-blue-100 text-blue-700 border-blue-200',
                    default => 'bg-red-100 text-red-700 border-red-200',
                }; @endphp
                <span class="inline-flex px-3 py-1 rounded-full text-[10px] font-black uppercase border {{ $badge }}">{{ $purchase->status }}</span>

                @if($purchase->due_amount > 0)
                    <button @click="showPaymentModal = true" class="inline-flex items-center gap-2 bg-[#00A651] hover:bg-[#007A3D] text-white px-4 py-2 rounded-lg font-black text-xs shadow-lg shadow-green-200 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        Record Payment
                    </button>
                @endif
            </div>
        </div>

        {{-- Purchase Returns --}}
        @if($purchase->returns->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">Purchase Returns</h3>
                <span class="text-xs text-slate-500 font-bold">{{ $purchase->returns->count() }} return(s) · Rs. {{ number_format($purchase->returnedAmount(), 0) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase">Return #</th>
                            <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase">Date</th>
                            <th class="px-4 py-2.5 text-left text-[10px] font-black uppercase">Items</th>
                            <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase">Amount</th>
                            <th class="px-4 py-2.5 text-right text-[10px] font-black uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($purchase->returns as $ret)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-bold text-[#0A2540]">{{ $ret->return_no }}</td>
                            <td class="px-4 py-2.5 font-semibold text-gray-600">{{ $ret->return_date->format('d M, Y') }}</td>
                            <td class="px-4 py-2.5 text-gray-700">{{ \Illuminate\Support\Str::limit($ret->items->pluck('product_name')->implode(', '), 50) }}</td>
                            <td class="px-4 py-2.5 text-right font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($ret->total_amount, 0) }}</td>
                            <td class="px-4 py-2.5 text-right">
                                <a href="{{ route('purchase-returns.show', $ret) }}" class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">View</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Payment History --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">Payment History</h3>
                <span class="text-xs text-slate-500 font-bold">{{ $purchase->payments()->count() }} payment(s)</span>
            </div>

            @if($purchase->payments()->count() === 0)
                <div class="px-6 py-16 text-center">
                    <div class="text-4xl mb-3">💳</div>
                    <div class="text-lg font-black text-gray-500">No payments yet</div>
                    <p class="text-sm text-gray-400 mt-1">Click "Record Payment" above to start tracking</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Date</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white">Amount</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase text-white">Method</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Reference</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase text-white">Email</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase text-white">By</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($purchase->payments as $payment)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-xs text-gray-700 whitespace-nowrap">{{ $payment->paid_at->format('d M, Y h:i A') }}</td>
                                <td class="px-4 py-3 text-right font-black text-sm text-[#00A651] tabular-nums">Rs. {{ number_format($payment->amount, 0) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-blue-50 text-[#0A2540] border border-slate-200">{{ $payment->payment_method }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">{{ $payment->reference_no ?? '—' }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if($payment->email_sent_at)
                                        <span class="inline-flex items-center gap-1 text-[10px] font-black text-[#00A651]" title="Sent {{ $payment->email_sent_at->format('d M, Y h:i A') }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                            Sent
                                        </span>
                                    @else
                                        <span class="text-[10px] font-bold text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center text-xs text-gray-600">{{ $payment->createdBy->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('purchases.payments.destroy', $payment) }}" onsubmit="return confirm('Payment delete karni hai? Balance recalculate ho jayega.')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white px-2 py-1 rounded-md font-black text-[10px] transition">Del</button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Record Payment Modal --}}
        <div x-show="showPaymentModal" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
            <div @click.outside="showPaymentModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden border border-slate-200">
                <div class="bg-[#0A2540] border-b-2 border-[#E11D2E] p-5 flex justify-between items-center">
                    <h3 class="font-black text-white text-sm uppercase tracking-widest">Record Payment</h3>
                    <button @click="showPaymentModal = false" class="text-blue-200 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('purchases.payments.store', $purchase) }}" class="p-5 space-y-4">
                    @csrf

                    <div class="bg-slate-50 rounded-xl p-3 text-xs text-gray-600 border border-slate-200">
                        <strong>Remaining Due:</strong>
                        <span class="float-right font-black text-[#E11D2E] text-base">Rs. {{ number_format($purchase->due_amount, 2) }}</span>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-[#0A2540] uppercase mb-1">Amount (Rs.) *</label>
                        <input type="number" step="0.01" name="amount" value="{{ $purchase->due_amount }}" min="0.01" max="{{ $purchase->due_amount }}" required class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white font-black text-lg text-[#00A651]">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-black text-[#0A2540] uppercase mb-1">Method *</label>
                            <select name="payment_method" required class="w-full px-3 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white font-bold text-sm">
                                <option value="cash">Cash</option>
                                <option value="bank">Bank</option>
                                <option value="cheque">Cheque</option>
                                <option value="online">Online</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-[#0A2540] uppercase mb-1">Date *</label>
                            <input type="datetime-local" name="paid_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full px-3 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white font-medium text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-[#0A2540] uppercase mb-1">Reference #</label>
                        <input type="text" name="reference_no" placeholder="Cheque/TXN # (optional)" class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white font-medium text-sm">
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-[#0A2540] uppercase mb-1">Notes</label>
                        <textarea name="notes" rows="2" class="w-full px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white font-medium text-sm"></textarea>
                    </div>

                    @if($purchase->supplier?->email)
                        <div class="text-[10px] text-[#00A651] bg-green-50 border border-green-200 rounded-lg px-3 py-2">
                            📧 Email will be sent to <strong>{{ $purchase->supplier->email }}</strong>
                        </div>
                    @else
                        <div class="text-[10px] text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
                            ⚠ Supplier has no email — email will be skipped
                        </div>
                    @endif

                    <div class="flex gap-2 pt-2">
                        <button type="button" @click="showPaymentModal = false" class="flex-1 px-4 py-3 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold text-sm transition">Cancel</button>
                        <button type="submit" class="flex-1 bg-[#00A651] hover:bg-[#007A3D] text-white px-4 py-3 rounded-xl font-black text-sm shadow-lg shadow-green-200 transition">Save Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>[x-cloak] { display: none !important; }</style>
</x-app-layout>