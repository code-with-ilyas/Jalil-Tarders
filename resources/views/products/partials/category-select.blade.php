@php
    $categoryItems = collect($categories)->map(fn ($c) => [
        'name'        => (string) ($c->name ?? ''),
        'description' => (string) ($c->description ?? ''),
    ])->filter(fn ($c) => $c['name'] !== '')->unique(fn ($c) => mb_strtolower($c['name']))->values();

    $selectedCategory = (string) ($selected ?? '');
    if ($selectedCategory !== '' && !$categoryItems->contains(fn ($c) => strcasecmp($c['name'], $selectedCategory) === 0)) {
        $categoryItems->prepend([
            'name'        => $selectedCategory,
            'description' => '',
        ]);
    }
@endphp

<div x-data="{
        categories: @js($categoryItems),
        selectedName: @js($selectedCategory),
        query: @js($selectedCategory),
        open: false,
        search: '',
        activeIdx: 0,

        get filtered() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.categories;
            return this.categories.filter(c =>
                c.name.toLowerCase().includes(q) ||
                (c.description || '').toLowerCase().includes(q)
            );
        },

        select(c) {
            this.selectedName = c.name;
            this.query = c.name;
            this.open = false;
        },

        clearSelection() {
            this.selectedName = '';
            this.query = '';
            this.search = '';
            this.open = true;
            this.activeIdx = 0;
            this.$nextTick(() => document.getElementById('category-search-input').focus());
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
     }"
     @click.outside="open = false"
     class="relative">

    <div class="flex items-center justify-between mb-1.5">
        <label for="category-search-input" class="block text-sm font-bold text-[#0A2540]">Category</label>
    </div>

    <input type="hidden" name="category" :value="selectedName">

    <div class="relative">
        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#0A2540] pointer-events-none">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        </span>

        <input type="text"
               id="category-search-input"
               x-model="query"
               readonly
               @click="open = !open; search = ''"
               @keydown.arrow-down.prevent="move(1)"
               @keydown.arrow-up.prevent="move(-1)"
               @keydown.enter.prevent="pickActive()"
               @keydown.escape="open = false"
               autocomplete="off"
               placeholder="Select"
               class="w-full pl-9 pr-9 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 placeholder-gray-400 font-bold text-sm cursor-pointer">

        <button type="button"
                x-show="query.length > 0"
                style="display:none;"
                @click="clearSelection()"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#E11D2E] transition"
                title="Clear category">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <div x-show="open"
         style="display:none;"
         class="absolute left-0 right-0 z-50 mt-1.5 bg-white border-2 border-slate-200 rounded-xl shadow-2xl max-h-56 overflow-y-auto">
        <div class="p-2 border-b border-slate-100 sticky top-0 bg-white">
            <input type="text" x-model="search" @input="activeIdx = 0" placeholder="Search..." autocomplete="off"
                   class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 font-bold text-sm outline-none focus:border-[#E11D2E]">
        </div>
        <template x-if="filtered.length === 0">
            <div class="px-4 py-4 text-center text-xs font-semibold text-slate-500">
                No category found
            </div>
        </template>
        <template x-for="(c, idx) in filtered" :key="c.name">
            <button type="button"
                    @click="select(c)"
                    :class="idx === activeIdx || selectedName === c.name ? 'bg-red-50 text-[#0A2540]' : 'hover:bg-slate-50 text-gray-800'"
                    class="w-full text-left px-3.5 py-2.5 border-b border-slate-100 last:border-0 flex items-center justify-between gap-2 transition">
                <div class="min-w-0">
                    <div class="font-bold text-sm truncate" x-text="c.name"></div>
                    <div x-show="c.description" class="text-[11px] text-slate-500 truncate" x-text="c.description"></div>
                </div>
                <span x-show="selectedName === c.name" class="text-[10px] font-black text-[#00A651]">✓</span>
            </button>
        </template>
    </div>
</div>
