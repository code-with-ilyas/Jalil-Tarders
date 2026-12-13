<x-guest-layout>
    <h2 class="text-2xl sm:text-3xl font-black text-[#0A2540] tracking-tight text-center mb-4">
        Confirm <span class="text-[#E11D2E]">Password</span>
    </h2>

    <p class="text-slate-500 text-xs sm:text-sm text-center mb-6 leading-relaxed">
        This is a secure area. Please confirm your password before continuing.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4 sm:space-y-5">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <x-primary-button>
            Confirm →
        </x-primary-button>
    </form>
</x-guest-layout>