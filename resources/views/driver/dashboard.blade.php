@php
    $isOverview = request('tab') === 'overview';
    $initialSubTab = request('view') === 'parties' ? 'parties' : 'transactions';
    $cashShare = $todayTotal > 0 ? round(($todayCash / $todayTotal) * 100, 1) : 0;
    $maxStockQty = max(1, (float) ($currentStocks->max('quantity') ?? 1));
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">
                    {{ $isOverview ? 'Driver Summary' : 'Driver Home' }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 font-medium mt-0.5">
                    Welcome back, <span class="font-bold text-[#0A2540]">{{ $user->name }}</span>
                    · Vehicle: <span class="font-black text-[#E11D2E]">{{ $vehicle->plate_number ?? '—' }}</span>
                    · {{ now()->format('d M Y') }}
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @if($vehicle)
                    <a href="{{ route('driver.pos') }}"
                       class="inline-flex items-center gap-1.5 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-4 py-2 rounded-full font-black text-xs sm:text-sm shadow-md shadow-red-200 transition">
                        + New Sale (POS)
                    </a>
                @endif
                <button type="button" onclick="openReceivePaymentModal()"
                        class="inline-flex items-center gap-1.5 bg-[#00A651] hover:bg-[#007A3D] text-white px-4 py-2 rounded-full font-black text-xs sm:text-sm shadow-md shadow-green-200 transition">
                    + Receive Payment
                </button>
                <a href="{{ route('driver.sales') }}"
                   class="inline-flex items-center gap-1.5 bg-[#0A2540] hover:bg-[#123A62] text-white px-4 py-2 rounded-full font-bold text-xs sm:text-sm shadow-md shadow-slate-300 transition">
                    My Sales
                </a>
                @if($shopOrdersEnabled ?? false)
                <a href="{{ route('driver.orders') }}"
                   class="inline-flex items-center gap-1.5 bg-[#00A651] hover:bg-[#007A3D] text-white px-4 py-2 rounded-full font-black text-xs sm:text-sm shadow-md shadow-green-200 transition">
                    📋 Mere Orders
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    @push('styles')
    <style>
        .v-canvas {
            background: var(--theme-bg, #F1F5F9);
            min-height: calc(100vh - 7rem);
        }
        .v-tabs-bar {
            background: linear-gradient(135deg, var(--theme-primary, #0A2540) 0%, #123A62 100%);
            padding: 12px 14px 14px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            border-bottom: 3px solid var(--theme-accent, #E11D2E);
            box-shadow: 0 4px 14px rgba(10, 37, 64, 0.14);
        }
        .v-tab-pill {
            height: 38px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            background: rgba(255, 255, 255, 0.11);
            color: #ffffff;
            cursor: pointer;
            transition: all .15s ease;
        }
        .v-tab-pill.active {
            background: var(--theme-accent, #E11D2E);
            border-color: var(--theme-accent, #E11D2E);
            color: #ffffff;
            font-weight: 900;
            box-shadow: 0 4px 12px rgba(225, 29, 46, 0.42);
        }
        .v-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 14px rgba(10, 37, 64, 0.06);
        }
        .v-kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .v-kpi-box {
            border-radius: 16px;
            padding: 13px 14px;
            color: #ffffff;
            box-shadow: 0 6px 16px -4px rgba(10, 37, 64, 0.22);
            display: block;
            text-decoration: none;
        }
        .v-kpi-box.is-navy   { background: linear-gradient(135deg, #0A2540 0%, #123A62 100%); }
        .v-kpi-box.is-green  { background: linear-gradient(135deg, #00A651 0%, #007A3D 100%); }
        .v-kpi-box.is-red    { background: linear-gradient(135deg, #E11D2E 0%, #B80A1A 100%); }
        .v-kpi-box.is-slate  { background: linear-gradient(135deg, #123A62 0%, #0A2540 100%); border-bottom: 3px solid #00A651; }
        .v-quick-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
        }
        .v-quick-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 6px;
            padding: 4px 2px;
            text-decoration: none;
            color: var(--theme-primary, #0A2540);
            background: transparent;
            border: 0;
            cursor: pointer;
        }
        .v-quick-tray {
            width: 46px;
            height: 38px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .v-quick-tray.navy {
            background: rgba(10, 37, 64, 0.09);
            color: var(--theme-primary, #0A2540);
        }
        .v-quick-tray.red {
            background: rgba(225, 29, 46, 0.11);
            color: var(--theme-accent, #E11D2E);
        }
        .v-quick-tray.green {
            background: rgba(0, 166, 81, 0.11);
            color: var(--theme-highlight, #00A651);
        }
        .v-quick-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--theme-primary, #0A2540);
            line-height: 1.2;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .v-search-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .v-search-box {
            flex: 1;
            position: relative;
        }
        .v-search-box svg {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: var(--theme-primary, #0A2540);
            pointer-events: none;
        }
        .v-search-input {
            width: 100%;
            height: 42px;
            padding: 0 14px 0 40px;
            border-radius: 12px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--theme-primary, #0A2540);
            outline: none;
            box-shadow: 0 1px 4px rgba(10, 37, 64, 0.04);
        }
        .v-search-input:focus {
            border-color: var(--theme-accent, #E11D2E);
        }
        .v-filter-btn {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            color: var(--theme-primary, #0A2540);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            cursor: pointer;
        }
        .v-badge-sale {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .04em;
            background: rgba(10, 37, 64, 0.09);
            color: var(--theme-primary, #0A2540);
        }
        .v-badge-pay {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .04em;
            background: rgba(0, 166, 81, 0.12);
            color: var(--theme-highlight, #00A651);
        }
        .v-fab {
            position: fixed;
            left: 50%;
            transform: translateX(-50%);
            bottom: 72px;
            z-index: 38;
            height: 44px;
            padding: 0 22px;
            border-radius: 9999px;
            background: var(--theme-accent, #E11D2E);
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 10px 24px -4px rgba(225, 29, 46, 0.45);
            text-decoration: none;
            border: 0;
            cursor: pointer;
            white-space: nowrap;
        }
        @media (min-width: 1024px) {
            .v-fab {
                bottom: 24px;
                left: auto;
                right: 28px;
                transform: none;
            }
        }
        .jt-hero-card {
            border-radius: 1rem;
        }
        .jt-glass-stat {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 0.75rem;
        }
        .v-body-pad {
            padding: 12px 14px 96px;
            max-width: 64rem;
            margin: 0 auto;
        }
        .v-chip-btn {
            padding: 5px 12px;
            border-radius: 9999px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .v-chip-btn.is-navy { background: var(--theme-primary, #0A2540); color: #ffffff; border-color: var(--theme-primary, #0A2540); }
        .v-chip-btn.is-red { background: var(--theme-accent, #E11D2E); color: #ffffff; border-color: var(--theme-accent, #E11D2E); }
        .v-chip-btn.is-green { background: var(--theme-highlight, #00A651); color: #ffffff; border-color: var(--theme-highlight, #00A651); }
        .v-modal-sheet {
            width: 100%;
            max-width: 28rem;
            background: #ffffff;
            border-top-left-radius: 22px;
            border-top-right-radius: 22px;
            padding: 20px;
            box-shadow: 0 -10px 35px rgba(10, 37, 64, 0.22);
        }
        @media (min-width: 640px) {
            .v-modal-sheet { border-radius: 16px; }
        }
        .v-txn-name { font-size: 15px; font-weight: 800; color: var(--theme-primary, #0A2540); text-decoration: none; }
        .v-txn-amt { font-size: 15px; font-weight: 800; color: var(--theme-primary, #0A2540); }
        .v-party-name { font-size: 14.5px; font-weight: 800; color: var(--theme-primary, #0A2540); }
        .v-party-amt { font-size: 14.5px; font-weight: 800; color: var(--theme-primary, #0A2540); }
        .v-label-sm { font-size: 11px; font-weight: 600; color: #64748b; }
    </style>
    @endpush

    <div class="v-canvas lg:-m-6 lg:rounded-xl overflow-x-hidden"
         x-data="driverHomeApp()"
         x-init="initOfflineState()">

        {{-- ALERTS --}}
        <div class="px-3 pt-3 space-y-2 max-w-5xl mx-auto">
            @if(session('error'))
                <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-xl font-semibold text-xs sm:text-sm shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if(!$vehicle)
                <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 px-4 py-3 rounded-xl font-semibold text-xs sm:text-sm shadow-sm">
                    Abhi aapko koi vehicle assign nahi hui hai. POS sale ke liye Admin se gaari assign karwayein.
                </div>
            @endif

            @if(session('success'))
                <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-xs sm:text-sm flex items-center justify-between gap-2 flex-wrap shadow-sm">
                    <span>{{ session('success') }}</span>
                    @if(session('print_payment_id'))
                        <a href="{{ route('payments.print', ['payment' => session('print_payment_id'), 'back' => url()->current()]) }}"
                           class="px-3 py-1 rounded-lg bg-[#0A2540] text-white font-black text-xs">
                            Print Receipt →
                        </a>
                    @endif
                </div>
            @endif
        </div>

        @if(!$isOverview)
            {{-- ═════════════ HOME MODE (MATCHING MOBILE SCREENSHOTS 1 & 5) ═════════════ --}}

            {{-- 1. SEGMENTED TOP TABS --}}
            <div class="v-tabs-bar max-w-5xl mx-auto lg:rounded-t-xl lg:mt-3">
                <button type="button"
                        @click="tab = 'transactions'"
                        :class="tab === 'transactions' ? 'active' : ''"
                        class="v-tab-pill">
                    Transaction Details
                </button>
                <button type="button"
                        @click="tab = 'parties'"
                        :class="tab === 'parties' ? 'active' : ''"
                        class="v-tab-pill">
                    Party Details
                </button>
            </div>

            <div class="v-body-pad space-y-3">

                {{-- 2. QUICK LINKS CARD --}}
                <div class="v-card p-4 border-t-2 border-t-[#0A2540]">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-1 h-4 rounded-full bg-[#E11D2E]"></span>
                        <span class="text-xs font-black uppercase tracking-wide text-[#0A2540]">Quick Links</span>
                    </div>

                    {{-- Quick Links for Transaction Details --}}
                    <div x-show="tab === 'transactions'" class="v-quick-grid">
                        <a href="{{ route('driver.pos') }}" class="v-quick-item">
                            <span class="v-quick-tray red">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </span>
                            <span class="v-quick-label">New Sale (POS)</span>
                        </a>

                        <a href="{{ route('driver.sales') }}" class="v-quick-item">
                            <span class="v-quick-tray navy">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </span>
                            <span class="v-quick-label">My Sales</span>
                        </a>

                        <button type="button" onclick="openReceivePaymentModal()" class="v-quick-item">
                            <span class="v-quick-tray green">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <span class="v-quick-label">Receive Pay</span>
                        </button>

                        <a href="{{ route('driver.stock.index') }}" class="v-quick-item">
                            <span class="v-quick-tray navy">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                            </span>
                            <span class="v-quick-label">Vehicle Stock</span>
                        </a>
                    </div>

                    {{-- Quick Links for Party Details --}}
                    <div x-show="tab === 'parties'" style="display:none;" class="v-quick-grid">
                        <a href="{{ route('driver.pos') }}" class="v-quick-item">
                            <span class="v-quick-tray red">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </span>
                            <span class="v-quick-label">New Sale (POS)</span>
                        </a>

                        <a href="{{ route('payments.index') }}" class="v-quick-item">
                            <span class="v-quick-tray green">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </span>
                            <span class="v-quick-label">Payments</span>
                        </a>

                        <a href="{{ route('sale-returns.index') }}" class="v-quick-item">
                            <span class="v-quick-tray navy">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                                </svg>
                            </span>
                            <span class="v-quick-label">Sale Returns</span>
                        </a>

                        <a href="{{ route('driver.dashboard', ['tab' => 'overview']) }}" class="v-quick-item">
                            <span class="v-quick-tray navy">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </span>
                            <span class="v-quick-label">Show All</span>
                        </a>
                    </div>
                </div>

                {{-- 2.5 SHOP ORDERS CARD (Phase 2) --}}
                @if($shopOrdersEnabled)
                <div class="v-card p-4 border-t-2 border-t-[#00A651]">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-1 h-4 rounded-full bg-[#00A651]"></span>
                            <span class="text-xs font-black uppercase tracking-wide text-[#0A2540]">Shop Orders</span>
                            <span id="drv-orders-sync-badge" class="hidden text-[10px] font-black bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full"></span>
                        </div>
                        <span class="text-[11px] font-bold text-slate-500">Aaj: {{ $shopOrdersSummary['todayCount'] }} orders · Rs {{ number_format($shopOrdersSummary['todayValue']) }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <a href="{{ route('driver.orders') }}" class="relative block bg-[#0A2540] hover:bg-[#123A62] text-white rounded-2xl px-4 py-3.5 transition">
                            <div class="font-black text-sm">📋 Mere Orders</div>
                            <div class="text-[11px] font-semibold text-blue-200 mt-0.5">Status dekhein</div>
                            @if($shopOrdersSummary['pendingCount'] > 0)
                                <span class="absolute top-2.5 right-2.5 bg-[#E11D2E] text-white text-[10px] font-black px-2 py-0.5 rounded-full">{{ $shopOrdersSummary['pendingCount'] }} naya</span>
                            @endif
                        </a>
                        <a href="{{ route('driver.orders.create') }}" class="block bg-[#00A651] hover:bg-[#007A3D] text-white rounded-2xl px-4 py-3.5 transition shadow-md shadow-green-200">
                            <div class="font-black text-sm">＋ Naya Order Lo</div>
                            <div class="text-[11px] font-semibold text-green-100 mt-0.5">Shop se order lein</div>
                        </a>
                    </div>
                </div>
                @endif

                {{-- 2.6 COMPACT 2x2 DRIVER SUMMARY BOXES (JALIL TRADERS BRAND COLORS) --}}
                <div class="v-kpi-grid">
                    <div class="v-kpi-box is-navy">
                        <div class="text-[10px] font-black uppercase tracking-wider text-blue-200">Today's Sales</div>
                        <div class="text-base font-black text-white tabular-nums mt-0.5">Rs. {{ number_format($todayTotal, 0) }}</div>
                        <div class="text-[10px] font-semibold text-blue-100 mt-0.5">{{ $todayCount }} {{ $todayCount === 1 ? 'sale' : 'sales' }}</div>
                    </div>
                    <div class="v-kpi-box is-green">
                        <div class="text-[10px] font-black uppercase tracking-wider text-green-100">Today Cash</div>
                        <div class="text-base font-black text-white tabular-nums mt-0.5">Rs. {{ number_format($todayCash, 0) }}</div>
                        <div class="text-[10px] font-semibold text-green-100 mt-0.5">{{ $cashShare }}% collected</div>
                    </div>
                    <div class="v-kpi-box is-red">
                        <div class="text-[10px] font-black uppercase tracking-wider text-red-100">Today Credit</div>
                        <div class="text-base font-black text-white tabular-nums mt-0.5">Rs. {{ number_format($todayCredit, 0) }}</div>
                        <div class="text-[10px] font-semibold text-red-50 mt-0.5">Unpaid bills</div>
                    </div>
                    <a href="{{ route('driver.stock.index') }}" class="v-kpi-box is-slate">
                        <div class="text-[10px] font-black uppercase tracking-wider text-blue-200">Vehicle Stock</div>
                        <div class="text-base font-black text-white tabular-nums mt-0.5">{{ number_format($totalItems, 1) }} <span class="text-[10px] font-bold text-blue-200">units</span></div>
                        <div class="text-[10px] font-bold mt-0.5" style="color:#4ADE80;">Rs. {{ number_format($totalStockValue, 0) }} →</div>
                    </a>
                </div>

                {{-- 3. SEARCH & FILTER BAR --}}
                <div class="v-search-wrap">
                    <div class="v-search-box">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               x-model="search"
                               :placeholder="tab === 'transactions' ? 'Search for a transaction' : 'Search any party'"
                               class="v-search-input">
                    </div>

                    <button type="button"
                            @click="showFilterBar = !showFilterBar"
                            class="v-filter-btn"
                            :class="filterMode !== 'all' ? 'ring-2 ring-sky-400' : ''"
                            title="Filter">
                        <svg x-show="tab === 'transactions'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <svg x-show="tab === 'parties'" style="display:none;" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 5v.01M12 12v.01M12 19v.01"/>
                        </svg>
                    </button>
                </div>

                {{-- QUICK FILTER CHIPS --}}
                <div x-show="showFilterBar" style="display:none;" class="flex items-center gap-2 flex-wrap">
                    <template x-if="tab === 'transactions'">
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" @click="filterMode = 'all'" :class="filterMode === 'all' ? 'is-navy' : ''" class="v-chip-btn">All</button>
                            <button type="button" @click="filterMode = 'sale'" :class="filterMode === 'sale' ? 'is-navy' : ''" class="v-chip-btn">Sales</button>
                            <button type="button" @click="filterMode = 'payment'" :class="filterMode === 'payment' ? 'is-green' : ''" class="v-chip-btn">Payment-In</button>
                            <button type="button" @click="filterMode = 'due'" :class="filterMode === 'due' ? 'is-red' : ''" class="v-chip-btn">Due Only</button>
                        </div>
                    </template>
                    <template x-if="tab === 'parties'">
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" @click="partyFilter = 'all'" :class="partyFilter === 'all' ? 'is-navy' : ''" class="v-chip-btn">All Parties</button>
                            <button type="button" @click="partyFilter = 'due'" :class="partyFilter === 'due' ? 'is-red' : ''" class="v-chip-btn">You'll Get (Due)</button>
                            <button type="button" @click="partyFilter = 'settled'" :class="partyFilter === 'settled' ? 'is-green' : ''" class="v-chip-btn">Settled (Rs. 0)</button>
                        </div>
                    </template>
                </div>

                {{-- 4A. TRANSACTION DETAILS CARDS (Screenshot 5) --}}
                <div x-show="tab === 'transactions'" class="space-y-3">
                    <template x-if="filteredTransactions.length === 0">
                        <div class="v-card p-8 text-center">
                            <div class="text-sm font-bold text-slate-500">Koi transaction nahi mili</div>
                            <p class="text-xs text-slate-400 mt-1">Nayi sale karne ke liye neeche "Add New Sale" dabayein.</p>
                        </div>
                    </template>

                    <template x-for="txn in filteredTransactions" :key="txn.kind + '-' + txn.id">
                        <div class="v-card p-4 transition hover:shadow-md"
                             :style="txn.kind === 'payment' ? 'border-left: 4px solid #00A651;' : 'border-left: 4px solid #0A2540;'">
                            <div class="flex items-start justify-between gap-2">
                                <a :href="txn.view_url" class="v-txn-name truncate hover:underline">
                                    <span x-text="txn.customer_name"></span>
                                </a>
                                <div class="text-right shrink-0">
                                    <div class="v-label-sm font-bold leading-tight" x-text="'#' + txn.ref"></div>
                                    <div class="v-label-sm mt-0.5" x-text="txn.date_display"></div>
                                </div>
                            </div>

                            <div class="mt-1.5">
                                <span :class="txn.kind === 'payment' ? 'v-badge-pay' : 'v-badge-sale'"
                                      x-text="txn.badge"></span>
                            </div>

                            <div class="mt-3 flex items-end justify-between gap-2">
                                <div class="flex items-center gap-6 sm:gap-10">
                                    <div>
                                        <div class="v-label-sm">Total</div>
                                        <div class="v-txn-amt tabular-nums"
                                             x-text="'Rs. ' + formatMoney(txn.total)"></div>
                                    </div>
                                    <div>
                                        <div class="v-label-sm" x-text="txn.secondary_lbl"></div>
                                        <div class="v-txn-amt tabular-nums"
                                             :style="txn.kind === 'sale' && txn.balance > 0 ? 'color:#E11D2E' : ''"
                                             x-text="'Rs. ' + formatMoney(txn.balance)"></div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1 shrink-0">
                                    <button type="button"
                                            @click="printTxnReceipt(txn)"
                                            title="Print Receipt (BT / Browser)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#E11D2E] hover:bg-[#B80A1A] text-white text-[10px] font-black transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                        </svg>
                                        Print
                                    </button>

                                    <button type="button"
                                            @click="shareTransaction(txn)"
                                            title="Share WhatsApp"
                                            class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-green-50 hover:text-[#00A651] transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                        </svg>
                                    </button>

                                    <button type="button"
                                            @click="openTxnActions(txn)"
                                            title="More Options"
                                            class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-[#0A2540] transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 5v.01M12 12v.01M12 19v.01"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- 4B. PARTY DETAILS LIST (Screenshot 1) --}}
                <div x-show="tab === 'parties'" style="display:none;">
                    <div class="v-card overflow-hidden divide-y divide-slate-100">
                        <template x-if="filteredParties.length === 0">
                            <div class="p-8 text-center">
                                <div class="text-sm font-bold text-slate-500">Koi party nahi mili</div>
                                <p class="text-xs text-slate-400 mt-1">Nayi party add karne ke liye "Add New Party" dabayein.</p>
                            </div>
                        </template>

                        <template x-for="party in filteredParties" :key="'party-' + party.id">
                            <button type="button"
                                    @click="openPartySheet(party)"
                                    class="w-full px-4 py-3.5 flex items-center justify-between gap-3 text-left hover:bg-slate-50 transition">
                                <div class="min-w-0">
                                    <div class="v-party-name truncate" x-text="party.name"></div>
                                    <div class="v-label-sm mt-0.5"
                                         x-show="party.last_date || party.phone"
                                         x-text="party.last_date ? party.last_date : party.phone"></div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="v-party-amt tabular-nums"
                                         :style="party.due > 0 ? '' : 'color:#64748b'"
                                         x-text="'Rs. ' + formatWhole(party.due)"></div>
                                    <div x-show="party.due > 0"
                                         class="v-label-sm mt-0.5" style="color:#64748b;">
                                        You'll Get
                                    </div>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- FLOATING RED PILL BUTTON (ALWAYS VISIBLE FOR POS SALE & ADD PARTY) --}}
            <a x-show="tab === 'transactions'"
               href="{{ route('driver.pos') }}"
               class="v-fab">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.3" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>
                </svg>
                <span>+ Add New Sale (POS)</span>
            </a>

            <button x-show="tab === 'parties'"
                    style="display:none;"
                    type="button"
                    @click="openAddPartyModal()"
                    class="v-fab">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
                <span>Add New Party</span>
            </button>

        @else
            {{-- ═════════════ DASHBOARD OVERVIEW TAB (?tab=overview) ═════════════ --}}
            <div class="v-body-pad space-y-4">

                {{-- Driver Vehicle Banner --}}
                <div class="v-card p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Driver Overview</div>
                        <div class="text-lg font-black truncate" style="color:#0F172A;">{{ $user->name }}</div>
                        <div class="text-xs font-bold text-[#E11D2E]">
                            Vehicle: {{ $vehicle->plate_number ?? 'Not Assigned' }} · {{ now()->format('d M Y') }}
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('driver.dashboard') }}"
                           class="px-3 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-xs font-black text-[#0A2540]">
                            ← Home Feed
                        </a>
                    </div>
                </div>

                {{-- 4 Summary Cards --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="jt-hero-card bg-[#0A2540] p-4 shadow-md text-center flex flex-col items-center justify-center">
                        <div class="text-[11px] font-semibold text-blue-100">Today's Sales</div>
                        <div class="text-lg sm:text-2xl font-black text-white tabular-nums mt-1">
                            Rs. {{ number_format($todayTotal, 0) }}
                        </div>
                        <div class="mt-1 text-[10px] font-semibold text-blue-200">
                            {{ $todayCount }} {{ $todayCount === 1 ? 'sale' : 'sales' }} today
                        </div>
                    </div>

                    <div class="jt-hero-card bg-[#00A651] p-4 shadow-md text-center flex flex-col items-center justify-center">
                        <div class="text-[11px] font-semibold text-green-100">Today Cash</div>
                        <div class="text-lg sm:text-2xl font-black text-white tabular-nums mt-1">
                            Rs. {{ number_format($todayCash, 0) }}
                        </div>
                        <div class="mt-1 text-[10px] font-semibold text-green-100">
                            {{ $cashShare }}% cash collected
                        </div>
                    </div>

                    <div class="jt-hero-card bg-[#E11D2E] p-4 shadow-md text-center flex flex-col items-center justify-center">
                        <div class="text-[11px] font-semibold text-red-100">Today Credit</div>
                        <div class="text-lg sm:text-2xl font-black text-white tabular-nums mt-1">
                            Rs. {{ number_format($todayCredit, 0) }}
                        </div>
                        <div class="mt-1 text-[10px] font-semibold text-red-100">
                            Unpaid on today's bills
                        </div>
                    </div>

                    <a href="{{ route('driver.stock.index') }}"
                       class="jt-hero-card bg-white border border-slate-200 p-4 shadow-sm text-center flex flex-col items-center justify-center">
                        <div class="text-[11px] font-semibold text-slate-500">Stock On Vehicle</div>
                        <div class="text-lg sm:text-2xl font-black text-[#0A2540] tabular-nums mt-1">
                            {{ number_format($totalItems, 1) }} <span class="text-xs font-bold text-slate-400">units</span>
                        </div>
                        <div class="mt-1 text-[10px] font-bold text-[#00A651]">
                            Rs. {{ number_format($totalStockValue, 0) }} →
                        </div>
                    </a>
                </div>

                @if($todayAssignment)
                <div class="jt-hero-card bg-gradient-to-br from-[#0A2540] to-[#123A62] p-4 shadow-md text-white border-b-4 border-[#E11D2E]">
                    <div class="flex items-center justify-between gap-2 mb-3 flex-wrap">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#00A651]"></span>
                            <span class="text-xs font-black uppercase tracking-wider text-blue-200">Today's Load</span>
                            <span class="px-2 py-0.5 rounded-full bg-white/15 text-xs font-black">{{ $todayAssignment->assignment_no }}</span>
                        </div>
                        <a href="{{ route('driver.stock.show', $todayAssignment) }}"
                           class="text-[11px] font-bold text-white bg-white/15 px-3 py-1 rounded-full">
                            View →
                        </a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                        @foreach($todayAssignment->items as $item)
                            <div class="jt-glass-stat px-3 py-2 flex justify-between items-center gap-2">
                                <span class="text-xs font-bold text-white truncate">{{ $item->product->name }}</span>
                                <span class="text-xs shrink-0">
                                    <span class="font-black">{{ $item->quantity }}</span> ·
                                    <span class="text-green-300 font-black">{{ number_format($item->on_vehicle_now ?? 0, 1) }}</span> left
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Vehicle Stock Mix & Outstanding Credit --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="v-card p-4">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h3 class="text-sm sm:text-base font-black" style="color:#0F172A;">Current Stock in Vehicle</h3>
                                <p class="text-[11px] text-slate-500">{{ $currentStocks->count() }} items · Rs. {{ number_format($totalStockValue, 0) }}</p>
                            </div>
                            <a href="{{ route('driver.stock.index') }}" class="text-xs font-bold text-[#00A651]">Manage →</a>
                        </div>
                        <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                            @forelse($currentStocks as $stk)
                                <div class="py-2.5 flex items-center justify-between gap-2">
                                    <span class="text-xs sm:text-sm font-bold truncate" style="color:#0F172A;">{{ $stk->product->name ?? 'N/A' }}</span>
                                    <span class="text-xs font-black text-[#00A651] tabular-nums shrink-0">
                                        {{ number_format($stk->quantity, 1) }} {{ $stk->product?->displayUnit() ?? '' }}
                                    </span>
                                </div>
                            @empty
                                <div class="py-8 text-center text-xs font-bold text-slate-400">No stock loaded on vehicle</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="v-card p-4">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h3 class="text-sm sm:text-base font-black" style="color:#0F172A;">Outstanding Credit</h3>
                                <p class="text-[11px] text-slate-500">Unpaid bills for recovery</p>
                            </div>
                            <a href="{{ route('payments.index') }}" class="text-xs font-bold text-[#E11D2E]">Payments →</a>
                        </div>
                        <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                            @forelse($creditCustomers as $sale)
                                <div class="py-2.5 flex items-center justify-between gap-2">
                                    <a href="{{ route('driver.sale.show', $sale) }}" class="min-w-0 flex-1">
                                        <div class="text-xs sm:text-sm font-bold truncate" style="color:#0F172A;">{{ $sale->customer->name ?? 'Walk-in' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $sale->invoice_no }} · {{ $sale->created_at->format('d M, H:i') }}</div>
                                    </a>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="text-xs font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($sale->due_amount, 0) }}</span>
                                        @if($sale->customer)
                                            <button type="button"
                                                    onclick="openReceivePaymentModal({ customerId: {{ $sale->customer->id }}, customerName: @js($sale->customer->name), dueAmount: {{ (float) $sale->due_amount }} })"
                                                    class="px-2.5 py-1 rounded-lg bg-[#00A651] text-white text-[10px] font-black">
                                                + Receive
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="py-8 text-center text-xs font-bold text-slate-400">No outstanding credit</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- ═════════════ PARTY ACTION BOTTOM SHEET ═════════════ --}}
        <div x-show="selectedParty"
             style="display:none;"
             class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4"
             @click.self="selectedParty = null">
            <div class="v-modal-sheet space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="min-w-0">
                        <div class="text-base font-black truncate" style="color:#0F172A;" x-text="selectedParty?.name"></div>
                        <div class="text-xs font-semibold text-slate-500"
                             x-text="selectedParty?.phone ? selectedParty.phone : 'No phone saved'"></div>
                    </div>
                    <button type="button" @click="selectedParty = null"
                            class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-black">✕</button>
                </div>

                <div class="p-3.5 rounded-2xl flex items-center justify-between" style="background:#F1F5F9;">
                    <span class="text-xs font-bold text-slate-600">Current Balance (Baqaya)</span>
                    <span class="text-lg font-black tabular-nums"
                          :class="(selectedParty?.due || 0) > 0 ? 'text-[#E11D2E]' : 'text-[#00A651]'"
                          x-text="'Rs. ' + formatMoney(selectedParty?.due || 0)"></span>
                </div>

                <div class="grid grid-cols-1 gap-2.5">
                    @if($vehicle)
                        <a :href="selectedParty?.pos_url"
                           class="w-full py-3 rounded-xl bg-[#E11D2E] text-white font-black text-sm text-center">
                            + New Sale for This Party
                        </a>
                    @endif
                    <button type="button"
                            @click="let p = selectedParty; selectedParty = null; openReceivePaymentModal({ customerId: p.id, customerName: p.name, dueAmount: p.due })"
                            class="w-full py-3 rounded-xl bg-[#00A651] text-white font-black text-sm">
                        + Receive Payment
                    </button>
                    <a :href="selectedParty?.ledger_url"
                       class="w-full py-3 rounded-xl bg-[#0A2540] text-white font-bold text-sm text-center">
                        View Party Khata / Statement
                    </a>
                </div>
            </div>
        </div>

        {{-- ═════════════ TRANSACTION ACTION BOTTOM SHEET ═════════════ --}}
        <div x-show="selectedTxn"
             style="display:none;"
             class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4"
             @click.self="selectedTxn = null">
            <div class="v-modal-sheet space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <div class="text-base font-black" style="color:#0F172A;" x-text="selectedTxn?.customer_name"></div>
                        <div class="text-xs text-slate-500" x-text="'#' + (selectedTxn?.ref || '') + ' · ' + (selectedTxn?.date_display || '')"></div>
                    </div>
                    <button type="button" @click="selectedTxn = null"
                            class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-black">✕</button>
                </div>

                <a :href="selectedTxn?.view_url"
                   class="block w-full py-3 rounded-xl bg-[#0A2540] text-white font-bold text-sm text-center">
                    View Full Details
                </a>
                <button type="button"
                        @click="let t = selectedTxn; selectedTxn = null; printTxnReceipt(t)"
                        class="w-full py-3 rounded-xl bg-[#E11D2E] hover:bg-[#B80A1A] text-white font-black text-sm inline-flex items-center justify-center gap-2 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print Receipt
                </button>
                <template x-if="selectedTxn && selectedTxn.kind === 'sale' && selectedTxn.balance > 0 && selectedTxn.customer_id">
                    <button type="button"
                            @click="let t = selectedTxn; selectedTxn = null; openReceivePaymentModal({ customerId: t.customer_id, customerName: t.customer_name, dueAmount: t.balance })"
                            class="w-full py-3 rounded-xl bg-[#00A651] text-white font-black text-sm">
                        + Receive Payment (Rs. <span x-text="formatWhole(selectedTxn.balance)"></span>)
                    </button>
                </template>
            </div>
        </div>

        {{-- ═════════════ ADD NEW PARTY MODAL ═════════════ --}}
        <div x-show="addPartyModal"
             style="display:none;"
             class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4"
             @click.self="addPartyModal = false">
            <div class="v-modal-sheet space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-black" style="color:#0F172A;">Add New Party</h3>
                    <button type="button" @click="addPartyModal = false"
                            class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 font-black">✕</button>
                </div>

                <div x-show="partyError" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-bold text-[#E11D2E]" x-text="partyError"></div>

                <form @submit.prevent="submitNewParty" class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Party / Customer Name *</label>
                        <input type="text" x-model="newParty.name" required placeholder="e.g. Haji Abdul Hadi"
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#0A2540] outline-none text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Phone / WhatsApp</label>
                        <input type="text" x-model="newParty.phone" placeholder="03001234567"
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#0A2540] outline-none text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Party Type</label>
                        <select x-model="newParty.type"
                                class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#0A2540] outline-none text-sm font-bold bg-white">
                            <option value="retail">Retail</option>
                            <option value="wholesale">Wholesale</option>
                        </select>
                    </div>
                    <button type="submit" :disabled="savingParty"
                            class="w-full py-3 rounded-xl bg-[#E11D2E] hover:bg-[#B80A1A] text-white font-black text-sm transition disabled:opacity-50">
                        <span x-show="!savingParty">Save Party</span>
                        <span x-show="savingParty">Saving...</span>
                    </button>
                </form>
            </div>
        </div>

    </div>

    @include('payments.partials.receive-modal')

    <script>
        function driverHomeApp() {
            return {
                tab: @js($initialSubTab),
                search: '',
                showFilterBar: false,
                filterMode: 'all',
                partyFilter: 'all',
                serverTransactions: @json($transactions),
                serverParties: @json($parties),
                offlineTransactions: [],
                offlineParties: [],
                selectedParty: null,
                selectedTxn: null,
                addPartyModal: false,
                savingParty: false,
                partyError: '',
                newParty: { name: '', phone: '', type: 'retail' },

                get transactions() {
                    return [...this.offlineTransactions, ...this.serverTransactions];
                },

                get parties() {
                    return [...this.offlineParties, ...this.serverParties];
                },

                async initOfflineState() {
                    await this.loadOfflineQueue();
                    window.addEventListener('jt-offline-queue-changed', () => this.loadOfflineQueue());
                    window.addEventListener('jt-driver-synced', () => {
                        this.loadOfflineQueue();
                        setTimeout(() => { window.location.reload(); }, 900);
                    });
                },

                async loadOfflineQueue() {
                    if (!window.JTDriverOffline) return;
                    const pending = await window.JTDriverOffline.getPending();
                    const txns = [];
                    const custs = [];

                    pending.slice().reverse().forEach(op => {
                        const dt = new Date(op.created_at || Date.now());
                        const dateStr = dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: '2-digit' });

                        if (op.kind === 'sale') {
                            txns.push({
                                kind:          'sale',
                                badge:         'OFFLINE SALE · PENDING',
                                id:            op.client_ref,
                                ref:           op.client_ref,
                                customer_id:   op.payload?.customer_id || null,
                                customer_name: op.summary?.customer_name || 'Walk-in Customer',
                                phone:         op.summary?.phone || op.payload?.customer_phone || '',
                                date_display:  dateStr,
                                timestamp:     Math.floor((op.created_at || Date.now()) / 1000),
                                total:         parseFloat(op.summary?.total || 0),
                                paid:          parseFloat(op.summary?.paid || 0),
                                balance:       parseFloat(op.summary?.due || 0),
                                discount:      parseFloat(op.summary?.discount || op.payload?.discount || 0),
                                items:         Array.isArray(op.summary?.items) ? op.summary.items : [],
                                secondary_lbl: 'Balance',
                                payment_type:  (op.payload?.payment_type || 'CASH').toUpperCase(),
                                view_url:      '#',
                                print_url:     '#',
                                is_offline:    true,
                            });
                        } else if (op.kind === 'payment') {
                            txns.push({
                                kind:          'payment',
                                badge:         'OFFLINE PAY · PENDING',
                                id:            op.client_ref,
                                ref:           op.client_ref,
                                customer_id:   op.payload?.customer_id || null,
                                customer_name: op.summary?.customer_name || 'Customer',
                                phone:         '',
                                date_display:  dateStr,
                                timestamp:     Math.floor((op.created_at || Date.now()) / 1000),
                                total:         parseFloat(op.payload?.amount || 0),
                                paid:          parseFloat(op.payload?.amount || 0),
                                balance:       parseFloat(op.payload?.amount || 0),
                                secondary_lbl: (op.payload?.payment_method || 'Cash').toUpperCase(),
                                payment_type:  'PAYMENT',
                                view_url:      '#',
                                print_url:     '#',
                                is_offline:    true,
                            });
                        } else if (op.kind === 'customer') {
                            custs.push({
                                id:         op.payload?.temp_id || op.client_ref,
                                name:       op.payload?.name || 'Customer',
                                phone:      op.payload?.phone || '',
                                email:      '',
                                type:       op.payload?.type || 'retail',
                                due:        0,
                                last_date:  'Offline Pending',
                                ledger_url: '#',
                                pos_url:    @json(route('driver.pos')),
                            });
                        }
                    });

                    this.offlineTransactions = txns;
                    this.offlineParties = custs;
                },

                get filteredTransactions() {
                    const q = this.search.trim().toLowerCase();
                    return this.transactions.filter(t => {
                        if (this.filterMode === 'sale' && t.kind !== 'sale') return false;
                        if (this.filterMode === 'payment' && t.kind !== 'payment') return false;
                        if (this.filterMode === 'due' && !(t.kind === 'sale' && t.balance > 0)) return false;
                        if (!q) return true;
                        return (t.customer_name || '').toLowerCase().includes(q)
                            || (t.ref || '').toLowerCase().includes(q)
                            || (t.date_display || '').toLowerCase().includes(q)
                            || (t.badge || '').toLowerCase().includes(q);
                    });
                },

                get filteredParties() {
                    const q = this.search.trim().toLowerCase();
                    return this.parties.filter(p => {
                        if (this.partyFilter === 'due' && !(p.due > 0)) return false;
                        if (this.partyFilter === 'settled' && p.due > 0) return false;
                        if (!q) return true;
                        return (p.name || '').toLowerCase().includes(q)
                            || (p.phone || '').toLowerCase().includes(q);
                    });
                },

                formatMoney(val) {
                    const n = parseFloat(val || 0);
                    return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },

                formatWhole(val) {
                    const n = parseFloat(val || 0);
                    return Math.round(n).toLocaleString('en-US');
                },

                openPartySheet(party) {
                    this.selectedParty = party;
                },

                openTxnActions(txn) {
                    this.selectedTxn = txn;
                },

                openAddPartyModal() {
                    this.partyError = '';
                    this.newParty = { name: '', phone: '', type: 'retail' };
                    this.addPartyModal = true;
                },

                async submitNewParty() {
                    if (!this.newParty.name.trim()) {
                        this.partyError = 'Party name zaroori hai.';
                        return;
                    }
                    this.savingParty = true;
                    this.partyError = '';

                    const queueOfflineParty = async () => {
                        if (!window.JTDriverOffline) {
                            this.partyError = 'Network error. Dobara try karein.';
                            return false;
                        }
                        const tempId = 'tmp-' + Date.now();
                        await window.JTDriverOffline.enqueue('customer', {
                            temp_id: tempId,
                            name: this.newParty.name.trim(),
                            phone: (this.newParty.phone || '').trim(),
                            type: this.newParty.type || 'retail',
                        }, { name: this.newParty.name.trim() });
                        this.addPartyModal = false;
                        if (window.toastr) toastr.success('✓ Party offline save ho gayi (Net ON hotay hi sync hogi).');
                        return true;
                    };

                    if (!navigator.onLine) {
                        await queueOfflineParty();
                        this.savingParty = false;
                        return;
                    }

                    try {
                        const res = await fetch(@json(route('customers.quickStore')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            },
                            body: JSON.stringify(this.newParty)
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            this.partyError = data.message || 'Party save nahi ho saki.';
                            this.savingParty = false;
                            return;
                        }
                        const c = data.customer;
                        this.serverParties.unshift({
                            id: c.id,
                            name: c.name,
                            phone: c.phone || '',
                            email: '',
                            type: c.type || 'retail',
                            due: 0,
                            last_date: null,
                            ledger_url: @json(url('baqaya')) + '/' + c.id,
                            pos_url: @json(route('driver.pos')) + '?customer_id=' + c.id
                        });
                        this.addPartyModal = false;
                    } catch (e) {
                        await queueOfflineParty();
                    } finally {
                        this.savingParty = false;
                    }
                },

                printTxnReceipt(txn) {
                    const btActive = window.JTThermalPrinter && window.JTThermalPrinter.getMode() !== 'browser';
                    if (txn.is_offline || btActive) {
                        const brand = @json(\App\Models\SiteSetting::brandContext());
                        const payload = {
                            kind:         txn.kind === 'payment' ? 'payment' : 'sale',
                            brand_name:   brand.upper_name || brand.full_name || 'JALIL TRADERS',
                            tagline:      brand.tagline || 'Wholesale & Retail ERP',
                            brand_phone:  brand.phone || '',
                            powered_by:   brand.full_name || 'Jalil Traders',
                            invoice_no:   txn.ref,
                            date:         txn.date_display,
                            driver:       @json($user->name),
                            vehicle:      @json($vehicle->plate_number ?? ''),
                            customer:     txn.customer_name,
                            phone:        txn.phone || '',
                            method:       txn.secondary_lbl || 'CASH',
                            payment_type: txn.payment_type || 'CASH',
                            discount:     txn.discount || 0,
                            total:        txn.total,
                            paid:         txn.paid,
                            due:          txn.balance,
                            items:        txn.items || []
                        };
                        if (window.JTThermalPrinter) {
                            window.JTThermalPrinter.printReceipt(payload, () => {
                                if (!txn.is_offline && txn.print_url && txn.print_url !== '#') {
                                    window.location.href = txn.print_url;
                                } else {
                                    window.print();
                                }
                            });
                            return;
                        }
                    }
                    if (txn.print_url && txn.print_url !== '#') {
                        window.location.href = txn.print_url;
                    }
                },

                shareTransaction(txn) {
                    const brand = @json(\App\Models\SiteSetting::brandContext()['full_name'] ?? 'Jalil Traders');
                    const msg = `*${brand}*\n`
                        + `${txn.badge} #${txn.ref}\n`
                        + `Party: ${txn.customer_name}\n`
                        + `Date: ${txn.date_display}\n`
                        + `Total: Rs. ${this.formatMoney(txn.total)}\n`
                        + `${txn.secondary_lbl}: Rs. ${this.formatMoney(txn.balance)}`;
                    const phone = (txn.phone || '').replace(/[^0-9]/g, '');
                    const url = phone
                        ? `https://wa.me/${phone.startsWith('0') ? '92' + phone.slice(1) : phone}?text=${encodeURIComponent(msg)}`
                        : `https://wa.me/?text=${encodeURIComponent(msg)}`;
                    window.open(url, '_blank');
                }
            };
        }
    </script>
</x-app-layout>
