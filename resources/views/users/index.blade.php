<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">
                    Staff &amp; Accounts Assignment
                </h2>
                <p class="text-sm text-slate-500 mt-1">Drivers, Cashiers, Salesmen, Shopkeepers aur custom role accounts assign karein</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @if(auth()->user()->hasRole('Admin') || auth()->user()->can('view roles'))
                    <a href="{{ route('roles.index') }}"
                       class="inline-flex items-center gap-2 bg-[#0A2540] hover:bg-[#123A62] text-white px-4 py-2.5 rounded-xl font-black text-sm transition shadow-md">
                        Manage Roles
                    </a>
                @endif
                <a href="{{ route('users.create') }}"
                   class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Assign New Account
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="liveUsersSearch()" x-init="init()">

        @if(session('success'))
            <div class="flex items-center gap-3 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg shadow-sm">
                <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="font-semibold text-sm">{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="flex items-center gap-3 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg shadow-sm">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="font-semibold text-sm">{{ session('error') }}</span>
            </div>
        @endif

        {{-- LIVE SEARCH Bar --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-4 sm:p-5">
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-[#0A2540]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </span>
                    <input type="text"
                           x-model="search"
                           @input.debounce.300ms="doSearch()"
                           placeholder="Search by name or email... (results update as you type)"
                           class="w-full pl-12 pr-12 py-3.5 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-medium text-sm">

                    <span x-show="loading" class="absolute right-4 top-1/2 -translate-y-1/2 text-[#E11D2E]" style="display: none;">
                        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>

                    <button x-show="search.length > 0"
                            @click="search = ''; doSearch()"
                            type="button"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#E11D2E] transition"
                            style="display: none;">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div x-show="search.length > 0" class="mt-2 text-xs text-gray-500 font-semibold" style="display: none;">
                    <span x-text="resultCount"></span> result(s) found for "<span x-text="search" class="text-[#0A2540] font-bold"></span>"
                </div>

                @if(isset($roles) && $roles->isNotEmpty())
                    <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 mr-1">Filter Role:</span>
                        <button type="button"
                                @click="roleFilter = ''; performSearch()"
                                :class="roleFilter === '' ? 'bg-[#E11D2E] text-white border-[#E11D2E]' : 'bg-slate-50 text-[#0A2540] border-slate-200 hover:bg-red-50'"
                                class="px-3 py-1 rounded-full border text-xs font-bold transition">
                            All
                        </button>
                        @foreach($roles as $rName)
                            <button type="button"
                                    @click="roleFilter = @js($rName); performSearch()"
                                    :class="roleFilter === @js($rName) ? 'bg-[#0A2540] text-white border-[#0A2540]' : 'bg-slate-50 text-[#0A2540] border-slate-200 hover:bg-slate-100'"
                                    class="px-3 py-1 rounded-full border text-xs font-bold transition">
                                {{ $rName }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Table Results Area --}}
        <div id="users-results" :class="loading ? 'opacity-50' : 'opacity-100'" class="transition-opacity duration-200">
            @include('users.partials.table')
        </div>

    </div>

    <script>
        function liveUsersSearch() {
            return {
                search: '{{ request('search', '') }}',
                roleFilter: '{{ $roleFilter ?? '' }}',
                loading: false,
                resultCount: 0,
                timer: null,

                init() { this.updateCount(); },

                doSearch() {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.performSearch(), 250);
                },

                async performSearch() {
                    this.loading = true;

                    const params = new URLSearchParams();
                    if (this.search) params.set('search', this.search);
                    if (this.roleFilter) params.set('role', this.roleFilter);

                    try {
                        const url = `{{ route('users.index') }}?${params.toString()}&ajax=1`;
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        if (!response.ok) throw new Error('Network error');

                        const html = await response.text();
                        document.getElementById('users-results').innerHTML = html;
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
                    const rows = document.querySelectorAll('#users-results tbody tr[data-row]');
                    this.resultCount = rows.length;
                }
            }
        }
    </script>
</x-app-layout>