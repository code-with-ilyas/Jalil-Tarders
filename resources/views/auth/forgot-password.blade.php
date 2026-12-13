<x-guest-layout>
    <h2 class="text-2xl sm:text-3xl font-black text-[#0A2540] tracking-tight text-center mb-4">
        Forgot <span class="text-[#E11D2E]">Password?</span>
    </h2>

    <p class="text-slate-500 text-xs sm:text-sm text-center mb-5 leading-relaxed">
        Apna email address dein, hum aapko password reset link bhejenge.
    </p>

    <x-auth-session-status :status="session('status')" class="mb-4" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4 sm:space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email Address')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button>
            Email Reset Link →
        </x-primary-button>

        <div class="text-center">
            <a class="text-xs sm:text-sm font-semibold text-[#0A2540] hover:text-[#E11D2E] transition" href="{{ route('login') }}">
                ← Back to Login
            </a>
        </div>
    </form>
</x-guest-layout>