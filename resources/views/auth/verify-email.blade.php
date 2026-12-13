<x-guest-layout>
    <h2 class="text-2xl sm:text-3xl font-black text-[#0A2540] tracking-tight text-center mb-4">
        Verify <span class="text-[#E11D2E]">Email</span>
    </h2>

    <p class="text-slate-500 text-xs sm:text-sm text-center mb-6 leading-relaxed">
        Thanks for signing up! Please verify your email by clicking the link we emailed you.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 p-3 rounded-xl bg-green-50 border border-green-200 text-xs sm:text-sm text-green-800 font-semibold">
            ✅ A new verification link has been sent to your email.
        </div>
    @endif

    <div class="space-y-3 sm:space-y-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                Resend Verification Email →
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-black py-3 sm:py-4 rounded-xl transition-all duration-300 text-sm sm:text-base tracking-wide">
                Log Out
            </button>
        </form>
    </div>
</x-guest-layout>