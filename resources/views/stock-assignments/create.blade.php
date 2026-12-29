<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">New Stock Assignment</h2>
                <p class="text-sm text-slate-500 mt-1">Transfer stock from warehouse to vehicle</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('stock-assignments.index') }}"
                   class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                    Cancel
                </a>
                <button type="submit" form="assign-form"
                        class="bg-[#00A651] hover:bg-[#007A3D] text-white px-6 py-2.5 rounded-xl font-black transition shadow-lg shadow-green-200 hover:-translate-y-0.5 text-sm">
                    Save Assignment
                </button>
            </div>
        </div>
    </x-slot>

    <div class="bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="w-full max-w-5xl mx-auto">
            <div class="bg-white overflow-hidden shadow-lg rounded-2xl border border-slate-200">
                <div class="h-1.5 bg-[#0A2540]"></div>

                <div class="p-6 sm:p-8">

                    @if($errors->any())
                        <div class="mb-5 bg-red-50 border-l-4 border-[#E11D2E] text-red-700 px-4 py-3 rounded-xl text-sm">
                            <ul class="list-disc list-inside font-semibold space-y-0.5">
                                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('stock-assignments.store') }}" id="assign-form" class="space-y-5">
                        @csrf

                        {{-- Top fields --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Main Warehouse</label>
                                {{-- Sirf Main Warehouse — select ka option nahi, yahi fix hai --}}
                                <input type="hidden" name="from_location_id" id="from_location_id" value="{{ $mainLocation?->id }}">
                                <div class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 bg-slate-100 text-gray-900 font-bold text-sm">
                                    {{ $mainLocation?->name ?? 'Main Warehouse nahi mila — pehle Main Warehouse add karein' }}
                                </div>
                                <p class="text-xs text-slate-500 mt-1">Stock sirf Main Warehouse se driver ko jayega.</p>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Vehicle *</label>
                                <select name="vehicle_id" id="vehicle_id" required
                                        class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                                    <option value="">Select Vehicle...</option>
                                    @foreach($vehicles as $v)
                                        <option value="{{ $v->id }}" data-location-id="{{ $v->location_id ?? '' }}" {{ old('vehicle_id') == $v->id ? 'selected' : '' }}>
                                            {{ $v->plate_number }}
                                            @if($v->location)
                                                — {{ $v->location->name }}
                                            @else
                                                ⚠️ (No location assigned)
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-slate-500 mt-1" id="dest-preview">
                                    Stock will be assigned to the vehicle's location.
                                </p>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Assignment Date *</label>
                                <input type="date" name="assignment_date" value="{{ old('assignment_date', date('Y-m-d')) }}" required
                                       class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 font-bold text-sm">
                            </div>
                        </div>

                        {{-- Notes --}}
                        <div>
                            <label class="block text-sm font-bold text-[#0A2540] mb-1.5">Notes</label>
                            <textarea name="notes" rows="2" placeholder="e.g. Morning supply run"
                                      class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 outline-none transition bg-slate-50 focus:bg-white text-gray-900 placeholder-gray-400 font-medium text-sm">{{ old('notes') }}</textarea>
                        </div>

                        {{-- Items --}}
                        <div class="border-t-2 border-slate-200 pt-4">
                            <div class="flex justify-between items-center mb-3">
                                <h3 class="font-black text-base text-[#0A2540]">Products to Assign</h3>
                                <button type="button" onclick="addRow()"
                                        class="inline-flex items-center gap-1.5 bg-[#0A2540] hover:bg-[#123A62] text-white px-4 py-2 rounded-xl font-black text-sm transition shadow-sm">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    Add Product
                                </button>
                            </div>
                            <div id="items-container" class="space-y-2"></div>
                            <p class="text-xs text-red-600 font-bold mt-2 hidden" id="stock-warning">
                                ⚠️ Some quantities exceed available warehouse stock. Please review.
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const productsData = @json($productsData);
        const vehiclesData = @json($vehicles->map(fn($v) => ['id' => $v->id, 'location' => $v->location ? $v->location->name : null]));
        let rowCount = 0;

        document.getElementById('vehicle_id').addEventListener('change', function() {
            const preview = document.getElementById('dest-preview');
            const v = vehiclesData.find(x => x.id == this.value);
            if (v && v.location) {
                preview.innerHTML = `✅ Stock will be assigned to <b>${v.location}</b>`;
                preview.className = 'text-xs text-[#00A651] font-bold mt-1';
            } else if (v) {
                preview.innerHTML = '⚠️ This vehicle has no location. Please assign a location to it first.';
                preview.className = 'text-xs text-red-600 font-bold mt-1';
            } else {
                preview.innerHTML = 'Stock will be assigned to the vehicle\'s location.';
                preview.className = 'text-xs text-slate-500 mt-1';
            }
        });

        function addRow() {
            const container = document.getElementById('items-container');
            const fromLoc = document.getElementById('from_location_id').value;
            const rowId = rowCount++;

            let options = '<option value="">Select Product...</option>';
            productsData.forEach(p => {
                const stock = fromLoc ? (p.stock_by_location[fromLoc] || 0) : 0;
                options += `<option value="${p.id}" data-stock="${stock}" data-unit="${p.unit}">${p.name} (Warehouse: ${stock} ${p.unit})</option>`;
            });

            const html = `
                <div class="grid grid-cols-12 gap-2 items-end bg-slate-50 p-3 rounded-xl border border-slate-200" id="row-${rowId}">
                    <div class="col-span-7 space-y-1.5">
                        <input type="text"
                               placeholder="Search product by name or SKU..."
                               oninput="filterRowProducts(${rowId}, this.value)"
                               class="w-full px-3 py-1.5 rounded-lg border border-slate-200 focus:border-[#E11D2E] outline-none bg-white text-xs font-semibold text-[#0A2540]">
                        <select name="items[${rowId}][product_id]" onchange="updateAvailable(${rowId})" required
                                class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-white text-gray-900 font-bold text-sm">
                            ${options}
                        </select>
                    </div>
                    <div class="col-span-3">
                        <select name="items[${rowId}][unit_type]" onchange="checkStock()" class="w-full px-2 py-1 rounded-lg border border-slate-200 bg-white text-xs font-bold mb-1">
                            <option value="wholesale" selected>Wholesale (carton)</option>
                            <option value="retail">Retail (pcs/kg)</option>
                        </select>
                        <input type="number" name="items[${rowId}][quantity]" step="0.01" min="0.01" placeholder="Qty" required
                               class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-white text-gray-900 font-bold text-sm"
                               oninput="checkStock()">
                        <div class="text-[10px] text-slate-500 mt-1 font-semibold" id="avail-${rowId}"></div>
                    </div>
                    <div class="col-span-2">
                        <button type="button" onclick="document.getElementById('row-${rowId}').remove(); checkStock();"
                                class="w-full bg-red-50 text-red-600 border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 py-2 rounded-lg font-black text-sm transition">
                            Remove
                        </button>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
        }

        function filterRowProducts(rowId, searchText) {
            const row = document.getElementById('row-' + rowId);
            const select = row.querySelector('select');
            const fromLoc = document.getElementById('from_location_id').value;
            const currentVal = select.value;
            const q = (searchText || '').trim().toLowerCase();

            let options = '<option value="">Select Product...</option>';
            productsData.forEach(p => {
                const matches = !q
                    || (p.name || '').toLowerCase().includes(q)
                    || (p.sku || '').toLowerCase().includes(q)
                    || (p.unit || '').toLowerCase().includes(q);
                if (matches || String(p.id) === String(currentVal)) {
                    const stock = fromLoc ? (p.stock_by_location[fromLoc] || 0) : 0;
                    const sel = String(p.id) === String(currentVal) ? 'selected' : '';
                    options += `<option value="${p.id}" data-stock="${stock}" data-unit="${p.unit}" ${sel}>${p.name} (Warehouse: ${stock} ${p.unit})</option>`;
                }
            });
            select.innerHTML = options;
        }

        function updateAvailable(rowId) {
            const row = document.getElementById('row-' + rowId);
            const select = row.querySelector('select');
            const avail = document.getElementById('avail-' + rowId);
            const opt = select.options[select.selectedIndex];
            if (opt && opt.value) {
                const stock = opt.dataset.stock;
                const unit = opt.dataset.unit;
                const p = productsData.find(x => x.id == opt.value);
                const factor = parseFloat(p?.unit_size) || 1;
                avail.innerHTML = `Available: <b class="text-[#00A651]">${stock} ${unit}</b>` + (factor > 1 ? ` (${Math.floor(stock / factor)} ${p.wholesale_unit})` : '');
            } else {
                avail.innerHTML = '';
            }
            checkStock();
        }

        function checkStock() {
            let exceeds = false;
            document.querySelectorAll('#items-container select').forEach(select => {
                if (!select.value) return;
                const row = select.closest('[id^="row-"]');
                const qty = parseFloat(row.querySelector('input[name*="[quantity]"]').value) || 0;
                const stock = parseFloat(select.options[select.selectedIndex].dataset.stock) || 0;
                const p = productsData.find(x => x.id == select.value);
                const unitType = row.querySelector('select[name*="[unit_type]"]')?.value || 'retail';
                const baseQty = unitType === 'wholesale' ? qty * (parseFloat(p?.unit_size) || 1) : qty;
                if (baseQty > stock) exceeds = true;
            });
            document.getElementById('stock-warning').classList.toggle('hidden', !exceeds);
        }

        document.getElementById('from_location_id').addEventListener('change', function() {
            const fromLoc = this.value;
            document.querySelectorAll('#items-container select').forEach(select => {
                Array.from(select.options).forEach(opt => {
                    if (opt.value) {
                        const p = productsData.find(p => p.id == opt.value);
                        const stock = fromLoc ? (p.stock_by_location[fromLoc] || 0) : 0;
                        opt.text = `${p.name} (Warehouse: ${stock} ${p.unit})`;
                        opt.dataset.stock = stock;
                    }
                });
            });
            checkStock();
        });
    </script>
</x-app-layout>
