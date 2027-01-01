@php
    $pBrand = \App\Models\SiteSetting::getPlatformBrand();
    $pFavicon = $pBrand['favicon'] ?: 'images/favicon.png';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Access Restricted' }} — {{ $pBrand['full_name'] }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ route('favicon.circle') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,600,700,800,900&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F1F5F9] text-[#0A2540] min-h-screen flex items-center justify-center p-4 font-sans antialiased">
    <div class="w-full max-w-lg bg-white rounded-3xl border border-slate-200 shadow-2xl overflow-hidden">
        <div class="h-2 bg-gradient-to-r from-[#E11D2E] via-[#0A2540] to-[#00A651]"></div>
        <div class="p-8 text-center">
            <div class="w-16 h-16 mx-auto mb-5 rounded-2xl bg-red-50 border border-red-200 text-[#E11D2E] flex items-center justify-center shadow-sm">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                </svg>
            </div>

            <span class="inline-block px-3 py-1 rounded-full bg-red-50 text-[#E11D2E] border border-red-200 text-[11px] font-black uppercase tracking-widest mb-3">
                {{ $tenant?->name ?? 'Account Notice' }}
            </span>

            <h1 class="text-2xl font-black text-[#0A2540] mb-3">{{ $title ?? 'Access Restricted' }}</h1>
            <p class="text-sm text-slate-600 leading-relaxed mb-6">{{ $message }}</p>

            @if($tenant && $tenant->subscription_expires_at)
                <div class="bg-[#F1F5F9] rounded-xl border border-slate-200 p-3.5 text-xs text-slate-600 mb-6">
                    Expiry Date: <strong class="text-[#0A2540]">{{ $tenant->subscription_expires_at->format('d M, Y') }}</strong>
                    @if($tenant->graceEndsAt())
                        &middot; Grace Ended: <strong class="text-[#E11D2E]">{{ $tenant->graceEndsAt()->format('d M, Y') }}</strong>
                    @endif
                </div>
            @endif

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ url('/') }}" class="px-5 py-2.5 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white font-bold text-sm transition">
                    Return to Home
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-[#E11D2E] hover:bg-[#B80A1A] text-white font-bold text-sm transition">
                        Sign Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
