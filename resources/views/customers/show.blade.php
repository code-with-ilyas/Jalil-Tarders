<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">{{ $customer->name }}</h2>
                <p class="text-sm text-slate-500">{{ ucfirst($customer->type ?? '') }}{{ $customer->phone ? ' • ' . $customer->phone : '' }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('customers.ledger', $customer) }}" class="px-4 py-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white rounded-lg font-black text-sm transition">Ledger</a>
                <a href="{{ route('customers.statements.index', $customer) }}" class="px-4 py-2 bg-[#00A651] hover:bg-[#007A3D] text-white rounded-lg font-black text-sm transition">Statement</a>
                <a href="{{ route('customers.edit', $customer) }}" class="px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-lg font-bold text-sm transition">Edit</a>
                <a href="{{ route('customers.index') }}" class="px-4 py-2 bg-white border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 rounded-lg font-bold text-sm transition">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Customer Info --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-lg grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Name</span><div class="font-black text-[#0A2540]">{{ $customer->name }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Type</span><div class="font-black text-gray-900">{{ ucfirst($customer->type ?? '—') }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Phone</span><div class="font-black text-gray-900">{{ $customer->phone ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">WhatsApp</span><div class="font-black text-gray-900">{{ $customer->whatsapp_number ?? $customer->phone ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Email</span><div class="font-black text-gray-900">{{ $customer->email ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Area</span><div class="font-black text-gray-900">{{ $customer->area ?? '—' }}</div></div>
            @if($customer->address)
                <div class="sm:col-span-2"><span class="text-[10px] font-black text-slate-500 uppercase">Address</span><div class="font-semibold text-gray-700">{{ $customer->address }}</div></div>
            @endif
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Total Billed</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($totalBilled, 0) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest mb-1">Total Paid</div>
                <div class="text-2xl font-black text-[#00A651] tabular-nums">Rs. {{ number_format($totalPaid, 0) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Baqaya Due</div>
                <div class="text-2xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($totalBilled - $totalPaid, 0) }}</div>
            </div>
        </div>

        {{-- Recent Sales --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">Recent Sales</h3>
                <span class="text-xs text-slate-500 font-bold">{{ $sales->total() }} sale(s)</span>
            </div>

            @if($sales->isEmpty())
                <div class="px-6 py-16 text-center">
                    <div class="text-4xl mb-3">🧾</div>
                    <div class="text-lg font-black text-gray-500">No sales yet</div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Invoice #</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Date</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white">Total</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white">Paid</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white">Due</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($sales as $sale)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono text-xs font-bold text-[#0A2540]">{{ $sale->invoice_no }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ $sale->created_at->format('d M, Y') }}</td>
                                <td class="px-4 py-3 text-right font-black text-xs text-gray-900 tabular-nums">Rs. {{ number_format($sale->total_amount, 0) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-xs text-[#00A651] tabular-nums">Rs. {{ number_format($sale->paid_amount, 0) }}</td>
                                <td class="px-4 py-3 text-right font-black text-xs text-[#E11D2E] tabular-nums">Rs. {{ number_format($sale->due_amount, 0) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('sales.show', $sale) }}" class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">View</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($sales->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $sales->links() }}</div>
                @endif
            @endif
        </div>

        {{-- Recent Payments --}}
        @if($payments->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">Recent Payments</h3>
                    <span class="text-xs text-slate-500 font-bold">{{ $payments->total() }} payment(s)</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Date</th>
                                <th class="px-4 py-3 text-right text-[10px] font-black uppercase text-white">Amount</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase text-white">Method</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Reference</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($payments as $payment)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-xs text-gray-700 whitespace-nowrap">{{ $payment->created_at->format('d M, Y') }}</td>
                                <td class="px-4 py-3 text-right font-black text-sm text-[#00A651] tabular-nums">Rs. {{ number_format($payment->amount, 0) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-blue-50 text-[#0A2540] border border-slate-200">{{ $payment->payment_method ?? 'cash' }}</span>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $payment->reference_no ?? '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($payments->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $payments->links() }}</div>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
