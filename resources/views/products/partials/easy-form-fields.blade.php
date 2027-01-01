{{-- Product Add/Edit easy portions: Wholesale alag, Retail alag.
     Quantity yahan stock nahi hai — 1 box/bag mein kitne pcs/kg hain, sirf ye hai.
     Asal stock Purchase se ayega. --}}
@php $p = $product ?? null; @endphp

{{-- 1. Product Information --}}
<div class="rounded-2xl border-2 border-slate-200 p-4 sm:p-5 space-y-4">
    <h3 class="font-black text-[#0A2540] text-sm uppercase tracking-widest">1&nbsp;&nbsp;Product Information</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Product Name *</label>
            <input type="text" name="name" value="{{ old('name', $p->name ?? '') }}" required
                   placeholder="e.g. Coca Cola 1.5L"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 placeholder-gray-400 font-medium text-sm">
        </div>
        <div>
            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">SKU / Barcode</label>
            <input type="text" name="sku" value="{{ old('sku', $p->sku ?? '') }}"
                   placeholder="e.g. CC-1.5L-001"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 placeholder-gray-400 font-medium text-sm">
        </div>
    </div>
    @include('products.partials.category-select', [
        'categories' => $categories,
        'selected'   => old('category', $p->category ?? ''),
    ])
</div>

{{-- 2+3. WHOLESALE aur RETAIL cards — side by side (picture jaisa) --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
<div class="rounded-2xl border-2 border-[#0A2540] overflow-hidden">
    <div class="bg-[#0A2540] px-4 sm:px-5 py-3">
        <div class="flex items-center justify-between gap-3">
            <h3 class="font-black text-white text-sm uppercase tracking-widest">2&nbsp;&nbsp;Wholesale</h3>
            <span class="text-[11px] text-slate-300 font-bold">Cotton hisaab</span>
        </div>
    </div>
    <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50">
        @include('products.partials.unit-select', [
            'field'       => 'wholesale_unit',
            'label'       => 'Wholesale Unit *',
            'units'       => $wholesaleUnits,
            'selected'    => old('wholesale_unit', $p->wholesale_unit ?? ''),
            'placeholder' => 'Select wholesale unit',
            'span'        => 'sm:col-span-2',
        ])
        <div>
            <label id="unit-size-label" class="block text-sm font-bold text-[#0A2540] mb-1.5">Conversion Factor (optional)</label>
            <input type="number" step="0.01" min="0" id="unit_size" name="unit_size"
                   value="{{ old('unit_size', $p->unit_size ?? '') }}"
                   placeholder="Khali = no conversion"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-white text-gray-900 font-bold text-sm">
            <p class="text-[11px] text-slate-500 font-semibold mt-1">1 Cotton mein kitne Pieces/Litre hain (biscuit/oil). Khali ya 0 chhoda to koi conversion nahi — cheez Cotton mein hi rahegi.</p>
        </div>
        <div>
            <label id="wholesale-price-label" class="block text-sm font-bold text-[#0A2540] mb-1.5">Wholesale Price / Box (Rs.) *</label>
            <input type="number" step="0.01" min="0" name="wholesale_price"
                   value="{{ old('wholesale_price', $p && $p->wholesalePrice() > 0 ? $p->wholesalePrice() : '') }}" required
                   placeholder="e.g. 1440"
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-white text-gray-900 font-bold text-sm">
        </div>
        <div>
            <label id="cost-price-label" class="block text-sm font-bold text-amber-600 mb-1.5">Cost Price / Piece (Rs.)</label>
            <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $p->cost_price ?? '') }}"
                   placeholder="e.g. 100"
                   class="w-full px-4 py-3 rounded-xl border-2 border-amber-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-200 outline-none transition bg-white text-gray-900 font-bold text-sm">
            <p class="text-[11px] text-slate-500 font-semibold mt-1">Khareed qeemat per piece/kg — purchase par khud latest qeemat se update ho jayegi.</p>
        </div>
    </div>
</div>

{{-- 3. RETAIL portion --}}
<div class="rounded-2xl border-2 border-[#00A651] overflow-hidden">
    <div class="bg-[#00A651] px-4 sm:px-5 py-3">
        <div class="flex items-center justify-between gap-3">
            <h3 class="font-black text-white text-sm uppercase tracking-widest">3&nbsp;&nbsp;Retail</h3>
            <span class="text-[11px] text-green-100 font-bold">Pieces / Litre / Cotton hisaab</span>
        </div>
    </div>
    <div class="p-4 sm:p-5 grid grid-cols-1 gap-4 bg-green-50">
        @include('products.partials.unit-select', [
            'field'       => 'unit',
            'label'       => 'Retail Unit *',
            'units'       => $retailUnits,
            'selected'    => old('unit', $p->unit ?? ''),
            'placeholder' => 'Select retail unit',
        ])
        <div>
            <label id="retail-price-label" class="block text-sm font-bold text-[#00A651] mb-1.5">Retail Price / Piece (Rs.) *</label>
            <input type="number" step="0.01" min="0" name="retail_price"
                   value="{{ old('retail_price', $p && $p->retailPrice() > 0 ? $p->retailPrice() : '') }}" required
                   placeholder="e.g. 150"
                   class="w-full px-4 py-3 rounded-xl border-2 border-green-200 focus:border-[#00A651] focus:ring-4 focus:ring-green-200 outline-none transition bg-white text-gray-900 font-bold text-sm">
        </div>
    </div>
</div>

</div>

{{-- Example / auto hisaab --}}
<div class="rounded-2xl border-2 border-amber-300 bg-amber-50 px-4 sm:px-5 py-4">
    <p class="text-sm font-black text-[#0A2540] mb-1">Example — entry ke baad system khud hisaab karega</p>
    <div id="unit-auto-hisaab" class="text-sm font-bold text-[#0A2540]">
    Factor likha to 1 Cotton = Pieces/Litre convert hoga, khali chhoda to Cotton hi rahega.
    </div>
</div>

@if($p)
    <div class="flex items-center gap-3 pt-1">
        <input type="checkbox" name="is_active" id="is_active" value="1"
               {{ old('is_active', $p->is_active) ? 'checked' : '' }}
               class="w-5 h-5 rounded border-2 border-slate-200 text-[#E11D2E] focus:ring-red-200 focus:ring-2">
        <label for="is_active" class="text-sm font-bold text-[#0A2540] cursor-pointer select-none">Active product</label>
    </div>
@endif

<script>
    (function () {
        function pretty(code) {
            return String(code || '').replace(/_/g, ' ').trim() || 'box';
        }
        function unitValue(name) {
            var el = document.querySelector('#product-form input[name="' + name + '"]');
            return el ? el.value : '';
        }
        function refresh() {
            var wholesale = pretty(unitValue('wholesale_unit'));
            var retail = pretty(unitValue('unit')) || 'pcs';
            var sizeEl = document.getElementById('unit_size');
            var size = parseFloat(sizeEl ? sizeEl.value : 0) || 0;
            var set = function (id, text) { var e = document.getElementById(id); if (e) e.textContent = text; };
            set('unit-size-label', 'Conversion Factor — 1 ' + wholesale + ' = kitne ' + retail + ' (optional)');
            set('wholesale-price-label', 'Wholesale Price / ' + wholesale + ' (Rs.) *');
            set('retail-price-label', 'Retail Price / ' + retail + ' (Rs.) *');
            set('cost-price-label', 'Cost Price / ' + retail + ' (Rs.)');
            var box = document.getElementById('unit-auto-hisaab');
            if (box) {
                if (size > 0) {
                    var fmt = function (n) { return Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 }); };
                    box.textContent = '1 ' + wholesale + ' = ' + fmt(size) + ' ' + retail
                        + ' — Purchase 10 ' + wholesale + ' = stock ' + fmt(10 * size) + ' ' + retail + ' plus hoga'
                        + ' · Wholesale sale 2 ' + wholesale + ' = ' + fmt(2 * size) + ' ' + retail + ' kam'
                        + ' · Retail sale 5 ' + retail + ' = 5 ' + retail + ' kam.';
                } else {
                    box.textContent = 'Conversion factor khali hai — koi conversion nahi hoga, purchase/sale/stock sab ' + wholesale + ' mein hi rahega. Biscuit/oil ke liye factor likhein.';
                }
            }
        }
        document.addEventListener('unit-selected', refresh);
        var sizeEl = document.getElementById('unit_size');
        if (sizeEl) sizeEl.addEventListener('input', refresh);
        // Alpine hidden inputs late set hotay hain — thori dair baad bhi refresh
        refresh();
        setTimeout(refresh, 300);
        setTimeout(refresh, 1000);
    })();
</script>
