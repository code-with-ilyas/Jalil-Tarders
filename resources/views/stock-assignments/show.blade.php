<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Assignment {{ $stockAssignment->assignment_no }}</h2>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $stockAssignment->assignment_date ? $stockAssignment->assignment_date->format('d M, Y') : '—' }}
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @if($stockAssignment->status !== 'returned')
                    <form method="POST" action="{{ route('stock-assignments.full-return', $stockAssignment) }}" onsubmit="return confirm('Return ALL remaining stock to warehouse?')" class="inline">
                        @csrf
                        <button type="submit"
                                class="bg-[#00A651] hover:bg-[#007A3D] text-white px-4 py-2 rounded-xl font-black text-sm shadow-lg shadow-green-200 transition">
                            Full Return
                        </button>
                    </form>

                    <a href="{{ route('stock-assignments.return.form', $stockAssignment) }}"
                       class="bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-4 py-2 rounded-xl font-black text-sm shadow-lg shadow-red-200 transition">
                        Partial Return
                    </a>

                    <a href="{{ route('stock-assignments.edit', $stockAssignment) }}"
                       class="bg-[#0A2540] hover:bg-[#123A62] text-white px-4 py-2 rounded-xl font-black text-sm shadow-lg transition">
                        Edit
                    </a>
                @else
                    <span class="px-4 py-2 bg-green-50 text-[#00A651] border border-green-200 rounded-xl font-black text-sm">✓ Fully Returned</span>
                @endif
                <a href="{{ route('stock-assignments.index') }}"
                   class="px-4 py-2 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold text-sm transition">
                    Back
                </a>
            </div>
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

        {{-- Status Card --}}
        <div class="bg-gradient-to-br from-[#0A2540] to-[#123A62] text-white p-6 rounded-2xl shadow-xl shadow-slate-300 flex items-center justify-between relative overflow-hidden">
            <div class="relative">
                <div class="text-xs font-bold text-blue-200 uppercase tracking-widest">Status</div>
                <div class="text-2xl font-black mt-1">
                    @switch($stockAssignment->status)
                        @case('returned') ✓ Fully Returned @break
                        @case('partial_returned') ⚠ Partially Returned @break
                        @case('completed') 🚚 In Transit / Active @break
                        @case('cancelled') ✗ Cancelled @break
                        @default ⏳ Pending
                    @endswitch
                </div>
            </div>
            <svg class="w-12 h-12 text-blue-200 relative" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
            </svg>
        </div>

        {{-- Info Card --}}
        <div class="bg-white p-6 rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <div class="h-1.5 bg-[#E11D2E] -mt-6 -mx-6 mb-5"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">From (Source)</span>
                    <div class="font-black text-lg text-[#0A2540] mt-1">{{ $stockAssignment->fromLocation->name ?? '—' }}</div>
                    <div class="text-xs text-slate-500">{{ $stockAssignment->fromLocation->type ?? '' }}</div>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">To (Vehicle Location)</span>
                    <div class="font-black text-lg text-[#0A2540] mt-1">{{ $stockAssignment->toLocation->name ?? '—' }}</div>
                    <div class="text-xs text-slate-500">{{ $stockAssignment->toLocation->type ?? '' }}</div>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Vehicle</span>
                    <div class="font-black text-[#0A2540] mt-1">{{ $stockAssignment->vehicle->plate_number ?? '—' }}</div>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Created By</span>
                    <div class="font-black text-[#0A2540] mt-1">{{ $stockAssignment->createdBy->name ?? '—' }}</div>
                </div>
                @if($stockAssignment->notes)
                <div class="sm:col-span-2 pt-3 border-t border-slate-100">
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Notes</span>
                    <div class="text-sm text-gray-700 mt-1">{{ $stockAssignment->notes }}</div>
                </div>
                @endif
            </div>
        </div>

        {{-- Products Table --}}
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-200 bg-slate-50">
                <h3 class="font-black text-[#0A2540]">Products Transferred ({{ $stockAssignment->items->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">S.No</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Product</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">SKU</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Assigned</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Sold</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">Returned</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest">On Vehicle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($stockAssignment->items as $item)
                        @php
                            $unit = $item->product?->displayUnit() ?? '';
                            $onVeh = max(0, (float) ($vehicleStockMap[$item->product_id] ?? 0));
                            $bookRem = max(0, (float) $item->quantity - (float) ($item->returned_quantity ?? 0));
                            $actualRemaining = min($bookRem, $onVeh);
                            $soldQty = max(0, $bookRem - $actualRemaining);
                        @endphp
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3 text-sm font-bold text-[#0A2540] tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-bold text-[#0A2540]">{{ $item->product->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-mono text-[10px] text-[#0A2540] bg-slate-100 px-2 py-0.5 rounded border border-slate-200">{{ $item->product->sku ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-[#0A2540] tabular-nums">{{ $item->quantity }} {{ $unit }}</td>
                            <td class="px-4 py-3 text-right font-bold text-slate-500 tabular-nums">{{ number_format($soldQty, 2) }} {{ $unit }}</td>
                            <td class="px-4 py-3 text-right font-bold text-[#00A651] tabular-nums">{{ $item->returned_quantity ?? 0 }} {{ $unit }}</td>
                            <td class="px-4 py-3 text-right font-black text-[#E11D2E] tabular-nums">{{ number_format($actualRemaining, 2) }} {{ $unit }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
