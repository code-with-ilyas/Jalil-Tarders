@php
    $brand = \App\Models\SiteSetting::brandContext($customer->tenant_id ?? null);
    $fmt = fn ($n) => abs($n - round($n)) < 0.01 ? number_format($n, 0) : number_format($n, 2);
    $isNil = $dueAmount <= 0.01;
@endphp
<!DOCTYPE html>
<html lang="ur">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>کھاتہ اسٹیٹمنٹ — {{ $customer->name }} | {{ $brand['full_name'] }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ route('favicon.circle') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Noto Naskh Arabic', 'Figtree', 'Segoe UI', Tahoma, sans-serif;
            background: #F1F5F9;
            color: #0A2540;
            min-height: 100vh;
            padding: 18px 12px 44px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .shell {
            width: 100%;
            max-width: 680px;
        }

        /* Top Action Ribbon */
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }
        .top-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .pill-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 14px;
            border-radius: 11px;
            font-family: 'Noto Naskh Arabic', 'Figtree', sans-serif;
            font-size: 13px;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
            border: 1.5px solid transparent;
            transition: transform 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }
        .pill-btn:hover { transform: translateY(-1px); }
        .pill-navy { background: #0A2540; color: #ffffff; box-shadow: 0 6px 14px -4px rgba(10,37,64,0.28); }
        .pill-navy:hover { background: #123A62; }
        .pill-light { background: #ffffff; color: #0A2540; border-color: #cbd5e1; }
        .pill-light:hover { background: #f8fafc; }
        .pill-green { background: #00A651; color: #ffffff; box-shadow: 0 6px 14px -4px rgba(0,166,81,0.32); }
        .pill-green:hover { background: #008A43; }
        .pill-crimson { background: #E11D2E; color: #ffffff; box-shadow: 0 6px 14px -4px rgba(225,29,46,0.28); }
        .pill-crimson:hover { background: #B80A1A; }

        /* Capture Card — Digital Khata Slip */
        .slip-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 22px 45px -16px rgba(10, 37, 64, 0.22);
            overflow: hidden;
        }
        .brand-accent-bar {
            height: 5px;
            background: linear-gradient(90deg, #0A2540 0%, #E11D2E 50%, #00A651 100%);
        }
        .hero-head {
            direction: rtl;
            background: linear-gradient(135deg, #061729 0%, #0A2540 60%, #123A62 100%);
            padding: 20px 24px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .brand-id {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
        }
        .logo-frame {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            background: #ffffff;
            border: 2px solid rgba(255,255,255,0.35);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 8px 18px rgba(0,0,0,0.22);
        }
        .logo-frame img { width: 100%; height: 100%; object-fit: cover; }
        .brand-name {
            font-size: 20px;
            font-weight: 900;
            line-height: 1.25;
            color: #ffffff;
        }
        .brand-contact {
            font-family: 'Figtree', sans-serif;
            font-size: 11.5px;
            font-weight: 700;
            color: #cbd5e1;
            margin-top: 4px;
        }
        .doc-badge {
            text-align: left;
            direction: rtl;
        }
        .doc-pill {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 999px;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.22);
            color: #6ee7b7;
            font-size: 14px;
            font-weight: 800;
        }
        .doc-date {
            font-family: 'Figtree', sans-serif;
            font-size: 11.5px;
            font-weight: 700;
            color: #cbd5e1;
            margin-top: 5px;
            direction: ltr;
        }

        /* Slip Inner Body */
        .slip-inner {
            padding: 20px 24px 22px;
        }

        /* Customer Identity Row (RTL Urdu) */
        .cust-banner {
            direction: rtl;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            background: #F8FAFC;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 13px 16px;
            margin-bottom: 16px;
        }
        .cust-title {
            font-size: 17px;
            font-weight: 800;
            color: #0A2540;
        }
        .cust-meta {
            font-size: 13px;
            font-weight: 700;
            color: #475569;
            margin-top: 2px;
        }
        .status-chip {
            padding: 5px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 800;
        }
        .status-chip.due { background: #fef2f2; color: #E11D2E; border: 1px solid #fecaca; }
        .status-chip.nil { background: #ecfdf5; color: #00A651; border: 1px solid #a7f3d0; }

        /* 3 Mini Financial KPIs (RTL Urdu) */
        .kpi-row {
            direction: rtl;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 18px;
        }
        .kpi-box {
            border-radius: 12px;
            padding: 11px 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            text-align: center;
        }
        .kpi-box.k-total { border-top: 3px solid #0A2540; background: #f8fafc; }
        .kpi-box.k-paid  { border-top: 3px solid #00A651; background: #f0fdf4; }
        .kpi-box.k-due   { border-top: 3px solid #E11D2E; background: #fff5f5; }
        .kpi-box.k-nil   { border-top: 3px solid #00A651; background: #f0fdf4; }
        .kpi-lbl {
            font-size: 13.5px;
            font-weight: 800;
            color: #475569;
        }
        .kpi-val {
            font-size: 15.5px;
            font-weight: 900;
            margin-top: 3px;
            font-variant-numeric: tabular-nums;
        }
        .k-total .kpi-val { color: #0A2540; }
        .k-paid .kpi-val { color: #00A651; }
        .k-due .kpi-val { color: #E11D2E; }
        .k-nil .kpi-val { color: #00A651; }

        /* Real Pro Fixed-Layout 4-Sided Pure Urdu Register Table (exact th = td alignment) */
        .table-frame {
            border: 2px solid #0A2540;
            border-radius: 12px;
            overflow: hidden;
        }
        .ledger-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            background: #ffffff;
        }
        .ledger-table thead tr {
            background: #0A2540;
            color: #ffffff;
            border-bottom: 2.5px solid #E11D2E;
        }
        .ledger-table th {
            width: 33.3333%;
            padding: 11px 8px;
            font-family: 'Noto Naskh Arabic', 'Segoe UI', Tahoma, sans-serif;
            font-size: 16px;
            font-weight: 800;
            text-align: center;
            vertical-align: middle;
            border-left: 1.5px solid rgba(255, 255, 255, 0.45);
            border-right: 1.5px solid rgba(255, 255, 255, 0.45);
        }
        .ledger-table td {
            width: 33.3333%;
            padding: 10px 8px;
            border: 1.5px solid #0A2540;
            font-size: 14px;
            text-align: center;
            vertical-align: middle;
            font-variant-numeric: tabular-nums;
        }
        .ledger-table tbody tr:nth-child(even) { background: #F8FAFC; }
        .ledger-table tbody tr.opening-row { background: #eff6ff; }
        .td-date {
            font-family: ui-monospace, 'Figtree', Menlo, monospace;
            font-weight: 800;
            color: #0A2540;
            direction: ltr;
        }
        .td-pay { font-weight: 900; color: #00A651; font-family: 'Figtree', sans-serif; }
        .td-pay.is-dash { color: #64748b; }
        .td-rem { font-weight: 900; color: #0A2540; font-family: 'Figtree', sans-serif; }
        .td-rem.is-due { color: #E11D2E; }
        .td-rem.is-nil {
            color: #00A651;
            font-family: 'Noto Naskh Arabic', sans-serif;
        }

        /* Polite Closing Banner Inside Slip */
        .closing-note {
            direction: rtl;
            margin-top: 16px;
            padding: 12px 16px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .closing-note.due { background: #fff5f5; border: 1px solid #fecaca; }
        .closing-note.nil { background: #f0fdf4; border: 1px solid #bbf7d0; }
        .closing-urdu {
            font-size: 15px;
            font-weight: 700;
            color: #0A2540;
            flex: 1;
        }
        .closing-amount {
            font-size: 18px;
            font-weight: 900;
            font-variant-numeric: tabular-nums;
        }
        .closing-note.due .closing-amount { color: #E11D2E; }
        .closing-note.nil .closing-amount { color: #00A651; }

        .slip-foot {
            direction: rtl;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            flex-wrap: wrap;
        }

        /* Control Panel Below Card */
        .action-panel {
            margin-top: 16px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 18px;
            box-shadow: 0 8px 20px -10px rgba(10,37,64,0.12);
        }
        .action-grid {
            direction: rtl;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .span-2 { grid-column: span 2; }

        /* WhatsApp SMS Card */
        .sms-box {
            margin-top: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-right: 4px solid #00A651;
            border-radius: 14px;
            padding: 14px 16px;
        }
        .sms-head {
            direction: rtl;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 8px;
        }
        .sms-tag {
            font-size: 12.5px;
            font-weight: 800;
            color: #00A651;
        }
        .sms-edit-btn {
            background: none;
            border: none;
            font-family: 'Noto Naskh Arabic', sans-serif;
            font-size: 12.5px;
            font-weight: 800;
            color: #0A2540;
            text-decoration: underline;
            cursor: pointer;
        }
        #urdu-preview-box {
            direction: rtl;
            text-align: right;
            font-family: 'Noto Naskh Arabic', 'Segoe UI', Tahoma, sans-serif;
            font-size: 14.5px;
            line-height: 1.9;
            color: #0A2540;
            white-space: pre-wrap;
            unicode-bidi: plaintext;
        }
        #urdu-preview-box .wa-mono-block {
            display: inline-block;
            direction: ltr;
            text-align: left;
            font-family: ui-monospace, 'Cascadia Mono', 'Consolas', 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.45;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 8px 10px;
            margin: 4px 0;
            white-space: pre;
            overflow-x: auto;
            max-width: 100%;
            color: #0A2540;
        }
        .custom-textarea {
            width: 100%;
            margin-top: 10px;
            padding: 12px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-family: 'Noto Naskh Arabic', 'Segoe UI', Tahoma, sans-serif;
            font-size: 14.5px;
            line-height: 1.9;
            direction: rtl;
            text-align: right;
            color: #0A2540;
            min-height: 220px;
            outline: none;
        }
        .custom-textarea:focus { border-color: #00A651; }

        .phone-warn {
            direction: rtl;
            margin-top: 12px;
            padding: 10px 14px;
            border-radius: 10px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        }

        @media (max-width: 520px) {
            body { padding: 12px 8px 34px; }
            .hero-head, .slip-inner, .slip-foot { padding-left: 14px; padding-right: 14px; }
            .kpi-row { gap: 7px; }
            .kpi-val { font-size: 13.5px; }
            .ledger-table th { font-size: 14px; padding: 9px 6px; }
            .ledger-table td { font-size: 13px; padding: 8px 6px; }
            .action-grid { grid-template-columns: 1fr; }
            .span-2 { grid-column: span 1; }
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .no-print { display: none !important; }
            .slip-card { box-shadow: none; border: 1px solid #cbd5e1; }
        }
    </style>
</head>
<body>
    <div class="shell">
        {{-- TOP NAVIGATION & QUICK ACTIONS (100% URDU) --}}
        <div class="top-bar no-print">
            <div class="top-group">
                <a href="{{ route('baqaya.index') }}" class="pill-btn pill-navy">
                    ← واپس جائیں
                </a>
                <a href="{{ route('baqaya.show', $customer) }}" class="pill-btn pill-light">
                    مکمل کھاتہ تفصیل
                </a>
            </div>
            <div class="top-group">
                <button type="button" onclick="shareSlipImageMobile()" id="share-top-btn" class="pill-btn pill-green">
                    📲 تصویر بھیجیں
                </button>
                <button type="button" onclick="downloadSlipImage()" id="dl-img-top-btn" class="pill-btn pill-crimson">
                    📸 تصویر محفوظ کریں
                </button>
            </div>
        </div>

        {{-- CAPTURE CARD: PURE URDU KHATA SLIP --}}
        <div class="slip-card" id="khata-capture-area">
            <div class="brand-accent-bar"></div>

            <div class="hero-head">
                <div class="brand-id">
                    <div class="logo-frame">
                        @if($brand['logo_url'])
                            <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['full_name'] }}"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <span style="display:none;color:#0A2540;font-weight:900;font-size:18px;width:100%;height:100%;align-items:center;justify-content:center;">{{ $brand['initials'] }}</span>
                        @else
                            <span style="color:#0A2540;font-weight:900;font-size:18px;">{{ $brand['initials'] }}</span>
                        @endif
                    </div>
                    <div>
                        <div class="brand-name">{{ $brand['full_name'] }}</div>
                        @if($brand['phone'] || $brand['address'])
                            <div class="brand-contact">{{ collect([$brand['phone'], $brand['address']])->filter()->implode(' · ') }}</div>
                        @endif
                    </div>
                </div>

                <div class="doc-badge">
                    <span class="doc-pill">کھاتہ / بقایا اسٹیٹمنٹ</span>
                    <div class="doc-date">{{ now()->format('d-m-Y') }}</div>
                </div>
            </div>

            <div class="slip-inner">
                <div class="cust-banner">
                    <div>
                        <div class="cust-title">نام: {{ $customer->name }}</div>
                        <div class="cust-meta">موبائل نمبر: {{ $customer->phone ?? 'درج نہیں' }}</div>
                    </div>
                    <span class="status-chip {{ $isNil ? 'nil' : 'due' }}">
                        {{ $isNil ? 'حساب کلیئر ✓' : 'بقایا واجب الادا' }}
                    </span>
                </div>

                <div class="kpi-row">
                    <div class="kpi-box k-total">
                        <div class="kpi-lbl">کل بل</div>
                        <div class="kpi-val">{{ $fmt($totalBilled) }} روپے</div>
                    </div>
                    <div class="kpi-box k-paid">
                        <div class="kpi-lbl">کل وصولی</div>
                        <div class="kpi-val">{{ $fmt($totalPaid) }} روپے</div>
                    </div>
                    <div class="kpi-box {{ $isNil ? 'k-nil' : 'k-due' }}">
                        <div class="kpi-lbl">{{ $isNil ? 'حساب' : 'موجودہ بقایا' }}</div>
                        <div class="kpi-val">{{ $isNil ? 'کلیئر ✓' : ($fmt($dueAmount) . ' روپے') }}</div>
                    </div>
                </div>

                {{-- RTL Table: Right = تاریخ | Middle = وصول | Left = بقایاجات (100% aligned th & td) --}}
                <div class="table-frame">
                    <table class="ledger-table" dir="rtl">
                        <thead>
                            <tr>
                                <th>تاریخ</th>
                                <th>وصول</th>
                                <th>بقایاجات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ledgerRows as $row)
                                <tr class="{{ !empty($row['is_opening']) ? 'opening-row' : '' }}">
                                    <td class="td-date">{{ $row['date'] }}</td>
                                    <td class="td-pay {{ $row['payment'] === null ? 'is-dash' : '' }}">
                                        {{ $row['payment'] === null ? '—' : $fmt($row['payment']) }}
                                    </td>
                                    <td class="td-rem {{ $row['is_nil'] ? 'is-nil' : ($loop->last ? 'is-due' : '') }}">
                                        {{ $row['is_nil'] ? 'کلیئر ✓' : $fmt($row['remaining']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="td-date">{{ now()->format('j-n-y') }}</td>
                                    <td class="td-pay is-dash">—</td>
                                    <td class="td-rem is-nil">کلیئر ✓</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="closing-note {{ $isNil ? 'nil' : 'due' }}">
                    <div class="closing-urdu">
                        @if($isNil)
                            آپ کا {{ $brand['full_name'] }} کا تمام حساب کلیئر ہو چکا ہے۔ شکریہ!
                        @else
                            آپ کے کل بقایا <strong>{{ $fmt($dueAmount) }}/-</strong> روپے ہیں۔ شکریہ!
                        @endif
                    </div>
                    <div class="closing-amount">
                        {{ $isNil ? 'کلیئر ✓' : ($fmt($dueAmount) . ' روپے') }}
                    </div>
                </div>
            </div>

            <div class="slip-foot">
                <span>{{ $brand['full_name'] }} · {{ $brand['phone'] ?: $brand['email'] }}</span>
                <span style="direction:ltr;">{{ now()->format('d-m-y h:i A') }}</span>
            </div>
        </div>

        {{-- RESPONSIVE URDU ACTION DOCK & SMS PREVIEW --}}
        <div class="action-panel no-print">
            @if(!$waPhone)
                <div class="phone-warn" style="margin-bottom: 12px;">
                    کسٹمر کا موبائل نمبر درج نہیں ہے — براہِ کرم کسٹمر پروفائل میں نمبر شامل کریں۔
                </div>
            @endif

            <div class="action-grid">
                <button type="button" onclick="shareSlipImageMobile()" id="share-img-btn" class="pill-btn pill-green span-2">
                    📲 واٹس ایپ پر کھاتہ تصویر بھیجیں
                </button>

                @if($waPhone)
                    <button type="button" onclick="sendWhatsAppText()" class="pill-btn pill-navy">
                        💬 واٹس ایپ پر اردو میسج بھیجیں
                    </button>
                @else
                    <button type="button" disabled class="pill-btn pill-light" style="opacity:0.5;cursor:not-allowed;">
                        موبائل نمبر موجود نہیں
                    </button>
                @endif

                <button type="button" onclick="copySlipImage()" id="copy-img-btn" class="pill-btn pill-light">
                    📋 تصویر کاپی کریں
                </button>

                <button type="button" onclick="downloadSlipImage()" id="dl-img-btn" class="pill-btn pill-crimson">
                    📸 تصویر ڈاؤن لوڈ کریں
                </button>

                <button type="button" onclick="window.print()" class="pill-btn pill-light">
                    🖨️ پرنٹ کریں
                </button>

                <button type="button" onclick="copyUrduText()" id="copy-btn" class="pill-btn pill-light">
                    📄 اردو میسج کاپی کریں
                </button>

                <a href="{{ route('baqaya.index') }}" class="pill-btn pill-light">
                    ← بقایا فہرست پر واپس جائیں
                </a>
            </div>

            <div class="sms-box">
                <div class="sms-head">
                    <span class="sms-tag">واٹس ایپ اردو میسج پری ویو</span>
                    <button type="button" class="sms-edit-btn" onclick="toggleEditor()">✎ تحریر تبدیل کریں</button>
                </div>
                <div id="urdu-preview-box">{{ $urduText }}</div>
                <textarea id="wa-message-input" class="custom-textarea" style="display: none;">{{ $urduText }}</textarea>
            </div>
        </div>
    </div>

    <script>
        async function buildSlipPngBlob() {
            const target = document.getElementById('khata-capture-area');
            if (!target || typeof html2canvas === 'undefined') return null;
            const canvas = await html2canvas(target, {
                scale: 2.5,
                useCORS: true,
                backgroundColor: '#ffffff'
            });
            return new Promise(res => canvas.toBlob(res, 'image/png'));
        }

        async function shareSlipImageMobile() {
            const btn = document.getElementById('share-img-btn');
            const topBtn = document.getElementById('share-top-btn');
            if (btn) btn.textContent = 'تصویر تیار ہو رہی ہے...';
            if (topBtn) topBtn.textContent = 'تیاری جاری ہے...';
            try {
                const blob = await buildSlipPngBlob();
                if (!blob) { window.print(); return; }
                const safeName = @json(\Illuminate\Support\Str::slug($customer->name ?: 'customer'));
                const file = new File([blob], `khata-slip-${safeName}.png`, { type: 'image/png' });

                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    await navigator.share({
                        files: [file],
                        title: @json($customer->name . ' — کھاتہ اسٹیٹمنٹ'),
                        text: document.getElementById('wa-message-input')?.value || ''
                    });
                } else {
                    await copySlipImage();
                }
            } catch (e) {
                if (e && e.name !== 'AbortError') {
                    await downloadSlipImage();
                }
            } finally {
                if (btn) btn.textContent = '📲 واٹس ایپ پر کھاتہ تصویر بھیجیں';
                if (topBtn) topBtn.textContent = '📲 تصویر بھیجیں';
            }
        }

        async function copySlipImage() {
            const btn = document.getElementById('copy-img-btn');
            if (btn) btn.textContent = 'کاپی ہو رہی ہے...';
            try {
                const blob = await buildSlipPngBlob();
                if (!blob) { window.print(); return; }
                if (navigator.clipboard && window.ClipboardItem) {
                    await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
                    if (btn) btn.textContent = '✓ تصویر کاپی ہو گئی (پیسٹ کریں)';
                    setTimeout(() => { if (btn) btn.textContent = '📋 تصویر کاپی کریں'; }, 3000);
                } else {
                    await downloadSlipImage();
                }
            } catch (e) {
                await downloadSlipImage();
            }
        }

        async function downloadSlipImage() {
            const topBtn = document.getElementById('dl-img-top-btn');
            const botBtn = document.getElementById('dl-img-btn');
            if (topBtn) topBtn.textContent = 'محفوظ ہو رہی ہے...';
            if (botBtn) botBtn.textContent = 'محفوظ ہو رہی ہے...';
            try {
                const blob = await buildSlipPngBlob();
                if (!blob) { window.print(); return; }
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                const safeName = @json(\Illuminate\Support\Str::slug($customer->name ?: 'customer'));
                link.download = `khata-slip-${safeName}-{{ now()->format('d-m-y') }}.png`;
                link.href = url;
                link.click();
                setTimeout(() => URL.revokeObjectURL(url), 2000);
            } finally {
                if (topBtn) topBtn.textContent = '📸 تصویر محفوظ کریں';
                if (botBtn) botBtn.textContent = '📸 تصویر ڈاؤن لوڈ کریں';
            }
        }

        function toggleEditor() {
            const box = document.getElementById('wa-message-input');
            box.style.display = box.style.display === 'none' ? 'block' : 'none';
        }

        function escapeHtml(str) {
            return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        function renderUrduPreview(rawText) {
            const preview = document.getElementById('urdu-preview-box');
            if (!preview) return;
            const parts = rawText.split(/```([\s\S]*?)```/g);
            preview.innerHTML = parts.map((part, idx) => {
                if (idx % 2 === 1) {
                    return `<pre class="wa-mono-block">${escapeHtml(part)}</pre>`;
                }
                return escapeHtml(part).replace(/\*(.*?)\*/g, '<strong>$1</strong>');
            }).join('');
        }

        document.addEventListener('DOMContentLoaded', function () {
            const ta = document.getElementById('wa-message-input');
            if (ta) renderUrduPreview(ta.value);
        });

        document.getElementById('wa-message-input')?.addEventListener('input', function () {
            renderUrduPreview(this.value);
        });

        function sendWhatsAppText() {
            const phone = @json($waPhone);
            if (!phone) return;
            const text = document.getElementById('wa-message-input').value;
            window.open('https://api.whatsapp.com/send?phone=' + encodeURIComponent(phone) + '&text=' + encodeURIComponent(text), '_blank');
        }

        async function copyUrduText() {
            const text = document.getElementById('wa-message-input').value;
            const btn = document.getElementById('copy-btn');
            try {
                await navigator.clipboard.writeText(text);
            } catch (e) {
                const ta = document.getElementById('wa-message-input');
                ta.style.display = 'block';
                ta.select();
                document.execCommand('copy');
            }
            btn.textContent = '✓ کاپی ہو گیا!';
            setTimeout(() => { btn.textContent = '📄 اردو میسج کاپی کریں'; }, 2000);
        }
    </script>
</body>
</html>
