<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-black text-xl leading-tight text-[#0A2540] tracking-tight">Stock Management</h2>
                <p class="text-xs text-slate-500">Location-wise stock overview</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                {{-- Sidebar nahi hai is page par, wapas janay ke liye Dashboard link --}}
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center gap-2 bg-white hover:bg-slate-50 text-[#0A2540] border border-slate-200 px-5 py-2.5 rounded-xl font-black text-sm transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                    Dashboard
                </a>
                <a href="{{ route('stocks.create') }}"
                   class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    Adjust Stock
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-2 bg-[#F1F5F9] -m-4 sm:-m-6 p-3 sm:p-3 rounded-xl" x-data="liveStockSearch()" x-init="init()">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-3 py-2 rounded-xl font-semibold text-sm flex items-start gap-2.5 shadow-sm">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Compact B: summary + search ek hi strip mein --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm px-3 py-2 flex flex-col lg:flex-row lg:items-center gap-2 lg:gap-6">
            <div class="flex items-center gap-6 shrink-0 text-[13px]">
                <span class="font-black text-[#0A2540] tabular-nums">Total Units {{ rtrim(rtrim(number_format($totalUnits, 2), '0'), '.') }}</span>
                <span class="font-black text-[#00A651] tabular-nums">Stock Value PKR {{ number_format($totalValue, 0) }}</span>
                <span class="font-black text-[#E11D2E] tabular-nums">Locations {{ $groupedStocks->total() }}</span>
            </div>
            <div class="relative flex-1 min-w-0">
                <input type="text"
                       x-model="search"
                       @input.debounce.300ms="doSearch()"
                       placeholder="Search name / SKU..."
                       class="w-full pl-3 pr-9 py-1.5 rounded-lg border border-slate-200 focus:border-[#00A651] focus:ring-2 focus:ring-green-100 outline-none transition bg-slate-50 focus:bg-white text-gray-900 placeholder-gray-400 font-medium text-[13px]">
                <span x-show="loading" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#E11D2E]" style="display: none;">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </span>
                <button x-show="search.length > 0 && !loading"
                        @click="search = ''; doSearch()"
                        type="button"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-600 transition"
                        style="display: none;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Filters ek line mein --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <div>
                <select x-model="locationId" @change="doSearch()"
                        class="w-full px-3 py-1.5 rounded-lg border border-slate-200 focus:border-[#00A651] focus:ring-2 focus:ring-green-100 outline-none bg-white text-gray-900 font-bold text-[13px]">
                    <option value="">All Locations</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->type }})</option>
                    @endforeach
                </select>
            </div>
            <div class="relative">
                <button type="button" @click.stop="toggleProductPicker($event)"
                        class="w-full flex items-center justify-between gap-2 text-left px-3 py-1.5 rounded-lg border border-slate-200 focus:border-[#00A651] outline-none bg-white text-gray-900 font-bold text-[13px]">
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
                        class="w-full px-3 py-1.5 rounded-lg border border-slate-200 focus:border-[#00A651] focus:ring-2 focus:ring-green-100 outline-none bg-white text-gray-900 font-bold text-[13px]">
                    <option value="0">Hide Zero Stock</option>
                    <option value="1">Show Zero Stock</option>
                </select>
            </div>
        </div>

        <div x-show="search.length > 0" class="text-xs text-slate-500 font-semibold" style="display: none;">
            <span x-text="resultCount"></span> result(s) for "<span x-text="search" class="text-[#E11D2E] font-bold"></span>"
        </div>

        {{-- RESULTS AREA --}}
        <div id="stock-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200 space-y-2">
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
