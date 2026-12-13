<section>
    <header class="flex items-start gap-3 pb-4 mb-5 border-b border-slate-100">
        <div class="w-10 h-10 rounded-xl bg-[#00A651] text-white flex items-center justify-center shrink-0 shadow-sm">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-black tracking-tight" style="color: #0A2540;">
                Security &amp; <span class="text-[#00A651]">Password</span>
            </h2>
            <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                Keep your account protected with a strong, unique password.
            </p>
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        {{-- Current Password --}}
        <div>
            <label for="update_password_current_password" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Current Password</label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </span>
                <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                       class="jt-input jt-input-pass">
                <button type="button" onclick="togglePassword('update_password_current_password', 'eye-current-closed', 'eye-current-open')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#E11D2E] transition" aria-label="Toggle password visibility">
                    <svg id="eye-current-closed" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                    </svg>
                    <svg id="eye-current-open" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
        </div>

        <div class="jt-two-col">
            {{-- New Password --}}
            <div>
                <label for="update_password_password" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">New Password</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    </span>
                    <input id="update_password_password" name="password" type="password" autocomplete="new-password"
                           class="jt-input jt-input-pass">
                    <button type="button" onclick="togglePassword('update_password_password', 'eye-new-closed', 'eye-new-open')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#E11D2E] transition" aria-label="Toggle password visibility">
                        <svg id="eye-new-closed" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                        </svg>
                        <svg id="eye-new-open" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
            </div>

            {{-- Confirm Password --}}
            <div>
                <label for="update_password_password_confirmation" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Confirm Password</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    </span>
                    <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                           class="jt-input jt-input-pass">
                    <button type="button" onclick="togglePassword('update_password_password_confirmation', 'eye-confirm-closed', 'eye-confirm-open')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#E11D2E] transition" aria-label="Toggle password visibility">
                        <svg id="eye-confirm-closed" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                        </svg>
                        <svg id="eye-confirm-open" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
            </div>
        </div>

        {{-- Save Button --}}
        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
            <span class="text-xs text-slate-400 font-medium">Minimum 8 characters recommended.</span>
            <div class="flex items-center gap-3">
                @if (session('status') === 'password-updated')
                    <span x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)"
                          class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-xs font-black">
                        ✓ Password Updated
                    </span>
                @endif

                <button type="submit"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-2.5 rounded-xl font-black text-xs sm:text-sm transition shadow-md hover:-translate-y-0.5">
                    Update Password
                </button>
            </div>
        </div>
    </form>

    <script>
        function togglePassword(inputId, closedIconId, openIconId) {
            const input = document.getElementById(inputId);
            const closed = document.getElementById(closedIconId);
            const open = document.getElementById(openIconId);
            if (input.type === 'password') {
                input.type = 'text';
                closed.classList.add('hidden');
                open.classList.remove('hidden');
            } else {
                input.type = 'password';
                closed.classList.remove('hidden');
                open.classList.add('hidden');
            }
        }
    </script>
</section>
