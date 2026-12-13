<x-guest-layout>
    <h2 class="text-2xl sm:text-3xl font-black text-[#0A2540] tracking-tight text-center mb-6 sm:mb-8">
        Create <span class="text-[#E11D2E]">Account</span>
    </h2>

    <form method="POST" action="{{ Route::has('register') ? route('register') : route('login') }}" class="space-y-4 sm:space-y-5">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="flex items-center justify-end">
            <a class="text-xs sm:text-sm font-semibold text-[#0A2540] hover:text-[#E11D2E] transition" href="{{ route('login') }}">
                Already registered?
            </a>
        </div>

        <x-primary-button>
            Register Karein →
        </x-primary-button>
    </form>
</x-guest-layout>