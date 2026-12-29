<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Warehouses</h2>
                <p class="text-sm text-slate-500 mt-1">Sirf Main Warehouse — saara stock yahin hai, doosra warehouse add nahi hoga</p>
            </div>
            @unless($warehouseExists ?? false)
            <a href="{{ route('warehouses.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                Add Warehouse
            </a>
            @endunless
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Success Alert --}}
        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-start gap-2.5 shadow-sm">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-xl font-semibold text-sm shadow-sm">{{ session('error') }}</div>
        @endif

        {{-- Table Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest w-16">S.No</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Name</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Address</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Phone</th>
                            <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Status</th>
                            <th class="px-6 py-4 text-right text-[11px] font-black uppercase tracking-widest">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($warehouses as $warehouse)
                        <tr class="hover:bg-slate-50 transition-colors">
                            {{-- S.No (continues across pages) --}}
                            <td class="px-6 py-4 text-sm font-black text-[#0A2540] tabular-nums">
                                {{ method_exists($warehouses, 'firstItem') ? $warehouses->firstItem() + $loop->index : $loop->iteration }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-[#0A2540]">{{ $warehouse->name }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $warehouse->address ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $warehouse->phone ?? 'N/A' }}</td>
                            <td class="px-6 py-4">
                                @if($warehouse->is_active)
                                    <span class="inline-flex items-center gap-1.5 bg-green-50 text-[#00A651] text-xs font-black uppercase tracking-wider px-3 py-1 rounded-full border border-green-200">
                                        <span class="w-1.5 h-1.5 bg-[#00A651] rounded-full"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-500 text-xs font-black uppercase tracking-wider px-3 py-1 rounded-full border border-gray-200">
                                        <span class="w-1.5 h-1.5 bg-gray-400 rounded-full"></span>
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    {{-- View Button --}}
                                    <a href="{{ route('warehouses.show', $warehouse) }}"
                                       class="group flex items-center justify-center w-9 h-9 rounded-lg bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white transition-all duration-200 shadow-sm"
                                       title="View Warehouse">
                                        <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>

                                    {{-- Edit Button (Navy) --}}
                                    <a href="{{ route('warehouses.edit', $warehouse) }}"
                                       class="group flex items-center justify-center w-9 h-9 rounded-lg bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white transition-all duration-200 shadow-sm"
                                       title="Edit Warehouse">
                                        <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </a>

                                    {{-- Delete Button (Red) --}}
                                    <form method="POST" action="{{ route('warehouses.destroy', $warehouse) }}" onsubmit="return confirm('Are you sure you want to delete this warehouse?');" class="inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="group flex items-center justify-center w-9 h-9 rounded-lg bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 transition-all duration-200 shadow-sm"
                                                title="Delete Warehouse">
                                            <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                                    <span class="text-3xl">🏢</span>
                                </div>
                                <div class="text-lg font-black text-[#0A2540]">No warehouses found</div>
                                <p class="text-sm text-gray-500 mt-1">Click "Add Warehouse" to create one</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($warehouses->hasPages())
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
                {{ $warehouses->links() }}
            </div>
            @endif
        </div>

    </div>
</x-app-layout>
