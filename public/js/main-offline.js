// Jalil Traders — Main Offline Phase 1 (client half).
// Driver offline (driver-offline.js) ki structure mirror ki gayi hai:
// IndexedDB snapshot + queue, offline bar, auto-sync, session-expired par
// queue mehfooz. Yeh script sirf tab load hoti hai jab server ne
// main-offline-enabled meta bheja ho (Super Admin global toggle + tenant
// 'offline' module dono ON).
(function () {
    'use strict';

    if (window.JTMainOffline) return;

    function metaContent(name) {
        const el = document.querySelector('meta[name="' + name + '"]');
        return el ? (el.getAttribute('content') || '') : '';
    }

    if (metaContent('main-offline-enabled') !== '1') return;

    const BOOTSTRAP_URL = metaContent('main-offline-bootstrap-url') || '/offline/bootstrap';
    const SYNC_URL = metaContent('main-offline-sync-url') || '/offline/sync';
    const TENANT_ID = metaContent('main-offline-tenant-id');
    const USER_ID = metaContent('main-offline-user-id');

    const DB_NAME = 'jt_main_offline_v1';
    const DB_VERSION = 1;
    const STORE_SNAP = 'snapshot';
    const STORE_QUEUE = 'queue';
    const KIND_ORDER = { customer: 0, sale: 1, payment: 2, expense: 3 };
    const WARM_PAGES = ['/dashboard', '/sales/create', '/sales', '/payments/create', '/payments', '/customers', '/customers/create', '/expenses/create', '/expenses', '/offline-reviews'];

    let dbPromise = null;
    let isSyncing = false;
    let sessionExpired = false;
    let offlineDisabled = false; // server ne 403 diya (toggle OFF)
    let snapshotReady = false;

    const origFetch = window.fetch ? window.fetch.bind(window) : null;

    // ---------------------------------------------------------------
    // IndexedDB helpers (driver pattern)
    // ---------------------------------------------------------------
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
        return new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readwrite');
            tx.objectStore(storeName).put(val);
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

    // ---------------------------------------------------------------
    // Small helpers
    // ---------------------------------------------------------------
    function genRef() {
        return 'm' + Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
    }

    function genTempId() {
        return 'tmp_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
    }

    function getCsrfToken() {
        return metaContent('csrf-token');
    }

    function setCsrfToken(token) {
        if (!token) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', token);
        document.querySelectorAll('input[name="_token"]').forEach((el) => { el.value = token; });
    }

    function num(v) {
        const n = parseFloat(v);
        return isNaN(n) ? 0 : n;
    }

    function fmt(n) {
        return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function esc(str) {
        return String(str ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function isTempId(v) {
        return typeof v === 'string' && v.indexOf('tmp') === 0;
    }

    function readTs(key) {
        try { return Number(localStorage.getItem(key) || 0) || 0; } catch (_) { return 0; }
    }

    function writeTs(key, val) {
        try { localStorage.setItem(key, String(val || Date.now())); } catch (_) {}
    }

    function lastSyncLabel() {
        const ts = readTs('jt_main_last_sync');
        if (!ts) return '';
        const d = new Date(ts);
        return 'Aakhri sync: ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
    }

    function notify(type, msg) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr[type](msg);
            return;
        }
        // Fallback toast (app layout mein toastr na ho to)
        let wrap = document.getElementById('jt-mo-toasts');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'jt-mo-toasts';
            wrap.style.cssText = 'position:fixed;right:14px;bottom:14px;z-index:10080;display:flex;flex-direction:column;gap:8px;max-width:min(92vw,360px);';
            document.body.appendChild(wrap);
        }
        const colors = { success: '#007A3D', error: '#B80A1A', warning: '#B45309', info: '#0A2540' };
        const el = document.createElement('div');
        el.style.cssText = 'background:' + (colors[type] || colors.info) + ';color:#fff;padding:11px 14px;border-radius:12px;font:700 13px Figtree,sans-serif;box-shadow:0 12px 28px rgba(10,37,64,.3);';
        el.textContent = msg;
        wrap.appendChild(el);
        setTimeout(() => { el.remove(); }, 4500);
    }

    // ---------------------------------------------------------------
    // Queue + snapshot
    // ---------------------------------------------------------------
    async function getPending() {
        try {
            const rows = await idbGetAll(STORE_QUEUE);
            return rows.sort((a, b) => (a.created_at || 0) - (b.created_at || 0));
        } catch (_) {
            return [];
        }
    }

    function ownPending(rows) {
        // Sirf isi tenant ke ops sync honge; dusre tenant ke purane ops
        // device par mehfooz rahenge lekin is user ke naam par nahi jayenge.
        return rows.filter((r) => !r.tenant_id || String(r.tenant_id) === String(TENANT_ID));
    }

    async function getSnapshot() {
        try {
            return await idbGet(STORE_SNAP, 'active');
        } catch (_) {
            return null;
        }
    }

    function saleTotalOf(payload) {
        let total = 0;
        (payload.items || []).forEach((it) => { total += num(it.quantity) * num(it.unit_price); });
        return Math.max(0, total - num(payload.discount));
    }

    // Server snapshot ko pending ops ke hisaab se local adjust karke save karein
    // taake offline stock/due counts durust rahen (driver pattern).
    async function saveBootstrap(data) {
        if (!data || typeof data !== 'object') return;
        if (data.csrf_token) setCsrfToken(data.csrf_token);

        const pending = ownPending(await getPending());
        const stock = Array.isArray(data.stock) ? data.stock.map((s) => ({ ...s })) : [];
        const customers = Array.isArray(data.customers) ? data.customers.map((c) => ({ ...c })) : [];

        pending.forEach((op) => {
            if (op.kind === 'sale' && op.payload) {
                (op.payload.items || []).forEach((it) => {
                    const row = stock.find((s) => Number(s.product_id) === Number(it.product_id) && Number(s.location_id) === Number(op.payload.location_id));
                    if (row) {
                        row.quantity = Math.max(0, num(row.quantity) - num(it.quantity));
                        row.available_quantity = Math.max(0, num(row.available_quantity) - num(it.quantity));
                    }
                });
                const dueAdd = Math.max(0, saleTotalOf(op.payload) - num(op.payload.paid_amount));
                const cust = findSnapshotCustomer(customers, op.payload);
                if (cust) cust.due = Math.max(0, num(cust.due) + dueAdd);
            } else if (op.kind === 'payment' && op.payload) {
                const cust = findSnapshotCustomer(customers, op.payload);
                if (cust) cust.due = Math.max(0, num(cust.due) - num(op.payload.amount));
            } else if (op.kind === 'customer' && op.payload) {
                customers.unshift({
                    id: op.payload.temp_id,
                    temp_id: op.payload.temp_id,
                    name: op.payload.name,
                    phone: op.payload.phone || '',
                    email: op.payload.email || '',
                    type: op.payload.type || 'retail',
                    address: op.payload.address || '',
                    area: op.payload.area || '',
                    due: 0,
                    is_offline: true
                });
            }
        });

        await idbPut(STORE_SNAP, {
            key: 'active',
            snapshot_version: data.snapshot_version || 1,
            server_time: data.server_time || new Date().toISOString(),
            tenant: data.tenant || null,
            user: data.user || null,
            locations: data.locations || [],
            products: data.products || [],
            stock,
            customers,
            expense_categories: data.expense_categories || [],
            expense_payment_methods: data.expense_payment_methods || [],
            payment_methods: data.payment_methods || [],
            updated_at: Date.now()
        });
        snapshotReady = true;
        window.dispatchEvent(new CustomEvent('jt-main-bootstrap-updated', { detail: { stock, customers } }));
    }

    function findSnapshotCustomer(customers, payload) {
        const raw = payload.customer_id;
        if (raw !== undefined && raw !== null && raw !== '') {
            return customers.find((c) => String(c.id) === String(raw)) || null;
        }
        if (payload.temp_customer_id) {
            return customers.find((c) => String(c.id) === String(payload.temp_customer_id) || String(c.temp_id || '') === String(payload.temp_customer_id)) || null;
        }
        return null;
    }

    async function applyLocalSaleDeduction(payload) {
        const snap = await getSnapshot();
        if (!snap || !Array.isArray(snap.stock)) return;
        (payload.items || []).forEach((it) => {
            const row = snap.stock.find((s) => Number(s.product_id) === Number(it.product_id) && Number(s.location_id) === Number(payload.location_id));
            if (row) {
                row.quantity = Math.max(0, num(row.quantity) - num(it.quantity));
                row.available_quantity = Math.max(0, num(row.available_quantity) - num(it.quantity));
            }
        });
        const cust = findSnapshotCustomer(snap.customers || [], payload);
        if (cust) cust.due = Math.max(0, num(cust.due) + Math.max(0, saleTotalOf(payload) - num(payload.paid_amount)));
        await idbPut(STORE_SNAP, snap);
    }

    async function enqueue(kind, payload, summary) {
        const entry = {
            client_ref: genRef(),
            kind,
            payload,
            summary: summary || {},
            created_at: Date.now(),
            client_created_at: new Date().toISOString(),
            status: 'pending',
            last_error: null,
            tenant_id: TENANT_ID,
            user_id: USER_ID
        };
        await idbPut(STORE_QUEUE, entry);
        if (kind === 'sale') {
            await applyLocalSaleDeduction(payload);
            applyStockToPos();
        } else if (kind === 'customer') {
            const snap = await getSnapshot();
            if (snap) {
                snap.customers = snap.customers || [];
                snap.customers.unshift({
                    id: payload.temp_id, temp_id: payload.temp_id, name: payload.name,
                    phone: payload.phone || '', email: payload.email || '',
                    type: payload.type || 'retail', address: payload.address || '',
                    area: payload.area || '', due: 0, is_offline: true
                });
                await idbPut(STORE_SNAP, snap);
            }
            mergeTempCustomersIntoSelects();
        } else if (kind === 'payment') {
            const snap = await getSnapshot();
            if (snap) {
                const cust = findSnapshotCustomer(snap.customers || [], payload);
                if (cust) {
                    cust.due = Math.max(0, num(cust.due) - num(payload.amount));
                    await idbPut(STORE_SNAP, snap);
                }
            }
        }
        await updateBar();
        window.dispatchEvent(new CustomEvent('jt-main-queue-changed', { detail: entry }));
        return entry;
    }

    // ---------------------------------------------------------------
    // Bootstrap fetch + sync
    // ---------------------------------------------------------------
    function isLoginRedirect(res) {
        return res && res.redirected && res.url && res.url.indexOf('/login') !== -1;
    }

    async function fetchBootstrap() {
        const res = await origFetch(BOOTSTRAP_URL, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        });
        if (res.status === 401 || res.status === 419 || isLoginRedirect(res)) {
            sessionExpired = true;
            await updateBar();
            return null;
        }
        if (res.status === 403) {
            offlineDisabled = true;
            await updateBar();
            return null;
        }
        if (!res.ok) return null;
        const data = await res.json();
        sessionExpired = false;
        offlineDisabled = false;
        await saveBootstrap(data);
        writeTs('jt_main_boot_at');
        applySnapshotToPage();
        return data;
    }

    const BOOTSTRAP_COOLDOWN_MS = 60 * 1000;
    let bootFetchPromise = null;

    async function refreshBootstrap(force) {
        if (!navigator.onLine || !origFetch) return null;
        if (!force && (Date.now() - readTs('jt_main_boot_at')) < BOOTSTRAP_COOLDOWN_MS) {
            const existing = await getSnapshot();
            if (existing) {
                snapshotReady = true;
                return existing;
            }
        }
        if (bootFetchPromise) return bootFetchPromise;
        bootFetchPromise = (async () => {
            try {
                return await fetchBootstrap();
            } catch (_) {
                return null;
            } finally {
                bootFetchPromise = null;
            }
        })();
        return bootFetchPromise;
    }

    function orderOps(rows) {
        return rows.slice().sort((a, b) => {
            const ka = KIND_ORDER[a.kind] ?? 9;
            const kb = KIND_ORDER[b.kind] ?? 9;
            if (ka !== kb) return ka - kb;
            return (a.created_at || 0) - (b.created_at || 0);
        });
    }

    async function syncNow(silent) {
        if (isSyncing || !origFetch) return { syncing: true };
        const all = await getPending();
        const pending = ownPending(all);
        if (pending.length === 0) {
            await updateBar();
            return { synced: 0 };
        }
        if (!navigator.onLine) {
            if (!silent) notify('warning', 'Internet band hai — net aate hi data khud sync ho jayega.');
            await updateBar();
            return { offline: true };
        }
        if (offlineDisabled) {
            await updateBar();
            return { disabled: true };
        }

        isSyncing = true;
        await updateBar();

        try {
            // 1. Fresh session/CSRF verify (driver pattern)
            const boot = await fetchBootstrap();
            if (sessionExpired) {
                if (!silent) notify('warning', 'Session khatam — dobara login karen, data mehfooz hai.');
                return { sessionExpired: true };
            }
            if (offlineDisabled) {
                if (!silent) notify('warning', 'Offline mode Admin ne band kar diya hai — data device mein mehfooz hai.');
                return { disabled: true };
            }
            if (!boot) {
                if (!silent) notify('warning', 'Server se rabta nahi ho saka — net theek hote hi phir sync hoga.');
                return { error: 'bootstrap_failed' };
            }

            // 2. Ordered batches (customers -> sales -> payments -> expenses), max 200
            const ordered = orderOps(await getPending().then(ownPending));
            let syncedTotal = 0;
            let reviewTotal = 0;
            let errorTotal = 0;
            const tempMapAll = {};

            for (let i = 0; i < ordered.length; i += 200) {
                const chunk = ordered.slice(i, i + 200);
                const ops = chunk.map((op) => ({
                    kind: op.kind,
                    client_ref: op.client_ref,
                    client_created_at: op.client_created_at || new Date(op.created_at || Date.now()).toISOString(),
                    payload: op.payload
                }));

                const res = await origFetch(SYNC_URL, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken()
                    },
                    body: JSON.stringify({ ops })
                });

                if (res.status === 401 || res.status === 419 || isLoginRedirect(res)) {
                    sessionExpired = true;
                    if (!silent) notify('warning', 'Session khatam — dobara login karen, data mehfooz hai.');
                    await updateBar();
                    return { sessionExpired: true };
                }
                if (res.status === 403) {
                    offlineDisabled = true;
                    await updateBar();
                    return { disabled: true };
                }

                const data = await res.json().catch(() => null);
                if (!res.ok || !data || !data.success) {
                    if (!silent) notify('error', (data && data.message) || 'Sync nahi ho saka. Dobara try karen.');
                    await updateBar();
                    return { error: 'sync_failed' };
                }

                const tempMap = data.temp_id_map || {};
                Object.keys(tempMap).forEach((k) => { tempMapAll[k] = tempMap[k]; });

                for (const r of (data.results || [])) {
                    if (r.status === 'synced' || r.status === 'duplicate') {
                        syncedTotal++;
                        await idbDelete(STORE_QUEUE, r.client_ref);
                    } else if (r.status === 'review') {
                        reviewTotal++;
                        syncedTotal++;
                        await idbDelete(STORE_QUEUE, r.client_ref);
                    } else {
                        errorTotal++;
                        const row = chunk.find((p) => p.client_ref === r.client_ref);
                        if (row) {
                            row.status = 'error';
                            row.last_error = r.message || 'Sync error';
                            await idbPut(STORE_QUEUE, row);
                        }
                    }
                }

                if (data.bootstrap) {
                    await saveBootstrap(data.bootstrap);
                    writeTs('jt_main_boot_at');
                }
            }

            // 3. Bachi hui ops mein temp customer refs ko server id se badlein
            if (Object.keys(tempMapAll).length > 0) {
                const remaining = await getPending();
                for (const item of remaining) {
                    const tid = item.payload && (item.payload.temp_customer_id || (isTempId(item.payload.customer_id) ? item.payload.customer_id : null));
                    if (tid && tempMapAll[tid]) {
                        item.payload.customer_id = tempMapAll[tid];
                        delete item.payload.temp_customer_id;
                        await idbPut(STORE_QUEUE, item);
                    }
                }
            }

            writeTs('jt_main_last_sync');
            applySnapshotToPage();

            if (reviewTotal > 0) {
                notify('warning', 'Sale save ho gayi, kuch items Admin Review mein gaye hain (' + reviewTotal + ').');
            }
            if (syncedTotal > 0) {
                notify('success', '✓ ' + syncedTotal + ' offline record server par sync ho gaye!');
                window.dispatchEvent(new CustomEvent('jt-main-synced', { detail: { count: syncedTotal, review: reviewTotal } }));
            } else if (errorTotal > 0 && !silent) {
                const failed = (await getPending()).find((p) => p.status === 'error');
                if (failed) notify('error', 'Sync issue: ' + (failed.last_error || 'Record sync nahi hua.'));
            }

            await updateBar();
            return { synced: syncedTotal, review: reviewTotal, errors: errorTotal };
        } catch (err) {
            if (!silent) notify('warning', 'Internet connection unstable hai — net aate hi phir sync hoga.');
            await updateBar();
            return { error: (err && err.message) || 'Network error' };
        } finally {
            isSyncing = false;
            await updateBar();
        }
    }

    // ---------------------------------------------------------------
    // Offline bar UI (Roman Urdu)
    // ---------------------------------------------------------------
    function ensureBarContainer() {
        let bar = document.getElementById('jt-main-offline-bar');
        if (bar) return bar;
        const slot = document.getElementById('main-offline-slot');
        bar = document.createElement('div');
        bar.id = 'jt-main-offline-bar';
        if (slot) {
            bar.style.cssText = 'position:sticky;top:64px;z-index:25;';
            slot.appendChild(bar);
        } else {
            // POS standalone page: fixed top bar, form ko neeche dhakel dein
            bar.style.cssText = 'position:fixed;top:0;left:0;right:0;z-index:10060;';
            document.body.insertBefore(bar, document.body.firstChild);
            if (!document.getElementById('jt-mo-pos-style')) {
                const st = document.createElement('style');
                st.id = 'jt-mo-pos-style';
                st.textContent = 'html.jt-mo-bar-on #sale-form{margin-top:var(--jt-mo-bar-h,40px);height:calc(100% - var(--jt-mo-bar-h,40px))!important;}';
                document.head.appendChild(st);
            }
        }
        return bar;
    }

    async function updateBar() {
        const bar = ensureBarContainer();
        if (!bar) return;
        const all = await getPending();
        const pending = ownPending(all);
        const count = pending.length;
        const failed = pending.filter((p) => p.status === 'error');
        const online = navigator.onLine;
        const lastSync = lastSyncLabel();

        let bg = '#0A2540';
        let border = '#123A62';
        let dot = '#00A651';
        let title = 'Offline tayyar hai';
        let sub = 'Net band ho to bhi sale/payment ho sakegi' + (lastSync ? ' · ' + lastSync : '');
        let action = '';

        if (sessionExpired) {
            bg = '#7F1D1D'; border = '#E11D2E'; dot = '#FACC15';
            title = 'Session khatam — dobara login karen, data mehfooz hai';
            sub = count > 0 ? count + ' record device mein mehfooz hain' : 'Login ke baad offline data sync ho jayega';
            action = '<a href="/login" style="background:#fff;color:#7F1D1D;padding:6px 14px;border-radius:999px;font-size:11px;font-weight:900;text-decoration:none;white-space:nowrap;">Login karen</a>';
        } else if (offlineDisabled) {
            bg = '#334155'; border = '#64748B'; dot = '#94A3B8';
            title = 'Offline mode band hai';
            sub = count > 0 ? count + ' record device mein mehfooz hain — Admin se rabta karen' : 'Admin ne offline mode OFF kiya hua hai';
        } else if (isSyncing) {
            bg = '#0A2540'; border = '#00A651'; dot = '#FACC15';
            title = 'Sync ho raha hai...';
            sub = count + ' record server par ja rahe hain';
        } else if (!online) {
            bg = '#B45309'; border = '#92400E'; dot = '#FDE68A';
            title = 'OFFLINE MODE — kaam device mein save ho raha hai';
            sub = (count > 0 ? count + ' record sync baqi hain' : 'Abhi koi pending record nahi') + (lastSync ? ' · ' + lastSync : '');
        } else if (count > 0) {
            bg = '#0A2540'; border = '#F59E0B'; dot = '#F59E0B';
            title = count + ' record sync baqi hain';
            sub = failed.length > 0
                ? failed.length + ' record sync nahi hue: ' + String(failed[0].last_error || '').slice(0, 90)
                : 'Net ON hai — abhi sync karen' + (lastSync ? ' · ' + lastSync : '');
            action = '<button type="button" onclick="window.JTMainOffline.syncNow(false)" style="background:#00A651;color:#fff;border:0;padding:6px 14px;border-radius:999px;font-size:11px;font-weight:900;cursor:pointer;white-space:nowrap;">Abhi Sync karen (' + count + ')</button>';
        } else if (!snapshotReady) {
            bg = '#0A2540'; border = '#123A62'; dot = '#FACC15';
            title = 'Offline data tayyar ho raha hai...';
            sub = 'Products/customers device mein save ho rahe hain';
        }

        const slim = online && count === 0 && !sessionExpired && !offlineDisabled && !isSyncing && snapshotReady;
        bar.style.display = 'block';
        bar.innerHTML =
            '<div style="background:' + bg + ';color:#fff;border-bottom:2px solid ' + border + ';padding:' + (slim ? '4px 14px' : '8px 14px') + ';display:flex;align-items:center;justify-content:space-between;gap:10px;font-family:Figtree,sans-serif;">' +
                '<div style="display:flex;align-items:center;gap:8px;min-width:0;">' +
                    '<span style="width:9px;height:9px;border-radius:999px;background:' + dot + ';flex-shrink:0;display:inline-block;"></span>' +
                    '<div style="min-width:0;line-height:1.25;">' +
                        '<div style="font-size:' + (slim ? '11px' : '12.5px') + ';font-weight:900;letter-spacing:.02em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(title) + '</div>' +
                        (slim ? '' : '<div style="font-size:10.5px;color:#E2E8F0;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(sub) + '</div>') +
                    '</div>' +
                '</div>' +
                '<div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">' + action + '</div>' +
            '</div>';

        if (!document.getElementById('main-offline-slot')) {
            document.documentElement.classList.add('jt-mo-bar-on');
            document.documentElement.style.setProperty('--jt-mo-bar-h', bar.offsetHeight + 'px');
        }
    }

    // ---------------------------------------------------------------
    // Snapshot ko page par apply karein (POS stock + customer selects)
    // ---------------------------------------------------------------
    function isPosPage() {
        return !!document.getElementById('sale-form');
    }

    async function applyStockToPos() {
        if (!isPosPage()) return;
        const snap = await getSnapshot();
        if (!snap || !Array.isArray(snap.stock)) return;
        try {
            if (typeof productsData !== 'undefined' && Array.isArray(productsData)) {
                productsData.forEach((p) => {
                    const byLoc = {};
                    snap.stock.forEach((s) => {
                        if (Number(s.product_id) === Number(p.id)) byLoc[s.location_id] = num(s.available_quantity);
                    });
                    p.stock_by_location = byLoc;
                });
            }
            const locEl = document.getElementById('location_id');
            const locId = locEl ? locEl.value : '';
            if (typeof currentLocationStock !== 'undefined' && locId) {
                const map = {};
                snap.stock.forEach((s) => {
                    if (Number(s.location_id) === Number(locId)) map[s.product_id] = num(s.available_quantity);
                });
                currentLocationStock = map;
            }
            if (typeof renderCart === 'function') renderCart();
        } catch (_) {}
    }

    async function mergeTempCustomersIntoSelects() {
        const snap = await getSnapshot();
        if (!snap || !Array.isArray(snap.customers)) return;
        const temps = snap.customers.filter((c) => c.is_offline || isTempId(String(c.id)));
        if (temps.length === 0) return;

        document.querySelectorAll('select[name="customer_id"]').forEach((sel) => {
            temps.forEach((c) => {
                const exists = Array.from(sel.options).some((o) => String(o.value) === String(c.id));
                if (exists) return;
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.name + ' (' + (c.type || 'retail') + ') — Offline';
                opt.setAttribute('data-phone', c.phone || '');
                opt.setAttribute('data-email', c.email || '');
                opt.setAttribute('data-due', c.due || 0);
                opt.setAttribute('data-search', ((c.name || '') + ' ' + (c.phone || '')).toLowerCase());
                sel.appendChild(opt);
            });
            if (window.jQuery && window.jQuery(sel).hasClass('select2-hidden-accessible')) {
                window.jQuery(sel).trigger('change.select2');
            }
        });

        // Receive-payment modal picker (agar mojood ho)
        try {
            const list = document.getElementById('rpm-customer-list');
            if (list && typeof window.selectRpmCustomer === 'function') {
                temps.forEach((c) => {
                    if (list.querySelector('[data-temp-id="' + c.id + '"]')) return;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('data-temp-id', c.id);
                    btn.className = 'w-full text-left px-3.5 py-2.5 flex items-center justify-between gap-2 hover:bg-slate-50';
                    btn.innerHTML = '<span class="min-w-0"><span class="block text-sm font-extrabold text-[#0A2540] truncate">' + esc(c.name) + ' — Offline</span><span class="block text-xs text-slate-400">' + esc(c.phone || 'Offline customer') + '</span></span>';
                    btn.addEventListener('click', () => window.selectRpmCustomer(c.id, c.name, c.phone || '', num(c.due)));
                    list.appendChild(btn);
                });
            }
        } catch (_) {}
    }

    function applySnapshotToPage() {
        applyStockToPos();
        mergeTempCustomersIntoSelects();
    }

    // ---------------------------------------------------------------
    // POS offline sale
    // ---------------------------------------------------------------
    function buildSaleOpFromPos() {
        if (typeof cart === 'undefined' || !Array.isArray(cart) || cart.length === 0) {
            return { error: 'Cart khaali hai.' };
        }
        const locEl = document.getElementById('location_id');
        const locationId = locEl ? locEl.value : '';
        if (!locationId) return { error: 'Pehle location select karen.' };

        const custEl = document.getElementById('customer_id');
        const custVal = custEl ? String(custEl.value || '') : '';
        const custName = custEl && custEl.selectedIndex > 0 ? custEl.options[custEl.selectedIndex].textContent.trim() : 'Walk-in Customer';

        const payload = {
            location_id: Number(locationId),
            type: (document.getElementById('sale_type') || {}).value || 'retail',
            paid_amount: num((document.getElementById('paid_amount') || {}).value),
            discount: num((document.getElementById('discount') || {}).value),
            customer_phone: ((document.getElementById('customer_phone') || {}).value || '').trim(),
            customer_email: ((document.getElementById('customer_email') || {}).value || '').trim(),
            items: cart.map((i) => ({
                product_id: Number(i.product_id),
                quantity: num(i.quantity),
                unit_price: num(i.price)
            }))
        };
        if (isTempId(custVal)) payload.temp_customer_id = custVal;
        else if (custVal) payload.customer_id = Number(custVal);

        const total = saleTotalOf(payload);
        if (total <= 0) return { error: 'Total 0 se zyada hona chahiye.' };
        if (payload.paid_amount > total) payload.paid_amount = total;

        return {
            payload,
            summary: {
                customer_name: custName,
                items_count: payload.items.length,
                total,
                paid: payload.paid_amount,
                due: Math.max(0, total - payload.paid_amount)
            }
        };
    }

    function clearPosCart() {
        try {
            if (typeof cart !== 'undefined' && Array.isArray(cart)) cart.length = 0;
            const la = document.getElementById('last-added');
            if (la) la.classList.remove('show');
            if (window.jQuery) {
                window.jQuery('#customer_id').val('').trigger('change');
                window.jQuery('#paid_amount').val(0);
                window.jQuery('#discount').val(0);
            } else {
                const p = document.getElementById('paid_amount'); if (p) p.value = 0;
                const d = document.getElementById('discount'); if (d) d.value = 0;
            }
            if (typeof renderCart === 'function') renderCart();
            const barcode = document.getElementById('barcode_input');
            if (barcode) barcode.focus();
        } catch (_) {}
    }

    function showSaleConfirmation(summary, printRequested) {
        let panel = document.getElementById('jt-mo-confirm');
        if (panel) panel.remove();
        panel = document.createElement('div');
        panel.id = 'jt-mo-confirm';
        panel.style.cssText = 'position:fixed;inset:0;z-index:10070;background:rgba(10,37,64,.55);display:flex;align-items:center;justify-content:center;padding:16px;';
        panel.innerHTML =
            '<div style="background:#fff;border-radius:20px;max-width:400px;width:100%;overflow:hidden;box-shadow:0 24px 50px rgba(10,37,64,.35);font-family:Figtree,sans-serif;">' +
                '<div style="background:#B45309;color:#fff;padding:14px 18px;font-weight:900;font-size:15px;">Offline Save Ho Gaya</div>' +
                '<div style="padding:16px 18px;color:#0A2540;">' +
                    '<div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;padding:5px 0;"><span>Customer</span><strong>' + esc(summary.customer_name || 'Walk-in Customer') + '</strong></div>' +
                    '<div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;padding:5px 0;"><span>Items</span><strong>' + esc(summary.items_count) + '</strong></div>' +
                    '<div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;padding:5px 0;"><span>Total Bill</span><strong>Rs. ' + fmt(summary.total) + '</strong></div>' +
                    '<div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;padding:5px 0;"><span>Received</span><strong style="color:#007A3D;">Rs. ' + fmt(summary.paid) + '</strong></div>' +
                    '<div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;padding:5px 0;"><span>Due (Baqaya)</span><strong style="color:#E11D2E;">Rs. ' + fmt(summary.due) + '</strong></div>' +
                    '<p style="margin:12px 0 0;font-size:12.5px;font-weight:700;color:#475569;">Offline save ho gaya — net aane par sync hoga.' + (printRequested ? ' Print sync ke baad Sales History se hoga.' : '') + '</p>' +
                    '<button type="button" id="jt-mo-confirm-ok" style="margin-top:14px;width:100%;background:#00A651;color:#fff;border:0;padding:12px;border-radius:12px;font-weight:900;font-size:14px;cursor:pointer;">Theek Hai — Agli Sale</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(panel);
        const close = () => panel.remove();
        panel.querySelector('#jt-mo-confirm-ok').addEventListener('click', close);
        panel.addEventListener('click', (e) => { if (e.target === panel) close(); });
        notify('success', 'Offline save ho gaya — net aane par sync hoga.');
    }

    async function handleOfflineSale(event) {
        const built = buildSaleOpFromPos();
        if (built.error) {
            notify('error', built.error);
            return;
        }
        const submitterId = event && event.submitter ? event.submitter.id : '';
        const printRequested = submitterId === 'print-btn' || submitterId === 'a4-print-btn'
            || (event && event.submitter && String(event.submitter.getAttribute('formaction') || '').indexOf('print') !== -1);
        await enqueue('sale', built.payload, built.summary);
        if (typeof beep === 'function') { try { beep(true); } catch (_) {} }
        showSaleConfirmation(built.summary, printRequested);
        clearPosCart();
    }

    // ---------------------------------------------------------------
    // Quick-add customer (POS) offline
    // ---------------------------------------------------------------
    async function offlineQuickAdd(fields) {
        const name = (fields.name || '').trim();
        if (!name) {
            notify('error', 'Customer ka naam zaroori hai.');
            return null;
        }
        const tempId = genTempId();
        await enqueue('customer', {
            temp_id: tempId,
            name,
            phone: (fields.phone || '').trim(),
            email: (fields.email || '').trim(),
            type: fields.type || 'retail'
        }, { customer_name: name });
        notify('success', 'Customer offline save ho gaya — net aane par server par ban jayega.');
        return tempId;
    }

    function selectPosCustomer(tempId, name, phone, email) {
        const sel = document.getElementById('customer_id');
        if (!sel) return;
        if (!Array.from(sel.options).some((o) => String(o.value) === String(tempId))) {
            const opt = document.createElement('option');
            opt.value = tempId;
            opt.textContent = name + ' — Offline';
            opt.setAttribute('data-phone', phone || '');
            opt.setAttribute('data-email', email || '');
            opt.setAttribute('data-due', 0);
            sel.appendChild(opt);
        }
        if (window.jQuery) window.jQuery(sel).val(tempId).trigger('change');
        else sel.value = tempId;
        const ph = document.getElementById('customer_phone'); if (ph) ph.value = phone || '';
        const em = document.getElementById('customer_email'); if (em) em.value = email || '';
    }

    async function offlineQuickAddDesktop() {
        const tempId = await offlineQuickAdd({
            name: (document.getElementById('new_customer_name') || {}).value,
            phone: (document.getElementById('new_customer_phone') || {}).value,
            email: (document.getElementById('new_customer_email') || {}).value,
            type: (document.getElementById('new_customer_type') || {}).value
        });
        if (!tempId) return;
        selectPosCustomer(tempId, document.getElementById('new_customer_name').value.trim(),
            document.getElementById('new_customer_phone').value.trim(),
            (document.getElementById('new_customer_email') || {}).value || '');
        ['new_customer_name', 'new_customer_phone', 'new_customer_email'].forEach((id) => {
            const el = document.getElementById(id); if (el) el.value = '';
        });
        const panel = document.getElementById('quick-add-customer');
        if (panel) panel.classList.add('hidden');
    }

    async function offlineQuickAddMobile() {
        const name = (document.getElementById('m-new-cname') || {}).value || '';
        const phone = (document.getElementById('m-new-cphone') || {}).value || '';
        const tempId = await offlineQuickAdd({
            name, phone, email: '',
            type: (document.getElementById('m-new-ctype') || {}).value
        });
        if (!tempId) return;
        selectPosCustomer(tempId, name.trim(), phone.trim(), '');
        if (typeof mSelectCustomer === 'function') {
            try { mSelectCustomer(tempId, name.trim(), phone.trim(), '', 0); } catch (_) {}
        }
        ['m-new-cname', 'm-new-cphone'].forEach((id) => {
            const el = document.getElementById(id); if (el) el.value = '';
        });
        const box = document.getElementById('m-qa-cust');
        if (box) box.classList.add('hidden');
    }

    function wrapQuickAdd() {
        if (typeof window.quickAddCustomer === 'function' && !window.quickAddCustomer._jtMoWrapped) {
            const orig = window.quickAddCustomer;
            const wrapped = function () {
                if (!navigator.onLine) { offlineQuickAddDesktop(); return; }
                return orig.apply(this, arguments);
            };
            wrapped._jtMoWrapped = true;
            window.quickAddCustomer = wrapped;
        }
        if (typeof window.mQuickAddCustomer === 'function' && !window.mQuickAddCustomer._jtMoWrapped) {
            const origM = window.mQuickAddCustomer;
            const wrappedM = function () {
                if (!navigator.onLine) { offlineQuickAddMobile(); return; }
                return origM.apply(this, arguments);
            };
            wrappedM._jtMoWrapped = true;
            window.mQuickAddCustomer = wrappedM;
        }
    }

    // ---------------------------------------------------------------
    // Payment / Customer / Expense forms
    // ---------------------------------------------------------------
    function fieldVal(form, name) {
        const el = form.querySelector('[name="' + name + '"]');
        return el ? String(el.value || '') : '';
    }

    function isCreateForm(form) {
        const method = form.querySelector('input[name="_method"]');
        if (method && /^(PUT|PATCH|DELETE)$/i.test(method.value || '')) return false;
        return true;
    }

    function formPath(form) {
        try { return new URL(form.getAttribute('action') || '', window.location.origin).pathname; } catch (_) { return ''; }
    }

    function isPaymentForm(form) {
        return formPath(form) === '/payments' && isCreateForm(form);
    }

    async function handleOfflinePayment(form) {
        const custVal = fieldVal(form, 'customer_id').trim();
        const amount = num(fieldVal(form, 'amount'));
        if (!custVal) { notify('error', 'Customer select karen.'); return; }
        if (amount <= 0) { notify('error', 'Payment amount durust likhein.'); return; }

        const ref = fieldVal(form, 'reference_no').trim();
        let notes = fieldVal(form, 'notes').trim();
        if (ref) notes = (notes ? notes + ' ' : '') + '(Ref: ' + ref + ')';

        const payload = {
            amount,
            payment_method: fieldVal(form, 'payment_method') || 'cash',
            notes
        };
        if (isTempId(custVal)) payload.temp_customer_id = custVal;
        else payload.customer_id = Number(custVal);

        const recvUser = fieldVal(form, 'received_by_user_id').trim();
        const recvName = fieldVal(form, 'received_by_name').trim();
        if (recvUser) payload.received_by_user_id = Number(recvUser);
        else if (recvName) payload.received_by_name = recvName;

        const custSel = form.querySelector('select[name="customer_id"]');
        const custName = custSel && custSel.selectedIndex > 0
            ? custSel.options[custSel.selectedIndex].textContent.trim()
            : (document.getElementById('rpm-customer-search') || {}).value || 'Customer';

        await enqueue('payment', payload, { customer_name: custName, amount });
        notify('success', 'Payment offline save ho gayi (Rs. ' + fmt(amount) + ') — net aane par sync hogi.');
        form.reset();
        if (form.id === 'rpm-form' && typeof closeReceivePaymentModal === 'function') {
            try { closeReceivePaymentModal(); } catch (_) {}
        }
    }

    async function handleOfflineCustomer(form) {
        const name = fieldVal(form, 'name').trim();
        if (!name) { notify('error', 'Customer ka naam zaroori hai.'); return; }
        const tempId = genTempId();
        await enqueue('customer', {
            temp_id: tempId,
            name,
            phone: fieldVal(form, 'phone').trim(),
            email: fieldVal(form, 'email').trim(),
            type: fieldVal(form, 'type') || 'retail',
            address: fieldVal(form, 'address').trim(),
            area: fieldVal(form, 'area').trim()
        }, { customer_name: name });
        notify('success', 'Customer offline save ho gaya — net aane par server par ban jayega.');
        form.reset();
    }

    async function handleOfflineExpense(form) {
        const title = fieldVal(form, 'title').trim();
        const category = fieldVal(form, 'category').trim();
        const amount = num(fieldVal(form, 'amount'));
        if (!title) { notify('error', 'Expense title zaroori hai.'); return; }
        if (!category) { notify('error', 'Expense category select karen.'); return; }
        if (amount <= 0) { notify('error', 'Expense amount durust likhein.'); return; }

        await enqueue('expense', {
            title,
            category,
            amount,
            expense_date: fieldVal(form, 'expense_date') || new Date().toISOString().slice(0, 10),
            payment_method: fieldVal(form, 'payment_method') || 'cash',
            reference: fieldVal(form, 'reference').trim(),
            notes: fieldVal(form, 'notes').trim()
        }, { title, amount });
        notify('success', 'Expense offline save ho gaya (Rs. ' + fmt(amount) + ') — net aane par sync hoga.');
        form.reset();
        const dateEl = form.querySelector('[name="expense_date"]');
        if (dateEl && !dateEl.value) dateEl.value = new Date().toISOString().slice(0, 10);
    }

    // Capture-phase submit interception: sirf offline par rokte hain,
    // online submits bilkul unchanged rehte hain.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (navigator.onLine) return;

        const isSale = form.id === 'sale-form';
        const isCustomer = form.id === 'customer-form' && isCreateForm(form);
        const isExpense = form.id === 'expense-form' && isCreateForm(form) && formPath(form) === '/expenses';
        const isPayment = isPaymentForm(form);
        if (!isSale && !isCustomer && !isExpense && !isPayment) return;

        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        if (isSale) handleOfflineSale(e);
        else if (isCustomer) handleOfflineCustomer(form);
        else if (isExpense) handleOfflineExpense(form);
        else if (isPayment) handleOfflinePayment(form);
    }, true);

    // POS Bluetooth-print path fetch use karta hai: online hote hue bhi
    // network fail ho jaye to sale queue kar dein (plain posts sirf
    // navigator.onLine === false par intercept hote hain).
    if (origFetch) {
        window.fetch = async function (input, init) {
            try {
                return await origFetch(input, init);
            } catch (err) {
                const url = typeof input === 'string' ? input : (input && input.url) || '';
                const method = String((init && init.method) || (typeof input !== 'string' && input && input.method) || 'GET').toUpperCase();
                if (method === 'POST' && isPosPage() && /sales-store-and-print/.test(url)) {
                    const built = buildSaleOpFromPos();
                    if (!built.error) {
                        await enqueue('sale', built.payload, built.summary);
                        showSaleConfirmation(built.summary, true);
                        clearPosCart();
                        return new Response(JSON.stringify({
                            success: true,
                            offline_queued: true,
                            message: 'Net band hai — sale device mein save ho gayi hai, net aane par sync hogi.'
                        }), { status: 200, headers: { 'Content-Type': 'application/json' } });
                    }
                }
                throw err;
            }
        };
    }

    // jQuery AJAX fallbacks: quick-store network fail (status 0) par offline
    // customer bana dein; stock AJAX fail par snapshot stock laga dein.
    function bindAjaxFallbacks() {
        if (!window.jQuery) return;
        window.jQuery(document).ajaxError(function (_e, xhr, settings) {
            const url = (settings && settings.url) || '';
            if (xhr && xhr.status === 0 && url.indexOf('quick-store') !== -1) {
                const qaVisible = document.getElementById('quick-add-customer')
                    && !document.getElementById('quick-add-customer').classList.contains('hidden');
                if (qaVisible) offlineQuickAddDesktop();
                else offlineQuickAddMobile();
            }
            if (url.indexOf('sales-get-stock') !== -1) {
                applyStockToPos();
            }
        });
    }

    // ---------------------------------------------------------------
    // Service worker + lifecycle
    // ---------------------------------------------------------------
    function registerServiceWorker() {
        if (!('serviceWorker' in navigator)) return;
        const register = () => {
            navigator.serviceWorker.register('/main-sw.js', { scope: '/' })
                .then((reg) => {
                    const warm = () => {
                        if (!navigator.onLine) return;
                        const target = reg.active || navigator.serviceWorker.controller;
                        if (target) {
                            setTimeout(() => target.postMessage({ type: 'WARM_PAGES', urls: WARM_PAGES }), 2000);
                        }
                    };
                    if (reg.active) warm();
                    reg.addEventListener('updatefound', () => {
                        const nw = reg.installing;
                        if (nw) nw.addEventListener('statechange', () => { if (nw.state === 'activated') warm(); });
                    });
                })
                .catch(() => {});
        };
        if (document.readyState === 'complete') register();
        else window.addEventListener('load', register);
    }

    window.addEventListener('online', () => {
        updateBar();
        setTimeout(() => { syncNow(false); }, 900);
    });

    window.addEventListener('offline', () => {
        updateBar();
    });

    async function init() {
        wrapQuickAdd();
        bindAjaxFallbacks();
        await updateBar();

        // Offline start: purana snapshot page par laga dein
        const existing = await getSnapshot();
        if (existing) {
            snapshotReady = true;
            applySnapshotToPage();
            await updateBar();
        }

        if (navigator.onLine) {
            const pending = ownPending(await getPending());
            if (pending.length > 0) await syncNow(true);
            else await refreshBootstrap();
            await updateBar();
        }
    }

    registerServiceWorker();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.JTMainOffline = {
        ready: openDb().catch(() => null),
        enqueue,
        getPending,
        getSnapshot,
        refreshBootstrap,
        syncNow,
        updateBar,
        isOnline: () => navigator.onLine
    };
})();
