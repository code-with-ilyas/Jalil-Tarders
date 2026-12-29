@php
    $unitItems = collect($units)->map(fn ($u) => [
        'code'       => (string) ($u->code ?? ''),
        'name'       => (string) ($u->name ?? ''),
        'applies_to' => (string) ($u->applies_to ?? 'both'),
    ])->values();

    $selectedCode = (string) ($selected ?? '');
    if ($selectedCode !== '' && !$unitItems->contains(fn ($u) => $u['code'] === $selectedCode)) {
        $unitItems->prepend([
            'code'       => $selectedCode,
            'name'       => ucfirst(str_replace('_', ' ', $selectedCode)),
            'applies_to' => 'custom',
        ]);
    }
    // By default kuch select nahi hoga — admin khud dropdown se select karega.
    // Edit page par saved unit hi selected ayega.
    $inputId = 'unit-search-' . $field;
@endphp

<div x-data="{
        units: @js($unitItems),
        selectedCode: @js($selectedCode),
        query: '',
        open: false,
        activeIdx: 0,

        init() {
            const found = this.selectedUnit;
            if (found) this.query = this.formatLabel(found);
        },

        formatLabel(u) {
            return `${u.name}`;
        },

        get selectedUnit() {
            if (!this.selectedCode) return null;
            return this.units.find(u => u.code === this.selectedCode) || null;
        },

        get filtered() {
            const q = this.query.trim().toLowerCase();
            if (!q || (this.selectedUnit && this.query === this.formatLabel(this.selectedUnit))) {
                return this.units;
            }
            return this.units.filter(u =>
                u.name.toLowerCase().includes(q) ||
                u.code.toLowerCase().includes(q) ||
                u.applies_to.toLowerCase().includes(q)
            );
        },

        select(u) {
            this.selectedCode = u.code;
            this.query = this.formatLabel(u);
            this.open = false;
            document.dispatchEvent(new CustomEvent('unit-selected', { detail: { field: @js($field), code: u.code } }));
        },

        clearSelection() {
            this.selectedCode = '';
            this.query = '';
            this.open = true;
            this.activeIdx = 0;
            this.$nextTick(() => document.getElementById('{{ $inputId }}').focus());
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
     x-init="init()"
     @click.outside="open = false"
     class="relative {{ $span ?? '' }}">

    <div class="flex items-center justify-between mb-1.5">
        <label for="{{ $inputId }}" class="block text-sm font-bold text-[#0A2540]">{{ $label }}</label>
        <a href="{{ route('units.index') }}" class="text-[11px] font-black text-[#E11D2E] hover:underline">+ Units</a>
    </div>

    <input type="hidden" name="{{ $field }}" :value="selectedCode">

    <div class="relative">
        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#0A2540] pointer-events-none">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        </span>

        <input type="text"
               id="{{ $inputId }}"
               x-model="query"
               @focus="open = true"
               @input="open = true; if(selectedUnit && query !== formatLabel(selectedUnit)) { selectedCode = ''; } activeIdx = 0;"
               @keydown.arrow-down.prevent="move(1)"
               @keydown.arrow-up.prevent="move(-1)"
               @keydown.enter.prevent="pickActive()"
               @keydown.escape="open = false"
               autocomplete="off"
               placeholder="{{ $placeholder ?? 'Search unit...' }}"
               class="w-full pl-9 pr-9 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">

        <button type="button"
                x-show="query.length > 0"
                style="display:none;"
                @click="clearSelection()"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#E11D2E] transition"
                title="Clear unit">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    {{-- Searchable Dropdown --}}
    <div x-show="open"
         style="display:none;"
         class="absolute left-0 right-0 z-50 mt-1.5 bg-white border-2 border-slate-200 rounded-xl shadow-2xl max-h-56 overflow-y-auto">
        <template x-if="filtered.length === 0">
            <div class="px-4 py-4 text-center text-xs font-bold text-slate-400">
                No matching units found
            </div>
        </template>
        <template x-for="(u, idx) in filtered" :key="u.code">
            <button type="button"
                    @click="select(u)"
                    :class="idx === activeIdx || selectedCode === u.code ? 'bg-red-50 text-[#0A2540]' : 'hover:bg-slate-50 text-gray-800'"
                    class="w-full text-left px-3.5 py-2.5 border-b border-slate-100 last:border-0 flex items-center justify-between gap-2 transition">
                <span class="font-bold text-sm truncate" x-text="u.name"></span>
                <span class="shrink-0 font-mono text-[10px] font-black px-2 py-0.5 rounded bg-slate-100 text-[#0A2540] border border-slate-200" x-text="u.code"></span>
            </button>
        </template>
    </div>
</div>
