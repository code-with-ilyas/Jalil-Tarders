<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

@php
    $brandName     = trim((string) ($settings['brand_name'] ?? 'Jalil'));
    $brandAccent   = trim((string) (array_key_exists('brand_accent', $settings) ? $settings['brand_accent'] : 'Traders'));
    $brandTagline  = trim((string) ($settings['brand_tagline'] ?? 'Wholesale & Retail ERP'));
    $brandLogo     = trim((string) ($settings['brand_logo'] ?? ''));
    $brandFullName = trim($brandName . ($brandAccent !== '' ? ' ' . $brandAccent : ''));
    $brandInitials = strtoupper(substr($brandName ?: 'B', 0, 1) . substr($brandAccent !== '' ? $brandAccent : (strlen($brandName) > 1 ? substr($brandName, 1, 1) : 'R'), 0, 1));
    $logoUrl       = $brandLogo !== '' ? (str_starts_with($brandLogo, 'http') ? $brandLogo : asset($brandLogo)) : null;
    $homeFavicon   = !empty($settings['brand_favicon']) ? $settings['brand_favicon'] : 'images/favicon.png';

    $tPrimary      = $theme['primary'] ?? '#0A2540';
    $tAccent       = $theme['accent'] ?? '#E11D2E';
    $tHighlight    = $theme['highlight'] ?? '#00A651';
    $tBg           = $theme['bg'] ?? '#F1F5F9';
    $tHeroFrom     = $theme['hero_from'] ?? '#061729';
    $tHeroTo       = $theme['hero_to'] ?? '#0d3b46';

    $heroImgVal    = trim((string) ($settings['hero_image'] ?? ''));
    $heroImgUrl    = ($heroImgVal !== '' && $heroImgVal !== 'images/hero-erp.svg')
        ? asset($heroImgVal)
        : asset('images/saas-hero.jpg');

    $saasShowcaseFallback = [
        1 => 'images/saas-operations.jpg',
        2 => 'images/saas-themes.jpg',
        3 => 'images/saas-hero.jpg',
    ];
    $defaultSvgSet = [
        'images/showcase-warehouse.svg',
        'images/showcase-dispatch.svg',
        'images/showcase-ledger.svg',
    ];
@endphp

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $brandFullName }} — {{ $brandTagline }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ route('favicon.circle') }}">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ route('favicon.circle') }}">
    <link rel="apple-touch-icon" href="{{ asset($homeFavicon) }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --sa-primary: {{ $tPrimary }};
            --sa-primary-deep: {{ $tHeroFrom }};
            --sa-hero-to: {{ $tHeroTo }};
            --sa-accent: {{ $tAccent }};
            --sa-highlight: {{ $tHighlight }};
            --sa-bg: {{ $tBg }};
        }

        body {
            font-family: 'Figtree', ui-sans-serif, system-ui, -apple-system, sans-serif;
            background: var(--sa-bg);
            color: var(--sa-primary);
        }

        .sa-nav {
            background: color-mix(in srgb, var(--sa-primary) 95%, transparent);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 2px solid var(--sa-highlight);
        }

        .sa-hero {
            background:
                radial-gradient(circle at 16% 20%, color-mix(in srgb, var(--sa-accent) 26%, transparent), transparent 44%),
                radial-gradient(circle at 86% 22%, color-mix(in srgb, var(--sa-highlight) 24%, transparent), transparent 42%),
                linear-gradient(135deg, var(--sa-primary-deep) 0%, var(--sa-primary) 54%, var(--sa-hero-to) 100%);
        }

        .sa-glass {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(16px);
        }

        .sa-btn-accent {
            background: var(--sa-accent);
            color: #ffffff;
            transition: all 0.2s ease;
        }
        .sa-btn-accent:hover {
            background: color-mix(in srgb, var(--sa-accent) 84%, #000000);
            transform: translateY(-1px);
        }

        .sa-btn-highlight {
            background: var(--sa-highlight);
            color: #ffffff;
            transition: all 0.2s ease;
        }
        .sa-btn-highlight:hover {
            background: color-mix(in srgb, var(--sa-highlight) 84%, #000000);
            transform: translateY(-1px);
        }

        .sa-text-accent { color: var(--sa-accent); }
        .sa-text-highlight { color: var(--sa-highlight); }
        .sa-text-primary { color: var(--sa-primary); }
        .sa-bg-primary { background: var(--sa-primary); }
        .sa-border-highlight { border-color: var(--sa-highlight); }
        .sa-border-accent { border-color: var(--sa-accent); }

        .sa-card {
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }
        .sa-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 22px 38px -14px rgba(10, 37, 64, 0.16);
        }

        #mobile-menu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.32s cubic-bezier(0.4, 0, 0.2, 1);
        }
        #mobile-menu.open { max-height: 520px; }
    </style>
</head>

<body class="antialiased overflow-x-hidden">

    {{-- ================= STICKY NAVIGATION ================= --}}
    <header class="sa-nav sticky top-0 z-50 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16 sm:h-20 gap-4">

                {{-- Brand Logo --}}
                <a href="{{ $brandTenant ? url('/?client=' . $brandTenant->slug) : url('/') }}" class="flex items-center gap-3 group shrink-0 min-w-0">
                    <div class="relative w-10 h-10 sm:w-11 sm:h-11 rounded-xl overflow-hidden ring-2 ring-white/30 group-hover:ring-white transition-all duration-300 shadow-md shrink-0 bg-white flex items-center justify-center">
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}"
                                 alt="{{ $brandFullName }}"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <span style="display:none;" class="w-full h-full items-center justify-center sa-text-accent font-black text-sm">{{ $brandInitials }}</span>
                        @else
                            <span class="sa-text-accent font-black text-sm">{{ $brandInitials }}</span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="font-black text-base sm:text-lg leading-none tracking-tight text-white truncate">
                            {{ $brandName }}@if($brandAccent !== '') <span class="sa-text-accent">{{ $brandAccent }}</span>@endif
                        </div>
                        <div class="text-[9px] sm:text-[10px] font-bold tracking-[0.18em] uppercase mt-1 truncate" style="color: #6ee7b7;">
                            {{ $brandTagline }}
                        </div>
                    </div>
                </a>

                {{-- Desktop Nav + Auto Custom Sections --}}
                <nav class="hidden lg:flex items-center gap-6 overflow-x-auto">
                    <a href="#showcase" class="text-slate-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">Showcase</a>
                    <a href="#features" class="text-slate-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">Modules</a>
                    <a href="#plans" class="text-slate-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">Plans</a>
                    @foreach($customSections as $cs)
                        @if(!empty($cs['nav_label']) && !empty($cs['slug']))
                            <a href="#{{ $cs['slug'] }}" class="text-slate-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">
                                {{ $cs['nav_label'] }}
                            </a>
                        @endif
                    @endforeach
                    <a href="#contact" class="text-slate-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">Contact</a>
                </nav>

                {{-- Right Actions --}}
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    @auth
                        <a href="{{ $dashboardUrl }}"
                           class="sa-btn-highlight inline-flex items-center gap-2 px-4 sm:px-5 py-2 sm:py-2.5 rounded-xl font-black text-xs sm:text-sm shadow-lg">
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="hidden sm:inline-block">
                            @csrf
                            <button type="submit"
                                    class="sa-btn-accent inline-flex items-center gap-1.5 px-4 py-2 sm:py-2.5 rounded-xl font-black text-xs sm:text-sm shadow-lg">
                                Sign Out
                            </button>
                        </form>
                    @else
                        @php $loginHref = $brandTenant ? route('login', ['client' => $brandTenant->slug]) : route('login'); @endphp
                        <a href="{{ $loginHref }}"
                           class="sa-btn-accent inline-flex items-center gap-2 px-4 sm:px-5 py-2 sm:py-2.5 rounded-xl font-black text-xs sm:text-sm shadow-lg">
                            Portal Login
                        </a>
                    @endauth

                    <button type="button" onclick="toggleMobileMenu()" class="lg:hidden p-2 rounded-xl bg-white/10 text-white hover:bg-white/20 transition" aria-label="Toggle Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Mobile Nav Drawer --}}
            <div id="mobile-menu" class="lg:hidden border-t border-white/15">
                <div class="py-3 space-y-1.5">
                    <a href="#showcase" onclick="toggleMobileMenu()" class="block px-3 py-2 rounded-lg text-sm font-semibold text-white/90 hover:bg-white/10">Showcase</a>
                    <a href="#features" onclick="toggleMobileMenu()" class="block px-3 py-2 rounded-lg text-sm font-semibold text-white/90 hover:bg-white/10">Modules</a>
                    <a href="#plans" onclick="toggleMobileMenu()" class="block px-3 py-2 rounded-lg text-sm font-semibold text-white/90 hover:bg-white/10">Plans</a>
                    @foreach($customSections as $cs)
                        @if(!empty($cs['nav_label']) && !empty($cs['slug']))
                            <a href="#{{ $cs['slug'] }}" onclick="toggleMobileMenu()" class="block px-3 py-2 rounded-lg text-sm font-semibold text-white/90 hover:bg-white/10">{{ $cs['nav_label'] }}</a>
                        @endif
                    @endforeach
                    <a href="#contact" onclick="toggleMobileMenu()" class="block px-3 py-2 rounded-lg text-sm font-semibold text-white/90 hover:bg-white/10">Contact</a>
                    @auth
                        <form method="POST" action="{{ route('logout') }}" class="pt-1">
                            @csrf
                            <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-sm font-black text-rose-300 hover:bg-white/10">Sign Out</button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    {{-- ================= HERO COMMAND SECTION ================= --}}
    <section class="sa-hero text-white relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 lg:py-24">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">

                <div class="lg:col-span-7 space-y-6">
                    @if(!empty($settings['hero_badge']))
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full sa-glass text-xs font-extrabold tracking-wide text-emerald-300">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            {{ $settings['hero_badge'] }}
                        </div>
                    @endif

                    <h1 class="text-3xl sm:text-5xl lg:text-[52px] font-black leading-[1.09] tracking-tight text-white">
                        {{ $settings['hero_headline'] ?? 'Complete Control Over Your Wholesale & Retail Operations' }}
                    </h1>

                    <p class="text-slate-300 text-base sm:text-lg leading-relaxed max-w-2xl">
                        {{ $settings['hero_subtitle'] ?? 'Centralized management platform — multi-warehouse inventory, vehicle dispatch aur driver mobile POS se le kar customer baqaya ledger, supplier purchases aur financial reports tak sab kuch real-time control mein.' }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        @auth
                            <a href="{{ $dashboardUrl }}"
                               class="sa-btn-highlight inline-flex items-center gap-2 px-6 py-3.5 rounded-xl font-black text-sm sm:text-base shadow-xl">
                                Open Dashboard
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>
                            @if(auth()->user()->isSuperAdmin())
                                <a href="{{ route('admin.settings.index') }}"
                                   class="inline-flex items-center gap-2 sa-glass hover:bg-white/15 text-white px-6 py-3.5 rounded-xl font-bold text-sm sm:text-base transition">
                                    Customize Home &amp; Themes
                                </a>
                            @endif
                        @else
                            @php $loginHref = $brandTenant ? route('login', ['client' => $brandTenant->slug]) : route('login'); @endphp
                            <a href="{{ $loginHref }}"
                               class="sa-btn-accent inline-flex items-center gap-2 px-6 py-3.5 rounded-xl font-black text-sm sm:text-base shadow-xl">
                                Sign In to Portal
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>
                            <a href="#features"
                               class="inline-flex items-center gap-2 sa-glass hover:bg-white/15 text-white px-6 py-3.5 rounded-xl font-bold text-sm sm:text-base transition">
                                Explore Capabilities
                            </a>
                        @endauth
                    </div>

                    {{-- 3 Quick Stat Highlights --}}
                    <div class="grid grid-cols-3 gap-3 sm:gap-5 pt-4 border-t border-white/15 max-w-xl">
                        @for($i = 1; $i <= 3; $i++)
                            @php
                                $sv = $settings["hero_stat_{$i}_value"] ?? '';
                                $sl = $settings["hero_stat_{$i}_label"] ?? '';
                            @endphp
                            @if($sv !== '' || $sl !== '')
                                <div>
                                    <div class="text-base sm:text-xl font-black text-white">{{ $sv }}</div>
                                    <div class="text-[11px] font-bold text-slate-300 mt-0.5">{{ $sl }}</div>
                                </div>
                            @endif
                        @endfor
                    </div>
                </div>

                {{-- RIGHT HERO COMMAND CARD / CUSTOM HERO PHOTO --}}
                <div class="lg:col-span-5 space-y-4">
                    @if($heroImgUrl)
                        <div class="sa-glass rounded-3xl p-3 sm:p-4 shadow-2xl">
                            <div class="rounded-2xl overflow-hidden bg-white/5 border border-white/10">
                                <img src="{{ $heroImgUrl }}" alt="{{ $brandFullName }}" class="w-full h-auto object-cover">
                            </div>
                            @if(!empty($settings['hero_float_1_title']) || !empty($settings['hero_float_2_title']))
                                <div class="grid grid-cols-2 gap-3 mt-3">
                                    <div class="rounded-xl bg-white/10 border border-white/10 p-3">
                                        <div class="text-xs font-black text-white">{{ $settings['hero_float_1_title'] ?? '' }}</div>
                                        <div class="text-[11px] text-emerald-300 font-semibold mt-0.5">{{ $settings['hero_float_1_sub'] ?? '' }}</div>
                                    </div>
                                    <div class="rounded-xl bg-white/10 border border-white/10 p-3">
                                        <div class="text-xs font-black text-white">{{ $settings['hero_float_2_title'] ?? '' }}</div>
                                        <div class="text-[11px] text-slate-300 font-semibold mt-0.5">{{ $settings['hero_float_2_sub'] ?? '' }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if(!empty($liveMetrics))
                        <div class="sa-glass rounded-3xl p-5 shadow-2xl space-y-3.5">
                            <div class="flex items-center justify-between border-b border-white/15 pb-3">
                                <div>
                                    <div class="text-[10px] font-black uppercase tracking-widest text-emerald-300">Live Platform Snapshot</div>
                                    <div class="text-base font-black text-white mt-0.5">{{ $brandFullName }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-[10px] font-black">
                                    ● ACTIVE
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach($liveMetrics as $lm)
                                    <div class="rounded-2xl bg-white/10 border border-white/10 p-3.5">
                                        <div class="text-[10px] font-black uppercase tracking-wider text-slate-300">{{ $lm['label'] }}</div>
                                        <div class="text-xl font-black text-white mt-1 tabular-nums">{{ $lm['value'] }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @elseif(!$heroImgUrl)
                        <div class="sa-glass rounded-3xl p-6 shadow-2xl space-y-4">
                            <div class="flex items-center justify-between border-b border-white/15 pb-3">
                                <div class="text-sm font-black text-white">{{ $settings['preview_title'] ?? 'Operations Command & Live Metrics' }}</div>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-[10px] font-black">LIVE ERP</span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-white/10 border border-white/10 p-4">
                                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-300">Active Clients</div>
                                    <div class="text-2xl font-black text-white mt-1 tabular-nums">{{ number_format($platformStats['active_clients'] ?? 0) }}</div>
                                </div>
                                <div class="rounded-2xl bg-white/10 border border-white/10 p-4">
                                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-300">Total Branches</div>
                                    <div class="text-2xl font-black text-emerald-300 mt-1 tabular-nums">{{ number_format($platformStats['total_branches'] ?? 0) }}</div>
                                </div>
                            </div>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                {{ $settings['preview_subtitle'] ?? 'Supplier purchase se market recovery tak har step completely tracked aur audit-ready.' }}
                            </p>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </section>

    {{-- ================= 3 SHOWCASE PHOTO CARDS ================= --}}
    <section id="showcase" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl mb-12">
                <div class="text-xs font-black uppercase tracking-widest sa-text-highlight">
                    {{ $settings['preview_badge'] ?? 'Real-Time ERP Suite' }}
                </div>
                <h2 class="text-2xl sm:text-4xl font-black sa-text-primary tracking-tight mt-1.5">
                    {{ $settings['preview_title'] ?? 'Operations Command & Live Metrics' }}
                </h2>
                <p class="text-slate-600 text-sm sm:text-base mt-2 leading-relaxed">
                    {{ $settings['preview_subtitle'] ?? 'Supplier purchase se market recovery tak har step completely tracked aur audit-ready.' }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @for($c = 1; $c <= 3; $c++)
                    @php
                        $cImgRaw = trim((string) ($settings["showcase_{$c}_image"] ?? ''));
                        $cImg    = ($cImgRaw === '' || in_array($cImgRaw, $defaultSvgSet, true))
                            ? $saasShowcaseFallback[$c]
                            : $cImgRaw;
                        $cBadge = trim((string) ($settings["showcase_{$c}_badge"] ?? ''));
                        $cTitle = trim((string) ($settings["showcase_{$c}_title"] ?? ''));
                        $cDesc  = trim((string) ($settings["showcase_{$c}_desc"] ?? ''));
                    @endphp
                    <div class="sa-card rounded-2xl bg-slate-50 border border-slate-200 overflow-hidden shadow-sm flex flex-col">
                        <div class="h-52 bg-slate-900/5 border-b border-slate-200 overflow-hidden">
                            <img src="{{ asset($cImg) }}" alt="{{ $cTitle }}" class="w-full h-full object-cover">
                        </div>
                        <div class="p-6 flex-1 flex flex-col">
                            @if($cBadge !== '')
                                <span class="self-start px-2.5 py-1 rounded-full bg-white border border-slate-200 text-[10px] font-black uppercase tracking-wider sa-text-highlight mb-3">
                                    {{ $cBadge }}
                                </span>
                            @endif
                            <h3 class="font-black text-lg sa-text-primary">{{ $cTitle }}</h3>
                            <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $cDesc }}</p>
                        </div>
                    </div>
                @endfor
            </div>

            {{-- White-Label SaaS Platform Visual Spotlight --}}
            <div class="mt-12 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center rounded-3xl bg-slate-50 border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="lg:col-span-6 space-y-4">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white border border-slate-200 text-[11px] font-black uppercase tracking-wider sa-text-accent">
                        White-Label Theme Studio
                    </span>
                    <h3 class="text-2xl sm:text-3xl font-black sa-text-primary tracking-tight">
                        Dedicated Brand Theme &amp; Home Layout for Every Client
                    </h3>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                        Har client ko apna alag Home Page Template, Sidebar Gradient, Logo, Favicon, aur Software-Wide Contact Sync milta hai — bina kisi dusre client ke data ya design ko affect kiye.
                    </p>
                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div class="rounded-xl bg-white border border-slate-200 p-3.5">
                            <div class="text-xs font-black sa-text-highlight">Multi-Tenant Scope</div>
                            <div class="text-xs text-slate-600 mt-1">Isolated branches, stock &amp; ledgers per client</div>
                        </div>
                        <div class="rounded-xl bg-white border border-slate-200 p-3.5">
                            <div class="text-xs font-black sa-text-accent">Instant Color Engine</div>
                            <div class="text-xs text-slate-600 mt-1">Live sidebar, login, header &amp; print theme control</div>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-6">
                    <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-lg bg-white">
                        <img src="{{ asset('images/saas-themes.jpg') }}" alt="White-Label Client Theme Studio" class="w-full h-auto object-cover">
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= 6 CORE ERP MODULES ================= --}}
    <section id="features" class="py-16 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <div class="text-xs font-black uppercase tracking-widest sa-text-accent">
                    {{ $settings['modules_badge'] ?? 'Core Capabilities' }}
                </div>
                <h2 class="text-2xl sm:text-4xl font-black sa-text-primary tracking-tight mt-1.5">
                    {{ $settings['modules_title'] ?? 'Built for Every Stage of Distribution & Sales' }}
                </h2>
                <p class="text-slate-600 text-sm sm:text-base mt-2">
                    {{ $settings['modules_subtitle'] ?? 'Warehouse storage se lekar driver van delivery, customer credit recovery aur profit analysis tak.' }}
                </p>
            </div>

            @php
                $modulesList = [
                    ['key' => 'POS & Billing',        'desc' => 'Rapid counter billing, 80mm thermal & A4 invoice print, instant stock deduction, and return handling.'],
                    ['key' => 'Warehouse & Stock',    'desc' => 'Multi-warehouse rack locations, opening stock balances, adjustments, and monthly stock valuation reports.'],
                    ['key' => 'Fleet & Van Sales',    'desc' => 'Assign daily stock loads to delivery vehicles, run mobile Driver POS, and reconcile end-of-day returns.'],
                    ['key' => 'Urdu Khata & Baqaya',  'desc' => 'Real-time customer credit ledger, partial recovery receipts, PNG Khata slips, and WhatsApp Urdu SMS.'],
                    ['key' => 'Suppliers & Expenses', 'desc' => 'Vendor purchase bills, supplier payable ledgers, branch expenses, and net profit margin tracking.'],
                    ['key' => 'Team & Permissions',   'desc' => 'Role-based control for Admin, Warehouse Manager, Shopkeeper, and Driver with branch-level isolation.'],
                ];
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($modulesList as $idx => $mod)
                    <div class="sa-card bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs font-black sa-text-primary">
                                Module 0{{ $idx + 1 }}
                            </span>
                            <span class="w-2.5 h-2.5 rounded-full {{ $idx % 2 === 0 ? 'sa-border-highlight' : 'sa-border-accent' }}"
                                  style="background: {{ $idx % 2 === 0 ? $tHighlight : $tAccent }};"></span>
                        </div>
                        <h3 class="font-black text-base sa-text-primary">{{ $mod['key'] }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">{{ $mod['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SINGLE VS MULTI-BRANCH PLANS ================= --}}
    <section id="plans" class="py-16 sm:py-20 bg-white border-y border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <div class="text-xs font-black uppercase tracking-widest sa-text-highlight">
                    {{ $settings['plans_badge'] ?? 'Flexible Access Modes' }}
                </div>
                <h2 class="text-2xl sm:text-3xl font-black sa-text-primary tracking-tight mt-1.5">
                    {{ $settings['plans_title'] ?? 'Single-Branch & Multi-Branch Deployment' }}
                </h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 max-w-5xl mx-auto">
                <div class="sa-card bg-slate-50 rounded-3xl border border-slate-200 p-7 sm:p-8 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-xs font-black uppercase sa-text-primary">Single Branch</span>
                        <span class="text-sm font-black sa-text-highlight">{{ $settings['plan_single_price'] ?? 'Standard' }}</span>
                    </div>
                    <h3 class="text-2xl font-black sa-text-primary mt-4">{{ $settings['plan_single_title'] ?? 'Single Branch Plan' }}</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                        {{ $settings['plan_single_desc'] ?? 'Dedicated 1 branch / warehouse setup with full POS, Khata, Inventory & Reports.' }}
                    </p>
                    <ul class="mt-5 space-y-2 text-xs sm:text-sm font-semibold text-slate-700">
                        <li>✓ Dedicated Single Station &amp; Warehouse Setup</li>
                        <li>✓ Full POS, Urdu Khata &amp; 80mm / A4 Receipts</li>
                        <li>✓ Custom Client Brand Logo, Favicon &amp; Theme Colors</li>
                    </ul>
                </div>

                <div class="sa-card sa-bg-primary text-white rounded-3xl p-7 sm:p-8 shadow-xl relative overflow-hidden">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-black uppercase text-emerald-300">Enterprise SaaS</span>
                        <span class="text-sm font-black text-amber-300">{{ $settings['plan_multi_price'] ?? 'Scalable' }}</span>
                    </div>
                    <h3 class="text-2xl font-black text-white mt-4">{{ $settings['plan_multi_title'] ?? 'Multi-Branch Enterprise' }}</h3>
                    <p class="text-sm text-slate-300 mt-2 leading-relaxed">
                        {{ $settings['plan_multi_desc'] ?? 'Unlimited or N branches, central oversight, fleet distribution & white-label CMS.' }}
                    </p>
                    <ul class="mt-5 space-y-2 text-xs sm:text-sm font-semibold text-slate-200">
                        <li>✓ Configurable Branch Limit (N or Unlimited Branches)</li>
                        <li>✓ Per-Branch Module Permissions &amp; Consolidated Reports</li>
                        <li>✓ Dedicated Home Page Template + App-Wide Theme Studio</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= UNLIMITED DYNAMIC CUSTOM SECTIONS ================= --}}
    @foreach($customSections as $cs)
        @if(!empty($cs['title']) || !empty($cs['description']) || !empty($cs['images']))
            <section id="{{ $cs['slug'] ?? ('custom-' . $loop->index) }}" class="py-16 sm:py-20 border-b border-slate-200">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="{{ !empty($cs['images']) ? 'lg:col-span-6' : 'lg:col-span-12' }} space-y-4">
                            @if(!empty($cs['badge']))
                                <div class="text-xs font-black uppercase tracking-widest sa-text-highlight">{{ $cs['badge'] }}</div>
                            @endif
                            @if(!empty($cs['title']))
                                <h2 class="text-2xl sm:text-3xl font-black sa-text-primary tracking-tight">{{ $cs['title'] }}</h2>
                            @endif
                            @if(!empty($cs['description']))
                                <div class="text-sm sm:text-base text-slate-600 leading-relaxed space-y-2">{!! nl2br(e($cs['description'])) !!}</div>
                            @endif
                            @if(!empty($cs['cta_text']) && !empty($cs['cta_url']))
                                <div class="pt-2">
                                    <a href="{{ $cs['cta_url'] }}" class="sa-btn-accent inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-black text-xs sm:text-sm shadow">
                                        {{ $cs['cta_text'] }}
                                    </a>
                                </div>
                            @endif
                        </div>

                        @if(!empty($cs['images']))
                            <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($cs['images'] as $img)
                                    <div class="rounded-2xl overflow-hidden border border-slate-200 bg-white shadow-sm">
                                        <img src="{{ asset($img) }}" alt="{{ $cs['title'] ?? 'Showcase' }}" class="w-full h-52 object-cover">
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    @endforeach

    {{-- ================= CONTACT & FOOTER ================= --}}
    <footer id="contact" class="sa-bg-primary text-white border-t-4 sa-border-highlight">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
                <div>
                    <div class="font-black text-xl text-white">
                        {{ $settings['footer_title'] ?? $brandFullName }}
                    </div>
                    <p class="text-xs sm:text-sm text-slate-300 mt-2 leading-relaxed">
                        {{ $settings['footer_description'] ?? 'Unified distribution, inventory, vehicle dispatch, POS billing aur customer khata management system — built for speed and financial clarity.' }}
                    </p>
                </div>

                <div class="space-y-1.5 text-xs sm:text-sm">
                    <div class="text-[11px] font-black uppercase tracking-wider text-emerald-300 mb-2">Support &amp; Contact</div>
                    @if(!empty($settings['support_email']))
                        <div class="text-slate-200">Email: <span class="font-bold text-white">{{ $settings['support_email'] }}</span></div>
                    @endif
                    @if(!empty($settings['support_phone']))
                        <div class="text-slate-200">Phone: <span class="font-bold text-white">{{ $settings['support_phone'] }}</span></div>
                    @endif
                    @if(!empty($settings['support_address']))
                        <div class="text-slate-200">Location: <span class="font-bold text-white">{{ $settings['support_address'] }}</span></div>
                    @endif
                </div>

                <div class="flex flex-col sm:flex-row md:flex-col gap-2.5 md:items-end">
                    @auth
                        <a href="{{ $dashboardUrl }}" class="sa-btn-highlight inline-flex items-center justify-center px-5 py-2.5 rounded-xl text-xs font-black shadow">
                            Go to Dashboard
                        </a>
                    @else
                        @php $loginHref = $brandTenant ? route('login', ['client' => $brandTenant->slug]) : route('login'); @endphp
                        <a href="{{ $loginHref }}" class="sa-btn-accent inline-flex items-center justify-center px-5 py-2.5 rounded-xl text-xs font-black shadow">
                            Portal Login
                        </a>
                    @endauth
                </div>
            </div>

            <div class="border-t border-white/15 mt-8 pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
                <span>© {{ now()->year }} {{ $brandFullName }}. All rights reserved.</span>
                <span>{{ $brandTagline }}</span>
            </div>
        </div>
    </footer>

    <script>
        function toggleMobileMenu() {
            const el = document.getElementById('mobile-menu');
            if (el) el.classList.toggle('open');
        }
    </script>
    <x-security-guard />
</body>
</html>
