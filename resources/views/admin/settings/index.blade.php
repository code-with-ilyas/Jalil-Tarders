<x-app-layout>
    @php
        $previewUrl = $selectedTenant
            ? url('/?client=' . $selectedTenant->slug)
            : url('/');
    @endphp

    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Home Page &amp; Branding Studio</h2>
                <p class="text-sm text-slate-500 mt-1">
                    Manage your Super Admin platform identity, white-label client logos, home page visuals &amp; global contact sync
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 bg-white hover:bg-slate-50 text-[#0A2540] border border-slate-300 px-4 py-2 rounded-xl font-bold text-xs sm:text-sm transition shadow-sm">
                    <svg class="w-4 h-4 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    Open {{ $selectedTenant ? 'Client' : 'Main' }} Home ↗
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-xl text-sm font-semibold shadow-sm">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ═════════════ TOP BAR (NOT STICKY — scrolls away normally) ═════════════ --}}
        <div class="bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="p-4 sm:p-5 space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <label for="tenant_selector" class="block text-[11px] font-black uppercase tracking-wider text-[#0A2540] mb-1">
                            Select Account / Client Scope
                        </label>
                        <select id="tenant_selector"
                                onchange="window.location.href = this.value;"
                                class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 text-sm font-bold text-[#0A2540]">
                            <option value="{{ route('admin.settings.index') }}" {{ $scopeMode === 'super_admin' ? 'selected' : '' }}>
                                👑 Super Admin Account (Your Sidebar Theme &amp; Logged-In Super Admin Home)
                            </option>
                            <option value="{{ route('admin.settings.index', ['scope' => 'global']) }}" {{ $scopeMode === 'global' ? 'selected' : '' }}>
                                🌐 Default Public Home (Jalil Traders — Logged Out / &amp; New Client Fallback)
                            </option>
                            @foreach($tenants as $t)
                                <option value="{{ route('admin.settings.index', ['tenant_id' => $t->id]) }}"
                                        {{ $selectedTenant && $selectedTenant->id === $t->id ? 'selected' : '' }}>
                                    🏢 {{ $t->name }} — {{ $t->owner_name }} ({{ $t->email }}) | {{ ucfirst($t->mode) }} • {{ $t->branches_count }}/{{ $t->branchLimitLabel() }} • {{ $t->statusLabel() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs font-bold text-[#0A2540]">
                            <span id="unsaved-dot" class="w-2 h-2 rounded-full bg-[#00A651] shrink-0"></span>
                            <span id="unsaved-status-text">
                                @if($scopeMode === 'super_admin')
                                    Super Admin Account
                                @elseif($scopeMode === 'global')
                                    Public Default (Jalil Traders)
                                @else
                                    {{ $selectedTenant->name }}
                                @endif
                            </span>
                        </span>
                        <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-[#0A2540] px-3.5 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition">
                            Preview ↗
                        </a>
                        
                    </div>
                </div>

                @if($selectedTenant)
                    @php $status = $selectedTenant->statusLabel(); @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Company &amp; Owner</div>
                            <div class="font-black text-sm text-[#0A2540] mt-1 truncate">{{ $selectedTenant->name }}</div>
                            <div class="text-xs font-semibold text-slate-600 truncate">{{ $selectedTenant->owner_name }}</div>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Contact Details</div>
                            <div class="font-bold text-xs text-[#0A2540] mt-1 truncate">{{ $selectedTenant->email ?? '—' }}</div>
                            <div class="text-xs font-semibold text-slate-600 truncate mt-0.5">{{ $selectedTenant->phone ?? 'No phone' }}</div>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Mode &amp; Branches</div>
                            <div class="font-black text-sm text-[#0A2540] mt-1">{{ ucfirst($selectedTenant->mode) }} Branch Mode</div>
                            <div class="text-xs font-bold text-[#00A651]">{{ $selectedTenant->branches_count }} / {{ $selectedTenant->branchLimitLabel() }} Active Branches</div>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Status &amp; Plan</div>
                            <div class="font-black text-sm mt-1 {{ in_array($status, ['ACTIVE', 'LIFETIME']) ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">
                                {{ $status }}
                            </div>
                            <div class="text-xs font-semibold text-slate-600">
                                {{ $selectedTenant->isLifetime() ? 'Lifetime Plan' : ('Expires ' . ($selectedTenant->subscription_expires_at?->format('d M Y') ?? 'N/A')) }}
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-4 py-3 rounded-xl bg-green-50 border border-green-200 text-xs">
                        <div class="min-w-0 truncate">
                            <span class="font-black text-[#00A651] uppercase tracking-wider mr-2">Shareable Client URL:</span>
                            <a href="{{ url('/?client=' . $selectedTenant->slug) }}" target="_blank" class="font-mono font-bold text-[#0A2540] underline">
                                {{ url('/?client=' . $selectedTenant->slug) }}
                            </a>
                        </div>
                        <span class="text-[11px] font-bold text-slate-600 shrink-0">Changes apply to {{ $selectedTenant->name }} across Home, Receipts, Invoices &amp; Emails</span>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Editing Scope</div>
                            <div class="font-black text-sm text-[#0A2540] mt-1">Global Default</div>
                            <div class="text-xs font-semibold text-slate-600">Fallback for platform &amp; new clients</div>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Registered Clients</div>
                            <div class="font-black text-sm text-[#0A2540] mt-1">{{ $tenants->count() }} Tenants</div>
                            <div class="text-xs font-semibold text-slate-600">Select any client above to override</div>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Auto Contact Sync</div>
                            <div class="font-black text-sm text-[#00A651] mt-1">Software-Wide Live</div>
                            <div class="text-xs font-semibold text-slate-600">Syncs Bills, Reports, WhatsApp &amp; Emails</div>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Default URL</div>
                            <div class="font-mono font-bold text-xs text-[#0A2540] mt-1 truncate">{{ url('/') }}</div>
                            <div class="text-xs font-semibold text-slate-600">Public Platform Home</div>
                        </div>
                    </div>
                @endif

                {{-- Quick Jump Section Pills --}}
                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 mr-1">Jump to:</span>
                    @if($scopeMode === 'super_admin')
                        <a href="#sec-0" class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 hover:bg-[#00A651] hover:text-white text-xs font-black text-[#00A651] transition">0. Super Admin Brand, Sidebar &amp; Home Design</a>
                        <a href="#sec-1" class="px-3 py-1 rounded-full bg-slate-100 hover:bg-[#0A2540] hover:text-white text-xs font-bold text-[#0A2540] transition">1. Support &amp; Contact</a>
                    @else
                        <a href="#sec-theme" class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 hover:bg-[#00A651] hover:text-white text-xs font-black text-[#00A651] transition">★ Home Template &amp; Theme Studio</a>
                        <a href="#sec-1" class="px-3 py-1 rounded-full bg-slate-100 hover:bg-[#0A2540] hover:text-white text-xs font-bold text-[#0A2540] transition">1. Brand &amp; Contact Sync</a>
                    @endif
                    <a href="#sec-2" class="px-3 py-1 rounded-full bg-slate-100 hover:bg-[#0A2540] hover:text-white text-xs font-bold text-[#0A2540] transition">2. Hero Banner &amp; Photo</a>
                    <a href="#sec-3" class="px-3 py-1 rounded-full bg-slate-100 hover:bg-[#0A2540] hover:text-white text-xs font-bold text-[#0A2540] transition">3. 3 Showcase Photos</a>
                    <a href="#sec-4" class="px-3 py-1 rounded-full bg-slate-100 hover:bg-[#0A2540] hover:text-white text-xs font-bold text-[#0A2540] transition">4. Modules, Plans &amp; Footer</a>
                    <a href="#sec-5" class="px-3 py-1 rounded-full bg-slate-100 hover:bg-[#0A2540] hover:text-white text-xs font-bold text-[#0A2540] transition">5. Sidebar Card</a>
                    <a href="#sec-6" class="px-3 py-1 rounded-full bg-slate-100 hover:bg-[#0A2540] hover:text-white text-xs font-bold text-[#0A2540] transition">6. Custom Sections</a>
                </div>
            </div>
        </div>

        {{-- ═════════════ CMS FORM ═════════════ --}}
        <form id="siteSettingsForm" method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="tenant_id" value="{{ $selectedTenant?->id }}">
            <input type="hidden" name="scope_mode" value="{{ $scopeMode }}">
            <input type="hidden" name="sections_present" value="1">

            {{-- 0. SUPER ADMIN PLATFORM BRANDING, SIDEBAR THEME & SUPER ADMIN HOME DESIGN --}}
            @if($scopeMode === 'super_admin')
            <div id="sec-0" class="bg-white rounded-2xl border-2 border-[#0A2540]/15 shadow-md overflow-hidden scroll-mt-24">
                <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#00A651] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-[#00A651] text-white font-black text-xs flex items-center justify-center shrink-0">0</span>
                        <h3 class="font-black text-base text-white" style="color: #ffffff;">Super Admin Account — Logged-In Home, Sidebar Theme &amp; Platform Brand</h3>
                    </div>
                    <span class="text-[11px] font-bold text-emerald-200 bg-white/10 px-3 py-1 rounded-full">
                        Super Admin Panel &amp; Logged-In Home Only (Logged-out / stays Jalil Traders)
                    </span>
                </div>
                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Platform Primary Name *</label>
                            <input type="text" name="platform_name" value="{{ $platformBrand['name'] ?? '' }}"
                                   placeholder="e.g. Nexus or MySaaS"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-[#00A651] outline-none text-sm font-semibold text-[#0A2540]">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Second Word / Accent (Optional)</label>
                            <input type="text" name="platform_accent" value="{{ $platformBrand['accent'] ?? '' }}"
                                   placeholder="Leave blank for 1-word name"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-[#00A651] outline-none text-sm font-semibold text-[#0A2540]">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Platform Subtitle / Panel Tagline</label>
                            <input type="text" name="platform_tagline" value="{{ $platformBrand['tagline'] ?? '' }}"
                                   placeholder="e.g. SaaS Control Center"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-[#00A651] outline-none text-sm font-semibold text-[#0A2540]">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl bg-slate-50 border-2 border-dashed border-slate-300 hover:border-[#0A2540] transition">
                            <div class="w-16 h-16 rounded-xl bg-[#0A2540] text-white flex items-center justify-center overflow-hidden shrink-0 border border-slate-300 shadow-sm">
                                <img id="prev-platform-logo"
                                     src="{{ !empty($platformBrand['logo']) ? asset($platformBrand['logo']) : '' }}"
                                     alt="Platform Logo"
                                     class="w-full h-full object-cover {{ empty($platformBrand['logo']) ? 'hidden' : '' }}">
                                <span id="prev-platform-logo-empty" class="font-black text-lg {{ !empty($platformBrand['logo']) ? 'hidden' : '' }}">{{ $platformBrand['initials'] ?? 'SA' }}</span>
                            </div>
                            <div class="flex-1 space-y-2">
                                <label class="block text-xs font-black uppercase text-[#0A2540]">Upload Super Admin Platform Logo</label>
                                <input type="file" name="platform_logo_file" accept="image/*"
                                       onchange="previewImageSlot(this, 'prev-platform-logo', 'prev-platform-logo-empty')"
                                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0A2540] file:text-white hover:file:bg-[#123A62] cursor-pointer">
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E11D2E] cursor-pointer">
                                    <input type="checkbox" name="reset_platform_logo" value="1" class="rounded border-slate-300 text-[#E11D2E]">
                                    Remove Logo (Show Initials Badge Instead)
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl bg-slate-50 border-2 border-dashed border-slate-300 hover:border-[#00A651] transition">
                            <div class="w-16 h-16 rounded-xl bg-white text-[#0A2540] flex items-center justify-center overflow-hidden shrink-0 border border-slate-300 shadow-sm p-2">
                                <img id="prev-platform-favicon"
                                     src="{{ !empty($platformBrand['favicon']) ? asset($platformBrand['favicon']) : '' }}"
                                     alt="Platform Favicon"
                                     class="w-full h-full object-contain {{ empty($platformBrand['favicon']) ? 'hidden' : '' }}">
                                <span id="prev-platform-favicon-empty" class="font-black text-xs {{ !empty($platformBrand['favicon']) ? 'hidden' : '' }}">ICON</span>
                            </div>
                            <div class="flex-1 space-y-2">
                                <label class="block text-xs font-black uppercase text-[#0A2540]">Browser Tab Favicon (PNG / SVG / ICO)</label>
                                <input type="file" name="platform_favicon_file" accept="image/*"
                                       onchange="previewImageSlot(this, 'prev-platform-favicon', 'prev-platform-favicon-empty')"
                                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#00A651] file:text-white hover:file:bg-[#007A3D] cursor-pointer">
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E11D2E] cursor-pointer">
                                    <input type="checkbox" name="reset_platform_favicon" value="1" class="rounded border-slate-300 text-[#E11D2E]">
                                    Reset to Default Favicon
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Super Admin Sidebar & Panel Color Pickers --}}
                    <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-black uppercase tracking-wider text-[#0A2540]">Super Admin Sidebar &amp; Panel Colors</div>
                                <div class="text-[11px] font-semibold text-slate-500">Changes your Super Admin sidebar gradient, header, buttons &amp; background live across all admin pages</div>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] font-black uppercase text-slate-400 mr-1">Presets:</span>
                                <button type="button" onclick="applyPresetColors('platform', 'crimson')" class="px-2.5 py-1 rounded-lg bg-[#C81020] text-white text-[11px] font-bold">Crimson</button>
                                <button type="button" onclick="applyPresetColors('platform', 'indigo')" class="px-2.5 py-1 rounded-lg bg-[#312E81] text-white text-[11px] font-bold">Indigo</button>
                                <button type="button" onclick="applyPresetColors('platform', 'emerald')" class="px-2.5 py-1 rounded-lg bg-[#065F46] text-white text-[11px] font-bold">Emerald</button>
                                <button type="button" onclick="applyPresetColors('platform', 'navy')" class="px-2.5 py-1 rounded-lg bg-[#0A2540] text-white text-[11px] font-bold">Ocean Navy</button>
                                <button type="button" onclick="applyPresetColors('platform', 'slate')" class="px-2.5 py-1 rounded-lg bg-[#1E293B] text-white text-[11px] font-bold">Midnight Gold</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                            <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-4 gap-3">
                                @php
                                    $saColorFields = [
                                        ['name' => 'platform_sidebar_from', 'label' => 'Sidebar Top',      'val' => $platformTheme['sidebar_from']],
                                        ['name' => 'platform_sidebar_mid',  'label' => 'Sidebar Mid',      'val' => $platformTheme['sidebar_mid']],
                                        ['name' => 'platform_sidebar_to',   'label' => 'Sidebar Bottom',   'val' => $platformTheme['sidebar_to']],
                                        ['name' => 'platform_primary',      'label' => 'Primary Navy',     'val' => $platformTheme['primary']],
                                        ['name' => 'platform_accent_color', 'label' => 'Accent / Buttons', 'val' => $platformTheme['accent']],
                                        ['name' => 'platform_highlight',    'label' => 'Success / Green',  'val' => $platformTheme['highlight']],
                                        ['name' => 'platform_bg',           'label' => 'Page Background',  'val' => $platformTheme['bg']],
                                        ['name' => 'platform_hero_from',    'label' => 'Home Hero Start',  'val' => $platformTheme['hero_from']],
                                        ['name' => 'platform_hero_to',      'label' => 'Home Hero End',    'val' => $platformTheme['hero_to']],
                                    ];
                                @endphp
                                @foreach($saColorFields as $cf)
                                    <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                                        <label class="block text-[10px] font-black uppercase text-slate-600 mb-1.5">{{ $cf['label'] }}</label>
                                        <div class="flex items-center gap-2">
                                            <input type="color" name="{{ $cf['name'] }}" id="clr-{{ $cf['name'] }}" value="{{ $cf['val'] }}"
                                                   oninput="syncThemeInput('{{ $cf['name'] }}', this.value, 'platform')"
                                                   class="w-9 h-8 rounded-lg border border-slate-300 cursor-pointer p-0.5 bg-white">
                                            <input type="text" id="hex-{{ $cf['name'] }}" value="{{ $cf['val'] }}"
                                                   oninput="syncThemeHex('{{ $cf['name'] }}', this.value, 'platform')"
                                                   class="w-full px-2 py-1 rounded-lg border border-slate-200 text-[11px] font-mono font-bold text-[#0A2540]">
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Live Mini Super Admin Sidebar Preview --}}
                            <div class="lg:col-span-4 rounded-xl border border-slate-200 overflow-hidden shadow-sm bg-white">
                                <div class="text-[10px] font-black uppercase tracking-wider text-slate-500 px-3 py-1.5 bg-slate-100 border-b border-slate-200">
                                    Live Super Admin Preview
                                </div>
                                <div id="prev-platform-wrap" class="flex h-32" style="background: {{ $platformTheme['bg'] }};">
                                    <div id="prev-platform-sidebar" class="w-24 p-2.5 text-white flex flex-col justify-between"
                                         style="background: linear-gradient(180deg, {{ $platformTheme['sidebar_from'] }} 0%, {{ $platformTheme['sidebar_mid'] }} 52%, {{ $platformTheme['sidebar_to'] }} 100%);">
                                        <div class="text-[10px] font-black truncate">{{ $platformBrand['full_name'] ?? 'Admin' }}</div>
                                        <div class="space-y-1.5">
                                            <div id="prev-platform-active-link" class="px-2 py-1 rounded-md bg-white text-[9px] font-black" style="color: {{ $platformTheme['primary'] }};">Dashboard</div>
                                            <div class="px-2 py-1 rounded-md bg-white/15 text-[9px] font-semibold">Clients</div>
                                        </div>
                                    </div>
                                    <div class="flex-1 p-3 space-y-2">
                                        <div id="prev-platform-head" class="text-xs font-black" style="color: {{ $platformTheme['primary'] }};">Control Center</div>
                                        <div class="flex gap-1.5">
                                            <span id="prev-platform-btn1" class="px-2 py-1 rounded-md text-[9px] font-black text-white" style="background: {{ $platformTheme['accent'] }};">Action</span>
                                            <span id="prev-platform-btn2" class="px-2 py-1 rounded-md text-[9px] font-black text-white" style="background: {{ $platformTheme['highlight'] }};">Active</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Main Home Page Design Template for Super Admin --}}
                        <div class="pt-3 border-t border-slate-200">
                            <label class="block text-[11px] font-black uppercase tracking-wider text-[#0A2540] mb-2">
                                Super Admin Logged-In Home Page Template (/)
                            </label>
                            @php $saHomeTpl = $platformTheme['home_template'] ?? 'saas_pro'; @endphp
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <label class="flex items-start gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition {{ $saHomeTpl === 'saas_pro' ? 'border-[#00A651] bg-emerald-50/50' : 'border-slate-200 bg-white' }}">
                                    <input type="radio" name="platform_home_template" value="saas_pro" {{ $saHomeTpl === 'saas_pro' ? 'checked' : '' }} class="mt-0.5 text-[#00A651] focus:ring-[#00A651]">
                                    <div>
                                        <div class="font-black text-xs text-[#0A2540]">SaaS Pro Home (With New SaaS Artwork)</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">Modern dark hero analytics, 3 SaaS showcase visuals &amp; white-label spotlight</div>
                                    </div>
                                </label>
                                <label class="flex items-start gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition {{ $saHomeTpl === 'classic' ? 'border-[#00A651] bg-emerald-50/50' : 'border-slate-200 bg-white' }}">
                                    <input type="radio" name="platform_home_template" value="classic" {{ $saHomeTpl === 'classic' ? 'checked' : '' }} class="mt-0.5 text-[#00A651] focus:ring-[#00A651]">
                                    <div>
                                        <div class="font-black text-xs text-[#0A2540]">Classic Layout</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">Standard wholesale distribution layout</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- ★ CLIENT / DEFAULT PUBLIC HOME TEMPLATE & THEME STUDIO --}}
            @if($scopeMode !== 'super_admin')
            <div id="sec-theme" class="bg-white rounded-2xl border-2 border-[#00A651]/25 shadow-md overflow-hidden scroll-mt-24">
                <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#00A651] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-[#00A651] text-white font-black text-xs flex items-center justify-center shrink-0">★</span>
                        <h3 class="font-black text-base text-white" style="color: #ffffff;">
                            {{ $selectedTenant ? ($selectedTenant->name . ' — Home Page Design, Sidebar & App Files Theme') : 'Default Public Home (Jalil Traders) — Template & Theme Colors' }}
                        </h3>
                    </div>
                    <span class="text-[11px] font-bold text-emerald-200 bg-white/10 px-3 py-1 rounded-full">
                        {{ $selectedTenant ? ('Applies across ' . $selectedTenant->name . ' Home, Sidebar, Topbar, Login & Pages') : 'Applies to Logged-Out / & New Client Fallback' }}
                    </span>
                </div>

                <div class="p-6 space-y-6">
                    {{-- Home Page Template Choice --}}
                    <div class="space-y-2.5">
                        <label class="block text-xs font-black uppercase tracking-wider text-[#0A2540]">
                            Select Home Page Design Template
                        </label>
                        @php $currTpl = $activeTheme['home_template'] ?? 'saas_pro'; @endphp
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label class="relative flex items-start gap-3.5 p-4 rounded-xl border-2 cursor-pointer transition {{ $currTpl === 'saas_pro' ? 'border-[#00A651] bg-emerald-50/40' : 'border-slate-200 bg-slate-50 hover:border-slate-300' }}">
                                <input type="radio" name="home_template" value="saas_pro" {{ $currTpl === 'saas_pro' ? 'checked' : '' }} class="mt-1 text-[#00A651] focus:ring-[#00A651]">
                                <div>
                                    <div class="font-black text-sm text-[#0A2540] flex items-center gap-2">
                                        SaaS Pro Modern Home
                                        <span class="px-2 py-0.5 rounded-full bg-[#00A651] text-white text-[10px] font-black uppercase">Recommended</span>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1">Modern split hero, live metrics telemetry card, showcase grid, 6 modular capabilities &amp; SaaS pricing.</p>
                                </div>
                            </label>

                            <label class="relative flex items-start gap-3.5 p-4 rounded-xl border-2 cursor-pointer transition {{ $currTpl === 'classic' ? 'border-[#00A651] bg-emerald-50/40' : 'border-slate-200 bg-slate-50 hover:border-slate-300' }}">
                                <input type="radio" name="home_template" value="classic" {{ $currTpl === 'classic' ? 'checked' : '' }} class="mt-1 text-[#00A651] focus:ring-[#00A651]">
                                <div>
                                    <div class="font-black text-sm text-[#0A2540]">Classic Executive Home</div>
                                    <p class="text-xs text-slate-600 mt-1">Original executive distribution layout with floating stat badges &amp; detailed showcase banner.</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- Client / Public App-Wide Theme Colors --}}
                    <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-black uppercase tracking-wider text-[#0A2540]">
                                    {{ $selectedTenant ? ($selectedTenant->name . ' Sidebar, Files, Login & Home Theme Colors') : 'Global Client Sidebar, Files, Login & Main Home Colors' }}
                                </div>
                                <div class="text-[11px] font-semibold text-slate-500">
                                    Controls Sidebar Gradient, Topbar, Buttons, Badges, Workspace Background, Home Hero &amp; Login Page
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] font-black uppercase text-slate-400 mr-1">Presets:</span>
                                <button type="button" onclick="applyPresetColors('theme', 'crimson')" class="px-2.5 py-1 rounded-lg bg-[#C81020] text-white text-[11px] font-bold">Crimson</button>
                                <button type="button" onclick="applyPresetColors('theme', 'indigo')" class="px-2.5 py-1 rounded-lg bg-[#312E81] text-white text-[11px] font-bold">Indigo</button>
                                <button type="button" onclick="applyPresetColors('theme', 'emerald')" class="px-2.5 py-1 rounded-lg bg-[#065F46] text-white text-[11px] font-bold">Emerald</button>
                                <button type="button" onclick="applyPresetColors('theme', 'navy')" class="px-2.5 py-1 rounded-lg bg-[#0A2540] text-white text-[11px] font-bold">Ocean Navy</button>
                                <button type="button" onclick="applyPresetColors('theme', 'slate')" class="px-2.5 py-1 rounded-lg bg-[#1E293B] text-white text-[11px] font-bold">Midnight Gold</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                            <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-3 gap-3">
                                @php
                                    $tenantColorFields = [
                                        ['name' => 'theme_sidebar_from', 'label' => 'Sidebar Top',      'val' => $activeTheme['sidebar_from']],
                                        ['name' => 'theme_sidebar_mid',  'label' => 'Sidebar Mid',      'val' => $activeTheme['sidebar_mid']],
                                        ['name' => 'theme_sidebar_to',   'label' => 'Sidebar Bottom',   'val' => $activeTheme['sidebar_to']],
                                        ['name' => 'theme_primary',      'label' => 'Primary Navy',     'val' => $activeTheme['primary']],
                                        ['name' => 'theme_accent',       'label' => 'Accent / Buttons', 'val' => $activeTheme['accent']],
                                        ['name' => 'theme_highlight',    'label' => 'Success / Green',  'val' => $activeTheme['highlight']],
                                        ['name' => 'theme_bg',           'label' => 'App Background',   'val' => $activeTheme['bg']],
                                        ['name' => 'theme_hero_from',    'label' => 'Hero / Login Start','val' => $activeTheme['hero_from']],
                                        ['name' => 'theme_hero_to',      'label' => 'Hero / Login End', 'val' => $activeTheme['hero_to']],
                                    ];
                                @endphp
                                @foreach($tenantColorFields as $cf)
                                    <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                                        <label class="block text-[10px] font-black uppercase text-slate-600 mb-1.5">{{ $cf['label'] }}</label>
                                        <div class="flex items-center gap-2">
                                            <input type="color" name="{{ $cf['name'] }}" id="clr-{{ $cf['name'] }}" value="{{ $cf['val'] }}"
                                                   oninput="syncThemeInput('{{ $cf['name'] }}', this.value, 'theme')"
                                                   class="w-9 h-8 rounded-lg border border-slate-300 cursor-pointer p-0.5 bg-white">
                                            <input type="text" id="hex-{{ $cf['name'] }}" value="{{ $cf['val'] }}"
                                                   oninput="syncThemeHex('{{ $cf['name'] }}', this.value, 'theme')"
                                                   class="w-full px-2 py-1 rounded-lg border border-slate-200 text-[11px] font-mono font-bold text-[#0A2540]">
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Live Client App + Home Hero Mini Preview --}}
                            <div class="lg:col-span-4 space-y-2.5">
                                <div class="rounded-xl border border-slate-200 overflow-hidden shadow-sm bg-white">
                                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-500 px-3 py-1.5 bg-slate-100 border-b border-slate-200">
                                        Live Client App &amp; Sidebar Preview
                                    </div>
                                    <div id="prev-theme-wrap" class="flex h-28" style="background: {{ $activeTheme['bg'] }};">
                                        <div id="prev-theme-sidebar" class="w-24 p-2.5 text-white flex flex-col justify-between"
                                             style="background: linear-gradient(180deg, {{ $activeTheme['sidebar_from'] }} 0%, {{ $activeTheme['sidebar_mid'] }} 52%, {{ $activeTheme['sidebar_to'] }} 100%);">
                                            <div class="text-[10px] font-black truncate">{{ $selectedTenant?->name ?? ($settings['brand_name'] ?? 'Client') }}</div>
                                            <div class="space-y-1">
                                                <div id="prev-theme-active-link" class="px-2 py-1 rounded-md bg-white text-[9px] font-black" style="color: {{ $activeTheme['primary'] }};">POS / Bills</div>
                                                <div class="px-2 py-1 rounded-md bg-white/15 text-[9px] font-semibold">Baqaya</div>
                                            </div>
                                        </div>
                                        <div class="flex-1 p-3 space-y-2">
                                            <div id="prev-theme-head" class="text-xs font-black" style="color: {{ $activeTheme['primary'] }};">Client Workspace</div>
                                            <div class="flex gap-1.5">
                                                <span id="prev-theme-btn1" class="px-2 py-1 rounded-md text-[9px] font-black text-white" style="background: {{ $activeTheme['accent'] }};">Save Bill</span>
                                                <span id="prev-theme-btn2" class="px-2 py-1 rounded-md text-[9px] font-black text-white" style="background: {{ $activeTheme['highlight'] }};">Paid</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="prev-theme-hero" class="rounded-xl p-3 text-white shadow-sm"
                                     style="background: linear-gradient(135deg, {{ $activeTheme['hero_from'] }} 0%, {{ $activeTheme['primary'] }} 54%, {{ $activeTheme['hero_to'] }} 100%);">
                                    <div class="text-[10px] font-black uppercase text-emerald-300">Home &amp; Login Banner Preview</div>
                                    <div class="text-xs font-black mt-0.5 truncate">{{ $settings['brand_name'] ?? 'Jalil' }} {{ $settings['brand_accent'] ?? '' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- 1. BRAND (GLOBAL/CLIENT) & SUPPORT CONTACT INFO --}}
            <div id="sec-1" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden scroll-mt-24">
                <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#E11D2E] flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-black text-base text-white" style="color: #ffffff;">
                        {{ $scopeMode === 'super_admin' ? '1. Super Admin Support & Footer Contact Info' : '1. Brand Identity, Logo, Favicon & Software-Wide Contact Info' }}
                    </h3>
                    <span class="text-[11px] font-bold text-blue-200">{{ $selectedTenant ? ('Client Override: ' . $selectedTenant->name) : ($scopeMode === 'global' ? 'Public Jalil Traders Home & Fallback' : 'Super Admin Home Footer & Platform Contact') }}</span>
                </div>
                <div class="p-6 space-y-5">
                    @if($scopeMode !== 'super_admin')
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Brand Name</label>
                            <input type="text" name="brand_name" value="{{ $settings['brand_name'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-[#E11D2E] outline-none text-sm font-semibold text-[#0A2540]">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Brand Accent (2nd Word)</label>
                            <input type="text" name="brand_accent" value="{{ $settings['brand_accent'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-[#E11D2E] outline-none text-sm font-semibold text-[#0A2540]">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Brand Tagline</label>
                            <input type="text" name="brand_tagline" value="{{ $settings['brand_tagline'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-[#E11D2E] outline-none text-sm font-semibold text-[#0A2540]">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl bg-slate-50 border-2 border-dashed border-slate-300 hover:border-[#0A2540] transition">
                            <div class="w-16 h-16 rounded-xl bg-[#0A2540] text-white flex items-center justify-center overflow-hidden shrink-0 border border-slate-300 shadow-sm">
                                @php
                                    $bInit = strtoupper(substr(trim((string) ($settings['brand_name'] ?? 'B')), 0, 1) . substr(trim((string) ($settings['brand_accent'] ?? '')), 0, 1));
                                @endphp
                                <img id="prev-brand-logo"
                                     src="{{ !empty($settings['brand_logo']) ? asset($settings['brand_logo']) : '' }}"
                                     alt="Logo"
                                     class="w-full h-full object-cover {{ empty($settings['brand_logo']) ? 'hidden' : '' }}">
                                <span id="prev-brand-logo-empty" class="font-black text-lg {{ !empty($settings['brand_logo']) ? 'hidden' : '' }}">{{ $bInit ?: 'BR' }}</span>
                            </div>
                            <div class="flex-1 space-y-2">
                                <label class="block text-xs font-black uppercase text-[#0A2540]">Upload Custom Logo</label>
                                <input type="file" name="brand_logo_file" accept="image/*"
                                       onchange="previewImageSlot(this, 'prev-brand-logo', 'prev-brand-logo-empty')"
                                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0A2540] file:text-white hover:file:bg-[#123A62] cursor-pointer">
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E11D2E] cursor-pointer">
                                    <input type="checkbox" name="reset_brand_logo" value="1" class="rounded border-slate-300 text-[#E11D2E]">
                                    Remove / Reset Logo
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl bg-slate-50 border-2 border-dashed border-slate-300 hover:border-[#00A651] transition">
                            <div class="w-16 h-16 rounded-xl bg-white text-[#0A2540] flex items-center justify-center overflow-hidden shrink-0 border border-slate-300 shadow-sm p-2">
                                <img id="prev-brand-favicon"
                                     src="{{ !empty($settings['brand_favicon']) ? asset($settings['brand_favicon']) : '' }}"
                                     alt="Client Favicon"
                                     class="w-full h-full object-contain {{ empty($settings['brand_favicon']) ? 'hidden' : '' }}">
                                <span id="prev-brand-favicon-empty" class="font-black text-xs {{ !empty($settings['brand_favicon']) ? 'hidden' : '' }}">ICON</span>
                            </div>
                            <div class="flex-1 space-y-2">
                                <label class="block text-xs font-black uppercase text-[#0A2540]">Client / Home Browser Tab Favicon</label>
                                <input type="file" name="brand_favicon_file" accept="image/*"
                                       onchange="previewImageSlot(this, 'prev-brand-favicon', 'prev-brand-favicon-empty')"
                                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#00A651] file:text-white hover:file:bg-[#007A3D] cursor-pointer">
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E11D2E] cursor-pointer">
                                    <input type="checkbox" name="reset_brand_favicon" value="1" class="rounded border-slate-300 text-[#E11D2E]">
                                    Remove / Use Platform Default Favicon
                                </label>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- Highlighted Auto-Synced Software Contact Panel --}}
                    <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-black uppercase tracking-wider text-[#0A2540]">
                                Auto-Synced Contact Details (Updates Everywhere Automatically)
                            </span>
                            <span class="text-[11px] font-bold text-[#00A651]">
                                Syncs Home Page · Invoices · 80mm Receipts · WhatsApp Slips · PDF Reports · Emails
                            </span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Support Email</label>
                                <input type="email" name="support_email" value="{{ $settings['support_email'] ?? '' }}"
                                       placeholder="support@yourcompany.com"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-[#00A651] outline-none text-sm font-semibold text-[#0A2540]">
                            </div>
                            <div>
                                <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Support Phone / WhatsApp</label>
                                <input type="text" name="support_phone" value="{{ $settings['support_phone'] ?? '' }}"
                                       placeholder="+92 300 0000000"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-[#00A651] outline-none text-sm font-semibold text-[#0A2540]">
                            </div>
                            <div>
                                <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Office Address</label>
                                <input type="text" name="support_address" value="{{ $settings['support_address'] ?? '' }}"
                                       placeholder="City, Country"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-[#00A651] outline-none text-sm font-semibold text-[#0A2540]">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. HERO SECTION --}}
            <div id="sec-2" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden scroll-mt-24">
                <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#00A651] flex items-center justify-between">
                    <h3 class="font-black text-base text-white" style="color: #ffffff;">
                        {{ $selectedTenant ? '2. Client Home — Hero Section, Banner Photo & Quick Stats' : '2. Super Admin Home — Hero Section, Banner Photo & Quick Stats' }}
                    </h3>
                    <span class="text-[11px] font-bold text-emerald-200">Above-the-Fold Home Banner</span>
                </div>
                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Hero Top Badge</label>
                            <input type="text" name="hero_badge" value="{{ $settings['hero_badge'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Hero Headline</label>
                            <input type="text" name="hero_headline" value="{{ $settings['hero_headline'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Hero Subtitle</label>
                        <textarea name="hero_subtitle" rows="3"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">{{ $settings['hero_subtitle'] ?? '' }}</textarea>
                    </div>

                    {{-- Styled Hero Image Upload Card --}}
                    @php
                        $isSaScope   = ($scopeMode === 'super_admin');
                        $dispHeroImg = $isSaScope
                            ? trim((string) ($settings['platform_hero_image'] ?? 'images/saas-hero.jpg'))
                            : trim((string) ($settings['hero_image'] ?? ''));
                        $heroFileInputName = $isSaScope ? 'platform_hero_image_file' : 'hero_image_file';
                        $heroResetName     = $isSaScope ? 'remove_platform_hero_image' : 'remove_hero_image';
                    @endphp
                    <div class="p-4 rounded-2xl bg-slate-50 border-2 border-dashed border-slate-300 hover:border-[#00A651] transition flex flex-col md:flex-row md:items-center gap-5">
                        <div class="w-full md:w-52 h-32 rounded-xl bg-[#0A2540] border border-slate-300 overflow-hidden shrink-0 flex items-center justify-center">
                            <img id="prev-hero-image"
                                 src="{{ !empty($dispHeroImg) ? asset($dispHeroImg) : '' }}"
                                 alt="Hero Banner Preview"
                                 class="w-full h-full object-cover {{ empty($dispHeroImg) ? 'hidden' : '' }}">
                            <span id="prev-hero-image-empty" class="text-xs font-bold text-blue-200 uppercase tracking-wider {{ !empty($dispHeroImg) ? 'hidden' : '' }}">No Hero Photo</span>
                        </div>
                        <div class="flex-1 space-y-2.5">
                            <div>
                                <label class="block text-xs font-black uppercase text-[#0A2540]">Upload Custom Hero Showcase Photo</label>
                                <p class="text-[11px] text-slate-500">Recommended 16:10 landscape (PNG, JPG, WebP or SVG, max 5 MB)</p>
                            </div>
                            <input type="file" name="{{ $heroFileInputName }}" accept="image/*"
                                   onchange="previewImageSlot(this, 'prev-hero-image', 'prev-hero-image-empty')"
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-[#0A2540] file:text-white hover:file:bg-[#123A62] cursor-pointer">
                            @if(!empty($dispHeroImg))
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E11D2E] cursor-pointer">
                                    <input type="checkbox" name="{{ $heroResetName }}" value="1" class="rounded border-slate-300 text-[#E11D2E]">
                                    {{ $isSaScope ? 'Reset to Default SaaS Artwork' : 'Hide Hero Photo (Show Live Status Card Only)' }}
                                </label>
                            @endif
                        </div>
                    </div>

                    {{-- 3 Quick Stats --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @for($i = 1; $i <= 3; $i++)
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                                <div class="text-[10px] font-black uppercase text-slate-500">Quick Stat #{{ $i }}</div>
                                <input type="text" name="hero_stat_{{ $i }}_value" value="{{ $settings["hero_stat_{$i}_value"] ?? '' }}" placeholder="Value"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-bold">
                                <input type="text" name="hero_stat_{{ $i }}_label" value="{{ $settings["hero_stat_{$i}_label"] ?? '' }}" placeholder="Label"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold">
                            </div>
                        @endfor
                    </div>

                    {{-- 2 Floating Metric Cards --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @for($i = 1; $i <= 2; $i++)
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                                <div class="text-[10px] font-black uppercase text-[#00A651]">Floating Metric Card #{{ $i }}</div>
                                <input type="text" name="hero_float_{{ $i }}_title" value="{{ $settings["hero_float_{$i}_title"] ?? '' }}" placeholder="Title"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-bold">
                                <input type="text" name="hero_float_{{ $i }}_sub" value="{{ $settings["hero_float_{$i}_sub"] ?? '' }}" placeholder="Subtitle"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold">
                            </div>
                        @endfor
                    </div>
                </div>
            </div>

            {{-- 3. SHOWCASE PHOTO CARDS (3 CARDS) --}}
            @php
                $saScDefaults = [1 => 'images/saas-operations.jpg', 2 => 'images/saas-themes.jpg', 3 => 'images/saas-hero.jpg'];
            @endphp
            <div id="sec-3" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden scroll-mt-24">
                <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#E11D2E] flex items-center justify-between">
                    <h3 class="font-black text-base text-white" style="color: #ffffff;">
                        {{ $scopeMode === 'super_admin' ? '3. Super Admin Home — Showcase Photo Cards (3 Feature Cards)' : '3. Showcase Photo Cards (3 Feature Cards)' }}
                    </h3>
                    <span class="text-[11px] font-bold text-blue-200">Click Choose Photo on any card to upload</span>
                </div>
                <div class="p-6 grid grid-cols-1 lg:grid-cols-3 gap-5">
                    @for($i = 1; $i <= 3; $i++)
                        @php
                            $scImg = $scopeMode === 'super_admin'
                                ? trim((string) ($settings["platform_showcase_{$i}_image"] ?? $saScDefaults[$i]))
                                : trim((string) ($settings["showcase_{$i}_image"] ?? ''));
                            $scFileInput = $scopeMode === 'super_admin' ? "platform_showcase_{$i}_image_file" : "showcase_{$i}_image_file";
                            $scResetName = $scopeMode === 'super_admin' ? "remove_platform_showcase_{$i}_image" : "remove_showcase_{$i}_image";
                        @endphp
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3 flex flex-col">
                            <div class="flex items-center justify-between">
                                <div class="font-black text-xs uppercase text-[#0A2540]">Showcase Card #{{ $i }}</div>
                                <span class="px-2 py-0.5 rounded-full bg-[#0A2540] text-white text-[10px] font-black">0{{ $i }}</span>
                            </div>

                            <div class="w-full h-36 rounded-xl bg-[#0A2540] border border-slate-300 overflow-hidden flex items-center justify-center">
                                <img id="prev-showcase-{{ $i }}"
                                     src="{{ !empty($scImg) ? asset($scImg) : '' }}"
                                     alt="Showcase {{ $i }}"
                                     class="w-full h-full object-cover {{ empty($scImg) ? 'hidden' : '' }}">
                                <span id="prev-showcase-{{ $i }}-empty" class="text-xs font-bold text-blue-200 uppercase {{ !empty($scImg) ? 'hidden' : '' }}">Card 0{{ $i }} Preview</span>
                            </div>

                            <div class="p-2.5 rounded-xl bg-white border-2 border-dashed border-slate-300 hover:border-[#00A651] transition space-y-1.5">
                                <label class="block text-[11px] font-black uppercase text-[#0A2540]">Upload Card #{{ $i }} Photo</label>
                                <input type="file" name="{{ $scFileInput }}" accept="image/*"
                                       onchange="previewImageSlot(this, 'prev-showcase-{{ $i }}', 'prev-showcase-{{ $i }}-empty')"
                                       class="block w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#00A651] file:text-white hover:file:bg-[#007A3D] cursor-pointer">
                                @if(!empty($scImg))
                                    <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-[#E11D2E] cursor-pointer">
                                        <input type="checkbox" name="{{ $scResetName }}" value="1" class="rounded border-slate-300 text-[#E11D2E]">
                                        {{ $scopeMode === 'super_admin' ? 'Reset to Default SaaS Image' : 'Hide Card Image' }}
                                    </label>
                                @endif
                            </div>

                            <input type="text" name="showcase_{{ $i }}_badge" value="{{ $settings["showcase_{$i}_badge"] ?? '' }}" placeholder="Badge"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-bold">
                            <input type="text" name="showcase_{{ $i }}_title" value="{{ $settings["showcase_{$i}_title"] ?? '' }}" placeholder="Title"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-bold">
                            <textarea name="showcase_{{ $i }}_desc" rows="3" placeholder="Description"
                                      class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold">{{ $settings["showcase_{$i}_desc"] ?? '' }}</textarea>
                        </div>
                    @endfor
                </div>
            </div>

            {{-- 4. PREVIEW, MODULES, PLANS & FOOTER --}}
            <div id="sec-4" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden scroll-mt-20">
                <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#00A651]">
                    <h3 class="font-black text-base text-white" style="color: #ffffff;">4. Preview Headings, Modules, Plans &amp; Footer Copy</h3>
                </div>
                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Preview Badge</label>
                            <input type="text" name="preview_badge" value="{{ $settings['preview_badge'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Preview Title</label>
                            <input type="text" name="preview_title" value="{{ $settings['preview_title'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Preview Subtitle</label>
                            <input type="text" name="preview_subtitle" value="{{ $settings['preview_subtitle'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Modules Badge</label>
                            <input type="text" name="modules_badge" value="{{ $settings['modules_badge'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Modules Title</label>
                            <input type="text" name="modules_title" value="{{ $settings['modules_title'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Modules Subtitle</label>
                            <input type="text" name="modules_subtitle" value="{{ $settings['modules_subtitle'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="text-xs font-black uppercase text-[#0A2540]">Single Plan Card</div>
                            <input type="text" name="plan_single_title" value="{{ $settings['plan_single_title'] ?? '' }}" placeholder="Title" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-bold">
                            <input type="text" name="plan_single_price" value="{{ $settings['plan_single_price'] ?? '' }}" placeholder="Price Label" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-bold">
                            <textarea name="plan_single_desc" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs">{{ $settings['plan_single_desc'] ?? '' }}</textarea>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="text-xs font-black uppercase text-[#00A651]">Multiple Plan Card</div>
                            <input type="text" name="plan_multi_title" value="{{ $settings['plan_multi_title'] ?? '' }}" placeholder="Title" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-bold">
                            <input type="text" name="plan_multi_price" value="{{ $settings['plan_multi_price'] ?? '' }}" placeholder="Price Label" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-bold">
                            <textarea name="plan_multi_desc" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs">{{ $settings['plan_multi_desc'] ?? '' }}</textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Plans Section Badge</label>
                            <input type="text" name="plans_badge" value="{{ $settings['plans_badge'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Plans Section Title</label>
                            <input type="text" name="plans_title" value="{{ $settings['plans_title'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Footer Title</label>
                            <input type="text" name="footer_title" value="{{ $settings['footer_title'] ?? '' }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Footer Description</label>
                            <textarea name="footer_description" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-xs font-semibold">{{ $settings['footer_description'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 5. DASHBOARD SIDEBAR BOTTOM CARD --}}
            <div id="sec-5" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden scroll-mt-20">
                <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                    <h3 class="font-black text-base text-white" style="color: #ffffff;">5. Dashboard Sidebar Bottom Card (Client Workspaces)</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Top Title</label>
                            <input type="text" name="sidebar_card_title" value="{{ $settings['sidebar_card_title'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Highlight Text</label>
                            <input type="text" name="sidebar_card_highlight" value="{{ $settings['sidebar_card_highlight'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Subtitle</label>
                            <input type="text" name="sidebar_card_subtitle" value="{{ $settings['sidebar_card_subtitle'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm font-semibold">
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-slate-50 border-2 border-dashed border-slate-300 hover:border-[#0A2540] transition flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="w-16 h-16 rounded-xl bg-[#0A2540] text-white flex items-center justify-center overflow-hidden shrink-0 border border-slate-300">
                            <img id="prev-sidebar-card"
                                 src="{{ !empty($settings['sidebar_card_image']) ? asset($settings['sidebar_card_image']) : '' }}"
                                 alt="Sidebar Card"
                                 class="w-full h-full object-cover {{ empty($settings['sidebar_card_image']) ? 'hidden' : '' }}">
                            <span id="prev-sidebar-card-empty" class="text-[10px] font-black uppercase {{ !empty($settings['sidebar_card_image']) ? 'hidden' : '' }}">CARD</span>
                        </div>
                        <div class="flex-1 space-y-2">
                            <label class="block text-xs font-black uppercase text-[#0A2540]">Upload Custom Sidebar Card Photo / Icon</label>
                            <input type="file" name="sidebar_card_image_file" accept="image/*"
                                   onchange="previewImageSlot(this, 'prev-sidebar-card', 'prev-sidebar-card-empty')"
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0A2540] file:text-white hover:file:bg-[#123A62] cursor-pointer">
                            @if(!empty($settings['sidebar_card_image']))
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E11D2E] cursor-pointer">
                                    <input type="checkbox" name="remove_sidebar_card_image" value="1" class="rounded border-slate-300 text-[#E11D2E]"> Remove Sidebar Card Image
                                </label>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- 6. UNLIMITED CUSTOM DYNAMIC SECTIONS --}}
            <div id="sec-6" class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden scroll-mt-20"
                 x-data="customSectionsBuilder(@js($customSections))">
                <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#00A651] flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h3 class="font-black text-base text-white" style="color: #ffffff;">6. Unlimited Custom Dynamic Sections (Multi-Photo Gallery)</h3>
                        <p class="text-xs text-blue-200 mt-0.5">Each section adds a navbar link (#slug) and renders an interactive split-card photo gallery on the Home Page</p>
                    </div>
                    <button type="button" @click="addSection()"
                            class="px-4 py-2 rounded-xl bg-[#00A651] hover:bg-[#007A3D] text-white font-black text-xs transition shadow">
                        + Add New Section
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    <template x-if="sections.length === 0">
                        <div class="p-8 rounded-2xl bg-slate-50 border-2 border-dashed border-slate-300 text-center">
                            <p class="text-sm font-bold text-slate-600">No custom dynamic sections added yet.</p>
                            <p class="text-xs text-slate-400 mt-1">Click "+ Add New Section" above to build custom product galleries, promos or showcases.</p>
                        </div>
                    </template>

                    <template x-for="(sec, sIdx) in sections" :key="sec._uid">
                        <div class="p-5 rounded-2xl bg-[#F1F5F9] border border-slate-200 space-y-4">
                            <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-200">
                                <span class="font-black text-sm text-[#0A2540]" x-text="'Custom Section #' + (sIdx + 1)"></span>
                                <button type="button" @click="removeSection(sIdx)"
                                        class="px-3 py-1.5 rounded-lg bg-red-50 text-[#E11D2E] border border-red-200 hover:bg-[#E11D2E] hover:text-white font-bold text-xs transition">
                                    Remove
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Header Nav Link Name</label>
                                    <input type="text" :name="'sections[' + sIdx + '][nav_label]'" x-model="sec.nav_label"
                                           placeholder="e.g. Gallery"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold">
                                </div>
                                <div>
                                    <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Section Badge</label>
                                    <input type="text" :name="'sections[' + sIdx + '][badge]'" x-model="sec.badge"
                                           placeholder="e.g. Featured"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold">
                                </div>
                                <div>
                                    <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Section Title</label>
                                    <input type="text" :name="'sections[' + sIdx + '][title]'" x-model="sec.title"
                                           placeholder="Section Heading"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">Description (Multi-Line)</label>
                                <textarea :name="'sections[' + sIdx + '][description]'" x-model="sec.description" rows="4"
                                          placeholder="Write detailed description lines..."
                                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-semibold"></textarea>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">CTA Button Text</label>
                                    <input type="text" :name="'sections[' + sIdx + '][cta_text]'" x-model="sec.cta_text"
                                           placeholder="e.g. Contact Our Team"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold">
                                </div>
                                <div>
                                    <label class="block text-xs font-black uppercase text-[#0A2540] mb-1">CTA Button URL</label>
                                    <input type="text" :name="'sections[' + sIdx + '][cta_url]'" x-model="sec.cta_url"
                                           placeholder="#contact or https://..."
                                           class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold">
                                </div>
                            </div>

                            {{-- Multi Image Uploads & Existing Thumbnails --}}
                            <div class="p-4 rounded-xl bg-white border-2 border-dashed border-slate-300 hover:border-[#00A651] transition space-y-3">
                                <label class="block text-xs font-black uppercase text-[#0A2540]">Upload Section Photos (Multiple Photos Supported)</label>
                                <input type="file" :name="'sections[' + sIdx + '][image_files][]'" multiple accept="image/*"
                                       @change="previewMulti(sIdx, $event)"
                                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-[#00A651] file:text-white hover:file:bg-[#007A3D] cursor-pointer">

                                <template x-if="sec.newPreviews && sec.newPreviews.length > 0">
                                    <div>
                                        <div class="text-[10px] font-black uppercase text-[#00A651] mb-1.5">Selected Ready to Upload:</div>
                                        <div class="flex flex-wrap gap-2.5">
                                            <template x-for="(pUrl, pIdx) in sec.newPreviews" :key="pIdx">
                                                <img :src="pUrl" class="w-20 h-16 rounded-xl object-cover border-2 border-[#00A651]">
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="sec.images && sec.images.length > 0">
                                    <div class="flex flex-wrap gap-3 pt-2">
                                        <template x-for="(img, iIdx) in sec.images" :key="iIdx">
                                            <div class="relative w-24 h-20 rounded-xl overflow-hidden border border-slate-300 bg-slate-100">
                                                <input type="hidden" :name="'sections[' + sIdx + '][existing_images][]'" :value="img">
                                                <img :src="assetBase + '/' + img.replace(/^\/+/, '')" alt="Section Photo" class="w-full h-full object-cover">
                                                <button type="button" @click="removeExistingImage(sIdx, iIdx)"
                                                        class="absolute top-1 right-1 w-5 h-5 rounded-full bg-[#E11D2E] text-white font-black text-xs flex items-center justify-center shadow"
                                                        title="Remove image">
                                                    ×
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            @if($scopeMode !== 'client')
                {{-- ═════════════ PORTAL SECURITY CODE GATE ═════════════ --}}
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#E11D2E] flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-black text-white" style="color:#ffffff;">Portal Security Code Gate (Pre-Login Protection)</h3>
                            <p class="text-xs text-blue-200 mt-0.5">Is code ke baghair koi bhi user Login page access nahi kar sakega</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[11px] font-black text-emerald-300">
                            {{ \App\Models\SiteSetting::isPortalSecurityConfigured() ? 'Code Set Hai' : 'Code Set Nahi — Entry Band Hai' }}
                        </span>
                    </div>

                    <div class="p-6 space-y-4">
                        <input type="hidden" name="portal_security_present" value="1">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-center">
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-2">
                                    Security Code Protection Status
                                </label>
                                <label class="inline-flex items-center gap-3 px-4 py-3 rounded-xl border-2 border-slate-200 bg-slate-50 cursor-pointer">
                                    <input type="hidden" name="portal_security_enabled" value="0">
                                    <input type="checkbox"
                                           name="portal_security_enabled"
                                           value="1"
                                           {{ old('portal_security_enabled', \App\Models\SiteSetting::isPortalSecurityEnabled() ? '1' : '0') == '1' ? 'checked' : '' }}
                                           class="w-5 h-5 rounded accent-[#00A651]">
                                    <span class="text-sm font-bold text-[#0A2540]">Enable Portal Security Code before Login</span>
                                </label>
                            </div>

                            <div x-data="{ showCode: false }">
                                <label for="portal_security_code_input" class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-2">
                                    Active Security Code
                                </label>
                                <div class="relative">
                                    <input :type="showCode ? 'text' : 'password'"
                                           id="portal_security_code_input"
                                           name="portal_security_code"
                                           value=""
                                           minlength="4"
                                           placeholder="Naya code likhen — khali chhoda to purana code rahega"
                                           class="w-full pr-16 px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white text-sm font-bold text-[#0A2540]">
                                    <button type="button"
                                            @click="showCode = !showCode"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-black text-[#0A2540] hover:text-[#E11D2E]">
                                        <span x-text="showCode ? 'Hide' : 'Show'"></span>
                                    </button>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">Code mehfooz (hashed) save hota hai aur dobara nahi dikhaya jata. Khali chhoda to purana code rahega. Code change karne par purane unlocked sessions khud expire ho jayenge.</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </form>

        {{-- ═════════════ FLOATING SAVE BUTTON (fixed to viewport bottom-right) ═════════════ --}}
        <button type="submit" form="siteSettingsForm"
                class="fixed bottom-6 right-6 z-50 inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 sm:px-6 py-3 rounded-2xl font-black text-xs sm:text-sm transition shadow-2xl shadow-red-500/40 border-2 border-white/20">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
            </svg>
            Save All Settings
        </button>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('siteSettingsForm');
            const dot = document.getElementById('unsaved-dot');
            const statusText = document.getElementById('unsaved-status-text');
            if (form && dot && statusText) {
                const markDirty = () => {
                    dot.classList.remove('bg-[#00A651]');
                    dot.classList.add('bg-amber-400', 'animate-pulse');
                    statusText.textContent = 'Unsaved changes';
                    statusText.classList.add('text-amber-700');
                };
                form.addEventListener('input', markDirty);
                form.addEventListener('change', markDirty);
            }
        });
    </script>

    <script>
        const THEME_PRESETS = {
            crimson: {
                sidebar_from: '#C81020', sidebar_mid: '#A90A18', sidebar_to: '#860611',
                primary: '#0A2540', accent: '#E11D2E', highlight: '#00A651', bg: '#F1F5F9',
                hero_from: '#061729', hero_to: '#0d3b46'
            },
            indigo: {
                sidebar_from: '#312E81', sidebar_mid: '#3730A3', sidebar_to: '#1E1B4B',
                primary: '#1E1B4B', accent: '#6366F1', highlight: '#06B6D4', bg: '#F8FAFC',
                hero_from: '#0F0D2E', hero_to: '#312E81'
            },
            emerald: {
                sidebar_from: '#065F46', sidebar_mid: '#047857', sidebar_to: '#022C22',
                primary: '#064E3B', accent: '#059669', highlight: '#D97706', bg: '#F0FDF4',
                hero_from: '#022C22', hero_to: '#065F46'
            },
            navy: {
                sidebar_from: '#0A2540', sidebar_mid: '#123A62', sidebar_to: '#061729',
                primary: '#0A2540', accent: '#0284C7', highlight: '#00A651', bg: '#F1F5F9',
                hero_from: '#041221', hero_to: '#0E4A6F'
            },
            slate: {
                sidebar_from: '#1E293B', sidebar_mid: '#0F172A', sidebar_to: '#020617',
                primary: '#0F172A', accent: '#D97706', highlight: '#16A34A', bg: '#F8FAFC',
                hero_from: '#020617', hero_to: '#1E293B'
            }
        };

        function setColorPair(fieldName, hexVal) {
            const c = document.getElementById('clr-' + fieldName);
            const t = document.getElementById('hex-' + fieldName);
            if (c) c.value = hexVal;
            if (t) t.value = hexVal.toUpperCase();
        }

        function syncThemeInput(fieldName, hexVal, scope) {
            const t = document.getElementById('hex-' + fieldName);
            if (t) t.value = hexVal.toUpperCase();
            refreshThemeMiniPreview(scope);
        }

        function syncThemeHex(fieldName, hexVal, scope) {
            if (/^#[0-9a-fA-F]{6}$/.test(hexVal.trim())) {
                const c = document.getElementById('clr-' + fieldName);
                if (c) c.value = hexVal.trim();
                refreshThemeMiniPreview(scope);
            }
        }

        function applyPresetColors(scope, presetKey) {
            const p = THEME_PRESETS[presetKey];
            if (!p) return;
            if (scope === 'platform') {
                setColorPair('platform_sidebar_from', p.sidebar_from);
                setColorPair('platform_sidebar_mid', p.sidebar_mid);
                setColorPair('platform_sidebar_to', p.sidebar_to);
                setColorPair('platform_primary', p.primary);
                setColorPair('platform_accent_color', p.accent);
                setColorPair('platform_highlight', p.highlight);
                setColorPair('platform_bg', p.bg);
                setColorPair('platform_hero_from', p.hero_from);
                setColorPair('platform_hero_to', p.hero_to);
            } else {
                setColorPair('theme_sidebar_from', p.sidebar_from);
                setColorPair('theme_sidebar_mid', p.sidebar_mid);
                setColorPair('theme_sidebar_to', p.sidebar_to);
                setColorPair('theme_primary', p.primary);
                setColorPair('theme_accent', p.accent);
                setColorPair('theme_highlight', p.highlight);
                setColorPair('theme_bg', p.bg);
                setColorPair('theme_hero_from', p.hero_from);
                setColorPair('theme_hero_to', p.hero_to);
            }
            refreshThemeMiniPreview(scope);
        }

        function refreshThemeMiniPreview(scope) {
            const g = id => document.getElementById('clr-' + id)?.value || '';
            if (scope === 'platform') {
                const wrap = document.getElementById('prev-platform-wrap');
                const sb   = document.getElementById('prev-platform-sidebar');
                const act  = document.getElementById('prev-platform-active-link');
                const hd   = document.getElementById('prev-platform-head');
                const b1   = document.getElementById('prev-platform-btn1');
                const b2   = document.getElementById('prev-platform-btn2');
                if (wrap) wrap.style.background = g('platform_bg');
                if (sb)   sb.style.background = `linear-gradient(180deg, ${g('platform_sidebar_from')} 0%, ${g('platform_sidebar_mid')} 52%, ${g('platform_sidebar_to')} 100%)`;
                if (act)  act.style.color = g('platform_primary');
                if (hd)   hd.style.color = g('platform_primary');
                if (b1)   b1.style.background = g('platform_accent_color');
                if (b2)   b2.style.background = g('platform_highlight');
            } else {
                const wrap = document.getElementById('prev-theme-wrap');
                const sb   = document.getElementById('prev-theme-sidebar');
                const act  = document.getElementById('prev-theme-active-link');
                const hd   = document.getElementById('prev-theme-head');
                const b1   = document.getElementById('prev-theme-btn1');
                const b2   = document.getElementById('prev-theme-btn2');
                const hero = document.getElementById('prev-theme-hero');
                if (wrap) wrap.style.background = g('theme_bg');
                if (sb)   sb.style.background = `linear-gradient(180deg, ${g('theme_sidebar_from')} 0%, ${g('theme_sidebar_mid')} 52%, ${g('theme_sidebar_to')} 100%)`;
                if (act)  act.style.color = g('theme_primary');
                if (hd)   hd.style.color = g('theme_primary');
                if (b1)   b1.style.background = g('theme_accent');
                if (b2)   b2.style.background = g('theme_highlight');
                if (hero) hero.style.background = `linear-gradient(135deg, ${g('theme_hero_from')} 0%, ${g('theme_primary')} 54%, ${g('theme_hero_to')} 100%)`;
            }
        }

        function previewImageSlot(inputEl, imgId, emptyId) {
            const file = inputEl.files && inputEl.files[0];
            if (!file) return;
            const img = document.getElementById(imgId);
            const empty = document.getElementById(emptyId);
            if (img) {
                img.src = URL.createObjectURL(file);
                img.classList.remove('hidden');
            }
            if (empty) {
                empty.classList.add('hidden');
            }
        }

        function customSectionsBuilder(initial) {
            const normalized = Array.isArray(initial) ? initial.map((item, idx) => ({
                _uid: Date.now() + '-' + idx + '-' + Math.random(),
                nav_label: item.nav_label || '',
                badge: item.badge || '',
                title: item.title || '',
                description: item.description || '',
                cta_text: item.cta_text || '',
                cta_url: item.cta_url || '',
                images: Array.isArray(item.images) ? item.images : [],
                newPreviews: [],
            })) : [];

            return {
                assetBase: @json(rtrim(asset(''), '/')),
                sections: normalized,
                addSection() {
                    this.sections.push({
                        _uid: Date.now() + '-' + Math.random(),
                        nav_label: '',
                        badge: '',
                        title: '',
                        description: '',
                        cta_text: '',
                        cta_url: '',
                        images: [],
                        newPreviews: [],
                    });
                },
                removeSection(index) {
                    this.sections.splice(index, 1);
                },
                removeExistingImage(secIdx, imgIdx) {
                    this.sections[secIdx].images.splice(imgIdx, 1);
                },
                previewMulti(secIdx, event) {
                    const files = Array.from(event.target.files || []);
                    this.sections[secIdx].newPreviews = files.map(f => URL.createObjectURL(f));
                }
            };
        }
    </script>
</x-app-layout>