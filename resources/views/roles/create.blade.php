<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('roles.index') }}" class="w-9 h-9 flex items-center justify-center rounded-lg bg-white border-2 border-slate-200 hover:bg-gray-50 transition">
                <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Naya Role Banayein</h2>
                <p class="text-sm text-slate-500 mt-1">Naya role banayein aur permissions set karein</p>
            </div>
        </div>
    </x-slot>

    <div class="py-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="max-w-5xl mx-auto">
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="h-1.5 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
                <div class="p-6 sm:p-8">

                    @if($errors->any())
                        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg">
                            <ul class="list-disc list-inside text-sm font-semibold space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('roles.store') }}" class="space-y-6">
                        @csrf

                        {{-- Role Name --}}
                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-2">Role Name</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-[#0A2540]">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                </span>
                                <input type="text" name="name" value="{{ old('name') }}" required
                                    placeholder="e.g. Manager"
                                    class="w-full pl-12 pr-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium">
                            </div>
                        </div>

                        {{-- Permissions --}}
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <label class="block text-sm font-bold text-[#0A2540]">Permissions</label>
                                <div class="flex gap-2">
                                    <button type="button" onclick="document.querySelectorAll('input[name=\'permissions[]\']').forEach(c => c.checked = true)"
                                            class="text-xs font-bold text-[#00A651] hover:underline">Select All</button>
                                    <span class="text-slate-300">|</span>
                                    <button type="button" onclick="document.querySelectorAll('input[name=\'permissions[]\']').forEach(c => c.checked = false)"
                                            class="text-xs font-bold text-[#E11D2E] hover:underline">Clear</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2">
                                @foreach($permissions as $permission)
                                <label class="flex items-center gap-2 px-3 py-2 rounded-xl border-2 border-slate-200 hover:border-[#E11D2E] hover:bg-slate-50 cursor-pointer transition">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                        {{ in_array($permission->name, old('permissions', [])) ? 'checked' : '' }}
                                        class="w-5 h-5 rounded border-slate-200 accent-[#00A651] focus:ring-red-200">
                                    <span class="text-sm font-semibold text-gray-700">{{ $permission->name }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Submit --}}
                        <div class="flex items-center gap-3 pt-4">
                            <button type="submit"
                                class="flex-1 bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-3.5 rounded-xl font-black transition-all duration-300 shadow-lg shadow-green-200 hover:-translate-y-0.5">
                                Save Role
                            </button>
                            <a href="{{ route('roles.index') }}"
                               class="px-6 py-3.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>