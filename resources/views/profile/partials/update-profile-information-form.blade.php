<section>
    <header class="flex items-start gap-3 pb-4 mb-5 border-b border-slate-100">
        <div class="w-10 h-10 rounded-xl bg-[#0A2540] text-white flex items-center justify-center shrink-0 shadow-sm">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-black tracking-tight" style="color: #0A2540;">
                Profile <span class="text-[#E11D2E]">Information</span>
            </h2>
            <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                Update your account display name and email address.
            </p>
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('patch')

        {{-- Profile Photo Upload --}}
        <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl bg-[#F1F5F9] border border-slate-200">
            <div class="shrink-0">
                @if($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}"
                         alt="{{ $user->name }}"
                         class="w-16 h-16 rounded-2xl object-cover border-2 border-[#0A2540] shadow-sm">
                @else
                    <div class="w-16 h-16 rounded-2xl bg-[#0A2540] text-white flex items-center justify-center font-black text-xl shadow-sm">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
            </div>
            <div class="flex-1 min-w-0">
                <label for="profile_photo" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1">Profile Photo</label>
                <input id="profile_photo" name="profile_photo" type="file" accept="image/*"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0A2540] file:text-white hover:file:bg-[#123A62] cursor-pointer">
                <x-input-error class="mt-1" :messages="$errors->get('profile_photo')" />
                @if($user->profile_photo)
                    <label class="inline-flex items-center gap-1.5 mt-2 text-xs font-bold text-[#E11D2E] cursor-pointer">
                        <input type="checkbox" name="remove_photo" value="1" class="rounded border-slate-300 text-[#E11D2E]">
                        Remove current photo
                    </label>
                @endif
            </div>
        </div>

        <div class="jt-two-col">
            <div>
                <label for="name" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Full Name</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    </span>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
                           class="jt-input">
                </div>
                <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
            </div>

            <div>
                <label for="email" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Email Address</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    </span>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                           class="jt-input">
                </div>
                <x-input-error class="mt-1.5" :messages="$errors->get('email')" />
            </div>
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="bg-red-50 border-l-4 border-[#E11D2E] px-4 py-3 rounded-lg">
                <p class="text-xs sm:text-sm text-[#0A2540] font-semibold">
                    Your email address is not verified.
                    <button form="send-verification" class="underline font-bold text-[#E11D2E] hover:text-red-700 transition">
                        Resend verification email
                    </button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="mt-1.5 font-bold text-xs sm:text-sm text-[#00A651]">
                        ✓ A new verification link has been sent!
                    </p>
                @endif
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
            <span class="text-xs text-slate-400 font-medium">Changes apply immediately across all panels.</span>
            <div class="flex items-center gap-3">
                @if (session('status') === 'profile-updated')
                    <span x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)"
                          class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-xs font-black">
                        ✓ Profile Saved
                    </span>
                @endif

                <button type="submit"
                        class="bg-[#0A2540] hover:bg-[#123A62] text-white px-5 py-2.5 rounded-xl font-black text-xs sm:text-sm transition shadow-md hover:-translate-y-0.5">
                    Save Changes
                </button>
            </div>
        </div>
    </form>
</section>
