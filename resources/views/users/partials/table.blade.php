{{-- Users Table — Reusable Partial (for AJAX) --}}
<div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
    <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                    <th class="px-6 py-4 text-left text-[10px] font-black uppercase tracking-widest text-white">S.No</th>
                    <th class="px-6 py-4 text-left text-[10px] font-black uppercase tracking-widest text-white">User</th>
                    <th class="px-6 py-4 text-left text-[10px] font-black uppercase tracking-widest text-white">Email</th>
                    <th class="px-6 py-4 text-left text-[10px] font-black uppercase tracking-widest text-white">Role</th>
                    <th class="px-6 py-4 text-left text-[10px] font-black uppercase tracking-widest text-white">Status</th>
                    <th class="px-6 py-4 text-right text-[10px] font-black uppercase tracking-widest text-white">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $user)
                <tr data-row class="hover:bg-slate-50 transition-colors group">
                    <td class="px-6 py-4 text-sm font-black text-[#0A2540] tabular-nums">
                        {{ $users->firstItem() + $loop->index }}
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 bg-gradient-to-br from-[#0A2540] to-[#123A62] rounded-full flex items-center justify-center text-white font-black text-sm shadow-sm group-hover:scale-110 transition-transform">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="font-bold text-gray-900">{{ $user->name }}</div>
                                <div class="text-xs text-slate-500">
                                    ID: #{{ $user->id }}
                                    @if($user->branch)
                                        · <span class="font-bold text-[#0A2540]">{{ $user->branch->name }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2 text-sm text-gray-600">
                            <svg class="w-4 h-4 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            {{ $user->email }}
                        </div>
                        @if($user->phone)
                            <div class="text-xs text-slate-500 mt-0.5 pl-6">{{ $user->phone }}</div>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @forelse($user->roles as $role)
                                <span class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] border border-slate-200 text-xs font-black px-3 py-1.5 rounded-full">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
                                    {{ $role->name }}
                                </span>
                            @empty
                                <span class="text-xs text-gray-400 italic">No role</span>
                            @endforelse
                            @if($user->vehicle)
                                <span class="inline-flex items-center bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold px-2.5 py-1 rounded-full">
                                    {{ $user->vehicle->plate_number }}
                                </span>
                            @endif
                            @if($user->permissions->isNotEmpty())
                                <span class="inline-flex items-center bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold px-2.5 py-1 rounded-full">
                                    +{{ $user->permissions->count() }} extra
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        @if($user->is_active)
                            <span class="inline-flex items-center gap-1.5 bg-green-50 text-[#00A651] border border-green-200 text-xs font-black px-3 py-1 rounded-full">
                                <span class="w-2 h-2 bg-[#00A651] rounded-full"></span>
                                Active
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-500 border border-gray-200 text-xs font-black px-3 py-1 rounded-full">
                                <span class="w-2 h-2 bg-gray-400 rounded-full"></span>
                                Inactive
                            </span>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('users.show', $user) }}"
                               class="inline-flex items-center gap-1.5 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                View
                            </a>
                            <a href="{{ route('users.edit', $user) }}"
                               class="inline-flex items-center gap-1.5 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1.5 rounded-lg font-black text-xs transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                Edit
                            </a>
                            @if($user->id !== auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Pakka delete karna hai?')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 px-3 py-1.5 rounded-lg font-black text-xs transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    Delete
                                </button>
                            </form>
                            @else
                            <span class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-400 px-3 py-1.5 rounded-lg font-black text-xs cursor-not-allowed">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                You
                            </span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-16 text-center">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                            <span class="text-3xl">👥</span>
                        </div>
                        <div class="text-lg font-black text-gray-500">
                            @if(request('search'))
                                No users found for "{{ request('search') }}"
                            @else
                                Koi user nahi mila
                            @endif
                        </div>
                        <p class="text-sm text-gray-400 mt-1">
                            @if(request('search'))
                                Try a different search or clear.
                            @else
                                Naya user banane ke liye upar button dabayein
                            @endif
                        </p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
        {{ $users->links() }}
    </div>
    @endif
</div>