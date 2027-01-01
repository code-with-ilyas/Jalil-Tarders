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

    @php
        $tPrimary   = $theme['primary'] ?? '#0A2540';
        $tAccent    = $theme['accent'] ?? '#E11D2E';
        $tHighlight = $theme['highlight'] ?? '#00A651';
        $tBg        = $theme['bg'] ?? '#F1F5F9';
        $tHeroFrom  = $theme['hero_from'] ?? '#061729';
        $tHeroTo    = $theme['hero_to'] ?? '#0d3b46';
    @endphp

    <style>
        :root {
            --theme-primary: {{ $tPrimary }};
            --theme-accent: {{ $tAccent }};
            --theme-highlight: {{ $tHighlight }};
            --theme-bg: {{ $tBg }};
            --theme-hero-from: {{ $tHeroFrom }};
            --theme-hero-to: {{ $tHeroTo }};
        }
        body {
            font-family: 'Figtree', ui-sans-serif, system-ui, -apple-system, sans-serif;
            background: var(--theme-bg);
            color: var(--theme-primary);
        }
        @keyframes floatSoft {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }
        .animate-float-soft { animation: floatSoft 6s ease-in-out infinite; }
        .nav-bar {
            background: color-mix(in srgb, var(--theme-primary) 97%, transparent);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 2px solid var(--theme-highlight);
        }
        .hero-bg {
            background: linear-gradient(135deg, var(--theme-hero-from) 0%, var(--theme-primary) 52%, var(--theme-hero-to) 100%);
        }
        @if(strtoupper($tPrimary) !== '#0A2540')
            .bg-\[\#0A2540\] { background-color: var(--theme-primary) !important; }
            .text-\[\#0A2540\] { color: var(--theme-primary) !important; }
        @endif
        @if(strtoupper($tAccent) !== '#E11D2E')
            .bg-\[\#E11D2E\] { background-color: var(--theme-accent) !important; }
            .text-\[\#E11D2E\] { color: var(--theme-accent) !important; }
        @endif
        @if(strtoupper($tHighlight) !== '#00A651')
            .bg-\[\#00A651\] { background-color: var(--theme-highlight) !important; }
            .text-\[\#00A651\] { color: var(--theme-highlight) !important; }
        @endif
        .glass-pill {
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.20);
            backdrop-filter: blur(10px);
        }
        .hero-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(16px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
        }
        .hero-mini-tile {
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .card-hover {
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 35px -10px rgba(10, 37, 64, 0.14);
        }
        #mobile-menu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.32s cubic-bezier(0.4, 0, 0.2, 1);
        }
        #mobile-menu.open { max-height: 520px; }
    </style>
</head>

<body class="bg-[#F1F5F9] text-gray-900 antialiased overflow-x-hidden">

    {{-- ================= HEADER ================= --}}
    <header class="nav-bar sticky top-0 z-50 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16 sm:h-20 gap-4">

                {{-- Brand Logo --}}
                <a href="{{ $brandTenant ? url('/?client=' . $brandTenant->slug) : url('/') }}" class="flex items-center gap-3 group shrink-0 min-w-0">
                    <div class="relative w-10 h-10 sm:w-11 sm:h-11 rounded-xl overflow-hidden ring-2 ring-white/30 group-hover:ring-[#00A651] transition-all duration-300 shadow-md shrink-0 bg-white flex items-center justify-center">
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}"
                                 alt="{{ $brandFullName }}"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <span style="display:none;" class="w-full h-full items-center justify-center text-[#E11D2E] font-black text-sm">{{ $brandInitials }}</span>
                        @else
                            <span class="text-[#E11D2E] font-black text-sm">{{ $brandInitials }}</span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="font-black text-base sm:text-lg leading-none tracking-tight text-white truncate">
                            {{ $brandName }}@if($brandAccent !== '') <span class="text-[#E11D2E]">{{ $brandAccent }}</span>@endif
                        </div>
                        <div class="text-[9px] sm:text-[10px] font-bold tracking-[0.18em] uppercase mt-1 truncate" style="color: #6ee7b7;">
                            {{ $brandTagline }}
                        </div>
                    </div>
                </a>

                {{-- Desktop Nav + Auto-Added Custom Sections --}}
                <nav class="hidden lg:flex items-center gap-6 overflow-x-auto">
                    <a href="#showcase" class="text-blue-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">Showcase</a>
                    <a href="#features" class="text-blue-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">Modules</a>
                    <a href="#plans" class="text-blue-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">Plans</a>
                    @foreach($customSections as $cs)
                        @if(!empty($cs['nav_label']) && !empty($cs['slug']))
                            <a href="#{{ $cs['slug'] }}" class="text-blue-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">
                                {{ $cs['nav_label'] }}
                            </a>
                        @endif
                    @endforeach
                    <a href="#contact" class="text-blue-200 hover:text-white font-semibold transition text-sm whitespace-nowrap">Contact</a>
                </nav>

                {{-- Right CTA (Logged-in shows ONLY Dashboard + Sign Out) --}}
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    @auth
                        <a href="{{ $dashboardUrl }}"
                           class="inline-flex items-center gap-2 bg-[#00A651] hover:bg-[#007A3D] text-white px-4 sm:px-5 py-2 sm:py-2.5 rounded-xl font-black text-xs sm:text-sm transition shadow-lg">
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="hidden sm:inline-block">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-4 py-2 sm:py-2.5 rounded-xl font-black text-xs sm:text-sm transition shadow-lg">
                                Sign Out
                            </button>
                        </form>
                    @else
                        @php $loginHref = $brandTenant ? route('login', ['client' => $brandTenant->slug]) : route('login'); @endphp
                        <a href="{{ $loginHref }}"
                           class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-4 sm:px-6 py-2 sm:py-2.5 rounded-xl font-black text-xs sm:text-sm transition shadow-lg">
                            Portal Login
                        </a>
                    @endauth

                    <button type="button" onclick="toggleMenu()"
                            class="lg:hidden w-10 h-10 flex items-center justify-center rounded-xl border border-white/25 text-white transition"
                            style="background: rgba(255,255,255,0.08);" aria-label="Toggle menu">
                        <svg id="icon-menu" class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg id="icon-close" class="w-5 h-5 text-white hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Mobile Menu --}}
            <div id="mobile-menu" class="lg:hidden">
                <nav class="flex flex-col gap-1 py-3 border-t border-white/15">
                    <a href="#showcase" onclick="toggleMenu()" class="px-4 py-2 rounded-lg text-blue-200 hover:text-white font-semibold text-sm">Showcase</a>
                    <a href="#features" onclick="toggleMenu()" class="px-4 py-2 rounded-lg text-blue-200 hover:text-white font-semibold text-sm">Modules</a>
                    <a href="#plans" onclick="toggleMenu()" class="px-4 py-2 rounded-lg text-blue-200 hover:text-white font-semibold text-sm">Plans</a>
                    @foreach($customSections as $cs)
                        @if(!empty($cs['nav_label']) && !empty($cs['slug']))
                            <a href="#{{ $cs['slug'] }}" onclick="toggleMenu()" class="px-4 py-2 rounded-lg text-blue-200 hover:text-white font-semibold text-sm">
                                {{ $cs['nav_label'] }}
                            </a>
                        @endif
                    @endforeach
                    <a href="#contact" onclick="toggleMenu()" class="px-4 py-2 rounded-lg text-blue-200 hover:text-white font-semibold text-sm">Contact</a>

                    @auth
                        <a href="{{ $dashboardUrl }}" class="px-4 py-2.5 mt-2 rounded-xl bg-[#00A651] text-white font-black text-center text-sm">
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="mt-1">
                            @csrf
                            <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-[#E11D2E] text-white font-black text-center text-sm">
                                Sign Out
                            </button>
                        </form>
                    @else
                        <a href="{{ $loginHref }}" class="px-4 py-2.5 mt-2 rounded-xl bg-[#E11D2E] text-white font-black text-center text-sm">
                            Portal Login
                        </a>
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    {{-- ================= HERO SECTION ================= --}}
    <section class="relative hero-bg text-white overflow-hidden">
        <div class="absolute top-0 right-0 w-72 sm:w-96 h-72 sm:h-96 rounded-full blur-3xl pointer-events-none" style="background: rgba(225, 29, 46, 0.16);"></div>
        <div class="absolute bottom-0 left-0 w-64 sm:w-80 h-64 sm:h-80 rounded-full blur-3xl pointer-events-none" style="background: rgba(0, 166, 81, 0.14);"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-20 sm:pt-20 sm:pb-28">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">

                {{-- Left: Headline & Quick Stats --}}
                <div class="lg:col-span-7">
                    @if(!empty($settings['hero_badge']))
                        <div class="inline-flex items-center gap-2 glass-pill px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold text-blue-200 mb-6 tracking-wide">
                            <span class="w-2 h-2 rounded-full bg-[#00A651]"></span>
                            {{ $settings['hero_badge'] }}
                        </div>
                    @endif

                    <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black leading-[1.08] tracking-tight mb-5">
                        {{ $settings['hero_headline'] ?? 'Complete Control Over Your Operations' }}
                    </h1>

                    <p class="text-sm sm:text-lg text-blue-200 leading-relaxed max-w-2xl mb-8 font-medium">
                        {{ $settings['hero_subtitle'] ?? '' }}
                    </p>

                    <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 mb-8">
                        @auth
                            <a href="{{ $dashboardUrl }}"
                               class="inline-flex items-center justify-center gap-2 bg-[#00A651] hover:bg-[#007A3D] text-white px-7 sm:px-9 py-3.5 sm:py-4 rounded-xl font-black text-sm sm:text-base transition shadow-2xl">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ $loginHref }}"
                               class="inline-flex items-center justify-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-7 sm:px-9 py-3.5 sm:py-4 rounded-xl font-black text-sm sm:text-base transition shadow-2xl">
                                Portal Login
                            </a>
                        @endauth

                        <a href="#showcase"
                           class="inline-flex items-center justify-center gap-2 border-2 text-white px-7 sm:px-8 py-3.5 sm:py-4 rounded-xl font-bold text-sm sm:text-base transition hover:bg-[#00A651] hover:border-[#00A651]"
                           style="border-color: rgba(110, 231, 183, 0.45); background: rgba(0, 166, 81, 0.12);">
                            Explore Platform
                        </a>
                    </div>

                    {{-- 3 Quick Stats --}}
                    <div class="grid grid-cols-3 gap-3 sm:gap-5 pt-6 border-t border-white/15 max-w-xl">
                        @for($i = 1; $i <= 3; $i++)
                            <div>
                                <div class="text-white font-black text-sm sm:text-base">{{ $settings["hero_stat_{$i}_value"] ?? '' }}</div>
                                <div class="text-blue-200 text-[11px] sm:text-xs font-medium mt-0.5">{{ $settings["hero_stat_{$i}_label"] ?? '' }}</div>
                            </div>
                        @endfor
                    </div>
                </div>

                {{-- Right: Hero Visual + 2 Floating Metric Cards --}}
                <div class="lg:col-span-5 space-y-4">
                    <div class="hero-card rounded-3xl p-6 sm:p-7 relative animate-float-soft border-t-4" style="border-top-color: #00A651;">
                        @if(!empty($settings['hero_image']))
                            <div class="rounded-2xl overflow-hidden border border-white/20 mb-5 bg-[#061729]">
                                <img src="{{ asset($settings['hero_image']) }}"
                                     alt="{{ $brandFullName }}"
                                     class="w-full h-56 sm:h-64 object-cover">
                            </div>
                        @else
                            <div class="flex items-center justify-between gap-4 pb-5 mb-5 border-b border-white/15">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-12 h-12 rounded-2xl bg-[#00A651] text-white flex items-center justify-center shadow-lg shrink-0">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="text-white font-black text-lg leading-tight">{{ $settings['preview_title'] ?? 'Operations Command' }}</div>
                                        <div class="text-[11px] font-bold uppercase tracking-[0.16em] mt-0.5" style="color: #6ee7b7;">{{ $settings['preview_badge'] ?? 'Real-Time ERP Suite' }}</div>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#00A651] text-white text-[10px] font-black uppercase tracking-wider shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-white"></span> Live
                                </span>
                            </div>
                        @endif

                        {{-- 2 Floating Metric Cards --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div class="hero-mini-tile rounded-2xl p-4">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Highlight 01</span>
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#00A651]"></span>
                                </div>
                                <div class="text-white font-black text-base leading-tight">{{ $settings['hero_float_1_title'] ?? '' }}</div>
                                <div class="text-blue-200 text-xs mt-1">{{ $settings['hero_float_1_sub'] ?? '' }}</div>
                            </div>
                            <div class="hero-mini-tile rounded-2xl p-4">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Highlight 02</span>
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E]"></span>
                                </div>
                                <div class="text-white font-black text-base leading-tight">{{ $settings['hero_float_2_title'] ?? '' }}</div>
                                <div class="text-blue-200 text-xs mt-1">{{ $settings['hero_float_2_sub'] ?? '' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= LIVE DATABASE METRICS STRIP (AUTH ONLY) ================= --}}
    @auth
        @if(!empty($liveMetrics))
        <section class="bg-white border-b border-slate-200 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-4">
                    <span class="px-3 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[10px] font-black uppercase tracking-widest">
                        Live Database Metrics
                    </span>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-5 text-center">
                    @foreach($liveMetrics as $metric)
                        <div class="p-4 rounded-2xl bg-[#F1F5F9] border border-slate-200">
                            <div class="text-2xl sm:text-4xl font-black tabular-nums" style="color: {{ $metric['color'] }};">{{ $metric['value'] }}</div>
                            <div class="text-xs text-slate-600 mt-1 uppercase font-bold tracking-wider">{{ $metric['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @endif
    @endauth

    {{-- ================= SHOWCASE PHOTO CARDS (3 CARDS) ================= --}}
    <section id="showcase" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <span class="inline-block px-3.5 py-1 rounded-full bg-green-50 border border-green-200 text-[#00A651] font-black text-xs uppercase tracking-[0.2em]">
                    {{ $settings['preview_badge'] ?? 'Platform Showcase' }}
                </span>
                <h2 class="text-2xl sm:text-4xl font-black text-[#0A2540] mt-3 mb-3 tracking-tight">
                    {{ $settings['preview_title'] ?? 'Operations & Showcase' }}
                </h2>
                <p class="text-slate-600 text-sm sm:text-base">{{ $settings['preview_subtitle'] ?? '' }}</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @for($i = 1; $i <= 3; $i++)
                    @php $cardImg = trim((string) ($settings["showcase_{$i}_image"] ?? '')); @endphp
                    <div class="bg-[#F1F5F9] rounded-2xl border border-slate-200 overflow-hidden card-hover flex flex-col">
                        <div class="h-48 bg-[#0A2540] relative overflow-hidden flex items-center justify-center">
                            @if($cardImg !== '')
                                <img src="{{ asset($cardImg) }}" alt="{{ $settings["showcase_{$i}_title"] ?? '' }}" class="w-full h-full object-cover">
                            @else
                                <div class="text-center px-6">
                                    <div class="w-12 h-12 mx-auto rounded-xl bg-white/10 text-white flex items-center justify-center font-black text-lg mb-2">0{{ $i }}</div>
                                    <div class="text-xs font-bold text-blue-200 uppercase tracking-widest">{{ $settings["showcase_{$i}_badge"] ?? 'Highlight' }}</div>
                                </div>
                            @endif
                            <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-white/95 text-[#0A2540] text-[10px] font-black uppercase tracking-wider shadow">
                                {{ $settings["showcase_{$i}_badge"] ?? '' }}
                            </span>
                        </div>
                        <div class="p-6 flex-1">
                            <h3 class="text-lg font-black text-[#0A2540] mb-2">{{ $settings["showcase_{$i}_title"] ?? '' }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ $settings["showcase_{$i}_desc"] ?? '' }}</p>
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </section>

    {{-- ================= MODULES SECTION ================= --}}
    <section id="features" class="py-16 sm:py-20 bg-[#F1F5F9]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <span class="inline-block px-3.5 py-1 rounded-full bg-red-50 border border-red-200 text-[#E11D2E] font-black text-xs uppercase tracking-[0.2em]">
                    {{ $settings['modules_badge'] ?? 'Core Capabilities' }}
                </span>
                <h2 class="text-2xl sm:text-4xl font-black text-[#0A2540] mt-3 mb-3 tracking-tight">
                    {{ $settings['modules_title'] ?? '' }}
                </h2>
                <p class="text-slate-600 text-sm sm:text-base">{{ $settings['modules_subtitle'] ?? '' }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach(\App\Models\Tenant::AVAILABLE_MODULES as $modKey => $mod)
                    @if(!$brandTenant || $brandTenant->hasModule($modKey))
                        <div class="bg-white rounded-2xl border border-slate-200 p-6 card-hover border-t-4 {{ $loop->index % 3 === 0 ? 'border-t-[#0A2540]' : ($loop->index % 3 === 1 ? 'border-t-[#00A651]' : 'border-t-[#E11D2E]') }}">
                            <h3 class="text-base font-black text-[#0A2540] mb-1.5">{{ $mod['label'] }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ $mod['desc'] }}</p>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= PLANS (SINGLE vs MULTIPLE) ================= --}}
    <section id="plans" class="py-16 sm:py-20 bg-white border-y border-slate-200">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="inline-block px-3.5 py-1 rounded-full bg-green-50 border border-green-200 text-[#00A651] font-black text-xs uppercase tracking-[0.2em]">
                    {{ $settings['plans_badge'] ?? 'Access Modes' }}
                </span>
                <h2 class="text-2xl sm:text-4xl font-black text-[#0A2540] mt-3 tracking-tight">
                    {{ $settings['plans_title'] ?? 'Single & Multi-Branch Plans' }}
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-[#F1F5F9] rounded-2xl border border-slate-200 p-7 border-t-4 border-t-[#0A2540]">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xl font-black text-[#0A2540]">{{ $settings['plan_single_title'] ?? 'Single Branch' }}</h3>
                        <span class="px-3 py-1 rounded-full bg-[#0A2540] text-white text-xs font-black">{{ $settings['plan_single_price'] ?? 'Standard' }}</span>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed">{{ $settings['plan_single_desc'] ?? '' }}</p>
                </div>

                <div class="bg-[#F1F5F9] rounded-2xl border border-slate-200 p-7 border-t-4 border-t-[#00A651]">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xl font-black text-[#0A2540]">{{ $settings['plan_multi_title'] ?? 'Multi-Branch Enterprise' }}</h3>
                        <span class="px-3 py-1 rounded-full bg-[#00A651] text-white text-xs font-black">{{ $settings['plan_multi_price'] ?? 'Scalable' }}</span>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed">{{ $settings['plan_multi_desc'] ?? '' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= UNLIMITED CUSTOM DYNAMIC SECTIONS ================= --}}
    @foreach($customSections as $sIdx => $section)
        @php
            $images = $section['images'] ?? [];
            $isOdd  = $sIdx % 2 === 1;
        @endphp
        <section id="{{ $section['slug'] }}" class="py-16 sm:py-20 {{ $isOdd ? 'bg-white border-y border-slate-200' : 'bg-[#F1F5F9]' }}">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden grid grid-cols-1 lg:grid-cols-12">
                    {{-- Content Block --}}
                    <div class="lg:col-span-6 p-8 sm:p-10 flex flex-col justify-center {{ $isOdd ? 'lg:order-2' : 'lg:order-1' }}">
                        @if(!empty($section['badge']))
                            <span class="inline-block w-fit px-3.5 py-1 rounded-full bg-green-50 border border-green-200 text-[#00A651] font-black text-xs uppercase tracking-[0.2em] mb-3">
                                {{ $section['badge'] }}
                            </span>
                        @endif

                        @if(!empty($section['title']))
                            <h2 class="text-2xl sm:text-3xl font-black text-[#0A2540] mb-4 tracking-tight">
                                {{ $section['title'] }}
                            </h2>
                        @endif

                        @if(!empty($section['description']))
                            <div class="text-sm sm:text-base text-slate-600 leading-relaxed mb-6">
                                {!! nl2br(e($section['description'])) !!}
                            </div>
                        @endif

                        @if(!empty($section['cta_text']))
                            <div>
                                <a href="{{ $section['cta_url'] ?: '#contact' }}"
                                   class="inline-flex items-center justify-center bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-6 py-3 rounded-xl font-black text-sm transition shadow-md">
                                    {{ $section['cta_text'] }}
                                </a>
                            </div>
                        @endif
                    </div>

                    {{-- Interactive Featured Photo + Clickable Thumbnail Strip --}}
                    <div class="lg:col-span-6 p-6 sm:p-8 bg-slate-50 border-slate-200 {{ $isOdd ? 'lg:order-1 lg:border-r' : 'lg:order-2 lg:border-l' }} flex flex-col justify-center">
                        @if(!empty($images))
                            <div class="rounded-2xl overflow-hidden border border-slate-200 bg-white shadow-sm mb-3">
                                <img id="featured-photo-{{ $sIdx }}"
                                     src="{{ asset($images[0]) }}"
                                     alt="{{ $section['title'] ?? 'Section Photo' }}"
                                     class="w-full h-64 sm:h-80 object-cover transition-all duration-200">
                            </div>

                            @if(count($images) > 1)
                                <div class="flex flex-wrap gap-2.5">
                                    @foreach($images as $iIdx => $imgPath)
                                        <button type="button"
                                                onclick="selectSectionPhoto({{ $sIdx }}, '{{ asset($imgPath) }}', this)"
                                                class="sec-thumb-{{ $sIdx }} w-16 h-14 rounded-xl overflow-hidden border-2 transition {{ $iIdx === 0 ? 'border-[#00A651] ring-2 ring-green-200' : 'border-slate-200 opacity-75 hover:opacity-100' }}">
                                            <img src="{{ asset($imgPath) }}" alt="Thumbnail {{ $iIdx + 1 }}" class="w-full h-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        @else
                            <div class="h-64 rounded-2xl border-2 border-dashed border-slate-300 flex items-center justify-center text-slate-400 text-sm font-bold">
                                Section Showcase
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endforeach

    {{-- ================= CONTACT SECTION ================= --}}
    @php
        $supportPhone   = trim((string) ($settings['support_phone'] ?? ''));
        $supportEmail   = trim((string) ($settings['support_email'] ?? ''));
        $supportAddress = trim((string) ($settings['support_address'] ?? ''));
        $telHref        = preg_replace('/[^0-9+]/', '', $supportPhone);
    @endphp
    <section id="contact" class="py-16 sm:py-20 bg-white border-t border-slate-200">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="text-[#E11D2E] font-black text-xs uppercase tracking-[0.25em]">Support &amp; Inquiries</span>
            <h2 class="text-2xl sm:text-4xl font-black text-[#0A2540] mt-2 mb-8 tracking-tight">Get in Touch</h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <a href="{{ $telHref ? 'tel:' . $telHref : '#contact' }}"
                   class="bg-[#F1F5F9] hover:bg-white p-6 rounded-2xl border border-slate-200 hover:border-[#0A2540] transition card-hover block">
                    <h4 class="font-black text-[#0A2540] text-sm uppercase mb-1">Phone &amp; WhatsApp</h4>
                    <p class="text-slate-700 font-bold text-sm">{{ $supportPhone ?: 'Not Configured' }}</p>
                </a>
                <a href="{{ $supportEmail ? 'mailto:' . $supportEmail : '#contact' }}"
                   class="bg-[#F1F5F9] hover:bg-white p-6 rounded-2xl border border-slate-200 hover:border-[#00A651] transition card-hover block">
                    <h4 class="font-black text-[#00A651] text-sm uppercase mb-1">Support Email</h4>
                    <p class="text-slate-700 font-bold text-sm break-all">{{ $supportEmail ?: 'Not Configured' }}</p>
                </a>
                <div class="bg-[#F1F5F9] p-6 rounded-2xl border border-slate-200">
                    <h4 class="font-black text-[#E11D2E] text-sm uppercase mb-1">Address</h4>
                    <p class="text-slate-700 font-bold text-sm">{{ $supportAddress ?: 'Head Office' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= FOOTER ================= --}}
    <footer class="bg-[#0A2540] text-blue-200 py-12 border-t-4 border-[#00A651]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <div class="font-black text-xl text-white tracking-tight mb-2">
                        {{ $settings['footer_title'] ?? $brandFullName }}
                    </div>
                    <p class="text-xs sm:text-sm text-blue-200 leading-relaxed">
                        {{ $settings['footer_description'] ?? '' }}
                    </p>
                </div>

                <div>
                    <h4 class="text-white font-black mb-3 text-xs uppercase tracking-wider">Quick Links</h4>
                    <ul class="space-y-2 text-xs sm:text-sm font-medium">
                        <li><a href="#showcase" class="hover:text-white">Showcase</a></li>
                        <li><a href="#features" class="hover:text-white">Modules</a></li>
                        <li><a href="#plans" class="hover:text-white">Plans</a></li>
                        @foreach($customSections as $cs)
                            @if(!empty($cs['nav_label']) && !empty($cs['slug']))
                                <li><a href="#{{ $cs['slug'] }}" class="hover:text-white">{{ $cs['nav_label'] }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>

                <div>
                    <h4 class="text-white font-black mb-3 text-xs uppercase tracking-wider">Account Access &amp; Contact</h4>
                    <ul class="space-y-2 text-xs sm:text-sm font-medium">
                        @auth
                            <li><a href="{{ $dashboardUrl }}" class="text-[#00A651] hover:text-white font-bold">Dashboard</a></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="text-[#E11D2E] hover:text-white font-bold">Sign Out</button>
                                </form>
                            </li>
                        @else
                            <li><a href="{{ $loginHref }}" class="text-[#00A651] hover:text-white font-bold">Portal Login</a></li>
                        @endauth
                        @if($supportPhone)<li>{{ $supportPhone }}</li>@endif
                        @if($supportEmail)<li>{{ $supportEmail }}</li>@endif
                        @if($supportAddress)<li class="text-blue-200/80">{{ $supportAddress }}</li>@endif
                    </ul>
                </div>
            </div>

            <div class="border-t border-white/15 mt-8 pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
                <p>© {{ date('Y') }} <span class="text-white font-bold">{{ $settings['footer_title'] ?? $brandFullName }}</span>. All rights reserved.</p>
                <p class="text-white/70">{{ $brandTagline }}</p>
            </div>
        </div>
    </footer>

    <script>
        function toggleMenu() {
            const menu = document.getElementById('mobile-menu');
            const iconMenu = document.getElementById('icon-menu');
            const iconClose = document.getElementById('icon-close');
            menu.classList.toggle('open');
            iconMenu.classList.toggle('hidden');
            iconClose.classList.toggle('hidden');
        }

        function selectSectionPhoto(sectionIndex, imageUrl, buttonEl) {
            const mainImg = document.getElementById('featured-photo-' + sectionIndex);
            if (mainImg) {
                mainImg.src = imageUrl;
            }
            document.querySelectorAll('.sec-thumb-' + sectionIndex).forEach(btn => {
                btn.classList.remove('border-[#00A651]', 'ring-2', 'ring-green-200');
                btn.classList.add('border-slate-200', 'opacity-75');
            });
            buttonEl.classList.remove('border-slate-200', 'opacity-75');
            buttonEl.classList.add('border-[#00A651]', 'ring-2', 'ring-green-200');
        }
    </script>
    <x-security-guard />
</body>
</html>
