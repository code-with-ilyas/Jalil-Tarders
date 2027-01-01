<x-app-layout>
    <style>
        /* Compact page: sidebar + upar wala Admin Panel topbar nahi, poora page cart ke liye */
        #sidebar, header.topbar-gold { display: none !important; }
        .lg\:pl-64 { padding-left: 0 !important; }
        html, body { overflow: hidden !important; height: 100dvh; }
        .sa-page { height: 100dvh; display: flex; flex-direction: column; }
        #assign-form { flex: 1; min-height: 0; display: flex; gap: .6rem; }
        .sa-left { width: 20%; min-width: 210px; display: flex; flex-direction: column; gap: .5rem; }
        .sa-right { width: 80%; flex: 1; min-width: 0; display: flex; flex-direction: column; }
        #items-container { flex: 1; min-height: 0; overflow-y: auto; display: flex; flex-direction: column; gap: 2px; }
        .sa-card { display:flex; align-items:center; gap:.45rem; background:#fff; border:1px solid #e2e8f0; border-radius:.55rem; padding:.18rem .5rem; min-height:2.05rem; }
        .sa-head { display:flex; align-items:center; gap:.45rem; background:#0A2540; color:#fff; border-radius:.55rem; padding:.3rem .5rem; font-size:11px; font-weight:900; text-transform:uppercase; letter-spacing:.04em; }
        .sa-sno { width:1.55rem; height:1.55rem; flex:none; border-radius:9999px; background:#E11D2E; color:#fff; font-weight:900; font-size:12px; display:flex; align-items:center; justify-content:center; }
        .sa-pm { width:1.55rem; height:1.55rem; border-radius:.45rem; font-weight:900; background:#0A2540; color:#fff; line-height:1; }
        .sa-result { display:flex; justify-content:space-between; width:100%; text-align:left; padding:.35rem .7rem; font-size:.8rem; font-weight:700; color:#0A2540; }
        .sa-result:hover { background:#fff1f2; }
        #qty-popup { position:fixed; inset:0; z-index:90; display:none; align-items:center; justify-content:center; background:rgba(10,37,64,.55); padding:1rem; }
        #qty-popup.open { display:flex; }
        .qty-num { padding:.8rem 0; border-radius:.8rem; background:#f1f5f9; font-weight:900; color:#0A2540; }
        .qty-num:hover { background:#E11D2E; color:#fff; }
        @media (max-width: 1023px) { #assign-form { flex-direction: column; } .sa-left, .sa-right { width: 100%; } }
    </style>

    <div class="sa-page bg-[#F1F5F9] -m-4 sm:-m-6 p-2">
        @if($errors->any())
            <div class="mb-3 bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-2 rounded-xl text-sm font-semibold">
                @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('stock-assignments.store') }}" id="assign-form">
            @csrf
            {{-- Left 20%: header fields + totals + Cancel/Save --}}
            <div class="sa-left bg-white rounded-2xl border border-slate-200 shadow-sm p-3">
                <h2 class="font-black text-lg text-[#0A2540] leading-tight">Stock Assignment</h2>
                <div>
                    <label class="block text-[11px] font-black text-slate-500">Main Warehouse</label>
                    <input type="hidden" name="from_location_id" id="from_location_id" value="{{ $mainLocation?->id }}">
                    <div class="px-2.5 py-1.5 rounded-lg bg-slate-100 font-bold text-sm text-[#0A2540] truncate">{{ $mainLocation?->name ?? 'Main Warehouse nahi mila' }}</div>
                </div>
                <div>
                    <label class="block text-[11px] font-black text-slate-500">Vehicle *</label>
                    <select name="vehicle_id" id="vehicle_id" required class="w-full px-2.5 py-1.5 rounded-lg border-2 border-slate-200 font-bold text-sm outline-none focus:border-[#E11D2E]">
                        <option value="">Select Vehicle...</option>
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}" {{ old('vehicle_id') == $v->id ? 'selected' : '' }}>{{ $v->plate_number }}@if($v->location) — {{ $v->location->name }}@else ⚠️@endif</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-black text-slate-500">Date *</label>
                    <input type="date" name="assignment_date" value="{{ old('assignment_date', date('Y-m-d')) }}" required class="w-full px-2.5 py-1.5 rounded-lg border-2 border-slate-200 font-bold text-sm outline-none focus:border-[#E11D2E]">
                </div>
                <div>
                    <label class="block text-[11px] font-black text-slate-500">Notes</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Notes..." class="w-full px-2.5 py-1.5 rounded-lg border-2 border-slate-200 font-semibold text-sm outline-none focus:border-[#E11D2E]">
                </div>
                <div class="mt-auto bg-[#0A2540] text-white rounded-xl px-3 py-2.5 font-black text-sm space-y-1">
                    <div class="flex justify-between"><span>Total Items</span><span id="total-items">0</span></div>
                    <div class="flex justify-between"><span>Total Qty</span><span id="total-qty">0</span></div>
                    <div class="flex justify-between border-t border-white/20 pt-1"><span>Total Price</span><span id="total-price">Rs 0</span></div>
                </div>
                <p class="text-xs text-red-600 font-bold hidden" id="stock-warning">⚠️ Kuch quantity warehouse stock se zyada hai.</p>
                <div class="flex gap-2">
                    <a href="{{ route('stock-assignments.index') }}" class="flex-1 text-center px-3 py-2 rounded-xl border-2 border-slate-200 text-[#0A2540] font-bold text-sm">Cancel</a>
                    <button type="submit" class="flex-1 bg-[#00A651] hover:bg-[#007A3D] text-white px-3 py-2 rounded-xl font-black text-sm shadow">Save</button>
                </div>
            </div>

            {{-- Right 80%: compact cart, maximum 15 items ek saath --}}
            <div class="sa-right">
            {{-- Products assign: cart style, Add button nahi, ek add ke baad dusra auto --}}
            <div class="relative">
                <input type="text" id="product-select" readonly autocomplete="off" placeholder="Product select karein ▾"
                       class="w-full px-3 py-2 rounded-xl border-2 border-slate-300 bg-white font-bold text-[#0A2540] outline-none focus:border-[#E11D2E] cursor-pointer">
                <div id="search-results" class="absolute left-0 right-0 top-full mt-1 bg-white rounded-xl border border-slate-200 shadow-xl z-40 hidden">
                    <div class="p-2 border-b border-slate-100">
                        <input type="text" id="product-search" autocomplete="off" placeholder="Search — name ya SKU..."
                               class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 font-bold text-sm outline-none focus:border-[#E11D2E]">
                    </div>
                    <div id="search-list" class="max-h-72 overflow-y-auto"></div>
                </div>
            </div>
            <div class="sa-head mt-1.5">
                <span class="w-[1.55rem] flex-none text-center">S.No</span>
                <span class="flex-1 min-w-0">Product</span>
                <span class="w-28 text-center">Unit</span>
                <span class="w-[7.5rem] text-center">Qty</span>
                <span class="w-24 text-right">Price</span>
                <span class="w-24 text-right">Total</span>
                <span class="w-6 text-center"></span>
            </div>
            <div id="items-container" class="mt-1"></div>
            </div>
        </form>
    </div>

    {{-- POS wala quantity popup calculator 1-10 --}}
    <div id="qty-popup" onclick="if(event.target===this) closeQtyPopup()">
        <div class="bg-white rounded-3xl p-5 w-full max-w-sm shadow-2xl">
            <h3 class="font-black text-lg text-[#0A2540] text-center">Quantity kitni hai?</h3>
            <div id="qty-product-name" class="text-center font-bold text-sm text-slate-600 mt-1"></div>
            <div class="grid grid-cols-5 gap-2 mt-4">
                @for($i = 1; $i <= 10; $i++)
                    <button type="button" class="qty-num" onclick="confirmQty({{ $i }})">{{ $i }}</button>
                @endfor
            </div>
            <div class="flex gap-2 mt-4">
                <input type="number" id="qty-input" min="0.01" step="any" value="1" class="flex-1 px-3 py-2 rounded-xl border-2 border-slate-200 font-black text-center outline-none focus:border-[#E11D2E]"
                       onkeydown="if(event.key==='Enter'){event.preventDefault();confirmQty();}">
                <button type="button" onclick="confirmQty()" class="bg-[#00A651] text-white px-5 rounded-xl font-black">Add</button>
            </div>
            <button type="button" onclick="closeQtyPopup()" class="w-full mt-3 py-2 rounded-xl bg-slate-100 font-bold text-slate-600">Cancel</button>
        </div>
    </div>

    <script>
        const productsData = @json($productsData);
        const fromLoc = document.getElementById('from_location_id').value;
        const cart = new Map(); // product_id -> {product, qty, unit_type}
        let pendingProduct = null;
        const searchEl = document.getElementById('product-search');
        const selectEl = document.getElementById('product-select');
        const resultsEl = document.getElementById('search-results');
        const listEl = document.getElementById('search-list');
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const stockOf = p => fromLoc ? (p.stock_by_location[fromLoc] || 0) : 0;

        function renderProductList() {
            const q = searchEl.value.trim().toLowerCase();
            const hits = productsData.filter(p => !q || (p.name||'').toLowerCase().includes(q) || (p.sku||'').toLowerCase().includes(q));
            listEl.innerHTML = hits.length
                ? hits.map(p => `<button type="button" class="sa-result" onclick="pickProduct(${p.id})"><span>${esc(p.name)}</span><span class="text-slate-400">Warehouse: ${stockOf(p)} ${esc(p.unit)}</span></button>`).join('')
                : '<div class="sa-result">Koi product nahi mila</div>';
        }
        selectEl.addEventListener('click', () => { resultsEl.classList.toggle('hidden'); if (!resultsEl.classList.contains('hidden')) { renderProductList(); searchEl.focus(); } });
        searchEl.addEventListener('input', renderProductList);
        document.addEventListener('click', e => { if (!resultsEl.contains(e.target) && e.target !== selectEl) resultsEl.classList.add('hidden'); });

        function pickProduct(id) {
            pendingProduct = productsData.find(p => p.id == id);
            resultsEl.classList.add('hidden');
            document.getElementById('qty-product-name').textContent = pendingProduct.name + ' (Warehouse: ' + stockOf(pendingProduct) + ' ' + pendingProduct.unit + ')';
            document.getElementById('qty-input').value = 1;
            document.getElementById('qty-popup').classList.add('open');
        }
        function closeQtyPopup() { document.getElementById('qty-popup').classList.remove('open'); pendingProduct = null; selectEl.focus(); }
        function confirmQty(qty) {
            qty = parseFloat(qty ?? document.getElementById('qty-input').value);
            if (!pendingProduct || !(qty > 0)) return;
            const ex = cart.get(pendingProduct.id);
            if (ex) ex.qty += qty; else cart.set(pendingProduct.id, { product: pendingProduct, qty, unit_type: pendingProduct.default_unit_type || 'wholesale' });
            closeQtyPopup();
            searchEl.value = '';
            renderCart();
            selectEl.focus(); // dusra product auto
        }
        function changeQty(id, delta) {
            const it = cart.get(id); if (!it) return;
            it.qty = Math.round((it.qty + delta) * 100) / 100;
            if (it.qty <= 0) cart.delete(id);
            renderCart();
        }
        function setUnit(id, val) { const it = cart.get(id); if (it) { it.unit_type = val; renderCart(); } }
        function removeItem(id) { cart.delete(id); renderCart(); }

        function renderCart() {
            const box = document.getElementById('items-container');
            let i = 0, totalQty = 0, totalPrice = 0, exceeds = false;
            box.innerHTML = [...cart.values()].map(it => {
                const p = it.product, stock = stockOf(p), factor = parseFloat(p.unit_size) || 1;
                const base = it.unit_type === 'wholesale' ? it.qty * factor : it.qty;
                if (base > stock) exceeds = true;
                totalQty += it.qty;
                const price = it.unit_type === 'wholesale' ? (parseFloat(p.wholesale_price) || 0) : (parseFloat(p.retail_price) || 0);
                const lineTotal = price * it.qty;
                totalPrice += lineTotal;
                const idx = i++;
                return `<div class="sa-card">
                    <span class="sa-sno">${idx + 1}</span>
                    <div class="flex-1 min-w-0">
                        <div class="font-black text-[13px] leading-tight text-[#0A2540] truncate">${esc(p.name)} <span class="text-[11px] text-slate-400 font-bold">Stock: ${stock} ${esc(p.unit)} · Baqi: ${Math.max(0, stock - base)} ${esc(p.unit)}</span></div>
                    </div>
                    ${p.has_conversion ? `<select onchange="setUnit(${p.id}, this.value)" class="w-28 px-1.5 py-1 rounded-lg border border-slate-200 text-xs font-bold">
                        <option value="wholesale" ${it.unit_type==='wholesale'?'selected':''}>${esc(p.wholesale_unit || 'Cotton')}</option>
                        <option value="retail" ${it.unit_type==='retail'?'selected':''}>${esc(p.unit)}</option>
                    </select>` : `<span class="w-28 text-center px-2 py-1 rounded-lg bg-slate-100 text-xs font-black text-[#0A2540]">${esc(it.unit_type==='wholesale' ? (p.wholesale_unit || 'Cotton') : p.unit)}</span>`}
                    <button type="button" class="sa-pm" onclick="changeQty(${p.id}, -1)">−</button>
                    <span class="font-black w-9 text-center text-sm">${it.qty}</span>
                    <span class="text-xs font-bold text-slate-500 w-24 text-right">Rs ${price.toLocaleString()}</span>
                    <span class="font-black text-sm text-[#0A2540] w-24 text-right">Rs ${lineTotal.toLocaleString()}</span>
                    <button type="button" class="sa-pm" onclick="changeQty(${p.id}, 1)">+</button>
                    <button type="button" onclick="removeItem(${p.id})" class="text-red-500 font-black px-1" title="Remove">🗑</button>
                    <input type="hidden" name="items[${idx}][product_id]" value="${p.id}">
                    <input type="hidden" name="items[${idx}][quantity]" value="${it.qty}">
                    <input type="hidden" name="items[${idx}][unit_type]" value="${it.unit_type}">
                </div>`;
            }).join('') || '<div class="text-center text-slate-400 font-bold text-sm py-4">Product select karke add karein</div>';
            document.getElementById('total-items').textContent = cart.size;
            document.getElementById('total-qty').textContent = totalQty;
            document.getElementById('total-price').textContent = 'Rs ' + totalPrice.toLocaleString();
            document.getElementById('stock-warning').classList.toggle('hidden', !exceeds);
        }
        renderCart();
        selectEl.focus();
    </script>
</x-app-layout>
