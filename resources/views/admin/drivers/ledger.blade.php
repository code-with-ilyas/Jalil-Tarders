<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Driver Customers Ledger</h2>
                <p class="text-sm text-slate-500 mt-1">All sales made by drivers — audit every invoice, payment, and due</p>
            </div>
            <a href="{{ route('drivers.index') }}"
                class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                ← All Drivers
            </a>
        </div>
    </x-slot>

    <div class="py-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="max-w-7xl mx-auto">

            @if(session('success'))
            <div class="mb-5 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('success') }}</div>
            @endif
            @if(session('error'))
            <div class="mb-5 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
            @endif

            {{-- Filter bar --}}
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 mb-5 flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
                <form method="GET" action="{{ route('drivers.ledger') }}" class="flex flex-col sm:flex-row gap-3 flex-1">
                    {{-- Filter tabs --}}
                    <div class="inline-flex bg-slate-50 rounded-xl p-1 border border-slate-200">
                        <a href="{{ route('drivers.ledger', array_filter(['filter' => 'all',  'driver_id' => $driverId])) }}"
                            class="px-4 py-2 rounded-lg font-bold text-xs transition {{ $filter === 'all' ? 'bg-[#0A2540] text-white shadow' : 'text-gray-600 hover:text-[#0A2540]' }}">
                            All
                        </a>
                        <a href="{{ route('drivers.ledger', array_filter(['filter' => 'due',  'driver_id' => $driverId])) }}"
                            class="px-4 py-2 rounded-lg font-bold text-xs transition {{ $filter === 'due' ? 'bg-[#E11D2E] text-white shadow' : 'text-gray-600 hover:text-[#E11D2E]' }}">
                            Due
                        </a>
                        <a href="{{ route('drivers.ledger', array_filter(['filter' => 'paid', 'driver_id' => $driverId])) }}"
                            class="px-4 py-2 rounded-lg font-bold text-xs transition {{ $filter === 'paid' ? 'bg-[#00A651] text-white shadow' : 'text-gray-600 hover:text-[#00A651]' }}">
                            Cleared
                        </a>
                    </div>

                    {{-- Driver dropdown --}}
                    <select name="driver_id" onchange="this.form.submit()"
                        class="px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none text-sm font-bold bg-slate-50 focus:bg-white cursor-pointer">
                        <option value="">All Drivers</option>
                        @foreach($drivers as $d)
                        <option value="{{ $d->id }}" {{ (string)$driverId === (string)$d->id ? 'selected' : '' }}>
                            {{ $d->name }}
                        </option>
                        @endforeach
                    </select>

                    {{-- Preserve tab on driver change --}}
                    <input type="hidden" name="filter" value="{{ $filter }}">
                </form>
            </div>

            {{-- Stat cards --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-[#0A2540]">
                    <div class="text-xs font-bold text-slate-500 uppercase">Total Billed</div>
                    <div class="text-2xl font-black text-[#0A2540] mt-1">Rs. {{ number_format($totalBilled, 2) }}</div>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-[#00A651]">
                    <div class="text-xs font-bold text-[#00A651] uppercase">Total Paid</div>
                    <div class="text-2xl font-black text-[#00A651] mt-1">Rs. {{ number_format($totalPaid, 2) }}</div>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-[#E11D2E]">
                    <div class="text-xs font-bold text-red-700 uppercase">Total Due</div>
                    <div class="text-2xl font-black text-[#E11D2E] mt-1">Rs. {{ number_format($totalDue, 2) }}</div>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-gray-400">
                    <div class="text-xs font-bold text-gray-500 uppercase">Invoices</div>
                    <div class="text-2xl font-black text-gray-800 mt-1">{{ $totalCount }}</div>
                </div>
            </div>

            {{-- Ledger table --}}
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <table class="w-full table-fixed">
                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="w-10 px-2 py-3 text-left text-[10px] font-black uppercase text-white">#</th>
                            <th class="w-24 px-2 py-3 text-left text-[10px] font-black uppercase text-white">Invoice</th>
                            <th class="w-24 px-2 py-3 text-left text-[10px] font-black uppercase text-white">Driver</th>
                            <th class="w-28 px-2 py-3 text-left text-[10px] font-black uppercase text-white">Customer</th>
                            <th class="w-20 px-2 py-3 text-left text-[10px] font-black uppercase text-white">Location</th>
                            <th class="w-20 px-2 py-3 text-left text-[10px] font-black uppercase text-white">Date</th>
                            <th class="w-16 px-2 py-3 text-center text-[10px] font-black uppercase text-white">Type</th>
                            <th class="w-20 px-2 py-3 text-right text-[10px] font-black uppercase text-white">Total</th>
                            <th class="w-20 px-2 py-3 text-right text-[10px] font-black uppercase text-white">Paid</th>
                            <th class="w-20 px-2 py-3 text-right text-[10px] font-black uppercase text-white">Due</th>
                            <th class="w-14 px-2 py-3 text-right text-[10px] font-black uppercase text-white">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($sales as $sale)
                        @php $due = max(0, (float) $sale->due_amount); @endphp
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-2 py-3 text-xs font-bold text-gray-500">
                                {{ $sales->firstItem() + $loop->index }}
                            </td>
                            <td class="px-2 py-3 font-mono font-bold text-xs text-[#0A2540] truncate">{{ $sale->invoice_no }}</td>
                            <td class="px-2 py-3">
                                @if($sale->driver)
                                <a href="{{ route('drivers.show', $sale->driver) }}" class="flex items-center gap-1.5 hover:text-[#E11D2E] transition min-w-0">
                                    <div class="w-6 h-6 bg-[#0A2540] rounded-full flex items-center justify-center font-black text-white text-[9px] shrink-0">
                                        {{ strtoupper(substr($sale->driver->name, 0, 1)) }}
                                    </div>
                                    <span class="font-bold text-xs truncate">{{ $sale->driver->name }}</span>
                                </a>
                                @else
                                <span class="text-gray-400 text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-2 py-3">
                                @if($sale->customer)
                                <a href="{{ route('customers.ledger', $sale->customer) }}" class="hover:text-[#E11D2E] transition block min-w-0">
                                    <div class="font-bold text-xs truncate">{{ $sale->customer->name }}</div>
                                    <div class="text-[10px] text-gray-500 truncate">{{ $sale->customer->phone ?? '' }}</div>
                                </a>
                                @else
                                <span class="text-gray-400 text-xs">Walk-in</span>
                                @endif
                            </td>
                            <td class="px-2 py-3 text-xs text-gray-600 truncate">{{ $sale->location->name ?? '—' }}</td>
                            <td class="px-2 py-3 text-xs text-gray-600 whitespace-nowrap">{{ $sale->created_at->format('d M, Y') }}</td>
                            <td class="px-2 py-3 text-center">
                                @php
                                $typeClass = match($sale->payment_type) {
                                'cash' => 'bg-green-100 text-green-700',
                                'credit' => 'bg-orange-100 text-orange-700',
                                'partial' => 'bg-blue-50 text-[#0A2540]',
                                default => 'bg-gray-100 text-gray-600',
                                };
                                @endphp
                                <span class="inline-block px-1.5 py-0.5 rounded-full text-[9px] font-black uppercase {{ $typeClass }}">
                                    {{ $sale->payment_type ?? '—' }}
                                </span>
                            </td>
                            <td class="px-2 py-3 text-right font-bold text-xs text-gray-800 whitespace-nowrap">{{ number_format($sale->total_amount, 2) }}</td>
                            <td class="px-2 py-3 text-right font-bold text-xs text-[#00A651] whitespace-nowrap">{{ number_format($sale->paid_amount, 2) }}</td>
                            <td class="px-2 py-3 text-right font-bold text-xs whitespace-nowrap {{ $due > 0 ? 'text-[#E11D2E]' : 'text-gray-400' }}">
                                {{ number_format($due, 2) }}
                            </td>
                            <td class="px-2 py-3 text-right">
                                <a href="{{ route('sales.show', $sale) }}"
                                    class="inline-block bg-blue-50 text-[#0A2540] hover:bg-[#123A62] hover:text-white px-2 py-1 rounded-md font-bold text-[10px] transition border border-slate-200 whitespace-nowrap">
                                    View
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="px-4 py-16 text-center">
                                <div class="text-6xl mb-4">📒</div>
                                <div class="text-lg font-bold text-gray-400">No driver sales found for this filter</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                @if($sales->hasPages())
                <div class="px-4 py-4 bg-slate-50 border-t border-slate-200">{{ $sales->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>