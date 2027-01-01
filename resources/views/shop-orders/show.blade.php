<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Order {{ $shopOrder->order_no }}</h2>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $shopOrder->source === 'driver' ? '📱 Driver app se aya' : '☎ Office (phone order)' }}
                    • {{ $shopOrder->created_at?->format('d M Y, h:i A') }} ({{ $shopOrder->created_at?->diffForHumans() }})
                    @if($shopOrder->creator) • Banaya: {{ $shopOrder->creator->name }} @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1.5 rounded-full {{ $shopOrder->statusBadgeClass() }} text-xs font-black uppercase tracking-wider">
                    {{ $shopOrder->status === \App\Models\ShopOrder::STATUS_PENDING ? '● ' : '' }}{{ $shopOrder->statusLabel() }}
                </span>
                <a href="{{ route('shop-orders.print', $shopOrder) }}" target="_blank" class="px-5 py-2.5 rounded-xl bg-white border-2 border-[#0A2540] text-[#0A2540] hover:bg-slate-50 text-sm font-black transition">🖨 Order Slip Print</a>
                @if($shopOrder->isEditable())
                    @can('edit shop orders')
                        <a href="{{ route('shop-orders.edit', $shopOrder) }}" class="px-5 py-2.5 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white text-sm font-black transition shadow-sm">Edit karo</a>
                    @endcan
                @endif
                @if($shopOrder->isDeletable())
                    @can('delete shop orders')
                        <form method="POST" action="{{ route('shop-orders.destroy', $shopOrder) }}" onsubmit="return confirm('Order {{ $shopOrder->order_no }} delete kar dein? Yeh wapas nahi ayega.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-white border-2 border-[#E11D2E] text-[#E11D2E] hover:bg-red-50 text-sm font-black transition">Delete</button>
                        </form>
                    @endcan
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">
                {{ session('success') }}
                @if(session('converted_sale_id'))
                    <a href="{{ route('sales.show', session('converted_sale_id')) }}" class="underline font-black">Sale dekhein →</a>
                @endif
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-lg font-semibold text-sm">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-lg font-semibold text-sm">
                <ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            {{-- Shop + Driver info --}}
            <div class="space-y-5">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                    <div class="h-1 bg-gradient-to-r from-[#0A2540] to-[#123A62]"></div>
                    <div class="p-5">
                        <p class="text-xs font-black uppercase tracking-widest text-slate-500">Shop</p>
                        <h3 class="text-lg font-black text-[#0A2540] mt-1">{{ $shopOrder->customer?->name }}</h3>
                        <div class="text-sm text-slate-600 mt-2 space-y-1">
                            @if($shopOrder->customer?->phone)<p>📞 {{ $shopOrder->customer->phone }}</p>@endif
                            @if($shopOrder->customer?->area)<p>📍 {{ $shopOrder->customer->area }}</p>@endif
                            @if($shopOrder->customer?->address)<p>{{ $shopOrder->customer->address }}</p>@endif
                        </div>
                        <div class="mt-4 px-3 py-2 rounded-lg bg-red-50 border border-red-100">
                            <span class="text-xs font-black uppercase tracking-wider text-red-700">Maujooda Baqaya</span>
                            <span class="block text-lg font-black text-[#E11D2E]">Rs {{ number_format($customerBaqaya, 0) }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                    <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#007A3D]"></div>
                    <div class="p-5">
                        <p class="text-xs font-black uppercase tracking-widest text-slate-500">Driver</p>
                        <h3 class="text-lg font-black text-[#0A2540] mt-1">{{ $shopOrder->driver?->name ?? '— (office order)' }}</h3>
                        @if($shopOrder->delivery_date)
                            <p class="text-sm text-slate-600 mt-2">🚚 Delivery date: <b>{{ $shopOrder->delivery_date->format('d M Y') }}</b></p>
                        @endif
                        @if($shopOrder->notes)
                            <p class="text-sm text-slate-600 mt-2">📝 {{ $shopOrder->notes }}</p>
                        @endif
                    </div>
                </div>

                {{-- Status Timeline --}}
                <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                    <div class="h-1 bg-gradient-to-r from-amber-500 to-amber-600"></div>
                    <div class="p-5">
                        <p class="text-xs font-black uppercase tracking-widest text-slate-500 mb-3">Order ka Safar</p>
                        @php
                            $steps = [
                                ['label' => 'Naya — order mila', 'time' => $shopOrder->created_at, 'done' => true],
                                ['label' => 'Confirm', 'time' => $shopOrder->confirmed_at, 'done' => $shopOrder->confirmed_at !== null],
                                ['label' => 'Dispatch', 'time' => $shopOrder->dispatched_at, 'done' => $shopOrder->dispatched_at !== null],
                                ['label' => 'Delivered', 'time' => $shopOrder->delivered_at, 'done' => $shopOrder->delivered_at !== null],
                            ];
                        @endphp
                        <div class="space-y-3">
                            @foreach($steps as $step)
                                <div class="flex items-start gap-3">
                                    <span class="mt-0.5 w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-black {{ $step['done'] ? 'bg-[#00A651] text-white' : 'bg-slate-200 text-slate-400' }}">{{ $step['done'] ? '✓' : '•' }}</span>
                                    <div>
                                        <p class="text-sm font-bold {{ $step['done'] ? 'text-[#0A2540]' : 'text-slate-400' }}">{{ $step['label'] }}</p>
                                        @if($step['time'])<p class="text-xs text-slate-400">{{ $step['time']->format('d M Y, h:i A') }}</p>@endif
                                    </div>
                                </div>
                            @endforeach
                            @if($shopOrder->status === \App\Models\ShopOrder::STATUS_CANCELLED)
                                <div class="flex items-start gap-3">
                                    <span class="mt-0.5 w-5 h-5 rounded-full bg-[#E11D2E] text-white flex items-center justify-center text-[10px] font-black">✕</span>
                                    <div>
                                        <p class="text-sm font-bold text-[#E11D2E]">Cancelled</p>
                                        <p class="text-xs text-slate-400">{{ $shopOrder->cancelled_at?->format('d M Y, h:i A') }} — {{ $shopOrder->cancelled_reason }}</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Items + Actions --}}
            <div class="lg:col-span-2 space-y-5">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                    <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#00A651]"></div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-left">
                                    <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Product</th>
                                    <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Qty</th>
                                    <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Price</th>
                                    <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($shopOrder->items as $item)
                                    <tr class="border-b border-slate-100">
                                        <td class="px-4 py-3 font-bold text-[#0A2540]">{{ $item->product_name }}
                                            @if($item->product?->sku)<span class="text-xs text-slate-400 font-medium">({{ $item->product->sku }})</span>@endif
                                            @if(!$item->product_id)<span class="text-xs text-red-500 font-bold">— product delete ho chuka</span>@endif
                                        </td>
                                        <td class="px-4 py-3 text-right">{{ rtrim(rtrim(number_format((float) $item->qty, 2), '0'), '.') }}</td>
                                        <td class="px-4 py-3 text-right">Rs {{ number_format((float) $item->price, 0) }}</td>
                                        <td class="px-4 py-3 text-right font-bold">Rs {{ number_format((float) $item->total, 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-50">
                                    <td class="px-4 py-3 font-black text-[#0A2540]" colspan="3">Kul Total ({{ $shopOrder->itemsCount() }} items • {{ rtrim(rtrim(number_format($shopOrder->totalPieces(), 2), '0'), '.') }} pcs)</td>
                                    <td class="px-4 py-3 text-right font-black text-lg text-[#0A2540]">Rs {{ number_format((float) $shopOrder->total, 0) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                @if($shopOrder->isConverted())
                    <div class="bg-green-50 border border-green-200 rounded-2xl p-5">
                        <p class="font-black text-green-800">✓ Is order ki sale ban chuki hai</p>
                        <p class="text-sm text-green-700 mt-1">Invoice: <a href="{{ route('sales.show', $shopOrder->converted_sale_id) }}" class="font-black underline">{{ $shopOrder->convertedSale?->invoice_no }}</a>
                            • Total Rs {{ number_format((float) ($shopOrder->convertedSale?->total_amount ?? 0), 0) }}
                            • Paid Rs {{ number_format((float) ($shopOrder->convertedSale?->paid_amount ?? 0), 0) }}
                            • Baqaya Rs {{ number_format((float) ($shopOrder->convertedSale?->due_amount ?? 0), 0) }}</p>
                    </div>
                @endif

                @can('edit shop orders')
                    {{-- Status actions --}}
                    @if($shopOrder->status !== \App\Models\ShopOrder::STATUS_DELIVERED && $shopOrder->status !== \App\Models\ShopOrder::STATUS_CANCELLED)
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg p-5">
                            <p class="text-xs font-black uppercase tracking-widest text-slate-500 mb-3">Agla Qadam</p>
                            <div class="flex flex-wrap gap-3">
                                @if($shopOrder->status === \App\Models\ShopOrder::STATUS_PENDING)
                                    <form method="POST" action="{{ route('shop-orders.confirm', $shopOrder) }}">
                                        @csrf
                                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-black transition shadow-sm">✓ Confirm karo</button>
                                    </form>
                                @endif
                                @if($shopOrder->status === \App\Models\ShopOrder::STATUS_CONFIRMED)
                                    <form method="POST" action="{{ route('shop-orders.dispatch', $shopOrder) }}">
                                        @csrf
                                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-sm font-black transition shadow-sm">🚚 Dispatch karo</button>
                                    </form>
                                @endif
                                @if($shopOrder->status === \App\Models\ShopOrder::STATUS_DISPATCHED)
                                    <form method="POST" action="{{ route('shop-orders.deliver', $shopOrder) }}">
                                        @csrf
                                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-sm font-black transition shadow-sm">✓ Delivered karo</button>
                                    </form>
                                @endif
                            </div>
                            <p class="text-xs text-slate-400 mt-3 font-medium">Silsila: Naya → Confirm → Dispatch → Delivered. Har qadam ka waqt upar timeline mein likha jayega.</p>
                        </div>
                    @endif

                    {{-- Convert to Sale --}}
                    @if($shopOrder->canConvertToSale())
                        <div class="bg-white rounded-2xl border-2 border-[#00A651] shadow-lg p-5">
                            <p class="font-black text-[#0A2540]">🧾 Sale Banao</p>
                            <p class="text-sm text-slate-500 mt-1">Godam chun kar sale banayein — stock wahin se katega aur jo raqam baqi rahegi woh shop ke baqaya mein lag jayegi. Godam mein stock kam ho to sale nahi banegi, pehle bata diya jayega.</p>
                            <form method="POST" action="{{ route('shop-orders.convert', $shopOrder) }}" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                @csrf
                                <div>
                                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Godam / Location *</label>
                                    <select name="location_id" required class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#00A651] outline-none text-sm font-medium">
                                        <option value="">— Godam chunein —</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Abhi mili raqam (Rs)</label>
                                    <input type="number" name="paid_amount" value="" min="0" step="0.01" class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#00A651] outline-none text-sm font-medium">
                                </div>
                                <div>
                                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Payment method</label>
                                    <select name="payment_method" class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#00A651] outline-none text-sm font-medium">
                                        <option value="cash">Cash</option>
                                        <option value="bank">Bank</option>
                                        <option value="other">Doosra</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-3">
                                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-sm font-black transition shadow-sm">Sale Banao — Rs {{ number_format((float) $shopOrder->total, 0) }}</button>
                                </div>
                            </form>
                        </div>
                    @endif

                    {{-- Cancel --}}
                    @if(in_array($shopOrder->status, [\App\Models\ShopOrder::STATUS_PENDING, \App\Models\ShopOrder::STATUS_CONFIRMED], true) && !$shopOrder->isConverted())
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg p-5">
                            <p class="text-xs font-black uppercase tracking-widest text-red-700 mb-3">Order Cancel karo</p>
                            <form method="POST" action="{{ route('shop-orders.cancel', $shopOrder) }}" class="flex flex-col sm:flex-row gap-3" onsubmit="return confirm('Order cancel kar dein?')">
                                @csrf
                                <input type="text" name="cancelled_reason" required maxlength="255" placeholder="Cancel ki wajah (zaroori) — e.g. shop ne mana kar diya"
                                       class="flex-1 px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#E11D2E] outline-none text-sm font-medium">
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-white border-2 border-[#E11D2E] text-[#E11D2E] hover:bg-red-50 text-sm font-black transition shrink-0">Cancel karo</button>
                            </form>
                        </div>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>
