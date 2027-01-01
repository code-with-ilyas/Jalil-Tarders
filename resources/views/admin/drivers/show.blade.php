<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">{{ $user->name }}</h2>
                <p class="text-sm text-slate-500">{{ $user->email }} · Driver</p>
            </div>
            <a href="{{ route('drivers.index') }}" class="px-4 py-2 bg-white border-2 border-slate-200 hover:bg-gray-50 text-[#0A2540] rounded-lg font-bold text-sm transition">← All Drivers</a>
        </div>
    </x-slot>

    <div class="py-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="max-w-7xl mx-auto space-y-6">

            {{-- Vehicle card --}}
            <div class="bg-gradient-to-r from-[#0A2540] to-[#123A62] text-white p-5 rounded-2xl shadow-lg border-b-4 border-[#E11D2E]">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <div class="text-xs font-bold text-blue-200 uppercase">Assigned Vehicle</div>
                        <div class="text-2xl font-black mt-1">{{ $vehicle->plate_number ?? '—' }}</div>
                        <div class="text-sm text-blue-200">{{ $vehicle->location->name ?? 'No location' }}</div>
                    </div>
                    @if($locationId)
                    <div class="text-right">
                        <div class="text-xs font-bold text-blue-200 uppercase">Vehicle Stock</div>
                        <div class="text-2xl font-black">{{ number_format($currentStocks->sum('quantity'), 0) }} <span class="text-sm font-normal text-blue-200">units</span></div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Today's sales summary --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl shadow-sm p-5 border border-slate-200 border-t-[3px] border-t-[#0A2540]">
                    <div class="text-[10px] font-black text-slate-500 uppercase">Today's Sales</div>
                    <div class="font-black text-3xl text-[#0A2540] mt-1">{{ $todaySales->count() }}</div>
                </div>
                <div class="bg-green-50 rounded-2xl shadow-sm p-5 border border-green-200 border-t-[3px] border-t-[#00A651]">
                    <div class="text-[10px] font-black text-[#00A651] uppercase">Cash Collected</div>
                    <div class="font-black text-2xl text-[#00A651] mt-1">PKR {{ number_format($todaySales->where('payment_type', 'cash')->sum('paid_amount'), 0) }}</div>
                </div>
                <div class="bg-orange-50 rounded-2xl shadow-sm p-5 border border-orange-200 border-t-[3px] border-t-[#E11D2E]">
                    <div class="text-[10px] font-black text-orange-600 uppercase">Credit Given</div>
                    <div class="font-black text-2xl text-orange-700 mt-1">PKR {{ number_format($todaySales->sum('due_amount'), 0) }}</div>
                </div>
            </div>

            {{-- Current Vehicle Stock --}}
            <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50">
                    <h3 class="font-black text-lg text-[#0A2540]">Current Stock in Vehicle</h3>
                </div>
                @if($currentStocks->isEmpty())
                <div class="p-8 text-center text-gray-400 font-bold">No stock in vehicle.</div>
                @else
                <table class="w-full">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">S.No</th>
                            <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">Product</th>
                            <th class="px-4 py-3 text-center text-xs font-black uppercase text-white">SKU</th>
                            <th class="px-4 py-3 text-center text-xs font-black uppercase text-white">Quantity</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($currentStocks as $stock)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3 text-sm font-bold text-gray-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-bold text-gray-900">{{ $stock->product->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-center text-xs font-mono text-gray-500">{{ $stock->product->sku ?? '—' }}</td>
                            <td class="px-4 py-3 text-center font-black text-[#0A2540]">{{ $stock->quantity }} {{ $stock->product?->displayUnit() ?? '' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>

            {{-- Recent Sales --}}
            <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
                    <h3 class="font-black text-lg text-[#0A2540]">Recent Sales</h3>
                    <span class="text-xs text-[#0A2540] font-bold">{{ $recentSales->total() }} sales</span>
                </div>
                @if($recentSales->isEmpty())
                <div class="p-8 text-center text-gray-400 font-bold">No sales yet.</div>
                @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">S.No</th>
                                <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">Invoice</th>
                                <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">Customer</th>
                                <th class="px-4 py-3 text-center text-xs font-black uppercase text-white">Total</th>
                                <th class="px-4 py-3 text-center text-xs font-black uppercase text-white">Paid</th>
                                <th class="px-4 py-3 text-center text-xs font-black uppercase text-white">Due</th>
                                <th class="px-4 py-3 text-center text-xs font-black uppercase text-white">When</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($recentSales as $s)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3 text-sm font-bold text-gray-500">{{ $recentSales->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3 font-mono font-bold text-sm text-[#0A2540]">{{ $s->invoice_no }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $s->customer->name ?? 'Walk-in' }}</td>
                                <td class="px-4 py-3 text-center font-bold">PKR {{ number_format($s->total_amount, 0) }}</td>
                                <td class="px-4 py-3 text-center text-[#00A651] font-bold">PKR {{ number_format($s->paid_amount, 0) }}</td>
                                <td class="px-4 py-3 text-center {{ $s->due_amount > 0 ? 'text-[#E11D2E] font-black' : 'text-gray-400' }}">PKR {{ number_format($s->due_amount, 0) }}</td>
                                <td class="px-4 py-3 text-center text-xs text-gray-500">{{ $s->created_at->diffForHumans() }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($recentSales->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $recentSales->links() }}</div>
                @endif
                @endif
            </div>

            {{-- Assignments --}}
            <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50">
                    <h3 class="font-black text-lg text-[#0A2540]">Stock Assignments</h3>
                </div>
                @if($assignments->isEmpty())
                <div class="p-8 text-center text-gray-400 font-bold">No assignments.</div>
                @else
                <table class="w-full">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">S.No</th>
                            <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">Assignment</th>
                            <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">Date</th>
                            <th class="px-4 py-3 text-center text-xs font-black uppercase text-white">Items</th>
                            <th class="px-4 py-3 text-center text-xs font-black uppercase text-white">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($assignments as $a)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3 text-sm font-bold text-gray-500">{{ $assignments->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 font-mono font-bold text-[#0A2540]">{{ $a->assignment_no }}</td>
                            <td class="px-4 py-3 text-sm">{{ $a->assignment_date ? $a->assignment_date->format('d M, Y') : '—' }}</td>
                            <td class="px-4 py-3 text-center font-bold">{{ $a->items->count() }}</td>
                            <td class="px-4 py-3 text-center">
                                @switch($a->status)
                                @case('returned')
                                <span class="bg-gray-100 text-gray-600 px-3 py-1 rounded-full text-[10px] font-black uppercase">Returned</span>
                                @break
                                @case('partial_returned')
                                <span class="bg-orange-100 text-orange-700 px-3 py-1 rounded-full text-[10px] font-black uppercase">Partial</span>
                                @break
                                @case('completed')
                                <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-[10px] font-black uppercase">Active</span>
                                @break
                                @default
                                <span class="bg-amber-50 text-amber-700 px-3 py-1 rounded-full text-[10px] font-black uppercase">{{ $a->status }}</span>
                                @endswitch
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($assignments->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $assignments->links() }}</div>
                @endif
                @endif
            </div>

            {{-- Credit customers --}}
            @if($creditCustomers->isNotEmpty())
            <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-red-200 bg-red-50 flex items-center justify-between">
                    <h3 class="font-black text-lg text-[#E11D2E]">Credit Customers</h3>
                    <span class="text-xs font-bold text-[#E11D2E]">{{ $creditCustomers->total() }} unpaid bills</span>
                </div>
                <table class="w-full">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">S.No</th>
                            <th class="px-4 py-3 text-left text-xs font-black uppercase text-white">Customer</th>
                            <th class="px-4 py-3 text-center text-xs font-black uppercase text-white">Invoice</th>
                            <th class="px-4 py-3 text-right text-xs font-black uppercase text-white">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($creditCustomers as $c)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3 text-sm font-bold text-gray-500">{{ $creditCustomers->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 font-bold text-gray-900">{{ $c->customer->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-center font-mono text-sm">{{ $c->invoice_no }}</td>
                            <td class="px-4 py-3 text-right font-black text-[#E11D2E]">PKR {{ number_format($c->due_amount, 0) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($creditCustomers->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $creditCustomers->links() }}</div>
                @endif
            </div>
            @endif

        </div>
    </div>
</x-app-layout>