<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Drivers Overview</h2>
            <p class="text-sm text-slate-500 mt-1">Live snapshot of every driver's activity, stock, and sales</p>
        </div>
    </x-slot>

    <div class="py-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="max-w-7xl mx-auto">

            @if($driverStats->isEmpty())
            <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-12 text-center">
                <div class="font-black text-gray-400 text-lg">No drivers yet</div>
                <div class="text-sm text-gray-400 mt-1">Create a user with the "Driver" role to see them here.</div>
            </div>
            @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($driverStats as $stat)
                @php $d = $stat['driver']; @endphp
                <a href="{{ route('drivers.show', $d) }}" class="block bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden hover:shadow-xl hover:-translate-y-0.5 transition">
                    {{-- Header --}}
                    <div class="bg-gradient-to-r from-[#0A2540] to-[#123A62] text-white p-5 border-b-2 border-[#E11D2E]">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full bg-[#E11D2E] flex items-center justify-center font-black text-lg text-white ring-2 ring-white/20 shrink-0">
                                {{ strtoupper(substr($d->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="font-black text-base truncate">{{ $d->name }}</div>
                                <div class="text-xs text-blue-200 truncate">{{ $d->email }}</div>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center gap-2 text-xs">
                            @if($stat['vehicle'])
                            <span class="bg-white/15 px-2 py-0.5 rounded-full font-bold">{{ $stat['vehicle']->plate_number }}</span>
                            <span class="text-blue-200">{{ $stat['vehicle']->location->name ?? '—' }}</span>
                            @else
                            <span class="text-red-300 font-bold">⚠️ No vehicle assigned</span>
                            @endif
                        </div>
                    </div>

                    {{-- Stats grid --}}
                    <div class="p-4 grid grid-cols-2 gap-3">
                        <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
                            <div class="text-[10px] font-black text-slate-500 uppercase">Today's Sales</div>
                            <div class="font-black text-lg text-[#0A2540]">{{ $stat['today_sales'] }}</div>
                        </div>
                        <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
                            <div class="text-[10px] font-black text-slate-500 uppercase">Total</div>
                            <div class="font-black text-lg text-[#0A2540]">PKR {{ number_format($stat['today_total'], 0) }}</div>
                        </div>
                        <div class="bg-green-50 rounded-lg p-3 border border-green-100">
                            <div class="text-[10px] font-black text-[#00A651] uppercase">Cash</div>
                            <div class="font-black text-base text-[#00A651]">PKR {{ number_format($stat['today_cash'], 0) }}</div>
                        </div>
                        <div class="bg-orange-50 rounded-lg p-3 border border-orange-100">
                            <div class="text-[10px] font-black text-orange-600 uppercase">Credit</div>
                            <div class="font-black text-base text-orange-700">PKR {{ number_format($stat['today_credit'], 0) }}</div>
                        </div>
                    </div>

                    {{-- Stock footer --}}
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-gray-600">{{ $stat['stock_items'] }} products in vehicle</span>
                        <span class="font-black text-[#0A2540]">{{ number_format($stat['stock_quantity'], 0) }} units</span>
                    </div>
                </a>
                @endforeach
            </div>

            @if(isset($drivers) && $drivers->hasPages())
                <div class="mt-5 bg-white rounded-xl border border-slate-200 px-4 py-3 shadow-sm">
                    {{ $drivers->links() }}
                </div>
            @endif
            @endif
        </div>
    </div>
</x-app-layout>