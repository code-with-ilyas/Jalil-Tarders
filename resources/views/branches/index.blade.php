<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Branches Management</h2>
                <p class="text-sm text-slate-500 mt-1">
                    Mode: <strong class="text-[#0A2540]">{{ strtoupper($tenant->mode) }}</strong> ·
                    Limit: <strong class="text-[#00A651]">{{ $tenant->branches()->count() }} / {{ $tenant->branchLimitLabel() }}</strong>
                </p>
            </div>
            @if($tenant->canAddBranch())
                <a href="{{ route('branches.create') }}"
                   class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200">
                    + Add Branch
                </a>
            @else
                <span class="px-4 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-black">
                    Branch Limit Reached ({{ $tenant->branchLimitLabel() }})
                </span>
            @endif
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-xl font-semibold text-sm">{{ session('error') }}</div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-black uppercase">Branch Name</th>
                            <th class="px-5 py-3.5 text-xs font-black uppercase">Code &amp; Phone</th>
                            <th class="px-5 py-3.5 text-xs font-black uppercase">Address</th>
                            <th class="px-5 py-3.5 text-xs font-black uppercase">Status</th>
                            <th class="px-5 py-3.5 text-xs font-black uppercase text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($branches as $branch)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <div class="font-black text-[#0A2540]">{{ $branch->name }}</div>
                                @if($branch->is_primary)
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-blue-50 text-[#0A2540] text-[10px] font-black uppercase">Primary Branch</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                <div class="font-bold">{{ $branch->code ?? '—' }}</div>
                                <div class="text-xs">{{ $branch->phone ?? '—' }}</div>
                            </td>
                            <td class="px-5 py-4 text-slate-600 text-xs">{{ $branch->address ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase {{ $branch->is_active ? 'bg-green-50 text-[#00A651] border border-green-200' : 'bg-red-50 text-[#E11D2E] border border-red-200' }}">
                                    {{ $branch->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('branches.edit', $branch) }}"
                                       class="px-3 py-1.5 rounded-lg bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white font-bold text-xs transition">
                                        Edit
                                    </a>
                                    @if(!$branch->is_primary)
                                        <form method="POST" action="{{ route('branches.destroy', $branch) }}" onsubmit="return confirm('Delete this branch?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-[#E11D2E] border border-red-200 hover:bg-[#E11D2E] hover:text-white font-bold text-xs transition">
                                                Delete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No branches found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($branches, 'hasPages') && $branches->hasPages())
                <div class="px-5 py-3 bg-slate-50 border-t border-slate-200">{{ $branches->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
