<div>
    <h3 class="font-black text-[#0A2540] text-lg">Offline Device PIN</h3>
    <p class="text-sm text-slate-500 mt-1">
        Shared device (counter PC / driver phone) par offline kaam ki hifazat ke liye 4-hindsay ka PIN lagayein.
        PIN set ho to offline mode mein kuch dair khamoshi ke baad ya page dobara khulne par PIN manga jayega.
    </p>

    @if(session('success'))
        <div class="mt-4 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">
            {{ session('success') }}
        </div>
    @endif

    <div class="mt-4 flex items-center gap-2">
        @if(auth()->user()->hasOfflinePin())
            <span class="px-3 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[11px] font-black uppercase tracking-wider">PIN Set Hai</span>
        @else
            <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-black uppercase tracking-wider">PIN Set Nahi</span>
        @endif
    </div>

    <form method="POST" action="{{ route('profile.offline-pin.store') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Current Password</label>
            <input type="password" name="current_password" required autocomplete="current-password"
                   class="mt-1 w-full px-3 py-2.5 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
            @error('current_password') <p class="text-xs text-red-600 font-bold mt-1">{{ $message }}</p> @enderror
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">{{ auth()->user()->hasOfflinePin() ? 'Naya PIN (4 hindsay)' : 'PIN (4 hindsay)' }}</label>
                <input type="password" name="pin" required inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off"
                       class="mt-1 w-full px-3 py-2.5 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium tracking-[0.5em]">
                @error('pin') <p class="text-xs text-red-600 font-bold mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">PIN Dobara Likhen</label>
                <input type="password" name="pin_confirmation" required inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off"
                       class="mt-1 w-full px-3 py-2.5 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium tracking-[0.5em]">
                @error('pin_confirmation') <p class="text-xs text-red-600 font-bold mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white font-black text-sm transition shadow-md">
            {{ auth()->user()->hasOfflinePin() ? 'PIN Badlein' : 'PIN Set Karen' }}
        </button>
    </form>

    @if(auth()->user()->hasOfflinePin())
        <form method="POST" action="{{ route('profile.offline-pin.destroy') }}" class="mt-5 pt-4 border-t border-slate-100"
              onsubmit="return confirm('Offline PIN hata dein? Shared device par lock band ho jayega.');">
            @csrf
            @method('DELETE')
            <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
                <div class="flex-1">
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">PIN Hatane Ke Liye Current Password</label>
                    <input type="password" name="current_password" required autocomplete="current-password"
                           class="mt-1 w-full px-3 py-2.5 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#E11D2E] outline-none text-sm font-medium">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-white border-2 border-[#E11D2E] text-[#E11D2E] hover:bg-red-50 font-black text-sm transition shrink-0">PIN Hatayein</button>
            </div>
        </form>
    @endif

    <p class="text-[11px] text-slate-400 mt-4 font-medium">
        Note: PIN sirf device par casual lock hai — asal hifazat aap ke login password ki hai. PIN bhool jayein to Admin Users page se reset kar sakta hai.
    </p>
</div>
