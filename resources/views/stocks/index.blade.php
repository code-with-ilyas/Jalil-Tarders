<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Stock Management</h2>
                <p class="text-sm text-slate-500 mt-1">Location-wise stock overview</p>
            </div>
            <a href="{{ route('stocks.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                Adjust Stock
            </a>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="liveStockSearch()" x-init="init()">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-start gap-2.5 shadow-sm">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Summary Cards (Dashboard Hero Palette) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-[#0A2540] rounded-2xl p-5 text-white shadow-xl shadow-slate-300 text-center">
                <div class="text-[11px] font-bold text-blue-200 uppercase tracking-widest mb-1">Total Units</div>
                <div class="text-2xl sm:text-3xl font-black text-white tabular-nums">{{ number_format($totalUnits, 2) }}</div>
                <div class="text-xs font-semibold text-blue-200 mt-1">Across {{ $totalLocations }} locations</div>
            </div>
            <div class="bg-[#00A651] rounded-2xl p-5 text-white shadow-xl shadow-green-200 text-center">
                <div class="text-[11px] font-bold text-green-100 uppercase tracking-widest mb-1">Stock Value</div>
                <div class="text-2xl sm:text-3xl font-black text-white tabular-nums">PKR {{ number_format($totalValue, 0) }}</div>
                <div class="text-xs font-semibold text-green-100 mt-1">Approx. retail value</div>
            </div>
            <div class="bg-[#E11D2E] rounded-2xl p-5 text-white shadow-xl shadow-red-200 text-center">
                <div class="text-[11px] font-bold text-red-100 uppercase tracking-widest mb-1">Total Locations</div>
                <div class="text-2xl sm:text-3xl font-black text-white tabular-nums">{{ $groupedStocks->total() }}</div>
                <div class="text-xs font-semibold text-red-100 mt-1">Active locations</div>
            </div>
        </div>

        {{-- LIVE SEARCH Bar --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1.5 bg-[#0A2540]"></div>

            <div class="p-4 sm:p-5">
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </span>
                    <input type="text"
                           x-model="search"
                           @input.debounce.300ms="doSearch()"
                           placeholder="Search products by name or SKU... (results update as you type)"
                           class="w-full pl-12 pr-12 py-3.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 placeholder-gray-400 font-medium text-sm">

                    <span x-show="loading" class="absolute right-4 top-1/2 -translate-y-1/2 text-[#E11D2E]" style="display: none;">
                        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>

                    <button x-show="search.length > 0"
                            @click="search = ''; doSearch()"
                            type="button"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-600 transition"
                            style="display: none;">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3">
                    <div>
                        <select x-model="locationId" @change="doSearch()"
                                class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-semibold text-sm">
                            <option value="">All Locations</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="relative">
                        <button type="button" @click.stop="toggleProductPicker($event)"
                                class="w-full flex items-center justify-between gap-2 text-left px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white text-gray-900 font-semibold text-sm">
                            <span class="truncate" x-text="productLabel()"></span><span class="font-black text-[#0A2540]">⌄</span>
                        </button>
                        <div x-show="productOpen" @click.stop class="bg-white border border-slate-200 rounded-xl shadow-2xl" :style="productPanelStyle" style="display:none;position:fixed;z-index:9999">
                            <div class="p-2 border-b border-slate-100"><input type="text" x-model="productSearch" x-ref="productSearchInput" placeholder="Search..." class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#00A651] outline-none text-sm font-medium"></div>
                            <div class="max-h-56 overflow-y-auto py-1">
                                <button type="button" @click="selectProduct('')" class="w-full text-left px-3 py-2 text-sm font-semibold hover:bg-slate-50">All Products</button>
                                <template x-for="p in filteredProducts()" :key="p.id">
                                    <button type="button" @click="selectProduct(p.id)" class="w-full text-left px-3 py-2 text-sm font-medium hover:bg-slate-50" x-text="p.name + (p.sku ? ' (' + p.sku + ')' : '')"></button>
                                </template>
                                <p x-show="filteredProducts().length === 0" class="px-3 py-2 text-sm text-slate-400 font-medium">Product nahi mila</p>
                            </div>
                        </div>
                    </div>
                    <div>
                        <select x-model="showZero" @change="doSearch()"
                                class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-semibold text-sm">
                            <option value="0">Hide Zero Stock</option>
                            <option value="1">Show Zero Stock</option>
                        </select>
                    </div>
                </div>

                <div x-show="search.length > 0" class="mt-2 text-xs text-slate-500 font-semibold" style="display: none;">
                    <span x-text="resultCount"></span> result(s) for "<span x-text="search" class="text-[#E11D2E] font-bold"></span>"
                </div>
            </div>
        </div>

        {{-- RESULTS AREA --}}
        <div id="stock-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200 space-y-3">
            @include('stocks.partials.grouped-list', ['groupedStocks' => $groupedStocks])
        </div>

    </div>

    <script>
        function liveStockSearch() {
            return {
                search: '',
                locationId: '',
                productId: '',
                showZero: '0',
                loading: false,
                resultCount: 0,
                productOpen: false,
                productSearch: '',
                productPanelStyle: '',
                products: @json($products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'sku' => $p->sku])->values()),
                timer: null,

                init() {
                    const params = new URLSearchParams(window.location.search);
                    this.search = params.get('search') || '';
                    this.locationId = params.get('location_id') || '';
                    this.productId = params.get('product_id') || '';
                    this.showZero = params.get('show_zero') || '0';
                    this.updateCount();
                },

                productLabel() { const p = this.products.find(x => String(x.id) === String(this.productId)); return p ? p.name + (p.sku ? ' (' + p.sku + ')' : '') : 'All Products'; },
                filteredProducts() { const q = (this.productSearch || '').toLowerCase(); return this.products.filter(p => !q || (p.name + ' ' + (p.sku || '')).toLowerCase().includes(q)); },
                toggleProductPicker(e) { const r = e.currentTarget.getBoundingClientRect(); this.productPanelStyle = `left:${r.left}px;top:${r.bottom + 4}px;width:${Math.max(r.width, 280)}px`; this.productOpen = !this.productOpen; this.productSearch = ''; if (this.productOpen) this.$nextTick(() => this.$refs.productSearchInput.focus()); },
                selectProduct(id) { this.productId = id ? String(id) : ''; this.productOpen = false; this.doSearch(); },
                doSearch() {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.performSearch(), 250);
                },

                async performSearch() {
                    this.loading = true;
                    const params = new URLSearchParams();
                    if (this.search) params.set('search', this.search);
                    if (this.locationId) params.set('location_id', this.locationId);
                    if (this.productId) params.set('product_id', this.productId);
                    if (this.showZero) params.set('show_zero', this.showZero);

                    try {
                        const url = `{{ route('stocks.index') }}?${params.toString()}&ajax=1`;
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        if (!response.ok) throw new Error('Network error');

                        const html = await response.text();
                        document.getElementById('stock-results').innerHTML = html;
                        this.updateCount();

                        const newUrl = params.toString() ? `?${params.toString()}` : window.location.pathname;
                        window.history.replaceState({}, '', newUrl);

                    } catch (error) {
                        console.error('Search failed:', error);
                    } finally {
                        this.loading = false;
                    }
                },

                updateCount() {
                    const rows = document.querySelectorAll('#stock-results tbody tr');
                    this.resultCount = rows.length;
                }
            }
        }
    </script>
</x-app-layout>
