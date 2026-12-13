<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">My Stock Assignments</h2>
            <p class="text-sm text-slate-500 mt-1">Stock loaded on your vehicle — return to warehouse when needed</p>
        </div>
    </x-slot>

    <div class="lg:hidden bg-white border-b border-slate-200 px-3.5 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <a href="{{ route('driver.dashboard') }}" class="w-8 h-8 rounded-full bg-slate-100 text-[#0A2540] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="min-w-0">
                <div class="text-base font-black text-[#0A2540] leading-tight truncate">Vehicle Stock</div>
                <div class="text-[11px] font-semibold text-slate-500 truncate">{{ $vehicle->plate_number ?? 'Assigned Vehicle' }}</div>
            </div>
        </div>
        <a href="{{ route('driver.pos') }}" class="px-3 py-1.5 rounded-full bg-[#E11D2E] text-white text-xs font-black shrink-0">+ POS</a>
    </div>

    <div class="py-4 lg:py-8 bg-[#F1F5F9] lg:-m-6 lg:p-6 px-3.5 pb-24 lg:pb-6 rounded-xl" x-data="assignmentsFilter()">
        <div class="max-w-7xl mx-auto lg:px-8">
            @if(session('success'))
                <div class="mb-5 bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-5 bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
            @endif

            {{-- Search & filter bar --}}
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 mb-4 flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <svg class="w-5 h-5 text-[#0A2540] absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text"
                           x-model="search"
                           placeholder="Search by assignment #, warehouse, date..."
                           class="w-full pl-10 pr-4 py-2.5 text-base sm:text-sm border-2 border-slate-200 rounded-xl focus:ring-4 focus:ring-red-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white transition" />
                </div>
                <select x-model="statusFilter"
                        class="px-4 py-2.5 text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:bg-white font-bold text-gray-800 outline-none focus:border-[#E11D2E]">
                    <option value="">All Statuses</option>
                    <option value="completed">Active</option>
                    <option value="partial_returned">Partial</option>
                    <option value="returned">Returned</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="pending">Pending</option>
                </select>
            </div>

            {{-- MOBILE CARD LIST (< 1024px — NO SQUISHED TABLE) --}}
            <div class="lg:hidden space-y-2.5">
                <template x-if="filtered.length === 0">
                    <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm font-bold text-slate-400">
                        <span x-show="all.length === 0">No stock assigned to your vehicle yet.</span>
                        <span x-show="all.length > 0">No assignments match your search.</span>
                    </div>
                </template>

                <template x-for="(a, i) in filtered" :key="'mob-' + a.id">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-black text-[#0A2540] font-mono" x-text="'#' + a.assignment_no"></div>
                                <div class="text-xs font-bold text-slate-500 mt-0.5 truncate" x-text="'From: ' + a.from_name"></div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase"
                                      :class="a.status_badge_class"
                                      x-text="a.status_label"></span>
                                <div class="text-[11px] font-semibold text-slate-400 mt-1" x-text="a.date_display"></div>
                            </div>
                        </div>

                        <div class="p-2.5 rounded-xl bg-[#F1F5F9] flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-600">On Vehicle Now</span>
                            <span class="text-base font-black text-[#0A2540] tabular-nums" x-text="a.on_vehicle_total + ' units'"></span>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <a :href="a.show_url"
                               class="flex-1 text-center py-2 px-3 rounded-xl bg-[#0A2540] text-white font-black text-xs">
                                View Items
                            </a>
                            <template x-if="a.can_return">
                                <div class="flex items-center gap-2 flex-1">
                                    <form :action="a.full_return_url" method="POST"
                                          onsubmit="return confirm('Return ALL stock currently on the vehicle to warehouse?')"
                                          class="flex-1">
                                        @csrf
                                        <button type="submit"
                                                class="w-full py-2 px-3 rounded-xl bg-[#00A651] text-white font-black text-xs">
                                            Full Return
                                        </button>
                                    </form>
                                    <a :href="a.partial_return_url"
                                       class="flex-1 text-center py-2 px-3 rounded-xl bg-[#E11D2E] text-white font-black text-xs">
                                        Partial
                                    </a>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            {{-- DESKTOP TABLE (>= 1024px) --}}
            <div class="hidden lg:block bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <table class="w-full table-fixed">
                    <thead>
                        <tr class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                            <th class="w-10 px-2 py-3 text-left text-[10px] font-black uppercase text-white">#</th>
                            <th class="w-28 px-2 py-3 text-left text-[10px] font-black uppercase text-white">Assignment #</th>
                            <th class="w-auto px-2 py-3 text-left text-[10px] font-black uppercase text-white">From</th>
                            <th class="w-24 px-2 py-3 text-left text-[10px] font-black uppercase text-white hidden md:table-cell">Date</th>
                            <th class="w-20 px-2 py-3 text-center text-[10px] font-black uppercase text-white">On Vehicle</th>
                            <th class="w-20 px-2 py-3 text-center text-[10px] font-black uppercase text-white">Status</th>
                            <th class="w-44 px-2 py-3 text-right text-[10px] font-black uppercase text-white">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="filtered.length === 0">
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center text-gray-400 font-bold">
                                    <span x-show="all.length === 0">No stock assigned to your vehicle yet.</span>
                                    <span x-show="all.length > 0">No assignments match your search.</span>
                                </td>
                            </tr>
                        </template>

                        <template x-for="(a, i) in filtered" :key="a.id">
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-2 py-3 font-bold text-gray-500 text-xs" x-text="i + 1"></td>
                                <td class="px-2 py-3 font-mono font-bold text-[#0A2540] text-xs truncate" x-text="a.assignment_no"></td>
                                <td class="px-2 py-3 text-xs font-bold truncate" x-text="a.from_name"></td>
                                <td class="px-2 py-3 text-xs hidden md:table-cell whitespace-nowrap" x-text="a.date_display"></td>
                                <td class="px-2 py-3 text-center">
                                    <span class="font-black text-[#0A2540] text-xs" x-text="a.on_vehicle_total"></span>
                                </td>
                                <td class="px-2 py-3 text-center">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-black uppercase"
                                          :class="a.status_badge_class"
                                          x-text="a.status_label"></span>
                                </td>
                                <td class="px-2 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1 flex-wrap">
                                        <a :href="a.show_url"
                                           class="inline-flex items-center bg-blue-50 text-[#0A2540] hover:bg-[#123A62] hover:text-white px-2 py-1 rounded-md font-bold text-[10px] transition border border-slate-200 whitespace-nowrap">View</a>

                                        <template x-if="a.can_return">
                                            <div class="inline-flex gap-1 flex-wrap">
                                                <form :action="a.full_return_url" method="POST"
                                                      onsubmit="return confirm('Return ALL stock currently on the vehicle to warehouse?')"
                                                      class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                            class="inline-flex items-center bg-green-50 text-[#00A651] hover:bg-green-600 hover:text-white px-2 py-1 rounded-md font-bold text-[10px] transition whitespace-nowrap">
                                                        Full
                                                    </button>
                                                </form>
                                                <a :href="a.partial_return_url"
                                                   class="inline-flex items-center bg-orange-50 text-orange-600 hover:bg-orange-600 hover:text-white px-2 py-1 rounded-md font-bold text-[10px] transition whitespace-nowrap">
                                                    Partial
                                                </a>
                                            </div>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Results count --}}
            <div class="mt-3 text-xs text-gray-500 text-center">
                Showing <span class="font-bold text-[#0A2540]" x-text="filtered.length"></span> of
                <span class="font-bold text-[#0A2540]" x-text="all.length"></span> assignments on this page
            </div>

            @if($assignments->hasPages())
                <div class="mt-4 bg-white rounded-xl border border-slate-200 px-4 py-3 shadow-sm">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        function assignmentsFilter() {
            return {
                search: '',
                statusFilter: '',
                all: @json($assignmentsJson),
                get filtered() {
                    const s = this.search.trim().toLowerCase();
                    return this.all.filter(a => {
                        if (this.statusFilter && a.status !== this.statusFilter) return false;
                        if (!s) return true;
                        return a.assignment_no.toLowerCase().includes(s)
                            || a.from_name.toLowerCase().includes(s)
                            || a.date_raw.includes(s)
                            || a.date_display.toLowerCase().includes(s);
                    });
                }
            }
        }
    </script>
</x-app-layout>