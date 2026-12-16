<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">{{ $vehicle->name }}</h2>
                <p class="text-sm text-slate-500">{{ $vehicle->plate_number }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('vehicles.edit', $vehicle) }}" class="px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-lg font-bold text-sm transition">Edit</a>
                <a href="{{ route('vehicles.index') }}" class="px-4 py-2 bg-white border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 rounded-lg font-bold text-sm transition">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Vehicle Info --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-lg grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Vehicle</span><div class="font-black text-[#0A2540]">{{ $vehicle->name }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Plate Number</span><div class="font-black text-gray-900">{{ $vehicle->plate_number }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Driver</span><div class="font-black text-gray-900">{{ $vehicle->driver->name ?? $vehicle->driver_name ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Driver Phone</span><div class="font-black text-gray-900">{{ $vehicle->driver->phone ?? $vehicle->driver_phone ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Location</span><div class="font-black text-gray-900">{{ $vehicle->location->name ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Status</span><div class="font-black {{ $vehicle->is_active ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">{{ $vehicle->is_active ? 'Active' : 'Inactive' }}</div></div>
        </div>

        {{-- Stock Assignments --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">Stock Assignments</h3>
                <span class="text-xs text-slate-500 font-bold">{{ $assignments->total() }} assignment(s)</span>
            </div>

            @if($assignments->isEmpty())
                <div class="px-6 py-16 text-center">
                    <div class="text-4xl mb-3">🚚</div>
                    <div class="text-lg font-black text-gray-500">No assignments yet</div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Assignment #</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">Date</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">From</th>
                                <th class="px-4 py-3 text-left text-[10px] font-black uppercase text-white">To</th>
                                <th class="px-4 py-3 text-center text-[10px] font-black uppercase text-white">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($assignments as $assignment)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono text-xs font-bold text-[#0A2540]">{{ $assignment->assignment_no }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ $assignment->assignment_date?->format('d M, Y') ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs text-gray-700">{{ $assignment->fromLocation->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs text-gray-700">{{ $assignment->toLocation->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-center">
                                    @php $badge = match($assignment->status) {
                                        'completed', 'returned' => 'bg-green-100 text-green-700 border-green-200',
                                        'pending', 'partial_returned' => 'bg-orange-100 text-orange-700 border-orange-200',
                                        default => 'bg-red-100 text-red-700 border-red-200',
                                    }; @endphp
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase border {{ $badge }}">{{ str_replace('_', ' ', $assignment->status) }}</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($assignments->hasPages())
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $assignments->links() }}</div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
