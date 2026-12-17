<x-app-layout>
    @php
        $panelLabel = 'Admin Panel';
        $dashRoute  = route('dashboard');
        if ($user->hasRole('Super Admin')) {
            $panelLabel = 'Super Admin';
            $dashRoute  = route('admin.dashboard');
        } elseif ($user->hasRole('Driver')) {
            $panelLabel = 'Driver Panel';
            $dashRoute  = route('driver.dashboard');
        } elseif ($user->hasRole('Warehouse Manager')) {
            $panelLabel = 'Warehouse Panel';
        } elseif ($user->hasRole('Shopkeeper')) {
            $panelLabel = 'Shop Panel';
        }
        $primaryRole = $user->roles->first()->name ?? 'User';
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->implode('') ?: 'U';
        $profileBrand = $user->isSuperAdmin()
            ? \App\Models\SiteSetting::getPlatformBrand()
            : \App\Models\SiteSetting::getForTenant($user->tenant_id);
        $pBrandName    = trim((string) ($profileBrand['brand_name'] ?? 'Jalil'));
        $pBrandAccent  = trim((string) ($profileBrand['brand_accent'] ?? ''));
        $pBrandFull    = trim($pBrandName . ($pBrandAccent !== '' ? ' ' . $pBrandAccent : ''));
        $pBrandTagline = trim((string) ($profileBrand['brand_tagline'] ?? 'ERP Workspace'));
        $pBrandLogo    = trim((string) ($profileBrand['brand_logo'] ?? ''));
        $pBrandInitial = strtoupper(substr($pBrandName ?: 'S', 0, 1) . substr($pBrandAccent !== '' ? $pBrandAccent : ($pBrandName ?: 'A'), 0, 1));
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Account Profile</h2>
                <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">
                    Manage your personal identity, login credentials &amp; account security
                </p>
            </div>
            <a href="{{ $dashRoute }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0A2540] hover:bg-[#123A62] text-white rounded-xl font-bold text-xs sm:text-sm transition shadow-md self-start sm:self-auto">
                ← Dashboard
            </a>
        </div>
        @if($user->must_change_password)
            <div class="mt-4 bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-lg font-bold text-sm">
                Aap ka account temporary password ke sath bana hai. System istemal karne se pehle neeche <strong>Update Password</strong> se apna password badlein.
            </div>
        @endif
    </x-slot>

    @push('styles')
    <style>
        .jt-profile-shell {
            background: #F1F5F9;
        }
        .jt-profile-hero {
            background: linear-gradient(135deg, #061729 0%, #0A2540 55%, #123A62 100%);
            border-radius: 1.125rem;
            border-bottom: 3px solid #E11D2E;
            box-shadow: 0 14px 32px -10px rgba(10, 37, 64, 0.35);
            position: relative;
            overflow: hidden;
        }
        .jt-profile-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.25rem;
            align-items: start;
        }
        @media (min-width: 1024px) {
            .jt-profile-grid {
                grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            }
        }
        .jt-two-col {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        @media (min-width: 640px) {
            .jt-two-col {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .jt-profile-card {
            background: #ffffff;
            border-radius: 1rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 20px -2px rgba(10, 37, 64, 0.06), 0 2px 6px -1px rgba(10, 37, 64, 0.04);
            overflow: hidden;
        }
        .jt-danger-card {
            background: #ffffff;
            border-radius: 1rem;
            border: 1px solid #fecaca;
            box-shadow: 0 4px 20px -2px rgba(225, 29, 46, 0.08);
            overflow: hidden;
        }
        .jt-brand-pill {
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(8px);
        }
        .jt-logo-frame {
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 0.875rem;
            background: #3a3a3a;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.32);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.32);
            flex-shrink: 0;
        }
        .jt-avatar-badge {
            width: 4.25rem;
            height: 4.25rem;
            border-radius: 1rem;
            background: linear-gradient(135deg, #E11D2E 0%, #B80A1A 100%);
            border: 3px solid rgba(255, 255, 255, 0.28);
            box-shadow: 0 10px 24px rgba(225, 29, 46, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 1.5rem;
            color: #ffffff;
            letter-spacing: 0.04em;
        }
        .jt-info-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .jt-info-row:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }
        .jt-input {
            width: 100%;
            padding: 0.7rem 0.9rem 0.7rem 2.75rem;
            font-size: 0.92rem;
            border-radius: 0.75rem;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            color: #0A2540;
            font-weight: 600;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
        }
        .jt-input:focus {
            background: #ffffff;
            border-color: #E11D2E;
            box-shadow: 0 0 0 3px rgba(225, 29, 46, 0.14);
        }
        .jt-input-pass {
            padding-right: 2.75rem;
        }
    </style>
    @endpush

    <div class="space-y-5 jt-profile-shell -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- ═════════════ HERO PROFILE & BRAND BANNER ═════════════ --}}
        <div class="jt-profile-hero p-5 sm:p-7 text-white">
            {{-- Subtle Decorative Accents --}}
            <div class="absolute -right-10 -top-10 w-44 h-44 rounded-full pointer-events-none" style="background: rgba(225, 29, 46, 0.16); filter: blur(28px);"></div>
            <div class="absolute left-1/3 -bottom-12 w-40 h-40 rounded-full pointer-events-none" style="background: rgba(0, 166, 81, 0.12); filter: blur(28px);"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                {{-- Left: User Identity & Role --}}
                <div class="flex items-center gap-4 sm:gap-5 min-w-0">
                    <div class="relative shrink-0">
                        @if($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}"
                                 alt="{{ $user->name }}"
                                 class="w-[4.25rem] h-[4.25rem] rounded-2xl object-cover border-[3px] border-white/30 shadow-lg">
                        @else
                            <div class="jt-avatar-badge">
                                {{ $initials }}
                            </div>
                        @endif
                        <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-400 border-2 border-[#0A2540] rounded-full" title="Active Account"></span>
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-xl sm:text-2xl font-black text-white tracking-tight truncate" style="color: #ffffff;">
                                {{ $user->name }}
                            </h3>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider"
                                  style="background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border: 1px solid rgba(52, 211, 153, 0.35);">
                                <span class="w-1.5 h-1.5 rounded-full" style="background: #34d399;"></span>
                                Active
                            </span>
                        </div>

                        <p class="text-xs sm:text-sm font-medium mt-0.5 truncate" style="color: #bfdbfe;">
                            {{ $user->email }}
                        </p>

                        <div class="flex flex-wrap items-center gap-2 mt-2.5">
                            @forelse($user->roles as $role)
                                <span class="inline-flex items-center bg-[#E11D2E] text-white text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full shadow-sm">
                                    {{ $role->name }}
                                </span>
                            @empty
                                <span class="inline-flex items-center text-white text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full"
                                      style="background: rgba(255, 255, 255, 0.16);">
                                    User
                                </span>
                            @endforelse

                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full"
                                  style="color: #dbeafe; background: rgba(255, 255, 255, 0.10); border: 1px solid rgba(255, 255, 255, 0.14);">
                                Member since {{ $user->created_at ? $user->created_at->format('M Y') : 'N/A' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Right: Dynamic Brand Logo (Platform or Client) --}}
                <div class="jt-brand-pill rounded-2xl px-4 py-3 flex items-center gap-3.5 self-start lg:self-auto shrink-0">
                    <div class="jt-logo-frame flex items-center justify-center bg-white">
                        @if($pBrandLogo !== '')
                            <img src="{{ str_starts_with($pBrandLogo, 'http') ? $pBrandLogo : asset($pBrandLogo) }}"
                                 alt="{{ $pBrandFull }} Logo"
                                 class="w-full h-full object-cover"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <span style="display:none;" class="w-full h-full items-center justify-center text-[#E11D2E] font-black text-base">{{ $pBrandInitial }}</span>
                        @else
                            <span class="text-[#E11D2E] font-black text-base">{{ $pBrandInitial }}</span>
                        @endif
                    </div>
                    <div>
                        <div class="font-black text-sm sm:text-base leading-none tracking-tight text-white">
                            {{ $pBrandFull }}
                        </div>
                        <div class="text-[10px] font-bold uppercase tracking-[0.18em] mt-1.5" style="color: #bfdbfe;">
                            {{ $panelLabel }}
                        </div>
                        <div class="text-[10px] font-semibold mt-0.5" style="color: #6ee7b7;">
                            {{ $pBrandTagline }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═════════════ 2-COLUMN PROFILE WORKSPACE ═════════════ --}}
        <div class="jt-profile-grid">

            {{-- LEFT COLUMN: Profile Details & Password Forms --}}
            <div class="space-y-5">
                {{-- Profile Information Card --}}
                <div class="jt-profile-card">
                    <div class="h-1 bg-[#0A2540]"></div>
                    <div class="p-5 sm:p-7">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                {{-- Update Password Card --}}
                <div class="jt-profile-card">
                    <div class="h-1 bg-[#00A651]"></div>
                    <div class="p-5 sm:p-7">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>

                {{-- Offline Device PIN Card (Phase 4) --}}
                <div class="jt-profile-card">
                    <div class="h-1 bg-[#B45309]"></div>
                    <div class="p-5 sm:p-7">
                        @include('profile.partials.offline-pin-form')
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN: Account Summary & Danger Zone --}}
            <div class="space-y-5">
                {{-- Account Snapshot Card --}}
                <div class="jt-profile-card">
                    <div class="h-1 bg-[#E11D2E]"></div>
                    <div class="p-5 sm:p-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-xl bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-black text-[#0A2540] tracking-tight" style="color: #0A2540;">Account Overview</h3>
                                <p class="text-xs text-slate-500">Identity &amp; workspace access details</p>
                            </div>
                        </div>

                        <div class="text-sm">
                            <div class="jt-info-row">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Account ID</span>
                                <span class="font-black text-[#0A2540]">#{{ str_pad((string) $user->id, 4, '0', STR_PAD_LEFT) }}</span>
                            </div>
                            <div class="jt-info-row">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Primary Role</span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-black bg-red-50 text-[#E11D2E] border border-red-200">
                                    {{ $primaryRole }}
                                </span>
                            </div>
                            <div class="jt-info-row">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Workspace</span>
                                <span class="font-bold text-[#0A2540]">{{ $panelLabel }}</span>
                            </div>
                            <div class="jt-info-row">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Email Status</span>
                                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Pending Verification
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-50 text-[#00A651] border border-green-200">
                                        ✓ Verified
                                    </span>
                                @endif
                            </div>
                            <div class="jt-info-row">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Joined On</span>
                                <span class="font-semibold text-slate-600">{{ $user->created_at ? $user->created_at->format('d M Y') : 'N/A' }}</span>
                            </div>
                            <div class="jt-info-row">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Last Updated</span>
                                <span class="font-semibold text-slate-600">{{ $user->updated_at ? $user->updated_at->format('d M Y, h:i A') : 'N/A' }}</span>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center gap-2.5">
                            <a href="{{ $dashRoute }}"
                               class="flex-1 text-center px-3 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#0A2540] text-xs font-extrabold transition">
                                Open Dashboard
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="flex-1">
                                @csrf
                                <button type="submit"
                                        class="w-full px-3 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-[#E11D2E] text-xs font-extrabold border border-red-200 transition">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Danger Zone Card --}}
                <div class="jt-danger-card">
                    <div class="h-1 bg-[#E11D2E]"></div>
                    <div class="p-5 sm:p-6">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
