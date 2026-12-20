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
    const KIND_ORDER = { category_create: 0, unit_create: 0, warehouse_create: 0, user_create: 0, location_create: 1, product_create: 1, vehicle_create: 2, product_update: 3, category_update: 3, unit_update: 3, warehouse_update: 3, location_update: 3, vehicle_update: 3, supplier: 4, customer: 4, purchase: 5, sale: 6, sale_return: 7, purchase_payment: 8, stock_assignment: 9, stock_return: 10, stock_adjustment: 11, payment: 12, expense: 13 };
    const WARM_PAGES = ['/dashboard', '/sales/create', '/sales', '/payments/create', '/payments', '/customers', '/customers/create', '/expenses/create', '/expenses', '/offline-reviews', '/offline-reports', '/offline-sync-history', '/purchases/create', '/purchases', '/suppliers/create', '/suppliers', '/sale-returns/create', '/sale-returns', '/stock-assignments/create', '/stock-assignments', '/stocks/create', '/stocks', '/products/create', '/products', '/categories/create', '/categories', '/units/create', '/units', '/warehouses/create', '/warehouses', '/locations/create', '/locations', '/vehicles/create', '/vehicles', '/users/create'];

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

    // Snapshot data par aik pending op ka local asar lagayein taake offline
    // stock/due/returnable counts durust rahen (saveBootstrap + enqueue dono
    // yahi helper istemal karte hain).
    function adjustStockRow(data, productId, locationId, delta) {
        if (!Array.isArray(data.stock)) data.stock = [];
        let row = data.stock.find((s) => String(s.product_id) === String(productId) && String(s.location_id) === String(locationId));
        if (!row) {
            if (delta <= 0) return;
            row = { product_id: isTempId(String(productId)) ? String(productId) : Number(productId), location_id: isTempId(String(locationId)) ? String(locationId) : Number(locationId), quantity: 0, reserved_quantity: 0, available_quantity: 0 };
            data.stock.push(row);
        }
        row.quantity = Math.max(0, num(row.quantity) + delta);
        row.available_quantity = Math.max(0, num(row.available_quantity) + delta);
    }

    function findSnapshotSupplier(suppliers, payload) {
        const raw = payload.supplier_id;
        if (raw !== undefined && raw !== null && raw !== '') {
            return suppliers.find((x) => String(x.id) === String(raw)) || null;
        }
        if (payload.temp_supplier_id) {
            return suppliers.find((x) => String(x.id) === String(payload.temp_supplier_id) || String(x.temp_id || '') === String(payload.temp_supplier_id)) || null;
        }
        return null;
    }

    function purchaseTotalOf(payload) {
        let total = 0;
        (payload.items || []).forEach((it) => { total += num(it.quantity) * num(it.unit_price); });
        return Math.round(total * 100) / 100;
    }

    function applyOpToSnapshotData(data, op) {
        if (!op || !op.payload) return;
        const p = op.payload;
        data.stock = data.stock || [];
        data.customers = data.customers || [];
        data.suppliers = data.suppliers || [];
        data.purchases = data.purchases || [];
        data.recent_sales = data.recent_sales || [];
        data.assignments = data.assignments || [];

        if (op.kind === 'sale') {
            (p.items || []).forEach((it) => adjustStockRow(data, it.product_id, p.location_id, -num(it.quantity)));
            const cust = findSnapshotCustomer(data.customers, p);
            if (cust) cust.due = Math.max(0, num(cust.due) + Math.max(0, saleTotalOf(p) - num(p.paid_amount)));
            // Offline sale ko returns panel ke liye recent_sales mein bhi rakhein
            if (!data.recent_sales.some((x) => x.client_ref === op.client_ref)) {
                const prodName = (pid) => {
                    const prod = (data.products || []).find((x) => Number(x.id) === Number(pid));
                    return prod ? prod.name : ('Product #' + pid);
                };
                data.recent_sales.unshift({
                    id: null,
                    client_ref: op.client_ref,
                    invoice_no: 'Offline Sale',
                    customer_id: p.customer_id || null,
                    customer_name: (op.summary && op.summary.customer_name) || 'Walk-in Customer',
                    location_id: p.location_id,
                    sale_date: new Date(op.created_at || Date.now()).toISOString().slice(0, 10),
                    total: saleTotalOf(p),
                    paid: num(p.paid_amount),
                    due: Math.max(0, saleTotalOf(p) - num(p.paid_amount)),
                    is_offline: true,
                    items: (p.items || []).map((it) => ({
                        sale_item_id: null,
                        product_id: Number(it.product_id),
                        product_name: prodName(it.product_id),
                        quantity: num(it.quantity),
                        unit_price: num(it.unit_price),
                        returned_qty: 0,
                        returnable_qty: num(it.quantity)
                    }))
                });
            }
        } else if (op.kind === 'payment') {
            const cust = findSnapshotCustomer(data.customers, p);
            if (cust) cust.due = Math.max(0, num(cust.due) - num(p.amount));
        } else if (op.kind === 'customer') {
            if (!data.customers.some((c) => String(c.id) === String(p.temp_id))) {
                data.customers.unshift({
                    id: p.temp_id, temp_id: p.temp_id, name: p.name, phone: p.phone || '',
                    email: p.email || '', type: p.type || 'retail', address: p.address || '',
                    area: p.area || '', due: 0, is_offline: true
                });
            }
        } else if (op.kind === 'supplier') {
            if (!data.suppliers.some((x) => String(x.id) === String(p.temp_id))) {
                data.suppliers.unshift({
                    id: p.temp_id, temp_id: p.temp_id, name: p.name,
                    company_name: p.company_name || '', phone: p.phone || '',
                    email: p.email || '', due: 0, is_offline: true
                });
            }
        } else if (op.kind === 'purchase') {
            const total = purchaseTotalOf(p);
            const paid = num(p.paid_amount);
            const sup = findSnapshotSupplier(data.suppliers, p);
            if (sup) sup.due = Math.max(0, num(sup.due) + Math.max(0, total - paid));
            if (!data.purchases.some((x) => x.client_ref === op.client_ref)) {
                data.purchases.unshift({
                    id: null,
                    client_ref: op.client_ref,
                    purchase_no: 'Offline Purchase',
                    supplier_id: sup ? sup.id : (p.supplier_id || null),
                    supplier_name: sup ? sup.name : ((op.summary && op.summary.supplier_name) || ''),
                    purchase_date: p.purchase_date || new Date(op.created_at || Date.now()).toISOString().slice(0, 10),
                    total, paid, due: Math.max(0, total - paid),
                    items_summary: (p.items || []).map((it) => it.quantity + ' ' + it.product_name).join(', '),
                    is_offline: true
                });
            }
        } else if (op.kind === 'purchase_payment') {
            const pur = data.purchases.find((x) =>
                (p.purchase_id && Number(x.id) === Number(p.purchase_id)) ||
                (p.purchase_client_ref && x.client_ref === p.purchase_client_ref));
            if (pur) {
                pur.paid = num(pur.paid) + num(p.amount);
                pur.due = Math.max(0, num(pur.due) - num(p.amount));
                const sup = data.suppliers.find((x) => String(x.id) === String(pur.supplier_id));
                if (sup) sup.due = Math.max(0, num(sup.due) - num(p.amount));
            }
        } else if (op.kind === 'sale_return') {
            const sale = data.recent_sales.find((x) =>
                (p.sale_id && Number(x.id) === Number(p.sale_id)) ||
                (p.sale_client_ref && x.client_ref === p.sale_client_ref));
            if (sale) {
                (p.items || []).forEach((it) => {
                    const sItem = sale.items.find((i) =>
                        (it.sale_item_id && Number(i.sale_item_id) === Number(it.sale_item_id)) ||
                        String(i.product_id) === String(it.product_id));
                    if (sItem) {
                        const take = Math.min(num(it.quantity), num(sItem.returnable_qty));
                        sItem.returned_qty = num(sItem.returned_qty) + take;
                        sItem.returnable_qty = Math.max(0, num(sItem.returnable_qty) - take);
                        adjustStockRow(data, sItem.product_id, sale.location_id, take);
                        sale.due = Math.max(0, num(sale.due) - take * num(sItem.unit_price));
                    }
                });
            }
        } else if (op.kind === 'stock_assignment') {
            const vehicle = (data.vehicles || []).find((v) => Number(v.id) === Number(p.vehicle_id));
            const toLoc = vehicle ? vehicle.location_id : null;
            (p.items || []).forEach((it) => {
                adjustStockRow(data, it.product_id, p.from_location_id, -num(it.quantity));
                if (toLoc) adjustStockRow(data, it.product_id, toLoc, num(it.quantity));
            });
            if (!data.assignments.some((a) => a.client_ref === op.client_ref)) {
                const prodName = (pid) => {
                    const prod = (data.products || []).find((x) => Number(x.id) === Number(pid));
                    return prod ? prod.name : ('Product #' + pid);
                };
                data.assignments.unshift({
                    id: null,
                    client_ref: op.client_ref,
                    assignment_no: 'Offline Assignment',
                    from_location_id: p.from_location_id,
                    from_name: '',
                    to_location_id: toLoc,
                    vehicle_id: p.vehicle_id,
                    vehicle_plate: vehicle ? vehicle.plate_number : '',
                    status: 'completed',
                    is_offline: true,
                    items: (p.items || []).map((it) => ({
                        assignment_item_id: null,
                        product_id: Number(it.product_id),
                        product_name: prodName(it.product_id),
                        quantity: num(it.quantity),
                        returned_quantity: 0,
                        remaining: num(it.quantity),
                        on_vehicle: num(it.quantity),
                        returnable: num(it.quantity)
                    }))
                });
            }
        } else if (op.kind === 'stock_return') {
            const asg = data.assignments.find((a) =>
                (p.assignment_id && Number(a.id) === Number(p.assignment_id)) ||
                (p.assignment_client_ref && a.client_ref === p.assignment_client_ref));
            if (asg) {
                (p.items || []).forEach((it) => {
                    const aItem = asg.items.find((i) =>
                        (it.assignment_item_id && Number(i.assignment_item_id) === Number(it.assignment_item_id)) ||
                        String(i.product_id) === String(it.product_id));
                    if (aItem) {
                        const take = Math.min(num(it.quantity), num(aItem.returnable));
                        aItem.returnable = Math.max(0, num(aItem.returnable) - take);
                        aItem.on_vehicle = Math.max(0, num(aItem.on_vehicle) - take);
                        aItem.returned_quantity = num(aItem.returned_quantity) + take;
                        adjustStockRow(data, aItem.product_id, asg.to_location_id, -take);
                        adjustStockRow(data, aItem.product_id, asg.from_location_id, take);
                    }
                });
            }
        } else if (op.kind === 'stock_adjustment') {
            adjustStockRow(data, p.product_id, p.location_id, p.type === 'manual_in' ? num(p.quantity) : -num(p.quantity));
        } else if (op.kind === 'product_create') {
            data.products = data.products || [];
            if (!data.products.some((x) => String(x.id) === String(p.temp_id))) {
                data.products.unshift({
                    id: p.temp_id, temp_id: p.temp_id, name: p.name, sku: p.sku || '',
                    unit: p.unit, wholesale_unit: p.wholesale_unit, unit_size: p.unit_size ?? null,
                    category: p.category || '', retail_price: num(p.retail_price),
                    wholesale_price: num(p.wholesale_price), updated_at: new Date().toISOString(),
                    is_offline: true
                });
            }
        } else if (op.kind === 'product_update') {
            const prod = (data.products || []).find((x) => String(x.id) === String(p.id ?? p.temp_id));
            if (prod) {
                prod.name = p.name; prod.sku = p.sku || ''; prod.unit = p.unit;
                prod.wholesale_unit = p.wholesale_unit; prod.unit_size = p.unit_size ?? null;
                prod.category = p.category || ''; prod.retail_price = num(p.retail_price);
                prod.wholesale_price = num(p.wholesale_price);
            }
        } else if (op.kind === 'category_create') {
            data.categories = data.categories || [];
            if (!data.categories.some((x) => String(x.id) === String(p.temp_id))) {
                data.categories.unshift({ id: p.temp_id, temp_id: p.temp_id, name: p.name, slug: p.slug || '', description: p.description || '', is_active: true, is_offline: true });
            }
        } else if (op.kind === 'category_update') {
            const cat = (data.categories || []).find((x) => String(x.id) === String(p.id ?? p.temp_id));
            if (cat) {
                const oldName = cat.name;
                cat.name = p.name; cat.slug = p.slug || cat.slug; cat.description = p.description || '';
                cat.is_active = !!p.is_active;
                (data.products || []).forEach((prod) => { if (prod.category === oldName) prod.category = p.name; });
            }
        } else if (op.kind === 'unit_create') {
            data.units = data.units || [];
            if (!data.units.some((x) => String(x.id) === String(p.temp_id))) {
                data.units.unshift({ id: p.temp_id, temp_id: p.temp_id, name: p.name, code: p.code, applies_to: p.applies_to, is_active: true, is_offline: true });
            }
        } else if (op.kind === 'unit_update') {
            const un = (data.units || []).find((x) => String(x.id) === String(p.id ?? p.temp_id));
            if (un) { un.name = p.name; un.code = p.code; un.applies_to = p.applies_to; un.is_active = !!p.is_active; }
        } else if (op.kind === 'warehouse_create') {
            data.warehouses = data.warehouses || [];
            data.locations = data.locations || [];
            if (!data.warehouses.some((x) => String(x.id) === String(p.temp_id))) {
                data.warehouses.unshift({ id: p.temp_id, temp_id: p.temp_id, name: p.name, address: p.address || '', phone: p.phone || '', is_active: true, location_id: p.temp_location_id || null, is_offline: true });
                if (p.temp_location_id) {
                    data.locations.unshift({ id: p.temp_location_id, temp_id: p.temp_location_id, name: p.name, type: 'warehouse', warehouse_id: p.temp_id, is_active: true, is_offline: true });
                }
            }
        } else if (op.kind === 'warehouse_update') {
            const wh = (data.warehouses || []).find((x) => String(x.id) === String(p.id ?? p.temp_id));
            if (wh) {
                wh.name = p.name; wh.address = p.address || ''; wh.phone = p.phone || ''; wh.is_active = !!p.is_active;
                const loc = (data.locations || []).find((l) => String(l.id) === String(wh.location_id));
                if (loc) loc.name = p.name;
            }
        } else if (op.kind === 'location_create') {
            data.locations = data.locations || [];
            if (!data.locations.some((x) => String(x.id) === String(p.temp_id))) {
                data.locations.unshift({ id: p.temp_id, temp_id: p.temp_id, name: p.name, type: p.type, warehouse_id: p.warehouse_id ?? null, is_active: true, is_offline: true });
            }
        } else if (op.kind === 'location_update') {
            const loc = (data.locations || []).find((x) => String(x.id) === String(p.id ?? p.temp_id));
            if (loc) { loc.name = p.name; loc.type = p.type; loc.warehouse_id = p.warehouse_id ?? null; loc.is_active = !!p.is_active; }
        } else if (op.kind === 'vehicle_create') {
            data.vehicles = data.vehicles || [];
            data.locations = data.locations || [];
            if (!data.vehicles.some((x) => String(x.id) === String(p.temp_id))) {
                data.vehicles.unshift({
                    id: p.temp_id, temp_id: p.temp_id, name: p.name, plate_number: p.plate_number,
                    location_id: p.temp_location_id || null, location_name: p.name + ' (' + p.plate_number + ')',
                    driver_id: p.driver_id ?? null, driver_name: p.driver_name || '', driver_phone: p.driver_phone || '',
                    is_active: true, is_offline: true
                });
                if (p.temp_location_id) {
                    data.locations.unshift({ id: p.temp_location_id, temp_id: p.temp_location_id, name: p.name + ' (' + p.plate_number + ')', type: 'vehicle', warehouse_id: null, is_active: true, is_offline: true });
                }
            }
        } else if (op.kind === 'vehicle_update') {
            const veh = (data.vehicles || []).find((x) => String(x.id) === String(p.id ?? p.temp_id));
            if (veh) {
                veh.name = p.name; veh.plate_number = p.plate_number;
                veh.driver_id = p.driver_id ?? null; veh.driver_name = p.driver_name || '';
                veh.driver_phone = p.driver_phone || ''; veh.is_active = !!p.is_active;
                veh.location_name = p.name + ' (' + p.plate_number + ')';
                const loc = (data.locations || []).find((l) => String(l.id) === String(veh.location_id));
                if (loc) loc.name = veh.location_name;
            }
        } else if (op.kind === 'user_create') {
            if (p.role === 'Driver') {
                data.drivers = data.drivers || [];
                if (!data.drivers.some((x) => String(x.id) === String(p.temp_id))) {
                    data.drivers.unshift({ id: p.temp_id, temp_id: p.temp_id, name: p.name, phone: p.phone || '', is_offline: true });
                }
            }
        }
    }

    // Server snapshot ko pending ops ke hisaab se local adjust karke save karein
    async function saveBootstrap(data) {
        if (!data || typeof data !== 'object') return;
        if (data.csrf_token) setCsrfToken(data.csrf_token);

        const pending = ownPending(await getPending());
        const snapData = {
            products: Array.isArray(data.products) ? data.products.map((x) => ({ ...x })) : [],
            vehicles: Array.isArray(data.vehicles) ? data.vehicles.map((x) => ({ ...x })) : [],
            stock: Array.isArray(data.stock) ? data.stock.map((s) => ({ ...s })) : [],
            customers: Array.isArray(data.customers) ? data.customers.map((c) => ({ ...c })) : [],
            suppliers: Array.isArray(data.suppliers) ? data.suppliers.map((x) => ({ ...x })) : [],
            purchases: Array.isArray(data.purchases) ? data.purchases.map((x) => ({ ...x })) : [],
            recent_sales: Array.isArray(data.recent_sales) ? data.recent_sales.map((x) => ({ ...x, items: (x.items || []).map((i) => ({ ...i })) })) : [],
            assignments: Array.isArray(data.assignments) ? data.assignments.map((x) => ({ ...x, items: (x.items || []).map((i) => ({ ...i })) })) : [],
            locations: Array.isArray(data.locations) ? data.locations.map((x) => ({ ...x })) : [],
            categories: Array.isArray(data.categories) ? data.categories.map((x) => ({ ...x })) : [],
            units: Array.isArray(data.units) ? data.units.map((x) => ({ ...x })) : [],
            warehouses: Array.isArray(data.warehouses) ? data.warehouses.map((x) => ({ ...x })) : [],
            drivers: Array.isArray(data.drivers) ? data.drivers.map((x) => ({ ...x })) : []
        };

        pending.forEach((op) => applyOpToSnapshotData(snapData, op));

        // Phase 4: PIN verifier device par mehfooz karein (lock ke liye)
        storePinVerifier(data.user && data.user.pin ? data.user.pin : null);

        await idbPut(STORE_SNAP, {
            key: 'active',
            snapshot_version: data.snapshot_version || 1,
            server_time: data.server_time || new Date().toISOString(),
            tenant: data.tenant || null,
            user: data.user || null,
            locations: snapData.locations,
            products: snapData.products,
            stock: snapData.stock,
            customers: snapData.customers,
            suppliers: snapData.suppliers,
            purchases: snapData.purchases,
            recent_sales: snapData.recent_sales,
            vehicles: snapData.vehicles,
            assignments: snapData.assignments,
            categories: snapData.categories,
            units: snapData.units,
            warehouses: snapData.warehouses,
            drivers: snapData.drivers,
            roles: data.roles || [],
            dashboard: data.dashboard || null,
            reports: data.reports || null,
            expense_categories: data.expense_categories || [],
            expense_payment_methods: data.expense_payment_methods || [],
            payment_methods: data.payment_methods || [],
            purchase_payment_methods: data.purchase_payment_methods || [],
            updated_at: Date.now()
        });
        snapshotReady = true;
        window.dispatchEvent(new CustomEvent('jt-main-bootstrap-updated', { detail: { stock: snapData.stock, customers: snapData.customers } }));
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
        // Local snapshot par op ka asar foran lagayein (stock/due/returnable)
        const snap = await getSnapshot();
        if (snap) {
            applyOpToSnapshotData(snap, entry);
            await idbPut(STORE_SNAP, snap);
        }
        if (kind === 'sale' || kind === 'sale_return' || kind === 'stock_assignment' || kind === 'stock_return' || kind === 'stock_adjustment') {
            applyStockToPos();
        }
        if (kind === 'customer') mergeTempCustomersIntoSelects();
        if (kind === 'supplier') mergeTempSuppliersIntoSelects();
        renderOfflinePanels();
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
        const bootUrl = BOOTSTRAP_URL + (BOOTSTRAP_URL.indexOf('?') === -1 ? '?' : '&')
            + 'device_id=' + encodeURIComponent(deviceId())
            + '&device_label=' + encodeURIComponent(deviceLabel());
        const res = await origFetch(bootUrl, {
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

    // Net wapas aane par snapshot taaza karen — queue khali ho tab bhi.
    // Pehle khali queue par syncNow foran wapas aa jata tha, is liye online
    // mein daali gayi nayi entries (stock/products/prices) agla page khulne
    // tak device par nahi aati theen. Ab reconnect par bootstrap dobara
    // download hota hai. Queue ko haath nahi lagta — sirf snapshot badalta
    // hai; pending ops hon to syncNow wala rasta hi chalta hai (woh bhi
    // fresh bootstrap lata hai). 30 second ka throttle + in-flight dedupe
    // (bootFetchPromise) repeated online events ko spam nahi banne dete.
    let lastReconnectRefreshAt = 0;
    async function refreshOnReconnect() {
        if (!navigator.onLine || !origFetch || isSyncing) return;
        const pending = ownPending(await getPending());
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
            const tempPasswords = [];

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
                    body: JSON.stringify({ ops, device_id: deviceId(), device_label: deviceLabel() })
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
                    if (r.temp_password) {
                        tempPasswords.push({ name: r.user_name || 'Naya user', email: r.user_email || '', password: r.temp_password });
                    }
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
                    let changed = false;
                    const tid = item.payload && (item.payload.temp_customer_id || (isTempId(item.payload.customer_id) ? item.payload.customer_id : null));
                    if (tid && tempMapAll[tid]) {
                        item.payload.customer_id = tempMapAll[tid];
                        delete item.payload.temp_customer_id;
                        changed = true;
                    }
                    const tsid = item.payload && (item.payload.temp_supplier_id || (isTempId(item.payload.supplier_id) ? item.payload.supplier_id : null));
                    if (tsid && tempMapAll[tsid]) {
                        item.payload.supplier_id = tempMapAll[tsid];
                        delete item.payload.temp_supplier_id;
                        changed = true;
                    }
                    // Phase 3: master temp refs (product/location/vehicle/warehouse/driver + update id)
                    const swap = (key) => {
                        const v = item.payload && item.payload[key];
                        if (isTempId(v) && tempMapAll[v]) { item.payload[key] = tempMapAll[v]; changed = true; }
                    };
                    ['product_id', 'location_id', 'from_location_id', 'vehicle_id', 'warehouse_id', 'driver_id', 'id'].forEach(swap);
                    ['items', 'return_items'].forEach((listKey) => {
                        const list = item.payload && item.payload[listKey];
                        if (Array.isArray(list)) {
                            list.forEach((it) => {
                                if (isTempId(it.product_id) && tempMapAll[it.product_id]) { it.product_id = tempMapAll[it.product_id]; changed = true; }
                            });
                        }
                    });
                    if (item.payload && isTempId(item.payload.temp_id) && tempMapAll[item.payload.temp_id]) {
                        item.payload.id = tempMapAll[item.payload.temp_id];
                        delete item.payload.temp_id;
                        changed = true;
                    }
                    if (changed) await idbPut(STORE_QUEUE, item);
                }
            }

            writeTs('jt_main_last_sync');
            applySnapshotToPage();

            if (tempPasswords.length > 0) {
                showTempPasswords(tempPasswords);
            }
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
            const header = document.querySelector('header');
            const top = header ? Math.max(0, header.offsetHeight) : 64;
            bar.style.cssText = 'position:sticky;top:' + top + 'px;z-index:25;';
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
                        if (String(s.product_id) === String(p.id)) byLoc[s.location_id] = num(s.available_quantity);
                    });
                    p.stock_by_location = byLoc;
                });
            }
            const locEl = document.getElementById('location_id');
            const locId = locEl ? locEl.value : '';
            if (typeof currentLocationStock !== 'undefined' && locId) {
                const map = {};
                snap.stock.forEach((s) => {
                    if (String(s.location_id) === String(locId)) map[s.product_id] = num(s.available_quantity);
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
        mergeTempSuppliersIntoSelects();
        renderOfflinePanels();
        getSnapshot().then((snap) => {
            if (!snap) return;
            injectTempProductsToPos(snap);
            applyStockToPos();
            if (!navigator.onLine) fillOfflineDashboard(snap);
            renderOfflineReports(snap);
        }).catch(() => {});
    }

    async function mergeTempSuppliersIntoSelects() {
        const snap = await getSnapshot();
        if (!snap || !Array.isArray(snap.suppliers)) return;
        const temps = snap.suppliers.filter((x) => x.is_offline || isTempId(String(x.id)));
        if (temps.length === 0) return;
        document.querySelectorAll('select[name="supplier_id"]').forEach((sel) => {
            temps.forEach((sup) => {
                if (Array.from(sel.options).some((o) => String(o.value) === String(sup.id))) return;
                const opt = document.createElement('option');
                opt.value = sup.id;
                opt.textContent = sup.name + ' — Offline';
                sel.appendChild(opt);
            });
        });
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
            location_id: isTempId(locationId) ? locationId : Number(locationId),
            type: (document.getElementById('sale_type') || {}).value || 'retail',
            paid_amount: num((document.getElementById('paid_amount') || {}).value),
            discount: num((document.getElementById('discount') || {}).value),
            customer_phone: ((document.getElementById('customer_phone') || {}).value || '').trim(),
            customer_email: ((document.getElementById('customer_email') || {}).value || '').trim(),
            items: cart.map((i) => ({
                product_id: isTempId(String(i.product_id)) ? String(i.product_id) : Number(i.product_id),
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

    function showSaleConfirmation(summary, printRequested, entry) {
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
                    '<p style="margin:12px 0 0;font-size:12.5px;font-weight:700;color:#475569;">Offline save ho gaya — net aane par sync hoga. Asal invoice sync ke baad Sales History se milega.</p>' +
                    (entry ? '<button type="button" id="jt-mo-confirm-print" style="margin-top:12px;width:100%;background:#0A2540;color:#fff;border:0;padding:12px;border-radius:12px;font-weight:900;font-size:14px;cursor:pointer;">Offline Receipt Print Karen</button>' : '') +
                    '<button type="button" id="jt-mo-confirm-ok" style="margin-top:10px;width:100%;background:#00A651;color:#fff;border:0;padding:12px;border-radius:12px;font-weight:900;font-size:14px;cursor:pointer;">Theek Hai — Agli Sale</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(panel);
        const close = () => panel.remove();
        panel.querySelector('#jt-mo-confirm-ok').addEventListener('click', close);
        const printBtn = panel.querySelector('#jt-mo-confirm-print');
        if (printBtn) printBtn.addEventListener('click', () => printOfflineReceipt(entry));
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
        const entry = await enqueue('sale', built.payload, built.summary);
        if (typeof beep === 'function') { try { beep(true); } catch (_) {} }
        showSaleConfirmation(built.summary, printRequested, entry);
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

    // ---------------------------------------------------------------
    // Phase 2 forms: supplier, purchase, purchase payment, sale return,
    // stock assignment, stock return, stock adjustment
    // ---------------------------------------------------------------
    function parseIndexedItems(form) {
        const items = {};
        new FormData(form).forEach((value, key) => {
            const m = key.match(/^items\[([^\]]+)\]\[([^\]]+)\]$/);
            if (!m) return;
            if (!items[m[1]]) items[m[1]] = {};
            items[m[1]][m[2]] = value;
        });
        return Object.values(items);
    }

    async function handleOfflineSupplier(form) {
        const name = fieldVal(form, 'name').trim();
        if (!name) { notify('error', 'Supplier ka naam zaroori hai.'); return; }
        const tempId = genTempId();
        await enqueue('supplier', {
            temp_id: tempId,
            name,
            company_name: fieldVal(form, 'company_name').trim(),
            phone: fieldVal(form, 'phone').trim(),
            email: fieldVal(form, 'email').trim(),
            address: fieldVal(form, 'address').trim(),
            notes: fieldVal(form, 'notes').trim()
        }, { supplier_name: name });
        notify('success', 'Supplier offline save ho gaya — net aane par server par ban jayega.');
        form.reset();
    }

    async function handleOfflinePurchase(form) {
        const supVal = fieldVal(form, 'supplier_id').trim();
        if (!supVal) { notify('error', 'Supplier select karen.'); return; }

        const rows = parseIndexedItems(form)
            .map((r) => ({
                product_name: String(r.product_name || '').trim(),
                quantity: num(r.quantity),
                unit: String(r.unit || '').trim(),
                unit_price: num(r.unit_price)
            }))
            .filter((r) => r.product_name !== '' && r.quantity > 0);
        if (rows.length === 0) { notify('error', 'Kam az kam aik item likhein.'); return; }

        const payload = {
            purchase_date: fieldVal(form, 'purchase_date') || new Date().toISOString().slice(0, 10),
            supplier_invoice_no: fieldVal(form, 'supplier_invoice_no').trim(),
            notes: fieldVal(form, 'notes').trim(),
            paid_amount: 0,
            items: rows
        };
        if (isTempId(supVal)) payload.temp_supplier_id = supVal;
        else payload.supplier_id = Number(supVal);

        const supSel = form.querySelector('select[name="supplier_id"]');
        const supName = supSel && supSel.selectedIndex > 0 ? supSel.options[supSel.selectedIndex].textContent.trim() : 'Supplier';

        await enqueue('purchase', payload, { supplier_name: supName, total: purchaseTotalOf(payload) });
        notify('success', 'Purchase offline save ho gayi (Rs. ' + fmt(purchaseTotalOf(payload)) + ') — net aane par sync hogi.');
        // Online flow ki tarah list par le jayen (Alpine totals reset se stale rehte hain)
        setTimeout(() => { window.location.href = '/purchases'; }, 900);
    }

    async function queuePurchasePayment(purchaseRef, amount, method, paidAt, reference, notes) {
        if (!(amount > 0)) { notify('error', 'Payment amount durust likhein.'); return false; }
        const payload = { amount, payment_method: method || 'cash', paid_at: paidAt || '', reference_no: reference || '', notes: notes || '' };
        if (purchaseRef.client_ref) payload.purchase_client_ref = purchaseRef.client_ref;
        else payload.purchase_id = purchaseRef.id;
        await enqueue('purchase_payment', payload, { amount });
        notify('success', 'Supplier payment offline save ho gayi (Rs. ' + fmt(amount) + ') — net aane par sync hogi.');
        return true;
    }

    async function handleOfflinePurchasePaymentForm(form) {
        const m = formPath(form).match(/^\/purchases\/(\d+)\/payments$/);
        if (!m) return;
        const ok = await queuePurchasePayment(
            { id: Number(m[1]) },
            num(fieldVal(form, 'amount')),
            fieldVal(form, 'payment_method') || 'cash',
            fieldVal(form, 'paid_at'),
            fieldVal(form, 'reference_no').trim(),
            fieldVal(form, 'notes').trim()
        );
        if (ok) form.reset();
    }

    async function handleOfflineSaleReturnForm(form) {
        const saleId = fieldVal(form, 'sale_id').trim();
        if (!saleId) { notify('error', 'Sale select karen.'); return; }
        const rows = parseIndexedItems(form)
            .map((r) => ({ sale_item_id: Number(r.sale_item_id), quantity: num(r.quantity) }))
            .filter((r) => r.sale_item_id > 0 && r.quantity > 0);
        if (rows.length === 0) { notify('error', 'Return quantity likhein.'); return; }
        await enqueue('sale_return', {
            sale_id: Number(saleId),
            items: rows,
            refund_method: fieldVal(form, 'refund_method') || 'cash',
            notes: fieldVal(form, 'notes').trim()
        }, {});
        notify('success', 'Sale return offline save ho gaya — net aane par sync hoga.');
        window.location.href = '/sale-returns';
    }

    async function handleOfflineAssignment(form) {
        const fromId = fieldVal(form, 'from_location_id').trim();
        const vehicleId = fieldVal(form, 'vehicle_id').trim();
        if (!fromId) { notify('error', 'Warehouse location select karen.'); return; }
        if (!vehicleId) { notify('error', 'Vehicle select karen.'); return; }
        const rows = parseIndexedItems(form)
            .map((r) => ({ product_id: Number(r.product_id), quantity: num(r.quantity) }))
            .filter((r) => r.product_id > 0 && r.quantity > 0);
        if (rows.length === 0) { notify('error', 'Kam az kam aik item likhein.'); return; }
        await enqueue('stock_assignment', {
            from_location_id: Number(fromId),
            vehicle_id: Number(vehicleId),
            assignment_date: fieldVal(form, 'assignment_date') || new Date().toISOString().slice(0, 10),
            notes: fieldVal(form, 'notes').trim(),
            items: rows
        }, {});
        notify('success', 'Stock assignment offline save ho gayi — net aane par sync hogi.');
        window.location.href = '/stock-assignments';
    }

    async function handleOfflineStockReturnForm(form) {
        const m = formPath(form).match(/^\/stock-assignments\/(\d+)\/return$/);
        if (!m) return;
        const items = [];
        new FormData(form).forEach((value, key) => {
            const qm = key.match(/^quantities\[(\d+)\]$/);
            const qty = num(value);
            if (qm && qty > 0) items.push({ assignment_item_id: Number(qm[1]), quantity: qty });
        });
        if (items.length === 0) { notify('error', 'Return quantity likhein.'); return; }
        await enqueue('stock_return', { assignment_id: Number(m[1]), items }, {});
        notify('success', 'Stock return offline save ho gaya — net aane par sync hoga.');
        window.location.href = '/stock-assignments';
    }

    async function handleOfflineStockAdjustment(form) {
        const locationId = fieldVal(form, 'location_id').trim();
        const productId = fieldVal(form, 'product_id').trim();
        const type = fieldVal(form, 'type').trim();
        const quantity = num(fieldVal(form, 'quantity'));
        if (!locationId) { notify('error', 'Location select karen.'); return; }
        if (!productId) { notify('error', 'Product select karen.'); return; }
        if (type !== 'manual_in' && type !== 'manual_out') { notify('error', 'Adjustment type select karen.'); return; }
        if (!(quantity > 0)) { notify('error', 'Quantity durust likhein.'); return; }
        await enqueue('stock_adjustment', {
            location_id: isTempId(locationId) ? locationId : Number(locationId),
            product_id: isTempId(productId) ? productId : Number(productId),
            type,
            quantity,
            notes: fieldVal(form, 'notes').trim()
        }, {});
        notify('success', 'Stock adjustment offline save ho gaya — net aane par sync hoga.');
        form.reset();
    }

    // ---------------------------------------------------------------
    // Phase 3: master data (product/category/unit/warehouse/location/
    // vehicle) + user create. Update ops snapshot ka base version
    // bhejte hain; server par tabdeeli mili to conflict Admin Review
    // mein jata hai (server value kabhi chupke se overwrite nahi hoti).
    // ---------------------------------------------------------------
    function masterFields(form, entity) {
        const f = (n) => fieldVal(form, n).trim();
        const active = !!form.querySelector('[name="is_active"]:checked');
        switch (entity) {
            case 'product':
                return {
                    name: f('name'), sku: f('sku'), unit: f('unit'),
                    wholesale_unit: f('wholesale_unit') || null,
                    unit_size: f('unit_size') === '' ? null : num(f('unit_size')),
                    category: f('category') || null,
                    retail_price: num(f('retail_price')),
                    wholesale_price: num(f('wholesale_price')),
                    cost_price: num(f('cost_price'))
                };
            case 'category':
                return { name: f('name'), slug: f('slug') || null, description: f('description') || null, is_active: active };
            case 'unit':
                return { name: f('name'), code: f('code'), applies_to: f('applies_to'), is_active: active };
            case 'warehouse':
                return { name: f('name'), address: f('address') || null, phone: f('phone') || null, is_active: active };
            case 'location':
                return { name: f('name'), type: f('type'), warehouse_id: f('warehouse_id') === '' ? null : f('warehouse_id'), is_active: active };
            case 'vehicle':
                return {
                    name: f('name'), plate_number: f('plate_number'),
                    driver_id: f('driver_id') === '' ? null : f('driver_id'),
                    driver_name: f('driver_name') || null, driver_phone: f('driver_phone') || null,
                    is_active: active
                };
            default:
                return {};
        }
    }

    function masterEditId(form, resource) {
        const m = formPath(form).match(new RegExp('^/' + resource + '/([^/]+)$'));
        return m ? m[1] : null;
    }

    async function handleMasterForm(form, entity, resource, isEdit) {
        const snap = await getSnapshot();
        const canKey = (entity === 'product' || entity === 'category' || entity === 'unit') ? 'manage_products'
            : (entity === 'warehouse' || entity === 'location') ? 'manage_warehouses' : 'manage_vehicles';
        if (!snap || !snap.user || !snap.user.can || !snap.user.can[canKey]) {
            notify('error', 'Offline master data ke liye pehle online login karke snapshot refresh karen.');
            return;
        }
        const fields = masterFields(form, entity);
        if (!fields.name) { notify('error', 'Name likhna zaroori hai.'); return; }
        if (entity === 'product' && !fields.unit) { notify('error', 'Unit select karen.'); return; }
        if (entity === 'vehicle' && !fields.plate_number) { notify('error', 'Plate number zaroori hai.'); return; }
        if (entity === 'unit' && !fields.code) { notify('error', 'Unit code zaroori hai.'); return; }

        if (!isEdit) {
            const payload = { ...fields, temp_id: genTempId() };
            if (entity === 'warehouse' || entity === 'vehicle') payload.temp_location_id = genTempId();
            await enqueue(entity + '_create', payload, { name: fields.name });
            notify('success', '✓ ' + fields.name + ' offline save ho gaya — net aane par server par ban jayega.');
            setTimeout(() => { window.location.href = '/' + resource; }, 700);
            return;
        }

        const id = masterEditId(form, resource);
        if (!id) { notify('error', 'Record pehchana nahi ja saka — online hokar try karen.'); return; }
        const payload = { ...fields };
        if (isTempId(id)) {
            payload.temp_id = id;
        } else {
            payload.id = Number(id);
            payload.base_updated_at = fieldVal(form, '_base_updated_at').trim() || null;
        }
        await enqueue(entity + '_update', payload, { name: fields.name });
        notify('success', '✓ Tabdeeli offline save ho gayi — sync par server se check hogi, farq mila to Admin Review mein jayegi.');
        setTimeout(() => { window.location.href = '/' + resource; }, 700);
    }

    async function handleUserCreateForm(form) {
        const snap = await getSnapshot();
        if (!snap || !snap.user || !snap.user.can || !snap.user.can.manage_users) {
            notify('error', 'Offline user banane ke liye pehle online login karke snapshot refresh karen.');
            return;
        }
        const name = fieldVal(form, 'name').trim();
        const email = fieldVal(form, 'email').trim();
        const role = fieldVal(form, 'role').trim();
        if (!name || !email || !role) { notify('error', 'Name, email aur role zaroori hain.'); return; }
        // Password kabhi queue nahi hota — server temporary password banata hai
        // aur user pehle login par khud badalta hai.
        await enqueue('user_create', {
            temp_id: genTempId(),
            name, email, role,
            phone: fieldVal(form, 'phone').trim() || null,
            vehicle_id: fieldVal(form, 'vehicle_id').trim() === '' ? null : fieldVal(form, 'vehicle_id').trim(),
            is_active: !!form.querySelector('[name="is_active"]:checked')
        }, { name });
        notify('success', '✓ User offline save ho gaya — sync ke baad temporary password screen par milega, note karke user ko dein.');
        setTimeout(() => { window.location.href = '/users'; }, 700);
    }

    // Offline bane user ka temporary password — sirf ek dafa dikhta hai.
    function showTempPasswords(list) {
        const old = document.getElementById('jt-temp-passwords');
        if (old) old.remove();
        const wrap = document.createElement('div');
        wrap.id = 'jt-temp-passwords';
        wrap.style.cssText = 'position:fixed;inset:0;z-index:100000;background:rgba(10,37,64,.55);display:flex;align-items:center;justify-content:center;padding:16px;';
        const rows = list.map((u) =>
            '<div style="border:1px solid #FDE68A;background:#FFFBEB;border-radius:12px;padding:12px;margin-top:10px;">' +
            '<div style="font-weight:900;color:#0A2540;">' + esc(u.name) + '</div>' +
            '<div style="font-size:12px;color:#64748B;">' + esc(u.email) + '</div>' +
            '<div style="margin-top:6px;font-size:18px;font-weight:900;letter-spacing:1px;color:#B45309;">' + esc(u.password) + '</div>' +
            '</div>').join('');
        wrap.innerHTML =
            '<div style="background:#fff;border-radius:16px;max-width:460px;width:100%;padding:22px;box-shadow:0 24px 60px rgba(0,0,0,.35);">' +
            '<h3 style="margin:0;font-size:18px;font-weight:900;color:#0A2540;">Naye user ka temporary password</h3>' +
            '<p style="margin:8px 0 0;font-size:13px;color:#64748B;">Yeh password abhi note karke user ko dein. User pehle login par apna password khud badlega. Yeh screen band hone ke baad password dobara nahi milega.</p>' +
            rows +
            '<button type="button" id="jt-temp-passwords-close" style="margin-top:16px;width:100%;padding:12px;border:0;border-radius:12px;background:#0A2540;color:#fff;font-weight:900;cursor:pointer;">Note kar liya — Band karen</button>' +
            '</div>';
        document.body.appendChild(wrap);
        document.getElementById('jt-temp-passwords-close').addEventListener('click', () => wrap.remove());
    }

    // ---------------------------------------------------------------
    // Phase 3: offline dashboard numbers + offline estimate reports
    // ---------------------------------------------------------------
    function fmtRs(v) {
        return 'Rs. ' + Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    }

    function fmtQty(v) {
        return Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
    }

    function snapshotTimeLabel(snap) {
        const ts = snap && (snap.server_time || snap.updated_at);
        if (!ts) return '—';
        const d = new Date(ts);
        return isNaN(d.getTime()) ? '—' : d.toLocaleString('en-US', { day: '2-digit', month: 'short', hour: 'numeric', minute: '2-digit' });
    }

    function statBox(label, value) {
        return '<div style="background:#fff;border:1px solid #FDE68A;border-radius:12px;padding:10px;"><div style="font-size:11px;color:#92400E;font-weight:700;">' + esc(label) + '</div><div style="font-size:16px;font-weight:900;color:#0A2540;margin-top:2px;">' + esc(value) + '</div></div>';
    }

    function fillOfflineDashboard(snap) {
        if (!snap || !snap.dashboard) return;
        if (!/\/dashboard\/?$/.test(window.location.pathname)) return;
        const d = snap.dashboard;

        document.querySelectorAll('.adm-kpi-box').forEach((box) => {
            const labelEl = box.querySelector('.adm-kpi-label') || box.children[0];
            const valEl = box.querySelector('.adm-kpi-value') || box.children[1];
            if (!labelEl || !valEl) return;
            const label = labelEl.textContent.trim().toLowerCase();
            if (label.indexOf("today's sales") !== -1) valEl.textContent = fmtRs(d.today_sales_total);
            else if (label.indexOf('cash collected') !== -1) valEl.textContent = fmtRs(d.today_cash);
            else if (label.indexOf('receivable') !== -1) valEl.textContent = fmtRs(d.total_receivable);
            else if (label.indexOf('total stock') !== -1) valEl.textContent = fmtQty(d.total_stock_qty) + ' units';
        });

        if (document.getElementById('jt-offline-dashboard-panel')) return;
        const panel = document.createElement('div');
        panel.id = 'jt-offline-dashboard-panel';
        panel.style.cssText = 'margin-bottom:16px;border:2px solid #F59E0B;background:#FFFBEB;border-radius:16px;padding:16px;';
        const lowRows = (d.low_stock_items || []).map((i) =>
            '<tr><td style="padding:4px 8px;font-weight:700;">' + esc(i.product_name) + '</td><td style="padding:4px 8px;">' + esc(i.location_name) + '</td><td style="padding:4px 8px;text-align:right;font-weight:900;color:#B45309;">' + fmtQty(i.quantity) + '</td></tr>').join('');
        panel.innerHTML =
            '<div style="font-weight:900;color:#92400E;font-size:15px;">Offline — aakhri sync: ' + esc(snapshotTimeLabel(snap)) + '</div>' +
            '<div style="font-size:12px;color:#78716C;margin-top:2px;">Neeche wale numbers device ke snapshot se hain. Charts aur tables aakhri online halat dikha rahe hain — sync ke baad sab fresh ho jayega.</div>' +
            '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-top:12px;">' +
            statBox('Aaj ki sales', fmtRs(d.today_sales_total) + ' (' + (d.today_sales_count || 0) + ')') +
            statBox('Aaj cash', fmtRs(d.today_cash)) +
            statBox('Total baqaya', fmtRs(d.total_receivable)) +
            statBox('Aaj ke kharchay', fmtRs(d.today_expenses_total)) +
            statBox('Is mahine ki sales', fmtRs(d.month_sales_total)) +
            statBox('Pending reviews', String(d.pending_reviews_count || 0)) +
            '</div>' +
            ((d.low_stock_items || []).length
                ? '<div style="margin-top:12px;font-weight:900;color:#0A2540;">Low stock (snapshot)</div><table style="width:100%;font-size:13px;border-collapse:collapse;"><tbody>' + lowRows + '</tbody></table>'
                : '<div style="margin-top:12px;font-size:13px;color:#64748B;">Low stock items nahi hain (snapshot).</div>');

        const hero = document.querySelector('.jt-hero-card');
        const host = (hero && hero.parentElement) || document.querySelector('.adm-kpi-grid') || document.querySelector('main');
        if (host && host.parentNode) host.parentNode.insertBefore(panel, host);
    }

    function renderOfflineReports(snap) {
        const root = document.getElementById('jt-offline-reports-body');
        if (!root) return;
        const loading = document.getElementById('jt-offline-reports-loading');
        if (!snap || !snap.reports) {
            if (loading) loading.innerHTML = '<p class="font-black text-[#0A2540]">Offline report ka data mojood nahi</p><p class="text-sm text-slate-500 mt-1">Pehle online hokar ek dafa sync karen, phir offline reports milengi.</p>';
            return;
        }
        if (loading) loading.remove();
        const r = snap.reports;
        const stamp = 'Offline Estimate — aakhri sync: ' + snapshotTimeLabel(snap);
        const note = 'Yeh estimate device ke snapshot se hai. Asal final report sync ke baad server se banti hai.';

        const table = (head, rows) =>
            '<div style="overflow-x:auto;"><table style="width:100%;font-size:13px;border-collapse:collapse;"><thead><tr>' +
            head.map((h) => '<th style="text-align:left;padding:8px;border-bottom:2px solid #E2E8F0;color:#0A2540;font-weight:900;">' + esc(h) + '</th>').join('') +
            '</tr></thead><tbody>' + rows + '</tbody></table></div>';

        const tr = (cells) => '<tr>' + cells.map((c, i) => '<td style="padding:7px 8px;border-bottom:1px solid #F1F5F9;' + (i > 0 ? 'text-align:right;font-weight:700;' : 'font-weight:700;') + '">' + c + '</td>').join('') + '</tr>';

        const card = (title, body) =>
            '<div class="jt-mo-report-card" style="background:#fff;border:1px solid #E2E8F0;border-radius:16px;padding:18px;margin-bottom:18px;box-shadow:0 8px 24px rgba(10,37,64,.06);">' +
            '<h3 style="margin:0;font-size:17px;font-weight:900;color:#0A2540;">' + esc(title) + '</h3>' +
            '<div style="font-size:12px;color:#B45309;font-weight:800;margin:3px 0 2px;">' + esc(stamp) + '</div>' +
            '<div style="font-size:12px;color:#94A3B8;margin-bottom:10px;">' + esc(note) + '</div>' + body + '</div>';

        const dailyRows = (r.daily_sales || []).map((x) => tr([esc(x.date), fmtRs(x.total), String(x.count), fmtRs(x.cash), fmtRs(x.due)])).join('') || tr(['Koi data nahi', '', '', '', '']);
        const productRows = (r.product_sales || []).map((x) => tr([esc(x.product_name), fmtQty(x.quantity), fmtRs(x.amount)])).join('') || tr(['Koi data nahi', '', '']);
        const stockRows = (r.stock_summary || []).map((x) => tr([esc(x.product_name), esc(x.location_name), fmtQty(x.quantity), fmtQty(x.reserved_quantity)])).join('') || tr(['Koi data nahi', '', '', '']);
        const baqayaRows = (r.baqaya_list || []).map((x) => tr([esc(x.name), esc(x.phone || '—'), fmtRs(x.due)])).join('') || tr(['Kisi ka baqaya nahi', '', '']);
        const expenseRows = (r.expenses_by_category || []).map((x) => tr([esc(x.category), String(x.count), fmtRs(x.total)])).join('') || tr(['Koi kharcha nahi', '', '']);

        root.innerHTML =
            card('Daily Sales (aakhri ' + (r.window_days || 30) + ' din)', table(['Tareekh', 'Total', 'Bills', 'Cash', 'Baqaya'], dailyRows)) +
            card('Product-wise Sales (top items)', table(['Product', 'Quantity', 'Amount'], productRows)) +
            card('Stock Report', table(['Product', 'Location', 'Quantity', 'Reserved'], stockRows)) +
            card('Baqaya Report', table(['Customer', 'Phone', 'Baqaya'], baqayaRows)) +
            card('Expenses Summary (aakhri ' + (r.window_days || 30) + ' din)', table(['Category', 'Entries', 'Total'], expenseRows));
    }

    // POS mein temp (offline bane) products shamil karein taake foran bik saken.
    // Stock pehle stock adjustment se aayega — bina stock ke POS add nahi karega.
    function injectTempProductsToPos(snap) {
        if (!Array.isArray(window.productsData)) return;
        const temps = (snap.products || []).filter((p) => isTempId(String(p.id)));
        if (!temps.length) return;
        const select = document.getElementById('product_select');
        temps.forEach((p) => {
            if (!window.productsData.some((x) => String(x.id) === String(p.id))) {
                window.productsData.push({
                    id: p.id, name: p.name, sku: p.sku || '', unit: p.unit,
                    wholesale_unit: p.wholesale_unit, unit_size: p.unit_size ?? null,
                    category: p.category || '', retail_price: num(p.retail_price),
                    wholesale_price: num(p.wholesale_price), stock_by_location: {},
                    is_offline: true
                });
            }
            if (select && !select.querySelector('option[value="' + p.id + '"]')) {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = p.name + (p.sku ? ' (' + p.sku + ')' : '') + ' — Offline';
                select.appendChild(opt);
            }
        });
        if (window.jQuery && select) window.jQuery(select).trigger('change.select2');
    }

    // ---------------------------------------------------------------
    // Offline panels — jahan online form server data mangta hai
    // (supplier payment, sale return, stock return) wahan snapshot se
    // chhota offline panel banta hai. Sirf offline par nazar aata hai.
    // ---------------------------------------------------------------
    function panelShell(id, title) {
        let panel = document.getElementById(id);
        if (panel) return panel;
        panel = document.createElement('div');
        panel.id = id;
        panel.style.cssText = 'background:#fff;border:2px solid #B45309;border-radius:16px;padding:16px;margin:14px 0;font-family:Figtree,sans-serif;color:#0A2540;';
        panel.innerHTML = '<div style="font-weight:900;font-size:14px;margin-bottom:4px;">' + esc(title) + '</div>'
            + '<div style="font-size:12px;color:#92400E;font-weight:700;margin-bottom:12px;">OFFLINE MODE — yahan kiya gaya kaam device mein save hoga, net aane par sync hoga.</div>'
            + '<div class="jt-mo-panel-body"></div>';
        const main = document.querySelector('main') || document.body;
        main.insertBefore(panel, main.firstChild);
        return panel;
    }

    function panelField(label, inner) {
        return '<label style="display:block;font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.05em;margin:10px 0 4px;">' + esc(label) + '</label>' + inner;
    }

    const PANEL_INPUT = 'width:100%;padding:9px 11px;border:2px solid #E2E8F0;border-radius:10px;font-weight:700;font-size:13px;background:#F8FAFC;';
    const PANEL_BTN = 'margin-top:14px;width:100%;background:#00A651;color:#fff;border:0;padding:12px;border-radius:12px;font-weight:900;font-size:14px;cursor:pointer;';

    async function renderOfflinePanels() {
        const path = window.location.pathname;
        const ids = ['jt-mo-panel-purchase-payment', 'jt-mo-panel-sale-return', 'jt-mo-panel-stock-return'];
        if (navigator.onLine) {
            ids.forEach((id) => { const el = document.getElementById(id); if (el) el.remove(); });
            return;
        }
        const snap = await getSnapshot();
        if (!snap) return;
        const can = (snap.user && snap.user.can) || {};

        if (path === '/purchases' && can.purchase_payment) renderPurchasePaymentPanel(snap);
        if (path === '/sale-returns/create' && can.create_sale_return) renderSaleReturnPanel(snap);
        if (path === '/stock-assignments' && can.stock_return) renderStockReturnPanel(snap);
    }

    function renderPurchasePaymentPanel(snap) {
        const panel = panelShell('jt-mo-panel-purchase-payment', 'Offline Supplier Payment');
        const body = panel.querySelector('.jt-mo-panel-body');
        const purchases = (snap.purchases || []).filter((p) => num(p.due) > 0);
        if (purchases.length === 0) {
            body.innerHTML = '<p style="font-size:13px;font-weight:700;color:#475569;">Koi purchase due baqi nahi hai.</p>';
            return;
        }
        const methods = snap.purchase_payment_methods && snap.purchase_payment_methods.length
            ? snap.purchase_payment_methods
            : [{ value: 'cash', label: 'Cash' }, { value: 'bank', label: 'Bank Transfer' }, { value: 'cheque', label: 'Cheque' }, { value: 'online', label: 'Online' }];
        body.innerHTML =
            panelField('Purchase', '<select id="jt-mo-pp-purchase" style="' + PANEL_INPUT + '">'
                + purchases.map((p) => '<option value="' + esc(p.client_ref ? 'ref:' + p.client_ref : 'id:' + p.id) + '" data-due="' + num(p.due) + '">'
                    + esc(p.purchase_no) + ' — ' + esc(p.supplier_name || '') + ' (Due Rs. ' + fmt(p.due) + ')</option>').join('')
                + '</select>')
            + panelField('Amount (Rs.)', '<input id="jt-mo-pp-amount" type="number" step="0.01" min="0.01" style="' + PANEL_INPUT + '">')
            + panelField('Payment Method', '<select id="jt-mo-pp-method" style="' + PANEL_INPUT + '">'
                + methods.map((m) => '<option value="' + esc(m.value) + '">' + esc(m.label) + '</option>').join('') + '</select>')
            + panelField('Reference (optional)', '<input id="jt-mo-pp-ref" type="text" style="' + PANEL_INPUT + '">')
            + '<button type="button" id="jt-mo-pp-btn" style="' + PANEL_BTN + '">Payment Save Karen (Offline)</button>';

        const sel = body.querySelector('#jt-mo-pp-purchase');
        const amt = body.querySelector('#jt-mo-pp-amount');
        const setDue = () => { amt.value = sel.options[sel.selectedIndex].getAttribute('data-due') || ''; };
        sel.addEventListener('change', setDue);
        setDue();

        body.querySelector('#jt-mo-pp-btn').addEventListener('click', async () => {
            const v = sel.value;
            const ref = v.indexOf('ref:') === 0 ? { client_ref: v.slice(4) } : { id: Number(v.slice(3)) };
            const ok = await queuePurchasePayment(ref, num(amt.value),
                body.querySelector('#jt-mo-pp-method').value, new Date().toISOString(),
                body.querySelector('#jt-mo-pp-ref').value.trim(), '');
            if (ok) renderOfflinePanels();
        });
    }

    function renderSaleReturnPanel(snap) {
        const panel = panelShell('jt-mo-panel-sale-return', 'Offline Sale Return');
        const body = panel.querySelector('.jt-mo-panel-body');
        const sales = (snap.recent_sales || []).filter((x) => (x.items || []).some((i) => num(i.returnable_qty) > 0));
        if (sales.length === 0) {
            body.innerHTML = '<p style="font-size:13px;font-weight:700;color:#475569;">Return ke liye koi recent sale device mein nahi hai.</p>';
            return;
        }
        body.innerHTML =
            panelField('Sale', '<select id="jt-mo-sr-sale" style="' + PANEL_INPUT + '">'
                + sales.map((x, idx) => '<option value="' + idx + '">' + esc(x.invoice_no) + ' — ' + esc(x.customer_name || '') + ' (Rs. ' + fmt(x.total) + ')</option>').join('')
                + '</select>')
            + '<div id="jt-mo-sr-items"></div>'
            + panelField('Refund Method', '<select id="jt-mo-sr-refund" style="' + PANEL_INPUT + '"><option value="cash">Cash</option><option value="bank">Bank</option><option value="udhaar">Udhaar (Baqaya kam)</option></select>')
            + panelField('Notes (optional)', '<input id="jt-mo-sr-notes" type="text" style="' + PANEL_INPUT + '">')
            + '<button type="button" id="jt-mo-sr-btn" style="' + PANEL_BTN + '">Return Save Karen (Offline)</button>';

        const sel = body.querySelector('#jt-mo-sr-sale');
        const itemsWrap = body.querySelector('#jt-mo-sr-items');
        const renderItems = () => {
            const sale = sales[Number(sel.value)];
            itemsWrap.innerHTML = (sale.items || []).map((i, idx) =>
                '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid #F1F5F9;">'
                + '<div style="font-size:13px;font-weight:700;">' + esc(i.product_name)
                + '<div style="font-size:11px;color:#64748B;font-weight:600;">Sold: ' + num(i.quantity) + ' · Returnable: ' + num(i.returnable_qty) + ' · Rs. ' + fmt(i.unit_price) + '</div></div>'
                + '<input type="number" step="0.01" min="0" max="' + num(i.returnable_qty) + '" value="0" data-sr-idx="' + idx + '" style="width:110px;padding:8px 10px;border:2px solid #E2E8F0;border-radius:10px;font-weight:800;text-align:right;">'
                + '</div>').join('');
        };
        sel.addEventListener('change', renderItems);
        renderItems();

        body.querySelector('#jt-mo-sr-btn').addEventListener('click', async () => {
            const sale = sales[Number(sel.value)];
            const items = [];
            itemsWrap.querySelectorAll('input[data-sr-idx]').forEach((input) => {
                const qty = num(input.value);
                if (qty <= 0) return;
                const sItem = sale.items[Number(input.getAttribute('data-sr-idx'))];
                const item = { quantity: qty, product_id: sItem.product_id };
                if (sItem.sale_item_id) item.sale_item_id = sItem.sale_item_id;
                items.push(item);
            });
            if (items.length === 0) { notify('error', 'Return quantity likhein.'); return; }
            const payload = {
                items,
                refund_method: body.querySelector('#jt-mo-sr-refund').value,
                notes: body.querySelector('#jt-mo-sr-notes').value.trim()
            };
            if (sale.client_ref) payload.sale_client_ref = sale.client_ref;
            else payload.sale_id = sale.id;
            await enqueue('sale_return', payload, {});
            notify('success', 'Sale return offline save ho gaya — net aane par sync hoga.');
            renderOfflinePanels();
        });
    }

    function renderStockReturnPanel(snap) {
        const panel = panelShell('jt-mo-panel-stock-return', 'Offline Stock Return (Gaari se Warehouse)');
        const body = panel.querySelector('.jt-mo-panel-body');
        const assignments = (snap.assignments || []).filter((a) => (a.items || []).some((i) => num(i.returnable) > 0));
        if (assignments.length === 0) {
            body.innerHTML = '<p style="font-size:13px;font-weight:700;color:#475569;">Wapas karne ke liye koi open assignment device mein nahi hai.</p>';
            return;
        }
        body.innerHTML =
            panelField('Assignment', '<select id="jt-mo-st-asg" style="' + PANEL_INPUT + '">'
                + assignments.map((a, idx) => '<option value="' + idx + '">' + esc(a.assignment_no) + ' — ' + esc(a.vehicle_plate || '') + '</option>').join('')
                + '</select>')
            + '<div id="jt-mo-st-items"></div>'
            + '<button type="button" id="jt-mo-st-btn" style="' + PANEL_BTN + '">Stock Return Save Karen (Offline)</button>';

        const sel = body.querySelector('#jt-mo-st-asg');
        const itemsWrap = body.querySelector('#jt-mo-st-items');
        const renderItems = () => {
            const asg = assignments[Number(sel.value)];
            itemsWrap.innerHTML = (asg.items || []).map((i, idx) =>
                '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid #F1F5F9;">'
                + '<div style="font-size:13px;font-weight:700;">' + esc(i.product_name)
                + '<div style="font-size:11px;color:#64748B;font-weight:600;">Gaari par: ' + num(i.on_vehicle) + ' · Returnable: ' + num(i.returnable) + '</div></div>'
                + '<input type="number" step="0.01" min="0" max="' + num(i.returnable) + '" value="0" data-st-idx="' + idx + '" style="width:110px;padding:8px 10px;border:2px solid #E2E8F0;border-radius:10px;font-weight:800;text-align:right;">'
                + '</div>').join('');
        };
        sel.addEventListener('change', renderItems);
        renderItems();

        body.querySelector('#jt-mo-st-btn').addEventListener('click', async () => {
            const asg = assignments[Number(sel.value)];
            const items = [];
            itemsWrap.querySelectorAll('input[data-st-idx]').forEach((input) => {
                const qty = num(input.value);
                if (qty <= 0) return;
                const aItem = asg.items[Number(input.getAttribute('data-st-idx'))];
                const item = { quantity: qty, product_id: aItem.product_id };
                if (aItem.assignment_item_id) item.assignment_item_id = aItem.assignment_item_id;
                items.push(item);
            });
            if (items.length === 0) { notify('error', 'Return quantity likhein.'); return; }
            const payload = { items };
            if (asg.client_ref) payload.assignment_client_ref = asg.client_ref;
            else payload.assignment_id = asg.id;
            await enqueue('stock_return', payload, {});
            notify('success', 'Stock return offline save ho gaya — net aane par sync hoga.');
            renderOfflinePanels();
        });
    }

    // Capture-phase submit interception: sirf offline par rokte hain,
    // online submits bilkul unchanged rehte hain.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (navigator.onLine) return;

        const path = formPath(form);
        const isSale = form.id === 'sale-form';
        const isCustomer = form.id === 'customer-form' && isCreateForm(form);
        const isExpense = form.id === 'expense-form' && isCreateForm(form) && path === '/expenses';
        const isPayment = isPaymentForm(form);
        const isSupplier = path === '/suppliers' && isCreateForm(form);
        const isPurchase = path === '/purchases' && isCreateForm(form);
        const isPurchasePayment = /^\/purchases\/\d+\/payments$/.test(path);
        const isSaleReturn = path === '/sale-returns' && isCreateForm(form);
        const isAssignment = form.id === 'assign-form';
        const isStockReturn = form.id === 'return-form' && /^\/stock-assignments\/\d+\/return$/.test(path);
        const isStockAdjustment = form.id === 'stock-form' && path === '/stocks';
        const masterMatch = detectMasterForm(form, path);
        const isUserCreate = path === '/users' && isCreateForm(form);
        if (!isSale && !isCustomer && !isExpense && !isPayment && !isSupplier && !isPurchase
            && !isPurchasePayment && !isSaleReturn && !isAssignment && !isStockReturn && !isStockAdjustment
            && !masterMatch && !isUserCreate) return;

        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        if (isSale) handleOfflineSale(e);
        else if (isCustomer) handleOfflineCustomer(form);
        else if (isExpense) handleOfflineExpense(form);
        else if (isPayment) handleOfflinePayment(form);
        else if (isSupplier) handleOfflineSupplier(form);
        else if (isPurchase) handleOfflinePurchase(form);
        else if (isPurchasePayment) handleOfflinePurchasePaymentForm(form);
        else if (isSaleReturn) handleOfflineSaleReturnForm(form);
        else if (isAssignment) handleOfflineAssignment(form);
        else if (isStockReturn) handleOfflineStockReturnForm(form);
        else if (isStockAdjustment) handleOfflineStockAdjustment(form);
        else if (masterMatch) handleMasterForm(form, masterMatch.entity, masterMatch.resource, masterMatch.isEdit);
        else if (isUserCreate) handleUserCreateForm(form);
    }, true);

    function detectMasterForm(form, path) {
        const map = {
            'product-form': ['product', 'products'],
            'category-form': ['category', 'categories'],
            'unit-form': ['unit', 'units'],
            'warehouse-form': ['warehouse', 'warehouses'],
            'location-form': ['location', 'locations'],
            'vehicle-form': ['vehicle', 'vehicles']
        };
        const hit = map[form.id];
        if (!hit) return null;
        const [entity, resource] = hit;
        if (path === '/' + resource && isCreateForm(form)) return { entity, resource, isEdit: false };
        if (new RegExp('^/' + resource + '/[^/]+$').test(path) && !isCreateForm(form)) return { entity, resource, isEdit: true };
        return null;
    }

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
                        const entry = await enqueue('sale', built.payload, built.summary);
                        showSaleConfirmation(built.summary, true, entry);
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
    // Phase 4: Device identity (sync history/audit ke liye)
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

    // ---------------------------------------------------------------
    // Phase 4: Device PIN lock (shared device ki hifazat)
    // PIN server par salted SHA-256 verifier ki shakal mein hota hai;
    // yahan sirf compare hota hai. Yeh casual lock hai, encryption nahi.
    // ---------------------------------------------------------------
    const PIN_IDLE_MS = 10 * 60 * 1000;
    const PIN_MAX_ATTEMPTS = 5;
    const PIN_LOCKOUT_MS = 5 * 60 * 1000;
    let pinLocked = false;
    let pinEntry = '';

    function pinVerifier() {
        try {
            const raw = localStorage.getItem('jt_pin_verifier_' + USER_ID);
            if (raw) return JSON.parse(raw);
        } catch (_) {}
        return null;
    }

    function storePinVerifier(pin) {
        try {
            if (pin && pin.salt && pin.hash) {
                localStorage.setItem('jt_pin_verifier_' + USER_ID, JSON.stringify(pin));
            } else {
                localStorage.removeItem('jt_pin_verifier_' + USER_ID);
            }
        } catch (_) {}
    }

    function pinUnlockedAt() {
        try { return parseInt(sessionStorage.getItem('jt_pin_unlocked_at') || '0', 10) || 0; } catch (_) { return 0; }
    }

    function markPinActivity() {
        if (pinLocked) return;
        try { sessionStorage.setItem('jt_pin_unlocked_at', String(Date.now())); } catch (_) {}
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
        try { return parseInt(localStorage.getItem('jt_pin_lockout_until') || '0', 10) || 0; } catch (_) { return 0; }
    }

    function showPinLock() {
        if (pinLocked || !pinVerifier()) return;
        pinLocked = true;
        pinEntry = '';

        let overlay = document.getElementById('jt-pin-lock');
        if (overlay) overlay.remove();
        overlay = document.createElement('div');
        overlay.id = 'jt-pin-lock';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:10090;background:linear-gradient(135deg,#061729,#0A2540 55%,#123A62);display:flex;align-items:center;justify-content:center;padding:16px;font-family:Figtree,sans-serif;';

        const dots = () => [0, 1, 2, 3].map((i) =>
            '<span style="width:16px;height:16px;border-radius:999px;border:2px solid #fff;display:inline-block;background:' + (pinEntry.length > i ? '#00A651' : 'transparent') + ';"></span>'
        ).join('');

        const lockoutLeft = pinLockoutUntil() - Date.now();
        const lockedOut = lockoutLeft > 0;

        overlay.innerHTML =
            '<div style="background:#fff;border-radius:24px;max-width:340px;width:100%;padding:26px 22px;text-align:center;box-shadow:0 24px 50px rgba(0,0,0,.4);">' +
                '<div style="font-weight:900;font-size:18px;color:#0A2540;">Offline PIN Lagayein</div>' +
                '<p style="font-size:12.5px;color:#475569;font-weight:600;margin:6px 0 0;">Shared device ki hifazat ke liye apna 4-hindsay ka PIN dalen.</p>' +
                '<div id="jt-pin-dots" style="display:flex;gap:12px;justify-content:center;margin:20px 0 6px;">' + dots() + '</div>' +
                '<div id="jt-pin-msg" style="min-height:20px;font-size:12.5px;font-weight:800;color:#E11D2E;">' +
                    (lockedOut ? 'Zyada ghalat koshishen — ' + Math.ceil(lockoutLeft / 60000) + ' minute baad try karen.' : '') +
                '</div>' +
                '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:10px;">' +
                    ['1', '2', '3', '4', '5', '6', '7', '8', '9', '', '0', '⌫'].map((k) =>
                        k === '' ? '<span></span>' :
                        '<button type="button" data-pin-key="' + k + '" style="padding:14px 0;border-radius:14px;border:2px solid #E2E8F0;background:#F8FAFC;font-size:18px;font-weight:900;color:#0A2540;cursor:pointer;">' + k + '</button>'
                    ).join('') +
                '</div>' +
                '<p style="font-size:11px;color:#94A3B8;font-weight:600;margin:14px 0 0;">PIN bhool gaye hain? Admin se reset karwayein (Users → PIN Reset).</p>' +
            '</div>';

        document.body.appendChild(overlay);

        const msgEl = overlay.querySelector('#jt-pin-msg');
        const dotsEl = overlay.querySelector('#jt-pin-dots');

        async function submitPin() {
            const verifier = pinVerifier();
            if (!verifier) { hidePinLock(); return; }
            const hash = await sha256Hex(verifier.salt + ':' + pinEntry);
            if (hash === verifier.hash) {
                try {
                    localStorage.removeItem('jt_pin_attempts');
                    localStorage.removeItem('jt_pin_lockout_until');
                    sessionStorage.setItem('jt_pin_unlocked_at', String(Date.now()));
                } catch (_) {}
                hidePinLock();
                notify('success', 'PIN theek hai — khush amdeed!');
                return;
            }
            let attempts = 0;
            try { attempts = parseInt(localStorage.getItem('jt_pin_attempts') || '0', 10) || 0; } catch (_) {}
            attempts++;
            pinEntry = '';
            dotsEl.innerHTML = dots();
            if (attempts >= PIN_MAX_ATTEMPTS) {
                try {
                    localStorage.setItem('jt_pin_lockout_until', String(Date.now() + PIN_LOCKOUT_MS));
                    localStorage.removeItem('jt_pin_attempts');
                } catch (_) {}
                msgEl.textContent = 'Zyada ghalat koshishen — 5 minute baad try karen.';
            } else {
                try { localStorage.setItem('jt_pin_attempts', String(attempts)); } catch (_) {}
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
        const overlay = document.getElementById('jt-pin-lock');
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

    // ---------------------------------------------------------------
    // Phase 4: Offline receipt print (queue wali sale ki parchi)
    // ---------------------------------------------------------------
    async function printOfflineReceipt(entry) {
        if (!entry) return;
        const snap = await getSnapshot();
        const tenantName = (snap && snap.tenant && snap.tenant.name) || 'Jalil Traders';
        const p = entry.payload || {};
        const products = (snap && snap.products) || [];
        const cust = findSnapshotCustomer((snap && snap.customers) || [], p);
        const custName = cust ? cust.name : ((entry.summary && entry.summary.customer_name) || 'Walk-in Customer');
        const total = saleTotalOf(p);
        const paid = num(p.paid_amount);
        const due = Math.max(0, total - paid);
        const discount = num(p.discount);
        const when = new Date(entry.created_at || Date.now());

        const itemRows = (p.items || []).map((it) => {
            const prod = products.find((x) => String(x.id) === String(it.product_id));
            const name = prod ? prod.name : ('Product #' + it.product_id);
            const lineTotal = num(it.quantity) * num(it.unit_price);
            return '<tr><td style="padding:3px 0;">' + esc(name) + '</td>' +
                '<td style="padding:3px 0;text-align:right;">' + fmt(it.quantity) + ' × ' + fmt(it.unit_price) + '</td>' +
                '<td style="padding:3px 0;text-align:right;font-weight:700;">' + fmt(lineTotal) + '</td></tr>';
        }).join('');

        let printArea = document.getElementById('jt-receipt-print');
        if (printArea) printArea.remove();
        printArea = document.createElement('div');
        printArea.id = 'jt-receipt-print';
        printArea.innerHTML =
            '<div style="max-width:320px;margin:0 auto;font-family:monospace;color:#000;font-size:13px;">' +
                '<div style="text-align:center;border-bottom:2px dashed #000;padding-bottom:8px;">' +
                    '<div style="font-size:18px;font-weight:900;">' + esc(tenantName) + '</div>' +
                    '<div style="font-weight:900;background:#000;color:#fff;display:inline-block;padding:2px 10px;margin-top:6px;">OFFLINE RECEIPT — SYNC BAQI HAI</div>' +
                '</div>' +
                '<div style="padding:8px 0;border-bottom:1px dashed #000;">' +
                    '<div>Ref: ' + esc(String(entry.client_ref || '').slice(-10)) + '</div>' +
                    '<div>Date: ' + esc(when.toLocaleString()) + '</div>' +
                    '<div>Customer: ' + esc(custName) + '</div>' +
                '</div>' +
                '<table style="width:100%;border-collapse:collapse;">' + itemRows + '</table>' +
                '<div style="border-top:1px dashed #000;padding-top:8px;">' +
                    (discount > 0 ? '<div style="display:flex;justify-content:space-between;"><span>Discount</span><span>Rs. ' + fmt(discount) + '</span></div>' : '') +
                    '<div style="display:flex;justify-content:space-between;font-size:15px;font-weight:900;"><span>Total Bill</span><span>Rs. ' + fmt(total) + '</span></div>' +
                    '<div style="display:flex;justify-content:space-between;"><span>Received</span><span>Rs. ' + fmt(paid) + '</span></div>' +
                    '<div style="display:flex;justify-content:space-between;font-weight:900;"><span>Due (Baqaya)</span><span>Rs. ' + fmt(due) + '</span></div>' +
                '</div>' +
                '<div style="text-align:center;border-top:2px dashed #000;margin-top:8px;padding-top:8px;font-size:11px;">' +
                    'Yeh offline parchi hai — asal invoice net aane par sync ke baad Sales History se milega.<br>Shukriya!' +
                '</div>' +
            '</div>';

        let style = document.getElementById('jt-receipt-print-style');
        if (!style) {
            style = document.createElement('style');
            style.id = 'jt-receipt-print-style';
            style.textContent = '@media print { body > *:not(#jt-receipt-print) { display:none !important; } #jt-receipt-print { display:block !important; } } @media screen { #jt-receipt-print { display:none; } }';
            document.head.appendChild(style);
        }

        document.body.appendChild(printArea);
        window.print();
        setTimeout(() => { printArea.remove(); }, 500);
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
        renderOfflinePanels();
        setTimeout(() => { refreshOnReconnect(); }, 900);
    });

    // Tab/app dobara samne aaye aur net mojood ho to snapshot taaza karen
    // (30s throttle andar mojood hai, is liye har switch par fetch nahi hota).
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && navigator.onLine) {
            refreshOnReconnect();
        }
    });

    window.addEventListener('offline', () => {
        updateBar();
        renderOfflinePanels();
    });

    async function init() {
        wrapQuickAdd();
        bindAjaxFallbacks();
        initPinLock();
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
        refreshOnReconnect,
        syncNow,
        updateBar,
        printOfflineReceipt,
        lockNow: showPinLock,
        deviceId,
        isOnline: () => navigator.onLine
    };
})();
