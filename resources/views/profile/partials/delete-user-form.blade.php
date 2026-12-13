<section class="space-y-4">
    <header class="flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-red-100 text-[#E11D2E] flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
        </div>
        <div>
            <h3 class="text-base font-black tracking-tight" style="color: #E11D2E;">
                Danger Zone
            </h3>
            <p class="mt-0.5 text-xs text-slate-500 leading-relaxed">
                Deleting your account permanently removes your access. Backup any important records before proceeding.
            </p>
        </div>
    </header>

    <button
        type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="w-full justify-center bg-red-50 hover:bg-[#E11D2E] text-[#E11D2E] hover:text-white border border-red-200 hover:border-[#E11D2E] px-4 py-2.5 rounded-xl font-black text-xs sm:text-sm transition inline-flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
        </svg>
        Delete Account
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <div class="h-1.5 bg-[#E11D2E]"></div>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <div class="flex items-start gap-3 mb-4">
                <div class="w-11 h-11 bg-red-100 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-[#E11D2E]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <div class="flex-1">
                    <h2 class="text-lg font-black" style="color: #E11D2E;">
                        Confirm Account Deletion
                    </h2>
                    <p class="mt-1 text-xs sm:text-sm text-slate-600">
                        This action cannot be undone. Enter your current password to permanently delete your account.
                    </p>
                </div>
            </div>

            <div class="mt-5">
                <label for="delete_account_password" class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Current Password</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </span>
                    <input
                        id="delete_account_password"
                        name="password"
                        type="password"
                        placeholder="Enter password to confirm"
                        class="jt-input"
                    />
                </div>
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row justify-end gap-2.5">
                <button type="button" x-on:click="$dispatch('close')"
                    class="px-5 py-2.5 rounded-xl border border-slate-200 text-[#0A2540] hover:bg-slate-50 font-bold text-xs sm:text-sm transition">
                    Cancel
                </button>
                <button type="submit"
                    class="bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-xs sm:text-sm transition shadow-md">
                    Permanently Delete
                </button>
            </div>
        </form>
    </x-modal>
</section>
