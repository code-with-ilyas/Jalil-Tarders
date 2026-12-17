<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('users.index') }}" class="w-9 h-9 flex items-center justify-center rounded-lg bg-white border-2 border-slate-200 hover:bg-gray-50 transition">
                <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Account Edit Karein</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $user->name }} ki role, vehicle, branch aur access settings update karein</p>
            </div>
        </div>
    </x-slot>

    <div class="w-full max-w-3xl mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- User Card --}}
        <div class="bg-gradient-to-r from-[#0A2540] to-[#123A62] rounded-2xl p-6 mb-5 text-white shadow-lg border-b-4 border-[#E11D2E] flex items-center gap-4 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full blur-2xl"></div>
            <div class="absolute bottom-0 left-0 w-24 h-24 bg-white/5 rounded-full blur-xl"></div>

            <div class="relative w-16 h-16 bg-[#E11D2E] rounded-full flex items-center justify-center font-black text-2xl ring-4 ring-white/30">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div class="relative">
                <div class="text-xl font-black">{{ $user->name }}</div>
                <div class="text-blue-200 text-sm">{{ $user->email }}</div>
            </div>
            <div class="ml-auto relative">
                @if($user->is_active)
                    <span class="inline-flex items-center gap-1.5 bg-[#00A651] text-white px-3 py-1 rounded-full text-xs font-black">
                        <span class="w-2 h-2 bg-white rounded-full"></span>
                        ACTIVE
                    </span>
                @else
                    <span class="bg-gray-700 text-gray-200 px-3 py-1 rounded-full text-xs font-black">INACTIVE</span>
                @endif
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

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

                <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    @include('users.partials.account-form')

                    <div class="flex items-center gap-3 pt-4 border-t border-slate-100">
                        <button type="submit"
                                class="flex-1 bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-3.5 rounded-xl font-black transition-all duration-300 shadow-lg shadow-green-200 hover:-translate-y-0.5">
                            Update Account
                        </button>
                        <a href="{{ route('users.index') }}"
                           class="px-6 py-3.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition">
                            Cancel
                        </a>
                    </div>
                </form>

                {{-- Offline PIN Reset (Phase 4) --}}
                <div class="mt-6 pt-5 border-t border-slate-100">
                    <h3 class="font-black text-[#0A2540]">Offline Device PIN</h3>
                    @if($user->hasOfflinePin())
                        <p class="text-sm text-slate-500 mt-1">Is user ne shared device ke liye PIN set kiya hua hai. PIN bhool gaya ho to reset kar dein — user profile se naya PIN set kar lega.</p>
                        <form method="POST" action="{{ route('users.reset-offline-pin', $user) }}" class="mt-3"
                              onsubmit="return confirm('{{ $user->name }} ka Offline PIN reset kar dein?');">
                            @csrf
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-white border-2 border-[#E11D2E] text-[#E11D2E] hover:bg-red-50 font-black text-sm transition">PIN Reset Karen</button>
                        </form>
                    @else
                        <p class="text-sm text-slate-500 mt-1">Is user ne Offline PIN set nahi kiya. User apni profile se PIN set kar sakta hai.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
