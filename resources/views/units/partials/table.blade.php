<div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
    <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                    <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">S.No</th>
                    <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Unit Name</th>
                    <th class="px-6 py-4 text-left text-[11px] font-black uppercase tracking-widest">Code / Key</th>
                    <th class="px-6 py-4 text-center text-[11px] font-black uppercase tracking-widest">Applies To</th>
                    <th class="px-6 py-4 text-center text-[11px] font-black uppercase tracking-widest">Status</th>
                    <th class="px-6 py-4 text-right text-[11px] font-black uppercase tracking-widest">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($units as $unit)
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-4 text-sm font-black text-[#0A2540] tabular-nums">
                        {{ $units->firstItem() + $loop->index }}
                    </td>
                    <td class="px-6 py-4 font-bold text-[#0A2540]">{{ $unit->name }}</td>
                    <td class="px-6 py-4">
                        <span class="font-mono text-xs font-bold bg-slate-100 text-[#0A2540] px-2.5 py-1 rounded-md border border-slate-200">
                            {{ $unit->code }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        @if($unit->applies_to === 'retail')
                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-black bg-green-50 text-[#00A651] border border-green-200">
                                Retail Only
                            </span>
                        @elseif($unit->applies_to === 'wholesale')
                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-black bg-blue-50 text-[#0A2540] border border-slate-200">
                                Wholesale Only
                            </span>
                        @else
                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-black bg-red-50 text-[#E11D2E] border border-red-200">
                                Both (Retail &amp; Wholesale)
                            </span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-center">
                        @if($unit->is_active)
                            <span class="inline-flex items-center gap-1.5 bg-green-50 text-[#00A651] text-xs font-black uppercase px-3 py-1 rounded-full border border-green-200">
                                <span class="w-1.5 h-1.5 bg-[#00A651] rounded-full"></span>
                                Active
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-500 text-xs font-black uppercase px-3 py-1 rounded-full border border-gray-200">
                                <span class="w-1.5 h-1.5 bg-gray-400 rounded-full"></span>
                                Inactive
                            </span>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('units.edit', $unit) }}"
                               class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('units.destroy', $unit) }}" onsubmit="return confirm('Delete this unit?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center gap-1 bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-16 text-center">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                            <span class="text-3xl">⚖️</span>
                        </div>
                        <div class="text-lg font-black text-[#0A2540]">No units found</div>
                        <p class="text-sm text-gray-500 mt-1">Click "Add Unit" to create retail or wholesale units</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($units->hasPages())
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
            {{ $units->links() }}
        </div>
    @endif
</div>
