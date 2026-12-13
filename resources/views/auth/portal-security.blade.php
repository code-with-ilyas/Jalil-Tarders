<x-guest-layout>
    @php
        $clientSlug = request()->query('client');
        $homeBackUrl = $clientSlug ? url('/?client=' . $clientSlug) : url('/');
    @endphp

    <div class="text-center mb-4 sm:mb-5">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-[11px] font-black text-[#0A2540] uppercase tracking-wider mb-2">
            <span class="w-2 h-2 rounded-full bg-[#E11D2E]"></span>
            Security Verification
        </div>
        <h2 class="text-2xl font-black text-[#0A2540] tracking-tight">
            Security Code <span class="text-[#E11D2E]">Enter Karein</span>
        </h2>
        <p class="text-xs text-slate-500 mt-1 font-semibold">
            Portal Login access karne ke liye security code darj karein
        </p>
    </div>

    @if(session('access_denied'))
        <div class="mb-4 p-4 rounded-xl bg-red-50 border-2 border-red-200 text-center space-y-2.5">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E11D2E] text-white text-[10px] font-black uppercase tracking-wider">
                Access Denied
            </div>
            <p class="text-xs font-bold text-red-700">{{ session('access_denied') }}</p>
            <div>
                <a href="{{ $homeBackUrl }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white text-xs font-black transition">
                    &larr; Back to Home Page
                </a>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('portal.security.verify') }}" class="space-y-4">
        @csrf
        @if($clientSlug)
            <input type="hidden" name="client" value="{{ $clientSlug }}">
        @endif

        <div>
            <label for="security_code" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">
                Enter Security Code
            </label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </span>
                <input
                    id="security_code"
                    type="password"
                    name="security_code"
                    required
                    autofocus
                    autocomplete="off"
                    placeholder="Enter portal security code"
                    class="jt-login-input jt-login-input-pass"
                >
                <button type="button" onclick="toggleSecurityCode()" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#E11D2E] transition" aria-label="Toggle code visibility">
                    <svg id="sec-eye-closed" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                    </svg>
                    <svg id="sec-eye-open" class="w-4 h-4 sm:w-5 sm:h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('security_code')" class="mt-1.5" />
        </div>

        <button type="submit"
                class="w-full py-3 rounded-xl bg-[#00A651] hover:bg-[#007A3D] text-white font-black text-sm shadow-lg shadow-green-200 transition">
            OK — Proceed to Login
        </button>

        <div class="text-center pt-1">
            <a href="{{ $homeBackUrl }}" class="text-xs font-bold text-slate-500 hover:text-[#0A2540] transition">
                &larr; Return to Home Page
            </a>
        </div>
    </form>

    <script>
        function toggleSecurityCode() {
            const input = document.getElementById('security_code');
            const eyeClosed = document.getElementById('sec-eye-closed');
            const eyeOpen = document.getElementById('sec-eye-open');
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            if (eyeClosed) eyeClosed.classList.toggle('hidden', isHidden);
            if (eyeOpen) eyeOpen.classList.toggle('hidden', !isHidden);
        }
    </script>
</x-guest-layout>
