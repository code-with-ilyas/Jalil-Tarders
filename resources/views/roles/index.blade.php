<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Roles Management</h2>
                <p class="text-sm text-slate-500 mt-1">Roles banayein aur unke permissions set karein</p>
            </div>
            <a href="{{ route('roles.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition-all duration-300 shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                Naya Role
            </a>
        </div>
    </x-slot>

    <div class="py-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="max-w-7xl mx-auto">

            @if(session('success'))
                <div class="mb-5 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg">
                    <span class="font-semibold text-sm">{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg">
                    <span class="font-semibold text-sm">{{ session('error') }}</span>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-6 py-4 text-left text-xs font-black uppercase tracking-wider text-white">S.No</th>
                                <th class="px-6 py-4 text-left text-xs font-black uppercase tracking-wider text-white">Role</th>
                                <th class="px-6 py-4 text-left text-xs font-black uppercase tracking-wider text-white">Permissions</th>
                                <th class="px-6 py-4 text-right text-xs font-black uppercase tracking-wider text-white">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($roles as $role)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4 text-sm font-bold text-gray-500">
                                    {{ $roles->firstItem() + $loop->index }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 bg-gradient-to-br from-[#0A2540] to-[#123A62] rounded-full flex items-center justify-center text-white font-black text-sm shadow-sm">
                                            {{ strtoupper(substr($role->name, 0, 1)) }}
                                        </div>
                                        <span class="font-bold text-[#0A2540]">{{ $role->name }}</span>
                                        @if($role->tenant_id === null)
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-slate-100 text-slate-500 border border-slate-200">System</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] text-xs font-black px-3 py-1.5 rounded-full border border-slate-200">
                                        {{ $role->permissions_count }} permissions
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    @php $canManageRole = auth()->user()->isSuperAdmin() || ($role->tenant_id !== null && (int) $role->tenant_id === (int) auth()->user()->tenant_id); @endphp
                                    @if($canManageRole)
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('roles.edit', $role) }}"
                                           class="inline-flex items-center gap-1.5 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                            Edit Permissions
                                        </a>
                                        @if(!in_array($role->name, ['Admin', 'Warehouse Manager', 'Driver', 'Shopkeeper']))
                                        <form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('Pakka delete karna hai?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1.5 bg-red-50 border border-red-200 hover:bg-red-600 hover:text-white text-red-600 px-3 py-1.5 rounded-lg font-black text-xs transition">
                                                Delete
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                    @else
                                    <div class="flex items-center justify-end">
                                        <span class="text-xs font-bold text-slate-400">Sirf Super Admin badal sakta hai</span>
                                    </div>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-6 py-16 text-center">
                                    <div class="text-6xl mb-4">🔐</div>
                                    <div class="text-lg font-bold text-gray-400">Koi role nahi mila</div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($roles->hasPages())
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
                        {{ $roles->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>