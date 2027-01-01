<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-2">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">Assignment {{ $stockAssignment->assignment_no }}</h2>
                <p class="text-sm text-slate-500">
                    {{ $stockAssignment->assignment_date ? $stockAssignment->assignment_date->format('d M, Y') : '—' }}
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @if($stockAssignment->status !== 'returned')
                    <form method="POST" action="{{ route('driver.stock.full-return', $stockAssignment) }}" onsubmit="return confirm('Return ALL stock currently on the vehicle back to warehouse?')">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-[#00A651] hover:bg-[#007A3D] text-white rounded-lg font-bold text-sm shadow-lg shadow-green-200 transition">
                            Full Return
                        </button>
                    </form>
                    <a href="{{ route('driver.stock.return.form', $stockAssignment) }}" class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-bold text-sm shadow-lg shadow-orange-200 transition">
                        Partial Return
                    </a>
                @else
                    <span class="px-4 py-2 bg-green-50 border border-green-200 text-[#00A651] rounded-lg font-bold text-sm">✓ Fully Returned</span>
                @endif
                <a href="{{ route('driver.stock.index') }}" class="px-4 py-2 bg-white border-2 border-slate-200 hover:bg-gray-50 text-[#0A2540] rounded-lg font-bold text-sm transition">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="lg:hidden bg-white border-b border-slate-200 px-3.5 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <a href="{{ route('driver.stock.index') }}" class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="min-w-0">
                <div class="text-base font-black text-[#0A2540] leading-tight truncate">{{ $stockAssignment->assignment_no }}</div>
                <div class="text-[11px] font-semibold text-slate-500 truncate">{{ $stockAssignment->assignment_date ? $stockAssignment->assignment_date->format('d M, Y') : '—' }}</div>
            </div>
        </div>
        @if($stockAssignment->status !== 'returned')
            <a href="{{ route('driver.stock.return.form', $stockAssignment) }}" class="px-3 py-1.5 rounded-full bg-[#E11D2E] text-white text-xs font-black shrink-0">Partial Return</a>
        @endif
    </div>

    <div class="py-4 lg:py-8 bg-[#F1F5F9] lg:-m-6 lg:p-6 px-3.5 pb-24 lg:pb-6 rounded-xl">
        <div class="max-w-4xl mx-auto lg:px-8 space-y-4">

            @if(session('success'))
                <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
            @endif

            @php
                $productIds = $stockAssignment->items->pluck('product_id');
                $onVehicleTotal = \App\Models\Stock::where('location_id', $stockAssignment->to_location_id)
                    ->whereIn('product_id', $productIds)
                    ->sum('quantity');
            @endphp

            {{-- HERO: On Vehicle Now --}}
            <div class="bg-gradient-to-r from-[#0A2540] to-[#123A62] text-white p-6 rounded-2xl shadow-lg border-b-4 border-[#E11D2E]">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-bold text-blue-200 uppercase tracking-wide">On Vehicle Now</div>
                        <div class="text-4xl font-black mt-1">{{ number_format($onVehicleTotal, 2) }}</div>
                        <div class="text-xs text-blue-200 mt-1">Physical stock on vehicle {{ $stockAssignment->vehicle->plate_number ?? '' }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs font-bold text-blue-200 uppercase tracking-wide">Status</div>
                        <div class="text-lg font-black mt-1">
                            @switch($stockAssignment->status)
                                @case('returned') ✓ Fully Returned @break
                                @case('partial_returned') ⚠ Partially Returned @break
                                @case('completed') 🚚 Active @break
                                @case('cancelled') ✗ Cancelled @break
                                @default ⏳ Pending
                            @endswitch
                        </div>
                    </div>
                </div>
            </div>

            {{-- Info Card --}}
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <span class="text-xs font-bold text-slate-500 uppercase">From (Warehouse)</span>
                    <div class="font-black text-lg text-[#0A2540]">{{ $stockAssignment->fromLocation->name ?? '—' }}</div>
                </div>
                <div>
                    <span class="text-xs font-bold text-slate-500 uppercase">Vehicle</span>
                    <div class="font-black text-[#0A2540]">{{ $stockAssignment->vehicle->plate_number ?? '—' }}</div>
                </div>
            </div>

            {{-- Products Mobile Cards (< 1024px) --}}
            <div class="lg:hidden space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h3 class="font-black text-sm text-[#0A2540]">Products ({{ $stockAssignment->items->count() }})</h3>
                    @if($stockAssignment->status !== 'returned')
                        <form method="POST" action="{{ route('driver.stock.full-return', $stockAssignment) }}" onsubmit="return confirm('Return ALL stock currently on the vehicle back to warehouse?')">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 bg-[#00A651] text-white rounded-full font-black text-xs">Full Return All</button>
                        </form>
                    @endif
                </div>
                @foreach($stockAssignment->items as $item)
                    @php
                        $unit     = $item->product?->displayUnit() ?? '';
                        $loaded   = (float) $item->quantity;
                        $returned = (float) ($item->returned_quantity ?? 0);
                        $onVeh    = (float) (\App\Models\Stock::where('location_id', $stockAssignment->to_location_id)
                                        ->where('product_id', $item->product_id)
                                        ->value('quantity') ?? 0);
                        $sold     = max(0, $loaded - $returned - $onVeh);
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-black text-sm text-[#0A2540]">{{ $item->product->name ?? 'N/A' }}</span>
                            <span class="text-[11px] font-bold text-slate-400 uppercase">{{ $unit }}</span>
                        </div>
                        <div class="grid grid-cols-4 gap-1.5 text-center bg-[#F1F5F9] rounded-xl p-2">
                            <div>
                                <div class="text-[9px] font-bold uppercase text-slate-400">Loaded</div>
                                <div class="text-xs font-black text-[#0A2540] tabular-nums">{{ number_format($loaded, 1) }}</div>
                            </div>
                            <div>
                                <div class="text-[9px] font-bold uppercase text-slate-400">Returned</div>
                                <div class="text-xs font-black text-orange-600 tabular-nums">{{ number_format($returned, 1) }}</div>
                            </div>
                            <div>
                                <div class="text-[9px] font-bold uppercase text-slate-400">Sold</div>
                                <div class="text-xs font-black text-blue-700 tabular-nums">{{ number_format($sold, 1) }}</div>
                            </div>
                            <div>
                                <div class="text-[9px] font-bold uppercase text-slate-400">On Van</div>
                                <div class="text-xs font-black text-[#00A651] tabular-nums">{{ number_format($onVeh, 1) }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Products Table (Desktop >= 1024px) --}}
            <div class="hidden lg:block bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50">
                    <h3 class="font-black text-[#0A2540]">Products ({{ $stockAssignment->items->count() }})</h3>
                </div>
                <table class="w-full table-fixed">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="w-auto px-2 py-3 text-left text-[10px] font-black uppercase text-white">Product</th>
                            <th class="w-20 px-2 py-3 text-right text-[10px] font-black uppercase text-white">Loaded</th>
                            <th class="w-20 px-2 py-3 text-right text-[10px] font-black uppercase text-white">Returned</th>
                            <th class="w-20 px-2 py-3 text-right text-[10px] font-black uppercase text-white">Sold</th>
                            <th class="w-20 px-2 py-3 text-right text-[10px] font-black uppercase text-white">On Vehicle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($stockAssignment->items as $item)
                            @php
                                $unit     = $item->product?->displayUnit() ?? '';
                                $loaded   = (float) $item->quantity;
                                $returned = (float) ($item->returned_quantity ?? 0);
                                $onVeh    = (float) (\App\Models\Stock::where('location_id', $stockAssignment->to_location_id)
                                                ->where('product_id', $item->product_id)
                                                ->value('quantity') ?? 0);
                                $sold     = max(0, $loaded - $returned - $onVeh);
                            @endphp
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-2 py-3 font-bold text-xs text-gray-900 truncate">{{ $item->product->name ?? 'N/A' }}</td>
                                <td class="px-2 py-3 text-right font-bold text-xs text-gray-700 whitespace-nowrap">{{ number_format($loaded, 2) }} {{ $unit }}</td>
                                <td class="px-2 py-3 text-right font-bold text-orange-600 text-xs whitespace-nowrap">{{ number_format($returned, 2) }} {{ $unit }}</td>
                                <td class="px-2 py-3 text-right font-bold text-blue-700 text-xs whitespace-nowrap">{{ number_format($sold, 2) }} {{ $unit }}</td>
                                <td class="px-2 py-3 text-right font-black text-[#0A2540] text-xs whitespace-nowrap">{{ number_format($onVeh, 2) }} {{ $unit }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="px-4 lg:px-6 py-3 bg-slate-50 border-t border-slate-200 text-xs text-gray-600">
                    <strong>Loaded</strong> = <strong>Returned</strong> + <strong>Sold</strong> + <strong>On Vehicle</strong>
                    — all numbers reconcile. Only <strong>On Vehicle</strong> is physically with you right now.
                </div>
            </div>
        </div>
    </div>
</x-app-layout>