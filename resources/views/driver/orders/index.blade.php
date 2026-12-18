<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-2">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">Mere Orders</h2>
                <p class="text-sm text-slate-500">Shop orders jo aap ne liye hain — status yahan nazar ayega</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('driver.dashboard') }}" class="px-4 py-2 bg-white border-2 border-slate-200 hover:bg-gray-50 text-[#0A2540] rounded-lg font-bold text-sm transition">Dashboard</a>
                <a href="{{ route('driver.orders.create') }}" class="px-4 py-2 bg-[#00A651] hover:bg-[#007A3D] text-white rounded-lg font-black text-sm shadow-md shadow-green-200 transition">+ Naya Order Lo</a>
            </div>
        </div>
    </x-slot>

    <div class="lg:hidden bg-white border-b border-slate-200 px-3.5 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('driver.dashboard') }}" class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <div class="text-base font-black text-[#0A2540] leading-tight">Mere Orders</div>
                <div class="text-[11px] font-semibold text-slate-500">Shop orders aur un ka status</div>
            </div>
        </div>
        <a href="{{ route('driver.orders.create') }}" class="px-3 py-1.5 rounded-full bg-[#00A651] text-white text-xs font-black">+ Naya Order</a>
    </div>

    <div class="py-4 lg:py-8 bg-[#F1F5F9] lg:-m-6 lg:p-6 px-3.5 pb-24 lg:pb-6 rounded-xl">
        <div class="max-w-3xl mx-auto">
            @if(session('success'))
                <div class="mb-4 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
            @endif

            <div id="so-offline-note" class="hidden mb-4 bg-amber-50 border-l-4 border-amber-500 text-amber-800 px-4 py-3 rounded-lg font-semibold text-sm">
                Aap offline hain — yeh aakhri sync tak ke orders hain. Naye orders net aate hi admin ko mil jayenge.
            </div>

            {{-- Summary cards --}}
            <div class="grid grid-cols-3 gap-3 mb-4">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-3.5 text-center">
                    <div id="so-sum-today" class="text-xl font-black text-[#0A2540]">{{ $summary['todayCount'] }}</div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">Aaj ke orders</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-3.5 text-center">
                    <div id="so-sum-pending" class="text-xl font-black text-[#E11D2E]">{{ $summary['pendingCount'] }}</div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">Confirm baqi</div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-3.5 text-center">
                    <div id="so-sum-value" class="text-xl font-black text-[#00A651]">Rs {{ number_format($summary['todayValue']) }}</div>
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">Aaj ki value</div>
                </div>
            </div>

            {{-- Tabs --}}
            <div class="flex gap-2 mb-4" id="so-tabs">
                <button type="button" data-tab="all" class="so-tab flex-1 py-2.5 rounded-xl text-sm font-black bg-[#0A2540] text-white">Sab</button>
                <button type="button" data-tab="pending" class="so-tab flex-1 py-2.5 rounded-xl text-sm font-black bg-white border border-slate-200 text-slate-600">Pending</button>
                <button type="button" data-tab="confirm" class="so-tab flex-1 py-2.5 rounded-xl text-sm font-black bg-white border border-slate-200 text-slate-600">Confirm</button>
                <button type="button" data-tab="delivered" class="so-tab flex-1 py-2.5 rounded-xl text-sm font-black bg-white border border-slate-200 text-slate-600">Delivered</button>
            </div>

            {{-- Orders list (server-rendered; offline par JS local records se dobara banata hai) --}}
            <div id="driver-orders-list" class="space-y-3">
                @forelse($orders as $order)
                    @php
                        $group = match($order->status) {
                            'pending' => 'pending',
                            'confirmed', 'dispatched' => 'confirm',
                            'delivered' => 'delivered',
                            default => 'cancelled',
                        };
                        $hint = match($order->status) {
                            'pending' => 'Admin ke confirm ka intezar',
                            'confirmed' => $order->delivery_date ? 'Delivery: ' . $order->delivery_date->format('d M Y') : 'Confirm ho gaya hai',
                            'dispatched' => 'Godam se nikal gaya',
                            'delivered' => $order->convertedSale ? 'Sale ' . $order->convertedSale->invoice_no . ' ban gayi' : 'Pohanch gaya',
                            'cancelled' => $order->cancelled_reason ?? 'Cancel ho gaya',
                            default => '',
                        };
                    @endphp
                    <a href="{{ route('driver.orders.show', $order) }}"
                       data-group="{{ $group }}" data-order-id="{{ $order->id }}"
                       class="so-card block bg-white rounded-2xl border border-slate-200 shadow-sm p-4 hover:border-[#00A651] transition">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-black text-[#0A2540] truncate">{{ $order->customer?->name }}</div>
                                <div class="text-xs font-semibold text-slate-500">{{ $order->order_no }} · {{ $order->created_at->diffForHumans() }}</div>
                            </div>
                            <span class="shrink-0 text-[11px] font-black px-2.5 py-1 rounded-full {{ $order->statusBadgeClass() }}">
                                {{ $order->status === 'pending' ? '● ' : '' }}{{ strtoupper($order->statusLabel()) }}{{ $order->status === 'delivered' ? ' ✓' : '' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between mt-2.5 text-sm">
                            <span class="font-semibold text-slate-600">{{ $order->itemsCount() }} items · {{ rtrim(rtrim(number_format($order->totalPieces(), 2), '0'), '.') }} pcs</span>
                            <span class="font-black text-[#0A2540]">Rs {{ number_format((float) $order->total) }}</span>
                        </div>
                        <div class="text-xs font-semibold text-slate-500 mt-1">{{ $hint }}</div>
                    </a>
                @empty
                    <div id="so-empty" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center">
                        <div class="text-4xl mb-2">🧾</div>
                        <div class="font-black text-[#0A2540]">Abhi koi order nahi liya</div>
                        <p class="text-sm text-slate-500 font-semibold mt-1">Shop se pehla order lein — admin ko foran nazar ayega.</p>
                    </div>
                @endforelse
            </div>

            <div id="so-empty-filter" class="hidden bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center">
                <div class="font-black text-[#0A2540]">Is tab mein koi order nahi</div>
                <p class="text-sm text-slate-500 font-semibold mt-1">Doosra tab chun kar dekhein.</p>
            </div>

            <a href="{{ route('driver.orders.create') }}"
               class="mt-5 block text-center bg-[#00A651] hover:bg-[#007A3D] text-white font-black text-base py-4 rounded-2xl shadow-md shadow-green-200 transition">
                ＋ Naya Order Lo
            </a>
        </div>
    </div>

    @push('scripts')
    <script>
    (function () {
        var listEl = document.getElementById('driver-orders-list');
        var activeTab = 'all';

        var BADGES = {
            pending:    'bg-red-100 text-red-700',
            confirmed:  'bg-blue-100 text-blue-700',
            dispatched: 'bg-amber-100 text-amber-700',
            delivered:  'bg-green-100 text-green-700',
            cancelled:  'bg-slate-200 text-slate-500'
        };
        var LABELS = { pending: '● NAYA', confirmed: 'CONFIRM ✓', dispatched: 'DISPATCH 🚚', delivered: 'DELIVERED ✓', cancelled: 'CANCELLED' };

        function esc(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        function fmtMoney(n) {
            return 'Rs ' + Number(n || 0).toLocaleString('en-PK', { maximumFractionDigits: 0 });
        }

        function relTime(ms) {
            if (!ms) return '';
            var diff = Date.now() - ms;
            var min = Math.floor(diff / 60000);
            if (min < 1) return 'abhi';
            if (min < 60) return min + ' min pehle';
            var hr = Math.floor(min / 60);
            if (hr < 24) return hr + ' ghante pehle';
            var d = new Date(ms);
            var today = new Date(); today.setHours(0,0,0,0);
            var day = new Date(d); day.setHours(0,0,0,0);
            var days = Math.round((today - day) / 86400000);
            if (days === 1) return 'kal';
            if (days > 1 && days < 7) return days + ' din pehle';
            return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        function groupOf(status) {
            if (status === 'pending') return 'pending';
            if (status === 'confirmed' || status === 'dispatched') return 'confirm';
            if (status === 'delivered') return 'delivered';
            return 'cancelled';
        }

        function hintOf(r) {
            if (r.sync_state === 'rejected') return r.reject_reason || 'Sync mein masla aya';
            if (r.sync_state === 'pending') {
                return r.pending_action === 'cancel'
                    ? 'Cancel sync baqi hai — net aate hi ho jayega'
                    : 'Net aate hi khud admin ko chala jayega';
            }
            switch (r.status) {
                case 'pending': return 'Admin ke confirm ka intezar';
                case 'confirmed': return r.delivery_date ? 'Delivery: ' + r.delivery_date : 'Confirm ho gaya hai';
                case 'dispatched': return 'Godam se nikal gaya';
                case 'delivered': return r.sale_invoice ? 'Sale ' + r.sale_invoice + ' ban gayi' : 'Pohanch gaya';
                case 'cancelled': return 'Cancel ho gaya';
                default: return '';
            }
        }

        function cardHtml(r) {
            var isLocal = !r.server_id;
            var href = isLocal
                ? '/driver/orders/create?edit_local=' + encodeURIComponent(r.client_ref)
                : '/driver/orders/' + r.server_id;
            var badge, cardCls = 'bg-white border-slate-200';
            if (r.sync_state === 'pending') {
                badge = '<span class="shrink-0 text-[11px] font-black px-2.5 py-1 rounded-full bg-purple-100 text-purple-700">⏳ SYNC BAQI</span>';
                cardCls = 'bg-purple-50 border-2 border-dashed border-purple-300';
            } else if (r.sync_state === 'rejected') {
                badge = '<span class="shrink-0 text-[11px] font-black px-2.5 py-1 rounded-full bg-amber-100 text-amber-700">⚠ SYNC MASLA</span>';
                cardCls = 'bg-amber-50 border-amber-300';
            } else {
                badge = '<span class="shrink-0 text-[11px] font-black px-2.5 py-1 rounded-full ' + (BADGES[r.status] || BADGES.cancelled) + '">' + (LABELS[r.status] || r.status) + '</span>';
            }
            var pieces = (r.items || []).reduce(function (s, i) { return s + Number(i.qty || 0); }, 0);
            var piecesTxt = Number.isInteger(pieces) ? pieces : pieces.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
            return '<a href="' + href + '" data-group="' + groupOf(r.status) + '" class="so-card block rounded-2xl border shadow-sm p-4 transition ' + cardCls + '">'
                + '<div class="flex items-start justify-between gap-2"><div class="min-w-0">'
                + '<div class="font-black text-[#0A2540] truncate">' + esc(r.shop_name) + '</div>'
                + '<div class="text-xs font-semibold text-slate-500">' + (r.order_no ? esc(r.order_no) + ' · ' : 'abhi bheja nahi · ') + relTime(r.created_at) + '</div>'
                + '</div>' + badge + '</div>'
                + '<div class="flex items-center justify-between mt-2.5 text-sm">'
                + '<span class="font-semibold text-slate-600">' + (r.items || []).length + ' items · ' + piecesTxt + ' pcs</span>'
                + '<span class="font-black text-[#0A2540]">' + fmtMoney(r.total) + '</span></div>'
                + '<div class="text-xs font-semibold ' + (r.sync_state === 'rejected' ? 'text-amber-700' : 'text-slate-500') + ' mt-1">' + esc(hintOf(r)) + '</div>'
                + '</a>';
        }

        function applyTab() {
            var visible = 0;
            listEl.querySelectorAll('.so-card').forEach(function (card) {
                var show = activeTab === 'all' || card.getAttribute('data-group') === activeTab;
                card.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            var emptyFilter = document.getElementById('so-empty-filter');
            if (emptyFilter) emptyFilter.classList.toggle('hidden', visible > 0 || listEl.querySelectorAll('.so-card').length === 0);
        }

        function updateSummary(records) {
            var todayStart = new Date(); todayStart.setHours(0, 0, 0, 0);
            var today = records.filter(function (r) { return r.created_at >= todayStart.getTime(); });
            var pending = records.filter(function (r) { return r.status === 'pending' && r.pending_action !== 'cancel'; });
            var value = today.filter(function (r) { return r.status !== 'cancelled'; })
                .reduce(function (s, r) { return s + Number(r.total || 0); }, 0);
            document.getElementById('so-sum-today').textContent = today.length;
            document.getElementById('so-sum-pending').textContent = pending.length;
            document.getElementById('so-sum-value').textContent = fmtMoney(value);
        }

        async function renderFromLocal() {
            if (!window.JTDriverOffline || !window.JTDriverOffline.getLocalShopOrders) return;
            var records = await window.JTDriverOffline.getLocalShopOrders();
            if (!records || records.length === 0) {
                if (!navigator.onLine) document.getElementById('so-offline-note').classList.remove('hidden');
                return;
            }
            records.sort(function (a, b) { return (b.created_at || 0) - (a.created_at || 0); });
            listEl.innerHTML = records.map(cardHtml).join('');
            updateSummary(records);
            applyTab();
            if (!navigator.onLine) document.getElementById('so-offline-note').classList.remove('hidden');
        }

        document.querySelectorAll('.so-tab').forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeTab = btn.getAttribute('data-tab');
                document.querySelectorAll('.so-tab').forEach(function (b) {
                    var on = b === btn;
                    b.className = 'so-tab flex-1 py-2.5 rounded-xl text-sm font-black ' + (on ? 'bg-[#0A2540] text-white' : 'bg-white border border-slate-200 text-slate-600');
                });
                applyTab();
            });
        });

        window.addEventListener('jt-shop-orders-changed', renderFromLocal);
        window.addEventListener('jt-driver-synced', renderFromLocal);
        window.addEventListener('offline', function () {
            document.getElementById('so-offline-note').classList.remove('hidden');
            renderFromLocal();
        });
        window.addEventListener('online', function () {
            document.getElementById('so-offline-note').classList.add('hidden');
        });

        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(renderFromLocal, 350);
        });
    })();
    </script>
    @endpush
</x-app-layout>
