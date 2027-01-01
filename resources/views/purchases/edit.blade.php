<x-app-layout>
    <style>
        /* Purchase compact final: Stock Assignment style, left 20% dark, right 80% cart, 15 items */
        #sidebar, header.topbar-gold { display: none !important; }
        .lg\:pl-64 { padding-left: 0 !important; }
        .content-white { margin: 0 !important; padding: 0 !important; border-radius: 0 !important; box-shadow: none !important; min-height: 0 !important; background: #DCE6F2 !important; }
        .purchase-page { height: 100dvh; display: flex; flex-direction: column; background: #DCE6F2; padding: 10px; }
        .purchase-form { flex: 1; min-height: 0; display: grid; grid-template-columns: minmax(250px,20%) 1fr; gap: .85rem; }
        .purchase-left { display: flex; flex-direction: column; overflow: hidden; }
        .purchase-left-body { flex: 1; min-height: 0; display: flex; flex-direction: column; overflow: hidden; }
        .purchase-right { min-width: 0; display: flex; flex-direction: column; overflow: hidden; }
        .purchase-cart { flex: 1; min-height: 0; overflow-y: auto; overflow-x: auto; padding: 0 .9rem; }
        .purchase-cart tbody tr:nth-of-type(odd) td { background: #EAF2FB; }
        .purchase-cart tbody tr:nth-of-type(even) td { background: #fff; }
        .purchase-sno { width:1.65rem; height:1.65rem; border-radius:9999px; background:#DCEBFA; border:1px solid #B9D4F2; color:#0A2540; font-weight:800; font-size:12px; display:inline-flex; align-items:center; justify-content:center; }
        .purchase-unit { appearance:none; -webkit-appearance:none; background:#CFF5DE; color:#047857; font-weight:800; font-size:13px; border:0; border-radius:.5rem; padding:.3rem .9rem; text-align:center; cursor:pointer; }
        .purchase-plain { width:6.5rem; background:#fff; border:1.5px solid #94A3B8; border-radius:.55rem; padding:.32rem .4rem; font-weight:700; font-size:14px; text-align:center; color:#0A2540; outline:none; }
        .purchase-qty { display:inline-flex; align-items:center; background:#fff; border:1.5px solid #64748B; border-radius:.55rem; overflow:hidden; }
        .purchase-qty button { width:1.6rem; height:1.8rem; font-weight:900; color:#0A2540; background:#fff; }
        .purchase-qty button.plus { color:#009444; }
        .purchase-qty input { width:3rem; border:0; text-align:center; font-weight:800; font-size:14px; color:#0A2540; outline:none; padding:.22rem 0; background:#fff; }
        .purchase-label { display:block; font-size:12px; font-weight:700; color:#7FB3E0; margin-bottom:.15rem; }
        .purchase-input { width:100%; padding:.42rem .7rem; border-radius:.6rem; border:0; outline:none; background:#fff; font-weight:600; font-size:14px; color:#0A2540; }
        .purchase-input:focus { box-shadow:0 0 0 3px #00A65166; }
        .purchase-plain:focus { border-color:#00A651; background:#fff; }
        @media (max-width: 1023px) { .purchase-form { grid-template-columns: 1fr; } .purchase-page { height: auto; } .purchase-cart, .purchase-left-body { overflow: visible; } }
    </style>

    <div class="purchase-page" x-data="purchaseForm()" x-init="init()">

        @if($errors->any())
            <div class="mb-5 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg">
                <ul class="list-disc list-inside text-sm font-semibold space-y-1">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @if($purchase->payments()->count() > 0)
            <div class="mb-5 bg-blue-50 border-l-4 border-[#0A2540] text-[#0A2540] px-4 py-3 rounded-lg text-sm font-semibold">
                Is purchase par Rs. {{ number_format($purchase->paid_amount, 0) }} payment ho chuki hai — edit karne par payments waisi hi rahengi, due dobara hisaab ho jayega. Total paid amount se kam nahi ho sakta.
            </div>
        @endif

        <form method="POST" action="{{ route('purchases.update', $purchase) }}" class="purchase-form">
            @csrf
            @method('PUT')

            {{-- Left 20%: header --}}
            <div class="purchase-left bg-[#06233D] rounded-2xl shadow-lg overflow-hidden">
                <div class="px-4 pt-4 pb-0"><h2 class="font-black text-[24px] leading-tight text-white">Purchase Edit</h2><span class="inline-block mt-2 px-3 py-0.5 rounded-full bg-[#00B36B] text-white text-[11px] font-black tracking-wide">EDIT</span><p class="text-sm text-slate-300 mt-2">{{ $purchase->purchase_no }} — {{ $purchase->supplier->name ?? '—' }}</p></div>
                <div class="purchase-left-body p-4 pt-2 space-y-2.5">

                    <div>
                        <label class="purchase-label">Supplier</label>
                        <select name="supplier_id" required class="purchase-input">
                            <option value="">— Select Supplier —</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ old('supplier_id', $purchase->supplier_id) == $s->id ? 'selected' : '' }}>{{ $s->name }} @if($s->company_name)({{ $s->company_name }})@endif</option>
                            @endforeach
                        </select>
                        @if($suppliers->isEmpty())
                            <p class="text-xs text-red-600 mt-1">Koi supplier nahi hai — pehle <a href="{{ route('suppliers.create') }}" class="underline font-bold">supplier add karein</a>.</p>
                        @endif
                    </div>

                    <div>
                        <label class="purchase-label">Location</label>
                        {{-- Default Main Warehouse select hai, stock yahi add hoga --}}
                        <input type="hidden" name="location_id" value="{{ $mainLocation->id ?? '' }}">
                        <div class="purchase-input">{{ $mainLocation->name ?? 'Main Warehouse' }}</div>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5">
                        <div>
                            <label class="purchase-label">Purchase Date</label>
                            <input type="date" name="purchase_date" value="{{ old('purchase_date', $purchase->purchase_date->format('Y-m-d')) }}" required class="purchase-input">
                        </div>
                        <div>
                            <label class="purchase-label">Supplier Invoice #</label>
                            <input type="text" name="supplier_invoice_no" value="{{ old('supplier_invoice_no', $purchase->supplier_invoice_no) }}" class="purchase-input">
                        </div>
                    </div>

                    <div>
                        <label class="purchase-label">Notes</label>
                        <textarea name="notes" rows="1" class="purchase-input">{{ old('notes', $purchase->notes) }}</textarea>
                    </div>

                    <div class="mt-auto rounded-xl border border-[#14507E] bg-[#0A2E4D] px-4 py-2 space-y-1"><p class="text-[11px] font-black tracking-widest text-[#22B8F0]">TOTAL</p>
                        <div class="flex justify-between text-sm"><span class="font-semibold text-slate-300">Items</span><span class="font-black text-white" x-text="rows.filter(r => r.product_id).length"></span></div>
                        <div class="flex justify-between text-sm"><span class="font-semibold text-slate-300">Quantity</span><span class="font-black text-white" x-text="totalQtyText()"></span></div>
                        <div class="flex justify-between text-sm"><span class="font-semibold text-slate-300">Price</span><span class="font-black text-white" x-text="'Rs. ' + fmt(grandTotal())"></span></div>
                    </div>
<div class="flex gap-3 mt-2">
                <a href="{{ route('purchases.index') }}" class="flex-1 text-center py-2 rounded-lg text-[#E11D2E] hover:bg-red-50 font-black bg-white transition">Cancel</a>
                <button type="submit" class="flex-1 bg-[#00B36B] hover:bg-[#009444] text-white py-2.5 rounded-lg font-black transition">Update</button>
            </div>
                </div>
            </div>

            {{-- Right 80%: cart --}}
            <div class="purchase-right bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">

                <div class="px-4 pt-4 pb-2.5">
                    <div class="relative">
                        <button type="button" @click="pickerOpen = !pickerOpen" class="w-full flex items-center justify-between text-left px-4 py-2.5 rounded-lg border-[1.5px] border-slate-400 focus:border-[#00A651] outline-none bg-slate-50 font-medium text-slate-500">Product select karein...<span class="text-[#0A2540] font-black">⌄</span></button>
                        <div x-show="pickerOpen" @click.outside="pickerOpen = false" x-cloak class="absolute left-0 right-0 top-full mt-2 z-50 bg-white border-2 border-slate-200 rounded-xl shadow-2xl overflow-hidden">
                            <div class="p-2 border-b border-slate-100"><input type="text" x-model="pickerSearch" placeholder="Search..." class="w-full px-3 py-2.5 rounded-lg border-2 border-slate-200 focus:border-[#00A651] outline-none font-medium"></div>
                            <div class="max-h-72 overflow-y-auto">
                                <template x-for="product in filteredProducts()" :key="product.id">
                                    <button type="button" @click="pickProduct(product)" class="w-full text-left px-4 py-2 hover:bg-emerald-50 font-bold text-sm text-[#0A2540] border-b border-slate-50"><span x-text="product.name"></span><span x-show="product.sku" class="text-slate-400 font-semibold" x-text="' (' + product.sku + ')'"></span></button>
                                </template>
                                <p x-show="filteredProducts().length === 0" class="px-4 py-3 text-slate-400 font-semibold">Koi product nahi mila</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="purchase-cart">
                    <table class="w-full" style="border-collapse:collapse">
                        <thead>
                            <tr class="bg-[#0A2540] text-white shadow-[inset_0_-4px_0_#00B36B]">
                                <th class="px-3 py-2.5 text-left text-[13px] font-bold text-white w-14">S.No</th>
                                <th class="px-3 py-2.5 text-left text-[13px] font-bold text-white">Product</th>
                                <th class="px-3 py-2.5 text-left text-[13px] font-bold text-white w-32">Unit</th>
                                <th class="px-3 py-2.5 text-left text-[13px] font-bold text-white w-24">Qty</th>
                                <th class="px-3 py-2.5 text-left text-[13px] font-bold text-white w-32">Price / Unit</th>
                                <th class="px-3 py-2.5 text-right text-[13px] font-bold text-white w-28">Total</th>
                                <th class="px-3 py-2.5 text-center text-[13px] font-bold text-white w-16">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, index) in rows" :key="row.id">
                                <tr class="group">
                                    <td class="px-3 py-[3px] text-center"><span class="purchase-sno" x-text="index + 1"></span></td>
                                    <td class="px-3 py-[3px]">
                                        <input type="hidden" :name="'items[' + index + '][product_name]'" x-model="row.product_name">
                                        <input type="hidden" :name="'items[' + index + '][product_id]'" x-model="row.product_id">
                                        <span class="font-bold text-sm text-[#0A2540]" x-text="row.product_name || '—'"></span>
                                        <p x-show="!row.product_id && row.product_name" x-text="'Purana naam: ' + row.product_name + ' — product select karein'" class="text-[11px] font-semibold text-amber-600 mt-1"></p>
                                    </td>
                                    <td class="px-3 py-[3px]">
                                        <template x-if="row.has_conversion">
                                            <select :name="'items[' + index + '][unit]'" x-model="row.unit" @change="changeUnit(row)" class="purchase-unit">
                                                <option :value="row.wholesale_unit" x-text="row.wholesale_unit || 'Cotton'"></option>
                                                <option :value="row.retail_unit" x-text="row.retail_unit || 'Pieces'"></option>
                                            </select>
                                        </template>
                                        <template x-if="!row.has_conversion">
                                            <span><input type="hidden" :name="'items[' + index + '][unit]'" x-model="row.unit"><span class="purchase-unit inline-block" x-text="row.unit || 'Cotton'"></span></span>
                                        </template>
                                    </td>
                                    <td class="px-3 py-[3px]">
                                        <span class="purchase-qty"><button type="button" @click="decQty(row)">−</button><input type="number" step="0.01" min="0.01" :name="'items[' + index + '][quantity]'" x-model.number="row.quantity" @input="calcRow(row)" required placeholder="" class="tabular-nums"><button type="button" class="plus" @click="incQty(row)">+</button></span>
                                    </td>                                    <td class="px-3 py-[3px]">
                                        <input type="number" step="0.01" min="0" :name="'items[' + index + '][unit_price]'" x-model.number="row.unit_price" @input="calcRow(row)" required
                                               placeholder=""
                                               class="purchase-plain tabular-nums">
                                    </td>
                                    <td class="px-3 py-[3px] text-right font-black text-sm text-[#0A2540] tabular-nums whitespace-nowrap" x-text="'Rs. ' + fmt(row.total)"></td>
                                    <td class="px-3 py-[3px] text-center">
                                        <button type="button" @click="removeRow(index)" 
                                                class="w-7 h-7 rounded-full bg-red-100 text-red-600 hover:bg-red-200 font-black inline-flex items-center justify-center">×
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="px-4 pb-4 pt-2.5">
                    <div class="bg-[#D9F7E3] border border-emerald-300 rounded-lg px-5 py-3 flex flex-wrap gap-x-8 gap-y-1 items-center justify-between text-[#065F46] font-black">
                        <span>Total Items: <span x-text="rows.filter(r => r.product_id).length"></span></span>
                        <span>Total Qty: <span x-text="totalQtyText()"></span></span>
                        <span>Grand Total: Rs <span class="tabular-nums" x-text="fmt(grandTotal())"></span></span>
                    </div>
                </div>
            </div>

        </form>
    </div>

    @php
        $formattedItems = $purchase->items->map(fn ($i) => [
            'product_id' => $i->product_id ?? \App\Models\Product::findByPurchaseName($i->product_name)?->id,
            'product_name' => $i->product_name,
            'quantity' => (float) $i->quantity,
            'unit' => $i->unit ?? '',
            'unit_price' => (float) $i->unit_price,
        ])->values()->all();
    @endphp

    @php
        $productsJson = $products->map(fn ($pr) => [
            'id' => $pr->id, 'name' => $pr->name, 'sku' => $pr->sku,
            'unit' => $pr->displayUnit(), 'wholesale_unit' => $pr->displayWholesaleUnit(), 'unit_size' => $pr->unitFactor(), 'has_conversion' => $pr->hasConversion(), 'cost_price' => (float) ($pr->cost_price ?? 0),
        ])->values()->all();
    @endphp

    <script>
        function purchaseForm() {
            return {
                rows: [],
                picker: '', pickerOpen: false, pickerSearch: '',
                products: @json($productsJson),
                nextId: 1,
                init() {
                    const oldItems = @json(old('items', []));
                    const existingItems = @json($formattedItems);
                    const sourceItems = (oldItems && oldItems.length > 0) ? oldItems : existingItems;
                    if (sourceItems && sourceItems.length > 0) {
                        sourceItems.forEach(item => {
                            this.rows.push({
                                id: this.nextId++,
                                product_id: item.product_id ? parseInt(item.product_id) : '',
                                product_name: item.product_name || '',
                                quantity: parseFloat(item.quantity) || '',
                                unit: item.unit || '',
                                unit_price: parseFloat(item.unit_price) || '',
                                total: (parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0),
                                wholesale_unit: '', retail_unit: '', unit_size: 1, cost_price: 0, has_conversion: false,
                            });
                            this.enrichRow(this.rows[this.rows.length - 1]);
                        });
                    }
                },
                addRow() {
                    this.rows.push({
                        id: this.nextId++,
                        product_id: '',
                        product_name: '',
                        quantity: '',
                        unit: '',
                        unit_price: '',
                        total: 0,
                        wholesale_unit: '', retail_unit: '', unit_size: 1, cost_price: 0, has_conversion: false,
                    });
                },
                removeRow(index) {
                    this.rows.splice(index, 1);
                },
                enrichRow(row) {
                    const product = this.products.find(p => p.id === parseInt(row.product_id));
                    if (product) {
                        row.wholesale_unit = product.wholesale_unit || product.unit || '';
                        row.retail_unit = product.unit || '';
                        row.unit_size = product.unit_size || 1;
                        row.has_conversion = !!product.has_conversion;
                        row.cost_price = product.cost_price || 0;
                        if (!row.unit) row.unit = row.wholesale_unit;
                    }
                },
                selectProduct(row) {
                    // Same product dobara select ho to nayi row nahi, usi row ki Qty barhegi
                    const dup = this.rows.find(r => r !== row && parseInt(r.product_id) === parseInt(row.product_id) && row.product_id);
                    if (dup) {
                        dup.quantity = Math.round(((parseFloat(dup.quantity) || 0) + (parseFloat(row.quantity) || 0)) * 100) / 100 || dup.quantity;
                        this.calcRow(dup);
                        this.rows = this.rows.filter(r => r !== row);
                        
                        return;
                    }
                    const product = this.products.find(p => p.id === parseInt(row.product_id));
                    if (product) {
                        row.product_name = product.name;
                        this.enrichRow(row);
                        row.unit = row.wholesale_unit;
                        if (product.cost_price > 0) row.unit_price = Math.round(product.cost_price * (product.unit_size || 1) * 100) / 100;
                        this.calcRow(row);
                    } else {
                        row.product_name = '';
                    }
                },
                changeUnit(row) {
                    if (row.cost_price > 0) {
                        const factor = (row.unit === row.wholesale_unit && row.wholesale_unit !== row.retail_unit) ? (row.unit_size || 1) : 1;
                        row.unit_price = Math.round(row.cost_price * factor * 100) / 100;
                    }
                    this.calcRow(row);
                },
                stockText(row) {
                    const qty = parseFloat(row.quantity) || 0;
                    const isWholesale = row.unit === row.wholesale_unit && row.wholesale_unit !== row.retail_unit;
                    const factor = isWholesale ? (row.unit_size || 1) : 1;
                    const base = Math.round(qty * factor * 100) / 100;
                    return this.fmt(qty) + ' ' + (row.unit || '') + (isWholesale ? ' x ' + this.fmt(row.unit_size || 1) : '')
                        + ' = ' + this.fmt(base) + ' ' + (row.retail_unit || '') + ' stock Main Warehouse mein plus hoga'
                        + ' · Price per ' + (row.unit || 'unit') + ' hai.';
                },
                incQty(row) { row.quantity = Math.round(((parseFloat(row.quantity) || 0) + 1) * 100) / 100; this.calcRow(row); },
                decQty(row) { row.quantity = Math.max(0, Math.round(((parseFloat(row.quantity) || 0) - 1) * 100) / 100) || ''; this.calcRow(row); },
                calcRow(row) {
                    row.total = (parseFloat(row.quantity) || 0) * (parseFloat(row.unit_price) || 0);
                },
                totalQty() {
                    return this.rows.reduce((sum, r) => sum + (parseFloat(r.quantity) || 0), 0);
                },
                filteredProducts() {
                    const q = (this.pickerSearch || '').toLowerCase();
                    return this.products.filter(p => !q || p.name.toLowerCase().includes(q) || (p.sku || '').toLowerCase().includes(q));
                },
                pickProduct(product) {
                    this.pickerOpen = false; this.pickerSearch = '';
                    this.picker = product.id; this.addPicked();
                },
                totalQtyText() {
                    const units = [...new Set(this.rows.filter(r => r.product_id && r.unit).map(r => r.unit))];
                    return this.fmt(this.totalQty()) + (units.length === 1 ? ' ' + units[0] : '');
                },
                addPicked() {
                    const id = parseInt(this.picker);
                    this.picker = '';
                    if (!id) return;
                    const dup = this.rows.find(r => parseInt(r.product_id) === id);
                    if (dup) { dup.quantity = (parseFloat(dup.quantity) || 0) + 1; this.calcRow(dup); return; }
                    let row = this.rows.find(r => !r.product_id);
                    if (!row) { this.addRow(); row = this.rows[this.rows.length - 1]; }
                    row.product_id = id;
                    this.selectProduct(row);
                },
                grandTotal() {
                    return this.rows.reduce((sum, r) => sum + (parseFloat(r.total) || 0), 0);
                },
                fmt(n) {
                    return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                }
            }
        }
    </script>
</x-app-layout>