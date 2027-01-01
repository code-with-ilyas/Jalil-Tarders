<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Adjust Stock</h2>
                <p class="text-sm text-slate-500 mt-1">Add or remove stock manually</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('stocks.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="stock-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Save Adjustment
                </button>
            </div>
        </div>
    </x-slot>

    @php
        $stockProductsJson = $products->map(fn ($p) => [
            'id'                => $p->id,
            'name'              => $p->name,
            'sku'               => $p->sku ?? '',
            'unit'              => $p->displayUnit(),
            'category'          => $p->category ?? '',
            'total_stock'       => (float) $p->stocks->sum('quantity'),
            'stock_by_location' => $p->stocks->pluck('quantity', 'location_id')->toArray(),
        ])->values();
    @endphp

    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="w-full max-w-2xl mx-auto">
            <div class="bg-white overflow-visible shadow-lg rounded-2xl border border-slate-200">
                <div class="h-1.5 bg-[#0A2540] rounded-t-2xl"></div>

                <div class="p-6 sm:p-8">
                    @if($errors->any())
                        <div class="mb-5 bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-3 rounded-xl text-sm">
                            <ul class="list-disc list-inside font-semibold space-y-0.5">
                                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="stock-form" method="POST" action="{{ route('stocks.store') }}" class="space-y-5"
                          onsubmit="if(!document.getElementById('stock_product_id').value){ alert('Please search and select a product.'); document.getElementById('stock-product-search').focus(); return false; }">
                        @csrf

                        {{-- Location --}}
                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Location *</label>
                            <select name="location_id" id="stock-location-id" required
                                    onchange="window.dispatchEvent(new CustomEvent('stock-loc-changed', { detail: this.value }))"
                                    class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                                <option value="">Select Location</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}" {{ old('location_id') == $location->id ? 'selected' : '' }}>
                                        {{ $location->name }} ({{ ucfirst($location->type) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Searchable Product Selector --}}
                        <div x-data="stockProductPicker()" x-init="init()" @click.outside="open = false" class="relative">
                            <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                                <label for="stock-product-search" class="block text-sm font-bold text-[#0A2540]">Product *</label>
                                <span x-show="selectedProduct" style="display:none;" class="text-xs font-black text-[#00A651]">
                                    ✓ Current Stock: <span x-text="selectedProduct ? (currentStockFor(selectedProduct) + ' ' + selectedProduct.unit) : ''"></span>
                                </span>
                            </div>

                            <input type="hidden" id="stock_product_id" name="product_id" :value="selectedId">

                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#0A2540] pointer-events-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </span>

                                <input type="text"
                                       id="stock-product-search"
                                       x-model="query"
                                       @focus="open = true"
                                       @input="open = true; if(selectedProduct && query !== formatLabel(selectedProduct)) { selectedId = ''; } activeIdx = 0;"
                                       @keydown.arrow-down.prevent="move(1)"
                                       @keydown.arrow-up.prevent="move(-1)"
                                       @keydown.enter.prevent="pickActive()"
                                       @keydown.escape="open = false"
                                       autocomplete="off"
                                       placeholder="Search product by name, SKU, or unit..."
                                       class="w-full pl-10 pr-10 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-semibold text-sm">

                                <button type="button"
                                        x-show="query.length > 0"
                                        style="display:none;"
                                        @click="clearSelection()"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#E11D2E] transition"
                                        title="Clear product">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>

                            {{-- Dropdown Results --}}
                            <div x-show="open"
                                 style="display:none;"
                                 class="absolute left-0 right-0 z-50 mt-1.5 bg-white border-2 border-slate-200 rounded-xl shadow-2xl max-h-64 overflow-y-auto">
                                <template x-if="filtered.length === 0">
                                    <div class="px-4 py-6 text-center text-xs font-bold text-slate-400">
                                        No matching products found
                                    </div>
                                </template>
                                <template x-for="(p, idx) in filtered" :key="p.id">
                                    <button type="button"
                                            @click="select(p)"
                                            :class="idx === activeIdx || String(selectedId) === String(p.id) ? 'bg-red-50 text-[#0A2540]' : 'hover:bg-slate-50 text-gray-800'"
                                            class="w-full text-left px-4 py-2.5 border-b border-slate-100 last:border-0 flex items-center justify-between gap-2 transition">
                                        <div class="min-w-0">
                                            <div class="font-bold text-sm truncate" x-text="p.name"></div>
                                            <div class="text-[11px] text-slate-500 flex items-center gap-2">
                                                <span x-show="p.sku" class="font-mono" x-text="'SKU: ' + p.sku"></span>
                                                <span x-show="p.category" x-text="p.category"></span>
                                            </div>
                                        </div>
                                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-blue-50 text-[#0A2540] border border-slate-200" x-text="'Stock: ' + currentStockFor(p) + ' ' + p.unit"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Action + Quantity --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Action *</label>
                                <select name="type" required
                                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                                    <option value="manual_in" {{ old('type') == 'manual_in' ? 'selected' : '' }}>Stock In (Add)</option>
                                    <option value="manual_out" {{ old('type') == 'manual_out' ? 'selected' : '' }}>Stock Out (Remove)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Quantity *</label>
                                <input type="number" step="0.01" name="quantity" value="{{ old('quantity') }}" required
                                       placeholder="e.g. 100"
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                            </div>
                        </div>

                        {{-- Notes --}}
                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Notes (Optional)</label>
                            <input type="text" name="notes" value="{{ old('notes') }}"
                                   placeholder="e.g. Initial stock / damaged goods"
                                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function stockProductPicker() {
            const products = @json($stockProductsJson);
            const initialId = @json(old('product_id', ''));

            return {
                products,
                locationId: @json(old('location_id', '')),
                selectedId: initialId ? String(initialId) : '',
                query: '',
                open: false,
                activeIdx: 0,

                init() {
                    window.addEventListener('stock-loc-changed', (e) => { this.locationId = String(e.detail || ''); });
                    const sel = document.getElementById('stock-location-id');
                    if (sel && sel.value) this.locationId = String(sel.value);
                    if (this.selectedId) {
                        const found = this.products.find(p => String(p.id) === this.selectedId);
                        if (found) this.query = this.formatLabel(found);
                    }
                },

                currentStockFor(p) {
                    if (!p) return 0;
                    if (this.locationId && p.stock_by_location) {
                        return parseFloat(p.stock_by_location[this.locationId] ?? 0);
                    }
                    return parseFloat(p.total_stock ?? 0);
                },

                formatLabel(p) {
                    return `${p.name} (${p.unit})`;
                },

                get selectedProduct() {
                    if (!this.selectedId) return null;
                    return this.products.find(p => String(p.id) === String(this.selectedId)) || null;
                },

                get filtered() {
                    const q = this.query.trim().toLowerCase();
                    if (!q || (this.selectedProduct && this.query === this.formatLabel(this.selectedProduct))) {
                        return this.products.slice(0, 60);
                    }
                    return this.products.filter(p =>
                        p.name.toLowerCase().includes(q) ||
                        (p.sku || '').toLowerCase().includes(q) ||
                        (p.unit || '').toLowerCase().includes(q) ||
                        (p.category || '').toLowerCase().includes(q)
                    ).slice(0, 60);
                },

                select(p) {
                    this.selectedId = String(p.id);
                    this.query = this.formatLabel(p);
                    this.open = false;
                },

                clearSelection() {
                    this.selectedId = '';
                    this.query = '';
                    this.open = true;
                    this.activeIdx = 0;
                    this.$nextTick(() => document.getElementById('stock-product-search').focus());
                },

                move(step) {
                    if (!this.open) this.open = true;
                    const max = this.filtered.length - 1;
                    if (max < 0) return;
                    this.activeIdx = Math.max(0, Math.min(max, this.activeIdx + step));
                },

                pickActive() {
                    if (this.open && this.filtered[this.activeIdx]) {
                        this.select(this.filtered[this.activeIdx]);
                    }
                }
            };
        }
    </script>
</x-app-layout>
