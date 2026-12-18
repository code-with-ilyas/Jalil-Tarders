<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-2">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">{{ $shopOrder ? 'Order Tabdeel Karein' : 'Order Lena' }}</h2>
                <p class="text-sm text-slate-500">{{ $shopOrder ? 'Order ' . $shopOrder->order_no . ' — sirf Naya (pending) order badla ja sakta hai' : 'Shop se order lein — admin ko foran nazar ayega' }}</p>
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
                <div class="text-base font-black text-[#0A2540] leading-tight" id="so-form-title">{{ $shopOrder ? 'Order Tabdeel Karein' : 'Order Lena' }}</div>
                <div class="text-[11px] font-semibold text-slate-500">{{ auth()->user()->name }} · {{ now()->format('d M Y') }}</div>
            </div>
        </div>
    </div>

    <div class="py-4 lg:py-8 bg-[#F1F5F9] lg:-m-6 lg:p-6 px-3.5 pb-40 lg:pb-6 rounded-xl">
        <div class="max-w-3xl mx-auto">
            @if(session('error'))
                <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ $errors->first() }}</div>
            @endif

            <div id="so-offline-banner" class="hidden mb-4 bg-amber-500 text-white px-4 py-2.5 rounded-lg font-bold text-sm flex items-center justify-between">
                <span>⚠ Offline mode — order phone mein save hoga</span>
                <span id="so-pending-count"></span>
            </div>

            <form id="driver-order-form" method="POST"
                  action="{{ $shopOrder ? route('driver.orders.update', $shopOrder) : route('driver.orders.store') }}"
                  x-data="driverOrderForm()" x-init="init()">
                @csrf
                @if($shopOrder) @method('PUT') @endif

                {{-- Shop chunna --}}
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-4">
                    <label class="block text-xs font-black uppercase tracking-wide text-slate-500 mb-2">Shop (Customer)</label>

                    <template x-if="!selectedShop && !newShopMode">
                        <div>
                            <input type="text" x-model="shopSearch" placeholder="Shop search karein… (naam, phone ya area)"
                                   class="w-full px-4 py-3 text-base border-2 border-slate-200 rounded-xl focus:ring-4 focus:ring-green-200 focus:border-[#00A651] outline-none bg-slate-50 focus:bg-white transition">
                            <div class="mt-2 divide-y divide-slate-100 max-h-64 overflow-y-auto">
                                <template x-for="shop in filteredShops" :key="shop.id || shop.temp_id">
                                    <button type="button" @click="selectShop(shop)"
                                            class="w-full text-left px-3 py-2.5 hover:bg-green-50 rounded-lg flex items-center justify-between gap-2">
                                        <span class="min-w-0">
                                            <span class="block font-bold text-[#0A2540] truncate" x-text="shop.name"></span>
                                            <span class="block text-xs font-semibold text-slate-500 truncate" x-text="[shop.phone, shop.area].filter(Boolean).join(' · ') || '—'"></span>
                                        </span>
                                        <span x-show="shop.due > 0" class="shrink-0 text-[11px] font-black bg-red-100 text-red-700 px-2 py-1 rounded-full" x-text="'Baqaya: Rs ' + fmt(shop.due)"></span>
                                    </button>
                                </template>
                                <div x-show="filteredShops.length === 0" class="px-3 py-3 text-sm font-semibold text-slate-500">Koi shop nahi mili — neeche "+ Nayi Shop" se nayi shop banayein.</div>
                            </div>
                            <button type="button" @click="newShopMode = true"
                                    class="mt-3 w-full py-2.5 rounded-xl border-2 border-dashed border-[#00A651] text-[#007A3D] font-black text-sm hover:bg-green-50 transition">
                                ＋ Nayi Shop
                            </button>
                        </div>
                    </template>

                    <template x-if="selectedShop">
                        <div class="border-2 border-[#00A651] rounded-xl px-4 py-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-black text-[#0A2540] truncate" x-text="selectedShop.name"></div>
                                <div class="text-xs font-semibold text-slate-500 truncate" x-text="[selectedShop.phone, selectedShop.area].filter(Boolean).join(' · ') || '—'"></div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span x-show="selectedShop.due > 0" class="text-[11px] font-black bg-red-100 text-red-700 px-2 py-1 rounded-full" x-text="'Baqaya: Rs ' + fmt(selectedShop.due)"></span>
                                <button type="button" @click="selectedShop = null; shopSearch = ''" class="text-xs font-black text-[#0A2540] underline">Badlein</button>
                            </div>
                        </div>
                    </template>

                    <template x-if="newShopMode">
                        <div class="border-2 border-dashed border-[#00A651] rounded-xl p-3.5">
                            <div class="text-sm font-black text-[#007A3D] mb-2">Nayi Shop</div>
                            <input type="text" x-model="newShopName" placeholder="Shop ka naam (zaroori)"
                                   class="w-full px-3.5 py-2.5 text-base border-2 border-slate-200 rounded-xl focus:border-[#00A651] outline-none mb-2">
                            <input type="tel" x-model="newShopPhone" placeholder="Mobile number (ikhtiyari)"
                                   class="w-full px-3.5 py-2.5 text-base border-2 border-slate-200 rounded-xl focus:border-[#00A651] outline-none">
                            <button type="button" @click="newShopMode = false; newShopName = ''; newShopPhone = ''" class="mt-2 text-xs font-black text-slate-500 underline">Wapas shop list par jayein</button>
                        </div>
                    </template>

                    <input type="hidden" name="customer_id" :value="selectedShop && selectedShop.id ? selectedShop.id : ''">
                    <input type="hidden" name="new_shop_name" :value="newShopMode ? newShopName : ''">
                    <input type="hidden" name="new_shop_phone" :value="newShopMode ? newShopPhone : ''">
                </div>

                {{-- Products --}}
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-4">
                    <label class="block text-xs font-black uppercase tracking-wide text-slate-500 mb-2">Products</label>
                    <input type="text" x-model="productSearch" placeholder="Product search karein… (naam ya code)"
                           class="w-full px-4 py-3 text-base border-2 border-slate-200 rounded-xl focus:ring-4 focus:ring-green-200 focus:border-[#00A651] outline-none bg-slate-50 focus:bg-white transition mb-3">

                    <div class="space-y-2">
                        <template x-for="p in filteredProducts" :key="p.id">
                            <div class="border border-slate-200 rounded-xl px-3.5 py-3 flex items-center justify-between gap-3"
                                 :class="qtyOf(p.id) > 0 ? 'border-[#00A651] bg-green-50' : ''">
                                <div class="min-w-0 flex-1">
                                    <div class="font-bold text-[#0A2540] text-sm truncate" x-text="p.name"></div>
                                    <div class="text-xs font-semibold text-slate-500" x-text="(p.sku ? p.sku + ' · ' : '') + (p.unit || 'pcs')"></div>
                                    <div class="flex items-center gap-1 mt-1">
                                        <span class="text-xs font-bold text-slate-500">Rs</span>
                                        <input type="number" min="0" step="0.01" :value="priceOf(p)"
                                               @change="setPrice(p, $event.target.value)"
                                               class="w-24 px-2 py-1 text-sm font-bold border border-slate-200 rounded-lg outline-none focus:border-[#00A651]">
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="dec(p)" class="w-9 h-9 rounded-xl border-2 border-slate-200 bg-white font-black text-lg text-[#0A2540]">−</button>
                                    <span class="w-8 text-center font-black text-[#0A2540]" x-text="qtyOf(p.id)"></span>
                                    <button type="button" @click="inc(p)" class="w-9 h-9 rounded-xl bg-[#00A651] text-white font-black text-lg shadow-sm">+</button>
                                </div>
                            </div>
                        </template>
                        <div x-show="filteredProducts.length === 0" class="text-sm font-semibold text-slate-500 py-2">Koi product nahi mila.</div>
                        <div x-show="productSearch === '' && products.length > 40" class="text-xs font-semibold text-slate-400">Pehle 40 products dikh rahe hain — baqi search se milein ge.</div>
                    </div>

                    {{-- Hidden inputs (server submit ke liye) --}}
                    <template x-for="(entry, idx) in cartEntries" :key="entry.product_id">
                        <span>
                            <input type="hidden" :name="'items[' + idx + '][product_id]'" :value="entry.product_id">
                            <input type="hidden" :name="'items[' + idx + '][qty]'" :value="entry.qty">
                            <input type="hidden" :name="'items[' + idx + '][price]'" :value="entry.price">
                        </span>
                    </template>
                </div>

                {{-- Delivery + note --}}
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wide text-slate-500 mb-1.5">Delivery Date</label>
                        <input type="date" name="delivery_date" x-model="deliveryDate"
                               class="w-full px-3.5 py-2.5 text-base border-2 border-slate-200 rounded-xl focus:border-[#00A651] outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wide text-slate-500 mb-1.5">Note (ikhtiyari)</label>
                        <input type="text" name="notes" x-model="notes" placeholder="e.g. Kal subah chahiye"
                               class="w-full px-3.5 py-2.5 text-base border-2 border-slate-200 rounded-xl focus:border-[#00A651] outline-none">
                    </div>
                </div>

                {{-- Cart bar --}}
                <div class="sticky bottom-3 bg-[#0A2540] text-white rounded-2xl p-4 shadow-xl z-20">
                    <div class="flex items-center justify-between text-sm font-semibold">
                        <span x-text="cartEntries.length + ' items · ' + totalPieces + ' pcs'"></span>
                        <span x-text="deliveryDate ? 'Delivery: ' + deliveryDate : ''"></span>
                    </div>
                    <div class="flex items-center justify-between border-t border-white/20 mt-2 pt-2">
                        <span class="font-bold">Andazan Total</span>
                        <span class="text-xl font-black" x-text="'Rs ' + fmt(cartTotal)"></span>
                    </div>
                    <button type="submit" id="so-submit-btn"
                            class="mt-3 w-full bg-[#00A651] hover:bg-[#007A3D] text-white font-black text-base py-3.5 rounded-xl shadow-md transition disabled:opacity-50">
                        Order Bhejo ✓
                    </button>
                    <p class="text-[11px] text-slate-300 font-semibold text-center mt-2">Net na ho to order phone mein save ho jayega — net aate hi khud admin tak pohanch jayega</p>
                </div>
            </form>

            @if($shopOrder)
                <form method="POST" action="{{ route('driver.orders.cancel', $shopOrder) }}" id="so-cancel-form" class="mt-4">
                    @csrf
                    <button type="submit" class="w-full py-3 rounded-2xl border-2 border-red-300 text-red-600 font-black text-sm hover:bg-red-50 transition">
                        Order Cancel Karo
                    </button>
                </form>
            @endif
            <div id="so-local-cancel-wrap" class="hidden mt-4">
                <button type="button" id="so-local-cancel-btn" class="w-full py-3 rounded-2xl border-2 border-red-300 text-red-600 font-black text-sm hover:bg-red-50 transition">
                    Order Cancel Karo
                </button>
            </div>
        </div>
    </div>

    <script>
    window.__soServerData = {
        shops: @json($shops),
        products: @json($products),
        editOrder: @json($editOrderData),
        editLocalRef: @json($editLocalRef),
        updateUrl: @json($shopOrder ? route('driver.orders.update', $shopOrder) : null),
        cancelUrl: @json($shopOrder ? route('driver.orders.cancel', $shopOrder) : null),
        storeUrl: @json(route('driver.orders.store')),
        indexUrl: @json(route('driver.orders')),
    };

    window.driverOrderForm = function () {
        return {
            shops: window.__soServerData.shops || [],
            products: window.__soServerData.products || [],
            shopSearch: '',
            productSearch: '',
            selectedShop: null,
            newShopMode: false,
            newShopName: '',
            newShopPhone: '',
            cart: {}, // productId -> {qty, price}
            deliveryDate: '',
            notes: '',
            localRecord: null,

            async init() {
                var tomorrow = new Date(Date.now() + 86400000);
                this.deliveryDate = tomorrow.toISOString().slice(0, 10);

                // Offline snapshot se taaza shops/products (agar mojood hon)
                if (window.JTDriverOffline) {
                    try {
                        var snap = await window.JTDriverOffline.getSnapshot();
                        if (snap && snap.shop_orders) {
                            if (Array.isArray(snap.shop_orders.shops) && snap.shop_orders.shops.length) this.shops = snap.shop_orders.shops;
                            if (Array.isArray(snap.shop_orders.products) && snap.shop_orders.products.length) this.products = snap.shop_orders.products;
                        }
                    } catch (_) {}
                }

                var edit = window.__soServerData.editOrder;
                if (edit) {
                    this.selectedShop = this.shops.find(function (s) { return Number(s.id) === Number(edit.customer_id); }) || null;
                    this.notes = edit.notes || '';
                    if (edit.delivery_date) this.deliveryDate = edit.delivery_date;
                    var self = this;
                    (edit.items || []).forEach(function (i) {
                        if (i.product_id) self.cart[i.product_id] = { qty: Number(i.qty), price: Number(i.price) };
                    });
                }

                // Local (offline) order ki tabdeeli
                var localRef = window.__soServerData.editLocalRef;
                if (localRef && window.JTDriverOffline && window.JTDriverOffline.getLocalShopOrder) {
                    var rec = await window.JTDriverOffline.getLocalShopOrder(localRef);
                    if (rec) {
                        this.localRecord = rec;
                        document.getElementById('so-form-title').textContent = 'Order Tabdeel Karein';
                        document.getElementById('so-local-cancel-wrap').classList.remove('hidden');
                        this.notes = rec.notes || '';
                        if (rec.delivery_date) this.deliveryDate = rec.delivery_date;
                        if (rec.customer_id) {
                            this.selectedShop = this.shops.find(function (s) { return Number(s.id) === Number(rec.customer_id); })
                                || { id: rec.customer_id, name: rec.shop_name, phone: '', area: '', due: 0 };
                        } else if (rec.temp_customer_id) {
                            this.selectedShop = this.shops.find(function (s) { return s.temp_id === rec.temp_customer_id; })
                                || { id: null, temp_id: rec.temp_customer_id, name: rec.shop_name, phone: rec.temp_customer_phone || '', area: '', due: 0 };
                        }
                        var self2 = this;
                        (rec.items || []).forEach(function (i) {
                            if (i.product_id) self2.cart[i.product_id] = { qty: Number(i.qty), price: Number(i.price) };
                        });
                    }
                }

                window.__getOrderPayload = () => this.buildPayload();
                window.__getOrderLocalRecord = () => this.localRecord;
                updateOfflineBanner();
            },

            fmt(n) { return Number(n || 0).toLocaleString('en-PK', { maximumFractionDigits: 0 }); },

            get filteredShops() {
                var q = (this.shopSearch || '').trim().toLowerCase();
                var list = this.shops;
                if (q) {
                    list = list.filter(function (s) {
                        return (s.name || '').toLowerCase().includes(q)
                            || (s.phone || '').includes(q)
                            || (s.area || '').toLowerCase().includes(q);
                    });
                }
                return list.slice(0, 12);
            },

            get filteredProducts() {
                var q = (this.productSearch || '').trim().toLowerCase();
                var list = this.products;
                if (q) {
                    list = list.filter(function (p) {
                        return (p.name || '').toLowerCase().includes(q) || (p.sku || '').toLowerCase().includes(q);
                    });
                }
                return list.slice(0, 40);
            },

            selectShop(shop) {
                this.selectedShop = shop;
                this.newShopMode = false;
            },

            qtyOf(id) { return this.cart[id] ? this.cart[id].qty : 0; },
            priceOf(p) { return this.cart[p.id] ? this.cart[p.id].price : p.price; },

            inc(p) {
                if (!this.cart[p.id]) this.cart[p.id] = { qty: 0, price: Number(p.price || 0) };
                this.cart[p.id].qty = Math.round((this.cart[p.id].qty + 1) * 100) / 100;
            },
            dec(p) {
                if (!this.cart[p.id]) return;
                this.cart[p.id].qty = Math.round((this.cart[p.id].qty - 1) * 100) / 100;
                if (this.cart[p.id].qty <= 0) delete this.cart[p.id];
            },
            setPrice(p, val) {
                var price = Math.max(0, parseFloat(val) || 0);
                if (!this.cart[p.id]) this.cart[p.id] = { qty: 0, price: price };
                else this.cart[p.id].price = price;
                if (this.cart[p.id].qty <= 0) delete this.cart[p.id];
            },

            get cartEntries() {
                var self = this;
                return Object.keys(this.cart)
                    .filter(function (id) { return self.cart[id].qty > 0; })
                    .map(function (id) {
                        var p = self.products.find(function (x) { return Number(x.id) === Number(id); });
                        return {
                            product_id: Number(id),
                            product_name: p ? p.name : ('Product #' + id),
                            qty: self.cart[id].qty,
                            price: self.cart[id].price,
                            total: Math.round(self.cart[id].qty * self.cart[id].price * 100) / 100
                        };
                    });
            },
            get totalPieces() {
                var t = this.cartEntries.reduce(function (s, e) { return s + e.qty; }, 0);
                return Number.isInteger(t) ? t : t.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
            },
            get cartTotal() {
                return this.cartEntries.reduce(function (s, e) { return s + e.total; }, 0);
            },

            buildPayload() {
                var payload = {
                    delivery_date: this.deliveryDate || null,
                    notes: this.notes || null,
                    items: this.cartEntries,
                    total: this.cartTotal
                };
                if (this.newShopMode) {
                    payload.new_shop_name = this.newShopName.trim();
                    payload.new_shop_phone = this.newShopPhone.trim();
                    payload.shop_name = payload.new_shop_name;
                } else if (this.selectedShop) {
                    payload.shop_name = this.selectedShop.name;
                    if (this.selectedShop.id) payload.customer_id = this.selectedShop.id;
                    if (this.selectedShop.temp_id) {
                        payload.temp_customer_id = this.selectedShop.temp_id;
                        payload.temp_customer_phone = this.selectedShop.phone || '';
                    }
                }
                return payload;
            }
        };
    };

    function updateOfflineBanner() {
        var banner = document.getElementById('so-offline-banner');
        if (!banner) return;
        if (!navigator.onLine) {
            banner.classList.remove('hidden');
            banner.classList.add('flex');
            if (window.JTDriverOffline && window.JTDriverOffline.getPending) {
                window.JTDriverOffline.getPending().then(function (rows) {
                    var n = rows.filter(function (r) { return String(r.kind).indexOf('shop_order') === 0; }).length;
                    document.getElementById('so-pending-count').textContent = n > 0 ? n + ' pending' : '';
                });
            }
        } else {
            banner.classList.add('hidden');
            banner.classList.remove('flex');
        }
    }
    window.addEventListener('online', updateOfflineBanner);
    window.addEventListener('offline', updateOfflineBanner);

    function toast(type, msg) {
        if (window.toastr && window.toastr[type]) window.toastr[type](msg);
        else alert(msg);
    }

    function buildFormData(payload) {
        var fd = new FormData();
        var token = document.querySelector('meta[name="csrf-token"]');
        fd.append('_token', token ? token.getAttribute('content') : '');
        if (payload.customer_id) fd.append('customer_id', payload.customer_id);
        if (payload.new_shop_name) {
            fd.append('new_shop_name', payload.new_shop_name);
            fd.append('new_shop_phone', payload.new_shop_phone || '');
        }
        if (payload.delivery_date) fd.append('delivery_date', payload.delivery_date);
        if (payload.notes) fd.append('notes', payload.notes);
        payload.items.forEach(function (it, i) {
            fd.append('items[' + i + '][product_id]', it.product_id);
            fd.append('items[' + i + '][qty]', it.qty);
            fd.append('items[' + i + '][price]', it.price);
        });
        return fd;
    }

    async function offlineSave(payload) {
        var D = window.__soServerData;
        var off = window.JTDriverOffline;
        if (!off) { toast('error', 'Internet band hai aur offline storage available nahi hai.'); return false; }
        var edit = D.editOrder;
        var local = window.__getOrderLocalRecord ? window.__getOrderLocalRecord() : null;

        if (edit) {
            // Server order ki offline tabdeeli
            var ref = off.genRef('SOFFU');
            await off.enqueue('shop_order_update', {
                order_id: edit.id,
                order_client_ref: edit.client_ref || null,
                items: payload.items,
                notes: payload.notes,
                delivery_date: payload.delivery_date
            }, { order_id: edit.id }, ref);
            var rec = await off.getLocalShopOrder(edit.client_ref || ('srv-' + edit.id));
            if (rec) {
                rec.items = payload.items; rec.total = payload.total;
                rec.notes = payload.notes || ''; rec.delivery_date = payload.delivery_date;
                rec.sync_state = 'pending'; rec.updated_at = Date.now();
                await off.upsertLocalShopOrder(rec);
            }
            toast('success', 'Tabdeeli phone mein save ho gayi — net aate hi sync hogi.');
            return true;
        }

        if (local) {
            // Local order ki tabdeeli — purani queued ops hata kar taaza op
            var pending = await off.getPending();
            for (var i = 0; i < pending.length; i++) {
                var op = pending[i];
                if (op.client_ref === local.client_ref
                    || (op.payload && (op.payload.order_client_ref === local.client_ref || (local.server_id && Number(op.payload.order_id) === Number(local.server_id))))) {
                    await off.removeQueued(op.client_ref);
                }
            }
            local.items = payload.items; local.total = payload.total;
            local.notes = payload.notes || ''; local.delivery_date = payload.delivery_date;
            local.shop_name = payload.shop_name || local.shop_name;
            local.sync_state = 'pending'; local.reject_reason = null; local.pending_action = null;
            local.updated_at = Date.now();

            if (local.server_id) {
                await off.enqueue('shop_order_update', {
                    order_id: local.server_id,
                    order_client_ref: local.client_ref,
                    items: payload.items, notes: payload.notes, delivery_date: payload.delivery_date
                }, { order_id: local.server_id }, off.genRef('SOFFU'));
            } else {
                var opPayload = {
                    items: payload.items, notes: payload.notes,
                    delivery_date: payload.delivery_date,
                    client_created_at: new Date(local.created_at).toISOString()
                };
                if (payload.customer_id) {
                    opPayload.customer_id = payload.customer_id;
                    local.customer_id = payload.customer_id; local.temp_customer_id = null;
                } else if (payload.new_shop_name) {
                    var tempId = 'tmp-' + local.client_ref;
                    await off.enqueue('customer', { temp_id: tempId, name: payload.new_shop_name, phone: payload.new_shop_phone || '', type: 'retail' }, { name: payload.new_shop_name });
                    opPayload.temp_customer_id = tempId;
                    local.temp_customer_id = tempId; local.customer_id = null;
                } else if (payload.temp_customer_id) {
                    opPayload.temp_customer_id = payload.temp_customer_id;
                }
                await off.enqueue('shop_order', opPayload, { shop_name: local.shop_name }, local.client_ref);
            }
            await off.upsertLocalShopOrder(local);
            toast('success', 'Tabdeeli phone mein save ho gayi — net aate hi sync hogi.');
            return true;
        }

        // Naya offline order
        var clientRef = off.genRef('SOFF');
        var opPayload2 = {
            items: payload.items, notes: payload.notes,
            delivery_date: payload.delivery_date,
            client_created_at: new Date().toISOString()
        };
        var record = {
            client_ref: clientRef, server_id: null, order_no: null,
            customer_id: payload.customer_id || null,
            temp_customer_id: payload.temp_customer_id || null,
            shop_name: payload.shop_name || '',
            items: payload.items, total: payload.total,
            notes: payload.notes || '', delivery_date: payload.delivery_date,
            status: 'pending', sync_state: 'pending', reject_reason: null,
            pending_action: null, sale_invoice: null,
            created_at: Date.now(), updated_at: Date.now()
        };
        if (payload.new_shop_name) {
            var tempId2 = 'tmp-' + clientRef;
            await off.enqueue('customer', { temp_id: tempId2, name: payload.new_shop_name, phone: payload.new_shop_phone || '', type: 'retail' }, { name: payload.new_shop_name });
            opPayload2.temp_customer_id = tempId2;
            record.temp_customer_id = tempId2;
            record.temp_customer_phone = payload.new_shop_phone || '';
        } else if (payload.customer_id) {
            opPayload2.customer_id = payload.customer_id;
        } else if (payload.temp_customer_id) {
            opPayload2.temp_customer_id = payload.temp_customer_id;
        }
        await off.upsertLocalShopOrder(record);
        await off.enqueue('shop_order', opPayload2, { shop_name: record.shop_name }, clientRef);
        toast('success', 'Order phone mein save ho gaya — net aate hi admin ko mil jayega.');
        return true;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('driver-order-form');
        var D = window.__soServerData;

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            var payload = window.__getOrderPayload ? window.__getOrderPayload() : null;
            if (!payload) return;

            if (!payload.customer_id && !payload.temp_customer_id && !payload.new_shop_name) {
                toast('error', 'Shop chunna ya nayi shop ka naam likhna zaroori hai.');
                return;
            }
            if (!payload.items || payload.items.length === 0) {
                toast('error', 'Kam az kam aik product order mein hona chahiye.');
                return;
            }

            var btn = document.getElementById('so-submit-btn');
            btn.disabled = true;
            btn.textContent = 'Bhej raha hai…';

            var local = window.__getOrderLocalRecord ? window.__getOrderLocalRecord() : null;
            var isLocalOnly = local && !local.server_id;

            // Local-only order hamesha queue se jata hai (sync par server ko milega)
            if (!navigator.onLine || isLocalOnly) {
                var ok = await offlineSave(payload);
                btn.disabled = false; btn.textContent = 'Order Bhejo ✓';
                if (ok) {
                    if (navigator.onLine && window.JTDriverOffline) window.JTDriverOffline.syncNow(false);
                    setTimeout(function () { window.location.href = D.indexUrl; }, 600);
                }
                return;
            }

            try {
                var url = D.editOrder ? D.updateUrl : (local && local.server_id ? '/driver/orders/' + local.server_id : D.storeUrl);
                var fd = buildFormData(payload);
                if (D.editOrder || (local && local.server_id)) fd.append('_method', 'PUT');
                var res = await fetch(url, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                });
                var data = await res.json().catch(function () { return {}; });
                if (res.ok && data.success) {
                    if (data.order && window.JTDriverOffline && window.JTDriverOffline.saveServerShopOrder) {
                        await window.JTDriverOffline.saveServerShopOrder(data.order);
                    }
                    toast('success', data.message || 'Order bhej diya gaya — admin ko mil gaya hai.');
                    setTimeout(function () { window.location.href = D.indexUrl; }, 600);
                    return;
                }
                var msg = data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Order nahi bheja ja saka.');
                toast('error', msg);
                btn.disabled = false; btn.textContent = 'Order Bhejo ✓';
            } catch (err) {
                // Net masla — offline save kar dein
                var ok2 = await offlineSave(payload);
                btn.disabled = false; btn.textContent = 'Order Bhejo ✓';
                if (ok2) setTimeout(function () { window.location.href = D.indexUrl; }, 600);
            }
        });

        // Server order cancel (offline par queue)
        var cancelForm = document.getElementById('so-cancel-form');
        if (cancelForm) {
            cancelForm.addEventListener('submit', async function (e) {
                if (!confirm('Order cancel kar dein?')) { e.preventDefault(); return; }
                if (navigator.onLine) return; // normal submit
                e.preventDefault();
                var off = window.JTDriverOffline;
                if (!off) { toast('error', 'Internet band hai aur offline storage available nahi hai.'); return; }
                var edit = D.editOrder;
                await off.enqueue('shop_order_cancel', {
                    order_id: edit.id, order_client_ref: edit.client_ref || null, reason: 'Driver ne cancel kiya'
                }, { order_id: edit.id }, off.genRef('SOFFC'));
                var rec = await off.getLocalShopOrder(edit.client_ref || ('srv-' + edit.id));
                if (rec) { rec.sync_state = 'pending'; rec.pending_action = 'cancel'; rec.updated_at = Date.now(); await off.upsertLocalShopOrder(rec); }
                toast('success', 'Cancel phone mein save ho gaya — net aate hi sync hoga.');
                setTimeout(function () { window.location.href = D.indexUrl; }, 600);
            });
        }

        // Local order cancel
        var localCancelBtn = document.getElementById('so-local-cancel-btn');
        if (localCancelBtn) {
            localCancelBtn.addEventListener('click', async function () {
                if (!confirm('Order cancel kar dein?')) return;
                var off = window.JTDriverOffline;
                var local = window.__getOrderLocalRecord ? window.__getOrderLocalRecord() : null;
                if (!off || !local) return;
                if (local.server_id) {
                    if (navigator.onLine) {
                        try {
                            var fd = new FormData();
                            var token = document.querySelector('meta[name="csrf-token"]');
                            fd.append('_token', token ? token.getAttribute('content') : '');
                            var res = await fetch('/driver/orders/' + local.server_id + '/cancel', {
                                method: 'POST', credentials: 'same-origin',
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd
                            });
                            var data = await res.json().catch(function () { return {}; });
                            if (res.ok && data.success) {
                                if (data.order) await off.saveServerShopOrder(data.order);
                                toast('success', data.message);
                                setTimeout(function () { window.location.href = D.indexUrl; }, 600);
                                return;
                            }
                            toast('error', data.message || 'Cancel nahi ho saka.');
                            return;
                        } catch (_) { /* offline path neeche */ }
                    }
                    await off.enqueue('shop_order_cancel', {
                        order_id: local.server_id, order_client_ref: local.client_ref, reason: 'Driver ne cancel kiya'
                    }, { order_id: local.server_id }, off.genRef('SOFFC'));
                    local.sync_state = 'pending'; local.pending_action = 'cancel'; local.updated_at = Date.now();
                    await off.upsertLocalShopOrder(local);
                    toast('success', 'Cancel phone mein save ho gaya — net aate hi sync hoga.');
                } else {
                    var pending = await off.getPending();
                    for (var i = 0; i < pending.length; i++) {
                        var op = pending[i];
                        if (op.client_ref === local.client_ref
                            || (op.payload && op.payload.temp_id === local.temp_customer_id)) {
                            await off.removeQueued(op.client_ref);
                        }
                    }
                    await off.deleteLocalShopOrder(local.client_ref);
                    toast('success', 'Order hata diya gaya — server ko gaya hi nahi tha.');
                }
                setTimeout(function () { window.location.href = D.indexUrl; }, 600);
            });
        }
    });
    </script>
</x-app-layout>
