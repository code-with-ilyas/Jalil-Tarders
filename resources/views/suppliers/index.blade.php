<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Suppliers</h2>
                <p class="text-sm text-slate-500 mt-1">Manage all your suppliers</p>
            </div>
            <a href="{{ route('suppliers.create') }}"
               class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                New Supplier
            </a>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="liveSupplierSearch()" x-init="init()">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Total Suppliers</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">{{ $totalSuppliers }}</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Total Payable</div>
                <div class="text-2xl font-black text-[#E11D2E] tabular-nums">Rs. {{ number_format($totalPayable, 0) }}</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="p-4 sm:p-5">
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-[#0A2540]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </span>
                    <input type="text" x-model="search" @input.debounce.300ms="doSearch()" placeholder="Search by name, company, phone, email..." class="w-full pl-12 pr-12 py-3.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">
                    <span x-show="loading" class="absolute right-4 top-1/2 -translate-y-1/2 text-[#E11D2E]" style="display: none;">
                        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    </span>
                    <button x-show="search.length > 0" @click="search = ''; doSearch()" type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#E11D2E] transition" style="display: none;">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>
        </div>

        <div id="supplier-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200">
            @include('suppliers.partials.table', ['suppliers' => $suppliers])
        </div>
    </div>

    <script>
        function liveSupplierSearch() {
            return {
                search: '',
                loading: false,
                timer: null,
                init() {
                    const params = new URLSearchParams(window.location.search);
                    this.search = params.get('search') || '';
                },
                doSearch() {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.performSearch(), 250);
                },
                async performSearch() {
                    this.loading = true;
                    const params = new URLSearchParams();
                    if (this.search) params.set('search', this.search);
                    try {
                        const url = `{{ route('suppliers.index') }}?${params.toString()}&ajax=1`;
                        const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
                        if (!response.ok) throw new Error('Network error');
                        const html = await response.text();
                        document.getElementById('supplier-results').innerHTML = html;
                        const newUrl = params.toString() ? `?${params.toString()}` : window.location.pathname;
                        window.history.replaceState({}, '', newUrl);
                    } catch (error) { console.error('Search failed:', error); }
                    finally { this.loading = false; }
                }
            }
        }
    </script>
</x-app-layout>