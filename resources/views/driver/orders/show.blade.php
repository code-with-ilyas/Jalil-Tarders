<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-2">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">Order {{ $shopOrder->order_no }}</h2>
                <p class="text-sm text-slate-500">{{ $shopOrder->created_at->format('d M Y, h:i A') }} · {{ $shopOrder->created_at->diffForHumans() }}</p>
            </div>
            <a href="{{ route('driver.orders') }}" class="px-4 py-2 bg-white border-2 border-slate-200 hover:bg-gray-50 text-[#0A2540] rounded-lg font-bold text-sm transition">Mere Orders</a>
        </div>
    </x-slot>

    <div class="lg:hidden bg-white border-b border-slate-200 px-3.5 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('driver.orders') }}" class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <div class="text-base font-black text-[#0A2540] leading-tight">Order {{ $shopOrder->order_no }}</div>
                <div class="text-[11px] font-semibold text-slate-500">{{ $shopOrder->created_at->format('d M Y, h:i A') }}</div>
            </div>
        </div>
        <span id="so-status-badge" class="text-[11px] font-black px-2.5 py-1 rounded-full {{ $shopOrder->statusBadgeClass() }}">
            {{ $shopOrder->status === 'pending' ? '● ' : '' }}{{ strtoupper($shopOrder->statusLabel()) }}{{ $shopOrder->status === 'delivered' ? ' ✓' : '' }}
        </span>
    </div>

    <div class="py-4 lg:py-8 bg-[#F1F5F9] lg:-m-6 lg:p-6 px-3.5 pb-24 lg:pb-6 rounded-xl">
        <div class="max-w-3xl mx-auto">
            @if(session('success'))
                <div class="mb-4 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
            @endif

            <div id="so-sync-note" class="hidden mb-4 bg-purple-50 border-l-4 border-purple-500 text-purple-800 px-4 py-3 rounded-lg font-semibold text-sm"></div>

            {{-- Shop --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-black uppercase tracking-wide text-slate-500">Shop</div>
                        <div class="font-black text-lg text-[#0A2540] truncate">{{ $shopOrder->customer?->name }}</div>
                        <div class="text-sm font-semibold text-slate-500">
                            {{ $shopOrder->customer?->phone }}@if($shopOrder->customer?->area) · {{ $shopOrder->customer->area }}@endif
                        </div>
                    </div>
                    <span class="hidden lg:inline-block shrink-0 text-[11px] font-black px-2.5 py-1 rounded-full {{ $shopOrder->statusBadgeClass() }}">
                        {{ $shopOrder->status === 'pending' ? '● ' : '' }}{{ strtoupper($shopOrder->statusLabel()) }}{{ $shopOrder->status === 'delivered' ? ' ✓' : '' }}
                    </span>
                </div>
                <div class="mt-3 bg-red-50 rounded-xl px-3.5 py-2.5 flex items-center justify-between">
                    <span class="text-xs font-black uppercase tracking-wide text-red-600">Maujooda Baqaya</span>
                    <span class="font-black text-red-700">Rs {{ number_format($customerBaqaya) }}</span>
                </div>
                @if($shopOrder->delivery_date || $shopOrder->notes)
                    <div class="mt-3 text-sm font-semibold text-slate-600 space-y-1">
                        @if($shopOrder->delivery_date)<div>🚚 Delivery date: <span class="font-black text-[#0A2540]">{{ $shopOrder->delivery_date->format('d M Y') }}</span></div>@endif
                        @if($shopOrder->notes)<div>📝 Note: {{ $shopOrder->notes }}</div>@endif
                    </div>
                @endif
            </div>

            {{-- Items --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-4">
                <div class="text-xs font-black uppercase tracking-wide text-slate-500 mb-3">Order Items</div>
                <div class="divide-y divide-slate-100">
                    @foreach($shopOrder->items as $item)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-bold text-[#0A2540] text-sm truncate">{{ $item->product_name }}</div>
                                <div class="text-xs font-semibold text-slate-500">{{ rtrim(rtrim(number_format((float) $item->qty, 2), '0'), '.') }} × Rs {{ number_format((float) $item->price) }}</div>
                            </div>
                            <div class="font-black text-[#0A2540] shrink-0">Rs {{ number_format((float) $item->total) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="border-t-2 border-slate-200 mt-2 pt-3 flex items-center justify-between">
                    <span class="font-bold text-slate-600 text-sm">Kul Total ({{ $shopOrder->itemsCount() }} items · {{ rtrim(rtrim(number_format($shopOrder->totalPieces(), 2), '0'), '.') }} pcs)</span>
                    <span class="text-xl font-black text-[#0A2540]">Rs {{ number_format((float) $shopOrder->total) }}</span>
                </div>
            </div>

            {{-- Order ka Safar --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-4">
                <div class="text-xs font-black uppercase tracking-wide text-slate-500 mb-3">Order ka Safar</div>
                @php
                    $steps = [
                        ['label' => 'Naya — order mila', 'time' => $shopOrder->created_at, 'done' => true],
                        ['label' => 'Confirm', 'time' => $shopOrder->confirmed_at, 'done' => (bool) $shopOrder->confirmed_at],
                        ['label' => 'Dispatch', 'time' => $shopOrder->dispatched_at, 'done' => (bool) $shopOrder->dispatched_at],
                        ['label' => 'Delivered', 'time' => $shopOrder->delivered_at, 'done' => (bool) $shopOrder->delivered_at],
                    ];
                @endphp
                <div class="space-y-3">
                    @foreach($steps as $step)
                        <div class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 {{ $step['done'] ? 'bg-[#00A651] text-white' : 'bg-slate-200 text-slate-400' }}">
                                @if($step['done'])
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                @else
                                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                @endif
                            </span>
                            <div>
                                <div class="font-bold text-sm {{ $step['done'] ? 'text-[#0A2540]' : 'text-slate-400' }}">{{ $step['label'] }}</div>
                                @if($step['time'])<div class="text-xs font-semibold text-slate-500">{{ $step['time']->format('d M Y, h:i A') }}</div>@endif
                            </div>
                        </div>
                    @endforeach
                    @if($shopOrder->status === 'cancelled')
                        <div class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0 font-black text-xs">✕</span>
                            <div>
                                <div class="font-bold text-sm text-red-600">Cancelled</div>
                                <div class="text-xs font-semibold text-slate-500">{{ $shopOrder->cancelled_at?->format('d M Y, h:i A') }}@if($shopOrder->cancelled_reason) · {{ $shopOrder->cancelled_reason }}@endif</div>
                            </div>
                        </div>
                    @endif
                </div>

                @if($shopOrder->convertedSale)
                    <div class="mt-4 bg-green-50 border border-green-200 rounded-xl px-3.5 py-2.5 text-sm font-bold text-green-800">
                        ✓ Is order ki Sale {{ $shopOrder->convertedSale->invoice_no }} ban gayi hai.
                    </div>
                @endif
            </div>

            {{-- Actions (sirf pending) --}}
            @if($shopOrder->status === 'pending')
                <div class="grid grid-cols-2 gap-3">
                    <a href="{{ route('driver.orders.edit', $shopOrder) }}"
                       class="text-center bg-[#0A2540] hover:bg-[#123A62] text-white font-black py-3.5 rounded-2xl shadow-md transition">
                        ✏️ Tabdeeli Karein
                    </a>
                    <form method="POST" action="{{ route('driver.orders.cancel', $shopOrder) }}" id="so-cancel-form">
                        @csrf
                        <button type="submit" class="w-full py-3.5 rounded-2xl border-2 border-red-300 text-red-600 font-black hover:bg-red-50 transition">
                            Order Cancel Karo
                        </button>
                    </form>
                </div>
                <p class="text-xs font-semibold text-slate-500 text-center mt-3">Admin ke confirm karne ke baad tabdeeli ya cancel nahi ho sakega.</p>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
    (function () {
        var ORDER = @json($orderJs);
        var BADGES = {
            pending: 'bg-red-100 text-red-700', confirmed: 'bg-blue-100 text-blue-700',
            dispatched: 'bg-amber-100 text-amber-700', delivered: 'bg-green-100 text-green-700',
            cancelled: 'bg-slate-200 text-slate-500'
        };
        var LABELS = { pending: '● NAYA', confirmed: 'CONFIRM ✓', dispatched: 'DISPATCH 🚚', delivered: 'DELIVERED ✓', cancelled: 'CANCELLED' };

        async function refreshFromLocal() {
            if (!window.JTDriverOffline || !window.JTDriverOffline.getLocalShopOrder) return;
            var rec = await window.JTDriverOffline.getLocalShopOrder(ORDER.client_ref || ('srv-' + ORDER.id));
            if (!rec) return;
            var note = document.getElementById('so-sync-note');
            if (rec.sync_state === 'pending') {
                note.textContent = rec.pending_action === 'cancel'
                    ? '⏳ Cancel sync baqi hai — net aate hi admin ko mil jayega.'
                    : '⏳ Is order ki tabdeeli sync baqi hai — net aate hi admin ko mil jayegi.';
                note.classList.remove('hidden');
            } else if (rec.sync_state === 'rejected') {
                note.textContent = '⚠ ' + (rec.reject_reason || 'Sync mein masla aya.');
                note.classList.remove('hidden');
            } else {
                note.classList.add('hidden');
            }
            if (rec.status && rec.status !== ORDER.status) {
                var badge = document.getElementById('so-status-badge');
                if (badge) {
                    badge.className = 'text-[11px] font-black px-2.5 py-1 rounded-full ' + (BADGES[rec.status] || BADGES.cancelled);
                    badge.textContent = LABELS[rec.status] || rec.status;
                }
                if (navigator.onLine) {
                    setTimeout(function () { window.location.reload(); }, 800);
                }
            }
        }

        window.addEventListener('jt-shop-orders-changed', refreshFromLocal);
        window.addEventListener('jt-driver-synced', refreshFromLocal);
        document.addEventListener('DOMContentLoaded', function () { setTimeout(refreshFromLocal, 350); });

        var cancelForm = document.getElementById('so-cancel-form');
        if (cancelForm) {
            cancelForm.addEventListener('submit', async function (e) {
                if (!confirm('Order cancel kar dein?')) { e.preventDefault(); return; }
                if (navigator.onLine) return;
                e.preventDefault();
                var off = window.JTDriverOffline;
                if (!off) { if (window.toastr) toastr.error('Internet band hai aur offline storage available nahi hai.'); return; }
                await off.enqueue('shop_order_cancel', {
                    order_id: ORDER.id, order_client_ref: ORDER.client_ref || null, reason: 'Driver ne cancel kiya'
                }, { order_id: ORDER.id }, off.genRef('SOFFC'));
                var rec = await off.getLocalShopOrder(ORDER.client_ref || ('srv-' + ORDER.id));
                if (rec) { rec.sync_state = 'pending'; rec.pending_action = 'cancel'; rec.updated_at = Date.now(); await off.upsertLocalShopOrder(rec); }
                if (window.toastr) toastr.success('Cancel phone mein save ho gaya — net aate hi sync hoga.');
                setTimeout(function () { window.location.href = '/driver/orders'; }, 600);
            });
        }
    })();
    </script>
    @endpush
</x-app-layout>
