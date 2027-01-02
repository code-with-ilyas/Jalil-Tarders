<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    $authUser          = auth()->user();
    $isSuperAdmin      = $authUser && $authUser->isSuperAdmin();
    $isDriverRole      = $authUser && !$isSuperAdmin && $authUser->hasRole('Driver');
    $isAdminMobile     = $authUser && !$isSuperAdmin && !$isDriverRole;
    $tenant        = ($authUser && !$isSuperAdmin) ? $authUser->tenant : null;
    $branch        = ($authUser && !$isSuperAdmin) ? $authUser->branch : null;
    $platformBrand = \App\Models\SiteSetting::getPlatformBrand();
    $brandSettings = $isSuperAdmin
        ? $platformBrand
        : \App\Models\SiteSetting::getForTenant($tenant?->id);

    $canModule     = function (string $module) use ($isSuperAdmin, $tenant, $branch): bool {
        if ($isSuperAdmin) {
            return true;
        }
        if ($tenant && !$tenant->hasModule($module)) {
            return false;
        }
        if ($branch && !$branch->hasModule($module)) {
            return false;
        }
        return true;
    };

    $canPerm       = function (string|array $permissions) use ($authUser): bool {
        if (!$authUser) {
            return false;
        }
        if ($authUser->hasRole('Admin') || $authUser->isSuperAdmin()) {
            return true;
        }
        return $authUser->hasAnyPermission((array) $permissions);
    };

    $panelLabel = $brandSettings['brand_tagline'] ?? 'Admin Panel';
    $dashUrl    = route('dashboard');
    if ($isSuperAdmin) {
        $panelLabel = $platformBrand['tagline'] ?: 'Super Admin';
        $dashUrl    = route('admin.dashboard');
    } elseif ($authUser?->hasRole('Driver')) {
        $panelLabel = 'Driver Panel';
        $dashUrl    = route('driver.dashboard');
    } elseif ($authUser?->hasRole('Warehouse Manager')) {
        $panelLabel = 'Warehouse Panel';
    } elseif ($authUser?->hasRole('Shopkeeper')) {
        $panelLabel = 'Shop Panel';
    } elseif ($authUser && !$authUser->hasRole('Admin') && $authUser->roles->isNotEmpty()) {
        $panelLabel = $authUser->roles->first()->name . ' Panel';
    } elseif ($authUser) {
        $panelLabel = 'Admin Panel';
    }

    $brandFullName = $isSuperAdmin
        ? $platformBrand['full_name']
        : trim(($brandSettings['brand_name'] ?? 'Jalil') . (($brandSettings['brand_accent'] ?? '') !== '' ? ' ' . $brandSettings['brand_accent'] : ''));
    $appFavicon = $isSuperAdmin
        ? ($platformBrand['favicon'] ?: 'images/favicon.png')
        : (!empty($brandSettings['brand_favicon']) ? $brandSettings['brand_favicon'] : ($platformBrand['favicon'] ?: 'images/favicon.png'));
    $activeTheme = $isSuperAdmin
        ? \App\Models\SiteSetting::getPlatformTheme()
        : \App\Models\SiteSetting::getThemeForTenant($tenant?->id);
    $driverOfflineEnabled = $isDriverRole && \App\Models\SiteSetting::isDriverOfflineEnabled();
    // Main Offline (Phase 1): Super Admin global toggle + tenant 'offline' module dono ON hon tabhi true.
    // Client-side offline shell isi flag ko parh kar activate hoti hai.
    $mainOfflineEnabled = !$isSuperAdmin && !$isDriverRole && $tenant
        && \App\Models\SiteSetting::isMainOfflineEnabled()
        && $tenant->offlineEnabled();
    $offlinePendingReviews = ($mainOfflineEnabled && $canPerm('view stock'))
        ? \App\Models\OfflineSyncReview::pendingCountForTenant($tenant->id)
        : 0;
    // Shop Orders (Phase 1): sidebar badge ke liye pending orders ki tadaad.
    $shopOrdersPending = (!$isSuperAdmin && !$isDriverRole && $tenant && $canModule('shop_orders') && $canPerm('view shop orders'))
        ? \App\Models\ShopOrder::pendingCountForTenant($tenant->id)
        : 0;
@endphp

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if($driverOfflineEnabled)
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <meta name="theme-color" content="#0A2540">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
    @endif
    @if($mainOfflineEnabled)
        {{-- Main Offline client shell ke liye flag + endpoints --}}
        <meta name="main-offline-enabled" content="1">
        <meta name="main-offline-bootstrap-url" content="{{ route('offline.bootstrap') }}">
        <meta name="main-offline-sync-url" content="{{ route('offline.sync') }}">
        <meta name="main-offline-tenant-id" content="{{ $tenant->id }}">
        <meta name="main-offline-user-id" content="{{ $authUser->id }}">
    @endif

    <title>{{ $brandFullName }} — {{ $panelLabel }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ route('favicon.circle') }}">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ route('favicon.circle') }}">
    <link rel="apple-touch-icon" href="{{ asset($appFavicon) }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="{{ asset('js/thermal-printer.js') }}?v=2"></script>

    @unless (file_exists(public_path('build/manifest.json')) && str_contains(file_get_contents(public_path('build/manifest.json')), 'alpine'))
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @endunless

    @stack('styles')

    <style>
        :root {
            --jt-red: {{ $activeTheme['sidebar_from'] }};
            --jt-red-dark: {{ $activeTheme['sidebar_to'] }};
            --jt-red-light: {{ $activeTheme['accent'] }};
            --jt-white: #ffffff;
            --theme-sidebar-from: {{ $activeTheme['sidebar_from'] }};
            --theme-sidebar-mid: {{ $activeTheme['sidebar_mid'] }};
            --theme-sidebar-to: {{ $activeTheme['sidebar_to'] }};
            --theme-primary: {{ $activeTheme['primary'] }};
            --theme-accent: {{ $activeTheme['accent'] }};
            --theme-highlight: {{ $activeTheme['highlight'] }};
            --theme-bg: {{ $activeTheme['bg'] }};
        }

        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.35) transparent;
        }

        body {
            background: var(--theme-bg);
            color: var(--theme-primary);
        }

        /* SIDEBAR — DYNAMIC TENANT / SUPER ADMIN THEME */
        .sidebar-gradient {
            background: linear-gradient(180deg, var(--theme-sidebar-from) 0%, var(--theme-sidebar-mid) 52%, var(--theme-sidebar-to) 100%);
            box-shadow: 6px 0 28px rgba(10, 37, 64, 0.18);
            border-right: 1px solid rgba(255, 255, 255, 0.12);
        }

        .sidebar-gradient::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 15% 0%, rgba(255, 255, 255, .14), transparent 42%),
                radial-gradient(circle at 90% 95%, rgba(10, 37, 64, .30), transparent 50%);
            pointer-events: none;
        }

        .sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, .28);
            border-radius: 10px;
        }

        /* SECTION GROUP HEADERS (NO DROPDOWNS) */
        .nav-group-label {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 14px 10px 6px;
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: rgba(255, 255, 255, 0.62);
            user-select: none;
        }

        .nav-group-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.20), transparent);
        }

        .nav-group-label:first-child {
            padding-top: 2px;
        }

        /* NAVIGATION LINKS */
        .nav-link {
            position: relative;
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 8px 11px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.90);
            transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
            margin: 2px 0;
        }

        .nav-link-icon-wrap {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: rgba(255, 255, 255, 0.11);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .nav-icon {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            color: rgba(255, 255, 255, 0.92);
            transition: transform 0.2s ease, color 0.2s ease;
        }

        .nav-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.14);
            transform: translateX(3px);
        }

        .nav-link:hover .nav-link-icon-wrap {
            background: rgba(255, 255, 255, 0.22);
        }

        .nav-link:hover .nav-icon {
            color: #ffffff;
            transform: scale(1.06);
        }

        .nav-link.active {
            color: var(--theme-primary);
            background: #ffffff;
            box-shadow: 0 10px 22px -6px rgba(0, 0, 0, 0.32);
            font-weight: 800;
            transform: translateX(2px);
        }

        .nav-link.active .nav-link-icon-wrap {
            background: color-mix(in srgb, var(--theme-sidebar-from) 14%, transparent);
        }

        .nav-link.active .nav-icon {
            color: var(--theme-sidebar-from);
        }

        .nav-link.active::after {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            background: var(--theme-highlight);
            margin-left: auto;
            flex-shrink: 0;
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--theme-highlight) 20%, transparent);
        }

        /* BRAND */
        .gold-text {
            color: #fff;
        }

        /* TOPBAR */
        .topbar-gold {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(10, 37, 64, .04);
        }
        .topbar-brand-desktop {
            display: none;
        }
        @media (min-width: 1024px) {
            .topbar-brand-desktop {
                display: flex;
            }
        }

        /* PAGE HEADER */
        .page-header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }

        .page-header h1,
        .page-header h2,
        .page-header h3,
        .page-header h4,
        .page-header .page-title {
            color: var(--theme-primary);
        }

        /* APP-WIDE PER-CLIENT / SUPER ADMIN THEME REMAP */
        @if(strtoupper($activeTheme['primary']) !== '#0A2540')
            .bg-\[\#0A2540\] { background-color: var(--theme-primary) !important; }
            .text-\[\#0A2540\] { color: var(--theme-primary) !important; }
            .border-\[\#0A2540\] { border-color: var(--theme-primary) !important; }
            .border-t-\[\#0A2540\] { border-top-color: var(--theme-primary) !important; }
        @endif
        @if(strtoupper($activeTheme['accent']) !== '#E11D2E')
            .bg-\[\#E11D2E\] { background-color: var(--theme-accent) !important; }
            .hover\:bg-\[\#B80A1A\]:hover { background-color: color-mix(in srgb, var(--theme-accent) 84%, #000) !important; }
            .text-\[\#E11D2E\] { color: var(--theme-accent) !important; }
            .border-\[\#E11D2E\] { border-color: var(--theme-accent) !important; }
            .border-t-\[\#E11D2E\] { border-top-color: var(--theme-accent) !important; }
            .border-b-\[\#E11D2E\] { border-bottom-color: var(--theme-accent) !important; }
        @endif
        @if(strtoupper($activeTheme['highlight']) !== '#00A651')
            .bg-\[\#00A651\] { background-color: var(--theme-highlight) !important; }
            .hover\:bg-\[\#007A3D\]:hover { background-color: color-mix(in srgb, var(--theme-highlight) 84%, #000) !important; }
            .text-\[\#00A651\] { color: var(--theme-highlight) !important; }
            .border-\[\#00A651\] { border-color: var(--theme-highlight) !important; }
            .border-t-\[\#00A651\] { border-top-color: var(--theme-highlight) !important; }
            .border-b-\[\#00A651\] { border-bottom-color: var(--theme-highlight) !important; }
        @endif
        @if(strtoupper($activeTheme['bg']) !== '#F1F5F9')
            .bg-\[\#F1F5F9\] { background-color: var(--theme-bg) !important; }
        @endif

        /* MAIN CONTENT */
        .content-white {
            background: #ffffff;
            color: #222222;
            border-radius: 12px;
            padding: 20px;
            margin: 20px;
            box-shadow: 0 3px 18px rgba(0, 0, 0, .07);
            min-height: calc(100vh - 8rem);
        }

        .content-white :is(h1, h2, h3, h4):not([class*="text-"]) {
            color: #222222;
        }

        @media (min-width: 640px) {
            .content-white {
                padding: 28px;
                margin: 24px;
            }
        }

        @media (max-width: 639px) {
            .content-white {
                padding: 14px;
                margin: 10px;
                border-radius: 9px;
            }
        }

        #sidebar-overlay {
            transition: opacity .2s ease;
        }

        .sidebar-user {
            background: rgba(0, 0, 0, .18);
            border: 1px solid rgba(255, 255, 255, .16);
        }

        .sidebar-user:hover {
            background: rgba(0, 0, 0, .26);
        }

        /* DRIVER & ADMIN MOBILE APP SHELL (< 1024px) */
        @media (max-width: 1023px) {
            body.drv-mobile-shell {
                background: var(--theme-bg, #F1F5F9) !important;
            }
            body.drv-mobile-shell .content-white {
                margin: 0 !important;
                padding: 0 0 6.25rem 0 !important;
                border-radius: 0 !important;
                background: var(--theme-bg, #F1F5F9) !important;
                box-shadow: none !important;
                min-height: calc(100vh - 3.5rem);
            }
            body.drv-mobile-shell .topbar-gold {
                box-shadow: 0 2px 10px rgba(10, 37, 64, 0.06) !important;
                border-top: 3px solid var(--theme-accent, #E11D2E) !important;
                border-bottom: 1px solid #e2e8f0 !important;
            }
            body.adm-mobile-shell .content-white {
                padding-bottom: 5.5rem !important;
            }
            body.adm-mobile-shell.adm-mobile-home .content-white {
                margin: 0 !important;
                padding: 0 0 6.25rem 0 !important;
                border-radius: 0 !important;
                background: var(--theme-bg, #F1F5F9) !important;
                box-shadow: none !important;
            }
        }
        .drv-bottom-nav {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 45;
            background: #ffffff;
            border-top: 2px solid #e2e8f0;
            box-shadow: 0 -4px 18px rgba(10, 37, 64, 0.08);
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            height: 62px;
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }
        @media (min-width: 1024px) {
            .drv-bottom-nav { display: none !important; }
        }
        .drv-bnav-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: .03em;
            color: #64748b;
            text-decoration: none;
            background: transparent;
            border: 0;
            padding: 4px 2px;
            transition: color .15s ease;
        }
        .drv-bnav-btn svg {
            width: 20px;
            height: 20px;
        }
        .drv-bnav-btn.active {
            color: var(--theme-accent, #E11D2E);
        }
        .drv-bnav-btn.active .drv-bnav-icon {
            background: rgba(225, 29, 46, 0.11);
            color: var(--theme-accent, #E11D2E);
            border-radius: 10px;
            padding: 2px 10px;
        }
        .drv-bnav-pos {
            color: var(--theme-accent, #E11D2E);
        }
        .drv-bnav-pos .drv-bnav-icon {
            background: var(--theme-accent, #E11D2E);
            color: #ffffff;
            border-radius: 9999px;
            padding: 4px 12px;
            box-shadow: 0 4px 12px rgba(225, 29, 46, 0.35);
        }
        .drv-store-badge {
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            border: 1.5px solid rgba(225, 29, 46, 0.28);
            background: rgba(225, 29, 46, 0.08);
            color: var(--theme-accent, #E11D2E);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .drv-brand-title {
            font-size: 17px;
            font-weight: 900;
            color: var(--theme-primary, #0A2540);
            letter-spacing: -0.02em;
        }
        .drv-menu-sheet {
            width: 100%;
            background: #ffffff;
            border-top-left-radius: 22px;
            border-top-right-radius: 22px;
            padding: 20px 20px 28px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 -10px 35px rgba(15, 23, 42, 0.18);
        }

        /* CREATE PAGES: compact, page scroll nahi (sirf desktop, mobile normal) */
        @media (min-width: 1024px) {
            body.create-compact-page {
                height: 100dvh;
                overflow: hidden;
            }
            body.create-compact-page > div {
                height: 100dvh;
                min-height: 0 !important;
            }
            body.create-compact-page .page-header > div {
                padding-top: .55rem !important;
                padding-bottom: .55rem !important;
            }
            body.create-compact-page .page-header h2 {
                font-size: 1.25rem !important;
                line-height: 1.2 !important;
            }
            body.create-compact-page .page-header p {
                margin-top: 0 !important;
                font-size: .78rem !important;
            }
            body.create-compact-page main {
                flex: 1;
                min-height: 0;
                display: flex;
            }
            body.create-compact-page .content-white {
                flex: 1;
                min-height: 0 !important;
                margin: 10px 14px !important;
                padding: 12px 16px !important;
                overflow: hidden;
                display: flex;
                flex-direction: column;
            }
            /* Form wrapper: page scroll ki jagah sirf ye area, scrollbar nazar nahi.
               Compact sizing se aam create pages bina scroll fit hotay hain;
               lambay/dynamic pages (returns, driver orders) mein kuch cut nahi hota. */
            body.create-compact-page .content-white > div {
                flex: 1;
                min-height: 0;
                margin: 0 !important;
                padding: 10px !important;
                overflow-y: auto;
                scrollbar-width: none;
            }
            body.create-compact-page .content-white > div::-webkit-scrollbar {
                display: none;
            }
            body.create-compact-page .content-white .p-6,
            body.create-compact-page .content-white .sm\:p-8,
            body.create-compact-page .content-white .sm\:p-6 {
                padding: 1rem !important;
            }
            body.create-compact-page .content-white form[class*="space-y-"] > * + *,
            body.create-compact-page .content-white div[class*="space-y-"] > * + * {
                margin-top: .65rem !important;
            }
            body.create-compact-page .content-white .grid {
                gap: .65rem !important;
            }
            body.create-compact-page .content-white label {
                margin-bottom: .25rem !important;
                font-size: .8rem;
            }
            body.create-compact-page .content-white input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]),
            body.create-compact-page .content-white select,
            body.create-compact-page .content-white textarea {
                padding-top: .42rem !important;
                padding-bottom: .42rem !important;
                font-size: .86rem;
            }
            body.create-compact-page .content-white textarea {
                height: 3.1rem;
            }
            body.create-compact-page .content-white form button,
            body.create-compact-page .content-white form a[class*="py-"],
            body.create-compact-page .page-header button,
            body.create-compact-page .page-header a[class*="py-"] {
                padding-top: .5rem !important;
                padding-bottom: .5rem !important;
            }
            body.create-compact-page .content-white table th,
            body.create-compact-page .content-white table td {
                padding-top: .4rem !important;
                padding-bottom: .4rem !important;
            }
            /* Search dropdown card ke andar hi khulay, clip na ho */
            body.create-compact-page .content-white .max-h-72,
            body.create-compact-page .content-white .max-h-64,
            body.create-compact-page .content-white .max-h-60,
            body.create-compact-page .content-white .max-h-56 {
                max-height: 11rem !important;
            }
        }
    </style>
</head>

@php
    $isAdmMobileAppPage = $isAdminMobile && request()->routeIs('dashboard', 'sales.index');
    // Saare create pages compact/no-scroll; Purchase aur Stock Assignment
    // pehle se apnay full-page compact design mein hain, woh is se bahar.
    $createRouteName = request()->route()?->getName() ?? '';
    $isCreateCompactPage = str_ends_with($createRouteName, '.create')
        && !in_array($createRouteName, ['purchases.create', 'stock-assignments.create'], true);
    // Products index: sidebar nahi, page full-width taake table ko zyada jagah mile.
    // Sirf yehi page hai; baqi tamam pages ka sidebar waisa hi rahega.
    $isProductsNoSidebarPage = request()->routeIs('products.index');
@endphp
<body class="font-sans antialiased {{ $isDriverRole ? 'drv-mobile-shell' : '' }} {{ $isAdminMobile ? 'adm-mobile-shell' : '' }} {{ $isAdmMobileAppPage ? 'adm-mobile-home' : '' }} {{ $isCreateCompactPage ? 'create-compact-page' : '' }} {{ $isProductsNoSidebarPage ? 'products-no-sidebar-page' : '' }}">

    <div class="min-h-screen flex">

        {{-- SIDEBAR (Products index par nahi — full-width page) --}}
        @unless($isProductsNoSidebarPage)
        <aside id="sidebar"
            class="sidebar-gradient fixed inset-y-0 left-0 z-50 w-64 h-screen text-white transform -translate-x-full lg:translate-x-0 transition-transform duration-300 flex flex-col overflow-hidden">

            {{-- LOGO --}}
            <div class="relative h-20 flex items-center gap-3 px-5 border-b border-white/20 shrink-0">
                @include('partials.logo', [
                    'brandSettings' => $brandSettings,
                    'panelLabel'    => $panelLabel,
                    'href'          => $dashUrl,
                ])
            </div>

            {{-- NAVIGATION (FLAT PREMIUM SECTIONS — NO DROPDOWNS) --}}
            <nav class="sidebar-scroll relative flex-1 overflow-y-auto py-3 px-3" id="sidebar-nav">

                @auth

                {{-- SUPER ADMIN PANEL --}}
                @if($isSuperAdmin)

                <div class="nav-group-label">SaaS Platform</div>

                <a href="{{ route('home') }}"
                    class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                    </span>
                    <span>Home Page</span>
                </a>

                <a href="{{ route('admin.dashboard') }}"
                    class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </span>
                    <span>Super Admin</span>
                </a>

                <a href="{{ route('admin.tenants.index') }}"
                    class="nav-link {{ request()->routeIs('admin.tenants.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </span>
                    <span>Clients &amp; Subscriptions</span>
                </a>

                <a href="{{ route('admin.settings.index') }}"
                    class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                    <span>Home Page Settings</span>
                </a>

                {{-- DRIVER PANEL --}}
                @elseif(auth()->user()->hasRole('Driver'))

                <div class="nav-group-label">Driver Menu</div>

                <a href="{{ route('driver.dashboard') }}"
                    class="nav-link {{ request()->routeIs('driver.dashboard') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                    </span>
                    <span>My Dashboard</span>
                </a>

                <a href="{{ route('driver.pos') }}"
                    class="nav-link {{ request()->routeIs('driver.pos*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                    <span>Sell Products (POS)</span>
                </a>

                <a href="{{ route('driver.sales') }}"
                    class="nav-link {{ request()->routeIs('driver.sales*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </span>
                    <span>My Sales</span>
                </a>

                @if($canModule('returns'))
                <a href="{{ route('sale-returns.index') }}"
                    class="nav-link {{ request()->routeIs('sale-returns.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                        </svg>
                    </span>
                    <span>Sale Returns</span>
                </a>
                @endif

                <a href="{{ route('driver.stock.index') }}"
                    class="nav-link {{ request()->routeIs('driver.stock.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </span>
                    <span>My Stock / Returns</span>
                </a>

                @if($canModule('baqaya'))
                <a href="{{ route('payments.index') }}"
                    class="nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </span>
                    <span>Payments Received</span>
                </a>
                @endif

                @else

                {{-- 1. TOP DEDICATED POS AREA (CREATE & HISTORY) --}}
                @if($canPerm('view sales') && $canModule('pos'))
                <div class="nav-group-label">POS &amp; Billing</div>

                <a href="{{ route('sales.create') }}"
                    class="nav-link {{ request()->routeIs('sales.create') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5m1.6 8l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                    <span>Create Sale (POS)</span>
                </a>

                <a href="{{ route('sales.index') }}"
                    class="nav-link {{ request()->routeIs('sales.index', 'sales.show') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </span>
                    <span>Sales History</span>
                </a>

                @if($canModule('offline') && $canPerm('view stock'))
                <a href="{{ route('offline-reviews.index') }}"
                    class="nav-link {{ request()->routeIs('offline-reviews.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <span class="flex items-center gap-2">Offline Reviews
                        @if($offlinePendingReviews > 0)
                            <span class="px-2 py-0.5 rounded-full bg-[#E11D2E] text-white text-[10px] font-black">{{ $offlinePendingReviews }}</span>
                        @endif
                    </span>
                </a>
                @endif

                @if($canModule('offline') && $canPerm('view stock'))
                <a href="{{ route('offline-sync-history.index') }}"
                    class="nav-link {{ request()->routeIs('offline-sync-history.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </span>
                    <span>Sync History</span>
                </a>
                @endif

                @if($canModule('offline') && $canPerm('view reports'))
                <a href="{{ route('offline-reports.index') }}"
                    class="nav-link {{ request()->routeIs('offline-reports.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <span>Offline Reports</span>
                </a>
                @endif
                @endif
                <div class="nav-group-label">Overview</div>

                <a href="{{ route('dashboard') }}"
                    class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                    </span>
                    <span>Dashboard</span>
                </a>

                {{-- 3. DAILY ACCOUNTS, RECOVERY & OPERATIONS --}}
                @php
                    $showAccountsOps = ($canPerm(['view baqaya', 'view customers', 'view shops']) && $canModule('baqaya'))
                        || ($canPerm('view sale returns') && $canModule('returns'))
                        || ($canPerm('view purchases') && $canModule('purchases'))
                        || ($canPerm('view expenses') && $canModule('expenses'));
                @endphp
                @if($showAccountsOps)
                <div class="nav-group-label">Daily Accounts &amp; Ops</div>

                @if($canPerm('view baqaya') && $canModule('baqaya'))
                <a href="{{ route('payments.index') }}"
                    class="nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </span>
                    <span>Payments Received</span>
                </a>

                <a href="{{ route('baqaya.index') }}"
                    class="nav-link {{ request()->routeIs('baqaya.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </span>
                    <span>Baqaya (Udhaar)</span>
                </a>
                @endif

                @if($canPerm(['view customers', 'view shops', 'view baqaya']) && $canModule('baqaya'))
                <a href="{{ route('customers.index') }}"
                    class="nav-link {{ request()->routeIs('customers.index', 'customers.create', 'customers.edit') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                    <span>Customers</span>
                </a>

                <a href="{{ route('customers.ledger.index') }}"
                    class="nav-link {{ request()->routeIs('customers.ledger*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </span>
                    <span>Customers Ledger</span>
                </a>
                @endif

                @if($canPerm('view sale returns') && $canModule('returns'))
                <a href="{{ route('sale-returns.index') }}"
                    class="nav-link {{ request()->routeIs('sale-returns.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                        </svg>
                    </span>
                    <span>Sale Returns</span>
                </a>
                @endif

                @if($canPerm('view shop orders') && $canModule('shop_orders'))
                <a href="{{ route('shop-orders.index') }}"
                    class="nav-link {{ request()->routeIs('shop-orders.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </span>
                    <span class="flex items-center gap-2">Shop Orders
                        <span id="shop-orders-pending-badge" class="px-2 py-0.5 rounded-full bg-[#E11D2E] text-white text-[10px] font-black" @if($shopOrdersPending === 0) style="display:none" @endif>{{ $shopOrdersPending }}</span>
                    </span>
                </a>
                @endif

                @if($canPerm('view purchases') && $canModule('purchases'))
                <a href="{{ route('purchases.index') }}"
                    class="nav-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </span>
                    <span>Purchases</span>
                </a>

                @if($canPerm('view purchase returns'))
                <a href="{{ route('purchase-returns.index') }}"
                    class="nav-link {{ request()->routeIs('purchase-returns.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                        </svg>
                    </span>
                    <span>Purchase Returns</span>
                </a>
                @endif

                <a href="{{ route('suppliers.index') }}"
                    class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </span>
                    <span>Suppliers</span>
                </a>
                @endif

                @if($canPerm('view expenses') && $canModule('expenses'))
                <a href="{{ route('expenses.index') }}"
                    class="nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                    </span>
                    <span>Expenses</span>
                </a>
                @endif
                @endif

                {{-- 4. INVENTORY & FLEET --}}
                @php
                    $showInvFleet = ($canPerm(['view stock', 'view products', 'view warehouses']) && $canModule('inventory'))
                        || ($canPerm(['view assign-stock', 'view vehicles']) && $canModule('fleet'));
                @endphp
                @if($showInvFleet)
                <div class="nav-group-label">Inventory &amp; Fleet</div>

                @if($canPerm('view stock') && $canModule('inventory'))
                <a href="{{ route('stocks.index') }}"
                    class="nav-link {{ request()->routeIs('stocks.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                        </svg>
                    </span>
                    <span>Stock</span>
                </a>
                @endif

                @if($canPerm('view products') && $canModule('inventory'))
                <a href="{{ route('products.index') }}"
                    class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
                        </svg>
                    </span>
                    <span>Products</span>
                </a>
                @endif

                @if($canPerm('view assign-stock') && $canModule('fleet'))
                <a href="{{ route('stock-assignments.index') }}"
                    class="nav-link {{ request()->routeIs('stock-assignments.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                    </span>
                    <span>Stock Assignments</span>
                </a>
                @endif

                @if($canPerm('view vehicles') && $canModule('fleet'))
                <a href="{{ route('vehicles.index') }}"
                    class="nav-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1" />
                        </svg>
                    </span>
                    <span>Vehicles</span>
                </a>
                @endif

                @if($canPerm('view warehouses') && $canModule('inventory'))
                <a href="{{ route('warehouses.index') }}"
                    class="nav-link {{ request()->routeIs('warehouses.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21V9l9-6 9 6v12M9 21v-7h6v7" />
                        </svg>
                    </span>
                    <span>Warehouses</span>
                </a>

                <a href="{{ route('locations.index') }}"
                    class="nav-link {{ request()->routeIs('locations.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                    <span>All Locations</span>
                </a>
                @endif

                @if($canPerm('view products') && $canModule('inventory'))
                <a href="{{ route('categories.index') }}"
                    class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                    </span>
                    <span>Categories</span>
                </a>

                <a href="{{ route('units.index') }}"
                    class="nav-link {{ request()->routeIs('units.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                        </svg>
                    </span>
                    <span>Units</span>
                </a>
                @endif
                @endif

                {{-- 5. REPORTS --}}
                @if($canPerm('view reports') && $canModule('reports'))
                <div class="nav-group-label">Reports</div>

                <a href="{{ route('reports.daily.index') }}"
                    class="nav-link {{ request()->routeIs('reports.daily.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <span>Daily Operations (Roznamcha)</span>
                </a>

                <a href="{{ route('reports.sales.index') }}"
                    class="nav-link {{ request()->routeIs('reports.sales.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                        </svg>
                    </span>
                    <span>Sales Reports</span>
                </a>

                <a href="{{ route('reports.stock.index') }}"
                    class="nav-link {{ request()->routeIs('reports.stock.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </span>
                    <span>Stock Reports</span>
                </a>

                @can('view profit reports')
                <a href="{{ route('reports.profit.index') }}"
                    class="nav-link {{ request()->routeIs('reports.profit.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span>Profit Report</span>
                </a>
                @endcan
                @endif

                {{-- 6. DRIVERS, USERS, BACKUPS & SETTINGS --}}
                <div class="nav-group-label">Administration</div>

                @if($canPerm('view drivers') && $canModule('drivers'))
                <a href="{{ route('drivers.index') }}"
                    class="nav-link {{ request()->routeIs('drivers.index', 'drivers.show') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </span>
                    <span>Drivers Overview</span>
                </a>

                <a href="{{ route('drivers.ledger') }}"
                    class="nav-link {{ request()->routeIs('drivers.ledger*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </span>
                    <span>Driver Customers Ledger</span>
                </a>
                @endif

                @if($tenant && $tenant->isMultiBranch() && $canPerm('manage branches'))
                <a href="{{ route('branches.index') }}"
                    class="nav-link {{ request()->routeIs('branches.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5" />
                        </svg>
                    </span>
                    <span>Branches</span>
                </a>
                @endif

                @if($canPerm('view users') && $canModule('users'))
                <a href="{{ route('users.index') }}"
                    class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197" />
                        </svg>
                    </span>
                    <span>Staff &amp; Accounts</span>
                </a>
                @endif

                @if($canPerm('view roles') && $canModule('users'))
                <a href="{{ route('roles.index') }}"
                    class="nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </span>
                    <span>Roles &amp; Permissions</span>
                </a>
                @endif

                @if($canPerm('view users') && $canModule('users'))
                <a href="{{ route('activity-logs.index') }}"
                    class="nav-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span>Activity Log</span>
                </a>
                @endif

                @if($canPerm('view backups') && $canModule('backups'))
                <a href="{{ route('backups.index') }}"
                    class="nav-link {{ request()->routeIs('backups.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                        </svg>
                    </span>
                    <span>Auto Backups</span>
                </a>

                <a href="{{ route('admin.system-task-settings.index') }}"
                    class="nav-link {{ request()->routeIs('admin.system-task-settings.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                    <span>System Settings</span>
                </a>
                @endif

                <a href="{{ route('profile.edit') }}"
                    class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <span class="nav-link-icon-wrap">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </span>
                    <span>Profile</span>
                </a>

                @endif

                @endauth

            </nav>

            {{-- SIDEBAR USER PROFILE --}}
            @auth

            <div class="relative border-t border-white/20 p-3 shrink-0">

                <div class="sidebar-user flex items-center gap-3 px-3 py-2.5 rounded-xl transition">

                    @if($authUser->avatarUrl())
                        <img src="{{ $authUser->avatarUrl() }}"
                             alt="{{ $authUser->name }}"
                             class="w-10 h-10 rounded-full object-cover shadow-md shrink-0 ring-2 ring-white/40">
                    @else
                        <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center font-black text-base text-[#0A2540] shadow-md shrink-0">
                            {{ strtoupper(substr($authUser->name, 0, 1)) }}
                        </div>
                    @endif

                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-bold truncate text-white">
                            {{ $authUser->name }}
                        </div>

                        <div class="text-[11px] text-white/80 truncate">
                            {{ $authUser->email ?? ($authUser->roles->first()->name ?? 'User') }}
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button type="submit"
                            class="w-8 h-8 flex items-center justify-center rounded-lg text-white/80 hover:bg-white/20 hover:text-white transition"
                            title="Sign Out">

                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>

                        </button>
                    </form>

                </div>
            </div>

            @endauth

        </aside>

        {{-- MOBILE SIDEBAR OVERLAY --}}
        <div id="sidebar-overlay"
            onclick="toggleSidebar()"
            class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden lg:hidden">
        </div>
        @endunless

        {{-- MAIN AREA --}}
        <div class="flex-1 flex flex-col {{ $isProductsNoSidebarPage ? '' : 'lg:pl-64' }} min-w-0">

            {{-- LOCKED NON-SHRINKING TOPBAR --}}
            <header class="topbar-gold sticky top-0 z-30 shrink-0">

                @if($isDriverRole)
                {{-- DRIVER MOBILE TOP BAR (Matches clean mobile app design) --}}
                <div class="lg:hidden flex items-center justify-between gap-2 h-14 px-4 bg-white">
                    <div class="flex items-center gap-2 min-w-0">
                        <a href="{{ route('driver.dashboard') }}" class="drv-store-badge">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1.5-4.5A1 1 0 015.45 4h13.1a1 1 0 01.95.5L21 9m-18 0h18M4 9v10a1 1 0 001 1h14a1 1 0 001-1V9M9 20v-6h6v6"/>
                            </svg>
                        </a>
                        <a href="{{ route('driver.dashboard') }}" class="drv-brand-title truncate">
                            {{ $brandFullName }}
                        </a>
                        @if(session()->has('impersonate'))
                            <a href="{{ route('impersonate.leave') }}"
                               class="px-2 py-0.5 rounded-full bg-red-50 border border-red-200 text-[#E11D2E] text-[10px] font-black shrink-0">
                                Exit Driver
                            </a>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('driver.stock.index') }}"
                           title="Vehicle Stock"
                           class="w-9 h-9 rounded-full flex items-center justify-center text-slate-600 hover:bg-slate-100 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </a>
                        <button type="button" onclick="openDriverMenuSheet()"
                                title="Menu & Settings"
                                class="w-9 h-9 rounded-full flex items-center justify-center text-slate-600 hover:bg-slate-100 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </button>
                    </div>
                </div>
                @endif

                <div class="{{ $isDriverRole ? 'hidden lg:flex' : 'flex' }} items-center justify-between gap-3 h-16 px-4 sm:px-6 lg:px-8">

                    <div class="flex items-center gap-3 min-w-0">

                        @unless($isProductsNoSidebarPage)
                        <button onclick="toggleSidebar()"
                            class="lg:hidden w-10 h-10 flex items-center justify-center rounded-lg bg-red-700 hover:bg-red-800 text-white transition shrink-0">

                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>

                        </button>
                        @endunless

                        <div class="lg:hidden font-black text-[#E11D2E] text-lg truncate">
                            {{ $brandFullName }}
                        </div>

                        <div class="topbar-brand-desktop items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-[#E11D2E] text-white flex items-center justify-center shadow-sm shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-black text-[#0A2540] leading-tight truncate">{{ $brandFullName }}</div>
                                <div class="text-[11px] font-semibold text-slate-500 leading-tight truncate">{{ $panelLabel }}</div>
                            </div>
                        </div>

                    </div>

                    @auth

                    {{-- NON-SHRINKING TOP-RIGHT USER PROFILE DROPDOWN --}}
                    <nav class="flex items-center gap-2 shrink-0">

                        <div class="relative shrink-0" x-data="{ open: false }" @click.outside="open = false">

                            <button @click="open = !open"
                                class="flex items-center gap-2 sm:gap-3 px-2 sm:px-3 py-2 rounded-lg hover:bg-red-50 transition shrink-0">

                                @if($authUser->avatarUrl())
                                    <img src="{{ $authUser->avatarUrl() }}"
                                         alt="{{ $authUser->name }}"
                                         class="w-9 h-9 rounded-full object-cover shadow-md shrink-0 ring-2 ring-red-200">
                                @else
                                    <div class="w-9 h-9 bg-red-700 rounded-full flex items-center justify-center font-black text-white text-sm shadow-md shrink-0">
                                        {{ strtoupper(substr($authUser->name, 0, 1)) }}
                                    </div>
                                @endif

                                <div class="hidden md:block text-left whitespace-nowrap">

                                    <div class="text-sm font-black text-gray-800">
                                        {{ $authUser->name }}
                                    </div>

                                    <div class="text-[11px] text-red-700 font-bold">
                                        {{ $authUser->roles->first()->name ?? 'User' }}
                                    </div>

                                </div>

                                <svg class="w-4 h-4 text-red-700 hidden md:block shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>

                            </button>

                            <div x-show="open"
                                x-transition.opacity.duration.200ms
                                class="absolute right-0 mt-2 w-64 bg-white rounded-xl shadow-2xl border border-gray-200 overflow-hidden z-50"
                                style="display:none;">

                                <div class="px-4 py-3 bg-red-50 border-b border-red-100">

                                    <div class="text-sm font-black text-gray-900 truncate">
                                        {{ $authUser->name }}
                                    </div>

                                    <div class="text-xs text-gray-500 truncate">
                                        {{ $authUser->email }}
                                    </div>

                                </div>

                                <div class="py-1">

                                    <a href="{{ route('profile.edit') }}"
                                        class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-red-50 hover:text-red-700 transition font-bold">
                                        My Profile &amp; Photo
                                    </a>

                                    <a href="{{ $dashUrl }}"
                                        class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-red-50 hover:text-red-700 transition font-bold">
                                        Dashboard
                                    </a>

                                    <a href="{{ route('home') }}"
                                        class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-red-50 hover:text-red-700 transition font-bold">
                                        Public Home Page
                                    </a>

                                    @if($isSuperAdmin)
                                    <a href="{{ route('admin.settings.index') }}"
                                        class="flex items-center gap-3 px-4 py-2.5 text-sm text-[#0A2540] hover:bg-red-50 hover:text-red-700 transition font-bold">
                                        Home Page Settings
                                    </a>
                                    @endif

                                </div>

                                {{-- CLIENT IMPERSONATION (Never shown to Super Admin) --}}
                                @if(session()->has('impersonate'))

                                <div class="border-t border-gray-100"></div>

                                <a href="{{ route('impersonate.leave') }}"
                                    class="flex items-center gap-3 px-4 py-3 text-sm text-red-700 hover:bg-red-50 transition font-black">
                                    Leave Account (Back to Admin)
                                </a>

                                @elseif(!$isSuperAdmin && $authUser->hasRole('Admin'))

                                <div class="border-t border-gray-100"></div>

                                <div class="px-4 py-2 text-[10px] text-red-700 font-black uppercase tracking-widest bg-red-50">
                                    Login as Staff
                                </div>

                                <div class="max-h-56 overflow-y-auto">

                                    @php
                                        $impersonateUsers = \App\Models\User::where('id', '!=', auth()->id())
                                            ->where('is_active', true)
                                            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
                                            ->when($authUser->tenant_id !== null, fn ($q) => $q->where('tenant_id', $authUser->tenant_id))
                                            ->with('roles')
                                            ->orderBy('name')
                                            ->get();
                                    @endphp

                                    @forelse($impersonateUsers as $staffUser)

                                    <a href="{{ route('impersonate', $staffUser->id) }}"
                                        class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-red-50 hover:text-red-700 transition font-bold">

                                        <span class="w-7 h-7 rounded-full bg-red-100 text-red-700 text-xs font-black flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($staffUser->name, 0, 1)) }}
                                        </span>

                                        <span class="truncate flex-1">
                                            {{ $staffUser->name }}
                                        </span>

                                        <span class="text-[9px] font-black uppercase px-1.5 py-0.5 rounded bg-red-50 text-red-700">
                                            {{ $staffUser->roles->first()->name ?? 'User' }}
                                        </span>

                                    </a>

                                    @empty

                                    <div class="px-4 py-3 text-xs text-gray-400 font-semibold text-center">
                                        No active staff accounts found
                                    </div>

                                    @endforelse

                                </div>

                                @endif

                                {{-- SIGN OUT --}}
                                <div class="border-t border-gray-200">

                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf

                                        <button type="submit"
                                            class="w-full flex items-center gap-3 px-4 py-3 text-sm text-red-700 hover:bg-red-50 transition font-black">

                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                            </svg>

                                            Sign Out

                                        </button>
                                    </form>

                                </div>

                            </div>
                        </div>

                    </nav>

                    @endauth

                </div>

            </header>

            @if($driverOfflineEnabled)
                <div id="drv-offline-slot"></div>
                <script src="{{ asset('js/driver-offline.js') }}?v=7"></script>
            @elseif($isDriverRole)
                <script>
                    if ('serviceWorker' in navigator) {
                        navigator.serviceWorker.getRegistrations().then(function(regs) {
                            regs.forEach(function(r) {
                                if (r.active && r.active.scriptURL && r.active.scriptURL.indexOf('driver-sw.js') !== -1) {
                                    r.unregister();
                                }
                            });
                        }).catch(function(){});
                    }
                    if ('caches' in window) {
                        caches.keys().then(function(keys) {
                            keys.forEach(function(k) {
                                if (k.indexOf('jt-driver-') === 0) caches.delete(k);
                            });
                        }).catch(function(){});
                    }
                </script>
            @endif

            @if($mainOfflineEnabled)
                <div id="main-offline-slot"></div>
                <script src="{{ asset('js/main-offline.js') }}?v=4"></script>
            @endif

            @if(isset($tenantGraceWarning))
                <div class="bg-amber-50 border-b border-amber-200 px-4 sm:px-8 py-2.5 text-xs font-bold text-amber-900 flex items-center justify-between gap-2 flex-wrap">
                    <span>
                        ⚠️ Subscription Grace Period: Your plan expired on {{ $tenantGraceWarning['expired_at']?->format('d M Y') }}.
                        {{ $tenantGraceWarning['days_left'] }} day(s) remaining before suspension (ends {{ $tenantGraceWarning['grace_ends_at']?->format('d M Y') }}).
                    </span>
                </div>
            @endif

            {{-- PAGE HEADER --}}
            @isset($header)

            <header class="page-header {{ ($isDriverRole || $isAdmMobileAppPage) ? 'hidden lg:block' : '' }}">

                <div class="{{ $isProductsNoSidebarPage ? 'max-w-none' : 'max-w-7xl' }} mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>

            </header>

            @if($driverOfflineEnabled)
                <div id="drv-offline-slot"></div>
                <script src="{{ asset('js/driver-offline.js') }}?v=7"></script>
            @elseif($isDriverRole)
                <script>
                    if ('serviceWorker' in navigator) {
                        navigator.serviceWorker.getRegistrations().then(function(regs) {
                            regs.forEach(function(r) {
                                if (r.active && r.active.scriptURL && r.active.scriptURL.indexOf('driver-sw.js') !== -1) {
                                    r.unregister();
                                }
                            });
                        }).catch(function(){});
                    }
                    if ('caches' in window) {
                        caches.keys().then(function(keys) {
                            keys.forEach(function(k) {
                                if (k.indexOf('jt-driver-') === 0) caches.delete(k);
                            });
                        }).catch(function(){});
                    }
                </script>
            @endif

            @endisset

            {{-- MAIN CONTENT --}}
            <main class="flex-1 min-w-0">

                <div class="content-white">
                    {{ $slot }}
                </div>

            </main>

        </div>

    </div>

    {{-- SIDEBAR JAVASCRIPT --}}
    <script>
        function toggleSidebar() {

            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');

            if (!sidebar || !overlay) return;

            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');

        }

        document.addEventListener('DOMContentLoaded', function() {

            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const nav = document.getElementById('sidebar-nav');

            // Products index par sidebar nahi hota — baqi script rukay baghair chalti rahe.
            if (!sidebar || !overlay || !nav) return;

            // Scroll sidebar to the active link on page load.
            const activeLink = nav.querySelector('.nav-link.active');
            if (activeLink) {
                setTimeout(function() {
                    const navRect = nav.getBoundingClientRect();
                    const linkRect = activeLink.getBoundingClientRect();

                    if (linkRect.top < navRect.top || linkRect.bottom > navRect.bottom) {
                        nav.scrollTop +=
                            linkRect.top -
                            navRect.top -
                            (nav.clientHeight / 2) +
                            (linkRect.height / 2);
                    }
                }, 120);
            }

            // Close mobile sidebar after clicking a navigation link.
            nav.querySelectorAll('a').forEach(link => {

                link.addEventListener('click', function() {

                    if (window.innerWidth < 1024) {

                        sidebar.classList.add('-translate-x-full');
                        overlay.classList.add('hidden');

                    }

                });

            });

            // Close sidebar with Escape key.
            document.addEventListener('keydown', function(event) {

                if (event.key === 'Escape' && window.innerWidth < 1024) {

                    sidebar.classList.add('-translate-x-full');
                    overlay.classList.add('hidden');

                }

            });

        });
    </script>

    {{-- Live search (server-side, poori entries) + S.No har table mein --}}
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // ---- S.No: jahan na ho wahan first column add, page 2 par 101 se ----
        document.querySelectorAll('table').forEach(function (table) {
            if (table.dataset.noSno !== undefined) return;
            var headRow = table.querySelector('thead tr');
            if (!headRow || !headRow.children.length) return;
            var firstHead = (headRow.children[0].textContent || '').trim().toLowerCase();
            if (firstHead === 's.no' || firstHead === 'sno' || firstHead === '#' || firstHead === 'sr' || firstHead === 'sr.') return;
            var offset = 0;
            var showing = document.body.textContent.match(/Showing\s+(\d+)\s+to\s+\d+\s+of/);
            if (showing) offset = parseInt(showing[1], 10) - 1;
            var th = document.createElement('th');
            th.textContent = 'S.No';
            th.className = headRow.children[0].className;
            headRow.insertBefore(th, headRow.children[0]);
            var n = offset;
            table.querySelectorAll('tbody tr').forEach(function (row) {
                if (!row.children.length) return;
                if (row.children.length === 1 && row.children[0].hasAttribute('colspan')) {
                    row.children[0].setAttribute('colspan', parseInt(row.children[0].getAttribute('colspan'), 10) + 1);
                    return;
                }
                n++;
                var td = document.createElement('td');
                td.textContent = n;
                td.className = 'px-4 py-3 text-xs font-bold text-slate-500 tabular-nums';
                row.insertBefore(td, row.children[0]);
            });
        });

        // ---- Live search: typing par server search, first page se ----
        var params = new URLSearchParams(window.location.search);
        var indexPaths = ['products','customers','suppliers','purchases','sales','sale-returns','purchase-returns','expenses','vehicles','warehouses','locations','branches','categories','units','users','roles','backups','payments','baqaya','stocks','stock-assignments','shop-orders','activity-logs','offline-reviews','offline-sync-history','customer-statements','driver-monitor','prices'];
        var segments = window.location.pathname.split('/').filter(Boolean);
        var isIndex = indexPaths.indexOf(segments[segments.length - 1]) !== -1;
        if (!isIndex) return;

        var inputs = Array.prototype.slice.call(document.querySelectorAll('input[type="text"], input[type="search"], input:not([type])')).filter(function (el) {
            var hint = ((el.name || '') + ' ' + (el.id || '') + ' ' + (el.placeholder || '')).toLowerCase();
            return hint.indexOf('search') !== -1;
        });
        if (!inputs.length) {
            var box = document.createElement('div');
            box.className = 'mb-4';
            box.innerHTML = '<input type="text" name="search" data-live-search placeholder="Live search..." class="w-full max-w-md px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-white text-sm font-medium">';
            var table = document.querySelector('table');
            if (table) {
                var wrap = table.closest('div');
                (wrap && wrap.parentNode ? wrap.parentNode : document.body).insertBefore(box, wrap || table);
                inputs = [box.querySelector('input')];
            }
        }
        inputs.forEach(function (input) {
            if (params.has('search') && !input.value) input.value = params.get('search');
            var timer = null;
            document.addEventListener('input', function (event) {
                if (event.target !== input) return;
                event.stopPropagation();
                clearTimeout(timer);
                timer = setTimeout(function () {
                    var next = new URLSearchParams(window.location.search);
                    var value = input.value.trim();
                    if (value) next.set('search', value); else next.delete('search');
                    Array.from(next.keys()).forEach(function (key) {
                        if (key === 'page' || /_page$/.test(key)) next.delete(key);
                    });
                    window.location.search = next.toString();
                }, 450);
            }, true);
            if (params.has('search') && document.activeElement !== input && inputs[0] === input) {
                input.focus();
                var len = input.value.length;
                try { input.setSelectionRange(len, len); } catch (e) {}
            }
        });
    });
    </script>

    @stack('scripts')

    {{-- FIREBASE PUSH NOTIFICATIONS --}}
    @auth

    <script type="module">
        import {
            initializeApp
        } from "https://www.gstatic.com/firebasejs/9.0.0/firebase-app.js";

        import {
            getMessaging,
            getToken,
            onMessage
        } from "https://www.gstatic.com/firebasejs/9.0.0/firebase-messaging.js";

        const firebaseConfig = {

            apiKey: @json(config('services.firebase.api_key')),
            authDomain: @json(config('services.firebase.auth_domain')),
            projectId: @json(config('services.firebase.project_id')),
            storageBucket: @json(config('services.firebase.storage_bucket')),
            messagingSenderId: @json(config('services.firebase.messaging_sender_id')),
            appId: @json(config('services.firebase.app_id')),

        };

        const saveTokenUrl = @json(route('save.fcm.token'));

        const csrfToken = @json(csrf_token());

        const vapidKey = @json(config('services.firebase.vapid_key'));

        if (firebaseConfig.apiKey) {

            const app = initializeApp(firebaseConfig);

            const messaging = getMessaging(app);

            async function requestPermission() {

                try {

                    if (!('Notification' in window)) {

                        console.warn('This browser does not support notifications.');

                        return;

                    }

                    const permission = await Notification.requestPermission();

                    if (permission === 'granted') {

                        const token = await getToken(messaging, {
                            vapidKey: vapidKey
                        });

                        if (token) {

                            const response = await fetch(saveTokenUrl, {

                                method: 'POST',

                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken
                                },

                                body: JSON.stringify({
                                    token: token
                                })

                            });

                            if (!response.ok) {

                                console.error('FCM token could not be saved.');

                            } else {

                                console.log('FCM token saved successfully.');

                            }

                        }

                    }

                } catch (error) {

                    console.error('Firebase notification error:', error);

                }

            }

            // Receive foreground notifications.
            onMessage(messaging, (payload) => {

                const title = payload.notification?.title || @json($brandFullName);

                const body = payload.notification?.body || 'You have a new notification.';

                if (Notification.permission === 'granted') {

                    new Notification(title, {
                        body: body
                    });

                }

            });

            if (Notification.permission === 'granted') {

                requestPermission();

            } else if (Notification.permission !== 'denied') {

                requestPermission();

            }

        } else {

            console.warn('Firebase configuration is missing.');

        }
    </script>

    @endauth

    @if($isDriverRole)
        @php
            $drvTabOverview = request()->routeIs('driver.dashboard') && request('tab') === 'overview';
            $drvTabHome     = request()->routeIs('driver.dashboard') && !$drvTabOverview;
            $drvTabItems    = request()->routeIs('driver.stock.*');
            $drvTabPos      = request()->routeIs('driver.pos*');
        @endphp

        {{-- DRIVER FIXED MOBILE BOTTOM NAVIGATION BAR --}}
        <nav class="drv-bottom-nav" aria-label="Driver Mobile Navigation">
            <a href="{{ route('driver.dashboard') }}" class="drv-bnav-btn {{ $drvTabHome ? 'active' : '' }}">
                <span class="drv-bnav-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                </span>
                <span>HOME</span>
            </a>

            <a href="{{ route('driver.dashboard', ['tab' => 'overview']) }}" class="drv-bnav-btn {{ $drvTabOverview ? 'active' : '' }}">
                <span class="drv-bnav-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </span>
                <span>DASHBOARD</span>
            </a>

            <a href="{{ route('driver.pos') }}" class="drv-bnav-btn drv-bnav-pos {{ $drvTabPos ? 'active' : '' }}">
                <span class="drv-bnav-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
                <span>POS SALE</span>
            </a>

            <a href="{{ route('driver.stock.index') }}" class="drv-bnav-btn {{ $drvTabItems ? 'active' : '' }}">
                <span class="drv-bnav-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </span>
                <span>ITEMS</span>
            </a>

            <button type="button" onclick="openDriverMenuSheet()" class="drv-bnav-btn">
                <span class="drv-bnav-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </span>
                <span>MENU</span>
            </button>
        </nav>

        {{-- DRIVER MOBILE SLIDE-UP MENU SHEET --}}
        <div id="driver-menu-sheet"
             class="hidden fixed inset-0 z-50 lg:hidden bg-black/50 backdrop-blur-sm flex items-end"
             onclick="if(event.target === this) closeDriverMenuSheet()">
            <div class="drv-menu-sheet space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-[#0A2540] text-white font-black flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($authUser->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-black truncate" style="color:#0f172a;">{{ $authUser->name }}</div>
                            <div class="text-xs font-semibold text-slate-500 truncate">
                                {{ $authUser->vehicle?->plate_number ? 'Vehicle: ' . $authUser->vehicle->plate_number : $authUser->email }}
                            </div>
                        </div>
                    </div>
                    <button type="button" onclick="closeDriverMenuSheet()"
                            class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-black flex items-center justify-center">✕</button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    @if($authUser->vehicle)
                        <a href="{{ route('driver.pos') }}" class="flex items-center gap-2 p-3 rounded-xl bg-red-50 border border-red-200 text-[#E11D2E] font-black text-xs">
                            <span>＋</span><span>New Sale (POS)</span>
                        </a>
                    @endif
                    <a href="{{ route('driver.sales') }}" class="flex items-center gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 font-bold text-xs" style="color:#0f172a;">
                        <span>🧾</span><span>My Sales</span>
                    </a>
                    <a href="{{ route('driver.stock.index') }}" class="flex items-center gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 font-bold text-xs" style="color:#0f172a;">
                        <span>📦</span><span>Vehicle Stock</span>
                    </a>
                    @if($canModule('returns'))
                        <a href="{{ route('sale-returns.index') }}" class="flex items-center gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 font-bold text-xs" style="color:#0f172a;">
                            <span>↩</span><span>Sale Returns</span>
                        </a>
                    @endif
                    @if($canModule('baqaya'))
                        <a href="{{ route('payments.index') }}" class="flex items-center gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 font-bold text-xs" style="color:#0f172a;">
                            <span>💵</span><span>Payments</span>
                        </a>
                        <a href="{{ route('baqaya.index') }}" class="flex items-center gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 font-bold text-xs" style="color:#0f172a;">
                            <span>📒</span><span>Baqaya Khata</span>
                        </a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 font-bold text-xs" style="color:#0f172a;">
                        <span>👤</span><span>My Profile</span>
                    </a>
                    <a href="{{ route('driver.dashboard', ['tab' => 'overview']) }}" class="flex items-center gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 font-bold text-xs" style="color:#0f172a;">
                        <span>📊</span><span>Driver Summary</span>
                    </a>
                    <button type="button" onclick="closeDriverMenuSheet(); if(window.JTThermalPrinter) window.JTThermalPrinter.openSettingsModal();"
                            class="flex items-center gap-2 p-3 rounded-xl bg-blue-50 border border-blue-200 font-black text-xs text-left" style="color:#0A2540;">
                        <span>🖨️</span><span data-jt-bt-badge>BT Printer Setup</span>
                    </button>
                    @if($driverOfflineEnabled)
                    <button type="button" onclick="closeDriverMenuSheet(); if(window.JTDriverOffline) window.JTDriverOffline.syncNow(false);"
                            class="flex items-center gap-2 p-3 rounded-xl bg-green-50 border border-green-200 font-black text-xs text-left" style="color:#007A3D;">
                        <span>🔄</span><span>Sync Offline Data</span>
                    </button>
                    @endif
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center gap-2">
                    @if(session()->has('impersonate'))
                        <a href="{{ route('impersonate.leave') }}"
                           class="flex-1 text-center py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 font-black text-xs">
                            Back to Admin
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button type="submit"
                                class="w-full py-3 rounded-xl bg-[#E11D2E] text-white font-black text-xs">
                            Sign Out
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <script>
            function openDriverMenuSheet() {
                document.getElementById('driver-menu-sheet')?.classList.remove('hidden');
            }
            function closeDriverMenuSheet() {
                document.getElementById('driver-menu-sheet')?.classList.add('hidden');
            }
        </script>
    @endif

    @if($isAdminMobile)
        @php
            $admTabAnalytics = request()->routeIs('dashboard') && request('tab') === 'analytics';
            $admTabHome      = request()->routeIs('dashboard') && !$admTabAnalytics;
            $admTabSales     = request()->routeIs('sales.index', 'sales.show');
            $admCanPos       = $canPerm('view sales') && $canModule('pos');
        @endphp

        {{-- ADMIN FIXED MOBILE BOTTOM NAVIGATION BAR (< 1024px ONLY) --}}
        <nav class="drv-bottom-nav" aria-label="Admin Mobile Navigation">
            <a href="{{ route('dashboard') }}" class="drv-bnav-btn {{ $admTabHome ? 'active' : '' }}">
                <span class="drv-bnav-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                </span>
                <span>HOME</span>
            </a>

            <a href="{{ route('dashboard', ['tab' => 'analytics']) }}" class="drv-bnav-btn {{ $admTabAnalytics ? 'active' : '' }}">
                <span class="drv-bnav-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </span>
                <span>DASHBOARD</span>
            </a>

            @if($admCanPos)
                <a href="{{ route('sales.create') }}" class="drv-bnav-btn drv-bnav-pos">
                    <span class="drv-bnav-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </span>
                    <span>POS SALE</span>
                </a>
            @else
                <a href="{{ route('profile.edit') }}" class="drv-bnav-btn">
                    <span class="drv-bnav-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </span>
                    <span>PROFILE</span>
                </a>
            @endif

            <a href="{{ $admCanPos ? route('sales.index') : route('reports.daily.index') }}" class="drv-bnav-btn {{ $admTabSales ? 'active' : '' }}">
                <span class="drv-bnav-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </span>
                <span>{{ $admCanPos ? 'SALES' : 'REPORTS' }}</span>
            </a>

            @unless($isProductsNoSidebarPage)
            <button type="button" onclick="toggleSidebar()" class="drv-bnav-btn">
                <span class="drv-bnav-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </span>
                <span>MENU</span>
            </button>
            @endunless
        </nav>
    @endif

    <x-security-guard />
</body>

</html>