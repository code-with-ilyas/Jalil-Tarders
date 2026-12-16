<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">{{ $user->name }}</h2>
                <p class="text-sm text-slate-500">{{ $user->email }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('users.edit', $user) }}" class="px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-lg font-bold text-sm transition">Edit</a>
                <a href="{{ route('users.index') }}" class="px-4 py-2 bg-white border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 rounded-lg font-bold text-sm transition">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- User Info --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-lg grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Name</span><div class="font-black text-[#0A2540]">{{ $user->name }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Email</span><div class="font-black text-gray-900">{{ $user->email }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Phone</span><div class="font-black text-gray-900">{{ $user->phone ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Branch</span><div class="font-black text-gray-900">{{ $user->branch->name ?? '—' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Status</span><div class="font-black {{ $user->is_active ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</div></div>
            <div><span class="text-[10px] font-black text-slate-500 uppercase">Driver</span><div class="font-black text-gray-900">{{ $user->is_driver ? 'Yes' : 'No' }}{{ $user->vehicle ? ' • ' . $user->vehicle->name . ' (' . $user->vehicle->plate_number . ')' : '' }}</div></div>
            <div class="sm:col-span-2">
                <span class="text-[10px] font-black text-slate-500 uppercase">Roles</span>
                <div class="flex flex-wrap gap-1.5 mt-1">
                    @forelse($user->roles as $role)
                        <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-blue-50 text-[#0A2540] border border-slate-200">{{ $role->name }}</span>
                    @empty
                        <span class="text-sm font-bold text-gray-400">Koi role nahi</span>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Permissions --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">Permissions</h3>
                <span class="text-xs text-slate-500 font-bold">{{ $user->getAllPermissions()->count() }} permission(s)</span>
            </div>
            <div class="p-5">
                @if($user->getAllPermissions()->isEmpty())
                    <p class="text-sm font-bold text-gray-400">Koi permission nahi mili</p>
                @else
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($user->getAllPermissions()->sortBy('name') as $permission)
                            <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-black bg-slate-50 text-gray-700 border border-slate-200">{{ $permission->name }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
