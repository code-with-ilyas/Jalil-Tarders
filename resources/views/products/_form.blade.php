{{-- resources/views/products/_form.blade.php
     Shared by create & edit. Pass $product (optional) --}}
@php
    $p = $product ?? null;
    $input = 'w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 shadow-sm transition focus:border-[#C59B6D] focus:ring-2 focus:ring-[#C59B6D]/30 focus:outline-none';
    $label = 'block text-sm font-semibold text-gray-700 mb-1.5';
    $hint  = 'mt-1 text-xs text-gray-500';
@endphp

<div class="divide-y divide-gray-100">

    {{-- Section: Basic information --}}
    <section class="pb-6">
        <h3 class="text-base font-bold text-gray-900">Basic Information</h3>
        <p class="text-sm text-gray-500 mb-5">Name and identification of the product.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="name" class="{{ $label }}">Product Name <span class="text-red-500">*</span></label>
                <input id="name" type="text" name="name" required
                       value="{{ old('name', $p->name ?? '') }}"
                       placeholder="e.g. Cotton Seed 50kg" class="{{ $input }}">
            </div>
            <div>
                <label for="sku" class="{{ $label }}">SKU / Barcode</label>
                <input id="sku" type="text" name="sku"
                       value="{{ old('sku', $p->sku ?? '') }}"
                       placeholder="e.g. CS-50-001" class="{{ $input }}">
            </div>
            <div class="sm:col-span-2">
                <label for="category" class="{{ $label }}">Category</label>
                <input id="category" type="text" name="category"
                       value="{{ old('category', $p->category ?? '') }}"
                       placeholder="e.g. Raw Material" class="{{ $input }}">
            </div>
        </div>
    </section>

    {{-- Section: Units --}}
    <section class="py-6">
        <h3 class="text-base font-bold text-gray-900">Units & Packaging</h3>
        <p class="text-sm text-gray-500 mb-5">How this product is sold in retail and wholesale.</p>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label for="unit" class="{{ $label }}">Retail Unit <span class="text-red-500">*</span></label>
                <select id="unit" name="unit" required class="{{ $input }}">
                    @foreach(['liter' => 'Liters (L)', 'kg' => 'Kilogram (kg)', 'pcs' => 'Pieces (pcs)'] as $v => $t)
                        <option value="{{ $v }}" @selected(old('unit', $p->unit ?? 'kg') == $v)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="wholesale_unit" class="{{ $label }}">Wholesale Unit <span class="text-red-500">*</span></label>
                <select id="wholesale_unit" name="wholesale_unit" required class="{{ $input }}">
                    @foreach(['cotton_kg' => 'Cotton (KG)', 'cotton_bag' => 'Cotton (Bag)', 'cotton_box' => 'Cotton (Box)'] as $v => $t)
                        <option value="{{ $v }}" @selected(old('wholesale_unit', $p->wholesale_unit ?? 'cotton_bag') == $v)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="unit_size" class="{{ $label }}">Unit Size</label>
                <input id="unit_size" type="number" step="0.01" min="0" name="unit_size"
                       value="{{ old('unit_size', $p->unit_size ?? '') }}"
                       placeholder="e.g. 50" class="{{ $input }}">
                <p class="{{ $hint }}">Quantity per wholesale unit (e.g. 50 kg per bag).</p>
            </div>
        </div>
    </section>

    {{-- Section: Pricing --}}
    <section class="py-6 {{ $p ? '' : 'pb-0' }}">
        <h3 class="text-base font-bold text-gray-900">Pricing</h3>
        <p class="text-sm text-gray-500 mb-5">Selling prices in Pakistani Rupees.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="cost_price" class="{{ $label }}">Cost Price (Khareed Qeemat)</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-semibold text-gray-500">Rs.</span>
                    <input id="cost_price" type="number" step="0.01" min="0" name="cost_price"
                           value="{{ old('cost_price', $p->cost_price ?? '') }}"
                           placeholder="0.00" class="{{ $input }} pl-12 font-semibold tabular-nums">
                </div>
                <p class="{{ $hint }}">Profit report asal cost par nikalne ke liye. Purchase par ye khud latest khareed qeemat se update ho jati hai.</p>
            </div>
            <div>
                <label for="retail_price" class="{{ $label }}">Retail Price <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-semibold text-gray-500">Rs.</span>
                    <input id="retail_price" type="number" step="0.01" min="0" name="retail_price" required
                           value="{{ old('retail_price', $p ? $p->retailPrice() : '') }}"
                           placeholder="0.00" class="{{ $input }} pl-12 font-semibold tabular-nums">
                </div>
            </div>
            <div>
                <label for="wholesale_price" class="{{ $label }}">Wholesale Price <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-semibold text-gray-500">Rs.</span>
                    <input id="wholesale_price" type="number" step="0.01" min="0" name="wholesale_price" required
                           value="{{ old('wholesale_price', $p ? $p->wholesalePrice() : '') }}"
                           placeholder="0.00" class="{{ $input }} pl-12 font-semibold tabular-nums">
                </div>
            </div>
        </div>
    </section>

    {{-- Section: Status (edit only) --}}
    @if($p)
    <section class="pt-6">
        <label for="is_active" class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="is_active" id="is_active" value="1"
                   @checked(old('is_active', $p->is_active))
                   class="mt-0.5 h-4 w-4 rounded border-gray-300 text-[#8B5E34] focus:ring-[#C59B6D]/40">
            <span>
                <span class="block text-sm font-semibold text-gray-700">Active product</span>
                <span class="block text-xs text-gray-500">Inactive products stay in records but should not be sold.</span>
            </span>
        </label>
    </section>
    @endif
</div>