<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    $guestTenant = null;
    if (request()->filled('client') && \Illuminate\Support\Facades\Schema::hasTable('tenants')) {
        $guestTenant = \App\Models\Tenant::where('slug', trim((string) request()->query('client')))->first();
    }
    $guestSettings = \App\Models\SiteSetting::getForTenant($guestTenant?->id);
    $gBrandName    = trim((string) ($guestSettings['brand_name'] ?? 'Jalil'));
    $gBrandAccent  = trim((string) (array_key_exists('brand_accent', $guestSettings) ? $guestSettings['brand_accent'] : 'Traders'));
    $gBrandTagline = trim((string) ($guestSettings['brand_tagline'] ?? 'Wholesale & Retail ERP'));
    $gBrandLogo    = trim((string) ($guestSettings['brand_logo'] ?? ''));
    $gFavicon      = !empty($guestSettings['brand_favicon']) ? $guestSettings['brand_favicon'] : 'images/favicon.png';
    $gBrandFull    = trim($gBrandName . ($gBrandAccent !== '' ? ' ' . $gBrandAccent : ''));
    $gInitials     = strtoupper(substr($gBrandName ?: 'B', 0, 1) . substr($gBrandAccent !== '' ? $gBrandAccent : (strlen($gBrandName) > 1 ? substr($gBrandName, 1, 1) : 'R'), 0, 1));
    $gLogoUrl      = $gBrandLogo !== '' ? (str_starts_with($gBrandLogo, 'http') ? $gBrandLogo : asset($gBrandLogo)) : null;
    $gHomeUrl      = $guestTenant ? url('/?client=' . $guestTenant->slug) : url('/');
    $guestTheme    = \App\Models\SiteSetting::getThemeForTenant($guestTenant?->id);
@endphp

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $gBrandFull }} — Portal Login</title>

    {{-- FAVICON --}}
    <link rel="icon" type="image/svg+xml" href="{{ route('favicon.circle') }}">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ route('favicon.circle') }}">
    <link rel="apple-touch-icon" href="{{ asset($gFavicon) }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --theme-primary: {{ $guestTheme['primary'] }};
            --theme-accent: {{ $guestTheme['accent'] }};
            --theme-highlight: {{ $guestTheme['highlight'] }};
            --theme-hero-from: {{ $guestTheme['hero_from'] }};
            --theme-hero-to: {{ $guestTheme['hero_to'] }};
        }

        body {
            font-family: 'Figtree', ui-sans-serif, system-ui, -apple-system, sans-serif;
            background: var(--theme-hero-from);
            color: var(--theme-primary);
        }

        @media (min-width: 1024px) {
            html, body {
                height: 100%;
                overflow: hidden;
            }
            .jt-guest-wrap {
                height: 100vh;
                overflow: hidden;
            }
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .animated-bg {
            background: linear-gradient(135deg, var(--theme-hero-from) 0%, var(--theme-primary) 50%, var(--theme-hero-to) 100%);
            background-size: 200% 200%;
            animation: gradientShift 16s ease infinite;
        }

        .jt-guest-header {
            background: color-mix(in srgb, var(--theme-hero-from) 76%, transparent);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1.5px solid rgba(255, 255, 255, 0.12);
        }

        .jt-login-input:focus {
            border-color: var(--theme-accent) !important;
            box-shadow: 0 0 0 4px color-mix(in srgb, var(--theme-accent) 16%, transparent) !important;
        }

        @if(strtoupper($guestTheme['accent']) !== '#E11D2E')
            .bg-\[\#E11D2E\] { background-color: var(--theme-accent) !important; }
            .hover\:bg-\[\#B80A1A\]:hover { background-color: color-mix(in srgb, var(--theme-accent) 84%, #000) !important; }
            .text-\[\#E11D2E\] { color: var(--theme-accent) !important; }
        @endif
        @if(strtoupper($guestTheme['primary']) !== '#0A2540')
            .text-\[\#0A2540\] { color: var(--theme-primary) !important; }
        @endif
        @if(strtoupper($guestTheme['highlight']) !== '#00A651')
            .bg-\[\#00A651\] { background-color: var(--theme-highlight) !important; }
            .text-\[\#00A651\] { color: var(--theme-highlight) !important; }
        @endif

        .jt-logo-badge {
            width: 2.85rem;
            height: 2.85rem;
            border-radius: 0.85rem;
            background: #3a3a3a;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.30);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.30);
            flex-shrink: 0;
            transition: transform 0.3s ease, border-color 0.3s ease;
        }

        .group:hover .jt-logo-badge {
            border-color: #E11D2E;
            transform: translateY(-1px);
        }

        .jt-auth-shell {
            width: 100%;
            max-width: 62rem;
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            align-items: center;
        }

        @media (min-width: 1024px) {
            .jt-auth-shell {
                grid-template-columns: minmax(0, 1.08fr) minmax(0, 0.92fr);
                gap: 2.5rem;
            }
        }

        .jt-brand-panel {
            display: none;
        }

        @media (min-width: 1024px) {
            .jt-brand-panel {
                display: block;
            }
        }

        .jt-feature-tile {
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.13);
            border-radius: 0.95rem;
            padding: 0.7rem 0.95rem;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .glass-card {
            background: #ffffff;
            border-radius: 1.5rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 28px 60px -15px rgba(2, 10, 22, 0.65), 0 0 0 1px rgba(255, 255, 255, 0.08);
        }

        .jt-login-input {
            width: 100%;
            padding: 0.72rem 0.95rem 0.72rem 2.65rem;
            font-size: 0.92rem;
            color: #0A2540;
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
            border-radius: 0.8rem;
            font-weight: 600;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .jt-login-input:focus {
            background: #ffffff;
            border-color: #E11D2E;
            box-shadow: 0 0 0 4px rgba(225, 29, 46, 0.14);
        }

        .jt-login-input-pass {
            padding-right: 2.85rem;
        }
    </style>
</head>

<body class="font-sans antialiased">
    <div class="jt-guest-wrap min-h-screen w-full flex flex-col animated-bg relative overflow-x-hidden">

        {{-- Ambient Background Glows & Grid --}}
        <div class="absolute top-12 left-8 w-64 sm:w-96 h-64 sm:h-96 rounded-full blur-3xl pointer-events-none" style="background: rgba(225, 29, 46, 0.14);"></div>
        <div class="absolute bottom-12 right-8 w-64 sm:w-96 h-64 sm:h-96 rounded-full blur-3xl pointer-events-none" style="background: rgba(0, 166, 81, 0.12);"></div>
        <div class="absolute inset-0 opacity-[0.04] pointer-events-none" style="background-image: linear-gradient(#93c5fd 1px, transparent 1px), linear-gradient(90deg, #93c5fd 1px, transparent 1px); background-size: 56px 56px;"></div>

        {{-- ================= HEADER (Logo strictly in Header) ================= --}}
        <header class="relative z-20 w-full jt-guest-header shrink-0">
            <div class="max-w-7xl mx-auto px-4 sm:px-8 h-16 flex items-center justify-between gap-4">
                <a href="{{ $gHomeUrl }}" class="flex items-center gap-3 group min-w-0">
                    <div class="jt-logo-badge flex items-center justify-center">
                        @if($gLogoUrl)
                            <img src="{{ $gLogoUrl }}"
                                 alt="{{ $gBrandFull }}"
                                 class="w-full h-full object-cover"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <span style="display:none;" class="w-full h-full items-center justify-center bg-white text-[#E11D2E] font-black text-sm">{{ $gInitials }}</span>
                        @else
                            <span class="w-full h-full flex items-center justify-center bg-white text-[#E11D2E] font-black text-sm">{{ $gInitials }}</span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="font-black text-base sm:text-lg leading-none tracking-tight text-white truncate">
                            {{ $gBrandFull }}
                        </div>
                        <div class="text-[9px] sm:text-[10px] font-bold tracking-[0.18em] uppercase mt-1 truncate" style="color: #bfdbfe;">
                            {{ $gBrandTagline }}
                        </div>
                    </div>
                </a>

                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold"
                          style="background: rgba(0, 166, 81, 0.16); border: 1px solid rgba(52, 211, 153, 0.30); color: #6ee7b7;">
                        <span class="w-1.5 h-1.5 rounded-full" style="background: #34d399;"></span>
                        Secure Access
                    </span>

                    <a href="{{ $gHomeUrl }}"
                       class="inline-flex items-center gap-2 text-white font-bold text-xs sm:text-sm transition px-3.5 sm:px-4 py-2 rounded-xl border hover:bg-[#E11D2E] hover:border-[#E11D2E]"
                       style="background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.22);">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                        <span>Home Page</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- ================= MAIN PORTAL WORKSPACE ================= --}}
        <main class="relative z-10 flex-1 flex items-center justify-center px-4 sm:px-8 py-4">
            <div class="jt-auth-shell">

                {{-- Left Brand & Operations Overview (Desktop) --}}
                <div class="jt-brand-panel text-white space-y-4 pr-2">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold"
                         style="background: rgba(255, 255, 255, 0.10); border: 1px solid rgba(255, 255, 255, 0.18); color: #bfdbfe;">
                        <span class="w-2 h-2 rounded-full bg-[#00A651]"></span>
                        Enterprise Business Control
                    </div>

                    <div>
                        <h1 class="text-3xl xl:text-4xl font-black leading-tight tracking-tight text-white">
                            One Unified Portal for
                            <span class="text-[#E11D2E]">Sales, Stock &amp; Accounts</span>
                        </h1>
                        <p class="mt-3 text-sm leading-relaxed font-medium" style="color: #bfdbfe;">
                            Access real-time warehouse inventory, vehicle dispatch, driver POS, customer baqaya ledgers, and instant P&amp;L reports from any device.
                        </p>
                    </div>

                    <div class="space-y-3">
                        <div class="jt-feature-tile flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" style="background: rgba(225, 29, 46, 0.22); color: #fda4af;">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                            <div>
                                <div class="text-sm font-extrabold text-white">Live Financial &amp; Profit Intelligence</div>
                                <div class="text-xs mt-0.5" style="color: #93c5fd;">Track daily sales, net profit, expenses &amp; receivables cleanly.</div>
                            </div>
                        </div>

                        <div class="jt-feature-tile flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" style="background: rgba(0, 166, 81, 0.22); color: #6ee7b7;">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                </svg>
                            </div>
                            <div>
                                <div class="text-sm font-extrabold text-white">Warehouse, Driver &amp; Shop Sync</div>
                                <div class="text-xs mt-0.5" style="color: #93c5fd;">Role-based access automatically opens your assigned workspace.</div>
                            </div>
                        </div>

                        <div class="jt-feature-tile flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" style="background: rgba(59, 130, 246, 0.22); color: #93c5fd;">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                            <div>
                                <div class="text-sm font-extrabold text-white">Automated Daily Backups &amp; Audit Logs</div>
                                <div class="text-xs mt-0.5" style="color: #93c5fd;">Protected database snapshots with Urdu WhatsApp baqaya slips.</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right White Auth Card (No Logo inside Form) --}}
                <div class="w-full max-w-md mx-auto px-6 sm:px-8 py-5 sm:py-6 glass-card overflow-hidden relative">
                    <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-[#0A2540] via-[#E11D2E] to-[#00A651]"></div>
                    {{ $slot }}
                </div>

            </div>
        </main>

        {{-- ================= FOOTER ================= --}}
        <footer class="relative z-20 w-full px-4 sm:px-8 py-2.5 text-center border-t shrink-0" style="border-color: rgba(255,255,255,0.12);">
            <p class="text-[11px] sm:text-xs font-semibold tracking-wide" style="color: #bfdbfe;">
                © {{ date('Y') }} <span class="text-white font-black">{{ $gBrandName }} <span class="text-[#E11D2E]">{{ $gBrandAccent }}</span></span> · Management System. All rights reserved.
            </p>
        </footer>

    </div>
    <x-security-guard />
</body>

</html>
