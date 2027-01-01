<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('purchases.show', $purchase) }}" class="w-9 h-9 flex items-center justify-center rounded-lg bg-white border-2 border-slate-200 hover:bg-gray-50 transition">
                <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">Edit Purchase</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $purchase->purchase_no }} — {{ $purchase->supplier->name ?? '—' }}</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="purchaseForm()" x-init="init()">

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

        <form method="POST" action="{{ route('purchases.update', $purchase) }}" class="space-y-5">
            @csrf
            @method('PUT')

            {{-- Purchase Info --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
                <div class="p-6 space-y-4">

                    <div>
                        <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Supplier *</label>
                        <select name="supplier_id" required class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">
                            <option value="">— Select Supplier —</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ old('supplier_id', $purchase->supplier_id) == $s->id ? 'selected' : '' }}>{{ $s->name }} @if($s->company_name)({{ $s->company_name }})@endif</option>
                            @endforeach
                        </select>
                        @if($suppliers->isEmpty())
                            <p class="text-xs text-red-600 mt-1">Koi supplier nahi hai — pehle <a href="{{ route('suppliers.create') }}" class="underline font-bold">supplier add karein</a>.</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Purchase Date *</label>
                            <input type="date" name="purchase_date" value="{{ old('purchase_date', $purchase->purchase_date->format('Y-m-d')) }}" required class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Supplier Invoice #</label>
                            <input type="text" name="supplier_invoice_no" value="{{ old('supplier_invoice_no', $purchase->supplier_invoice_no) }}" placeholder="Optional" class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0A2540] uppercase mb-1">Notes</label>
                        <textarea name="notes" rows="2" class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white font-medium text-gray-900">{{ old('notes', $purchase->notes) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Items --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">Items</h3>
                    <button type="button" @click="addRow()" class="inline-flex items-center gap-1 bg-[#0A2540] text-white hover:bg-[#123A62] px-3 py-1.5 rounded-lg font-black text-xs transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        Add Item
                    </button>
                </div>

                <p class="px-5 py-2 text-xs font-semibold text-slate-500">Product dropdown se select karein — save karne par stock <span class="font-black text-[#0A2540]">Main Warehouse</span> mein automatic plus ho jayega, manual stock dalne ki zaroorat nahi. Quantity <span class="font-black text-[#0A2540]">Cotton</span> mein likhein — conversion factor hai to stock Pieces/Liters mein convert hoga, factor nahi hai to stock Cotton mein hi plus hoga (masalan 100 Cotton purchase = 100 Cotton stock).</p>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <th class="px-3 py-2.5 text-left text-[10px] font-black uppercase text-white w-10">#</th>
                                <th class="px-3 py-2.5 text-left text-[10px] font-black uppercase text-white">Product *</th>
                                <th class="px-3 py-2.5 text-left text-[10px] font-black uppercase text-white w-24">Qty *</th>
                                <th class="px-3 py-2.5 text-left text-[10px] font-black uppercase text-white w-40">Unit Select</th>
                                <th class="px-3 py-2.5 text-left text-[10px] font-black uppercase text-white w-32">Price / Unit *</th>
                                <th class="px-3 py-2.5 text-right text-[10px] font-black uppercase text-white w-28">Total</th>
                                <th class="px-3 py-2.5 text-center text-[10px] font-black uppercase text-white w-12"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(row, index) in rows" :key="row.id">
                                <tr>
                                    <td class="px-3 py-2 text-center text-xs font-black text-[#0A2540]" x-text="index + 1"></td>
                                    <td class="px-3 py-2">
                                        <input type="hidden" :name="'items[' + index + '][product_name]'" x-model="row.product_name">
                                        <select :name="'items[' + index + '][product_id]'" x-model.number="row.product_id" @change="selectProduct(row)" required
                                                class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white font-medium text-sm">
                                            <option value="">— Product select karein —</option>
                                            @foreach($products as $product)
                                                <option value="{{ $product->id }}">{{ $product->name }}@if($product->sku) ({{ $product->sku }})@endif</option>
                                            @endforeach
                                        </select>
                                        <p x-show="!row.product_id && row.product_name" x-text="'Purana naam: ' + row.product_name + ' — product select karein'" class="text-[11px] font-semibold text-amber-600 mt-1"></p>
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="number" step="0.01" min="0.01" :name="'items[' + index + '][quantity]'" x-model.number="row.quantity" @input="calcRow(row)" required
                                               placeholder=""
                                               class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white font-bold text-sm text-right tabular-nums">
                                    </td>
                                    <td class="px-3 py-2">
                                        <select :name="'items[' + index + '][unit]'" x-model="row.unit" @change="changeUnit(row)"
                                                class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white font-bold text-sm">
                                            <option :value="row.wholesale_unit" x-text="'Wholesale (' + (row.wholesale_unit || 'Cotton') + ')'"></option>
                                            <option :value="row.retail_unit" x-text="'Retail (' + (row.retail_unit || 'pcs') + ')'"></option>
                                        </select>
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="number" step="0.01" min="0" :name="'items[' + index + '][unit_price]'" x-model.number="row.unit_price" @input="calcRow(row)" required
                                               placeholder=""
                                               class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white font-bold text-sm text-right tabular-nums">
                                    </td>
                                    <td class="px-3 py-2 text-right font-black text-sm text-[#0A2540] tabular-nums" x-text="'Rs. ' + fmt(row.total)"></td>
                                    <td class="px-3 py-2 text-center">
                                        <button type="button" @click="removeRow(index)" x-show="rows.length > 1"
                                                class="w-7 h-7 rounded-lg bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition inline-flex items-center justify-center">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </td>
                                </tr>
                                <tr x-show="row.product_id" class="bg-blue-50">
                                    <td colspan="7" class="px-3 py-1.5 text-xs font-bold text-[#0A2540]" x-text="stockText(row)"></td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50 border-t-2 border-slate-200">
                                <td colspan="5" class="px-4 py-3 text-right text-sm font-black text-[#0A2540] uppercase tracking-widest">Grand Total</td>
                                <td class="px-3 py-3 text-right font-black text-lg text-[#00A651] tabular-nums" x-text="'Rs. ' + fmt(grandTotal())"></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="flex-1 bg-[#00A651] hover:bg-[#007A3D] text-white py-4 rounded-xl font-black shadow-lg shadow-green-200 transition">
                    Update Purchase (<span x-text="fmt(grandTotal())"></span>)
                </button>
                <a href="{{ route('purchases.index') }}" class="px-6 py-4 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold bg-white transition">Cancel</a>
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
            'id' => $pr->id, 'name' => $pr->name,
            'unit' => $pr->displayUnit(), 'wholesale_unit' => $pr->displayWholesaleUnit(), 'unit_size' => $pr->unitFactor(), 'cost_price' => (float) ($pr->cost_price ?? 0),
        ])->values()->all();
    @endphp

    <script>
        function purchaseForm() {
            return {
                rows: [],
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
                                wholesale_unit: '', retail_unit: '', unit_size: 1, cost_price: 0,
                            });
                            this.enrichRow(this.rows[this.rows.length - 1]);
                        });
                    } else {
                        this.addRow();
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
                        wholesale_unit: '', retail_unit: '', unit_size: 1, cost_price: 0,
                    });
                },
                removeRow(index) {
                    if (this.rows.length > 1) {
                        this.rows.splice(index, 1);
                    }
                },
                enrichRow(row) {
                    const product = this.products.find(p => p.id === parseInt(row.product_id));
                    if (product) {
                        row.wholesale_unit = product.wholesale_unit || product.unit || '';
                        row.retail_unit = product.unit || '';
                        row.unit_size = product.unit_size || 1;
                        row.cost_price = product.cost_price || 0;
                        if (!row.unit) row.unit = row.wholesale_unit;
                    }
                },
                selectProduct(row) {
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
                calcRow(row) {
                    row.total = (parseFloat(row.quantity) || 0) * (parseFloat(row.unit_price) || 0);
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