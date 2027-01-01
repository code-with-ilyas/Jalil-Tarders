<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@php $posBrand = \App\Models\SiteSetting::brandContext(); @endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $posMainOfflineEnabled = auth()->check() && !auth()->user()->isSuperAdmin() && auth()->user()->tenant
            && \App\Models\SiteSetting::isMainOfflineEnabled()
            && auth()->user()->tenant->offlineEnabled();
    @endphp
    @if($posMainOfflineEnabled)
        {{-- Main Offline client shell ke liye flag + endpoints (POS page standalone hai, layout flag yahan alag se) --}}
        <meta name="main-offline-enabled" content="1">
        <meta name="main-offline-bootstrap-url" content="{{ route('offline.bootstrap') }}">
        <meta name="main-offline-sync-url" content="{{ route('offline.sync') }}">
        <meta name="main-offline-tenant-id" content="{{ auth()->user()->tenant_id }}">
        <meta name="main-offline-user-id" content="{{ auth()->id() }}">
    @endif

    <title>New Sale (POS) - {{ $posBrand['full_name'] }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ route('favicon.circle') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="{{ asset('js/thermal-printer.js') }}?v=1"></script>

    <style>
        :root {
            --navy: #0A2540;
            --navy-mid: #123A62;
            --red: #E11D2E;
            --red-dark: #B80A1A;
            --green: #00A651;
            --green-dark: #007A3D;
            --black: #0A2540;
            --black-2: #123A62;
            --field: #F1F5F9;
            --line: #E2E8F0;
            --shadow-lg: 0 10px 30px -8px rgba(10, 37, 64, .14), 0 2px 6px rgba(10, 37, 64, .05);
        }

        body,
        html {
            height: 100%;
            margin: 0;
            overflow: hidden;
            font-family: 'Figtree', sans-serif;
            font-weight: 600;
            -webkit-font-smoothing: antialiased;
            color: #0A2540;
        }

        body {
            background: radial-gradient(1200px 500px at 85% -10%, rgba(10, 37, 64, .06), transparent 60%), linear-gradient(180deg, #F8FAFC 0%, #F1F5F9 100%);
        }

        /* ================= SUCCESS TOAST ================= */
        @keyframes slideInRight {
            from {
                transform: translateX(120%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(120%);
                opacity: 0;
            }
        }

        .success-toast {
            animation: slideInRight 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .success-toast.hide {
            animation: slideOutRight 0.3s ease-in forwards;
        }

        /* ================= TOP BAR ================= */
        .topbar {
            position: relative;
            background: rgba(255, 255, 255, .96);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--line);
            box-shadow: 0 4px 16px -6px rgba(10, 37, 64, .10);
        }

        .topbar::before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--navy) 0%, var(--red) 55%, var(--green) 100%);
        }

        .back-btn {
            height: 42px;
            padding: 0 16px;
            border-radius: 12px;
            background: #fff;
            border: 1px solid var(--line);
            color: var(--navy);
            font-size: 13px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all .15s;
            box-shadow: 0 1px 2px rgba(10, 37, 64, .05);
        }

        .back-btn:hover {
            background: var(--navy);
            border-color: var(--navy);
            color: #fff;
            transform: translateX(-2px);
        }

        .search-wrap {
            position: relative;
        }

        /* Customer top bar mein — Barcode aur Products ke darmiyan */
        .top-customer-wrap { min-width: 0; }
        .top-customer-wrap .select2-container { width: 100% !important; }

        .search-wrap>svg {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: #64748b;
            pointer-events: none;
            z-index: 2;
        }

        .search-input {
            width: 100%;
            height: 42px;
            padding: 0 56px 0 42px;
            border-radius: 12px;
            border: 2px solid var(--line);
            background: var(--field);
            font: inherit;
            font-size: 14px;
            font-weight: 800;
            color: var(--navy);
            outline: none;
            transition: all .18s;
        }

        .search-input::placeholder {
            color: #94a3b8;
            font-weight: 600;
        }

        .search-input:focus {
            background: #fff;
            border-color: var(--red);
            box-shadow: 0 0 0 4px rgba(225, 29, 46, .12);
        }

        .kbd {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 6px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-bottom-width: 2px;
            color: var(--navy);
            font-size: 10px;
            font-weight: 800;
            line-height: 1.4;
        }

        .search-wrap .kbd {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
        }

        /* ================= MIC BUTTON ================= */
        .mic-btn, .voice-hold-btn {
            touch-action: none;
            -webkit-user-select: none;
            user-select: none;
            -webkit-touch-callout: none;
            -webkit-tap-highlight-color: transparent;
        }
        .mic-btn {
            height: 42px;
            padding: 0 16px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--red), var(--red-dark));
            color: #fff;
            font-size: 13px;
            font-weight: 900;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            transition: all .15s;
            box-shadow: 0 6px 14px -4px rgba(225, 29, 46, .45);
        }

        .mic-btn:hover {
            background: linear-gradient(135deg, var(--red-dark), #8F0612);
            transform: translateY(-1px);
        }

        .mic-btn.recording, .voice-hold-btn.recording {
            background: #0A2540 !important;
            color: #ffffff !important;
            animation: pulse 1.2s infinite;
            box-shadow: 0 4px 15px rgba(10, 37, 64, .5);
        }
        #voice-live-bar {
            position: fixed;
            top: 72px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 10050;
            display: none;
            width: min(92vw, 420px);
            background: #0A2540;
            color: #fff;
            border: 2px solid #E11D2E;
            border-radius: 16px;
            padding: 10px 14px;
            box-shadow: 0 16px 35px rgba(10, 37, 64, 0.45);
        }
        #voice-live-bar.show { display: block; }

        @keyframes pulse {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.03);
            }

            100% {
                transform: scale(1);
            }
        }

        /* ================= CART CARD ================= */
        .cart-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--line);
            overflow: hidden;
        }

        .cart-scroll::-webkit-scrollbar {
            width: 8px;
        }

        .cart-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .cart-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 8px;
            border: 2px solid #fff;
        }

        .cart-scroll::-webkit-scrollbar-thumb:hover {
            background: var(--navy);
        }

        .order-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            border-bottom: 1px solid var(--line);
            background: linear-gradient(180deg, #fff, #F8FAFC);
            flex-shrink: 0;
        }

        .order-title {
            font-size: 15px;
            font-weight: 900;
            color: var(--navy);
        }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 900;
            background: var(--navy);
            color: #fff;
            font-variant-numeric: tabular-nums;
        }

        .pill.soft {
            background: var(--field);
            color: var(--navy);
            border: 1px solid var(--line);
        }

        .last-added {
            display: none;
            align-items: center;
            gap: 8px;
            min-width: 0;
            padding: 4px 12px 4px 8px;
            border-radius: 99px;
            background: rgba(0, 166, 81, .10);
            border: 1px solid rgba(0, 166, 81, .35);
            color: var(--green-dark);
            font-size: 12px;
            font-weight: 800;
            animation: popIn .25s ease-out;
        }

        .last-added.show {
            display: inline-flex;
        }

        .last-added .dot {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: var(--green);
            color: #fff;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .last-added .txt {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 320px;
        }

        @keyframes popIn {
            from {
                opacity: 0;
                transform: scale(.92);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        .clock-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 32px;
            padding: 0 12px;
            border-radius: 10px;
            background: var(--navy);
            border: 1px solid var(--navy-mid);
            flex-shrink: 0;
        }

        .clock-time {
            color: #ffffff;
            font-family: ui-monospace, Menlo, monospace;
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .08em;
            font-variant-numeric: tabular-nums;
        }

        .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #00E07A;
            box-shadow: 0 0 8px #00E07A;
            animation: pulse 1.6s infinite;
        }

        .ghost-btn {
            height: 32px;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--navy);
            font: inherit;
            font-size: 12px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all .15s;
        }

        .ghost-btn:hover {
            background: #fef2f2;
            border-color: var(--red);
            color: var(--red);
        }

        .ghost-btn.icon {
            width: 32px;
            padding: 0;
            justify-content: center;
        }

        .ghost-btn.icon:hover {
            background: var(--navy);
            border-color: var(--navy);
            color: #fff;
        }

        /* ---------- Compact cart table ---------- */
        .cart-table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }

        .cart-table thead th {
            background: linear-gradient(135deg, var(--navy), var(--navy-mid));
            color: #ffffff;
            padding: 10px 12px;
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .1em;
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 2px solid var(--red);
        }

        .cart-table thead th:first-child {
            padding-left: 16px;
        }

        .cart-table thead th:last-child {
            padding-right: 16px;
        }

        .cart-row td {
            padding: 7px 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .cart-row td:first-child {
            padding-left: 16px;
        }

        .cart-row td:last-child {
            padding-right: 16px;
        }

        .cart-row {
            transition: background .15s;
        }

        .cart-row:hover {
            background: #f8fafc;
        }

        .cart-row.flash {
            animation: rowFlash 1s ease-out;
        }

        @keyframes rowFlash {
            0% {
                background: rgba(0, 166, 81, .18);
            }

            100% {
                background: transparent;
            }
        }

        .idx {
            width: 22px;
            height: 22px;
            border-radius: 6px;
            background: var(--field);
            color: var(--navy);
            font-size: 10px;
            font-weight: 900;
            display: inline-grid;
            place-items: center;
            border: 1px solid var(--line);
        }

        .avatar {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            color: #ffffff;
            font-size: 12px;
            font-weight: 900;
            background: linear-gradient(135deg, var(--navy), var(--navy-mid));
            text-transform: uppercase;
        }

        .sku-chip {
            font-family: ui-monospace, Menlo, monospace;
            font-size: 10px;
            font-weight: 700;
            color: var(--navy);
            background: var(--field);
            padding: 2px 6px;
            border-radius: 6px;
            border: 1px solid var(--line);
        }

        .stock-badge {
            font-size: 9px;
            padding: 1px 7px;
            border-radius: 99px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .stock-badge::before {
            content: "";
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: currentColor;
        }

        .stock-ok {
            background: rgba(0, 166, 81, .12);
            color: var(--green-dark);
            border: 1px solid rgba(0, 166, 81, .3);
        }

        .stock-low {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .stock-zero {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .stepper {
            display: inline-flex;
            align-items: center;
            gap: 1px;
            padding: 2px;
            background: var(--field);
            border-radius: 99px;
            border: 1px solid var(--line);
        }

        .qty-btn {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #fff;
            color: var(--navy);
            font-weight: 900;
            font-size: 14px;
            line-height: 1;
            border: 0;
            box-shadow: 0 1px 3px rgba(10, 37, 64, .12);
            transition: all .15s;
        }

        .qty-btn.minus:hover {
            background: var(--red);
            color: #fff;
        }

        .qty-btn.plus:hover {
            background: var(--green);
            color: #fff;
        }

        .qty-btn:active {
            transform: scale(.88);
        }

        /* Cart quantity — normal compact size, value saaf center mein.
           Popup wali quantity ka class alag hai (.qty-popup-input),
           warna popup ki bari style cart par lag jati thi. */
        .qty-input {
            width: 56px;
            flex: 0 0 56px;
            height: 26px;
            padding: 0 2px;
            text-align: center;
            font-weight: 900;
            font-size: 14px;
            line-height: 26px;
            border: 2px solid transparent;
            border-radius: 99px;
            background: transparent;
            color: var(--navy);
            outline: none;
            transition: all .15s;
        }

        .qty-input:focus {
            background: #fff;
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(10, 37, 64, .14);
        }

        .qty-input::-webkit-outer-spin-button,
        .qty-input::-webkit-inner-spin-button,
        #paid_amount::-webkit-outer-spin-button,
        #paid_amount::-webkit-inner-spin-button,
        #discount::-webkit-outer-spin-button,
        #discount::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .qty-input[type=number],
        #paid_amount[type=number],
        #discount[type=number] {
            -moz-appearance: textfield;
        }

        .line-total {
            font-size: 13px;
            font-weight: 900;
            color: var(--navy);
        }

        .del-btn {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: transparent;
            color: #94a3b8;
            display: inline-grid;
            place-items: center;
            transition: all .15s;
            border: 0;
        }

        .del-btn:hover {
            background: #fee2e2;
            color: var(--red);
        }

        .empty-box {
            padding: 56px 20px;
            text-align: center;
        }

        .empty-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 14px;
            border-radius: 24px;
            display: grid;
            place-items: center;
            font-size: 38px;
            background: linear-gradient(135deg, #F8FAFC, #E2E8F0);
            box-shadow: inset 0 0 0 1px var(--line), 0 10px 24px -10px rgba(10, 37, 64, .16);
        }

        /* ================= FORM FIELDS ================= */
        .f-label {
            display: block;
            font-size: 9px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: var(--navy);
            margin-bottom: 4px;
        }

        .f-input {
            width: 100%;
            height: 36px;
            padding: 0 12px;
            border-radius: 10px;
            border: 2px solid var(--line);
            background: var(--field);
            font: inherit;
            font-size: 13px;
            font-weight: 800;
            color: var(--navy);
            outline: none;
            transition: all .18s;
        }

        .f-input:focus {
            background: #fff;
            border-color: var(--navy);
            box-shadow: 0 0 0 4px rgba(10, 37, 64, .10);
        }

        .plus-btn {
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--red), var(--red-dark));
            color: #ffffff;
            font-size: 20px;
            font-weight: 900;
            line-height: 1;
            border: 0;
            box-shadow: 0 6px 14px -4px rgba(225, 29, 46, .5);
            transition: all .15s;
        }

        .plus-btn:hover {
            transform: translateY(-1px) rotate(90deg);
            box-shadow: 0 10px 18px -4px rgba(225, 29, 46, .6);
        }

        .qa-panel {
            background: var(--field);
            border: 1px dashed var(--navy);
            border-radius: 12px;
            padding: 10px;
            margin-top: 8px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            position: relative;
            animation: slideDown .2s ease-out;
        }

        .qa-panel.hidden {
            display: none;
        }

        .qa-panel .f-input {
            width: 100%;
            height: 34px;
            font-size: 12px;
            color: #111827;
            background: #fff;
            border-color: var(--line);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-6px);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        /* Select2 */
        .select2-container--default .select2-selection--single {
            height: 36px !important;
            border-radius: 10px !important;
            border: 2px solid var(--line) !important;
            background-color: var(--field) !important;
            transition: all .18s;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 32px !important;
            right: 6px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow b {
            border-color: var(--navy) transparent transparent transparent !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 32px !important;
            font-size: 13px !important;
            font-weight: 800 !important;
            color: var(--navy) !important;
            padding-left: 12px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #94a3b8 !important;
            font-weight: 600;
        }

        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: var(--red) !important;
            background-color: #fff !important;
            box-shadow: 0 0 0 4px rgba(225, 29, 46, .12);
        }

        .select2-dropdown {
            border: 0 !important;
            border-radius: 14px !important;
            box-shadow: 0 20px 40px -10px rgba(10, 37, 64, .28), 0 0 0 1px var(--line);
            overflow: hidden;
            font-family: 'Figtree', sans-serif;
            margin-top: 6px;
        }

        .select2-search--dropdown {
            padding: 10px !important;
            background: var(--field);
        }

        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 2px solid var(--line) !important;
            border-radius: 10px;
            padding: 8px 12px;
            outline: none;
            font-weight: 700;
            font-family: inherit;
        }

        .select2-container--default .select2-search--dropdown .select2-search__field:focus {
            border-color: var(--navy) !important;
        }

        .select2-results__option {
            font-size: 13px;
            font-weight: 700;
            padding: 10px 14px !important;
        }

        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
            background: var(--navy) !important;
            color: #fff !important;
        }

        .select2-container--default .select2-results__option--selected {
            background: rgba(10, 37, 64, .08) !important;
            color: var(--navy);
        }

        /* ================= TOTALS BOXES ================= */
        .totals-box {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            padding: 0 14px;
            border-radius: 14px;
            min-width: 0;
            color: #fff;
            box-shadow: 0 8px 16px -8px rgba(0, 0, 0, .35), inset 0 1px 0 rgba(255, 255, 255, .25);
            border: 1px solid rgba(255, 255, 255, .12);
        }

        .totals-box::after {
            content: "";
            position: absolute;
            right: -26px;
            top: -26px;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .12);
            pointer-events: none;
        }

        .totals-box .t-icon {
            position: absolute;
            right: 10px;
            top: 8px;
            width: 20px;
            height: 20px;
            opacity: .55;
            z-index: 1;
        }

        .totals-label {
            font-size: 9px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .1em;
            opacity: .85;
            position: relative;
            z-index: 1;
        }

        .totals-value {
            font-size: 20px;
            font-weight: 900;
            color: #fff;
            font-variant-numeric: tabular-nums;
            line-height: 1.1;
            margin-top: 2px;
            position: relative;
            z-index: 1;
            letter-spacing: -.01em;
            white-space: nowrap;
        }

        .paid-input {
            width: 100%;
            background: transparent;
            border: none;
            color: #fff;
            font: inherit;
            font-size: 20px;
            font-weight: 900;
            font-variant-numeric: tabular-nums;
            outline: none;
            padding: 0;
            margin-top: 2px;
            line-height: 1.1;
            position: relative;
            z-index: 1;
        }

        .paid-input::placeholder {
            color: rgba(255, 255, 255, .5);
        }

        .totals-box:focus-within {
            box-shadow: 0 0 0 3px rgba(255, 255, 255, .7), 0 10px 20px -8px rgba(0, 0, 0, .35);
        }

        /* ================= QUICK PAY + ACTIONS ================= */
        .quick-pay {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 0 8px;
            height: 42px;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid var(--line);
            flex-shrink: 0;
        }

        .quick-pay .qp-label {
            font-size: 9px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: var(--navy);
            margin-right: 2px;
            line-height: 1.1;
        }

        .chip {
            flex: 1;
            height: 28px;
            padding: 0 8px;
            border-radius: 99px;
            border: 1px solid var(--line);
            background: var(--field);
            color: var(--navy);
            font: inherit;
            font-size: 11px;
            font-weight: 900;
            cursor: pointer;
            transition: all .15s;
            font-variant-numeric: tabular-nums;
        }

        .chip:hover {
            background: var(--navy);
            border-color: var(--navy);
            color: #fff;
            transform: translateY(-1px);
        }

        .chip.exact {
            background: rgba(0, 166, 81, .12);
            border-color: var(--green);
            color: var(--green-dark);
        }

        .chip.exact:hover {
            background: var(--green);
            border-color: var(--green);
            color: #fff;
        }

        .chip.credit:hover {
            background: var(--red);
            border-color: var(--red);
            color: #fff;
        }

        .chip:active {
            transform: scale(.94);
        }

        .action-btn {
            height: 42px;
            border-radius: 12px;
            font: inherit;
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .04em;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 0;
            cursor: pointer;
            transition: all .18s;
            outline: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .action-btn:active {
            transform: scale(.97);
        }

        .action-btn:disabled {
            opacity: .5;
            cursor: not-allowed;
            transform: none;
        }

        .action-btn.blue {
            background: linear-gradient(135deg, var(--navy), var(--navy-mid));
            box-shadow: 0 10px 20px -8px rgba(10, 37, 64, .55), inset 0 1px 0 rgba(255, 255, 255, .25);
        }

        .action-btn.blue:hover {
            box-shadow: 0 14px 24px -8px rgba(10, 37, 64, .65), inset 0 1px 0 rgba(255, 255, 255, .25);
        }

        .action-btn.green {
            background: linear-gradient(135deg, var(--green), var(--green-dark));
            box-shadow: 0 10px 20px -8px rgba(0, 166, 81, .55), inset 0 1px 0 rgba(255, 255, 255, .3);
        }

        .action-btn.green:hover {
            box-shadow: 0 14px 24px -8px rgba(0, 166, 81, .65), inset 0 1px 0 rgba(255, 255, 255, .3);
        }

        .action-btn.red {
            background: linear-gradient(135deg, var(--red), var(--red-dark));
            box-shadow: 0 10px 20px -8px rgba(225, 29, 46, .55), inset 0 1px 0 rgba(255, 255, 255, .3);
        }

        .action-btn.red:hover {
            box-shadow: 0 14px 24px -8px rgba(225, 29, 46, .65), inset 0 1px 0 rgba(255, 255, 255, .3);
        }

        .totals-box.total-bill {
            background: linear-gradient(135deg, var(--navy), var(--navy-mid));
        }

        .totals-box.paid-box {
            background: linear-gradient(135deg, var(--green), var(--green-dark));
        }

        .totals-box.balance-box {
            background: linear-gradient(135deg, var(--red), var(--red-dark));
        }

        .action-btn .key {
            font-size: 10px;
            font-weight: 900;
            padding: 2px 7px;
            border-radius: 6px;
            background: rgba(0, 0, 0, .25);
            color: rgba(255, 255, 255, .85);
            letter-spacing: 0;
        }

        /* ================= MODALS ================= */
        .modal-back {
            position: fixed;
            inset: 0;
            background: rgba(15, 15, 15, .7);
            backdrop-filter: blur(3px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .modal-back.open {
            display: flex;
        }

        .modal {
            width: 420px;
            max-width: calc(100vw - 32px);
            background: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, .5);
            animation: popIn .2s ease-out;
        }

        .modal-head {
            background: linear-gradient(135deg, var(--navy), var(--navy-mid));
            color: #ffffff;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 900;
            font-size: 15px;
            border-bottom: 2px solid var(--red);
        }

        .modal-body {
            padding: 8px 20px 18px;
        }

        /* Quantity popup — Picture 2 */
        .qty-modal { width: 640px; border: 3px solid #00A651; border-radius: 24px; padding: 28px 34px 22px; text-align: center; }
        .qty-modal h2 { color: var(--navy); font-size: 32px; font-weight: 900; margin: 0; }
        .qty-product-name { color: #00A651; font-size: 24px; font-weight: 900; margin-top: 6px; }
        .qty-product-info { color: #64748b; font-size: 14px; font-weight: 700; margin-top: 2px; }
        .qty-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin: 22px 0 20px; }
        .qty-num { height: 64px; border-radius: 14px; border: 2px solid #dbe4ef; background: #eef3f8; color: var(--navy); font-size: 26px; font-weight: 900; cursor: pointer; transition: all .12s; }
        .qty-num:hover, .qty-num.selected { background: #00A651; border-color: #00A651; color: #fff; }
        .qty-custom-label { text-align: left; color: #64748b; font-size: 14px; font-weight: 800; margin-bottom: 8px; }
        .qty-custom-row { display: flex; gap: 14px; }
        .qty-popup-input { flex: 1; min-width: 0; height: 58px; border: 3px solid #00A651; border-radius: 12px; padding: 0 16px; font-size: 24px; font-weight: 900; color: var(--navy); outline: none; }
        .qty-add-btn { height: 58px; padding: 0 26px; border: 0; border-radius: 12px; background: var(--navy); color: #fff; font-size: 18px; font-weight: 900; cursor: pointer; white-space: nowrap; }
        .qty-cancel-btn { margin-top: 14px; background: none; border: 0; color: #E11D2E; font-size: 14px; font-weight: 900; cursor: pointer; }
        .qty-hint { color: #64748b; font-size: 13px; font-weight: 600; margin-top: 10px; }
        @media (max-width: 640px) {
            .qty-modal { padding: 20px 16px 16px; }
            .qty-modal h2 { font-size: 24px; }
            .qty-product-name { font-size: 19px; }
            .qty-grid { gap: 8px; }
            .qty-num { height: 50px; font-size: 20px; }
            .qty-custom-row { flex-direction: column; }
            .qty-add-btn { width: 100%; }
        }

        .sc-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--line);
            font-size: 13px;
            font-weight: 700;
            color: #374151;
        }

        .sc-row:last-child {
            border-bottom: 0;
        }

        .voice-modal-head {
            background: linear-gradient(135deg, var(--navy), var(--navy-mid));
            color: #fff;
            text-align: center;
            font-size: 18px;
            padding: 20px;
            display: block;
            border-bottom: 2px solid var(--red);
        }

        .voice-modal-body {
            padding: 24px;
            text-align: center;
        }

        .voice-product-item {
            display: flex;
            justify-content: space-between;
            background: var(--field);
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 10px;
            font-weight: 900;
            font-size: 16px;
            color: var(--navy);
            border: 1px solid var(--line);
        }

        .voice-product-item .qty-badge {
            color: var(--green-dark);
            background: rgba(0, 166, 81, .14);
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 14px;
        }

        .voice-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .voice-btn {
            flex: 1;
            height: 50px;
            border-radius: 12px;
            border: none;
            font-size: 15px;
            font-weight: 900;
            cursor: pointer;
            transition: all .15s;
        }

        .voice-btn.yes {
            background: linear-gradient(135deg, var(--green), var(--green-dark));
            color: #fff;
        }

        .voice-btn.yes:hover {
            background: linear-gradient(135deg, var(--green-dark), #005c2d);
            transform: translateY(-2px);
        }

        .voice-btn.no {
            background: var(--red);
            color: #fff;
        }

        .voice-btn.no:hover {
            background: var(--red-dark);
            transform: translateY(-2px);
        }

        #toast-container>div {
            border-radius: 12px;
            opacity: 1;
            font-family: 'Figtree', sans-serif;
            font-weight: 700;
            box-shadow: 0 14px 28px -8px rgba(0, 0, 0, .3);
        }

        /* ================= POS LAYOUT (CART LEFT / PANEL RIGHT) ================= */
        .pos-main {
            flex: 1;
            display: flex;
            gap: 12px;
            padding: 12px;
            min-height: 0;
        }

        .cart-col {
            flex: 1;
            min-width: 0;
            display: flex;
        }

        .cart-card {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .side-panel {
            width: 380px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            min-height: 0;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            overflow-x: hidden;
            overflow-y: auto;
        }

        /* Upper part: customer + sale details */
        .side-scroll {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            padding: 4px 14px 6px;
        }

        /* Payment sticks to the bottom of the panel */
        .pay-panel {
            margin-top: auto;
        }

        .side-section {
            padding: 10px 0;
            border-bottom: 1px dashed var(--line);
        }

        .side-section:last-child {
            border-bottom: 0;
        }

        .side-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .12em;
            color: var(--navy);
            margin-bottom: 8px;
        }

        .side-title::after {
            content: "";
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, var(--line), transparent);
        }

        .side-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        /* Lower part: PAYMENT — always visible, never scrolls away */
        .pay-panel {
            flex: 0 0 auto;
            padding: 12px 14px 14px;
            background: linear-gradient(180deg, #F8FAFC, #F1F5F9);
            border-top: 2px solid var(--navy);
            display: flex;
            flex-direction: column;
            gap: 8px;
            box-shadow: 0 -8px 20px -12px rgba(10, 37, 64, .16);
        }

        .pay-lines {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 2px 12px;
        }

        .pay-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            min-height: 34px;
            font-size: 12px;
            font-weight: 800;
            color: #6b7280;
        }

        .pay-line+.pay-line {
            border-top: 1px dashed var(--line);
        }

        .pay-line strong {
            font-size: 14px;
            font-weight: 900;
            color: #111827;
            font-variant-numeric: tabular-nums;
        }

        .pay-line .f-input {
            width: 120px;
            height: 28px;
            text-align: right;
            font-size: 13px;
            border-radius: 8px;
            background: var(--field);
        }

        .pay-panel .total-box {
            height: 62px;
        }

        .pay-panel .total-box .totals-value {
            font-size: 26px;
        }

        .pay-two {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .pay-two .totals-box {
            height: 54px;
        }

        .pay-panel .quick-pay {
            width: 100%;
        }

        .pay-panel .action-btn {
            width: 100%;
        }

        .pay-panel .action-btn.main {
            height: 50px;
            font-size: 14px;
        }

        .pay-panel .action-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        /* Short screens: tighten more so payment still fits */
        @media (max-height: 780px) {
            .side-section {
                padding: 6px 0;
            }

            .side-title {
                margin-bottom: 5px;
            }

            .pay-panel {
                padding: 8px 12px 10px;
                gap: 6px;
            }

            .pay-line {
                min-height: 30px;
            }

            .pay-panel .total-box {
                height: 54px;
            }

            .pay-panel .total-box .totals-value {
                font-size: 22px;
            }

            .pay-two .totals-box {
                height: 48px;
            }

            .quick-pay {
                height: 38px;
            }

            .pay-panel .action-btn.main {
                height: 44px;
            }

            .action-btn {
                height: 38px;
            }
        }

        @media (max-width: 1280px) {
            .side-panel {
                width: 340px;
            }
        }

        /* ================= MOBILE ================= */
        @media (max-width: 1024px) {
            .quick-pay .qp-label {
                display: none;
            }

            .last-added .txt {
                max-width: 160px;
            }
        }

        @media (max-width: 900px) {

            body,
            html {
                overflow: auto;
            }

            #sale-form {
                height: auto !important;
                min-height: 100%;
            }

            .pos-main {
                flex-direction: column;
                overflow: visible;
            }

            .cart-col {
                min-height: 55vh;
            }

            .side-panel {
                width: 100%;
            }

            .side-scroll {
                overflow: visible;
            }

            .clock-chip {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .topbar {
                flex-wrap: wrap;
                padding: 10px;
                gap: 8px;
            }

            .topbar .back-btn {
                flex: 1;
                justify-content: center;
                font-size: 11px;
                padding: 0 8px;
            }

            .topbar .search-wrap {
                width: 100%;
                flex: none;
            }

            .topbar .mic-btn {
                width: 100%;
                justify-content: center;
            }

            .cart-table,
            .cart-table tbody {
                display: block;
                width: 100%;
            }

            .cart-table thead {
                display: none;
            }

            .cart-row {
                display: flex;
                flex-direction: column;
                border-bottom: 2px solid var(--line);
                padding: 10px;
                background: #fff;
                width: 100%;
            }

            .cart-row td {
                padding: 4px 0 !important;
                border: none;
                display: flex;
                justify-content: space-between;
                align-items: center;
                width: 100%;
            }

            .cart-row td:before {
                content: attr(data-label);
                font-size: 11px;
                font-weight: bold;
                color: var(--navy);
                margin-right: 10px;
            }

            .pay-panel .quick-pay {
                overflow-x: auto;
            }

            .last-added .txt {
                max-width: 140px;
            }
        }

        /* ================= MOBILE SALE SCREEN (MATCHING SCREENSHOTS 2,3,4,6 WITH SYSTEM COLORS) ================= */
        .m-pos-only { display: none; }
        @media (max-width: 900px) {
            body, html { height: auto !important; overflow-y: auto !important; overflow-x: hidden !important; background: #F1F5F9 !important; }
            .topbar, .pos-main { display: none !important; }
            .m-pos-only { display: flex; flex-direction: column; min-height: 100vh; padding-bottom: 76px; }
        }
        .m-topbar {
            position: sticky; top: 0; z-index: 30; background: #ffffff;
            border-top: 3px solid var(--red); border-bottom: 1px solid var(--line);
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
        .m-toggle-btn.active-cash { background: var(--green); color: #ffffff; box-shadow: 0 2px 6px rgba(0, 166, 81, .35); }
        .m-toggle-btn.active-credit { background: var(--red); color: #ffffff; box-shadow: 0 2px 6px rgba(225, 29, 46, .35); }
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
        .m-float-box:focus-within, .m-float-box.is-primary { border-color: var(--navy); }
        .m-float-lbl {
            position: absolute; top: -9px; left: 12px; background: #ffffff; padding: 0 5px;
            font-size: 11px; font-weight: 800; color: var(--navy);
        }
        .m-add-items-btn {
            width: 100%; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px;
            padding: 12px 14px; display: flex; align-items: center; justify-content: center; gap: 8px;
            font-size: 14px; font-weight: 800; color: var(--navy); cursor: pointer;
        }
        .m-billed-bar {
            background: var(--navy); color: #ffffff; border-radius: 8px; padding: 8px 12px;
            display: flex; align-items: center; justify-content: space-between; font-size: 13px; font-weight: 800;
            border-bottom: 2px solid var(--red);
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

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- ⭐ SUCCESS TOAST — Shows after save + email sent               --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    @if(session('success'))
    <div id="success-toast" class="success-toast fixed top-4 right-4 z-[10000] max-w-md w-[calc(100%-2rem)] sm:w-auto sm:min-w-[380px] bg-white rounded-2xl shadow-2xl border-2 border-[#00A651] overflow-hidden">
        <div class="h-1.5" style="background: linear-gradient(90deg, #0A2540 0%, #00A651 50%, #E11D2E 100%);"></div>
        <div class="p-4 flex items-start gap-3">
            {{-- Icon --}}
            <div class="w-11 h-11 rounded-full bg-[#00A651] flex items-center justify-center shrink-0 shadow-lg shadow-green-200">
                @if(session('email_status') === 'sent')
                {{-- Email sent icon --}}
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                </svg>
                @else
                {{-- Success checkmark --}}
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                </svg>
                @endif
            </div>

            {{-- Content --}}
            <div class="flex-1 min-w-0">
                <div class="font-black text-[#0A2540] text-sm">
                    @if(session('email_status') === 'sent')
                    ✓ Sale Saved & Email Sent!
                    @else
                    ✓ Sale Saved Successfully!
                    @endif
                </div>
                <div class="text-xs text-gray-600 font-semibold mt-1">
                    {{ session('success') }}
                </div>
                @if(session('email_status') === 'sent')
                <div class="text-[10px] text-[#00A651] font-bold mt-1 uppercase tracking-wider">
                    📧 Invoice customer ke email par bhej di gayi hai
                </div>
                @elseif(session('last_sale_id'))
                <div class="text-[10px] text-gray-500 font-bold mt-1 uppercase tracking-wider">
                    ⚠ No email available — customer ka email add karein
                </div>
                @endif
            </div>

            {{-- Close --}}
            <button onclick="closeSuccessToast()" class="text-gray-400 hover:text-[#E11D2E] transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
    </div>

    <script>
        // Auto-hide toast after 5 seconds
        setTimeout(function() {
            closeSuccessToast();
        }, 5000);

        function closeSuccessToast() {
            const toast = document.getElementById('success-toast');
            if (toast && !toast.classList.contains('hide')) {
                toast.classList.add('hide');
                setTimeout(() => toast.remove(), 300);
            }
        }
    </script>
    @endif

    {{-- MAIN FORM --}}
    <form method="POST" action="{{ route('sales.store') }}" id="sale-form" class="h-full flex flex-col">
        @csrf
        <input type="hidden" name="redirect_after" id="redirect_after" value="create">

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- MOBILE APP SALE VIEW (<= 900px ONLY — MATCHES SCREENSHOTS 2,3,4,6) --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="m-pos-only" id="m-pos-shell">
            {{-- 1. Top Bar: Back + Sale + Credit/Cash Pill + Settings --}}
            <div class="m-topbar">
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('sales.index') }}" class="w-8 h-8 rounded-full flex items-center justify-center text-[#0A2540]">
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

            {{-- 2. Invoice No & Date Strip --}}
            <div class="m-inv-strip">
                <div class="m-inv-cell">
                    <div class="text-[11px] font-semibold text-slate-400">Invoice No.</div>
                    <div class="text-sm font-black text-[#0A2540] mt-0.5">{{ $nextInvoicePreview ?? 'INV-AUTO' }}</div>
                </div>
                <div class="m-inv-cell">
                    <div class="text-[11px] font-semibold text-slate-400">Date</div>
                    <div class="text-sm font-black text-[#0A2540] mt-0.5">{{ now()->format('d/m/Y') }}</div>
                </div>
            </div>

            {{-- 3. Customer, Phone & Items Body --}}
            <div class="bg-white p-3.5 space-y-3.5">
                <div class="flex items-center justify-between text-xs">
                    <button type="button" onclick="mOpenSheet('m-settings-sheet')" class="px-2.5 py-1 rounded-full bg-slate-100 text-[#0A2540] font-bold">
                        <span id="m-meta-chip">Retail · {{ $mainLocation?->name ?? 'Main Warehouse' }}</span> ▾
                    </button>
                    <div id="m-party-bal-wrap" class="font-extrabold text-[#0A2540]">
                        Party Balance: <span id="m-party-bal" class="text-[#E11D2E]">Rs. 0.00</span>
                    </div>
                </div>

                {{-- Floating-label Customer * --}}
                <div class="m-float-box is-primary cursor-pointer" onclick="mOpenSheet('m-customer-sheet')">
                    <span class="m-float-lbl">Customer <span class="text-[#E11D2E]">*</span></span>
                    <div class="flex items-center justify-between gap-2">
                        <span id="m-customer-label" class="text-sm font-bold text-[#0A2540] truncate">Walk-in Customer</span>
                        <span class="text-xs font-black text-[#E11D2E] shrink-0">Change ▾</span>
                    </div>
                </div>

                {{-- Floating-label Phone Number --}}
                <div class="m-float-box">
                    <span class="m-float-lbl">Phone Number</span>
                    <input type="text" id="m-customer-phone" placeholder="03001234567"
                           oninput="document.getElementById('customer_phone').value = this.value;"
                           class="w-full text-sm font-bold text-[#0A2540] outline-none bg-transparent border-0 p-0">
                </div>

                {{-- Billed Items Section (Hidden when cart empty) --}}
                <div id="m-billed-section" style="display:none;" class="space-y-2.5">
                    <div class="m-billed-bar">
                        <span>⌄ Billed Items</span>
                        <span id="m-billed-count" class="text-xs bg-white/15 px-2 py-0.5 rounded-full">0 items</span>
                    </div>

                    <div id="m-cart-list" class="space-y-2.5"></div>

                    <div class="flex items-center justify-between text-xs font-bold text-slate-600 pt-1 px-1">
                        <div>Total Disc: <button type="button" onclick="mEditDiscount()" class="text-[#0A2540] font-black underline" id="m-disc-txt">0.00</button></div>
                        <div>Total Qty: <span class="text-[#0A2540] font-black" id="m-qty-txt">0</span></div>
                        <div>Subtotal: <span class="text-[#0A2540] font-black" id="m-sub-txt">0.00</span></div>
                    </div>
                </div>

                {{-- + Add Items & Hold-to-Talk Voice Row --}}
                <div class="flex items-stretch gap-2">
                    <button type="button" onclick="mOpenItemPicker()" class="m-add-items-btn flex-1">
                        <span class="w-5 h-5 rounded-full bg-[#0A2540] text-white inline-flex items-center justify-center text-xs font-black">+</span>
                        <span id="m-add-items-lbl">Add Items <span class="font-normal text-slate-400">(Tap to pick)</span></span>
                    </button>
                    <button type="button" id="m-hold-voice-btn" oncontextmenu="return false;"
                            class="voice-hold-btn px-3 rounded-xl bg-[#E11D2E] text-white font-black text-xs inline-flex items-center gap-1.5 shrink-0 shadow-sm">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                        <span id="m-hold-voice-lbl">Hold to Talk</span>
                    </button>
                </div>
            </div>

            {{-- 4. Totals & Received Sheet (Screenshots 4 & 6) --}}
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
                        <input type="number" step="any" min="0" id="m-paid-input" placeholder=""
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

            {{-- 5. Quick Payment & Location Info Strip --}}
            <div class="bg-white px-3.5 py-3 flex items-center justify-between gap-2 border-b border-slate-200">
                <span class="text-xs font-bold text-slate-500">Quick Pay</span>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <button type="button" onclick="mQuickPay('exact')" class="px-2.5 py-1 rounded-full bg-green-50 border border-green-300 text-[#00A651] text-xs font-black">Full Cash</button>
                    <button type="button" onclick="mQuickPay(500)" class="px-2.5 py-1 rounded-full bg-slate-100 text-[#0A2540] text-xs font-bold">500</button>
                    <button type="button" onclick="mQuickPay(1000)" class="px-2.5 py-1 rounded-full bg-slate-100 text-[#0A2540] text-xs font-bold">1,000</button>
                    <button type="button" onclick="mQuickPay(0)" class="px-2.5 py-1 rounded-full bg-red-50 border border-red-200 text-[#E11D2E] text-xs font-black">Credit</button>
                </div>
            </div>

            {{-- 6. Sticky Bottom Neat Compact Action Bar --}}
            <div class="m-bottom-bar">
                <button type="button" onclick="mSubmitSale('index', '{{ route('sales.store') }}')"
                        class="m-bar-btn bg-[#0A2540] text-white">
                    Save
                </button>
                <button type="button" onclick="mSubmitSale('create', '{{ route('sales.storeAndPrint') }}')"
                        class="m-bar-btn bg-[#E11D2E] text-white">
                    Print &amp; Save
                </button>
                <button type="button" onclick="mSubmitSale('create', '{{ route('sales.storeAndPrintA4') }}')"
                        class="m-bar-btn bg-[#0A2540] text-white" style="background:linear-gradient(135deg,#0A2540,#123A62);">
                    A4 Print
                </button>
                <button type="button" onclick="mOpenSheet('m-more-sheet')" class="m-bar-btn more" aria-label="More Actions">
                    ⋮
                </button>
            </div>
        </div>

        {{-- TOP BAR --}}
        <div class="topbar px-4 py-3 flex items-center gap-3 shrink-0 z-20">

            <a href="{{ route('sales.index') }}" class="back-btn shrink-0">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span class="hidden sm:inline">BACK TO SALES</span>
                <span class="sm:hidden">BACK</span>
            </a>

            <!-- Barcode -->
            <div class="flex-1 search-wrap">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5v14M8 5v14M12 5v14M16 5v14M20 5v14"></path>
                </svg>
                <input type="text" id="barcode_input" placeholder="Scan barcode..." autocomplete="off" class="search-input">
                <span class="kbd">F1</span>
            </div>

            <!-- Customer — Barcode aur Products ke darmiyan, top par -->
            <div class="flex-1 top-customer-wrap flex items-center gap-2">
                <select name="customer_id" id="customer_id" class="w-full searchable-select pos-nav-field" data-next="product_select" aria-label="Customer">
                    <option value="">Walk-in Customer</option>
                    @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" data-phone="{{ $customer->phone }}" data-email="{{ $customer->email }}" data-due="{{ max(0, (float) ($customer->sales_sum_due_amount ?? 0)) }}">{{ $customer->name }} ({{ $customer->type }})</option>
                    @endforeach
                </select>
                <button type="button" onclick="document.getElementById('quick-add-customer').classList.toggle('hidden')" class="plus-btn" title="Quick Add Customer">+</button>
            </div>

            <!-- Search -->
            <div class="flex-1 search-wrap">
                <select id="product_select" class="w-full searchable-select">
                    <option value="">Search product by name or SKU... (F2)</option>
                    @foreach($products as $product)
                    <option value="{{ $product->id }}" data-name="{{ $product->name }}" data-retail="{{ $product->retailPrice() }}" data-wholesale="{{ $product->wholesalePrice() }}" data-unit="{{ $product->displayUnit() }}" data-wunit="{{ $product->displayWholesaleUnit() }}">
                        {{ $product->name }} ({{ $product->sku ?? 'No SKU' }})
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Bluetooth Printer Setup -->
            <button type="button" onclick="if(window.JTThermalPrinter) window.JTThermalPrinter.openSettingsModal();" data-jt-bt-badge
                    class="back-btn shrink-0" title="Bluetooth Thermal Printer Setup">
                Printer
            </button>

            <!-- Voice -->
            <button type="button" id="mic-btn" oncontextmenu="return false;" class="mic-btn voice-hold-btn shrink-0" title="Hold to speak (WhatsApp style)">
                <svg id="mic-icon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"></path>
                </svg>
                <span id="mic-text">HOLD TO TALK</span>
            </button>

        </div>

        {{-- MAIN AREA: CART (LEFT) + SIDE PANEL (RIGHT) --}}
        <div class="pos-main">

            {{-- ============ LEFT: CART ============ --}}
            <div class="cart-col">
                <div class="cart-card">

                    <div class="order-bar">
                        <span class="order-title">Current Order</span>
                        <span class="pill" id="count-items">0 items</span>
                        <span class="pill soft" id="count-qty">Qty 0</span>

                        <span class="last-added" id="last-added">
                            <span class="dot"><svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path>
                                </svg></span>
                            <span class="txt" id="last-added-text"></span>
                        </span>

                        <span class="flex-1"></span>

                        {{-- Clock --}}
                        <span class="clock-chip">
                            <span class="live-dot"></span>
                            <span class="clock-time" id="real-time-clock">0:00:00 PM</span>
                        </span>

                        <button type="button" class="ghost-btn icon" id="sound-btn" title="Beep sound on / off">
                            <svg id="sound-on" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072M18.364 5.636a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707A1 1 0 0112 5.586v12.828a1 1 0 01-1.707.707L5.586 15z"></path>
                            </svg>
                            <svg id="sound-off" style="display:none" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707A1 1 0 0112 5.586v12.828a1 1 0 01-1.707.707L5.586 15zM17 14l4-4m0 4l-4-4"></path>
                            </svg>
                        </button>
                        <button type="button" class="ghost-btn icon" id="help-btn" title="Keyboard shortcuts (?)">?</button>
                        <button type="button" class="ghost-btn" id="clear-cart-btn">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 7l-.9 12.1A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            Clear
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto cart-scroll">
                        <table class="w-full cart-table">
                            <thead>
                                <tr>
                                    <th class="text-left w-14">#</th>
                                    <th class="text-left w-28">SKU</th>
                                    <th class="text-left">Description</th>
                                    <th class="text-center w-36">Qty</th>
                                    <th class="text-right w-28">Price</th>
                                    <th class="text-right w-32">Total</th>
                                    <th class="text-center w-12"></th>
                                </tr>
                            </thead>
                            <tbody id="cart-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ============ RIGHT: SIDE PANEL ============ --}}
            <aside class="side-panel">

                {{-- Upper part: Customer + Sale details --}}
                <div class="side-scroll">

                    {{-- Customer --}}
                    <div class="side-section">
                        <div class="side-title">Customer</div>

                        {{-- Customer select top bar mein hai — Barcode aur Products ke darmiyan --}}

                        {{-- Quick Add Customer --}}
                        <div id="quick-add-customer" class="hidden qa-panel">
                            <button type="button" onclick="document.getElementById('quick-add-customer').classList.add('hidden')" class="absolute top-1 right-2 text-gray-400 hover:text-red-600 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                            <input type="text" id="new_customer_name" placeholder="Name" class="f-input">
                            <input type="text" id="new_customer_phone" placeholder="Phone" class="f-input">
                            <input type="email" id="new_customer_email" placeholder="Email (optional)" class="f-input">
                            <select id="new_customer_type" class="f-input">
                                <option value="retail">Retail</option>
                                <option value="wholesale">Wholesale</option>
                            </select>
                            <button type="button" onclick="quickAddCustomer()" class="h-[34px] rounded-xl bg-[#00A651] hover:bg-[#007A3D] text-white text-xs font-black transition shadow-md" style="grid-column: span 2;">SAVE CUSTOMER</button>
                        </div>

                        <div class="side-grid" style="margin-top:8px;">
                            <div>
                                <label class="f-label">WhatsApp No.</label>
                                <input type="text" name="customer_phone" id="customer_phone" placeholder="923001234567" class="f-input" style="color:#111827;">
                            </div>
                            <div>
                                <label class="f-label">Email (Optional)</label>
                                <input type="email" name="customer_email" id="customer_email" placeholder="customer@email.com" class="f-input" style="color:#111827;">
                            </div>
                        </div>
                    </div>

                    {{-- Sale details --}}
                    <div class="side-section">
                        <div class="side-title">Sale Details</div>
                        <div class="side-grid">
                            <div>
                                <label class="f-label">Type</label>
                                <select name="type" id="sale_type" required class="w-full searchable-select pos-nav-field" data-next="discount">
                                    <option value="retail">Retail</option>
                                    <option value="wholesale">Wholesale</option>
                                </select>
                            </div>
                            <div>
                                <label class="f-label">Main Warehouse</label>
                                {{-- Sirf Main Warehouse — default/fix, change nahi hogi --}}
                                <input type="hidden" name="location_id" id="location_id" value="{{ $mainLocation?->id }}" data-name="{{ $mainLocation?->name ?? 'Main Warehouse' }}">
                                <div class="f-input" style="color:#111827;background:#f1f5f9;">{{ $mainLocation?->name ?? 'Main Warehouse nahi mila' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Lower part: PAYMENT (pinned, always visible) --}}
                <div class="pay-panel">

                    <div class="pay-lines">
                        <div class="pay-line">
                            <span>Sub Total</span>
                            <strong id="sub_total_text">0.00</strong>
                        </div>
                        <div class="pay-line">
                            <span>Discount (Rs.)</span>
                            <input type="number" name="discount" id="discount" value="" min="0" class="pos-nav-field f-input" data-next="paid_amount">
                        </div>
                    </div>

                    {{-- Total Bill --}}
                    <div class="totals-box total-box total-bill">
                        <svg class="t-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"></path>
                        </svg>
                        <span class="totals-label">Total Bill (Rs.)</span>
                        <span class="totals-value" id="total_amount_text">0.00</span>
                        <input type="hidden" name="total_amount" id="total_amount_input" value="0">
                    </div>

                    {{-- Paid + Balance --}}
                    <div class="pay-two">
                        <label for="paid_amount" class="totals-box paid-box cursor-text">
                            <svg class="t-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2zm7 6h.01"></path>
                            </svg>
                            <span class="totals-label">Paid Amount</span>
                            <input type="number" name="paid_amount" id="paid_amount" value="" min="0" class="paid-input pos-nav-field" data-next="complete-btn">
                        </label>

                        <div class="totals-box balance-box">
                            <svg class="t-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="totals-label" id="balance_label">Balance / Due</span>
                            <span class="totals-value" id="balance_amount_text">0.00</span>
                        </div>
                    </div>

                    {{-- Quick Payment --}}
                    <div class="quick-pay" role="group">
                        <span class="qp-label">Quick<br>pay</span>
                        <button type="button" class="chip exact" onclick="quickPay('exact')">Exact</button>
                        <button type="button" class="chip" onclick="quickPay(500)">500</button>
                        <button type="button" class="chip" onclick="quickPay(1000)">1,000</button>
                        <button type="button" class="chip" onclick="quickPay(5000)">5,000</button>
                        <button type="button" class="chip credit" onclick="quickPay(0)">Credit</button>
                    </div>

                    {{-- Complete Order --}}
                    <button type="submit" formaction="{{ route('sales.store') }}" id="complete-btn" class="action-btn green main">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                        </svg>
                        COMPLETE ORDER <span class="key">C</span>
                    </button>

                    <div class="action-row">
                        {{-- Thermal Print --}}
                        <button type="submit" formaction="{{ route('sales.storeAndPrint') }}" id="print-btn" class="action-btn red">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                            PRINT &amp; SAVE <span class="key">P</span>
                        </button>

                        {{-- A4 Invoice Print --}}
                        <button type="submit" formaction="{{ route('sales.storeAndPrintA4') }}" id="a4-print-btn" class="action-btn blue">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3h7l5 5v13H7z M14 3v5h5 M10 13h6 M10 17h6"></path>
                            </svg>
                            A4 PRINT
                        </button>
                    </div>
                </div>
            </aside>
        </div>
    </form>

    {{-- MOBILE PICKER SHEETS (CUSTOMER, ITEM, SETTINGS, MORE) --}}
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
                            <div class="text-xs text-slate-400">{{ $customer->phone ?: ucfirst($customer->type) }}</div>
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
                <span class="text-base font-black text-[#0A2540]">Add Items</span>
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
                <span class="text-base font-black text-[#0A2540]">Sale Settings</span>
                <button type="button" onclick="mCloseSheet('m-settings-sheet')" class="w-8 h-8 rounded-full bg-slate-100 font-black">✕</button>
            </div>
            <div>
                <label class="f-label">Main Warehouse</label>
                <div class="f-input" style="background:#f1f5f9;">{{ $mainLocation?->name ?? 'Main Warehouse nahi mila' }}</div>
            </div>
            <div>
                <label class="f-label">Sale Type (Price Mode)</label>
                <select id="m-saletype-sel" onchange="document.getElementById('sale_type').value=this.value; $('#sale_type').trigger('change'); mSyncMeta();" class="f-input">
                    <option value="retail">Retail</option>
                    <option value="wholesale">Wholesale</option>
                </select>
            </div>
            <div>
                <label class="f-label">Discount (Rs.)</label>
                <input type="number" min="0" id="m-disc-input" value="" oninput="document.getElementById('discount').value=this.value; updateTotalWithDiscount();" class="f-input">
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
            <button type="button" onclick="mCloseSheet('m-more-sheet'); mSubmitSale('create', '{{ route('sales.store') }}')"
                    class="w-full py-3 rounded-xl bg-white border border-slate-300 text-[#0A2540] font-black text-sm">Save &amp; New</button>
            <button type="button" onclick="mCloseSheet('m-more-sheet'); mSubmitSale('create', '{{ route('sales.storeAndPrint') }}')"
                    class="w-full py-3 rounded-xl bg-[#E11D2E] text-white font-black text-sm">Thermal Print &amp; Save</button>
            <button type="button" onclick="mCloseSheet('m-more-sheet'); mSubmitSale('create', '{{ route('sales.storeAndPrintA4') }}')"
                    class="w-full py-3 rounded-xl bg-[#0A2540] text-white font-black text-sm">A4 Invoice Print &amp; Save</button>
            <button type="button" onclick="mCloseSheet('m-more-sheet'); if(window.JTThermalPrinter) window.JTThermalPrinter.openSettingsModal();"
                    class="w-full py-3 rounded-xl bg-green-50 border border-green-200 text-[#00A651] font-black text-sm">🖨️ Bluetooth Printer Setup</button>
            <button type="button" onclick="mCloseSheet('m-more-sheet'); document.getElementById('clear-cart-btn')?.click();"
                    class="w-full py-3 rounded-xl bg-slate-100 text-[#E11D2E] font-black text-sm">Clear Cart</button>
        </div>
    </div>

    {{-- Shortcuts modal --}}
    <div class="modal-back" id="shortcuts-modal">
        <div class="modal" role="dialog">
            <div class="modal-head">
                <span>Keyboard shortcuts</span>
                <button type="button" id="close-shortcuts" class="text-white/75 hover:text-white">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <div class="sc-row"><span>Scan barcode</span><span class="kbd">F1</span></div>
                <div class="sc-row"><span>Search product</span><span class="kbd">F2</span></div>
                <div class="sc-row"><span>Complete order</span><span class="kbd">C</span></div>
                <div class="sc-row"><span>Print &amp; save</span><span class="kbd">P</span></div>
                <div class="sc-row"><span>Show this help</span><span class="kbd">?</span></div>
                <div class="sc-row"><span>Leave the sale</span><span class="kbd">Esc</span></div>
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

    {{-- QUANTITY POPUP — Picture 2: product select hote hi quantity poochhega --}}
    <div class="modal-back" id="qty-popup" onclick="if(event.target===this) closeQtyPopup();">
        <div class="modal qty-modal" role="dialog" aria-modal="true" aria-labelledby="qty-popup-title">
            <h2 id="qty-popup-title">Quantity kitni hai?</h2>
            <div class="qty-product-name" id="qty-product-name"></div>
            <div class="qty-product-info" id="qty-product-info"></div>
            <div class="qty-grid" id="qty-grid">
                @for($i = 1; $i <= 10; $i++)
                <button type="button" class="qty-num" data-qty="{{ $i }}" onclick="confirmQtyPopup({{ $i }})">{{ $i }}</button>
                @endfor
            </div>
            <div class="qty-custom-label">Ya quantity khud likhen:</div>
            <div class="qty-custom-row">
                <input type="number" id="qty-input" class="qty-popup-input" min="0" step="any" value="1"
                       onkeydown="if(event.key==='Enter'){event.preventDefault();confirmQtyPopup();} if(event.key==='Escape'){event.preventDefault();closeQtyPopup();}"
                       oninput="paintQtySelection(this.value)">
                <button type="button" class="qty-add-btn" onclick="confirmQtyPopup()">Add to Cart</button>
            </div>
            <button type="button" class="qty-cancel-btn" onclick="closeQtyPopup()">Cancel</button>
            <div class="qty-hint">Number click karen ya likh kar Enter dabayen</div>
        </div>
    </div>

    {{-- VOICE CONFIRMATION MODAL --}}
    <div class="modal-back" id="voice-modal" onclick="if(event.target===this) cancelVoiceAdd();">
        <div class="modal" role="dialog">
            <div class="modal-head voice-modal-head">
                <span>AAP NE YE KAHA?</span>
            </div>
            <div class="modal-body voice-modal-body">
                <p class="text-gray-500 text-sm font-bold mb-3">Screen par aayega:</p>
                <div id="voice-cart-list" class="text-left mb-4" style="max-height: 220px; overflow-y: auto;"></div>
                <div class="voice-actions">
                    <button type="button" class="voice-btn yes" id="voice-confirm-yes">Yes</button>
                    <button type="button" class="voice-btn no" id="voice-confirm-no">No</button>
                </div>
                <p class="text-[10px] text-gray-400 mt-4">Rule: Confirm kiye baghair koi product bill me nahi jayega.</p>
            </div>
        </div>
    </div>

    <script>
        // ═══════════════════════════════════════════════════════════════
        // ALL JAVASCRIPT
        // ═══════════════════════════════════════════════════════════════
        const fmt = n => Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
        }

        let soundOn = true;
        try {
            soundOn = localStorage.getItem('pos_sound') !== 'off';
        } catch (e) {}
        let audioCtx = null;

        function beep(ok) {
            if (!soundOn) return;
            try {
                audioCtx = audioCtx || new(window.AudioContext || window.webkitAudioContext)();
                const o = audioCtx.createOscillator(),
                    g = audioCtx.createGain();
                o.type = 'sine';
                o.frequency.value = ok ? 1040 : 220;
                g.gain.setValueAtTime(0.0001, audioCtx.currentTime);
                g.gain.exponentialRampToValueAtTime(0.18, audioCtx.currentTime + 0.01);
                g.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + (ok ? 0.09 : 0.28));
                o.connect(g);
                g.connect(audioCtx.destination);
                o.start();
                o.stop(audioCtx.currentTime + (ok ? 0.1 : 0.3));
            } catch (e) {}
        }

        function paintSoundIcon() {
            document.getElementById('sound-on').style.display = soundOn ? '' : 'none';
            document.getElementById('sound-off').style.display = soundOn ? 'none' : '';
        }

        let cart = [];
        let mPayMode = 'cash';
        let flashIdx = -1;
        let allowLeave = false;
        let currentLocationStock = {};
        const productsData = @json($productsData);
        let voiceCart = [];
        let isRecording = false;

        $(document).ready(function() {
            $('.searchable-select').select2({
                placeholder: "Select...",
                allowClear: true,
                width: '100%',
                closeOnSelect: true
            });
            $(document).on('select2:open', function() {
                document.querySelector('.select2-container--open .select2-search__field')?.focus();
            });

            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-right",
                "timeOut": "2000"
            };
            const _toastrError = toastr.error;
            toastr.error = function() {
                beep(false);
                return _toastrError.apply(toastr, arguments);
            };

            paintSoundIcon();
            $('#sound-btn').on('click', function() {
                soundOn = !soundOn;
                try {
                    localStorage.setItem('pos_sound', soundOn ? 'on' : 'off');
                } catch (e) {}
                paintSoundIcon();
                if (soundOn) beep(true);
            });

            $('#help-btn').on('click', openShortcuts);
            $('#close-shortcuts').on('click', closeShortcuts);
            $('#shortcuts-modal').on('click', function(e) {
                if (e.target === this) closeShortcuts();
            });

            $('#clear-cart-btn').on('click', function() {
                if (cart.length === 0) return;
                if (confirm('Remove all items from this order?')) {
                    cart = [];
                    document.getElementById('last-added').classList.remove('show');
                    renderCart();
                }
            });

            $('#barcode_input').focus();

            $('#location_id').on('change', function() {
                const locationId = $(this).val();
                if (!locationId) {
                    currentLocationStock = {};
                    renderCart();
                    return;
                }
                $.ajax({
                    url: "{{ route('sales.getStock') }}",
                    type: 'GET',
                    data: {
                        location_id: locationId
                    },
                    success: function(response) {
                        currentLocationStock = response.stocks || {};
                        productsData.forEach(function(p) {
                            p.current_stock = parseFloat(currentLocationStock[p.id] ?? 0);
                        });
                        renderCart();
                    },
                    error: function() {
                        toastr.error('Could not load stock.');
                    }
                });
            });
            if ($('#location_id').val()) $('#location_id').trigger('change');

            $('#barcode_input').on('keypress', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    const barcode = $(this).val().trim();
                    if (barcode) processBarcodeScan(barcode);
                    $(this).val('');
                    focusField('customer_id');
                }
            });

            $('#product_select').on('select2:select', function(e) {
                const productId = e.params.data.id;
                if (!productId) return;
                $(this).val(null).trigger('change');
                openQtyPopup(productId);
            });

            $('#sale_type').on('change', function() {
                updateCartPrices();
            });
            $('#discount').on('input', function() {
                updateTotalWithDiscount();
            });
            $('#paid_amount').on('input', function() {
                updateBalance();
            });

            // Customer select → phone + email auto-fill
            $('#customer_id').on('change', function() {
                const phone = $(this).find(':selected').data('phone');
                const email = $(this).find(':selected').data('email');
                $('#customer_phone').val(phone || '');
                $('#customer_email').val(email || '');
            });

            // Customer select hote hi cursor next field Products par jump kare
            $('#customer_id').on('select2:select', function() {
                setTimeout(focusProductsField, 50);
            });

            $('.pos-nav-field').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    // Dropdown khula ho to Enter value select karega,
                    // select2:select se cursor khud next field par jayega.
                    const s2 = $(this).data('select2');
                    if (s2 && s2.isOpen()) return;
                    e.preventDefault();
                    const nextId = $(this).data('next');
                    if (nextId === 'complete-btn') $('#complete-btn').focus();
                    else if (nextId === 'product_select') focusProductsField();
                    else focusField(nextId);
                }
            });

            // Select2 mein focus selection box par hota hai, hidden select par nahi —
            // wahan Enter dabane par bhi cursor next field par jump kare.
            $(document).on('keydown', '.select2-container', function(e) {
                if (e.key !== 'Enter') return;
                const field = $(this).prev('select.pos-nav-field');
                if (!field.length) return;
                const s2 = field.data('select2');
                if (s2 && s2.isOpen()) return;
                e.preventDefault();
                const nextId = field.data('next');
                if (nextId === 'complete-btn') $('#complete-btn').focus();
                else if (nextId === 'product_select') focusProductsField();
                else focusField(nextId);
            });

            document.addEventListener('keydown', function(e) {
                const activeTag = document.activeElement.tagName.toLowerCase();
                const isTyping = activeTag === 'input' || activeTag === 'select' || activeTag === 'textarea';
                const form = document.getElementById('sale-form');
                const modalOpen = document.getElementById('shortcuts-modal').classList.contains('open');
                const voiceModalOpen = document.getElementById('voice-modal').classList.contains('open');
                const qtyPopupOpen = document.getElementById('qty-popup').classList.contains('open');

                if (e.key === 'Escape' && qtyPopupOpen) {
                    closeQtyPopup();
                    return;
                }

                if (e.key === 'Escape' && modalOpen) {
                    closeShortcuts();
                    return;
                }
                if (e.key === 'Escape' && voiceModalOpen) {
                    cancelVoiceAdd();
                    return;
                }

                if (!isTyping && !e.ctrlKey && !e.metaKey && !e.altKey && !voiceModalOpen && !qtyPopupOpen) {
                    if (e.key.toLowerCase() === 'c') {
                        e.preventDefault();
                        form.requestSubmit(document.getElementById('complete-btn'));
                    }
                    if (e.key.toLowerCase() === 'p') {
                        e.preventDefault();
                        form.requestSubmit(document.getElementById('print-btn'));
                    }
                    if (e.key === '?') {
                        e.preventDefault();
                        openShortcuts();
                    }
                }

                if (e.key === 'F1') {
                    e.preventDefault();
                    $('#barcode_input').focus().select();
                }
                if (e.key === 'F2') {
                    e.preventDefault();
                    $('#product_select').select2('open');
                }
                if (e.key === 'Escape' && !document.querySelector('.select2-container--open') && !voiceModalOpen && !qtyPopupOpen) {
                    if (cart.length === 0 || confirm('Leave this sale? Items in the cart will be lost.')) {
                        allowLeave = true;
                        window.location.href = "{{ route('sales.index') }}";
                    }
                }
            });

            // Voice setup (WhatsApp-style Hold-to-Talk for Mobile & Desktop + Urdu/English Support)
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            const micBtn = document.getElementById('mic-btn');
            const micText = document.getElementById('mic-text');
            window._voiceController = null;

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

            if (SpeechRecognition) {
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
                    if (liveText) liveText.textContent = 'e.g. "2 Coke jumbo, 1 Pepsi"';
                    paintVoiceUi(true, false);

                    try {
                        const rec = new SpeechRecognition();
                        rec.lang = 'en-IN';
                        rec.interimResults = true;
                        rec.continuous = true;
                        rec.maxAlternatives = 3;
                        activeRec = rec;

                        rec.onresult = function(event) {
                            if (sid !== activeSid) return;
                            const finals = [];
                            let interim = '';
                            for (let i = 0; i < event.results.length; i++) {
                                const res = event.results[i];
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

                        rec.onerror = function(event) {
                            if (sid !== activeSid) return;
                            const errMap = {
                                'not-allowed': 'Mic permission blocked hai — address bar ke icon se Microphone Allow karein aur page refresh karein.',
                                'service-not-allowed': 'Voice recognition sirf HTTPS site aur Chrome/Edge me chalta hai.',
                                'audio-capture': 'Microphone detect nahi hua.',
                                'network': 'Internet / Speech service connect nahi ho saki.'
                            };
                            if (event.error !== 'aborted' && event.error !== 'no-speech') {
                                toastr.error(errMap[event.error] || ('Voice error: ' + event.error));
                                isHolding = false;
                                isRecording = false;
                                activeRec = null;
                                if (finalizeTimer) { clearTimeout(finalizeTimer); finalizeTimer = null; }
                                paintVoiceUi(false, false);
                            }
                        };

                        rec.onend = function() {
                            if (sid !== activeSid) return;
                            recEnded = true;
                            if (isHolding) {
                                // Chrome occasionally ends early; wait for release to finalize cleanly
                                return;
                            }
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

                window._voiceController = {
                    start: startHoldVoice,
                    stop: releaseHoldVoice,
                    toggle() { if (isHolding) releaseHoldVoice(); else startHoldVoice(); }
                };

                holdBtns.forEach(btn => {
                    btn.addEventListener('pointerdown', function(e) {
                        e.preventDefault();
                        try { btn.setPointerCapture(e.pointerId); } catch (_) {}
                        startHoldVoice();
                    });
                });
                window.addEventListener('pointerup', releaseHoldVoice);
                window.addEventListener('pointercancel', releaseHoldVoice);
                paintVoiceUi(false, false);
            } else {
                if (micText) micText.innerText = 'VOICE N/A';
                holdBtns.forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        toastr.warning('Is browser me Voice POS support nahi hai — Google Chrome (HTTPS) use karein.');
                    });
                });
            }
        });

        window.addEventListener('beforeunload', function(e) {
            if (cart.length > 0 && !allowLeave) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        function openShortcuts() {
            document.getElementById('shortcuts-modal').classList.add('open');
        }

        function closeShortcuts() {
            document.getElementById('shortcuts-modal').classList.remove('open');
        }

        function focusField(id) {
            const el = $('#' + id);
            if (el.length) {
                if (el.hasClass('select2-hidden-accessible')) el.select2('open');
                else el.focus();
            }
        }

        // Customer ke baad next field Products hai — desktop par
        // Products dropdown khulega, mobile par Add Items par cursor jayega.
        function focusProductsField() {
            const mobileBtn = document.querySelector('.m-add-items-btn');
            if (mobileBtn && mobileBtn.offsetParent !== null) {
                mobileBtn.focus();
                return;
            }
            focusField('product_select');
        }

        function quickPay(amount) {
            const total = parseFloat(document.getElementById('total_amount_input').value) || 0;
            const value = amount === 'exact' ? total : amount;
            document.getElementById('paid_amount').value = value;
            updateBalance();
        }

        function getCurrentStock(product) {
            const locId = document.getElementById('location_id').value;
            if (!locId) return 0;
            return parseFloat(product.stock_by_location?.[locId] ?? currentLocationStock[product.id] ?? 0);
        }

        // Carton conversion sirf POS screen ki information hai — invoice print par nahi jayegi.
        function fmtQty(n) { return Math.round((parseFloat(n) || 0) * 100) / 100; }
        function baseQtyOf(item) {
            const factor = parseFloat(item.unit_size) || 1;
            return item.sale_type === 'wholesale' ? item.quantity * factor : item.quantity;
        }
        function qtyInfoHtml(item) {
            const factor = parseFloat(item.unit_size) || 1;
            if (factor <= 1 || !item.wholesale_unit || item.wholesale_unit === item.retail_unit) return '';
            let wholesaleQty, retailQty;
            if (item.sale_type === 'wholesale') {
                wholesaleQty = fmtQty(item.quantity) + ' ' + esc(item.wholesale_unit);
                retailQty = fmtQty(item.quantity * factor) + ' ' + esc(item.retail_unit);
            } else {
                const full = Math.floor(item.quantity / factor);
                const rest = fmtQty(item.quantity - full * factor);
                wholesaleQty = full + ' ' + esc(item.wholesale_unit) + (rest > 0 ? ' + ' + rest + ' ' + esc(item.retail_unit) : '');
                retailQty = fmtQty(item.quantity) + ' ' + esc(item.retail_unit);
            }
            return `<div class="text-[10px] font-black mt-0.5" style="color:#0A2540">Wholesale: ${wholesaleQty} &middot; Retail: ${retailQty}</div>`;
        }
        function stockBadgeHtml(qty, product) {
            const factor = parseFloat(product?.unit_size) || 1;
            let label = qty;
            if (factor > 1 && product?.wholesale_unit && product.wholesale_unit !== product.unit) {
                const full = Math.floor(qty / factor);
                const rest = fmtQty(qty - full * factor);
                label = `${fmtQty(qty)} ${esc(product.unit)} (${full} ${esc(product.wholesale_unit)}${rest > 0 ? ' + ' + rest + ' ' + esc(product.unit) : ''})`;
            }
            if (qty <= 0) return `<span class="stock-badge stock-zero">Out of stock</span>`;
            if (qty <= 5) return `<span class="stock-badge stock-low">Low: ${label}</span>`;
            return `<span class="stock-badge stock-ok">In stock: ${label}</span>`;
        }

        // Quantity popup (Picture 2) — sirf product select par khulta hai.
        let qtyPopupProductId = null;
        function paintQtySelection(value) {
            document.querySelectorAll('#qty-grid .qty-num').forEach(btn => {
                btn.classList.toggle('selected', parseFloat(btn.dataset.qty) === parseFloat(value));
            });
        }
        function openQtyPopup(productId) {
            const product = productsData.find(p => p.id == productId);
            if (!product) return;
            if (!document.getElementById('location_id').value) { toastr.error('Select location first.'); return; }
            const available = getCurrentStock(product);
            if (available <= 0) { toastr.error(`"${product.name}" out of stock.`); $('#barcode_input').focus(); return; }
            qtyPopupProductId = product.id;
            document.getElementById('qty-product-name').textContent = product.name;
            document.getElementById('qty-product-info').textContent =
                `Wholesale: ${product.wholesale_unit || product.unit} · Retail: ${product.unit} · Stock: ${fmtQty(available)} ${product.unit}`;
            const input = document.getElementById('qty-input');
            input.value = 1;
            paintQtySelection(1);
            document.getElementById('qty-popup').classList.add('open');
            setTimeout(() => { input.focus(); input.select(); }, 50);
        }
        function closeQtyPopup() {
            qtyPopupProductId = null;
            document.getElementById('qty-popup').classList.remove('open');
            $('#barcode_input').focus();
        }
        function confirmQtyPopup(qty) {
            if (!qtyPopupProductId) return;
            const product = productsData.find(p => p.id == qtyPopupProductId);
            const value = qty !== undefined ? qty : parseFloat(document.getElementById('qty-input').value);
            if (!product || isNaN(value) || value <= 0) { toastr.error('Quantity sahi likhen.'); return; }
            // Pieces/carton decimal nahi, kg jaisi unit mein decimal chalega.
            const saleType = document.getElementById('sale_type').value;
            const unit = String(saleType === 'retail' ? product.unit : (product.wholesale_unit || product.unit)).toLowerCase();
            const decimalUnits = ['kg', 'g', 'gram', 'grams', 'litre', 'liter', 'litres', 'liters', 'l', 'ml'];
            if (!decimalUnits.includes(unit) && !Number.isInteger(value)) {
                toastr.error(`Quantity poori ${unit} mein likhen, decimal nahi chalega.`);
                return;
            }
            if (addProductToCart(product.id, value)) {
                toastr.success(`${product.name} added!`);
                closeQtyPopup();
            }
            // Stock kam ho to popup khula rahega taake quantity theek kar saken.
        }

        function processBarcodeScan(barcode) {
            const product = productsData.find(p => p.sku == barcode || p.id == barcode);
            if (!product) {
                toastr.error(`Product not found: ${barcode}`);
                return;
            }
            const ok = addProductToCart(product.id, 1);
            if (ok) toastr.success(`${product.name} added!`);
        }

        function addProductToCart(productId, qty = 1) {
            const saleType = document.getElementById('sale_type').value;
            const locationId = document.getElementById('location_id').value;
            if (!locationId) {
                toastr.error('Select location first.');
                return false;
            }

            const product = productsData.find(p => p.id == productId);
            if (!product) return false;
            const available = getCurrentStock(product);
            if (available <= 0) {
                toastr.error(`"${product.name}" out of stock.`);
                return false;
            }

            const price = parseFloat(saleType === 'retail' ? product.retail_price : product.wholesale_price);
            const unit = saleType === 'retail' ? product.unit : product.wholesale_unit;

            const factor = parseFloat(product.unit_size) || 1;
            const addBase = saleType === 'wholesale' ? qty * factor : qty;
            const idx = cart.findIndex(i => i.product_id == productId && i.price == price);
            if (idx > -1) {
                if (baseQtyOf(cart[idx]) + addBase > available) {
                    toastr.error(`Only ${available} ${product.unit} available.`);
                    return false;
                }
                cart[idx].quantity += qty;
                cart[idx].total = cart[idx].quantity * cart[idx].price;
                flashIdx = idx;
            } else {
                if (addBase > available) {
                    toastr.error(`Only ${available} ${product.unit} available.`);
                    return false;
                }
                cart.push({
                    product_id: product.id,
                    name: product.name,
                    sku: product.sku,
                    quantity: qty,
                    price: price,
                    unit: unit,
                    retail_unit: product.unit,
                    wholesale_unit: product.wholesale_unit,
                    unit_size: factor,
                    sale_type: saleType,
                    total: price * qty,
                    available: available
                });
                flashIdx = cart.length - 1;
            }

            beep(true);
            const la = document.getElementById('last-added');
            document.getElementById('last-added-text').textContent = `${product.name} · Rs. ${fmt(price)}`;
            la.classList.remove('show');
            void la.offsetWidth;
            la.classList.add('show');

            renderCart();
            return true;
        }

        function updateCartPrices() {
            const saleType = document.getElementById('sale_type').value;
            cart.forEach(item => {
                const product = productsData.find(p => p.id == item.product_id);
                if (product) {
                    item.price = parseFloat(saleType === 'retail' ? product.retail_price : product.wholesale_price);
                    item.unit = saleType === 'retail' ? product.unit : product.wholesale_unit;
                    item.sale_type = saleType;
                    item.unit_size = parseFloat(product.unit_size) || 1;
                    item.retail_unit = product.unit;
                    item.wholesale_unit = product.wholesale_unit;
                    item.total = item.quantity * item.price;
                }
            });
            renderCart();
            toastr.info(`Prices updated to ${saleType} rates.`);
        }

        function updateQtyManual(index, value) {
            const item = cart[index];
            let newQty = parseFloat(value);
            if (isNaN(newQty) || newQty <= 0) {
                removeItem(index);
                return;
            }
            const factorM = parseFloat(item.unit_size) || 1;
            const maxQty = item.sale_type === 'wholesale' ? item.available / factorM : item.available;
            if (item.available !== undefined && newQty > maxQty) {
                toastr.error(`Only ${item.available} ${item.retail_unit || item.unit} available for "${item.name}".`);
                newQty = Math.floor(maxQty * 100) / 100;
            }
            item.quantity = newQty;
            item.total = item.quantity * item.price;
            renderCart();
        }

        function updateQty(index, change) {
            const item = cart[index];
            const newQty = item.quantity + change;
            if (newQty <= 0) {
                removeItem(index);
                return;
            }
            const factorU = parseFloat(item.unit_size) || 1;
            const newBase = item.sale_type === 'wholesale' ? newQty * factorU : newQty;
            if (change > 0 && item.available !== undefined && newBase > item.available) {
                toastr.error(`Only ${item.available} ${item.retail_unit || item.unit} available.`);
                return;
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
                    <div class="text-base font-black" style="color:#0A2540;">Cart is empty</div>
                    <div class="text-sm text-gray-500 mt-1 font-semibold">Scan a barcode <span class="kbd">F1</span> or search a product <span class="kbd">F2</span> to begin.</div>
                </div></td></tr>`;
            }

            cart.forEach((item, index) => {
                const product = productsData.find(p => p.id == item.product_id);
                if (product) item.available = getCurrentStock(product);
                totalQty += item.quantity;

                html += `
                    <tr class="cart-row group ${index === flashIdx ? 'flash' : ''}">
                        <td data-label="#"><span class="idx">${index + 1}</span></td>
                        <td data-label="SKU"><span class="sku-chip">${esc(item.sku || 'N/A')}</span></td>
                        <td data-label="Description">
                            <div class="flex items-center gap-2">
                                <div class="avatar">${esc((item.name || '?').trim().charAt(0))}</div>
                                <div class="min-w-0">
                                    <div class="font-black text-gray-800 text-[13px] leading-tight">${esc(item.name)}</div>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span class="text-[10px] text-gray-500 font-bold">/ ${esc(item.unit)}</span>
                                        ${stockBadgeHtml(item.available, product)}
                                    </div>
                                    ${qtyInfoHtml(item)}
                                </div>
                            </div>
                        </td>
                        <td data-label="Qty" class="text-center">
                            <div class="stepper">
                                <button type="button" onclick="updateQty(${index}, -1)" class="qty-btn minus">&minus;</button>
                                <input type="number" step="any" min="0" class="qty-input" value="${item.quantity}"
                                       onchange="updateQtyManual(${index}, this.value)"
                                       onkeypress="if(event.key === 'Enter') this.blur();">
                                <button type="button" onclick="updateQty(${index}, 1)" class="qty-btn plus">+</button>
                            </div>
                        </td>
                        <td data-label="Price" class="text-right font-bold text-gray-500 tabular-nums text-xs">Rs. ${fmt(item.price)}</td>
                        <td data-label="Total" class="text-right line-total tabular-nums">Rs. ${fmt(item.total)}</td>
                        <td data-label="" class="text-center">
                            <button type="button" onclick="removeItem(${index})" class="del-btn">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 7l-.9 12.1A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                            <input type="hidden" name="items[${index}][product_id]" value="${item.product_id}">
                            <input type="hidden" name="items[${index}][quantity]" value="${item.quantity}">
                            <input type="hidden" name="items[${index}][unit_price]" value="${item.price}">
                        </td>
                    </tr>`;
            });

            flashIdx = -1;
            tbody.innerHTML = html;
            document.getElementById('count-items').textContent = cart.length + (cart.length === 1 ? ' item' : ' items');
            document.getElementById('count-qty').textContent = 'Qty ' + (Math.round(totalQty * 100) / 100);
            mRenderCartCards(totalQty);
            updateTotalWithDiscount();
        }

        function updateTotalWithDiscount() {
            let total = 0;
            cart.forEach(item => {
                total += item.total;
            });
            const discount = parseFloat(document.getElementById('discount').value) || 0;
            const grandTotal = Math.max(0, total - discount);
            document.getElementById('sub_total_text').textContent = fmt(total);
            document.getElementById('total_amount_text').textContent = fmt(grandTotal);
            document.getElementById('total_amount_input').value = grandTotal.toFixed(2);
            const mSub = document.getElementById('m-sub-txt');
            const mTot = document.getElementById('m-total-txt');
            const mDisc = document.getElementById('m-disc-txt');
            if (mSub) mSub.textContent = fmt(total);
            if (mTot) mTot.textContent = fmt(grandTotal);
            if (mDisc) mDisc.textContent = fmt(discount);
            if (typeof mPayMode !== 'undefined' && mPayMode === 'cash') {
                document.getElementById('paid_amount').value = grandTotal.toFixed(2);
            }
            updateBalance();
        }

        function updateBalance() {
            const total = parseFloat(document.getElementById('total_amount_input').value) || 0;
            const paid = parseFloat(document.getElementById('paid_amount').value) || 0;
            const balance = total - paid;
            const balanceEl = document.getElementById('balance_amount_text');
            const labelEl = document.getElementById('balance_label');

            if (balance > 0) {
                balanceEl.textContent = fmt(balance);
                balanceEl.className = 'totals-value text-yellow-300';
                labelEl.textContent = 'Balance / Due';
            } else if (balance < 0) {
                balanceEl.textContent = fmt(Math.abs(balance));
                balanceEl.className = 'totals-value text-green-300';
                labelEl.textContent = 'Change Return';
            } else {
                balanceEl.textContent = '0.00';
                balanceEl.className = 'totals-value text-white';
                labelEl.textContent = 'Balance / Due';
            }

            const mPaid = document.getElementById('m-paid-input');
            const mChk  = document.getElementById('m-received-chk');
            const mBal  = document.getElementById('m-balance-txt');
            if (mPaid && document.activeElement !== mPaid) {
                mPaid.value = paid > 0 ? paid.toFixed(2) : '';
            }
            if (mChk) mChk.checked = paid > 0;
            if (mBal) {
                mBal.textContent = fmt(Math.max(0, balance));
                mBal.style.color = balance > 0 ? '#E11D2E' : '#00A651';
            }
            mUpdateModePills(paid, total);
        }

        function quickAddCustomer() {
            const name = document.getElementById('new_customer_name').value.trim();
            const phone = document.getElementById('new_customer_phone').value.trim();
            const email = document.getElementById('new_customer_email')?.value.trim() || '';
            const type = document.getElementById('new_customer_type').value;
            if (!name) {
                toastr.error('Name required.');
                return;
            }

            $.ajax({
                url: "{{ route('customers.quickStore') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    name: name,
                    phone: phone,
                    email: email,
                    type: type
                },
                success: function(response) {
                    if (response.success && response.customer) {
                        const c = response.customer;
                        const opt = new Option(`${c.name} (${c.type})`, c.id, true, true);
                        $(opt).attr('data-phone', c.phone || '').attr('data-email', c.email || '');
                        $('#customer_id').append(opt).trigger('change');
                        document.getElementById('new_customer_name').value = '';
                        document.getElementById('new_customer_phone').value = '';
                        if (document.getElementById('new_customer_email')) document.getElementById('new_customer_email').value = '';
                        document.getElementById('quick-add-customer').classList.add('hidden');
                        toastr.success('Customer added!');
                        focusProductsField();
                    } else {
                        toastr.error(response.message || 'Error.');
                    }
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON?.message || 'Could not add customer.');
                }
            });
        }

        document.getElementById('sale-form').addEventListener('submit', async function(e) {
            if (cart.length === 0) {
                e.preventDefault();
                toastr.error('Cart is empty.');
                return false;
            }
            const totalInput = parseFloat(document.getElementById('total_amount_input').value) || 0;
            if (totalInput <= 0) {
                e.preventDefault();
                toastr.error('Total must be > 0.');
                return false;
            }
            const paidEl = document.getElementById('paid_amount');
            if ((parseFloat(paidEl.value) || 0) > totalInput) paidEl.value = totalInput.toFixed(2);

            const targetAction = e.submitter?.getAttribute('formaction') || this.getAttribute('action') || '';
            const useBtPrint = (e.submitter?.id === 'print-btn' || targetAction.indexOf('sales-store-and-print') !== -1 && targetAction.indexOf('a4') === -1)
                && window.JTThermalPrinter
                && window.JTThermalPrinter.getMode() !== 'browser';

            if (useBtPrint) {
                e.preventDefault();
                const btns = this.querySelectorAll('button[type="submit"]');
                btns.forEach(b => b.disabled = true);
                try {
                    const res = await fetch(targetAction || @json(route('sales.storeAndPrint')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        body: new FormData(this)
                    });
                    const data = await res.json();
                    if (res.ok && data.success && data.receipt) {
                        const locId = document.getElementById('location_id')?.value;
                        cart.forEach(c => {
                            const p = productsData.find(x => Number(x.id) === Number(c.product_id));
                            if (p && p.stock_by_location && locId && p.stock_by_location[locId] !== undefined) {
                                p.stock_by_location[locId] = Math.max(0, (parseFloat(p.stock_by_location[locId]) || 0) - baseQtyOf(c));
                            }
                        });
                        await window.JTThermalPrinter.printReceipt(data.receipt, () => {
                            if (data.print_url) window.location.href = data.print_url;
                        });
                        cart = [];
                        $('#customer_id').val('').trigger('change');
                        $('#paid_amount').val(0);
                        $('#discount').val(0);
                        renderCart();
                        toastr.success(data.message || 'Sale saved & printed!');
                    } else {
                        toastr.error(data.message || 'Sale save nahi ho saki.');
                    }
                } catch (err) {
                    toastr.error('Network error: ' + (err?.message || 'Dobara try karein'));
                } finally {
                    btns.forEach(b => b.disabled = false);
                    allowLeave = false;
                }
                return false;
            }

            allowLeave = true;
            const btns = this.querySelectorAll('button[type="submit"]');
            setTimeout(() => btns.forEach(b => {
                b.disabled = true;
            }), 0);
        });

        function updateClock() {
            const now = new Date();
            let hours = now.getHours();
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12;
            document.getElementById('real-time-clock').innerText = `${hours}:${minutes}:${seconds} ${ampm}`;
        }
        setInterval(updateClock, 1000);
        updateClock();

        // ═══════════════════════════════════════════════════════════════
        // VOICE PROCESSING
        // ═══════════════════════════════════════════════════════════════
        function processVoiceText(text, alternatives = []) {
            const numberMap = {
                'one': 1, 'ek': 1, 'aik': 1, '1': 1,
                'two': 2, 'to': 2, 'too': 2, 'do': 2, '2': 2,
                'three': 3, 'teen': 3, '3': 3,
                'four': 4, 'for': 4, 'char': 4, '4': 4,
                'five': 5, 'panch': 5, 'paanch': 5, '5': 5,
                'six': 6, 'chay': 6, 'che': 6, '6': 6,
                'seven': 7, 'saat': 7, '7': 7,
                'eight': 8, 'aath': 8, '8': 8,
                'nine': 9, 'nau': 9, '9': 9,
                'ten': 10, 'das': 10, '10': 10,
                'eleven': 11, '11': 11, 'twelve': 12, '12': 12,
                'fifteen': 15, '15': 15, 'twenty': 20, '20': 20
            };
            const ignoreWords = ['add', 'karo', 'ka', 'ki', 'ke', 'mujhe', 'chahiye', 'dena', 'de', 'piece', 'pieces', 'pcs', 'box', 'pack', 'packet', 'give', 'me', 'some', 'please'];

            let rawText = String(text || '').toLowerCase().replace(/\band\b|\baur\b|\bplus\b/g, ',');
            let items = rawText.split(',').flatMap(chunk => {
                const c = chunk.trim();
                if (!c) return [];
                return c.split(/\s+(?=(?:\d+(?:\.\d+)?|(?:one|ek|aik|two|do|three|teen|four|char|five|panch|paanch|six|chay|che|seven|saat|eight|aath|nine|nau|ten|das|eleven|twelve|fifteen|twenty))\s+(?!ml|ltr|liter|litre|g|gm|gram|kg|pack|pcs|piece|pieces|inch|cm)\w)/i)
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
                    const regex = new RegExp(`\\b${w}\\b`, 'gi');
                    productName = productName.replace(regex, '').trim();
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
                    let bestProduct = null;
                    let bestScore = 0;
                    productsData.forEach(p => {
                        const pName = (p.name || '').toLowerCase();
                        let score = 0;
                        words.forEach(w => { if (pName.includes(w)) score++; });
                        if (score > bestScore) { bestScore = score; bestProduct = p; }
                    });
                    if (bestProduct) {
                        addProductToVoiceList(bestProduct, quantity, foundItems);
                    } else {
                        notFoundItems.push(productName);
                    }
                }
            });

            if (foundItems.length > 0) {
                voiceCart = foundItems;
                let listHtml = '';
                foundItems.forEach(item => {
                    listHtml += `<div class="voice-product-item"><span>${esc(item.name)}</span><span class="qty-badge">Qty: ${item.quantity}</span></div>`;
                });
                document.getElementById('voice-cart-list').innerHTML = listHtml;
                document.getElementById('voice-modal').classList.add('open');
                if (notFoundItems.length > 0) toastr.warning(`Yeh nahi mile: ${notFoundItems.join(', ')}`);
            } else {
                toastr.error(`"${esc(text)}" se koi product match nahi hua.`);
            }
        }

        function addProductToVoiceList(product, qty, list) {
            const existing = list.find(i => i.product_id === product.id);
            if (existing) existing.quantity += qty;
            else list.push({
                product_id: product.id,
                name: product.name,
                quantity: qty
            });
        }

        function closeVoiceModal() {
            const vm = document.getElementById('voice-modal');
            if (vm) vm.classList.remove('open');
        }

        function cancelVoiceAdd() {
            closeVoiceModal();
            voiceCart = [];
            toastr.info("Cancel ho gaya.");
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
                        const ok = addProductToCart(item.product_id, item.quantity);
                        if (!ok) allAdded = false;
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
            cancelVoiceAdd();
        });

        renderCart();

        // ═══════════════════════════════════════════════════════════════
        // MOBILE POS SYNC HELPERS (<= 900px)
        // (mPayMode upar cart ke sath declare hai — renderCart() is se pehle
        // chalta hai, warna TDZ error se totals/balance ruk jate thay)
        // ═══════════════════════════════════════════════════════════════

        function mOpenSheet(id) {
            document.getElementById(id)?.classList.add('open');
        }
        function mCloseSheet(id) {
            document.getElementById(id)?.classList.remove('open');
        }
        function mSyncMeta() {
            const locEl = document.getElementById('location_id');
            const stEl  = document.getElementById('sale_type');
            const chip  = document.getElementById('m-meta-chip');
            if (!chip || !locEl || !stEl) return;
            const locTxt = locEl.dataset?.name || locEl.options?.[locEl.selectedIndex]?.text || 'Main Warehouse';
            const stTxt  = stEl.value === 'wholesale' ? 'Wholesale' : 'Retail';
            chip.textContent = `${stTxt} · ${locTxt}`;
            const mSt  = document.getElementById('m-saletype-sel');
            if (mSt)  mSt.value = stEl.value;
        }
        function mSetPayMode(mode) {
            mPayMode = mode;
            const total = parseFloat(document.getElementById('total_amount_input').value) || 0;
            if (mode === 'cash') {
                document.getElementById('paid_amount').value = total.toFixed(2);
            } else {
                document.getElementById('paid_amount').value = '';
            }
            updateBalance();
        }
        function mUpdateModePills(paid, total) {
            const cBtn = document.getElementById('m-pill-credit');
            const kBtn = document.getElementById('m-pill-cash');
            if (!cBtn || !kBtn) return;
            const isCash = (mPayMode === 'cash' && paid >= total) || (total > 0 && paid >= total);
            cBtn.className = 'm-toggle-btn' + (!isCash ? ' active-credit' : '');
            kBtn.className = 'm-toggle-btn' + (isCash ? ' active-cash' : '');
        }
        function mToggleReceived(checked) {
            const total = parseFloat(document.getElementById('total_amount_input').value) || 0;
            if (checked) {
                mPayMode = 'cash';
                document.getElementById('paid_amount').value = total.toFixed(2);
            } else {
                mPayMode = 'credit';
                document.getElementById('paid_amount').value = '';
            }
            updateBalance();
        }
        function mOnPaidInput(val) {
            const v = parseFloat(val) || 0;
            mPayMode = v > 0 ? 'custom' : 'credit';
            document.getElementById('paid_amount').value = v;
            updateBalance();
        }
        function mQuickPay(amount) {
            if (amount === 'exact') {
                mSetPayMode('cash');
            } else if (amount === 0) {
                mSetPayMode('credit');
            } else {
                mPayMode = 'custom';
                document.getElementById('paid_amount').value = amount;
                updateBalance();
            }
        }
        function mEditDiscount() {
            mOpenSheet('m-settings-sheet');
            setTimeout(() => document.getElementById('m-disc-input')?.focus(), 100);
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
            document.getElementById('customer_phone').value = phone || '';
            document.getElementById('customer_email').value = email || '';
            const mPhone = document.getElementById('m-customer-phone');
            const mEmail = document.getElementById('m-email-input');
            const mLabel = document.getElementById('m-customer-label');
            const mBal   = document.getElementById('m-party-bal');
            if (mPhone) mPhone.value = phone || '';
            if (mEmail) mEmail.value = email || '';
            if (mLabel) mLabel.textContent = name || 'Walk-in Customer';
            if (mBal)   mBal.textContent = 'Rs. ' + fmt(due || 0);
            mCloseSheet('m-customer-sheet');
            focusProductsField();
        }
        function mQuickAddCustomer() {
            const name = document.getElementById('m-new-cname').value.trim();
            const phone = document.getElementById('m-new-cphone').value.trim();
            const type = document.getElementById('m-new-ctype').value;
            if (!name) { toastr.error('Customer name required.'); return; }
            $.ajax({
                url: "{{ route('customers.quickStore') }}",
                type: 'POST',
                data: { _token: "{{ csrf_token() }}", name, phone, type },
                success: function(res) {
                    if (res.success && res.customer) {
                        const c = res.customer;
                        const opt = new Option(`${c.name} (${c.type})`, c.id, true, true);
                        $(opt).attr('data-phone', c.phone || '').attr('data-email', '').attr('data-due', 0);
                        $('#customer_id').append(opt).trigger('change');
                        mSelectCustomer(c.id, c.name, c.phone || '', '', 0);
                        document.getElementById('m-new-cname').value = '';
                        document.getElementById('m-new-cphone').value = '';
                        document.getElementById('m-qa-cust').classList.add('hidden');
                        toastr.success('Customer added!');
                    }
                },
                error: function(xhr) { toastr.error(xhr.responseJSON?.message || 'Error.'); }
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
            const saleType = document.getElementById('sale_type').value;
            const rows = productsData.filter(p => !term || (p.name || '').toLowerCase().includes(term) || (p.sku || '').toLowerCase().includes(term));
            if (rows.length === 0) {
                container.innerHTML = `<div class="py-6 text-center text-xs font-bold text-slate-400">No items found</div>`;
                return;
            }
            container.innerHTML = rows.slice(0, 60).map(p => {
                const avail = getCurrentStock(p);
                const price = saleType === 'retail' ? p.retail_price : p.wholesale_price;
                const unit  = saleType === 'retail' ? p.unit : p.wholesale_unit;
                return `<div class="py-2.5 px-1 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-extrabold text-[#0A2540] truncate">${esc(p.name)}</div>
                        <div class="text-[11px] font-semibold text-slate-500">Rate: Rs. ${fmt(price)} / ${esc(unit)} · Stock: <strong style="color:${avail > 0 ? '#00A651' : '#E11D2E'}">${avail} ${esc(p.unit)}${(parseFloat(p.unit_size) || 1) > 1 ? ' (' + Math.floor(avail / (parseFloat(p.unit_size) || 1)) + ' ' + esc(p.wholesale_unit) + ')' : ''}</strong></div>
                    </div>
                    <button type="button" onclick="mCloseSheet('m-item-sheet'); openQtyPopup(${p.id});"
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
                if (addLbl) addLbl.innerHTML = 'Add Items <span class="font-normal text-slate-400">(Tap to pick)</span>';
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
                    ${qtyInfoHtml(item)}
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Item Subtotal</span>
                        <span class="font-bold text-[#0A2540] tabular-nums">${item.quantity} × ${fmt(item.price)} = Rs. ${fmt(item.total)}</span>
                    </div>
                    <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                        <span class="text-[11px] font-bold text-slate-400">${esc(item.unit || '')} · Stock: ${item.available}</span>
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
        function mSubmitSale(redirectAfter, actionUrl) {
            document.getElementById('redirect_after').value = redirectAfter || 'create';
            const form = document.getElementById('sale-form');
            form.action = actionUrl;
            form.requestSubmit();
        }
        function mToggleVoice(btn) {
            if (window._voiceController) {
                window._voiceController.toggle();
            } else {
                toastr.warning('Is browser me Voice POS support nahi hai — Google Chrome (HTTPS) use karein.');
            }
        }
        (function initMobileSync() {
            mSyncMeta();
            const preCid = new URLSearchParams(window.location.search).get('customer_id');
            if (preCid) {
                const opt = $('#customer_id option[value="' + preCid + '"]');
                if (opt.length) {
                    mSelectCustomer(preCid, opt.text().replace(/\s*\([^)]*\)\s*$/, ''), opt.data('phone') || '', opt.data('email') || '', opt.data('due') || 0);
                }
            }
            $('#customer_id').on('change', function() {
                const sel = $(this).find(':selected');
                const val = $(this).val();
                const mPhone = document.getElementById('m-customer-phone');
                const mLabel = document.getElementById('m-customer-label');
                const mBal   = document.getElementById('m-party-bal');
                if (mPhone) mPhone.value = sel.data('phone') || '';
                if (mLabel) mLabel.textContent = val ? sel.text().replace(/\s*\([^)]*\)\s*$/, '') : 'Walk-in Customer';
                if (mBal)   mBal.textContent = 'Rs. ' + fmt(sel.data('due') || 0);
            });
        })();
    </script>

    @if($posMainOfflineEnabled)
        <script src="{{ asset('js/main-offline.js') }}?v=4"></script>
    @endif
</body>

</html>