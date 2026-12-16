<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Customer Statement</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $customer->name }} · {{ $rangeLabel }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('customer-statements.pdf', $statement) }}"
                   class="px-4 py-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white rounded-xl font-black text-sm transition shadow-md">PDF</a>
                <a href="{{ route('customer-statements.print', $statement) }}" target="_blank"
                   class="px-4 py-2 bg-[#00A651] hover:bg-[#007A3D] text-white rounded-xl font-black text-sm transition shadow-md">Print</a>
                <a href="{{ route('customers.statements.index', $customer) }}"
                   class="px-4 py-2 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold text-sm transition">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm shadow-sm">{{ session('success') }}</div>
        @endif

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Opening Baqaya</div>
                <div class="text-xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($openingBalance, 2) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Total Sales</div>
                <div class="text-xl font-black text-[#0A2540] tabular-nums">Rs. {{ number_format($totalSales, 2) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest mb-1">Payments</div>
                <div class="text-xl font-black text-[#00A651] tabular-nums">Rs. {{ number_format($totalPayments, 2) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-amber-500 shadow-sm">
                <div class="text-[10px] font-black text-amber-600 uppercase tracking-widest mb-1">Returns</div>
                <div class="text-xl font-black text-amber-600 tabular-nums">Rs. {{ number_format($totalReturns, 2) }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#E11D2E] shadow-sm col-span-2 lg:col-span-1">
                <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Closing Baqaya</div>
                <div class="text-xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($closingBalance, 2) }}</div>
            </div>
        </div>

        {{-- Lines --}}
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h3 class="font-black text-[#0A2540]">Statement Details</h3>
                <span class="text-xs text-slate-500 font-bold">{{ $customer->name }}{{ $customer->phone ? ' · ' . $customer->phone : '' }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Date</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Description</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Reference</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Debit (Sale)</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Credit (Payment/Return)</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="bg-slate-50">
                            <td class="px-4 py-3 text-sm font-bold text-[#0A2540]">{{ $statement->period_from->format('d M, Y') }}</td>
                            <td class="px-4 py-3 font-bold text-sm text-[#0A2540]" colspan="4">Opening Balance</td>
                            <td class="px-4 py-3 text-right font-black text-sm text-[#0A2540] tabular-nums">Rs. {{ number_format($openingBalance, 2) }}</td>
                        </tr>
                        @forelse($lines as $line)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">{{ $line['date']->format('d M, Y') }}</td>
                                <td class="px-4 py-3 font-bold text-sm text-gray-900">
                                    {{ $line['description'] }}
                                    @if($line['type'] === 'sale' && $line['credit'] > 0)
                                        <div class="text-[11px] text-[#00A651] font-semibold">Counter par mila: Rs. {{ number_format($line['credit'], 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs font-mono text-gray-600">{{ $line['reference'] }}</td>
                                <td class="px-4 py-3 text-right text-sm tabular-nums">{{ $line['debit'] > 0 ? 'Rs. ' . number_format($line['debit'], 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right text-sm text-[#00A651] tabular-nums">{{ $line['credit'] > 0 ? 'Rs. ' . number_format($line['credit'], 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right font-black text-sm text-[#0A2540] tabular-nums">Rs. {{ number_format($line['balance'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="text-base font-black text-gray-500">Is period mein koi len-den nahi hua</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-[#0A2540] text-white">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-right font-black text-sm uppercase tracking-wider">Closing Baqaya</td>
                            <td class="px-4 py-3 text-right font-black text-base tabular-nums">Rs. {{ number_format($closingBalance, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 text-xs text-slate-500 font-semibold">
                Statement generated {{ $statement->created_at->format('d M, Y h:i A') }}{{ $statement->generatedBy ? ' by ' . $statement->generatedBy->name : '' }}
            </div>
        </div>
    </div>
</x-app-layout>
