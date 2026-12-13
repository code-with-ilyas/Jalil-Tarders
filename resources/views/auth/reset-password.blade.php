<x-guest-layout>
    <h2 class="text-2xl sm:text-3xl font-black text-[#0A2540] tracking-tight text-center mb-6 sm:mb-8">
        Reset <span class="text-[#E11D2E]">Password</span>
    </h2>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4 sm:space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" :value="__('Email Address')" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" :value="__('New Password')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button>
            Reset Password →
        </x-primary-button>
    </form>
</x-guest-layout>