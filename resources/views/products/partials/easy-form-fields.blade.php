@php
    $p = $product ?? null;
    $retailSelected = old('unit', $p && $p->retailPrice() > 0 && $p->unit !== $p->wholesale_unit ? $p->unit : ($p && $p->unit_size ? $p->unit : ''));
    if ($p && !$p->unit_size && $p->retailPrice() > 0 && in_array($p->unit, ['pcs', 'liter'], true)) {
        $retailSelected = old('unit', $p->unit);
    }
    $wholesaleSelected = old('wholesale_unit', $p && $p->wholesalePrice() > 0 ? $p->wholesale_unit : '');
    $inputClass = 'w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#0A2540] focus:ring-4 focus:ring-slate-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm';
    $labelClass = 'block text-sm font-bold text-[#0A2540] mb-1.5';
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="{{ $labelClass }}">Product Name *</label>
        <input type="text" name="name" value="{{ old('name', $p->name ?? '') }}" required class="{{ $inputClass }}">
    </div>
    <div>
        <label class="{{ $labelClass }}">SKU / Barcode</label>
        <input type="text" name="sku" value="{{ old('sku', $p->sku ?? '') }}" class="{{ $inputClass }}">
    </div>
    <div class="sm:col-span-2">
        @include('products.partials.category-select', [
            'categories' => $categories,
            'selected'   => old('category', $p->category ?? ''),
        ])
    </div>
    <div>
        <label class="{{ $labelClass }}">Cost Price</label>
        <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $p->cost_price ?? '') }}" class="{{ $inputClass }}">
    </div>
    <div></div>
    @include('products.partials.unit-select', [
        'field'       => 'wholesale_unit',
        'label'       => 'Wholesale Unit',
        'units'       => $wholesaleUnits,
        'selected'    => $wholesaleSelected,
        'placeholder' => 'Select',
    ])
    <div>
        <label class="{{ $labelClass }}">Wholesale Price</label>
        <input type="number" step="0.01" min="0" name="wholesale_price"
               value="{{ old('wholesale_price', $p && $p->wholesalePrice() > 0 ? $p->wholesalePrice() : '') }}"
               class="{{ $inputClass }}">
    </div>
    @include('products.partials.unit-select', [
        'field'       => 'unit',
        'label'       => 'Retail Unit',
        'units'       => $retailUnits,
        'selected'    => $retailSelected,
        'placeholder' => 'Select',
    ])
    <div>
        <label class="{{ $labelClass }}">Retail Price</label>
        <input type="number" step="0.01" min="0" name="retail_price"
               value="{{ old('retail_price', $p && $p->retailPrice() > 0 ? $p->retailPrice() : '') }}"
               class="{{ $inputClass }}">
    </div>
    <div>
        <label class="{{ $labelClass }}">Conversion Factor</label>
        <input type="number" step="0.01" min="0" name="unit_size" value="{{ old('unit_size', $p->unit_size ?? '') }}" class="{{ $inputClass }}">
    </div>
    @if($p)
        <div class="flex items-end pb-3">
            <label class="flex items-center gap-3 cursor-pointer select-none">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $p->is_active) ? 'checked' : '' }}
                       class="w-5 h-5 rounded border-2 border-slate-200 text-[#0A2540] focus:ring-slate-200 focus:ring-2">
                <span class="text-sm font-bold text-[#0A2540]">Active</span>
            </label>
        </div>
    @endif
</div>
