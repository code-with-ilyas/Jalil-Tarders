@php
    if (!isset($brandSettings)) {
        if (auth()->check() && auth()->user()->isSuperAdmin()) {
            $brandSettings = \App\Models\SiteSetting::getPlatformBrand();
        } else {
            $brandSettings = \App\Models\SiteSetting::getForTenant(auth()->check() ? auth()->user()->tenant_id : null);
        }
    }
    $brandName    = trim((string) ($brandSettings['brand_name'] ?? 'Jalil'));
    $brandAccent  = trim((string) (array_key_exists('brand_accent', $brandSettings) ? $brandSettings['brand_accent'] : 'Traders'));
    $brandTagline = trim((string) ($brandSettings['brand_tagline'] ?? 'Wholesale & Retail ERP'));
    $brandLogo    = trim((string) ($brandSettings['brand_logo'] ?? ''));
    $initials     = strtoupper(substr($brandName ?: 'S', 0, 1) . substr($brandAccent !== '' ? $brandAccent : ($brandName ?: 'A'), 0, 1));
    $logoUrl      = $brandLogo !== '' ? (str_starts_with($brandLogo, 'http') ? $brandLogo : asset($brandLogo)) : null;
    $subLabel     = $panelLabel ?? $brandTagline;
@endphp

<a href="{{ $href ?? url('/') }}" class="flex items-center gap-3 group min-w-0 flex-1">
    <div class="relative w-10 h-10 rounded-xl bg-white overflow-hidden ring-2 ring-white/30 group-hover:ring-white transition-all duration-300 shadow-md shrink-0 flex items-center justify-center">
        @if($logoUrl)
            <img src="{{ $logoUrl }}"
                 alt="{{ $brandName }} {{ $brandAccent }}"
                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <span style="display:none;" class="w-full h-full items-center justify-center text-[#C81020] font-black text-sm">{{ $initials }}</span>
        @else
            <span class="text-[#C81020] font-black text-sm">{{ $initials }}</span>
        @endif
    </div>

    <div class="min-w-0 flex-1">
        <div class="font-black text-base leading-none tracking-tight text-white truncate">
            {{ $brandName }}@if($brandAccent !== '') {{ $brandAccent }}@endif
        </div>
        <div class="text-[10px] text-white/80 font-bold tracking-[0.16em] uppercase mt-1 truncate">
            {{ $subLabel }}
        </div>
    </div>
</a>
