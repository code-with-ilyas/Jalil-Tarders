<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Stock Assignments</h2>
                <p class="text-sm text-slate-500 mt-1">Transfer stock from warehouse to vehicle/shop</p>
            </div>
            <a href="{{ route('stock-assignments.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                New Assignment
            </a>
        </div>
    </x-slot>

    <div class="space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-start gap-2.5 shadow-sm">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-3 rounded-xl font-semibold text-sm flex items-start gap-2.5 shadow-sm">
                <svg class="w-5 h-5 shrink-0 text-[#E11D2E]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-xs">
                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="px-3 py-3.5 text-left text-[10px] font-black uppercase tracking-widest">#</th>
                            <th class="px-3 py-3.5 text-left text-[10px] font-black uppercase tracking-widest">Assignment / Date</th>
                            <th class="px-3 py-3.5 text-left text-[10px] font-black uppercase tracking-widest">From → To</th>
                            <th class="px-3 py-3.5 text-left text-[10px] font-black uppercase tracking-widest">Vehicle</th>
                            <th class="px-3 py-3.5 text-center text-[10px] font-black uppercase tracking-widest">V. Stock</th>
                            <th class="px-3 py-3.5 text-center text-[10px] font-black uppercase tracking-widest">Returned</th>
                            <th class="px-3 py-3.5 text-center text-[10px] font-black uppercase tracking-widest">Items</th>
                            <th class="px-3 py-3.5 text-center text-[10px] font-black uppercase tracking-widest">Status</th>
                            <th class="px-3 py-3.5 text-right text-[10px] font-black uppercase tracking-widest">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($assignments as $a)
                        @php
                            $vLocId = $a->vehicle->location_id ?? null;
                            $productIds = $a->items->pluck('product_id')->filter()->unique();

                            $totalVehicleQty = ($vLocId && $productIds->isNotEmpty())
                                ? (float) \App\Models\Stock::where('location_id', $vLocId)
                                    ->whereIn('product_id', $productIds)
                                    ->sum('quantity')
                                : 0;

                            $totalReturned = (float) $a->items->sum(fn($i) => (float) ($i->returned_quantity ?? 0));

                            $units = $a->items->map(fn($i) => $i->product?->displayUnit())->filter()->unique();
                            $unitLabel = $units->count() === 1 ? $units->first() : null;
                        @endphp
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-3 py-3 font-bold text-[#0A2540] tabular-nums">
                                {{ $assignments->firstItem() + $loop->index }}
                            </td>

                            <td class="px-3 py-3">
                                <div class="font-mono font-bold text-[#0A2540] text-[11px]">{{ $a->assignment_no }}</div>
                                <div class="text-[10px] text-slate-500">{{ $a->assignment_date ? $a->assignment_date->format('d M, y') : '—' }}</div>
                            </td>

                            <td class="px-3 py-3">
                                <div class="font-bold text-[#0A2540] truncate max-w-[100px]" title="{{ $a->fromLocation->name ?? '' }}">{{ $a->fromLocation->name ?? 'N/A' }}</div>
                                <div class="text-[#00A651] text-[10px] font-semibold truncate max-w-[100px]" title="{{ $a->toLocation->name ?? '' }}">→ {{ $a->toLocation->name ?? '⚠️ N/A' }}</div>
                            </td>

                            <td class="px-3 py-3">
                                @if($a->vehicle)
                                    <div class="font-bold text-[#0A2540]">{{ $a->vehicle->plate_number }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $a->vehicle->location->name ?? '' }}</div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>

                            <td class="px-3 py-3 text-center">
                                @if(! $a->vehicle)
                                    <span class="text-gray-400">—</span>
                                @else
                                    <span class="font-black {{ $totalVehicleQty > 0 ? 'text-[#00A651]' : 'text-gray-400' }} tabular-nums">
                                        {{ number_format($totalVehicleQty, 2) }}
                                        @if($unitLabel) <span class="text-[10px] font-bold text-slate-500">{{ $unitLabel }}</span> @endif
                                    </span>
                                @endif
                            </td>

                            <td class="px-3 py-3 text-center">
                                <span class="font-black {{ $totalReturned > 0 ? 'text-[#0A2540]' : 'text-gray-400' }} tabular-nums">
                                    {{ number_format($totalReturned, 2) }}
                                    @if($unitLabel) <span class="text-[10px] font-bold text-slate-500">{{ $unitLabel }}</span> @endif
                                </span>
                            </td>

                            <td class="px-3 py-3 text-center font-bold text-[#0A2540]">{{ $a->items->count() }}</td>

                            <td class="px-3 py-3 text-center">
                                @switch($a->status)
                                    @case('returned')
                                        <span class="inline-flex bg-gray-100 text-gray-500 px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase border border-gray-200">Returned</span>
                                        @break
                                    @case('partial_returned')
                                        <span class="inline-flex bg-amber-50 text-amber-700 px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase border border-amber-200">Partial</span>
                                        @break
                                    @case('completed')
                                        <span class="inline-flex bg-green-50 text-[#00A651] px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase border border-green-200">Active</span>
                                        @break
                                    @case('cancelled')
                                        <span class="inline-flex bg-red-50 text-red-600 px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase border border-red-200">Cancelled</span>
                                        @break
                                    @default
                                        <span class="inline-flex bg-blue-50 text-[#0A2540] px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase border border-slate-200">Pending</span>
                                @endswitch
                            </td>

                            <td class="px-3 py-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('stock-assignments.show', $a) }}"
                                       class="bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-md font-bold text-[10px] transition">
                                        View
                                    </a>

                                    @if($a->status !== 'returned')
                                        <a href="{{ route('stock-assignments.edit', $a) }}"
                                           class="bg-slate-50 text-[#0A2540] border border-slate-300 hover:bg-[#0A2540] hover:text-white px-2.5 py-1 rounded-md font-bold text-[10px] transition">
                                            Edit
                                        </a>

                                        <form method="POST" action="{{ route('stock-assignments.full-return', $a) }}" onsubmit="return confirm('Return ALL remaining stock to warehouse?')" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="bg-green-50 text-[#00A651] border border-green-200 hover:bg-[#007A3D] hover:text-white px-2.5 py-1 rounded-md font-bold text-[10px] transition">
                                                Full
                                            </button>
                                        </form>

                                        <a href="{{ route('stock-assignments.return.form', $a) }}"
                                           class="bg-amber-50 text-amber-700 border border-amber-200 hover:bg-orange-600 hover:text-white px-2.5 py-1 rounded-md font-bold text-[10px] transition">
                                            Partial
                                        </a>
                                    @endif

                                    <form method="POST" action="{{ route('stock-assignments.destroy', $a) }}" onsubmit="return confirm('Reverse this assignment and delete permanently?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="group inline-flex items-center justify-center w-7 h-7 rounded-md bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 transition-all duration-200"
                                                title="Delete Assignment">
                                            <svg class="w-3.5 h-3.5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 rounded-full bg-slate-100 flex items-center justify-center">
                                    <span class="text-3xl">🚚</span>
                                </div>
                                <div class="font-black text-[#0A2540] text-sm">No assignments yet</div>
                                <p class="text-xs text-gray-400 mt-1">Click "New Assignment" to create one</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($assignments->hasPages())
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 text-xs">{{ $assignments->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
