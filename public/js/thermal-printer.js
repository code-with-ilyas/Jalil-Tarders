(function () {
    'use strict';

    if (window.JTThermalPrinter) return;

    const STORAGE_KEY = 'jt_bt_printer_cfg_v1';
    const DEFAULT_CFG = {
        mode: 'browser', // 'bluetooth' | 'rawbt' | 'browser'
        paperWidth: 58,  // 58 or 80
        autoPrint: true,
        deviceName: ''
    };

    const BT_SERVICE_UUIDS = [
        '000018f0-0000-1000-8000-00805f9b34fb',
        '0000ff00-0000-1000-8000-00805f9b34fb',
        '0000ffe0-0000-1000-8000-00805f9b34fb',
        '49535343-fe7d-4ae5-8fa9-9fafd205e455',
        '0000ae30-0000-1000-8000-00805f9b34fb',
        'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
        'bef8d6c9-9c21-4c9e-b632-bd58c1009f9f',
        '0000fee7-0000-1000-8000-00805f9b34fb'
    ];

    let btDevice = null;
    let btChar = null;

    function loadCfg() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return { ...DEFAULT_CFG };
            return { ...DEFAULT_CFG, ...JSON.parse(raw) };
        } catch (_) {
            return { ...DEFAULT_CFG };
        }
    }

    function saveCfg(partial) {
        const next = { ...loadCfg(), ...partial };
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(next)); } catch (_) {}
        updateBadges();
        return next;
    }

    function notify(type, msg) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr[type](msg);
        }
    }

    function escAscii(str) {
        return String(str ?? '')
            .replace(/[\u2018\u2019]/g, "'")
            .replace(/[\u201C\u201D]/g, '"')
            .replace(/[\u2013\u2014]/g, '-')
            .replace(/[^\x20-\x7E\n]/g, ' ');
    }

    function padCols(left, right, width) {
        const l = escAscii(left);
        const r = escAscii(right);
        const space = width - l.length - r.length;
        if (space >= 1) return l + ' '.repeat(space) + r;
        const maxL = Math.max(4, width - r.length - 1);
        return l.slice(0, maxL) + ' ' + r;
    }

    function wrapText(text, width) {
        const clean = escAscii(text).trim();
        if (!clean) return [''];
        const words = clean.split(/\s+/);
        const lines = [];
        let cur = '';
        for (const w of words) {
            if (!cur) { cur = w; }
            else if ((cur.length + 1 + w.length) <= width) { cur += ' ' + w; }
            else { lines.push(cur); cur = w; }
        }
        if (cur) lines.push(cur);
        return lines;
    }

    function buildEscPosBytes(receipt, paperWidthMm) {
        const cols = Number(paperWidthMm) === 80 ? 48 : 32;
        const dash = '-'.repeat(cols);
        const bytes = [];

        const pushBytes = (arr) => { for (const b of arr) bytes.push(b); };
        const pushText = (txt) => {
            const clean = escAscii(txt);
            for (let i = 0; i < clean.length; i++) bytes.push(clean.charCodeAt(i) & 0xFF);
        };
        const line = (txt = '') => { pushText(txt + '\n'); };
        const align = (n) => pushBytes([0x1B, 0x61, n]); // 0=left,1=center,2=right
        const bold = (on) => pushBytes([0x1B, 0x45, on ? 1 : 0]);
        const size = (doubleBoth) => pushBytes([0x1D, 0x21, doubleBoth ? 0x11 : 0x00]);

        const fmtAmt = (n) => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        pushBytes([0x1B, 0x40]); // ESC @ Init

        // Header
        align(1);
        bold(true);
        size(true);
        line(receipt.brand_name || 'JALIL TRADERS');
        size(false);
        bold(false);
        if (receipt.tagline) line(receipt.tagline);
        if (receipt.brand_phone) line(receipt.brand_phone);
        bold(true);
        line(receipt.kind === 'payment' ? 'PAYMENT RECEIPT' : 'SALES INVOICE');
        bold(false);
        align(0);
        line(dash);

        if (receipt.invoice_no) line(padCols('Ref #:', receipt.invoice_no, cols));
        if (receipt.date)       line(padCols('Date:', receipt.date, cols));
        if (receipt.driver)     line(padCols('Driver:', receipt.driver, cols));
        if (receipt.vehicle)    line(padCols('Vehicle:', receipt.vehicle, cols));
        if (receipt.location)   line(padCols('Location:', receipt.location, cols));
        line(padCols('Customer:', receipt.customer || 'Walk-in', cols));
        if (receipt.phone)      line(padCols('Phone:', receipt.phone, cols));

        line(dash);

        if (receipt.kind === 'payment') {
            if (receipt.method) line(padCols('Method:', String(receipt.method).toUpperCase(), cols));
            if (receipt.previous_due !== undefined) line(padCols('Prev Due:', 'Rs.' + fmtAmt(receipt.previous_due), cols));
            bold(true);
            line(padCols('RECEIVED:', 'Rs.' + fmtAmt(receipt.paid ?? receipt.total), cols));
            bold(false);
            if (receipt.due !== undefined) line(padCols('Rem. Baqaya:', 'Rs.' + fmtAmt(receipt.due), cols));
            if (receipt.notes) {
                wrapText('Note: ' + receipt.notes, cols).forEach((l) => line(l));
            }
        } else {
            bold(true);
            line(padCols('Item / Qty x Rate', 'Amount', cols));
            bold(false);
            line(dash);

            const items = Array.isArray(receipt.items) ? receipt.items : [];
            items.forEach((it, idx) => {
                const titleLines = wrapText(`${idx + 1}. ${it.name || 'Item'}`, cols);
                titleLines.forEach((l) => line(l));
                const qtyStr = `${it.qty}${it.unit ? ' ' + it.unit : ''} x ${Number(it.unit_price || 0).toFixed(0)}`;
                line(padCols('  ' + qtyStr, 'Rs.' + fmtAmt(it.total), cols));
            });

            line(dash);
            if (receipt.discount && Number(receipt.discount) > 0) {
                line(padCols('Discount:', '-Rs.' + fmtAmt(receipt.discount), cols));
            }
            bold(true);
            line(padCols('TOTAL:', 'Rs.' + fmtAmt(receipt.total), cols));
            bold(false);
            line(padCols('Paid (' + String(receipt.payment_type || 'cash').toUpperCase() + '):', 'Rs.' + fmtAmt(receipt.paid), cols));
            line(padCols('Balance Due:', 'Rs.' + fmtAmt(receipt.due), cols));
        }

        line(dash);
        align(1);
        line('Thank you for your business!');
        line(receipt.powered_by || 'Jalil Traders ERP');
        align(0);

        pushBytes([0x1B, 0x64, 0x04]); // Feed 4 lines
        pushBytes([0x1D, 0x56, 0x42, 0x00]); // Partial cut (ignored if unsupported)

        return new Uint8Array(bytes);
    }

    function toBase64(uint8) {
        let bin = '';
        for (let i = 0; i < uint8.length; i++) bin += String.fromCharCode(uint8[i]);
        return btoa(bin);
    }

    async function findWritableCharacteristic(server) {
        const services = await server.getPrimaryServices();
        for (const svc of services) {
            try {
                const chars = await svc.getCharacteristics();
                for (const ch of chars) {
                    if (ch.properties.writeWithoutResponse || ch.properties.write) {
                        return ch;
                    }
                }
            } catch (_) {}
        }
        return null;
    }

    async function connectBluetooth() {
        if (!navigator.bluetooth) {
            notify('warning', 'Is browser me Web Bluetooth nahi hai — "RawBT App" mode use karein.');
            return false;
        }
        try {
            if (!btDevice) {
                btDevice = await navigator.bluetooth.requestDevice({
                    acceptAllDevices: true,
                    optionalServices: BT_SERVICE_UUIDS
                });
                btDevice.addEventListener('gattserverdisconnected', () => {
                    btChar = null;
                    updateBadges();
                });
            }
            const server = btDevice.gatt.connected ? btDevice.gatt : await btDevice.gatt.connect();
            btChar = await findWritableCharacteristic(server);
            if (!btChar) {
                notify('error', 'Is device me writable thermal printer port nahi mila. Classic BT printer ke liye "RawBT App" mode select karein.');
                btDevice = null;
                return false;
            }
            saveCfg({ mode: 'bluetooth', deviceName: btDevice.name || 'Bluetooth Printer' });
            notify('success', '✓ Printer connected: ' + (btDevice.name || 'Bluetooth Printer'));
            return true;
        } catch (err) {
            if (err?.name !== 'NotFoundError') {
                notify('error', 'Bluetooth connect nahi hua: ' + (err?.message || err));
            }
            return false;
        }
    }

    async function writeBytesToBt(bytes) {
        if (!btDevice) {
            const ok = await connectBluetooth();
            if (!ok) return false;
        }
        if (!btChar || !btDevice.gatt.connected) {
            try {
                const server = await btDevice.gatt.connect();
                btChar = await findWritableCharacteristic(server);
            } catch (e) {
                btChar = null;
                const ok = await connectBluetooth();
                if (!ok) return false;
            }
        }
        if (!btChar) return false;

        const chunkSize = 20;
        for (let i = 0; i < bytes.length; i += chunkSize) {
            const slice = bytes.slice(i, i + chunkSize);
            if (btChar.properties.writeWithoutResponse) {
                await btChar.writeValueWithoutResponse(slice);
            } else {
                await btChar.writeValue(slice);
            }
            await new Promise((r) => setTimeout(r, 15));
        }
        return true;
    }

    function sendViaRawBt(bytes) {
        const b64 = toBase64(bytes);
        const link = document.createElement('a');
        link.href = 'rawbt:base64,' + b64;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        setTimeout(() => link.remove(), 500);
        return true;
    }

    async function printReceipt(receipt, browserFallbackFn) {
        if (!receipt) return false;
        const cfg = loadCfg();

        if (cfg.mode === 'bluetooth') {
            try {
                const bytes = buildEscPosBytes(receipt, cfg.paperWidth);
                const sent = await writeBytesToBt(bytes);
                if (sent) {
                    notify('success', '✓ Receipt Bluetooth printer par print ho gayi!');
                    return true;
                }
            } catch (err) {
                notify('warning', 'Bluetooth print nahi ho saka (' + (err?.message || 'Error') + '), Browser print khul raha hai.');
            }
        } else if (cfg.mode === 'rawbt') {
            const bytes = buildEscPosBytes(receipt, cfg.paperWidth);
            sendViaRawBt(bytes);
            notify('success', '✓ Receipt RawBT Bluetooth printer ko bhej di gayi!');
            return true;
        }

        if (typeof browserFallbackFn === 'function') {
            browserFallbackFn(receipt);
        } else {
            window.print();
        }
        return true;
    }

    function updateBadges() {
        const cfg = loadCfg();
        const isConnected = Boolean(btDevice && btDevice.gatt?.connected && btChar);
        document.querySelectorAll('[data-jt-bt-badge]').forEach((el) => {
            if (cfg.mode === 'bluetooth') {
                el.textContent = isConnected ? ('BT: ' + (cfg.deviceName || 'ON')) : 'BT Pair';
                el.style.background = isConnected ? '#00A651' : '#0A2540';
                el.style.color = '#ffffff';
            } else if (cfg.mode === 'rawbt') {
                el.textContent = 'RawBT ' + cfg.paperWidth + 'mm';
                el.style.background = '#0A2540';
                el.style.color = '#ffffff';
            } else {
                el.textContent = 'Printer';
                el.style.background = '';
                el.style.color = '';
            }
        });
        const connLbl = document.getElementById('jt-bt-conn-status');
        if (connLbl) {
            if (cfg.mode === 'bluetooth') {
                connLbl.textContent = isConnected
                    ? ('✓ Connected: ' + (btDevice.name || 'Bluetooth Printer'))
                    : (navigator.bluetooth ? 'Click "Pair / Connect Printer" below' : 'Web Bluetooth not supported here (RawBT use karein)');
            } else if (cfg.mode === 'rawbt') {
                connLbl.textContent = 'RawBT Mode active (Android Bluetooth / Classic BT printers ke liye best)';
            } else {
                connLbl.textContent = 'Phone / System Print Dialog active';
            }
        }
    }

    function ensureSettingsModal() {
        if (document.getElementById('jt-bt-modal')) return;
        const wrap = document.createElement('div');
        wrap.id = 'jt-bt-modal';
        wrap.style.cssText = 'position:fixed;inset:0;z-index:10060;background:rgba(10,37,64,.65);display:none;align-items:center;justify-content:center;padding:16px;font-family:Figtree,sans-serif;';
        wrap.onclick = (e) => { if (e.target === wrap) closeSettingsModal(); };
        wrap.innerHTML = `
            <div style="width:100%;max-width:410px;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 24px 50px rgba(10,37,64,.35);">
                <div style="background:#0A2540;color:#fff;padding:14px 18px;border-bottom:3px solid #E11D2E;display:flex;align-items:center;justify-content:space-between;">
                    <div>
                        <div style="font-size:15px;font-weight:900;">Bluetooth Thermal Printer Setup</div>
                        <div style="font-size:11px;color:#cbd5e1;font-weight:600;">Online &amp; Offline Mobile Printing</div>
                    </div>
                    <button type="button" onclick="window.JTThermalPrinter.closeSettingsModal()" style="width:30px;height:30px;border-radius:99px;border:0;background:rgba(255,255,255,.15);color:#fff;font-weight:900;cursor:pointer;">✕</button>
                </div>
                <div style="padding:16px;display:flex;flex-direction:column;gap:12px;">
                    <div>
                        <div style="font-size:11px;font-weight:900;text-transform:uppercase;color:#0A2540;margin-bottom:6px;">Print Mode</div>
                        <div style="display:grid;grid-template-columns:1fr;gap:6px;">
                            <label style="display:flex;align-items:center;gap:8px;padding:9px 12px;border:1.5px solid #cbd5e1;border-radius:12px;cursor:pointer;font-size:12.5px;font-weight:700;color:#0A2540;">
                                <input type="radio" name="jt_pmode" value="bluetooth"> <span>Direct Web Bluetooth <small style="color:#64748b;">(BLE Thermal Printers, no extra app)</small></span>
                            </label>
                            <label style="display:flex;align-items:center;gap:8px;padding:9px 12px;border:1.5px solid #cbd5e1;border-radius:12px;cursor:pointer;font-size:12.5px;font-weight:700;color:#0A2540;">
                                <input type="radio" name="jt_pmode" value="rawbt"> <span>RawBT App <small style="color:#64748b;">(All Android Classic BT 58/80mm Printers)</small></span>
                            </label>
                            <label style="display:flex;align-items:center;gap:8px;padding:9px 12px;border:1.5px solid #cbd5e1;border-radius:12px;cursor:pointer;font-size:12.5px;font-weight:700;color:#0A2540;">
                                <input type="radio" name="jt_pmode" value="browser"> <span>Phone / Browser Print <small style="color:#64748b;">(Standard Print Dialog)</small></span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <div style="font-size:11px;font-weight:900;text-transform:uppercase;color:#0A2540;margin-bottom:6px;">Paper Roll Size</div>
                        <div style="display:flex;gap:8px;">
                            <label style="flex:1;display:flex;align-items:center;justify-content:center;gap:6px;padding:8px;border:1.5px solid #cbd5e1;border-radius:10px;cursor:pointer;font-size:12px;font-weight:800;color:#0A2540;">
                                <input type="radio" name="jt_psize" value="58"> 58mm Pocket
                            </label>
                            <label style="flex:1;display:flex;align-items:center;justify-content:center;gap:6px;padding:8px;border:1.5px solid #cbd5e1;border-radius:10px;cursor:pointer;font-size:12px;font-weight:800;color:#0A2540;">
                                <input type="radio" name="jt_psize" value="80"> 80mm Wide
                            </label>
                        </div>
                    </div>
                    <div id="jt-bt-conn-status" style="font-size:11.5px;font-weight:700;color:#0A2540;background:#F1F5F9;padding:8px 10px;border-radius:10px;"></div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" id="jt-bt-pair-btn" style="flex:1;padding:10px;border-radius:12px;border:0;background:#0A2540;color:#fff;font-size:12px;font-weight:900;cursor:pointer;">Pair / Connect BT</button>
                        <button type="button" id="jt-bt-test-btn" style="flex:1;padding:10px;border-radius:12px;border:0;background:#00A651;color:#fff;font-size:12px;font-weight:900;cursor:pointer;">Test Print</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(wrap);

        wrap.querySelectorAll('input[name="jt_pmode"]').forEach((r) => {
            r.addEventListener('change', () => {
                saveCfg({ mode: r.value });
            });
        });
        wrap.querySelectorAll('input[name="jt_psize"]').forEach((r) => {
            r.addEventListener('change', () => {
                saveCfg({ paperWidth: Number(r.value) });
            });
        });
        document.getElementById('jt-bt-pair-btn').addEventListener('click', async () => {
            saveCfg({ mode: 'bluetooth' });
            const r = wrap.querySelector('input[name="jt_pmode"][value="bluetooth"]');
            if (r) r.checked = true;
            await connectBluetooth();
            updateBadges();
        });
        document.getElementById('jt-bt-test-btn').addEventListener('click', async () => {
            await printReceipt({
                brand_name: 'JALIL TRADERS',
                tagline: 'TEST THERMAL RECEIPT',
                invoice_no: 'TEST-001',
                date: new Date().toLocaleString(),
                customer: 'Walk-in Test',
                payment_type: 'cash',
                total: 500,
                paid: 500,
                due: 0,
                items: [{ name: 'Sample Item 1', qty: 2, unit: 'pcs', unit_price: 250, total: 500 }]
            });
        });
    }

    function openSettingsModal() {
        ensureSettingsModal();
        const cfg = loadCfg();
        const modal = document.getElementById('jt-bt-modal');
        const mRadio = modal.querySelector(`input[name="jt_pmode"][value="${cfg.mode}"]`);
        if (mRadio) mRadio.checked = true;
        const sRadio = modal.querySelector(`input[name="jt_psize"][value="${cfg.paperWidth}"]`);
        if (sRadio) sRadio.checked = true;
        updateBadges();
        modal.style.display = 'flex';
    }

    function closeSettingsModal() {
        const modal = document.getElementById('jt-bt-modal');
        if (modal) modal.style.display = 'none';
    }

    function hiddenIframePrint(url) {
        const old = document.getElementById('jt-hidden-print-frame');
        if (old) old.remove();
        const iframe = document.createElement('iframe');
        iframe.id = 'jt-hidden-print-frame';
        iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none;';
        iframe.setAttribute('aria-hidden', 'true');
        iframe.onload = () => {
            setTimeout(() => {
                try {
                    if (iframe.contentWindow && iframe.contentWindow.__jtAutoPrintHandled) {
                        return;
                    }
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch (_) {
                    window.open(url, '_blank');
                }
            }, 350);
        };
        iframe.src = url;
        document.body.appendChild(iframe);
    }

    async function directPrintUrl(url, payload = null) {
        const cfg = loadCfg();
        if (payload && cfg.mode !== 'browser') {
            return printReceipt(payload, () => hiddenIframePrint(url));
        }
        hiddenIframePrint(url);
        return true;
    }

    window.addEventListener('DOMContentLoaded', updateBadges);

    window.JTThermalPrinter = {
        getConfig: loadCfg,
        saveConfig: saveCfg,
        getMode: () => loadCfg().mode,
        connectBluetooth,
        printReceipt,
        directPrintUrl,
        openSettingsModal,
        closeSettingsModal,
        updateBadges,
        buildEscPosBytes
    };
})();
