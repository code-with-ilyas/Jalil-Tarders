<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Shop Orders — Live Board</h2>
                <p class="text-sm text-slate-500 mt-1">Driver aur office se aye shop orders — naya order aate hi yahan khud nazar ayega, page refresh ki zaroorat nahi</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="px-3 py-1.5 rounded-full bg-[#E11D2E] text-white text-xs font-black flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span> LIVE • har 15 sec refresh
                </span>
                <a href="{{ route('shop-orders.reports') }}" class="inline-flex items-center h-10 px-5 py-2.5 rounded-xl bg-white border-2 border-[#0A2540] text-[#0A2540] hover:bg-[#0A2540] hover:text-white text-sm font-black transition shadow-sm">📊 Reports</a>
                @can('create shop orders')
                    <a href="{{ route('shop-orders.create') }}" class="inline-flex items-center h-10 px-5 py-2.5 rounded-xl border-2 border-transparent bg-[#00A651] hover:bg-[#007A3D] text-white text-sm font-black transition shadow-sm">＋ Naya Order</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
        @endif

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#E11D2E] to-[#B80A1A]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-red-700">Naye Orders</p>
                    <h3 class="text-2xl font-black text-[#E11D2E] mt-2" id="card-pending">{{ $summary['pending'] }}</h3>
                    <p class="text-xs text-gray-500 mt-1" id="card-pending-sub">
                        @if($summary['pendingAging'] > 0)
                            <span class="text-amber-700 font-bold">⏰ {{ $summary['pendingAging'] }} order 1+ din purane hain — pehle confirm karein</span>
                        @else
                            Action chahiye — confirm karein
                        @endif
                    </p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-blue-500 to-blue-700"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-blue-700">Confirm</p>
                    <h3 class="text-2xl font-black text-blue-600 mt-2">{{ $summary['confirmed'] }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Sale / dispatch ke muntazir</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-amber-500 to-amber-600"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-amber-700">Dispatch</p>
                    <h3 class="text-2xl font-black text-amber-600 mt-2">{{ $summary['dispatched'] }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Maal raste mein hai</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#007A3D]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-[#00A651]">Aaj ke Orders ki Value</p>
                    <h3 class="text-2xl font-black text-[#00A651] mt-2">Rs {{ number_format($summary['todayValue'], 0) }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Cancelled orders shamil nahi</p>
                </div>
            </div>
        </div>

        {{-- Status Tabs --}}
        <div class="flex flex-wrap gap-2">
            @foreach(['all' => 'Sab'] + \App\Models\ShopOrder::STATUS_LABELS as $key => $label)
                <a href="{{ route('shop-orders.index', array_merge(['status' => $key], array_filter($filters))) }}"
                   class="px-4 py-2 rounded-xl text-xs font-black transition {{ $status === $key ? 'bg-[#0A2540] text-white shadow-md' : 'bg-white text-[#0A2540] border border-slate-200 hover:bg-slate-50' }}">
                    {{ $label }}@if($key === 'pending' && $summary['pending'] > 0) ({{ $summary['pending'] }})@endif
                </a>
            @endforeach
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('shop-orders.index') }}" class="bg-white rounded-2xl border border-slate-200 shadow-lg p-4">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="lg:col-span-2">
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Search (Order No / Shop / Phone)</label>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="e.g. ORD-0001, Al-Madina, 0300"
                           class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                </div>
                <div>
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Driver</label>
                    <select name="driver_id" class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                        <option value="">Sab drivers</option>
                        @foreach($drivers as $driver)
                            <option value="{{ $driver->id }}" @selected((string) $filters['driver_id'] === (string) $driver->id)>{{ $driver->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Date</label>
                    <select name="date" class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                        <option value="all" @selected($filters['date'] === 'all')>Sab din</option>
                        <option value="today" @selected($filters['date'] === 'today')>Aaj</option>
                        <option value="yesterday" @selected($filters['date'] === 'yesterday')>Kal</option>
                        <option value="week" @selected($filters['date'] === 'week')>Pichle 7 din</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white text-sm font-black transition shadow-sm w-full">Filter</button>
                </div>
            </div>
        </form>

        {{-- Orders Table --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#00A651]"></div>

            @if($orders->isEmpty())
                <div class="p-10 text-center" id="orders-empty">
                    <p class="font-black text-[#0A2540]">Is list mein koi order nahi hai.</p>
                    <p class="text-sm text-slate-500 mt-1">Driver order bheje ya office se naya order banayein — yahan live nazar ayega.</p>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-left">
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Order</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Shop</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Driver</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Items</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Total</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Waqt</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody id="orders-tbody">
                        @foreach($orders as $order)
                            @include('shop-orders.partials.row', ['order' => $order])
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($orders->hasPages())
                <div class="p-4 border-t border-slate-100">{{ $orders->links() }}</div>
            @endif
        </div>

        <p class="text-xs text-slate-400 font-medium">Naya order aate hi upar khud jud jayega aur Naye Orders ka count bhi badal jayega. Sidebar mein bhi pending orders ka badge dikhta hai.</p>
    </div>

    <script>
    (function () {
        var lastId = {{ $latestId }};
        var liveUrl = @json(route('shop-orders.live'));
        var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        var tbody = document.getElementById('orders-tbody');
        var pendingCard = document.getElementById('card-pending');
        var sidebarBadge = document.getElementById('shop-orders-pending-badge');
        var currentStatus = @json($status);

        function esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        function fmtMoney(n) {
            return 'Rs ' + Number(n).toLocaleString('en-US', { maximumFractionDigits: 0 });
        }

        function rowHtml(o) {
            var action = '<a href="' + esc(o.show_url) + '" class="text-xs font-black text-[#0A2540] hover:underline">Detail →</a>';
            if (o.next_action) {
                action = '<form method="POST" action="' + esc(o.next_action.url) + '" class="inline">'
                    + '<input type="hidden" name="_token" value="' + esc(csrf) + '">'
                    + '<button type="submit" class="text-xs font-black text-blue-600 hover:text-blue-800 hover:underline">' + esc(o.next_action.label) + ' →</button></form>';
            }
            return '<tr class="border-b border-slate-100 align-top bg-green-50" data-order-id="' + o.id + '">'
                + '<td class="px-4 py-3"><a href="' + esc(o.show_url) + '" class="font-mono font-black text-xs text-[#0A2540] bg-blue-50 px-2 py-1 rounded border border-slate-200 hover:bg-blue-100">' + esc(o.order_no) + '</a>'
                + '<div class="text-xs text-slate-500 mt-1">' + (o.source === 'driver' ? '📱 Driver app se' : '☎ Office (phone order)') + '</div></td>'
                + '<td class="px-4 py-3"><span class="font-bold text-[#0A2540]">' + esc(o.customer) + '</span>'
                + (o.area ? '<div class="text-xs text-slate-400">' + esc(o.area) + '</div>' : '') + '</td>'
                + '<td class="px-4 py-3 text-slate-600">' + esc(o.driver || '—') + '</td>'
                + '<td class="px-4 py-3 text-slate-600">' + o.items_count + ' items • ' + o.pieces + ' pcs</td>'
                + '<td class="px-4 py-3 text-right font-black text-[#0A2540]">' + fmtMoney(o.total) + '</td>'
                + '<td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full ' + esc(o.badge_class) + ' text-[10px] font-black uppercase tracking-wider whitespace-nowrap">' + (o.status === 'pending' ? '● ' : '') + esc(o.status_label) + '</span>'
                + (o.aging_badge ? ' <span class="ml-1 px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-300 text-[10px] font-black uppercase tracking-wider whitespace-nowrap">' + esc(o.aging_badge) + '</span>' : '')
                + '</td>'
                + '<td class="px-4 py-3 text-slate-500 text-xs whitespace-nowrap">' + esc(o.created_human) + '</td>'
                + '<td class="px-4 py-3 whitespace-nowrap">' + action + '</td></tr>';
        }

        function poll() {
            fetch(liveUrl + '?after_id=' + lastId, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data) return;
                    if (pendingCard) pendingCard.textContent = data.pending_count;
                    var pendingSub = document.getElementById('card-pending-sub');
                    if (pendingSub && typeof data.pending_aging_count !== 'undefined') {
                        pendingSub.innerHTML = data.pending_aging_count > 0
                            ? '<span class="text-amber-700 font-bold">⏰ ' + data.pending_aging_count + ' order 1+ din purane hain — pehle confirm karein</span>'
                            : 'Action chahiye — confirm karein';
                    }
                    if (sidebarBadge) {
                        sidebarBadge.textContent = data.pending_count;
                        sidebarBadge.style.display = data.pending_count > 0 ? '' : 'none';
                    }
                    if (data.new_orders && data.new_orders.length && tbody) {
                        var empty = document.getElementById('orders-empty');
                        if (empty) empty.remove();
                        // Sirf tab ke mutabiq rows upar jodein (Sab ya wahi status)
                        data.new_orders.slice().reverse().forEach(function (o) {
                            if (currentStatus === 'all' || currentStatus === o.status) {
                                tbody.insertAdjacentHTML('afterbegin', rowHtml(o));
                            }
                        });
                    }
                    if (data.latest_id > lastId) lastId = data.latest_id;
                })
                .catch(function () { /* net gaya to agli poll par phir koshish hogi */ });
        }

        setInterval(poll, 15000);
    })();
    </script>
</x-app-layout>
