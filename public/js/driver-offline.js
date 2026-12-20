(function () {
    'use strict';

    if (window.JTDriverOffline) return;

    const DB_NAME = 'jt_driver_offline_v1';
    const DB_VERSION = 2;
    const STORE_SNAP = 'snapshot';
    const STORE_QUEUE = 'queue';
    const STORE_ORDERS = 'shop_orders';

    let dbPromise = null;
    let isSyncing = false;
    let sessionExpired = false;
    let deferredInstallPrompt = null;
    let installDismissed = false;

    try {
        installDismissed = sessionStorage.getItem('jt_pwa_dismissed') === '1';
    } catch (_) {}

    function openDb() {
        if (dbPromise) return dbPromise;
        dbPromise = new Promise((resolve, reject) => {
            if (!('indexedDB' in window)) {
                reject(new Error('IndexedDB unavailable'));
                return;
            }
            const req = indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = (e) => {
                const db = e.target.result;
                if (!db.objectStoreNames.contains(STORE_SNAP)) {
                    db.createObjectStore(STORE_SNAP, { keyPath: 'key' });
                }
                if (!db.objectStoreNames.contains(STORE_QUEUE)) {
                    db.createObjectStore(STORE_QUEUE, { keyPath: 'client_ref' });
                }
                if (!db.objectStoreNames.contains(STORE_ORDERS)) {
                    db.createObjectStore(STORE_ORDERS, { keyPath: 'client_ref' });
                }
            };
            req.onsuccess = (e) => resolve(e.target.result);
            req.onerror = (e) => reject(e.target.error || new Error('IDB error'));
        });
        return dbPromise;
    }

    async function idbGet(storeName, key) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readonly');
            const req = tx.objectStore(storeName).get(key);
            req.onsuccess = () => resolve(req.result || null);
            req.onerror = () => reject(req.error);
        });
    }

    async function idbPut(storeName, val) {
        const db = await openDb();
        // Alpine reactive proxies structured-clone nahi hote — hamesha
        // plain JSON copy store karein (saara offline data JSON-safe hai).
        const safeVal = JSON.parse(JSON.stringify(val));
        return new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readwrite');
            tx.objectStore(storeName).put(safeVal);
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error);
        });
    }

    async function idbDelete(storeName, key) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readwrite');
            tx.objectStore(storeName).delete(key);
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error);
        });
    }

    async function idbGetAll(storeName) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readonly');
            const req = tx.objectStore(storeName).getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
    }

    function genRef(prefix) {
        const ts = Date.now().toString(36).toUpperCase();
        const rnd = Math.random().toString(36).slice(2, 6).toUpperCase();
        return `${prefix || 'OFF'}-${ts}-${rnd}`;
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function setCsrfToken(token) {
        if (!token) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', token);
        document.querySelectorAll('input[name="_token"]').forEach((el) => {
            el.value = token;
        });
    }

    function notify(type, msg) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr[type](msg);
        }
    }

    async function getPending() {
        try {
            const rows = await idbGetAll(STORE_QUEUE);
            return rows.sort((a, b) => (a.created_at || 0) - (b.created_at || 0));
        } catch (_) {
            return [];
        }
    }

    async function getSnapshot() {
        try {
            return await idbGet(STORE_SNAP, 'active');
        } catch (_) {
            return null;
        }
    }

    async function saveBootstrap(data) {
        if (!data || typeof data !== 'object') return;
        if (data.csrf_token) setCsrfToken(data.csrf_token);
        // Phase 4: PIN verifier device par mehfooz karein
        storePinVerifier(data.driver && data.driver.pin ? data.driver.pin : null);
        const pending = await getPending();
        const products = Array.isArray(data.products) ? data.products.map((p) => ({ ...p })) : [];
        const customers = Array.isArray(data.customers) ? data.customers.map((c) => ({ ...c })) : [];
        const assignments = Array.isArray(data.assignments) ? data.assignments.map((a) => ({ ...a, items: (a.items || []).map((i) => ({ ...i })) })) : [];
        // Shop Orders (Phase 2): shops/products snapshot
        const shopOrdersBlock = (data.shop_orders && typeof data.shop_orders === 'object')
            ? {
                shops: Array.isArray(data.shop_orders.shops) ? data.shop_orders.shops.map((s) => ({ ...s })) : [],
                products: Array.isArray(data.shop_orders.products) ? data.shop_orders.products.map((p) => ({ ...p })) : []
            }
            : null;

        // Adjust stock locally for any still-pending offline sales so counts remain accurate
        pending.forEach((op) => {
            if (op.kind === 'sale' && Array.isArray(op.payload?.items)) {
                op.payload.items.forEach((it) => {
                    const prod = products.find((p) => Number(p.id) === Number(it.product_id));
                    if (prod) {
                        prod.available_stock = Math.max(0, Number(prod.available_stock || 0) - Number(it.quantity || 0));
                    }
                });
            } else if (op.kind === 'stock_return' && op.payload) {
                (op.payload.items || []).forEach((it) => {
                    const prod = products.find((p) => Number(p.id) === Number(it.product_id));
                    if (prod) {
                        prod.available_stock = Math.max(0, Number(prod.available_stock || 0) - Number(it.quantity || 0));
                    }
                    const asg = assignments.find((a) => Number(a.id) === Number(op.payload.assignment_id));
                    const aItem = asg ? asg.items.find((i) => Number(i.assignment_item_id) === Number(it.assignment_item_id) || Number(i.product_id) === Number(it.product_id)) : null;
                    if (aItem) {
                        aItem.returnable = Math.max(0, Number(aItem.returnable || 0) - Number(it.quantity || 0));
                        aItem.on_vehicle = Math.max(0, Number(aItem.on_vehicle || 0) - Number(it.quantity || 0));
                        aItem.returned_quantity = Number(aItem.returned_quantity || 0) + Number(it.quantity || 0);
                    }
                });
            } else if (op.kind === 'customer' && op.payload) {
                customers.unshift({
                    id: null,
                    temp_id: op.payload.temp_id,
                    name: op.payload.name,
                    phone: op.payload.phone || '',
                    email: '',
                    type: op.payload.type || 'retail',
                    due: 0,
                    is_offline: true
                });
                // Nayi offline shop order wali list mein bhi dikhe
                if (shopOrdersBlock) {
                    shopOrdersBlock.shops.unshift({
                        id: null,
                        temp_id: op.payload.temp_id,
                        name: op.payload.name,
                        phone: op.payload.phone || '',
                        area: '',
                        due: 0
                    });
                }
            }
        });

        await idbPut(STORE_SNAP, {
            key: 'active',
            driver: data.driver || null,
            vehicle: data.vehicle || null,
            products,
            customers,
            assignments,
            shop_orders_enabled: Boolean(data.shop_orders_enabled),
            shop_orders: shopOrdersBlock,
            server_time: data.server_time || new Date().toISOString(),
            updated_at: Date.now()
        });
        window.dispatchEvent(new CustomEvent('jt-bootstrap-updated', { detail: { products, customers } }));

        // Shop Orders: server ke my_orders ko local records mein merge karein.
        // Jo local orders abhi sync nahi hue (pending/rejected), woh mehfooz rehte hain.
        if (data.shop_orders && Array.isArray(data.shop_orders.my_orders)) {
            const serverOrders = data.shop_orders.my_orders;
            const serverKeys = new Set();
            for (const so of serverOrders) {
                const key = so.client_ref || ('srv-' + so.id);
                serverKeys.add(key);
                const existing = await getLocalShopOrder(key);
                const rec = serverOrderToRecord(so);
                // Agar local tabdeeli/cancel abhi queue mein hai to server
                // status se overwrite na karein — sync result faisla karega.
                if (existing && existing.sync_state === 'pending') {
                    rec.items = existing.items;
                    rec.total = existing.total;
                    rec.notes = existing.notes;
                    rec.delivery_date = existing.delivery_date;
                    rec.sync_state = 'pending';
                    rec.pending_action = existing.pending_action || null;
                }
                if (existing && existing.sync_state === 'rejected') {
                    rec.sync_state = 'rejected';
                    rec.reject_reason = existing.reject_reason;
                }
                await idbPut(STORE_ORDERS, rec);
            }
            // Server par jo synced record ab nahi raha (50 se purana) use hata dein;
            // pending/rejected local records kabhi nahi hat-te.
            const locals = await getLocalShopOrders();
            for (const loc of locals) {
                if (loc.sync_state === 'synced' && !serverKeys.has(loc.client_ref)) {
                    await idbDelete(STORE_ORDERS, loc.client_ref);
                }
            }
            window.dispatchEvent(new CustomEvent('jt-shop-orders-changed', { detail: {} }));
        }
    }

    // ---------------------------------------------------------------
    // Shop Orders — local records (Mere Orders offline rendering)
    // ---------------------------------------------------------------
    function serverOrderToRecord(so) {
        return {
            client_ref: so.client_ref || ('srv-' + so.id),
            server_id: so.id,
            order_no: so.order_no || null,
            customer_id: so.customer_id || null,
            temp_customer_id: null,
            shop_name: so.shop_name || '',
            items: (so.items || []).map((i) => ({ ...i })),
            total: Number(so.total || 0),
            notes: so.notes || '',
            delivery_date: so.delivery_date || null,
            status: so.status || 'pending',
            sync_state: 'synced',
            reject_reason: null,
            pending_action: null,
            sale_invoice: so.sale_invoice || null,
            created_at: so.created_at ? Date.parse(so.created_at) : Date.now(),
            updated_at: Date.now()
        };
    }

    async function getLocalShopOrders() {
        try {
            const rows = await idbGetAll(STORE_ORDERS);
            return rows.sort((a, b) => (b.created_at || 0) - (a.created_at || 0));
        } catch (_) {
            return [];
        }
    }

    async function getLocalShopOrder(clientRef) {
        if (!clientRef) return null;
        try {
            return await idbGet(STORE_ORDERS, clientRef);
        } catch (_) {
            return null;
        }
    }

    async function upsertLocalShopOrder(record) {
        if (!record || !record.client_ref) return null;
        record.updated_at = Date.now();
        await idbPut(STORE_ORDERS, record);
        window.dispatchEvent(new CustomEvent('jt-shop-orders-changed', { detail: { record } }));
        return record;
    }

    async function deleteLocalShopOrder(clientRef) {
        if (!clientRef) return;
        await idbDelete(STORE_ORDERS, clientRef);
        window.dispatchEvent(new CustomEvent('jt-shop-orders-changed', { detail: {} }));
    }

    async function saveServerShopOrder(order) {
        if (!order) return null;
        const rec = serverOrderToRecord(order);
        const existing = await getLocalShopOrder(rec.client_ref);
        if (existing && existing.created_at) rec.created_at = existing.created_at;
        return upsertLocalShopOrder(rec);
    }

    async function removeQueued(clientRef) {
        if (!clientRef) return;
        await idbDelete(STORE_QUEUE, clientRef);
        await updateBar();
    }

    async function applyLocalSaleDeduction(items) {
        const snap = await getSnapshot();
        if (!snap || !Array.isArray(snap.products) || !Array.isArray(items)) return;
        items.forEach((it) => {
            const prod = snap.products.find((p) => Number(p.id) === Number(it.product_id));
            if (prod) {
                prod.available_stock = Math.max(0, Number(prod.available_stock || 0) - Number(it.quantity || 0));
            }
        });
        await idbPut(STORE_SNAP, snap);
    }

    async function enqueue(kind, payload, summary, customRef) {
        const clientRef = customRef || genRef(kind === 'sale' ? 'OFF' : kind === 'payment' ? 'OFFPAY' : kind === 'stock_return' ? 'OFFRET' : kind === 'shop_order' ? 'SOFF' : kind === 'shop_order_update' ? 'SOFFU' : kind === 'shop_order_cancel' ? 'SOFFC' : 'OFFCUST');
        const entry = {
            client_ref: clientRef,
            kind,
            payload,
            summary: summary || {},
            created_at: Date.now(),
            status: 'pending',
            last_error: null
        };
        await idbPut(STORE_QUEUE, entry);
        if (kind === 'sale' && Array.isArray(payload?.items)) {
            await applyLocalSaleDeduction(payload.items);
        }
        if (kind === 'stock_return' && Array.isArray(payload?.items)) {
            await applyLocalSaleDeduction(payload.items);
            const snap = await getSnapshot();
            if (snap && Array.isArray(snap.assignments)) {
                const asg = snap.assignments.find((a) => Number(a.id) === Number(payload.assignment_id));
                if (asg) {
                    payload.items.forEach((it) => {
                        const aItem = asg.items.find((i) => Number(i.assignment_item_id) === Number(it.assignment_item_id) || Number(i.product_id) === Number(it.product_id));
                        if (aItem) {
                            aItem.returnable = Math.max(0, Number(aItem.returnable || 0) - Number(it.quantity || 0));
                            aItem.on_vehicle = Math.max(0, Number(aItem.on_vehicle || 0) - Number(it.quantity || 0));
                            aItem.returned_quantity = Number(aItem.returned_quantity || 0) + Number(it.quantity || 0);
                        }
                    });
                    await idbPut(STORE_SNAP, snap);
                }
            }
        }
        await updateBar();
        window.dispatchEvent(new CustomEvent('jt-offline-queue-changed', { detail: entry }));
        return entry;
    }

    const BOOTSTRAP_COOLDOWN_MS = 60 * 1000;
    const WARM_COOLDOWN_MS = 15 * 60 * 1000;
    let bootFetchPromise = null;

    function readTs(key) {
        try { return Number(localStorage.getItem(key) || 0) || 0; } catch (_) { return 0; }
    }
    function writeTs(key) {
        try { localStorage.setItem(key, String(Date.now())); } catch (_) {}
    }

    async function refreshBootstrap(force = false) {
        if (!navigator.onLine) return null;
        if (!force && (Date.now() - readTs('jt_offline_boot_at')) < BOOTSTRAP_COOLDOWN_MS) {
            const existing = await getSnapshot();
            if (existing) return existing;
        }
        if (bootFetchPromise) return bootFetchPromise;
        bootFetchPromise = (async () => {
            try {
                const res = await fetch(bootstrapUrl(), {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });
                if (res.status === 401 || (res.redirected && res.url.includes('/login'))) {
                    sessionExpired = true;
                    await updateBar();
                    return null;
                }
                if (!res.ok) return null;
                const data = await res.json();
                sessionExpired = false;
                await saveBootstrap(data);
                writeTs('jt_offline_boot_at');
                return data;
            } catch (_) {
                return null;
            } finally {
                bootFetchPromise = null;
            }
        })();
        return bootFetchPromise;
    }

    // Net wapas aane par snapshot taaza karen — queue khali ho tab bhi.
    // Pehle khali queue par syncNow foran wapas aa jata tha, is liye online
    // mein daali gayi nayi entries (stock/products/prices/orders) agla page
    // khulne tak device par nahi aati theen. Pending ops hon to syncNow
    // wala rasta hi chalta hai; queue ko refresh haath nahi lagata.
    // 30 second ka throttle + in-flight dedupe spam rokta hai.
    let lastReconnectRefreshAt = 0;
    async function refreshOnReconnect() {
        if (!navigator.onLine || isSyncing) return;
        const pending = await getPending();
        if (pending.length > 0) {
            await syncNow(false);
            return;
        }
        const now = Date.now();
        if (now - lastReconnectRefreshAt < 30000) return;
        lastReconnectRefreshAt = now;
        await refreshBootstrap(true);
        await updateBar();
    }

    async function syncNow(silent) {
        if (isSyncing) return { syncing: true };
        const pending = await getPending();
        if (pending.length === 0) {
            await updateBar();
            return { synced: 0 };
        }
        if (!navigator.onLine) {
            if (!silent) notify('warning', 'Internet band hai — Net ON karte hi data khud upload hoga.');
            await updateBar();
            return { offline: true };
        }

        isSyncing = true;
        await updateBar();

        try {
            // 1. Verify active session & obtain fresh CSRF token
            const bootRes = await fetch(bootstrapUrl(), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });

            if (bootRes.status === 401 || (bootRes.redirected && bootRes.url.includes('/login'))) {
                sessionExpired = true;
                if (!silent) notify('warning', 'Session expire ho gaya hai — Sync ke liye dobara login karein (offline data mehfooz hai).');
                await updateBar();
                return { sessionExpired: true };
            }

            if (bootRes.ok) {
                const bootData = await bootRes.json();
                sessionExpired = false;
                if (bootData.csrf_token) setCsrfToken(bootData.csrf_token);
            }

            // 2. Upload queued operations in chronological order
            const operations = pending.map((op) => ({
                client_ref: op.client_ref,
                kind: op.kind,
                payload: op.payload
            }));

            const syncRes = await fetch('/driver/offline-sync', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken()
                },
                body: JSON.stringify({ operations, device_id: deviceId(), device_label: deviceLabel() })
            });

            if (syncRes.status === 401 || syncRes.status === 419 || (syncRes.redirected && syncRes.url.includes('/login'))) {
                sessionExpired = true;
                if (!silent) notify('warning', 'Sync ke liye page refresh / login karein — aapka offline data mehfooz hai.');
                await updateBar();
                return { sessionExpired: true };
            }

            const data = await syncRes.json();
            if (!syncRes.ok || !data.success) {
                if (!silent) notify('error', data.message || 'Sync failed. Dobara try karein.');
                await updateBar();
                return { error: data.message || 'Sync error' };
            }

            let uploadedCount = 0;
            const tempMap = {};

            let reviewCount = 0;
            for (const r of (data.results || [])) {
                const isShopOrderOp = String(r.kind || '').indexOf('shop_order') === 0;
                if (isShopOrderOp && (r.status === 'synced' || r.status === 'duplicate')) {
                    uploadedCount++;
                    if (r.order) {
                        await saveServerShopOrder(r.order);
                    }
                    await idbDelete(STORE_QUEUE, r.client_ref);
                    if (r.message) notify('success', r.message);
                    continue;
                }
                if (isShopOrderOp && r.status === 'rejected') {
                    // Admin ne confirm kar diya / module band — op queue se
                    // hata dein, driver ko wajah batayein, local record par
                    // server ki halat laga dein.
                    const queuedOp = pending.find((p) => p.client_ref === r.client_ref);
                    let rec = null;
                    if (r.order) {
                        rec = serverOrderToRecord(r.order);
                    } else if (queuedOp && queuedOp.payload && queuedOp.payload.order_client_ref) {
                        rec = await getLocalShopOrder(queuedOp.payload.order_client_ref);
                    } else if (queuedOp && queuedOp.kind === 'shop_order') {
                        rec = await getLocalShopOrder(r.client_ref);
                    }
                    if (rec) {
                        rec.sync_state = 'rejected';
                        rec.reject_reason = r.message || 'Sync nahi ho saka.';
                        rec.pending_action = null;
                        rec.updated_at = Date.now();
                        await idbPut(STORE_ORDERS, rec);
                    }
                    await idbDelete(STORE_QUEUE, r.client_ref);
                    notify('warning', r.message || 'Order sync nahi ho saka.');
                    window.dispatchEvent(new CustomEvent('jt-shop-orders-changed', { detail: {} }));
                    continue;
                }
                if (r.status === 'review') {
                    reviewCount++;
                    uploadedCount++;
                    await idbDelete(STORE_QUEUE, r.client_ref);
                } else if (r.status === 'synced' || r.status === 'duplicate') {
                    uploadedCount++;
                    if (r.kind === 'customer' && r.temp_id && r.server_id) {
                        tempMap[r.temp_id] = r.server_id;
                    }
                    await idbDelete(STORE_QUEUE, r.client_ref);
                } else {
                    const row = pending.find((p) => p.client_ref === r.client_ref);
                    if (row) {
                        row.status = 'error';
                        row.last_error = r.message || 'Error';
                        await idbPut(STORE_QUEUE, row);
                    }
                }
            }

            // Rewrite any remaining un-synced items that pointed to resolved temp customer IDs
            if (Object.keys(tempMap).length > 0) {
                const remaining = await getPending();
                for (const item of remaining) {
                    const tid = item.payload?.temp_customer_id;
                    if (tid && tempMap[tid]) {
                        item.payload.customer_id = tempMap[tid];
                        await idbPut(STORE_QUEUE, item);
                    }
                }
            }

            if (data.bootstrap) {
                await saveBootstrap(data.bootstrap);
                writeTs('jt_offline_boot_at');
            }

            if (reviewCount > 0) {
                notify('warning', 'Stock return upload ho gaya, zyada quantity Admin Review mein gayi hai.');
            }
            if (uploadedCount > 0) {
                notify('success', `✓ ${uploadedCount} offline record(s) server par upload ho gaye!`);
                window.dispatchEvent(new CustomEvent('jt-driver-synced', { detail: { count: uploadedCount, data } }));
            } else if (!silent) {
                const failed = (data.results || []).find((r) => r.status === 'error');
                if (failed) notify('error', 'Sync issue: ' + failed.message);
            }

            await updateBar();
            return { synced: uploadedCount };
        } catch (err) {
            if (!silent) notify('warning', 'Internet connection unstable hai — net aate hi phir sync hoga.');
            await updateBar();
            return { error: err?.message || 'Network error' };
        } finally {
            isSyncing = false;
            await updateBar();
        }
    }

    function ensureBarContainer() {
        let bar = document.getElementById('jt-offline-bar');
        if (bar) return bar;
        const slot = document.getElementById('drv-offline-slot');
        bar = document.createElement('div');
        bar.id = 'jt-offline-bar';
        if (slot) {
            slot.appendChild(bar);
        } else {
            bar.style.cssText = 'position:sticky;top:0;z-index:42;';
            document.body.insertBefore(bar, document.body.firstChild);
        }
        return bar;
    }

    async function triggerInstall() {
        if (!deferredInstallPrompt) return;
        deferredInstallPrompt.prompt();
        const choice = await deferredInstallPrompt.userChoice;
        if (choice?.outcome === 'accepted') {
            notify('success', 'Jalil Traders Driver App install ho rahi hai!');
        }
        deferredInstallPrompt = null;
        await updateBar();
    }

    function dismissInstall() {
        installDismissed = true;
        try { sessionStorage.setItem('jt_pwa_dismissed', '1'); } catch (_) {}
        updateBar();
    }

    async function updateBar() {
        const bar = ensureBarContainer();
        if (!bar) return;
        const pending = await getPending();
        const online = navigator.onLine;
        const count = pending.length;
        const canInstall = Boolean(deferredInstallPrompt) && !installDismissed;

        // Dashboard "Shop Orders" card ka sync badge
        const ordersBadge = document.getElementById('drv-orders-sync-badge');
        if (ordersBadge) {
            const orderOps = pending.filter((op) => String(op.kind || '').indexOf('shop_order') === 0).length;
            ordersBadge.textContent = orderOps > 0 ? ('⏳ ' + orderOps + ' to sync') : '';
            ordersBadge.style.display = orderOps > 0 ? '' : 'none';
        }

        if (online && count === 0 && !canInstall && !sessionExpired && !isSyncing) {
            bar.style.display = 'none';
            bar.innerHTML = '';
            return;
        }

        bar.style.display = 'block';

        let bg = '#0A2540';
        let border = '#123A62';
        let dotColor = '#00A651';
        let title = 'Online';
        let sub = '';

        if (!online) {
            bg = '#0A2540';
            border = '#E11D2E';
            dotColor = '#E11D2E';
            title = 'You are offline — changes will sync automatically';
            sub = count > 0
                ? `${count} pending`
                : 'Bills will be saved on this phone';
        } else if (sessionExpired) {
            bg = '#7C2D12';
            border = '#EA580C';
            dotColor = '#FACC15';
            title = 'Session expired — please log in again';
            sub = `${count} offline item(s) saved on this device`;
        } else if (isSyncing) {
            bg = '#0A2540';
            border = '#00A651';
            dotColor = '#FACC15';
            title = `Syncing… ${count} pending`;
            sub = 'Sending records to the server';
        } else if (count > 0) {
            bg = '#0A2540';
            border = '#F59E0B';
            dotColor = '#F59E0B';
            title = `${count} pending — Sync now`;
            sub = 'You are online — sync now';
        } else if (canInstall) {
            bg = '#0A2540';
            border = '#00A651';
            dotColor = '#00A651';
            title = 'Jalil Traders Driver App';
            sub = 'Install for offline use';
        }

        const actionBtn = sessionExpired
            ? `<a href="/login" style="background:#ffffff;color:#0A2540;padding:5px 12px;border-radius:999px;font-size:11px;font-weight:900;text-decoration:none;white-space:nowrap;">Log in</a>`
            : (online && count > 0 && !isSyncing)
                ? `<button type="button" onclick="window.JTDriverOffline.syncNow(false)" style="background:#00A651;color:#fff;border:0;padding:5px 12px;border-radius:999px;font-size:11px;font-weight:900;cursor:pointer;white-space:nowrap;">↑ Sync Now (${count})</button>`
                : '';

        const installBtn = canInstall
            ? `<div style="display:flex;align-items:center;gap:6px;">
                    <button type="button" onclick="window.JTDriverOffline.installApp()" style="background:#E11D2E;color:#fff;border:0;padding:5px 11px;border-radius:999px;font-size:11px;font-weight:900;cursor:pointer;white-space:nowrap;">+ Install App</button>
                    <button type="button" onclick="window.JTDriverOffline.dismissInstall()" style="background:rgba(255,255,255,.14);color:#fff;border:0;width:22px;height:22px;border-radius:999px;font-size:11px;font-weight:900;cursor:pointer;">×</button>
               </div>`
            : '';

        bar.innerHTML = `
            <div style="background:${bg};color:#fff;border-bottom:2px solid ${border};padding:7px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px;font-family:Figtree,sans-serif;">
                <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                    <span style="width:9px;height:9px;border-radius:999px;background:${dotColor};flex-shrink:0;display:inline-block;"></span>
                    <div style="min-width:0;line-height:1.2;">
                        <div style="font-size:12px;font-weight:900;letter-spacing:.02em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${title}</div>
                        ${sub ? `<div style="font-size:10.5px;color:#CBD5E1;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${sub}</div>` : ''}
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                    ${actionBtn}
                    ${installBtn}
                </div>
            </div>
        `;
    }

    // ---------------------------------------------------------------
    // Phase 4: Device identity + PIN lock (main offline jaisa hi nizam)
    // ---------------------------------------------------------------
    function deviceId() {
        try {
            let id = localStorage.getItem('jt_device_id');
            if (!id) {
                id = (window.crypto && crypto.randomUUID)
                    ? crypto.randomUUID()
                    : 'dev-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
                localStorage.setItem('jt_device_id', id);
            }
            return id;
        } catch (_) {
            return 'dev-unknown';
        }
    }

    function deviceLabel() {
        const ua = navigator.userAgent || '';
        let os = 'Device';
        if (/Android/i.test(ua)) os = 'Android';
        else if (/iPhone|iPad/i.test(ua)) os = 'iPhone/iPad';
        else if (/Windows/i.test(ua)) os = 'Windows PC';
        else if (/Macintosh/i.test(ua)) os = 'Mac';
        else if (/Linux/i.test(ua)) os = 'Linux PC';
        let browser = '';
        if (/Edg\//i.test(ua)) browser = 'Edge';
        else if (/Chrome\//i.test(ua)) browser = 'Chrome';
        else if (/Firefox\//i.test(ua)) browser = 'Firefox';
        else if (/Safari\//i.test(ua)) browser = 'Safari';
        return (os + (browser ? ' — ' + browser : '')).slice(0, 120);
    }

    function bootstrapUrl() {
        return '/driver/offline-bootstrap?device_id=' + encodeURIComponent(deviceId())
            + '&device_label=' + encodeURIComponent(deviceLabel());
    }

    const PIN_IDLE_MS = 10 * 60 * 1000;
    const PIN_MAX_ATTEMPTS = 5;
    const PIN_LOCKOUT_MS = 5 * 60 * 1000;
    let pinLocked = false;
    let pinEntry = '';

    function pinVerifier() {
        try {
            const raw = localStorage.getItem('jt_drv_pin_verifier');
            if (raw) return JSON.parse(raw);
        } catch (_) {}
        return null;
    }

    function storePinVerifier(pin) {
        try {
            if (pin && pin.salt && pin.hash) localStorage.setItem('jt_drv_pin_verifier', JSON.stringify(pin));
            else localStorage.removeItem('jt_drv_pin_verifier');
        } catch (_) {}
    }

    function pinUnlockedAt() {
        try { return parseInt(sessionStorage.getItem('jt_drv_pin_unlocked_at') || '0', 10) || 0; } catch (_) { return 0; }
    }

    function markPinActivity() {
        if (pinLocked) return;
        try { sessionStorage.setItem('jt_drv_pin_unlocked_at', String(Date.now())); } catch (_) {}
    }

    function pinShouldLock() {
        if (!pinVerifier()) return false;
        const unlockedAt = pinUnlockedAt();
        if (!unlockedAt) return true;
        return (Date.now() - unlockedAt) > PIN_IDLE_MS;
    }

    async function sha256Hex(text) {
        const buf = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(text));
        return Array.from(new Uint8Array(buf)).map((b) => b.toString(16).padStart(2, '0')).join('');
    }

    function pinLockoutUntil() {
        try { return parseInt(localStorage.getItem('jt_drv_pin_lockout_until') || '0', 10) || 0; } catch (_) { return 0; }
    }

    function showPinLock() {
        if (pinLocked || !pinVerifier()) return;
        pinLocked = true;
        pinEntry = '';

        let overlay = document.getElementById('jt-drv-pin-lock');
        if (overlay) overlay.remove();
        overlay = document.createElement('div');
        overlay.id = 'jt-drv-pin-lock';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:10090;background:linear-gradient(135deg,#061729,#0A2540 55%,#123A62);display:flex;align-items:center;justify-content:center;padding:16px;font-family:Figtree,sans-serif;';

        const dots = () => [0, 1, 2, 3].map((i) =>
            '<span style="width:16px;height:16px;border-radius:999px;border:2px solid #fff;display:inline-block;background:' + (pinEntry.length > i ? '#00A651' : 'transparent') + ';"></span>'
        ).join('');

        const lockoutLeft = pinLockoutUntil() - Date.now();

        overlay.innerHTML =
            '<div style="background:#fff;border-radius:24px;max-width:340px;width:100%;padding:26px 22px;text-align:center;box-shadow:0 24px 50px rgba(0,0,0,.4);">' +
                '<div style="font-weight:900;font-size:18px;color:#0A2540;">Offline PIN Lagayein</div>' +
                '<p style="font-size:12.5px;color:#475569;font-weight:600;margin:6px 0 0;">Driver app ki hifazat ke liye apna 4-hindsay ka PIN dalen.</p>' +
                '<div id="jt-drv-pin-dots" style="display:flex;gap:12px;justify-content:center;margin:20px 0 6px;">' + dots() + '</div>' +
                '<div id="jt-drv-pin-msg" style="min-height:20px;font-size:12.5px;font-weight:800;color:#E11D2E;">' +
                    (lockoutLeft > 0 ? 'Zyada ghalat koshishen — ' + Math.ceil(lockoutLeft / 60000) + ' minute baad try karen.' : '') +
                '</div>' +
                '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:10px;">' +
                    ['1', '2', '3', '4', '5', '6', '7', '8', '9', '', '0', '⌫'].map((k) =>
                        k === '' ? '<span></span>' :
                        '<button type="button" data-pin-key="' + k + '" style="padding:14px 0;border-radius:14px;border:2px solid #E2E8F0;background:#F8FAFC;font-size:18px;font-weight:900;color:#0A2540;cursor:pointer;">' + k + '</button>'
                    ).join('') +
                '</div>' +
                '<p style="font-size:11px;color:#94A3B8;font-weight:600;margin:14px 0 0;">PIN bhool gaye hain? Admin se reset karwayein.</p>' +
            '</div>';

        document.body.appendChild(overlay);

        const msgEl = overlay.querySelector('#jt-drv-pin-msg');
        const dotsEl = overlay.querySelector('#jt-drv-pin-dots');

        async function submitPin() {
            const verifier = pinVerifier();
            if (!verifier) { hidePinLock(); return; }
            const hash = await sha256Hex(verifier.salt + ':' + pinEntry);
            if (hash === verifier.hash) {
                try {
                    localStorage.removeItem('jt_drv_pin_attempts');
                    localStorage.removeItem('jt_drv_pin_lockout_until');
                    sessionStorage.setItem('jt_drv_pin_unlocked_at', String(Date.now()));
                } catch (_) {}
                hidePinLock();
                notify('success', 'PIN theek hai — khush amdeed!');
                return;
            }
            let attempts = 0;
            try { attempts = parseInt(localStorage.getItem('jt_drv_pin_attempts') || '0', 10) || 0; } catch (_) {}
            attempts++;
            pinEntry = '';
            dotsEl.innerHTML = dots();
            if (attempts >= PIN_MAX_ATTEMPTS) {
                try {
                    localStorage.setItem('jt_drv_pin_lockout_until', String(Date.now() + PIN_LOCKOUT_MS));
                    localStorage.removeItem('jt_drv_pin_attempts');
                } catch (_) {}
                msgEl.textContent = 'Zyada ghalat koshishen — 5 minute baad try karen.';
            } else {
                try { localStorage.setItem('jt_drv_pin_attempts', String(attempts)); } catch (_) {}
                msgEl.textContent = 'PIN ghalat hai. (' + attempts + '/' + PIN_MAX_ATTEMPTS + ' koshishen)';
            }
        }

        overlay.querySelectorAll('[data-pin-key]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (pinLockoutUntil() > Date.now()) {
                    msgEl.textContent = 'Abhi lock hai — thodi dair baad try karen.';
                    return;
                }
                const key = btn.getAttribute('data-pin-key');
                if (key === '⌫') pinEntry = pinEntry.slice(0, -1);
                else if (pinEntry.length < 4) pinEntry += key;
                dotsEl.innerHTML = dots();
                if (pinEntry.length === 4) submitPin();
            });
        });
    }

    function hidePinLock() {
        pinLocked = false;
        pinEntry = '';
        const overlay = document.getElementById('jt-drv-pin-lock');
        if (overlay) overlay.remove();
    }

    function initPinLock() {
        if (!pinVerifier()) return;
        if (pinShouldLock()) showPinLock();
        else markPinActivity();

        let lastActivityWrite = 0;
        const onActivity = () => {
            if (pinLocked) return;
            const now = Date.now();
            if (now - lastActivityWrite > 30000) {
                lastActivityWrite = now;
                markPinActivity();
            }
        };
        ['click', 'keydown', 'touchstart'].forEach((ev) => document.addEventListener(ev, onActivity, { passive: true }));

        setInterval(() => {
            if (!pinLocked && pinShouldLock()) showPinLock();
        }, 30000);
    }

    function registerServiceWorker() {
        if (!('serviceWorker' in navigator)) return;
        window.addEventListener('load', async () => {
            // Phase 4: purani root-scope ('/') driver registration hataein —
            // ab driver SW sirf /driver/ scope par chalega taake main SW
            // se takrao na ho (shared device par dono sath chal saken).
            try {
                const regs = await navigator.serviceWorker.getRegistrations();
                for (const r of regs) {
                    const script = (r.active && r.active.scriptURL) || (r.installing && r.installing.scriptURL) || (r.waiting && r.waiting.scriptURL) || '';
                    if (script.indexOf('driver-sw.js') !== -1 && new URL(r.scope).pathname === '/') {
                        await r.unregister();
                    }
                }
            } catch (_) {}

            navigator.serviceWorker.register('/driver-sw.js', { scope: '/driver/' })
                .then((reg) => {
                    const warm = () => {
                        if (!navigator.onLine) return;
                        if ((Date.now() - readTs('jt_sw_warm_at')) < WARM_COOLDOWN_MS) return;
                        const target = reg.active || navigator.serviceWorker.controller;
                        if (target) {
                            writeTs('jt_sw_warm_at');
                            setTimeout(() => {
                                target.postMessage({
                                    type: 'WARM_PAGES',
                                    urls: ['/driver/dashboard', '/driver/pos', '/driver/sales', '/driver/stock', '/driver/orders', '/driver/orders/create']
                                });
                            }, 2500);
                        }
                    };
                    if (reg.active) warm();
                    reg.addEventListener('updatefound', () => {
                        const nw = reg.installing;
                        if (nw) nw.addEventListener('statechange', () => { if (nw.state === 'activated') warm(); });
                    });
                })
                .catch(() => {});
        });
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredInstallPrompt = e;
        updateBar();
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        notify('success', '✓ Jalil Traders Driver App install ho gayi!');
        updateBar();
    });

    window.addEventListener('online', () => {
        updateBar();
        setTimeout(() => {
            refreshOnReconnect();
        }, 900);
    });

    // Tab/app dobara samne aaye aur net mojood ho to snapshot taaza karen
    // (30s throttle andar mojood hai).
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && navigator.onLine) {
            refreshOnReconnect();
        }
    });

    window.addEventListener('offline', () => {
        updateBar();
    });

    // ---------------------------------------------------------------
    // Offline stock return — return forms intercept (sirf offline par)
    // ---------------------------------------------------------------
    function assignmentIdFromAction(form) {
        const action = form.getAttribute('action') || '';
        const m = action.match(/\/driver\/stock\/(\d+)\//);
        return m ? Number(m[1]) : null;
    }

    async function handleOfflineStockReturn(form) {
        const assignmentId = assignmentIdFromAction(form);
        if (!assignmentId) return;
        const items = [];
        form.querySelectorAll('input[name^="quantities["]').forEach((input) => {
            const m = input.name.match(/quantities\[(\d+)\]/);
            const qty = parseFloat(input.value || '0');
            if (m && qty > 0) {
                items.push({ assignment_item_id: Number(m[1]), quantity: qty });
            }
        });
        if (items.length === 0) {
            notify('error', 'Return quantity likhein.');
            return;
        }
        // product_id bhi sath bhejein (snapshot se) taake local stock adjust ho
        const snap = await getSnapshot();
        const asg = snap && Array.isArray(snap.assignments) ? snap.assignments.find((a) => Number(a.id) === assignmentId) : null;
        if (asg) {
            items.forEach((it) => {
                const aItem = asg.items.find((i) => Number(i.assignment_item_id) === it.assignment_item_id);
                if (aItem) it.product_id = aItem.product_id;
            });
        }
        await enqueue('stock_return', { assignment_id: assignmentId, items }, { assignment_id: assignmentId });
        notify('success', 'Stock return offline save ho gaya — net aane par upload hoga.');
        window.location.href = '/driver/stock';
    }

    async function handleOfflineFullReturn(form) {
        const assignmentId = assignmentIdFromAction(form);
        if (!assignmentId) return;
        const snap = await getSnapshot();
        const asg = snap && Array.isArray(snap.assignments) ? snap.assignments.find((a) => Number(a.id) === assignmentId) : null;
        if (!asg) {
            notify('error', 'Assignment data device mein nahi hai — net par page khol kar phir try karein.');
            return;
        }
        const items = asg.items
            .filter((i) => Number(i.returnable || 0) > 0)
            .map((i) => ({ assignment_item_id: i.assignment_item_id, product_id: i.product_id, quantity: Number(i.returnable) }));
        if (items.length === 0) {
            notify('error', 'Gaari par wapas karne ke liye stock nahi hai.');
            return;
        }
        await enqueue('stock_return', { assignment_id: assignmentId, items }, { assignment_id: assignmentId, full: true });
        notify('success', 'Poora stock return offline save ho gaya — net aane par upload hoga.');
        window.location.href = '/driver/stock';
    }

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (navigator.onLine) return;
        const action = form.getAttribute('action') || '';
        if (form.id === 'driver-return-form') {
            e.preventDefault();
            e.stopPropagation();
            handleOfflineStockReturn(form);
        } else if (/\/driver\/stock\/\d+\/fullReturn/.test(action)) {
            e.preventDefault();
            e.stopPropagation();
            handleOfflineFullReturn(form);
        }
    }, true);

    registerServiceWorker();

    window.addEventListener('DOMContentLoaded', async () => {
        initPinLock();
        await updateBar();
        if (navigator.onLine) {
            await syncNow(true);
            await refreshBootstrap();
        }
    });

    window.JTDriverOffline = {
        ready: openDb().catch(() => null),
        genRef,
        enqueue,
        removeQueued,
        getPending,
        getSnapshot,
        saveBootstrap,
        refreshBootstrap,
        refreshOnReconnect,
        syncNow,
        updateBar,
        getLocalShopOrders,
        getLocalShopOrder,
        upsertLocalShopOrder,
        deleteLocalShopOrder,
        saveServerShopOrder,
        installApp: triggerInstall,
        dismissInstall,
        lockNow: showPinLock,
        deviceId,
        isOnline: () => navigator.onLine
    };
})();
