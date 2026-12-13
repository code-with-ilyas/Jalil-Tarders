<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Categories Management</h2>
                <p class="text-sm text-slate-500 mt-1">Organize products into clean searchable categories</p>
            </div>
            <a href="{{ route('categories.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                Add Category
            </a>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="liveCategoriesSearch()" x-init="init()">

        @if(!empty($needsMigration))
            <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 px-4 py-3 rounded-xl text-sm font-semibold">
                Categories database table is not migrated yet. Please run <code class="px-1.5 py-0.5 rounded bg-amber-100 font-mono">php artisan migrate</code> to activate saving custom categories.
            </div>
        @endif

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm flex items-start gap-2.5 shadow-sm">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-3 rounded-xl font-semibold text-sm">
                {{ session('error') }}
            </div>
        @endif

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Total Categories</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">{{ $totalCategories }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest mb-1">Active</div>
                <div class="text-2xl font-black text-[#00A651] tabular-nums">{{ $activeCount }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] shadow-sm" style="border-top-color: #123A62;">
                <div class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest mb-1">Categorized Products</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">{{ $categorizedCount }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-[#E11D2E] uppercase tracking-widest mb-1">Inactive</div>
                <div class="text-2xl font-black text-[#E11D2E] tabular-nums">{{ $inactiveCount }}</div>
            </div>
        </div>

        {{-- Live Search & Status Filter --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="p-4 sm:p-5 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="relative flex-1">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#0A2540]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </span>
                    <input type="text"
                           x-model="search"
                           @input.debounce.250ms="fetchResults()"
                           placeholder="Search category by name, slug, or description..."
                           class="w-full pl-10 pr-10 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none text-sm font-semibold bg-slate-50 focus:bg-white text-[#0A2540] transition">
                    <span x-show="loading" style="display: none;" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#E11D2E]">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>
                </div>

                <select x-model="status" @change="fetchResults()"
                        class="px-4 py-2.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none text-sm font-bold bg-slate-50 focus:bg-white text-[#0A2540] cursor-pointer">
                    <option value="all">All Statuses</option>
                    <option value="active">Active Only</option>
                    <option value="inactive">Inactive Only</option>
                </select>
            </div>
        </div>

        {{-- Table Results --}}
        <div id="categories-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200">
            @include('categories.partials.table')
        </div>
    </div>

    <script>
        function liveCategoriesSearch() {
            return {
                search: @json($search ?? ''),
                status: @json($statusFilter ?? 'all'),
                loading: false,

                init() {},

                async fetchResults() {
                    this.loading = true;
                    const params = new URLSearchParams();
                    if (this.search.trim() !== '') params.set('search', this.search.trim());
                    if (this.status && this.status !== 'all') params.set('status', this.status);

                    const baseUrl = @json(route('categories.index'));
                    const ajaxParams = new URLSearchParams(params);
                    ajaxParams.set('ajax', '1');

                    try {
                        const res = await fetch(`${baseUrl}?${ajaxParams.toString()}`, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                        });
                        if (!res.ok) throw new Error('Network error');
                        document.getElementById('categories-results').innerHTML = await res.text();
                        const qs = params.toString();
                        window.history.replaceState({}, '', qs ? `${window.location.pathname}?${qs}` : window.location.pathname);
                    } catch (err) {
                        console.error('Category search error:', err);
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }
    </script>
</x-app-layout>
