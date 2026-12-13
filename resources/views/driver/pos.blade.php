<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@php
    $dPosBrand = \App\Models\SiteSetting::brandContext();
    $driverOfflineEnabled = \App\Models\SiteSetting::isDriverOfflineEnabled();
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

    {{-- ⭐ FAVICON --}}
    <link rel="icon" type="image/png" href="{{ $dPosBrand['favicon_url'] }}">
    <link rel="shortcut icon" type="image/png" href="{{ $dPosBrand['favicon_url'] }}">
    <link rel="apple-touch-icon" href="{{ $dPosBrand['favicon_url'] }}">

    <title>Driver POS - {{ $dPosBrand['full_name'] }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="{{ asset('js/thermal-printer.js') }}?v=2"></script>
    @if($driverOfflineEnabled)
        <script src="{{ asset('js/driver-offline.js') }}?v=4"></script>
    @else
        <script>
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then(function(regs) {
                    regs.forEach(function(r) {
                        if (r.active && r.active.scriptURL && r.active.scriptURL.indexOf('driver-sw.js') !== -1) r.unregister();
                    });
                }).catch(function(){});
            }
        </script>
    @endif

    <style>
        :root {
            --gold-light: #93c5fd;
            --gold: #0A2540;
            --gold-dark: #123A62;
            --gold-deep: #0A2540;
            --crimson: #E11D2E;
            --crimson-dark: #B80A1A;
            --emerald: #00A651;
            --emerald-dark: #007A3D;
            --black: #0A2540;
            --black-2: #123A62;
            --field: #f8fafc;
            --line: #e2e8f0;
            --shadow-lg: 0 10px 30px -8px rgba(10, 37, 64, .14), 0 2px 6px rgba(10, 37, 64, .05);
        }

        body, html { height: 100%; margin: 0; overflow: hidden; font-family: 'Figtree', sans-serif; font-weight: 600; -webkit-font-smoothing: antialiased; color: #0f172a; }
        body { background: #F1F5F9; }

        .topbar { position: relative; background: #ffffff; border-bottom: 1px solid var(--line); box-shadow: 0 4px 16px -6px rgba(10,37,64,.10); }
        .topbar::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 3px; background: linear-gradient(90deg, var(--gold) 0%, var(--gold-dark) 50%, var(--crimson) 100%); }

        .back-btn { height: 42px; padding: 0 16px; border-radius: 12px; background: #fff; border: 1px solid var(--line); color: var(--gold); font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; gap: 8px; transition: all .15s; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
        .back-btn:hover { background: var(--gold); border-color: var(--gold); color: #fff; transform: translateX(-2px); }

        .search-wrap { position: relative; }
        .search-wrap > svg { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; color: #94a3b8; pointer-events: none; z-index: 2; }
        .search-input { width: 100%; height: 42px; padding: 0 56px 0 42px; border-radius: 12px; border: 2px solid var(--line); background: var(--field); font: inherit; font-size: 14px; font-weight: 800; color: #0f172a; outline: none; transition: all .18s; }
        .search-input::placeholder { color: #94a3b8; font-weight: 600; }
        .search-input:focus { background: #fff; border-color: var(--crimson); box-shadow: 0 0 0 4px rgba(225,29,46,.15); }

        .mic-btn, .voice-hold-btn { touch-action: none; -webkit-user-select: none; user-select: none; -webkit-touch-callout: none; -webkit-tap-highlight-color: transparent; }
        .mic-btn { height: 42px; padding: 0 16px; border-radius: 12px; background: linear-gradient(135deg, var(--crimson), var(--crimson-dark)); color: #fff; font-size: 13px; font-weight: 900; display: inline-flex; align-items: center; gap: 8px; border: none; cursor: pointer; transition: all .15s; box-shadow: 0 4px 10px -2px rgba(225,29,46,.45); }
        .mic-btn:hover { background: linear-gradient(135deg, var(--crimson-dark), #991b1b); }
        .mic-btn.recording, .voice-hold-btn.recording { background: #0A2540 !important; color: #ffffff !important; animation: pulse 1.2s infinite; box-shadow: 0 4px 15px rgba(10,37,64,.55); }
        @keyframes pulse { 0% { transform: scale(1); } 50% { transform: scale(1.03); } 100% { transform: scale(1); } }
        #voice-live-bar { position: fixed; top: 72px; left: 50%; transform: translateX(-50%); z-index: 10050; display: none; width: min(92vw, 420px); background: #0A2540; color: #fff; border: 2px solid #E11D2E; border-radius: 16px; padding: 10px 14px; box-shadow: 0 16px 35px rgba(10, 37, 64, 0.45); }
        #voice-live-bar.show { display: block; }

        .cart-card { background: #fff; border-radius: 20px; box-shadow: var(--shadow-lg); border: 1px solid var(--line); overflow: hidden; }
        .cart-scroll::-webkit-scrollbar { width: 8px; }
        .cart-scroll::-webkit-scrollbar-track { background: transparent; }
        .cart-scroll::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 8px; border: 2px solid #fff; }
        .cart-scroll::-webkit-scrollbar-thumb:hover { background: var(--gold); }

        .order-bar { display: flex; align-items: center; gap: 10px; padding: 10px 18px; border-bottom: 1px solid var(--line); background: linear-gradient(180deg, #fff, var(--field)); flex-shrink: 0; }
        .order-title { font-size: 14px; font-weight: 900; color: var(--gold); }
        .pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 99px; font-size: 11px; font-weight: 900; background: var(--gold); color: #fff; font-variant-numeric: tabular-nums; }
        .pill.soft { background: var(--field); color: var(--gold); border: 1px solid var(--line); }

        .last-added { display: none; align-items: center; gap: 8px; min-width: 0; padding: 4px 12px 4px 8px; border-radius: 99px; background: #ecfdf5; border: 1px solid #a7f3d0; color: var(--emerald-dark); font-size: 12px; font-weight: 800; animation: popIn .25s ease-out; }
        .last-added.show { display: inline-flex; }
        .last-added .dot { width: 18px; height: 18px; border-radius: 50%; background: var(--emerald); color: #fff; display: grid; place-items: center; flex-shrink: 0; }
        .last-added .txt { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 360px; }
        @keyframes popIn { from { opacity: 0; transform: scale(.92); } to { opacity: 1; transform: none; } }

        .ghost-btn { height: 32px; padding: 0 12px; border-radius: 10px; border: 1px solid var(--line); background: #fff; color: var(--gold); font: inherit; font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; transition: all .15s; }
        .ghost-btn:hover { background: #fef2f2; border-color: #fecaca; color: var(--crimson); }
        .ghost-btn.icon { width: 32px; padding: 0; justify-content: center; }

        .cart-table { border-collapse: separate; border-spacing: 0; width: 100%; }
        .cart-table thead th { background: var(--gold); color: #ffffff; padding: 13px 16px; font-size: 10px; font-weight: 900; text-transform: uppercase; letter-spacing: .1em; position: sticky; top: 0; z-index: 10; border-bottom: 2px solid var(--crimson); }
        .cart-table thead th:first-child { padding-left: 22px; }
        .cart-table thead th:last-child { padding-right: 22px; }
        .cart-row td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .cart-row td:first-child { padding-left: 22px; }
        .cart-row td:last-child { padding-right: 22px; }
        .cart-row { transition: background .15s; }
        .cart-row:hover { background: #f8fafc; }
        .cart-row.flash { animation: rowFlash 1s ease-out; }
        @keyframes rowFlash { 0% { background: rgba(0,166,81,.16); } 100% { background: transparent; } }

        .idx { width: 24px; height: 24px; border-radius: 8px; background: var(--field); color: var(--gold); font-size: 11px; font-weight: 900; display: inline-grid; place-items: center; border: 1px solid var(--line); }
        .avatar { width: 38px; height: 38px; border-radius: 12px; flex-shrink: 0; display: grid; place-items: center; color: #fff; font-size: 15px; font-weight: 900; background: linear-gradient(135deg, var(--gold), var(--gold-dark)); box-shadow: 0 4px 10px -2px rgba(10,37,64,.35); text-transform: uppercase; }
        .sku-chip { font-family: ui-monospace, Menlo, monospace; font-size: 11px; font-weight: 700; color: var(--gold); background: #eff6ff; padding: 3px 8px; border-radius: 7px; border: 1px solid var(--line); }

        .stock-badge { font-size: 10px; padding: 2px 8px; border-radius: 99px; font-weight: 800; display: inline-flex; align-items: center; gap: 5px; }
        .stock-badge::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .stock-ok { background: #ecfdf5; color: var(--emerald-dark); border: 1px solid #a7f3d0; }
        .stock-low { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .stock-zero { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .stepper { display: inline-flex; align-items: center; gap: 2px; padding: 3px; background: var(--field); border-radius: 99px; border: 1px solid var(--line); }
        .qty-btn { width: 28px; height: 28px; border-radius: 50%; background: #fff; color: var(--gold); font-weight: 900; font-size: 15px; line-height: 1; border: 0; box-shadow: 0 1px 3px rgba(0,0,0,.12); transition: all .15s; }
        .qty-btn.minus:hover { background: var(--crimson); color: #fff; }
        .qty-btn.plus:hover { background: var(--emerald); color: #fff; }
        .qty-btn:active { transform: scale(.88); }
        .qty-input { width: 50px; height: 28px; text-align: center; font-weight: 900; font-size: 14px; border: 2px solid transparent; border-radius: 99px; background: transparent; color: #0f172a; outline: none; transition: all .15s; }
        .qty-input:focus { background: #fff; border-color: var(--crimson); box-shadow: 0 0 0 3px rgba(225,29,46,.16); }
        .qty-input::-webkit-outer-spin-button, .qty-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .qty-input[type=number] { -moz-appearance: textfield; }

        .line-total { font-size: 15px; font-weight: 900; color: var(--gold); }
        .del-btn { width: 30px; height: 30px; border-radius: 10px; background: transparent; color: #94a3b8; display: inline-grid; place-items: center; transition: all .15s; border: 0; }
        .del-btn:hover { background: #fee2e2; color: #dc2626; }

        .empty-box { padding: 64px 20px; text-align: center; }
        .empty-icon { width: 92px; height: 92px; margin: 0 auto 16px; border-radius: 28px; display: grid; place-items: center; font-size: 42px; background: linear-gradient(135deg, #f8fafc, #e2e8f0); box-shadow: inset 0 0 0 1px var(--line), 0 10px 24px -10px rgba(10,37,64,.16); }

        .footer-wrap { padding: 0 12px 12px; }
        .footer-card { background: #fff; border-radius: 20px; box-shadow: 0 -2px 4px rgba(10,37,64,.03), var(--shadow-lg); border: 1px solid var(--line); overflow: hidden; }
        .f-label { display: block; font-size: 9px; font-weight: 900; text-transform: uppercase; letter-spacing: .1em; color: var(--gold); margin-bottom: 5px; }
        .f-input { width: 100%; height: 40px; padding: 0 14px; border-radius: 12px; border: 2px solid var(--line); background: var(--field); font: inherit; font-size: 14px; font-weight: 900; color: #0f172a; outline: none; transition: all .18s; }
        .f-input:focus { background: #fff; border-color: var(--crimson); box-shadow: 0 0 0 4px rgba(225,29,46,.12); }

        .select2-container--default .select2-selection--single { height: 40px !important; border-radius: 12px !important; border: 2px solid var(--line) !important; background-color: var(--field) !important; transition: all .18s; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px !important; right: 6px !important; }
        .select2-container--default .select2-selection--single .select2-selection__arrow b { border-color: var(--gold) transparent transparent transparent !important; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px !important; font-size: 13px !important; font-weight: 800 !important; color: #0f172a !important; padding-left: 14px !important; }
        .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #94a3b8 !important; font-weight: 600; }
        .select2-container--default.select2-container--focus .select2-selection--single, .select2-container--default.select2-container--open .select2-selection--single { border-color: var(--crimson) !important; background-color: #fff !important; box-shadow: 0 0 0 4px rgba(225,29,46,.12); }
        .select2-dropdown { border: 0 !important; border-radius: 14px !important; box-shadow: 0 20px 40px -10px rgba(10,37,64,.25), 0 0 0 1px var(--line); overflow: hidden; font-family: 'Figtree', sans-serif; margin-top: 6px; }
        .select2-search--dropdown { padding: 10px !important; background: var(--field); }
        .select2-container--default .select2-search--dropdown .select2-search__field { border: 2px solid var(--line) !important; border-radius: 10px; padding: 8px 12px; outline: none; font-weight: 700; font-family: inherit; }
        .select2-container--default .select2-search--dropdown .select2-search__field:focus { border-color: var(--crimson) !important; }
        .select2-results__option { font-size: 13px; font-weight: 700; padding: 10px 14px !important; }
        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable { background: var(--gold) !important; color: #fff !important; }
        .select2-container--default .select2-results__option--selected { background: #eff6ff !important; color: var(--gold); }

        .totals-box { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; padding: 0 18px; border-radius: 16px; height: 100%; min-width: 0; color: #fff; box-shadow: 0 10px 20px -8px rgba(0,0,0,.28), inset 0 1px 0 rgba(255,255,255,.25); border: 1px solid rgba(255,255,255,.12); }
        .totals-box::after { content: ""; position: absolute; right: -26px; top: -26px; width: 86px; height: 86px; border-radius: 50%; background: rgba(255,255,255,.12); pointer-events: none; }
        .totals-box .t-icon { position: absolute; right: 12px; top: 10px; width: 22px; height: 22px; opacity: .55; z-index: 1; }
        .totals-label { font-size: 10px; font-weight: 900; text-transform: uppercase; letter-spacing: .1em; opacity: .9; position: relative; z-index: 1; }
        .totals-value { font-size: 24px; font-weight: 900; color: #fff; font-variant-numeric: tabular-nums; line-height: 1.1; margin-top: 3px; position: relative; z-index: 1; letter-spacing: -.01em; white-space: nowrap; }
        .paid-input { width: 100%; background: transparent; border: none; color: #fff; font: inherit; font-size: 24px; font-weight: 900; font-variant-numeric: tabular-nums; outline: none; padding: 0; margin-top: 3px; line-height: 1.1; position: relative; z-index: 1; }
        .paid-input::placeholder { color: rgba(255,255,255,.65); }

        .clock-box { position: relative; overflow: hidden; background: linear-gradient(135deg, #0A2540, #123A62); border-radius: 16px; border: 1px solid #1e40af; box-shadow: 0 10px 20px -8px rgba(10,37,64,.45), inset 0 1px 0 rgba(255,255,255,.08); }
        .clock-time { color: #ffffff; font-family: ui-monospace, Menlo, monospace; font-size: 19px; font-weight: 900; letter-spacing: .12em; text-shadow: 0 0 14px rgba(147,197,253,.4); font-variant-numeric: tabular-nums; }
        .live-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--emerald); box-shadow: 0 0 8px var(--emerald); animation: pulse 1.6s infinite; }

        .quick-pay { display: flex; align-items: center; gap: 6px; padding: 0 12px; height: 50px; border-radius: 14px; background: var(--field); border: 1px solid var(--line); flex-shrink: 0; }
        .quick-pay .qp-label { font-size: 9px; font-weight: 900; text-transform: uppercase; letter-spacing: .1em; color: var(--gold); margin-right: 4px; line-height: 1.1; }
        .chip { height: 32px; padding: 0 12px; border-radius: 99px; border: 1px solid var(--line); background: #fff; color: var(--gold); font: inherit; font-size: 12px; font-weight: 900; cursor: pointer; transition: all .15s; font-variant-numeric: tabular-nums; }
        .chip:hover { background: var(--gold); border-color: var(--gold); color: #fff; transform: translateY(-1px); }
        .chip.exact { background: #ecfdf5; border-color: #a7f3d0; color: var(--emerald-dark); }
        .chip.exact:hover { background: var(--emerald); border-color: var(--emerald); color: #fff; }
        .chip.credit:hover { background: var(--crimson); border-color: var(--crimson); }
        .chip:active { transform: scale(.94); }

        .action-btn { height: 50px; border-radius: 14px; font: inherit; font-size: 14px; font-weight: 900; letter-spacing: .04em; color: #fff; display: flex; align-items: center; justify-content: center; gap: 10px; border: 0; cursor: pointer; transition: all .18s; outline: none; }
        .action-btn:hover { transform: translateY(-2px); }
        .action-btn:active { transform: scale(.97); }
        .action-btn:disabled { opacity: .5; cursor: not-allowed; transform: none; }
        .action-btn.blue { background: linear-gradient(135deg, var(--emerald), var(--emerald-dark)); box-shadow: 0 10px 20px -8px rgba(0,166,81,.55), inset 0 1px 0 rgba(255,255,255,.3); }
        .action-btn.red { background: linear-gradient(135deg, #E11D2E, #b91c1c); box-shadow: 0 10px 20px -8px rgba(225,29,46,.5), inset 0 1px 0 rgba(255,255,255,.25); padding: 0 18px; }

        .modal-back { position: fixed; inset: 0; background: rgba(10,37,64,.65); backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; z-index: 9999; }
        .modal-back.open { display: flex; }
        .modal { width: 420px; max-width: calc(100vw - 32px); background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 30px 60px -12px rgba(0,0,0,.5); animation: popIn .2s ease-out; }
        .modal-head { background: var(--gold); color: #fff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; font-weight: 900; font-size: 15px; border-bottom: 2px solid var(--crimson); }
        .modal-body { padding: 24px; text-align: center; }
        .voice-product-item { display: flex; justify-content: space-between; background: var(--field); padding: 12px 16px; border-radius: 10px; margin-bottom: 10px; font-weight: 900; font-size: 16px; color: var(--gold); border: 1px solid var(--line); }
        .voice-btn { flex: 1; height: 50px; border-radius: 12px; border: none; font-size: 15px; font-weight: 900; cursor: pointer; transition: all .15s; }
        .voice-btn.yes { background: var(--emerald); color: #fff; }
        .voice-btn.no { background: var(--crimson); color: #fff; }

        .footer-row-1 { display: grid; grid-template-columns: 1fr; gap: 10px; align-items: end; }
        .extra-fields-desktop { display: none; gap: 10px; }
        .mobile-only-flex { display: flex; }
        .desktop-only-flex { display: none; }
        #quick-catalog-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        @media (min-width: 640px) {
            .footer-row-1 { grid-template-columns: 4fr 2fr 6fr; }
            .extra-fields-desktop { display: grid !important; grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .mobile-only-toggle { display: none !important; }
            #quick-catalog-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        @media (min-width: 769px) {
            .mobile-only-flex { display: none !important; }
            .desktop-only-flex { display: inline-flex !important; }
            .topbar-top-row { width: auto; }
        }
        @media (min-width: 1024px) {
            #quick-catalog-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); }
        }

        @media (max-width: 768px) {
            body, html { height: auto !important; min-height: 100%; overflow-y: auto !important; overflow-x: hidden !important; }
            #sale-form { height: auto !important; min-height: 100vh; }
            .main-cart-wrap { overflow: visible !important; padding: 10px 10px 6px !important; }
            .cart-card { border-radius: 16px; }
            .cart-scroll { overflow-y: visible !important; }
            .order-bar { padding: 10px 12px; gap: 6px; flex-wrap: wrap; }

            .topbar { padding: 10px 12px !important; gap: 8px !important; flex-wrap: wrap; }
            .topbar-top-row { width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
            .topbar .search-wrap { width: 100%; flex: none; order: 3; }
            .topbar .search-input { height: 46px; font-size: 15px; }
            .topbar .mic-btn { height: 38px; padding: 0 12px; font-size: 12px; border-radius: 10px; }
            .topbar .back-btn { height: 38px; padding: 0 12px; font-size: 12px; border-radius: 10px; }

            /* Mobile Card Cart Layout */
            .cart-table, .cart-table tbody { display: block; width: 100%; }
            .cart-table thead { display: none; }
            .cart-row {
                display: grid !important;
                grid-template-columns: 1fr auto;
                gap: 8px;
                padding: 12px !important;
                border-bottom: 6px solid #f1f5f9 !important;
                background: #fff;
            }
            .cart-row td { padding: 0 !important; border: none !important; display: block; width: auto; text-align: left !important; }
            .cart-row td.m-hide { display: none !important; }
            .cart-row td.m-desc { grid-column: 1 / 2; grid-row: 1; }
            .cart-row td.m-del { grid-column: 2 / 3; grid-row: 1; display: flex; align-items: flex-start; justify-content: flex-end; }
            .cart-row td.m-qty { grid-column: 1 / 2; grid-row: 2; padding-top: 8px !important; border-top: 1px dashed #e2e8f0 !important; }
            .cart-row td.m-total { grid-column: 2 / 3; grid-row: 2; padding-top: 8px !important; border-top: 1px dashed #e2e8f0 !important; display: flex; align-items: center; justify-content: flex-end; font-size: 16px !important; }
            .qty-btn { width: 36px; height: 36px; font-size: 18px; }
            .qty-input { width: 46px; height: 36px; font-size: 15px; }
            .del-btn { width: 36px; height: 36px; background: #fef2f2; color: #E11D2E; }
            .empty-box { padding: 36px 16px; }
            .empty-icon { width: 68px; height: 68px; font-size: 32px; }

            /* Mobile Footer & Totals Grid */
            .footer-wrap { padding: 6px 10px 14px; }
            .footer-card { border-radius: 16px; }
            .totals-row {
                display: grid !important;
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                height: auto !important;
                gap: 8px !important;
                padding: 0 12px 10px !important;
            }
            .totals-row .totals-box {
                width: 100% !important;
                min-height: 68px;
                padding: 8px 10px !important;
                border-radius: 12px !important;
            }
            .totals-row .t-icon { display: none; }
            .totals-row .totals-label { font-size: 9px; letter-spacing: .04em; }
            .totals-row .totals-value, .totals-row .paid-input { font-size: 16px !important; margin-top: 2px; }
            .totals-row .clock-box { display: none !important; }

            .actions-row {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 10px !important;
                padding: 0 12px 12px !important;
            }
            .quick-pay {
                width: 100%;
                height: auto !important;
                flex-wrap: wrap;
                padding: 8px 10px !important;
                gap: 6px !important;
            }
            .quick-pay .qp-label { width: 100%; margin-bottom: 2px; }
            .quick-pay .qp-label br { display: none; }
            .chip { flex: 1 1 auto; height: 36px; font-size: 12px; text-align: center; }
            .action-btn { width: 100%; font-size: 14px; height: 52px; border-radius: 14px; }
        }

        /* ================= DRIVER MOBILE SALE SCREEN (<= 900px — MATCHES MAIN POS MOBILE) ================= */
        .m-pos-only { display: none; }
        @media (max-width: 900px) {
            body, html { height: auto !important; overflow-y: auto !important; overflow-x: hidden !important; background: #F1F5F9 !important; }
            .topbar, #quick-catalog-drawer, .main-cart-wrap, .footer-wrap { display: none !important; }
            .m-pos-only { display: flex; flex-direction: column; min-height: 100vh; padding-bottom: 76px; }
        }
        .m-topbar {
            position: sticky; top: 0; z-index: 30; background: #ffffff;
            border-top: 3px solid var(--crimson); border-bottom: 1px solid var(--line);
            padding: 10px 14px; display: flex; align-items: center; justify-content: space-between; gap: 8px;
        }
        .m-toggle-pill {
            display: inline-flex; align-items: center; background: #F1F5F9;
            border-radius: 9999px; padding: 3px; border: 1px solid #e2e8f0;
        }
        .m-toggle-btn {
            padding: 5px 14px; border-radius: 9999px; font-size: 12px; font-weight: 800;
            border: 0; background: transparent; color: #64748b; cursor: pointer; transition: all .15s;
        }
        .m-toggle-btn.active-cash { background: var(--emerald); color: #ffffff; box-shadow: 0 2px 6px rgba(0, 166, 81, .35); }
        .m-toggle-btn.active-credit { background: var(--crimson); color: #ffffff; box-shadow: 0 2px 6px rgba(225, 29, 46, .35); }
        .m-inv-strip {
            background: #ffffff; border-bottom: 1px solid var(--line);
            display: grid; grid-template-columns: 1fr 1fr; padding: 10px 14px;
        }
        .m-inv-cell:first-child { border-right: 1px solid var(--line); padding-right: 12px; }
        .m-inv-cell:last-child { padding-left: 12px; }
        .m-float-box {
            position: relative; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px;
            padding: 12px 14px; transition: border-color .15s;
        }
        .m-float-box:focus-within, .m-float-box.is-primary { border-color: var(--gold); }
        .m-float-lbl {
            position: absolute; top: -9px; left: 12px; background: #ffffff; padding: 0 5px;
            font-size: 11px; font-weight: 800; color: var(--gold);
        }
        .m-add-items-btn {
            width: 100%; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px;
            padding: 12px 14px; display: flex; align-items: center; justify-content: center; gap: 8px;
            font-size: 14px; font-weight: 800; color: var(--gold); cursor: pointer;
        }
        .m-billed-bar {
            background: var(--gold); color: #ffffff; border-radius: 8px; padding: 8px 12px;
            display: flex; align-items: center; justify-content: space-between; font-size: 13px; font-weight: 800;
            border-bottom: 2px solid var(--crimson);
        }
        .m-item-card {
            background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px;
            box-shadow: 0 2px 8px rgba(10, 37, 64, 0.04);
        }
        .m-totals-band {
            background: #F1F5F9; padding: 16px 14px; border-top: 1px dashed #cbd5e1; border-bottom: 1px dashed #cbd5e1;
        }
        .m-dashed-val {
            flex: 1; max-width: 190px; border-bottom: 1.5px dashed #94a3b8; padding-bottom: 4px;
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
        }
        .m-bottom-bar {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 40;
            background: #ffffff; border-top: 1px solid #e2e8f0;
            display: flex; align-items: center; gap: 6px; padding: 7px 10px;
            box-shadow: 0 -4px 16px rgba(10, 37, 64, 0.08);
        }
        .m-bar-btn {
            flex: 1; height: 36px; border-radius: 9999px; font-size: 11px; font-weight: 900;
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
            border: 1.5px solid transparent; cursor: pointer; white-space: nowrap; padding: 0 8px;
        }
        .m-bar-btn.more { flex: 0 0 36px; padding: 0; border-color: #cbd5e1; background: #f8fafc; color: #0A2540; font-size: 15px; }
        .m-sheet-back {
            position: fixed; inset: 0; z-index: 60; background: rgba(10, 37, 64, 0.55);
            display: none; align-items: flex-end; justify-content: center;
        }
        .m-sheet-back.open { display: flex; }
        .m-sheet {
            width: 100%; max-width: 540px; max-height: 85vh; overflow-y: auto;
            background: #ffffff; border-top-left-radius: 20px; border-top-right-radius: 20px;
            padding: 16px; box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.25);
        }
    </style>
</head>
<body>

    <form method="POST" action="{{ route('driver.pos.store') }}" id="sale-form" class="h-full flex flex-col">
        @csrf
        <div id="drv-offline-slot" class="shrink-0"></div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- DRIVER MOBILE SALE VIEW (<= 900px — EXACT MAIN POS PARITY)     --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="m-pos-only" id="m-pos-shell">
            <div class="m-topbar">
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('driver.dashboard') }}" class="w-8 h-8 rounded-full flex items-center justify-center text-[#0A2540]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    </a>
                    <span class="text-lg font-black text-[#0A2540]">Sale</span>
                </div>

                <div class="flex items-center gap-1.5">
                    <div class="m-toggle-pill">
                        <button type="button" id="m-pill-credit" onclick="mSetPayMode('credit')" class="m-toggle-btn">Credit</button>
                        <button type="button" id="m-pill-cash" onclick="mSetPayMode('cash')" class="m-toggle-btn active-cash">Cash</button>
                    </div>
                    <button type="button" onclick="if(window.JTThermalPrinter) window.JTThermalPrinter.openSettingsModal();" title="Bluetooth Printer"
                            data-jt-bt-badge
                            style="font-size:10px;"
                            class="px-2 h-8 rounded-full bg-slate-100 text-[#0A2540] text-xs font-black flex items-center justify-center shrink-0">
                        Printer
                    </button>
                    <button type="button" onclick="mOpenSheet('m-settings-sheet')" class="w-8 h-8 rounded-full flex items-center justify-center text-[#0A2540]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </button>
                </div>
            </div>

            <div class="m-inv-strip">
                <div class="m-inv-cell">
                    <div class="text-[11px] font-semibold text-slate-400">Invoice No.</div>
                    <div class="text-sm font-black text-[#0A2540] mt-0.5">{{ $nextInvoicePreview ?? 'DRV-AUTO' }}</div>
                </div>
                <div class="m-inv-cell">
                    <div class="text-[11px] font-semibold text-slate-400">Date</div>
                    <div class="text-sm font-black text-[#0A2540] mt-0.5">{{ now()->format('d/m/Y') }}</div>
                </div>
            </div>

            <div class="bg-white p-3.5 space-y-3.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-[#0A2540] font-bold">
                        Vehicle: {{ $vehicle->plate_number ?? 'Assigned' }}
                    </span>
                    <div class="font-extrabold text-[#0A2540]">
                        Party Balance: <span id="m-party-bal" class="text-[#E11D2E]">Rs. 0.00</span>
                    </div>
                </div>

                <div class="m-float-box is-primary cursor-pointer" onclick="mOpenSheet('m-customer-sheet')">
                    <span class="m-float-lbl">Customer <span class="text-[#E11D2E]">*</span></span>
                    <div class="flex items-center justify-between gap-2">
                        <span id="m-customer-label" class="text-sm font-bold text-[#0A2540] truncate">Walk-in Customer</span>
                        <span class="text-xs font-black text-[#E11D2E] shrink-0">Change ▾</span>
                    </div>
                </div>

                <div class="m-float-box">
                    <span class="m-float-lbl">Phone Number</span>
                    <input type="text" id="m-customer-phone" placeholder="03001234567"
                           oninput="document.getElementById('customer_phone').value = this.value;"
                           class="w-full text-sm font-bold text-[#0A2540] outline-none bg-transparent border-0 p-0">
                </div>

                <div id="m-billed-section" style="display:none;" class="space-y-2.5">
                    <div class="m-billed-bar">
                        <span>⌄ Billed Items</span>
                        <span id="m-billed-count" class="text-xs bg-white/15 px-2 py-0.5 rounded-full">0 items</span>
                    </div>
                    <div id="m-cart-list" class="space-y-2.5"></div>
                    <div class="flex items-center justify-between text-xs font-bold text-slate-600 pt-1 px-1">
                        <div>Total Disc: <button type="button" onclick="mOpenSheet('m-settings-sheet')" class="text-[#0A2540] font-black underline" id="m-disc-txt">0.00</button></div>
                        <div>Total Qty: <span class="text-[#0A2540] font-black" id="m-qty-txt">0</span></div>
                        <div>Subtotal: <span class="text-[#0A2540] font-black" id="m-sub-txt">0.00</span></div>
                    </div>
                </div>

                <div class="flex items-stretch gap-2">
                    <button type="button" onclick="mOpenItemPicker()" class="m-add-items-btn flex-1">
                        <span class="w-5 h-5 rounded-full bg-[#0A2540] text-white inline-flex items-center justify-center text-xs font-black">+</span>
                        <span id="m-add-items-lbl">Add Items <span class="font-normal text-slate-400">({{ count($productsData) }} on vehicle)</span></span>
                    </button>
                    <button type="button" id="m-hold-voice-btn" oncontextmenu="return false;"
                            class="voice-hold-btn px-3 rounded-xl bg-[#E11D2E] text-white font-black text-xs inline-flex items-center gap-1.5 shrink-0 shadow-sm">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                        <span id="m-hold-voice-lbl">Hold to Talk</span>
                    </button>
                </div>
            </div>

            <div class="m-totals-band space-y-3.5">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm font-black text-[#0A2540]">Total Amount</span>
                    <div class="m-dashed-val">
                        <span class="text-sm font-bold text-slate-600">Rs.</span>
                        <span id="m-total-txt" class="text-base font-black text-[#0A2540] tabular-nums">0.00</span>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" id="m-received-chk" onchange="mToggleReceived(this.checked)"
                               class="w-4 h-4 rounded border-2 border-[#0A2540] text-[#00A651] focus:ring-0">
                        <span class="text-sm font-bold text-[#0A2540]">Received</span>
                    </label>
                    <div class="m-dashed-val">
                        <span class="text-sm font-bold text-slate-600">Rs.</span>
                        <input type="number" step="any" min="0" id="m-paid-input" placeholder="0.00"
                               oninput="mOnPaidInput(this.value)"
                               class="w-full text-right text-base font-black text-[#00A651] bg-transparent border-0 outline-none p-0 tabular-nums">
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <span class="text-sm font-black text-[#0A2540]">Balance Due</span>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-slate-500">Rs.</span>
                        <span id="m-balance-txt" class="text-base font-black text-[#E11D2E] tabular-nums">0.00</span>
                    </div>
                </div>
            </div>

            <div class="bg-white px-3.5 py-3 flex items-center justify-between gap-2 border-b border-slate-200">
                <span class="text-xs font-bold text-slate-500">Quick Pay</span>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <button type="button" onclick="mQuickPay('exact')" class="px-2.5 py-1 rounded-full bg-green-50 border border-green-300 text-[#00A651] text-xs font-black">Full Cash</button>
                    <button type="button" onclick="mQuickPay(500)" class="px-2.5 py-1 rounded-full bg-slate-100 text-[#0A2540] text-xs font-bold">500</button>
                    <button type="button" onclick="mQuickPay(1000)" class="px-2.5 py-1 rounded-full bg-slate-100 text-[#0A2540] text-xs font-bold">1,000</button>
                    <button type="button" onclick="mQuickPay(0)" class="px-2.5 py-1 rounded-full bg-red-50 border border-red-200 text-[#E11D2E] text-xs font-black">Credit</button>
                </div>
            </div>

            <div class="m-bottom-bar">
                <button type="button" onclick="saveSale(true, false)" class="m-bar-btn bg-white text-[#0A2540]" style="border-color:#cbd5e1;">
                    Save &amp; New
                </button>
                <button type="button" onclick="saveSale(false, false)" class="m-bar-btn bg-[#0A2540] text-white">
                    Save
                </button>
                <button type="button" onclick="saveSale(true, true)" class="m-bar-btn bg-[#E11D2E] text-white" style="background:#E11D2E; color:#ffffff;">
                    Print &amp; Save
                </button>
                <button type="button" onclick="mOpenSheet('m-more-sheet')" class="m-bar-btn more" aria-label="More Actions">
                    ⋮
                </button>
            </div>
        </div>

        {{-- TOP BAR --}}
        <div class="topbar px-4 py-3 flex items-center gap-3 shrink-0 z-20">
            <div class="topbar-top-row flex items-center gap-2 shrink-0">
                <a href="{{ route('driver.dashboard') }}" class="back-btn shrink-0">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    <span>BACK</span>
                </a>
                <div class="mobile-only-flex text-xs font-black text-[#0A2540] truncate px-2 py-1 rounded-lg bg-slate-100 border border-slate-200">
                    POS · {{ $vehicle->plate_number ?? 'Vehicle' }}
                </div>
                <button type="button" id="browse-stock-btn-mobile" onclick="toggleQuickCatalog()"
                        class="mobile-only-flex items-center gap-1 px-2.5 rounded-xl bg-[#0A2540] text-white text-xs font-black shrink-0" style="height:38px;">
                    + Items
                </button>
            </div>

            <div class="flex-1 search-wrap">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" id="product-search" placeholder="Search product or SKU..." autocomplete="off" class="search-input">
                <div id="product-dropdown" class="absolute z-30 left-0 right-0 mt-1 max-h-64 overflow-y-auto bg-white border border-gray-200 rounded-xl shadow-2xl hidden"></div>
            </div>

            <button type="button" onclick="toggleQuickCatalog()" class="desktop-only-flex back-btn shrink-0">
                + Browse Stock
            </button>

            <button type="button" onclick="if(window.JTThermalPrinter) window.JTThermalPrinter.openSettingsModal();" data-jt-bt-badge
                    class="desktop-only-flex back-btn shrink-0" title="Bluetooth Thermal Printer">
                Printer
            </button>

            <button type="button" id="mic-btn" oncontextmenu="return false;" class="mic-btn voice-hold-btn shrink-0" title="Hold to speak (WhatsApp style)">
                <svg id="mic-icon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"></path></svg>
                <span id="mic-text">HOLD TO TALK</span>
            </button>
        </div>

        {{-- QUICK TAP ON-VEHICLE CATALOG (1-Tap Mobile Add) --}}
        <div id="quick-catalog-drawer" class="hidden px-3 pt-2 shrink-0">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-md p-3">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Tap Product to Add ({{ count($productsData) }} on vehicle)</span>
                    <button type="button" onclick="toggleQuickCatalog()" class="text-xs font-black text-[#E11D2E]">Close ✕</button>
                </div>
                <div id="quick-catalog-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2 max-h-48 overflow-y-auto"></div>
            </div>
        </div>

        {{-- MAIN CART AREA --}}
        <div class="flex-1 flex overflow-hidden p-3 main-cart-wrap">
            <div class="cart-card flex-1 flex flex-col">
                <div class="order-bar">
                    <span class="order-title">Current Order</span>
                    <span class="pill" id="count-items">0 items</span>
                    <span class="pill soft" id="count-qty">Qty 0</span>
                    <span class="last-added" id="last-added">
                        <span class="dot"><svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path></svg></span>
                        <span class="txt" id="last-added-text"></span>
                    </span>
                    <span class="flex-1"></span>
                    <button type="button" class="ghost-btn" id="clear-cart-btn">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 7l-.9 12.1A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        Clear
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto cart-scroll">
                    <table class="w-full cart-table">
                        <thead>
                            <tr>
                                <th class="text-left w-16">S.No</th>
                                <th class="text-left w-32">SKU</th>
                                <th class="text-left">Description</th>
                                <th class="text-center w-44">Qty</th>
                                <th class="text-right w-32">Price</th>
                                <th class="text-right w-36">Total</th>
                                <th class="text-center w-16"></th>
                            </tr>
                        </thead>
                        <tbody id="cart-body"></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- BOTTOM FOOTER --}}
        <div class="footer-wrap shrink-0">
            <div class="footer-card">

                {{-- Row 1: Customer + Payment Type + Collapsible Contact/Discount on Mobile --}}
                <div class="px-3 sm:px-4 pt-3 pb-2.5">
                    <div class="footer-row-1">
                        <div>
                            <label class="f-label">Customer</label>
                            <select name="customer_id" id="customer_id" class="w-full searchable-select">
                                <option value="">Walk-in Customer</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}"
                                            data-phone="{{ $customer->phone }}"
                                            data-email="{{ $customer->email }}"
                                            data-due="{{ max(0, (float) ($customer->sales_sum_due_amount ?? 0)) }}">
                                        {{ $customer->name }} @if($customer->phone) — {{ $customer->phone }} @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="f-label">Payment Type</label>
                            <select id="payment-type" name="payment_type" class="f-input" style="color:#111827;">
                                <option value="cash">Cash</option>
                                <option value="credit">Credit</option>
                                <option value="partial">Partial</option>
                            </select>
                        </div>

                        {{-- Mobile Toggle for Secondary Fields --}}
                        <div class="mobile-only-toggle">
                            <button type="button" onclick="toggleExtraFields()" id="extra-fields-btn"
                                    class="w-full py-2 px-3 rounded-xl bg-slate-100 border border-slate-200 text-xs font-black text-[#0A2540] flex items-center justify-between">
                                <span>Phone, Email &amp; Discount (Optional)</span>
                                <span id="extra-fields-arrow">▼</span>
                            </button>
                        </div>

                        <div id="extra-fields-wrap" class="extra-fields-desktop">
                            <div>
                                <label class="f-label">WhatsApp No.</label>
                                <input type="text" name="customer_phone" id="customer_phone" placeholder="923001234567" class="f-input" style="color:#111827;">
                            </div>

                            <div>
                                <label class="f-label">Email (Optional)</label>
                                <input type="email" name="customer_email" id="customer_email" placeholder="customer@email.com" class="f-input" style="color:#111827;">
                            </div>

                            <div>
                                <label class="f-label">Discount (Rs.)</label>
                                <input type="number" name="discount" id="discount" value="0" min="0" class="f-input" style="color:#111827;">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Row 2: Totals --}}
                <div class="totals-row flex h-[84px] px-4 pb-3 gap-3">
                    <div class="w-[20%] totals-box bg-gradient-to-br from-[#0A2540] to-[#123A62]">
                        <svg class="t-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"></path></svg>
                        <span class="totals-label">Total Bill</span>
                        <span class="totals-value" id="total-bill">0.00</span>
                    </div>

                    <label for="paid-amount" class="w-[22%] totals-box bg-gradient-to-br from-[#00A651] to-[#007A3D] cursor-text">
                        <svg class="t-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2zm7 6h.01"></path></svg>
                        <span class="totals-label">Paid</span>
                        <input type="number" id="paid-amount" name="paid_amount" value="0" min="0" class="paid-input">
                    </label>

                    <div class="w-[22%] totals-box bg-gradient-to-br from-[#E11D2E] to-[#B80A1A]">
                        <svg class="t-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span class="totals-label">Due</span>
                        <span class="totals-value" id="due-amount">0.00</span>
                    </div>

                    <div class="flex-1 clock-box flex flex-col justify-center items-start pl-5">
                        <span class="totals-label text-blue-200 flex items-center gap-2"><span class="live-dot"></span> Local Time</span>
                        <div class="clock-time mt-1" id="real-time-clock">0:00:00 PM</div>
                    </div>
                </div>

                {{-- Row 3: Quick Pay + Actions --}}
                <div class="actions-row px-4 pb-4 flex gap-3 items-center">
                    <div class="quick-pay" role="group">
                        <span class="qp-label">Quick<br>pay</span>
                        <button type="button" class="chip exact" onclick="quickPay('exact')">Exact</button>
                        <button type="button" class="chip" onclick="quickPay(500)">500</button>
                        <button type="button" class="chip" onclick="quickPay(1000)">1,000</button>
                        <button type="button" class="chip" onclick="quickPay(5000)">5,000</button>
                        <button type="button" class="chip credit" onclick="quickPay(0)">Credit</button>
                    </div>

                    <button type="button" id="print-save-btn" onclick="saveSale(true, true)" class="action-btn red shrink-0">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        PRINT &amp; SAVE
                    </button>

                    <button type="submit" id="save-btn" class="action-btn blue flex-1">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                        COMPLETE ORDER
                    </button>
                </div>
            </div>
        </div>

        {{-- WHATSAPP-STYLE LIVE VOICE RECORDING BAR --}}
        <div id="voice-live-bar" aria-live="polite">
            <div class="flex items-center justify-between gap-2 mb-1">
                <span class="inline-flex items-center gap-2 text-xs font-black tracking-wide text-red-300">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#E11D2E] animate-ping"></span>
                    <span id="voice-live-status">SUN RAHA HAI... BOLEIN</span>
                </span>
                <span class="text-[10px] font-bold text-slate-300">Chhor dein jab ho jaye</span>
            </div>
            <div id="voice-live-text" class="text-sm font-bold text-white truncate">e.g. "2 Coke, 1 Pepsi"</div>
        </div>

        {{-- VOICE CONFIRMATION MODAL --}}
        <div class="modal-back" id="voice-modal" onclick="if(event.target===this){ this.classList.remove('open'); voiceCart=[]; }">
            <div class="modal">
                <div class="modal-head">AAP NE YE KAHA?</div>
                <div class="modal-body">
                    <div id="voice-cart-list" class="text-left mb-4" style="max-height: 220px; overflow-y: auto;"></div>
                    <div class="flex gap-3">
                        <button type="button" id="voice-confirm-yes" class="voice-btn yes">Yes</button>
                        <button type="button" id="voice-confirm-no" class="voice-btn no">No</button>
                    </div>
                </div>
            </div>
        </div>

        <iframe id="receipt-frame" style="position:fixed;right:0;bottom:0;width:0;height:0;border:0;"></iframe>
    </form>

    {{-- DRIVER MOBILE SHEETS --}}
    <div class="m-sheet-back" id="m-customer-sheet" onclick="if(event.target===this) mCloseSheet('m-customer-sheet')">
        <div class="m-sheet space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <span class="text-base font-black text-[#0A2540]">Select Customer</span>
                <button type="button" onclick="mCloseSheet('m-customer-sheet')" class="w-8 h-8 rounded-full bg-slate-100 font-black">✕</button>
            </div>
            <input type="text" id="m-cust-search" oninput="mFilterCustomers(this.value)" placeholder="Search customer name or phone..."
                   class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#0A2540] outline-none text-sm font-bold">
            <button type="button" onclick="mSelectCustomer('', 'Walk-in Customer', '', '', 0)"
                    class="w-full text-left px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 font-extrabold text-sm text-[#0A2540]">
                Walk-in Customer
            </button>
            <div id="m-cust-list" class="max-h-60 overflow-y-auto divide-y divide-slate-100">
                @foreach($customers as $customer)
                    @php $cDue = max(0, (float) ($customer->sales_sum_due_amount ?? 0)); @endphp
                    <button type="button"
                            class="m-cust-opt w-full text-left px-3 py-2.5 flex items-center justify-between gap-2 hover:bg-slate-50"
                            data-search="{{ strtolower(trim($customer->name . ' ' . ($customer->phone ?? ''))) }}"
                            onclick="mSelectCustomer({{ $customer->id }}, @js($customer->name), @js($customer->phone ?? ''), @js($customer->email ?? ''), {{ $cDue }})">
                        <div class="min-w-0">
                            <div class="text-sm font-extrabold text-[#0A2540] truncate">{{ $customer->name }}</div>
                            <div class="text-xs text-slate-400">{{ $customer->phone ?: ucfirst($customer->type ?? 'retail') }}</div>
                        </div>
                        <span class="text-xs font-black shrink-0 {{ $cDue > 0 ? 'text-[#E11D2E]' : 'text-[#00A651]' }}">
                            {{ $cDue > 0 ? 'Due Rs. ' . number_format($cDue, 0) : 'Rs. 0' }}
                        </span>
                    </button>
                @endforeach
            </div>
            <button type="button" onclick="document.getElementById('m-qa-cust').classList.toggle('hidden')"
                    class="w-full py-2.5 rounded-xl bg-[#E11D2E] text-white font-black text-xs">+ Add New Customer</button>
            <div id="m-qa-cust" class="hidden space-y-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <input type="text" id="m-new-cname" placeholder="Customer Name *" class="f-input">
                <input type="text" id="m-new-cphone" placeholder="Phone Number" class="f-input">
                <select id="m-new-ctype" class="f-input"><option value="retail">Retail</option><option value="wholesale">Wholesale</option></select>
                <button type="button" onclick="mQuickAddCustomer()" class="w-full py-2.5 rounded-xl bg-[#00A651] text-white font-black text-xs">Save Customer</button>
            </div>
        </div>
    </div>

    <div class="m-sheet-back" id="m-item-sheet" onclick="if(event.target===this) mCloseSheet('m-item-sheet')">
        <div class="m-sheet space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <span class="text-base font-black text-[#0A2540]">Vehicle Stock ({{ count($productsData) }})</span>
                <button type="button" onclick="mCloseSheet('m-item-sheet')" class="w-8 h-8 rounded-full bg-slate-100 font-black">✕</button>
            </div>
            <input type="text" id="m-item-search" oninput="mRenderItemPicker(this.value)" placeholder="Search item name or SKU..."
                   class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#0A2540] outline-none text-sm font-bold">
            <div id="m-item-picker-list" class="max-h-72 overflow-y-auto divide-y divide-slate-100"></div>
        </div>
    </div>

    <div class="m-sheet-back" id="m-settings-sheet" onclick="if(event.target===this) mCloseSheet('m-settings-sheet')">
        <div class="m-sheet space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <span class="text-base font-black text-[#0A2540]">Sale Options</span>
                <button type="button" onclick="mCloseSheet('m-settings-sheet')" class="w-8 h-8 rounded-full bg-slate-100 font-black">✕</button>
            </div>
            <div>
                <label class="f-label">Discount (Rs.)</label>
                <input type="number" min="0" id="m-disc-input" value="0" oninput="document.getElementById('discount').value=this.value; updateTotals();" class="f-input">
            </div>
            <div>
                <label class="f-label">Customer Email (Optional)</label>
                <input type="email" id="m-email-input" oninput="document.getElementById('customer_email').value=this.value;" placeholder="customer@email.com" class="f-input">
            </div>
            <button type="button" onclick="mCloseSheet('m-settings-sheet')" class="w-full py-3 rounded-xl bg-[#0A2540] text-white font-black text-sm">Done</button>
        </div>
    </div>

    <div class="m-sheet-back" id="m-more-sheet" onclick="if(event.target===this) mCloseSheet('m-more-sheet')">
        <div class="m-sheet space-y-2.5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <span class="text-base font-black text-[#0A2540]">More Actions</span>
                <button type="button" onclick="mCloseSheet('m-more-sheet')" class="w-8 h-8 rounded-full bg-slate-100 font-black">✕</button>
            </div>
            <button type="button" onclick="mCloseSheet('m-more-sheet'); if(lastReceipt) { printLastReceipt(); } else { toastr.info('Pehle sale save karein.'); }"
                    class="w-full py-3 rounded-xl bg-[#0A2540] text-white font-black text-sm">Re-Print Last Receipt</button>
            <button type="button" onclick="mCloseSheet('m-more-sheet'); if(window.JTThermalPrinter) window.JTThermalPrinter.openSettingsModal();"
                    class="w-full py-3 rounded-xl bg-green-50 border border-green-200 text-[#00A651] font-black text-sm">🖨️ Bluetooth Printer Setup</button>
            <button type="button" onclick="mCloseSheet('m-more-sheet'); $('#clear-cart-btn').click();"
                    class="w-full py-3 rounded-xl bg-slate-100 text-[#E11D2E] font-black text-sm">Clear Cart</button>
        </div>
    </div>

    <script>
        const fmt = n => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        const productsData = @json($productsData);
        const customersData = @json($customers);
        const driverVehicleLocationId = {{ $vehicle->location_id ?? 'null' }};

        let cart = [];
        let flashIdx = -1;
        let voiceCart = [];
        let isRecording = false;
        let lastReceipt = null;

        $(document).ready(function() {
            toastr.options = { "closeButton": true, "progressBar": true, "positionClass": "toast-top-right", "timeOut": "3000" };

            @if(session('success'))
                toastr.success(@json(session('success')));
            @endif

            // ═══════════════════════════════════════════════════════════════
            // INIT SELECT2 on customer select
            // ═══════════════════════════════════════════════════════════════
            $('#customer_id').select2({
                placeholder: 'Walk-in Customer',
                allowClear: true,
                width: '100%',
            });

            // ═══════════════════════════════════════════════════════════════
            // AUTO-FILL PHONE & EMAIL when customer is selected
            // ═══════════════════════════════════════════════════════════════
            function syncCustomerContact() {
                const selected = $('#customer_id').find('option:selected');
                const phone = selected.data('phone') || '';
                const email = selected.data('email') || '';
                const id = $('#customer_id').val();

                if (!id) {
                    $('#customer_phone').val('');
                    $('#customer_email').val('');
                } else {
                    $('#customer_phone').val(phone);
                    $('#customer_email').val(email);
                }
            }
            $('#customer_id').on('change', syncCustomerContact);
            $('#customer_id').on('select2:select', syncCustomerContact);
            $('#customer_id').on('select2:clear', syncCustomerContact);

            // ═══════════════════════════════════════════════════════════════
            // PRODUCT SEARCH
            // ═══════════════════════════════════════════════════════════════
            $('#product-search').on('input', function() {
                const s = $(this).val().trim().toLowerCase();
                if (!s) { $('#product-dropdown').addClass('hidden'); return; }

                let filtered = productsData.filter(p => p.name.toLowerCase().includes(s) || (p.sku || '').toLowerCase().includes(s)).slice(0, 30);

                if (filtered.length > 0) {
                    let html = '';
                    filtered.forEach(p => {
                        html += `<button type="button" class="w-full text-left px-4 py-3 hover:bg-gray-50 border-b last:border-b-0 flex justify-between items-center product-option" data-id="${p.id}">
                            <div>
                                <div class="font-bold text-sm text-gray-800">${esc(p.name)}</div>
                                <div class="text-xs text-gray-500">${esc(p.sku)}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-black text-sm text-[#00A651]">Rs. ${p.retail_price.toFixed(2)}</div>
                                <div class="text-xs text-gray-500">${p.available_stock} ${esc(p.unit)}</div>
                            </div>
                        </button>`;
                    });
                    $('#product-dropdown').html(html).removeClass('hidden');
                } else {
                    $('#product-dropdown').html('<div class="p-4 text-center text-gray-400 text-sm">No products found</div>').removeClass('hidden');
                }
            });

            $(document).on('click', '.product-option', function() {
                const id = $(this).data('id');
                addProductToCart(id);
                $('#product-search').val('');
                $('#product-dropdown').addClass('hidden');
            });

            $('#product-search').on('blur', function() {
                setTimeout(() => $('#product-dropdown').addClass('hidden'), 200);
            });

            // ═══════════════════════════════════════════════════════════════
            // PAYMENT TYPE / DISCOUNT
            // ═══════════════════════════════════════════════════════════════
            $('#payment-type').on('change', updateTotals);
            $('#paid-amount').on('input', updateTotals);
            $('#discount').on('input', updateTotals);

            // ═══════════════════════════════════════════════════════════════
            // CLEAR CART
            // ═══════════════════════════════════════════════════════════════
            $('#clear-cart-btn').on('click', function() {
                if (cart.length > 0 && confirm('Clear all items?')) {
                    cart = [];
                    renderCart();
                }
            });

            // ═══════════════════════════════════════════════════════════════
            // SAVE SALE
            // ═══════════════════════════════════════════════════════════════
            $('#save-btn').on('click', function(e) {
                e.preventDefault();
                saveSale(true, false);
            });

            setupVoice();
            startClock();
            renderQuickCatalog();
            renderCart();
        });

        function toggleExtraFields() {
            const wrap = document.getElementById('extra-fields-wrap');
            const arrow = document.getElementById('extra-fields-arrow');
            const isOpen = wrap.style.display === 'grid';
            if (!isOpen) {
                wrap.style.display = 'grid';
                wrap.style.gridTemplateColumns = '1fr';
                arrow.textContent = '▲';
            } else {
                wrap.style.display = '';
                arrow.textContent = '▼';
            }
        }

        function toggleQuickCatalog() {
            document.getElementById('quick-catalog-drawer').classList.toggle('hidden');
        }

        function renderQuickCatalog() {
            const grid = document.getElementById('quick-catalog-grid');
            if (!grid) return;
            if (!productsData || productsData.length === 0) {
                grid.innerHTML = '<div class="col-span-full text-center text-xs text-slate-500 py-3">No stock on vehicle</div>';
                return;
            }
            grid.innerHTML = productsData.map(p => `
                <button type="button" onclick="addProductToCart(${p.id})"
                        class="text-left p-2.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-[#0A2540] active:scale-95 transition">
                    <div class="font-bold text-xs text-[#0A2540] truncate">${esc(p.name)}</div>
                    <div class="flex items-center justify-between mt-1">
                        <span class="font-black text-xs text-[#00A651]">Rs. ${Number(p.retail_price).toFixed(0)}</span>
                        <span class="text-[10px] font-bold text-slate-500">${p.available_stock} ${esc(p.unit)}</span>
                    </div>
                </button>
            `).join('');
        }

        function startClock() {
            function tick() {
                const now = new Date();
                document.getElementById('real-time-clock').textContent = now.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true });
            }
            tick();
            setInterval(tick, 1000);
        }

        function quickPay(amount) {
            const total = cart.reduce((sum, item) => sum + item.total, 0) - (parseFloat($('#discount').val()) || 0);
            if (amount === 'exact') {
                $('#paid-amount').val(total.toFixed(2));
                $('#payment-type').val('cash');
            } else {
                $('#paid-amount').val(amount);
                $('#payment-type').val(amount === 0 ? 'credit' : 'partial');
            }
            updateTotals();
        }

        // ─── VOICE (WHATSAPP-STYLE HOLD TO TALK — MOBILE & DESKTOP + URDU/ENGLISH NUMBERS) ───
        window._drvVoiceController = null;
        function setupVoice() {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            const micBtn = document.getElementById('mic-btn');
            const micText = document.getElementById('mic-text');
            const holdBtns = [
                document.getElementById('mic-btn'),
                document.getElementById('m-hold-voice-btn')
            ].filter(Boolean);

            function paintVoiceUi(listening, finalizing) {
                const liveBar = document.getElementById('voice-live-bar');
                const liveStatus = document.getElementById('voice-live-status');
                const holdLbl = document.getElementById('m-hold-voice-lbl');

                holdBtns.forEach(b => b.classList.toggle('recording', !!listening));
                if (micText) micText.innerText = listening ? 'SUN RAHA HAI...' : (finalizing ? 'SAMAJH RAHA HAI...' : 'HOLD TO TALK');
                if (holdLbl) holdLbl.innerText = listening ? 'Sun raha hai...' : (finalizing ? 'Wait...' : 'Hold to Talk');

                if (liveBar) {
                    liveBar.classList.toggle('show', !!(listening || finalizing));
                    if (liveStatus) liveStatus.innerText = finalizing ? 'SAMAJH RAHA HAI...' : 'SUN RAHA HAI... BOLEIN';
                }
            }

            if (!SpeechRecognition) {
                if (micText) micText.innerText = 'VOICE N/A';
                holdBtns.forEach(btn => {
                    btn.addEventListener('click', e => {
                        e.preventDefault();
                        toastr.warning('Is browser me Voice POS support nahi hai — Google Chrome (HTTPS) use karein.');
                    });
                });
                return;
            }

            let voiceSessionId = 0;
            let activeRec = null;
            let activeSid = 0;
            let isHolding = false;
            let recEnded = false;
            let holdStartedAt = 0;
            let finalSegments = [];
            let latestInterim = '';
            let finalizeTimer = null;

            function finishSession(sid) {
                if (sid !== activeSid) return;
                if (finalizeTimer) { clearTimeout(finalizeTimer); finalizeTimer = null; }
                const transcript = (finalSegments.join(' ') + ' ' + latestInterim).replace(/\s+/g, ' ').trim();
                const holdMs = Date.now() - holdStartedAt;
                isHolding = false;
                isRecording = false;
                activeRec = null;
                paintVoiceUi(false, false);
                if (transcript) {
                    processVoiceText(transcript);
                } else if (holdMs < 280) {
                    toastr.info('WhatsApp ki tarah button daba kar rakhein, products bolein, phir chhor dein.');
                } else {
                    toastr.error('Kuch sunai nahi diya — mic ke qareeb dobara bolein.');
                }
            }

            function startHoldVoice() {
                if (isHolding) return;
                if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                    toastr.error('Voice POS sirf HTTPS (https://...) site par chalta hai.');
                    return;
                }
                if (finalizeTimer) { clearTimeout(finalizeTimer); finalizeTimer = null; }
                if (activeRec) { try { activeRec.abort(); } catch (_) {} activeRec = null; }

                const sid = ++voiceSessionId;
                activeSid = sid;
                isHolding = true;
                isRecording = true;
                recEnded = false;
                holdStartedAt = Date.now();
                finalSegments = [];
                latestInterim = '';

                const liveText = document.getElementById('voice-live-text');
                if (liveText) liveText.textContent = 'e.g. "2 Coke, 1 Pepsi"';
                paintVoiceUi(true, false);

                try {
                    const rec = new SpeechRecognition();
                    rec.lang = 'en-IN';
                    rec.interimResults = true;
                    rec.continuous = true;
                    rec.maxAlternatives = 3;
                    activeRec = rec;

                    rec.onresult = e => {
                        if (sid !== activeSid) return;
                        const finals = [];
                        let interim = '';
                        for (let i = 0; i < e.results.length; i++) {
                            const res = e.results[i];
                            const txt = (res[0]?.transcript || '').trim();
                            if (!txt) continue;
                            if (res.isFinal) finals.push(txt);
                            else interim += (interim ? ' ' : '') + txt;
                        }
                        finalSegments = finals;
                        latestInterim = interim;
                        const preview = (finalSegments.join(' ') + ' ' + latestInterim).replace(/\s+/g, ' ').trim();
                        if (liveText && preview) liveText.textContent = '"' + preview + '"';
                    };

                    rec.onerror = e => {
                        if (sid !== activeSid) return;
                        const errMap = {
                            'not-allowed': 'Mic permission blocked hai — address bar ke icon se Microphone Allow karein aur page refresh karein.',
                            'service-not-allowed': 'Voice POS sirf HTTPS site aur Chrome/Edge me chalta hai.',
                            'audio-capture': 'Microphone detect nahi hua.',
                            'network': 'Internet / Speech service connect nahi ho saki.'
                        };
                        if (e.error !== 'aborted' && e.error !== 'no-speech') {
                            toastr.error(errMap[e.error] || ('Voice error: ' + e.error));
                            isHolding = false;
                            isRecording = false;
                            activeRec = null;
                            if (finalizeTimer) { clearTimeout(finalizeTimer); finalizeTimer = null; }
                            paintVoiceUi(false, false);
                        }
                    };

                    rec.onend = () => {
                        if (sid !== activeSid) return;
                        recEnded = true;
                        if (isHolding) return;
                        finishSession(sid);
                    };

                    rec.start();
                } catch (err) {
                    isHolding = false;
                    isRecording = false;
                    activeRec = null;
                    paintVoiceUi(false, false);
                    toastr.error('Mic start nahi ho saka: ' + (err.message || 'Check mic permission / HTTPS'));
                }
            }

            function releaseHoldVoice() {
                if (!isHolding) return;
                const sid = activeSid;
                isHolding = false;
                if (recEnded || !activeRec) {
                    finishSession(sid);
                    return;
                }
                paintVoiceUi(false, true);
                try { activeRec.stop(); } catch (_) { finishSession(sid); return; }
                finalizeTimer = setTimeout(() => finishSession(sid), 850);
            }

            window._drvVoiceController = {
                start: startHoldVoice,
                stop: releaseHoldVoice,
                toggle() { if (isHolding) releaseHoldVoice(); else startHoldVoice(); }
            };

            holdBtns.forEach(btn => {
                btn.addEventListener('pointerdown', e => {
                    e.preventDefault();
                    try { btn.setPointerCapture(e.pointerId); } catch (_) {}
                    startHoldVoice();
                });
            });
            window.addEventListener('pointerup', releaseHoldVoice);
            window.addEventListener('pointercancel', releaseHoldVoice);
            paintVoiceUi(false, false);
        }

        function processVoiceText(text) {
            const numberMap = {
                'one':1,'ek':1,'aik':1,'1':1,'two':2,'to':2,'too':2,'do':2,'2':2,
                'three':3,'teen':3,'3':3,'four':4,'for':4,'char':4,'4':4,
                'five':5,'panch':5,'paanch':5,'5':5,'six':6,'chay':6,'che':6,'6':6,
                'seven':7,'saat':7,'7':7,'eight':8,'aath':8,'8':8,'nine':9,'nau':9,'9':9,
                'ten':10,'das':10,'10':10,'eleven':11,'11':11,'twelve':12,'12':12,'twenty':20,'20':20
            };
            const ignoreWords = ['add','karo','ka','ki','ke','mujhe','chahiye','dena','de','piece','pieces','pcs','box','pack','packet','give','me','some','please'];

            let rawText = String(text || '').toLowerCase().replace(/\band\b|\baur\b|\bplus\b/g, ',');
            let items = rawText.split(',').flatMap(chunk => {
                const c = chunk.trim();
                if (!c) return [];
                return c.split(/\s+(?=(?:\d+(?:\.\d+)?|(?:one|ek|aik|two|do|three|teen|four|char|five|panch|paanch|six|chay|che|seven|saat|eight|aath|nine|nau|ten|das|eleven|twelve|twenty))\s+(?!ml|ltr|liter|litre|g|gm|gram|kg|pack|pcs|piece|pieces|inch|cm)\w)/i)
                        .map(s => s.trim()).filter(Boolean);
            });

            let foundItems = [];
            let notFoundItems = [];

            items.forEach(itemText => {
                let quantity = 1;
                let productName = itemText;

                const numDigits = productName.match(/\b(\d+(?:\.\d+)?)\b/);
                if (numDigits) {
                    quantity = Math.max(1, parseFloat(numDigits[1]));
                    productName = productName.replace(numDigits[0], '').trim();
                } else {
                    for (const [word, num] of Object.entries(numberMap)) {
                        const regex = new RegExp(`\\b${word}\\b`, 'i');
                        if (regex.test(productName)) {
                            quantity = num;
                            productName = productName.replace(regex, '').trim();
                            break;
                        }
                    }
                }
                ignoreWords.forEach(w => {
                    productName = productName.replace(new RegExp(`\\b${w}\\b`, 'gi'), '').trim();
                });
                productName = productName.replace(/\s+/g, ' ').trim();
                if (!productName) return;

                let fullMatch = productsData.find(p =>
                    (p.name || '').toLowerCase() === productName
                    || (p.name || '').toLowerCase().includes(productName)
                    || (p.sku || '').toLowerCase() === productName
                );
                if (fullMatch) {
                    addProductToVoiceList(fullMatch, quantity, foundItems);
                } else {
                    let words = productName.split(' ').filter(w => w.length >= 2);
                    let bestProduct = null, bestScore = 0;
                    productsData.forEach(p => {
                        const pName = (p.name || '').toLowerCase();
                        let score = 0;
                        words.forEach(w => { if (pName.includes(w)) score++; });
                        if (score > bestScore) { bestScore = score; bestProduct = p; }
                    });
                    if (bestProduct) addProductToVoiceList(bestProduct, quantity, foundItems);
                    else notFoundItems.push(productName);
                }
            });

            if (foundItems.length > 0) {
                voiceCart = foundItems;
                let html = '';
                foundItems.forEach(item => {
                    html += `<div class="voice-product-item"><span>${esc(item.name)}</span><span style="color: var(--gold-dark);">Qty: ${item.quantity}</span></div>`;
                });
                document.getElementById('voice-cart-list').innerHTML = html;
                document.getElementById('voice-modal').classList.add('open');
                if (notFoundItems.length > 0) toastr.warning(`Yeh nahi mile: ${notFoundItems.join(', ')}`);
            } else {
                toastr.error(`"${esc(text)}" se koi product match nahi hua.`);
            }
        }

        function addProductToVoiceList(product, qty, list) {
            const existing = list.find(i => i.product_id === product.id);
            if (existing) existing.quantity += qty;
            else list.push({ product_id: product.id, name: product.name, quantity: qty });
        }

        function closeVoiceModal() {
            const vm = document.getElementById('voice-modal');
            if (vm) vm.classList.remove('open');
        }

        document.getElementById('voice-confirm-yes').addEventListener('click', function(e) {
            e.preventDefault();
            const itemsToAdd = Array.isArray(voiceCart) ? voiceCart.slice() : [];
            voiceCart = [];
            closeVoiceModal();
            if (itemsToAdd.length > 0) {
                let allAdded = true;
                itemsToAdd.forEach(item => {
                    try {
                        if (!addProductToCart(item.product_id, item.quantity)) allAdded = false;
                    } catch (_) {
                        allAdded = false;
                    }
                });
                if (allAdded) toastr.success("Saare products cart me add ho gaye!");
                else toastr.warning("Kuch products stock ki wajah se add nahi ho sake.");
            }
        });

        document.getElementById('voice-confirm-no').addEventListener('click', function(e) {
            e.preventDefault();
            closeVoiceModal();
            voiceCart = [];
            toastr.info("Cancel ho gaya.");
        });

        // ─── CART ───
        function addProductToCart(productId, qty = 1) {
            const product = productsData.find(p => p.id == productId);
            if (!product) return false;
            const available = parseFloat(product.available_stock) || 0;
            if (available <= 0) { toastr.error(`"${product.name}" out of stock.`); return false; }

            const idx = cart.findIndex(i => i.product_id == productId);
            if (idx > -1) {
                if (cart[idx].quantity + qty > available) { toastr.error(`Only ${available} ${product.unit} available.`); return false; }
                cart[idx].quantity += qty;
                cart[idx].total = cart[idx].quantity * cart[idx].price;
                flashIdx = idx;
            } else {
                cart.push({ product_id: product.id, name: product.name, sku: product.sku, quantity: qty, price: product.retail_price, unit: product.unit, total: product.retail_price * qty, available });
                flashIdx = cart.length - 1;
            }

            const la = document.getElementById('last-added');
            document.getElementById('last-added-text').textContent = `${product.name} · Rs. ${fmt(product.retail_price)}`;
            la.classList.remove('show'); void la.offsetWidth; la.classList.add('show');

            renderCart();
            return true;
        }

        function updateQty(index, change) {
            const item = cart[index];
            const newQty = item.quantity + change;
            if (newQty <= 0) { removeItem(index); return; }
            if (change > 0 && item.available !== undefined && newQty > item.available) { toastr.error(`Only ${item.available} ${item.unit} available.`); return; }
            item.quantity = newQty;
            item.total = item.quantity * item.price;
            renderCart();
        }

        function updateQtyManual(index, value) {
            const item = cart[index];
            let newQty = parseFloat(value);
            if (isNaN(newQty) || newQty <= 0) { removeItem(index); return; }
            if (item.available !== undefined && newQty > item.available) {
                toastr.error(`Only ${item.available} ${item.unit} available.`);
                newQty = item.available;
            }
            item.quantity = newQty;
            item.total = item.quantity * item.price;
            renderCart();
        }

        function removeItem(index) {
            cart.splice(index, 1);
            if (cart.length === 0) document.getElementById('last-added').classList.remove('show');
            renderCart();
        }

        function renderCart() {
            const tbody = document.getElementById('cart-body');
            let html = '';
            let totalQty = 0;

            if (cart.length === 0) {
                html = `<tr><td colspan="7"><div class="empty-box">
                    <div class="empty-icon">🛒</div>
                    <div class="text-lg font-black text-gray-500">Cart is empty</div>
                    <div class="text-sm text-gray-400 mt-1 font-semibold">Search a product or Hold Mic to Talk</div>
                </div></td></tr>`;
            }

            cart.forEach((item, index) => {
                totalQty += item.quantity;
                let stockBadge = '';
                if (item.available <= 0) stockBadge = `<span class="stock-badge stock-zero">Out of stock</span>`;
                else if (item.available <= 5) stockBadge = `<span class="stock-badge stock-low">Low: ${item.available}</span>`;
                else stockBadge = `<span class="stock-badge stock-ok">In stock: ${item.available}</span>`;

                html += `
                    <tr class="cart-row ${index === flashIdx ? 'flash' : ''}">
                        <td class="m-hide"><span class="idx">${index + 1}</span></td>
                        <td class="m-hide"><span class="sku-chip">${esc(item.sku || 'N/A')}</span></td>
                        <td class="m-desc">
                            <div class="flex items-center gap-3">
                                <div class="avatar">${esc((item.name || '?').trim().charAt(0))}</div>
                                <div class="min-w-0">
                                    <div class="font-black text-gray-800 text-sm leading-tight">${esc(item.name)}</div>
                                    <div class="flex items-center gap-2 mt-1 flex-wrap">
                                        <span class="text-[10px] text-gray-500 font-bold">Rs. ${fmt(item.price)} / ${esc(item.unit)}</span>
                                        ${stockBadge}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="text-center m-qty">
                            <div class="stepper">
                                <button type="button" onclick="updateQty(${index}, -1)" class="qty-btn minus">&minus;</button>
                                <input type="number" step="any" min="0" class="qty-input" value="${item.quantity}" onchange="updateQtyManual(${index}, this.value)">
                                <button type="button" onclick="updateQty(${index}, 1)" class="qty-btn plus">+</button>
                            </div>
                        </td>
                        <td class="m-hide text-right font-bold text-gray-500 tabular-nums text-xs">Rs. ${fmt(item.price)}</td>
                        <td class="m-total text-right line-total tabular-nums">Rs. ${fmt(item.total)}</td>
                        <td class="m-del text-center">
                            <button type="button" onclick="removeItem(${index})" class="del-btn" aria-label="Remove item">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 7l-.9 12.1A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </td>
                    </tr>`;
            });

            flashIdx = -1;
            tbody.innerHTML = html;
            document.getElementById('count-items').textContent = cart.length + (cart.length === 1 ? ' item' : ' items');
            document.getElementById('count-qty').textContent = 'Qty ' + (Math.round(totalQty * 100) / 100);
            mRenderCartCards(totalQty);
            updateTotals();
        }

        function updateTotals() {
            const subTotal = cart.reduce((sum, item) => sum + item.total, 0);
            const discount = parseFloat($('#discount').val()) || 0;
            const total = Math.max(0, subTotal - discount);
            const paymentType = $('#payment-type').val();
            let paid = 0;
            if (paymentType === 'cash') paid = total;
            else if (paymentType === 'partial') paid = parseFloat($('#paid-amount').val()) || 0;

            const due = Math.max(0, total - paid);

            $('#total-bill').text(fmt(total));
            $('#due-amount').text(fmt(due));

            const mSub = document.getElementById('m-sub-txt');
            const mTot = document.getElementById('m-total-txt');
            const mDisc = document.getElementById('m-disc-txt');
            const mPaid = document.getElementById('m-paid-input');
            const mChk  = document.getElementById('m-received-chk');
            const mBal  = document.getElementById('m-balance-txt');
            if (mSub) mSub.textContent = fmt(subTotal);
            if (mTot) mTot.textContent = fmt(total);
            if (mDisc) mDisc.textContent = fmt(discount);
            if (mPaid && document.activeElement !== mPaid) mPaid.value = paid > 0 ? paid.toFixed(2) : '';
            if (mChk) mChk.checked = paid > 0;
            if (mBal) {
                mBal.textContent = fmt(due);
                mBal.style.color = due > 0 ? '#E11D2E' : '#00A651';
            }
            mUpdateModePills(paymentType, paid, total);
        }

        // ─── SAVE SALE (OFFLINE-FIRST + AUTO-SYNC + ONLINE DUPLICATE-SAFE) ───
        async function saveSale(keepNew = true, shouldPrint = false) {
            if (cart.length === 0) { toastr.error('Cart is empty!'); return; }
            if (cart.some(i => i.quantity <= 0)) { toastr.error('Quantity must be greater than 0.'); return; }

            const paymentType = $('#payment-type').val();
            const discount = parseFloat($('#discount').val()) || 0;
            const subTotal = cart.reduce((sum, item) => sum + item.total, 0);
            const total = Math.max(0, subTotal - discount);
            const paidAmount = paymentType === 'cash' ? total : (paymentType === 'credit' ? 0 : parseFloat($('#paid-amount').val()) || 0);
            const dueAmount = Math.max(0, total - paidAmount);

            const custVal = $('#customer_id').val() || '';
            const selOpt = $('#customer_id').find(':selected');
            const isTempCust = String(custVal).startsWith('tmp-');
            const customerName = custVal ? (selOpt.text().split(' — ')[0].trim() || 'Customer') : 'Walk-in Customer';
            const clientRef = window.JTDriverOffline ? window.JTDriverOffline.genRef('DRV') : ('DRV-' + Date.now());

            const payload = {
                client_ref:         clientRef,
                customer_id:        (!isTempCust && custVal) ? custVal : null,
                temp_customer_id:   isTempCust ? custVal : null,
                temp_customer_name: isTempCust ? customerName : null,
                customer_phone:     $('#customer_phone').val() || null,
                customer_email:     $('#customer_email').val() || null,
                payment_type:       paymentType,
                discount:           discount,
                paid_amount:        paidAmount,
                offline_created_at: new Date().toISOString(),
                items: cart.map(i => ({ product_id: i.product_id, quantity: i.quantity, unit_price: i.price })),
            };

            const finalizeSavedUi = (receiptObj) => {
                lastReceipt = receiptObj;
                // Update in-memory stock immediately so offline/subsequent bills reflect remaining vehicle stock
                cart.forEach(c => {
                    const p = productsData.find(x => Number(x.id) === Number(c.product_id));
                    if (p) p.available_stock = Math.max(0, (parseFloat(p.available_stock) || 0) - c.quantity);
                });
                cart = [];
                $('#customer_id').val('').trigger('change');
                $('#customer_phone').val('');
                $('#customer_email').val('');
                const mPhone = document.getElementById('m-customer-phone');
                const mEmail = document.getElementById('m-email-input');
                const mLabel = document.getElementById('m-customer-label');
                const mBal   = document.getElementById('m-party-bal');
                if (mPhone) mPhone.value = '';
                if (mEmail) mEmail.value = '';
                if (mLabel) mLabel.textContent = 'Walk-in Customer';
                if (mBal)   mBal.textContent = 'Rs. 0.00';
                $('#payment-type').val('cash');
                $('#paid-amount').val(0);
                $('#discount').val(0);
                renderCart();
                if (typeof renderQuickCatalog === 'function') renderQuickCatalog();
                if (shouldPrint) {
                    printLastReceipt();
                }
            };

            const queueOfflineSale = async () => {
                if (!window.JTDriverOffline) {
                    toastr.error('Internet band hai aur offline storage available nahi hai.');
                    return false;
                }
                const offlineReceipt = {
                    invoice_no:   clientRef + ' (OFFLINE)',
                    date:         new Date().toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }),
                    customer:     customerName,
                    phone:        payload.customer_phone || '',
                    email:        payload.customer_email || '',
                    driver:       @json(auth()->user()->name),
                    vehicle:      @json($vehicle->plate_number ?? 'Assigned'),
                    payment_type: paymentType,
                    total:        total,
                    paid:         paidAmount,
                    due:          dueAmount,
                    items: cart.map(i => ({
                        name:       i.name,
                        qty:        i.quantity,
                        unit:       i.unit,
                        unit_price: i.price,
                        total:      i.total,
                    })),
                };

                await window.JTDriverOffline.enqueue('sale', payload, {
                    customer_name: customerName,
                    phone:         payload.customer_phone || '',
                    payment_type:  paymentType,
                    discount:      discount,
                    total:         total,
                    paid:          paidAmount,
                    due:           dueAmount,
                    driver:        @json(auth()->user()->name),
                    vehicle:       @json($vehicle->plate_number ?? 'Assigned'),
                    items:         offlineReceipt.items
                }, clientRef);

                finalizeSavedUi(offlineReceipt);
                toastr.success('✓ Offline bill phone me save ho gaya! Net ON hotay hi auto-upload ho jayega.');
                if (!keepNew) {
                    setTimeout(() => { window.location.href = @json(route('driver.dashboard')); }, 900);
                }
                return true;
            };

            if (!navigator.onLine) {
                await queueOfflineSale();
                return;
            }

            $('#save-btn, #print-save-btn').prop('disabled', true);
            $('#save-btn').text('SAVING...');

            try {
                const res = await fetch('{{ route('driver.pos.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                const data = await res.json();

                if (data.success) {
                    finalizeSavedUi(data.receipt);
                    if (window.JTDriverOffline) window.JTDriverOffline.refreshBootstrap(true);

                    if (data.email_sent) {
                        toastr.success('✓ Sale saved & invoice email bhej di gayi hai!');
                    } else {
                        toastr.success('✓ Sale saved successfully!');
                    }
                    if (!keepNew) {
                        setTimeout(() => { window.location.href = @json(route('driver.sales')); }, 900);
                    }
                } else {
                    toastr.error(data.message || 'Error saving sale');
                }
            } catch (e) {
                await queueOfflineSale();
            } finally {
                $('#save-btn, #print-save-btn').prop('disabled', false);
                $('#save-btn').html('<svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg> COMPLETE ORDER');
            }
        }

        // ─── PRINT (BLUETOOTH THERMAL + RAWBT + BROWSER FALLBACK) ───
        function printLastReceipt() {
            if (!lastReceipt) return;
            const r = lastReceipt;
            const payload = {
                kind:         'sale',
                brand_name:   @json($dPosBrand['upper_name']),
                tagline:      @json($dPosBrand['tagline']) + ' - Driver Sales',
                brand_phone:  @json($dPosBrand['phone'] ?: ''),
                powered_by:   @json($dPosBrand['full_name']),
                invoice_no:   r.invoice_no,
                date:         r.date,
                driver:       r.driver,
                vehicle:      r.vehicle,
                customer:     r.customer,
                phone:        r.phone || '',
                payment_type: r.payment_type,
                discount:     r.discount || 0,
                total:        r.total,
                paid:         r.paid,
                due:          r.due,
                items:        r.items || []
            };
            if (window.JTThermalPrinter && window.JTThermalPrinter.getMode() !== 'browser') {
                window.JTThermalPrinter.printReceipt(payload, () => printReceiptViaIframe(r));
                return;
            }
            printReceiptViaIframe(r);
        }

        function printReceiptViaIframe(r) {
            if (!r) return;
            const rows = r.items.map(i => `
                <tr>
                    <td>${esc(i.name)}</td>
                    <td style="text-align:center">${i.qty} ${esc(i.unit)}</td>
                    <td style="text-align:right">${i.unit_price.toFixed(2)}</td>
                    <td style="text-align:right">${i.total.toFixed(2)}</td>
                </tr>`).join('');

            const html = `
                <!doctype html><html><head><meta charset="utf-8"><title>Receipt</title>
                <style>
                    * { font-family: 'Courier New', monospace; }
                    body { width: 80mm; padding: 6px; margin: 0; color: #000; font-size: 12px; }
                    h1 { font-size: 16px; margin: 0 0 2px; text-align: center; }
                    .muted { color: #555; } .center { text-align: center; } .right { text-align: right; } .bold { font-weight: bold; }
                    hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
                    table { width: 100%; border-collapse: collapse; font-size: 11px; }
                    th, td { padding: 2px 0; }
                    .footer { text-align: center; font-size: 10px; margin-top: 8px; }
                </style></head><body>
                    <h1>${esc(@json($dPosBrand['upper_name']))}</h1>
                    <div class="center muted">${esc(@json($dPosBrand['tagline']))} · Driver Sales Receipt</div>
                    ${@json($dPosBrand['phone'] ?: '') ? `<div class="center muted" style="font-size:10px;">${esc(@json($dPosBrand['phone']))}</div>` : ''}
                    <hr>
                    <div><span class="bold">Invoice:</span> ${esc(r.invoice_no)}</div>
                    <div><span class="bold">Date:</span> ${esc(r.date)}</div>
                    <div><span class="bold">Driver:</span> ${esc(r.driver)}</div>
                    <div><span class="bold">Vehicle:</span> ${esc(r.vehicle)}</div>
                    <div><span class="bold">Customer:</span> ${esc(r.customer)}</div>
                    ${r.phone ? `<div><span class="bold">Phone:</span> ${esc(r.phone)}</div>` : ''}
                    ${r.email ? `<div><span class="bold">Email:</span> ${esc(r.email)}</div>` : ''}
                    <hr>
                    <table><thead><tr><th style="text-align:left">Item</th><th style="text-align:center">Qty</th><th style="text-align:right">Rate</th><th style="text-align:right">Amt</th></tr></thead><tbody>${rows}</tbody></table>
                    <hr>
                    <table>
                        <tr><td class="bold">Total</td><td class="right bold">Rs. ${r.total.toFixed(2)}</td></tr>
                        <tr><td>Paid (${esc(r.payment_type)})</td><td class="right">Rs. ${r.paid.toFixed(2)}</td></tr>
                        <tr><td>Balance Due</td><td class="right">Rs. ${r.due.toFixed(2)}</td></tr>
                    </table>
                    <hr>
                    <div class="footer">Thank you for your business!<br>Powered by ${esc(@json($dPosBrand['full_name']))}</div>
                    <script>window.onload = function() { window.focus(); window.print(); }; window.onafterprint = function() { window.close(); };<\/script>
                </body></html>`;

            const frame = document.getElementById('receipt-frame');
            const doc = frame.contentWindow.document;
            doc.open(); doc.write(html); doc.close();
        }

        // ─── MOBILE POS HELPERS (DRIVER <= 900px) ───
        function mOpenSheet(id) { document.getElementById(id)?.classList.add('open'); }
        function mCloseSheet(id) { document.getElementById(id)?.classList.remove('open'); }
        function mToggleVoice() {
            if (window._drvVoiceController) window._drvVoiceController.toggle();
            else toastr.warning('Is browser me Voice POS support nahi hai — Google Chrome (HTTPS) use karein.');
        }
        function mSetPayMode(mode) {
            $('#payment-type').val(mode);
            if (mode === 'cash') {
                const subTotal = cart.reduce((s, i) => s + i.total, 0) - (parseFloat($('#discount').val()) || 0);
                $('#paid-amount').val(Math.max(0, subTotal).toFixed(2));
            } else {
                $('#paid-amount').val(0);
            }
            updateTotals();
        }
        function mUpdateModePills(paymentType, paid, total) {
            const cBtn = document.getElementById('m-pill-credit');
            const kBtn = document.getElementById('m-pill-cash');
            if (!cBtn || !kBtn) return;
            const isCash = paymentType === 'cash' || (total > 0 && paid >= total);
            cBtn.className = 'm-toggle-btn' + (!isCash ? ' active-credit' : '');
            kBtn.className = 'm-toggle-btn' + (isCash ? ' active-cash' : '');
        }
        function mToggleReceived(checked) {
            mSetPayMode(checked ? 'cash' : 'credit');
        }
        function mOnPaidInput(val) {
            const v = parseFloat(val) || 0;
            const total = Math.max(0, cart.reduce((s, i) => s + i.total, 0) - (parseFloat($('#discount').val()) || 0));
            $('#paid-amount').val(v);
            $('#payment-type').val(v <= 0 ? 'credit' : (v >= total && total > 0 ? 'cash' : 'partial'));
            updateTotals();
        }
        function mQuickPay(amount) {
            if (amount === 'exact') mSetPayMode('cash');
            else if (amount === 0) mSetPayMode('credit');
            else {
                $('#paid-amount').val(amount);
                $('#payment-type').val('partial');
                updateTotals();
            }
        }
        function mFilterCustomers(q) {
            const term = (q || '').trim().toLowerCase();
            document.querySelectorAll('.m-cust-opt').forEach(el => {
                const hay = el.getAttribute('data-search') || '';
                el.style.display = !term || hay.includes(term) ? 'flex' : 'none';
            });
        }
        function mSelectCustomer(id, name, phone, email, due) {
            $('#customer_id').val(id).trigger('change');
            $('#customer_phone').val(phone || '');
            $('#customer_email').val(email || '');
            const mPhone = document.getElementById('m-customer-phone');
            const mEmail = document.getElementById('m-email-input');
            const mLabel = document.getElementById('m-customer-label');
            const mBal   = document.getElementById('m-party-bal');
            if (mPhone) mPhone.value = phone || '';
            if (mEmail) mEmail.value = email || '';
            if (mLabel) mLabel.textContent = name || 'Walk-in Customer';
            if (mBal)   mBal.textContent = 'Rs. ' + fmt(due || 0);
            mCloseSheet('m-customer-sheet');
        }
        function appendOfflineCustomerOption(tempId, name, phone, type) {
            const label = `${name}${phone ? ' — ' + phone : ''} (Offline)`;
            if (!$('#customer_id option[value="' + tempId + '"]').length) {
                const opt = new Option(label, tempId, false, false);
                $(opt).attr('data-phone', phone || '').attr('data-email', '').attr('data-due', 0);
                $('#customer_id').append(opt);
            }
            const mList = document.getElementById('m-cust-list');
            if (mList && !mList.querySelector('[data-temp-id="' + tempId + '"]')) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'm-cust-opt w-full text-left px-3 py-2.5 flex items-center justify-between gap-2 hover:bg-slate-50';
                btn.setAttribute('data-temp-id', tempId);
                btn.setAttribute('data-search', `${name} ${phone || ''}`.toLowerCase());
                btn.onclick = () => mSelectCustomer(tempId, name, phone || '', '', 0);
                btn.innerHTML = `<div class="min-w-0"><div class="text-sm font-extrabold text-[#0A2540] truncate">${esc(name)}</div><div class="text-xs text-slate-400">${esc(phone || type || 'retail')} · Offline</div></div><span class="text-xs font-black shrink-0 text-amber-600">Pending</span>`;
                mList.insertBefore(btn, mList.firstChild);
            }
        }

        async function mQuickAddCustomer() {
            const name = document.getElementById('m-new-cname').value.trim();
            const phone = document.getElementById('m-new-cphone').value.trim();
            const type = document.getElementById('m-new-ctype').value;
            if (!name) { toastr.error('Customer name required.'); return; }

            const saveCustomerOffline = async () => {
                if (!window.JTDriverOffline) { toastr.error('Offline storage unavailable.'); return; }
                const tempId = 'tmp-' + Date.now();
                await window.JTDriverOffline.enqueue('customer', { temp_id: tempId, name, phone, type }, { name, phone });
                appendOfflineCustomerOption(tempId, name, phone, type);
                $('#customer_id').val(tempId).trigger('change');
                mSelectCustomer(tempId, name, phone, '', 0);
                document.getElementById('m-new-cname').value = '';
                document.getElementById('m-new-cphone').value = '';
                document.getElementById('m-qa-cust').classList.add('hidden');
                toastr.success('✓ Customer offline save ho gaya (Net ON hotay hi sync hoga).');
            };

            if (!navigator.onLine) {
                await saveCustomerOffline();
                return;
            }

            $.ajax({
                url: "{{ route('customers.quickStore') }}",
                type: 'POST',
                data: { _token: "{{ csrf_token() }}", name, phone, type },
                success: function(res) {
                    if (res.success && res.customer) {
                        const c = res.customer;
                        const opt = new Option(`${c.name}${c.phone ? ' — ' + c.phone : ''}`, c.id, true, true);
                        $(opt).attr('data-phone', c.phone || '').attr('data-email', '').attr('data-due', 0);
                        $('#customer_id').append(opt).trigger('change');
                        mSelectCustomer(c.id, c.name, c.phone || '', '', 0);
                        document.getElementById('m-new-cname').value = '';
                        document.getElementById('m-new-cphone').value = '';
                        document.getElementById('m-qa-cust').classList.add('hidden');
                        toastr.success('Customer added!');
                    }
                },
                error: function() { saveCustomerOffline(); }
            });
        }
        function mOpenItemPicker() {
            mRenderItemPicker(document.getElementById('m-item-search')?.value || '');
            mOpenSheet('m-item-sheet');
            setTimeout(() => document.getElementById('m-item-search')?.focus(), 120);
        }
        function mRenderItemPicker(q) {
            const container = document.getElementById('m-item-picker-list');
            if (!container) return;
            const term = (q || '').trim().toLowerCase();
            const rows = productsData.filter(p => !term || (p.name || '').toLowerCase().includes(term) || (p.sku || '').toLowerCase().includes(term));
            if (rows.length === 0) {
                container.innerHTML = `<div class="py-6 text-center text-xs font-bold text-slate-400">No stock items match</div>`;
                return;
            }
            container.innerHTML = rows.map(p => {
                const avail = parseFloat(p.available_stock || 0);
                return `<div class="py-2.5 px-1 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-extrabold text-[#0A2540] truncate">${esc(p.name)}</div>
                        <div class="text-[11px] font-semibold text-slate-500">Rate: Rs. ${fmt(p.retail_price)} / ${esc(p.unit)} · Stock: <strong style="color:${avail > 0 ? '#00A651' : '#E11D2E'}">${avail}</strong></div>
                    </div>
                    <button type="button" onclick="if(addProductToCart(${p.id}, 1)) { toastr.success('Added'); }"
                            ${avail <= 0 ? 'disabled' : ''}
                            class="px-3 py-1.5 rounded-lg text-xs font-black shrink-0 ${avail > 0 ? 'bg-[#0A2540] text-white' : 'bg-slate-200 text-slate-400'}">
                        + Add
                    </button>
                </div>`;
            }).join('');
        }
        function mRenderCartCards(totalQty) {
            const section = document.getElementById('m-billed-section');
            const listEl  = document.getElementById('m-cart-list');
            const cntEl   = document.getElementById('m-billed-count');
            const qtyEl   = document.getElementById('m-qty-txt');
            const addLbl  = document.getElementById('m-add-items-lbl');
            if (!section || !listEl) return;
            if (cart.length === 0) {
                section.style.display = 'none';
                if (addLbl) addLbl.innerHTML = 'Add Items <span class="font-normal text-slate-400">({{ count($productsData) }} on vehicle)</span>';
                return;
            }
            section.style.display = 'block';
            if (cntEl) cntEl.textContent = cart.length + (cart.length === 1 ? ' item' : ' items');
            if (qtyEl) qtyEl.textContent = (Math.round((totalQty || 0) * 100) / 100);
            if (addLbl) addLbl.textContent = 'Add More Items';

            listEl.innerHTML = cart.map((item, idx) => `
                <div class="m-item-card space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-black text-[#0A2540]">#${idx + 1}</span>
                            <span class="text-sm font-black text-[#0A2540] truncate">${esc(item.name)}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-sm font-black text-[#0A2540] tabular-nums">Rs. ${fmt(item.total)}</span>
                            <button type="button" onclick="removeItem(${idx})" class="w-6 h-6 rounded-full bg-red-50 text-[#E11D2E] text-xs font-black">×</button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Item Subtotal</span>
                        <span class="font-bold text-[#0A2540] tabular-nums">${item.quantity} × ${fmt(item.price)} = Rs. ${fmt(item.total)}</span>
                    </div>
                    <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                        <span class="text-[11px] font-bold text-slate-400">${esc(item.unit || '')} · Left: ${item.available}</span>
                        <div class="stepper">
                            <button type="button" onclick="updateQty(${idx}, -1)" class="qty-btn minus">&minus;</button>
                            <input type="number" step="any" min="0" class="qty-input" value="${item.quantity}"
                                   onchange="updateQtyManual(${idx}, this.value)">
                            <button type="button" onclick="updateQty(${idx}, 1)" class="qty-btn plus">+</button>
                        </div>
                    </div>
                </div>
            `).join('');
        }
        function applySnapshotToPos(snapProducts, snapCustomers) {
            if (Array.isArray(snapProducts) && snapProducts.length > 0) {
                snapProducts.forEach(sp => {
                    const target = productsData.find(p => Number(p.id) === Number(sp.id));
                    if (target) {
                        target.available_stock = sp.available_stock;
                        target.retail_price = sp.retail_price;
                    } else {
                        productsData.push({ ...sp });
                    }
                });
                const addLbl = document.getElementById('m-add-items-lbl');
                if (addLbl && cart.length === 0) {
                    addLbl.innerHTML = `Add Items <span class="font-normal text-slate-400">(${productsData.length} on vehicle)</span>`;
                }
                if (typeof renderQuickCatalog === 'function') renderQuickCatalog();
            }
            if (Array.isArray(snapCustomers)) {
                snapCustomers.forEach(sc => {
                    if (sc.temp_id) {
                        appendOfflineCustomerOption(sc.temp_id, sc.name, sc.phone, sc.type);
                    } else if (sc.id && !$('#customer_id option[value="' + sc.id + '"]').length) {
                        const opt = new Option(`${sc.name}${sc.phone ? ' — ' + sc.phone : ''}`, sc.id, false, false);
                        $(opt).attr('data-phone', sc.phone || '').attr('data-email', sc.email || '').attr('data-due', sc.due || 0);
                        $('#customer_id').append(opt);
                    }
                });
            }
        }

        $(async function() {
            // Hydrate offline stock (including newly assigned stock from last online sync) & offline customers
            if (window.JTDriverOffline) {
                try {
                    const snap = await window.JTDriverOffline.getSnapshot();
                    const pending = await window.JTDriverOffline.getPending();
                    if (!navigator.onLine && snap) {
                        applySnapshotToPos(snap.products, snap.customers);
                    } else if (pending.length > 0) {
                        pending.forEach(op => {
                            if (op.kind === 'sale' && Array.isArray(op.payload?.items)) {
                                op.payload.items.forEach(it => {
                                    const target = productsData.find(p => Number(p.id) === Number(it.product_id));
                                    if (target) target.available_stock = Math.max(0, (parseFloat(target.available_stock) || 0) - (parseFloat(it.quantity) || 0));
                                });
                            }
                        });
                    }
                    pending.filter(op => op.kind === 'customer' && op.payload?.temp_id).forEach(op => {
                        appendOfflineCustomerOption(op.payload.temp_id, op.payload.name, op.payload.phone, op.payload.type);
                    });
                    if (typeof renderQuickCatalog === 'function') renderQuickCatalog();

                    window.addEventListener('jt-bootstrap-updated', (e) => {
                        if (e.detail) applySnapshotToPos(e.detail.products, e.detail.customers);
                    });
                } catch (_) {}
            }

            const preCid = new URLSearchParams(window.location.search).get('customer_id');
            if (preCid) {
                const opt = $('#customer_id option[value="' + preCid + '"]');
                if (opt.length) {
                    mSelectCustomer(preCid, opt.text().split(' — ')[0].trim(), opt.data('phone') || '', opt.data('email') || '', opt.data('due') || 0);
                }
            }
            $('#customer_id').on('change', function() {
                const sel = $(this).find(':selected');
                const val = $(this).val();
                const mPhone = document.getElementById('m-customer-phone');
                const mLabel = document.getElementById('m-customer-label');
                const mBal   = document.getElementById('m-party-bal');
                if (mPhone) mPhone.value = sel.data('phone') || '';
                if (mLabel) mLabel.textContent = val ? sel.text().split(' — ')[0].trim() : 'Walk-in Customer';
                if (mBal)   mBal.textContent = 'Rs. ' + fmt(sel.data('due') || 0);
            });
        });
    </script>
</body>
</html>