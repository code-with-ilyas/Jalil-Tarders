{{-- Shop Order form (create + edit dono ke liye) --}}
@php
    $order = $shopOrder ?? null;
    $oldItems = old('items');
    if ($oldItems) {
        $itemRows = collect($oldItems)->map(fn ($r) => [
            'product_id' => $r['product_id'] ?? '',
            'qty' => $r['qty'] ?? '',
            'price' => $r['price'] ?? '',
        ])->all();
    } elseif ($order) {
        $itemRows = $order->items->map(fn ($i) => [
            'product_id' => $i->product_id,
            'qty' => rtrim(rtrim(number_format((float) $i->qty, 2), '0'), '.'),
            'price' => rtrim(rtrim(number_format((float) $i->price, 2), '0'), '.'),
        ])->all();
    } else {
        $itemRows = [['product_id' => '', 'qty' => '', 'price' => '']];
    }
@endphp

<form method="POST" action="{{ $order ? route('shop-orders.update', $order) : route('shop-orders.store') }}" id="shop-order-form">
    @csrf
    @if($order) @method('PUT') @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#00A651]"></div>
        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="lg:col-span-2">
                <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Shop (Customer) *</label>
                <select name="customer_id" required class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                    <option value="">— Shop chunein —</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((string) old('customer_id', $order?->customer_id) === (string) $customer->id)>
                            {{ $customer->name }}{{ $customer->area ? ' — ' . $customer->area : '' }}{{ $customer->phone ? ' (' . $customer->phone . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('customer_id')<p class="text-xs text-red-600 font-bold mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Driver (optional)</label>
                <select name="driver_id" class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                    <option value="">— Koi driver nahi —</option>
                    @foreach($drivers as $driver)
                        <option value="{{ $driver->id }}" @selected((string) old('driver_id', $order?->driver_id) === (string) $driver->id)>{{ $driver->name }}</option>
                    @endforeach
                </select>
                @error('driver_id')<p class="text-xs text-red-600 font-bold mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Delivery Date</label>
                <input type="date" name="delivery_date" value="{{ old('delivery_date', $order?->delivery_date?->format('Y-m-d')) }}"
                       class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Note (optional)</label>
                <input type="text" name="notes" value="{{ old('notes', $order?->notes) }}" maxlength="1000" placeholder="e.g. shop wala kal subah 9 baje se pehle delivery chahta hai"
                       class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden mt-5">
        <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#007A3D]"></div>
        <div class="p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="font-black text-[#0A2540]">Products</p>
                <button type="button" id="add-item-row" class="px-3 py-1.5 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white text-xs font-black transition">＋ Product Jodo</button>
            </div>
            @error('items')<p class="text-xs text-red-600 font-bold mb-2">{{ $message }}</p>@enderror

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-left">
                            <th class="px-3 py-2 font-black text-[#0A2540] text-xs uppercase tracking-wider">Product</th>
                            <th class="px-3 py-2 font-black text-[#0A2540] text-xs uppercase tracking-wider w-28">Qty</th>
                            <th class="px-3 py-2 font-black text-[#0A2540] text-xs uppercase tracking-wider w-36">Price (Rs)</th>
                            <th class="px-3 py-2 font-black text-[#0A2540] text-xs uppercase tracking-wider w-36 text-right">Total</th>
                            <th class="px-3 py-2 w-12"></th>
                        </tr>
                    </thead>
                    <tbody id="items-tbody"></tbody>
                    <tfoot>
                        <tr class="bg-slate-50">
                            <td class="px-3 py-3 font-black text-[#0A2540]" colspan="3">Kul Total</td>
                            <td class="px-3 py-3 text-right font-black text-lg text-[#0A2540]" id="grand-total">Rs 0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="text-xs text-slate-400 mt-2 font-medium">Product chunte hi us ki retail price khud a jayegi — chahen to badal sakte hain (shop se tay shuda rate).</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-3 mt-5">
        <button type="submit" class="px-6 py-3 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-sm font-black transition shadow-sm">
            {{ $order ? 'Order Update karo' : 'Order Banao' }}
        </button>
        <a href="{{ $order ? route('shop-orders.show', $order) : route('shop-orders.index') }}" class="px-6 py-3 rounded-lg bg-white border-2 border-slate-200 text-[#0A2540] hover:bg-slate-50 text-sm font-black transition">Wapas</a>
    </div>
</form>

<script>
(function () {
    var products = @json($products);
    var initialRows = @json($itemRows);
    var tbody = document.getElementById('items-tbody');
    var grandEl = document.getElementById('grand-total');
    var rowIndex = 0;

    function productOptions(selectedId) {
        var html = '<option value="">— Product chunein —</option>';
        products.forEach(function (p) {
            var sel = String(p.id) === String(selectedId) ? ' selected' : '';
            html += '<option value="' + p.id + '" data-price="' + p.price + '"' + sel + '>'
                + p.name.replace(/</g, '&lt;') + (p.sku ? ' (' + p.sku + ')' : '') + ' — Rs ' + Number(p.price).toLocaleString() + '</option>';
        });
        return html;
    }

    function addRow(data) {
        data = data || { product_id: '', qty: '', price: '' };
        var i = rowIndex++;
        var tr = document.createElement('tr');
        tr.className = 'border-b border-slate-100 item-row';
        tr.innerHTML =
            '<td class="px-3 py-2"><select name="items[' + i + '][product_id]" class="item-product w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">' + productOptions(data.product_id) + '</select></td>'
            + '<td class="px-3 py-2"><input type="number" name="items[' + i + '][qty]" value="' + (data.qty ?? '') + '" min="0" step="0.01" placeholder="0" class="item-qty w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium"></td>'
            + '<td class="px-3 py-2"><input type="number" name="items[' + i + '][price]" value="' + (data.price ?? '') + '" min="0" step="0.01" placeholder="0" class="item-price w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium"></td>'
            + '<td class="px-3 py-2 text-right font-bold item-total">Rs 0</td>'
            + '<td class="px-3 py-2"><button type="button" class="item-remove px-2 py-1 rounded-lg bg-red-50 text-red-600 text-xs font-black hover:bg-red-100">✕</button></td>';
        tbody.appendChild(tr);

        var productSel = tr.querySelector('.item-product');
        var qtyInput = tr.querySelector('.item-qty');
        var priceInput = tr.querySelector('.item-price');

        productSel.addEventListener('change', function () {
            var opt = productSel.options[productSel.selectedIndex];
            if (opt && opt.dataset.price !== undefined && opt.value) {
                priceInput.value = opt.dataset.price;
            }
            recalc();
        });
        qtyInput.addEventListener('input', recalc);
        priceInput.addEventListener('input', recalc);
        tr.querySelector('.item-remove').addEventListener('click', function () {
            tr.remove();
            if (!tbody.querySelector('.item-row')) addRow();
            recalc();
        });
    }

    function recalc() {
        var grand = 0;
        tbody.querySelectorAll('.item-row').forEach(function (tr) {
            var qty = parseFloat(tr.querySelector('.item-qty').value) || 0;
            var price = parseFloat(tr.querySelector('.item-price').value) || 0;
            var line = qty * price;
            grand += line;
            tr.querySelector('.item-total').textContent = 'Rs ' + line.toLocaleString('en-US', { maximumFractionDigits: 0 });
        });
        grandEl.textContent = 'Rs ' + grand.toLocaleString('en-US', { maximumFractionDigits: 0 });
    }

    document.getElementById('add-item-row').addEventListener('click', function () { addRow(); });

    if (initialRows.length) {
        initialRows.forEach(function (r) { addRow(r); });
    } else {
        addRow();
    }
    recalc();
})();
</script>
