<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('purchases.show', $purchase) }}" class="w-9 h-9 flex items-center justify-center rounded-lg bg-white border-2 border-slate-200 hover:bg-gray-50 transition">
                <svg class="w-5 h-5 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="font-black text-2xl text-[#0A2540]">Edit Purchase</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $purchase->purchase_no }} — {{ $purchase->supplier->name ?? '—' }}</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" x-data="purchaseForm()" x-init="init()">
        {{-- ... آپ کا سارا Form والا Code یہاں ویسا ہی رہے گا ... --}}
    </div>

    @php
        $formattedItems = $purchase->items->map(function($i) {
            return [
                'product_name' => $i->product_name,
                'quantity'     => (float) $i->quantity,
                'unit'         => $i->unit ?? '',
                'unit_price'   => (float) $i->unit_price,
            ];
        })->values()->all();
    @endphp

    <script>
        function purchaseForm() {
            return {
                rows: [],
                nextId: 1,
                init() {
                    const oldItems = @json(old('items', []));
                    const existingItems = @json($formattedItems);
                    const sourceItems = (oldItems && oldItems.length > 0) ? oldItems : existingItems;
                    if (sourceItems && sourceItems.length > 0) {
                        sourceItems.forEach(item => {
                            const qty = parseFloat(item.quantity) || 0;
                            const price = parseFloat(item.unit_price) || 0;
                            this.rows.push({
                                id: this.nextId++,
                                product_name: item.product_name || '',
                                quantity: qty,
                                unit: item.unit || '',
                                unit_price: price,
                                total: qty * price,
                            });
                        });
                    } else {
                        this.addRow();
                    }
                },
                addRow() { this.rows.push({ id: this.nextId++, product_name: '', quantity: 0, unit: '', unit_price: 0, total: 0 }); },
                removeRow(index) { if (this.rows.length > 1) this.rows.splice(index, 1); },
                calcRow(row) { row.total = (parseFloat(row.quantity) || 0) * (parseFloat(row.unit_price) || 0); },
                grandTotal() { return this.rows.reduce((sum, r) => sum + (parseFloat(r.total) || 0), 0); },
                fmt(n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); }
            }
        }
    </script>
</x-app-layout>
{{-- ✅ یہاں File ختم - اس کے بعد Table والا Code نہیں ہونا چاہیے --}}