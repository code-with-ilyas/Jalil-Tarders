<div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
    <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Supplier</th>
                    <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest text-white">Contact</th>
                    <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Purchases</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Total Purchased</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Total Due</th>
                    <th class="px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white">Status</th>
                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($suppliers as $s)
                <tr class="hover:bg-slate-50 transition">
                    <td class="px-4 py-3">
                        <div class="font-bold text-sm text-gray-900">{{ $s->name }}</div>
                        @if($s->company_name)
                            <div class="text-xs text-gray-500">{{ $s->company_name }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if($s->phone)
                            <div class="text-xs text-[#0A2540] font-bold">{{ $s->phone }}</div>
                        @endif
                        @if($s->email)
                            <div class="text-[10px] text-gray-500 truncate max-w-[200px]" title="{{ $s->email }}">{{ $s->email }}</div>
                        @endif
                        @if(!$s->phone && !$s->email)
                            <span class="text-xs text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-black bg-blue-50 text-[#0A2540] border border-slate-200">{{ $s->purchases_count }}</span>
                    </td>
                    <td class="px-4 py-3 text-right font-bold text-sm text-gray-900 tabular-nums">Rs. {{ number_format($s->totalPurchased(), 0) }}</td>
                    <td class="px-4 py-3 text-right font-black text-sm text-[#E11D2E] tabular-nums">Rs. {{ number_format($s->totalDue(), 0) }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($s->is_active)
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase border bg-green-100 text-green-700 border-green-200">Active</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase border bg-gray-100 text-gray-500 border-gray-200">Inactive</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('suppliers.show', $s) }}" class="inline-flex items-center bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-2.5 py-1 rounded-lg font-black text-[10px] transition">View</a>
                            <a href="{{ route('suppliers.edit', $s) }}" class="inline-flex items-center bg-[#0A2540] text-white hover:bg-[#123A62] px-2.5 py-1 rounded-lg font-black text-[10px] transition">Edit</a>
                            @if($s->purchases_count === 0)
                                <form method="POST" action="{{ route('suppliers.destroy', $s) }}" onsubmit="return confirm('Pakka delete karna hai?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 px-2.5 py-1 rounded-lg font-black text-[10px] transition">Del</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-6 py-16 text-center">
                        <div class="text-4xl mb-3">🏭</div>
                        <div class="text-lg font-black text-gray-500">No suppliers found</div>
                        <p class="text-sm text-gray-400 mt-1">
                            @if(request('search'))
                                Koi match nahi mila "{{ request('search') }}" ke liye
                            @else
                                Click "New Supplier" to add your first one
                            @endif
                        </p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($suppliers->hasPages())
        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $suppliers->links() }}</div>
    @endif
</div>