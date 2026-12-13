<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- Heading (Logo kept strictly in Header) --}}
    <div class="text-center mb-4 sm:mb-5">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-[11px] font-black text-[#0A2540] uppercase tracking-wider mb-2">
            <span class="w-2 h-2 rounded-full bg-[#00A651]"></span>
            Secure Portal Login
        </div>
        <h2 class="text-2xl font-black text-[#0A2540] tracking-tight">
            Welcome <span class="text-[#E11D2E]">Back</span>
        </h2>
        <p class="text-xs text-slate-500 mt-1 font-semibold">
            Sign in with your account credentials
        </p>
    </div>

    <form method="POST" action="{{ route('login') }}" class="space-y-3.5">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">
                Email Address
            </label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </span>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="you@company.com"
                    class="jt-login-input"
                >
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">
                Password
            </label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </span>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    class="jt-login-input jt-login-input-pass"
                >
                <button type="button" onclick="togglePassword()" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#E11D2E] transition" aria-label="Toggle password visibility">
                    <svg id="eye-closed" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                    </svg>
                    <svg id="eye-open" class="w-4 h-4 sm:w-5 sm:h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        {{-- Remember Me & Forgot Password --}}
        <div class="flex items-center justify-between gap-2 pt-0.5">
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input id="remember_me" type="checkbox" name="remember"
                       class="w-4 h-4 rounded border-slate-300 text-[#E11D2E] focus:ring-[#E11D2E]">
                <span class="text-xs font-bold text-slate-600">Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-xs font-bold text-[#0A2540] hover:text-[#E11D2E] transition" href="{{ route('password.request') }}">
                    Forgot Password?
                </a>
            @endif
        </div>

        {{-- Submit Button --}}
        <div class="pt-0.5">
            <button type="submit"
                    class="w-full bg-[#E11D2E] hover:bg-[#B80A1A] text-white font-black py-3 rounded-xl transition-all duration-200 shadow-lg shadow-red-200 hover:-translate-y-0.5 text-sm sm:text-base tracking-wide flex items-center justify-center gap-2">
                <span>Sign In to Dashboard</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                </svg>
            </button>
        </div>

        {{-- Role Access Info --}}
        <div class="pt-3 mt-1 border-t border-slate-100 text-center">
            <div class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-slate-400">
                Admin · Warehouse · Shopkeeper · Driver
            </div>
        </div>
    </form>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const eyeClosed = document.getElementById('eye-closed');
            const eyeOpen = document.getElementById('eye-open');
            if (input.type === 'password') {
                input.type = 'text';
                eyeClosed.classList.add('hidden');
                eyeOpen.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeClosed.classList.remove('hidden');
                eyeOpen.classList.add('hidden');
            }
        }
    </script>
</x-guest-layout>
