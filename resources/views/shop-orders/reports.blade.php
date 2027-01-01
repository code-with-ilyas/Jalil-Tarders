<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Shop Orders — Reports</h2>
                <p class="text-sm text-slate-500 mt-1">Driver, shop aur product ki order performance — {{ $rangeLabel }}</p>
            </div>
            <div class="flex items-center gap-3 so-no-print">
                <a href="{{ route('shop-orders.index') }}" class="px-5 py-2.5 rounded-xl bg-white border-2 border-[#0A2540] text-[#0A2540] hover:bg-[#0A2540] hover:text-white text-sm font-black transition shadow-sm">← Live Board</a>
                <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white text-sm font-black transition shadow-sm">🖨 Print</button>
            </div>
        </div>
    </x-slot>

    <style>
        @media print {
            #sidebar, #sidebar-overlay, .topbar-gold, .page-header, .drv-bottom-nav, .so-no-print { display: none !important; }
            body { background: #fff !important; }
            .so-print-area { margin: 0 !important; padding: 0 !important; background: #fff !important; }
            .so-print-area * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .so-print-area tr { break-inside: avoid !important; }
            .so-print-area thead { display: table-header-group !important; }
        }
    </style>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl so-print-area">

        <div class="hidden print:block">
            <h1 class="font-black text-xl text-[#0A2540]">Shop Orders — Reports</h1>
            <p class="text-sm text-slate-600">{{ $rangeLabel }} · Print: {{ now()->format('d M Y, h:i A') }}</p>
        </div>

        {{-- Date Filter --}}
        <form method="GET" action="{{ route('shop-orders.reports') }}" class="bg-white rounded-2xl border border-slate-200 shadow-lg p-4 so-no-print">
            <div class="flex flex-wrap items-end gap-3">
                <div class="flex flex-wrap gap-2">
                    @foreach(\App\Http\Controllers\ShopOrderReportController::RANGES as $key => $label)
                        @if($key !== 'custom')
                            <a href="{{ route('shop-orders.reports', ['range' => $key]) }}"
                               class="px-4 py-2 rounded-xl text-xs font-black transition {{ $range === $key ? 'bg-[#0A2540] text-white shadow-md' : 'bg-white text-[#0A2540] border border-slate-200 hover:bg-slate-50' }}">
                                {{ $label }}
                            </a>
                        @endif
                    @endforeach
                </div>
                <input type="hidden" name="range" value="custom">
                <div>
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">From</label>
                    <input type="date" name="from" value="{{ $from->toDateString() }}"
                           class="mt-1 block px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                </div>
                <div>
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">To</label>
                    <input type="date" name="to" value="{{ $to->toDateString() }}"
                           class="mt-1 block px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#00A651] hover:bg-[#007A3D] text-white text-sm font-black transition shadow-sm">Apni Date Lagayein</button>
            </div>
            <p class="text-xs text-slate-400 mt-3 font-medium">Hisab ka usool: <b>Kul Value mein Cancelled orders shamil nahi hote</b> — woh sirf Cancelled column mein gine jate hain.</p>
        </form>

        {{-- Summary Strip --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] to-[#123A62]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-[#0A2540]">Kul Orders</p>
                    <h3 class="text-2xl font-black text-[#0A2540] mt-2">{{ number_format($summary['total_orders']) }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Sab statuses mila kar</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#007A3D]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-[#00A651]">Kul Value</p>
                    <h3 class="text-2xl font-black text-[#00A651] mt-2">Rs {{ number_format($summary['total_value'], 0) }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Cancelled orders shamil nahi</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-green-500 to-green-700"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-green-700">Delivered Value</p>
                    <h3 class="text-2xl font-black text-green-600 mt-2">Rs {{ number_format($summary['delivered_value'], 0) }}</h3>
                    <p class="text-xs text-gray-500 mt-1">{{ number_format($summary['delivered_count']) }} orders pohanch gaye</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-blue-500 to-blue-700"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-blue-700">Sale Conversion</p>
                    <h3 class="text-2xl font-black text-blue-600 mt-2">{{ number_format($summary['conversion_pct'], 1) }}%</h3>
                    <p class="text-xs text-gray-500 mt-1">{{ number_format($summary['converted']) }} orders ki sale bani</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-slate-400 to-slate-500"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-slate-500">Cancelled</p>
                    <h3 class="text-2xl font-black text-slate-500 mt-2">{{ number_format($summary['cancelled']) }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Value mein shamil nahi</p>
                </div>
            </div>
        </div>

        {{-- Driver-wise --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#00A651]"></div>
            <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5 pb-3">
                <div>
                    <h3 class="font-black text-lg text-[#0A2540]">🚚 Driver-wise Report</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Konsa driver kitne order laya — value ke hisab se upar se neeche</p>
                </div>
                <a href="{{ route('shop-orders.reports.export', ['type' => 'drivers', 'range' => $range, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                   class="so-no-print px-3 py-1.5 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-xs font-black transition shadow-sm">⬇ CSV Download</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-y border-slate-200 text-left">
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Driver</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Kul Orders</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Delivered</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Cancelled</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Kul Value</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Avg Order Value</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Sale Bani</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($driverRows as $row)
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-3 font-bold text-[#0A2540]">{{ $row['name'] }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ number_format($row['orders']) }}</td>
                                <td class="px-4 py-3 text-right text-green-700 font-bold">{{ number_format($row['delivered']) }}</td>
                                <td class="px-4 py-3 text-right text-slate-500">{{ number_format($row['cancelled']) }}</td>
                                <td class="px-4 py-3 text-right font-black text-[#0A2540]">Rs {{ number_format($row['value'], 0) }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">Rs {{ number_format($row['avg'], 0) }}</td>
                                <td class="px-4 py-3 text-right text-blue-700 font-bold">{{ number_format($row['converted']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500 font-semibold">Is arsay mein koi order nahi aya — date badal kar dekhein.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Shop-wise --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#007A3D]"></div>
            <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5 pb-3">
                <div>
                    <h3 class="font-black text-lg text-[#0A2540]">🏪 Shop-wise Report</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Konsi shop kitna mangwati hai — top 50 shops value ke hisab se</p>
                </div>
                <a href="{{ route('shop-orders.reports.export', ['type' => 'shops', 'range' => $range, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                   class="so-no-print px-3 py-1.5 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-xs font-black transition shadow-sm">⬇ CSV Download</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-y border-slate-200 text-left">
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Shop</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Kul Orders</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Delivered</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Cancelled</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Kul Value</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Aakhri Order</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shopRows as $row)
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <span class="font-bold text-[#0A2540]">{{ $row['name'] }}</span>
                                    @if($row['area'])
                                        <div class="text-xs text-slate-400">{{ $row['area'] }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ number_format($row['orders']) }}</td>
                                <td class="px-4 py-3 text-right text-green-700 font-bold">{{ number_format($row['delivered']) }}</td>
                                <td class="px-4 py-3 text-right text-slate-500">{{ number_format($row['cancelled']) }}</td>
                                <td class="px-4 py-3 text-right font-black text-[#0A2540]">Rs {{ number_format($row['value'], 0) }}</td>
                                <td class="px-4 py-3 text-slate-500 text-xs whitespace-nowrap">{{ $row['last_order']?->format('d M Y') }} ({{ $row['last_order']?->diffForHumans() }})</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500 font-semibold">Is arsay mein kisi shop ka order nahi aya.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Product Demand --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-amber-500 to-amber-600"></div>
            <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5 pb-3">
                <div>
                    <h3 class="font-black text-lg text-[#0A2540]">📦 Product Demand</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Sab se zyada mangwaya jane wala maal — top 20 quantity ke hisab se (cancelled orders shamil nahi)</p>
                </div>
                <a href="{{ route('shop-orders.reports.export', ['type' => 'products', 'range' => $range, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                   class="so-no-print px-3 py-1.5 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-xs font-black transition shadow-sm">⬇ CSV Download</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-y border-slate-200 text-left">
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Product</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Kul Qty</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Kitni Dafa Order Hua</th>
                            <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Kul Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($productRows as $row)
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <span class="font-bold text-[#0A2540]">{{ $row['name'] }}</span>
                                    @if($row['sku'])
                                        <span class="text-xs text-slate-400">({{ $row['sku'] }})</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-black text-[#0A2540]">{{ rtrim(rtrim(number_format($row['qty'], 2), '0'), '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ number_format($row['orders']) }}</td>
                                <td class="px-4 py-3 text-right font-black text-[#0A2540]">Rs {{ number_format($row['value'], 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500 font-semibold">Is arsay mein koi product order nahi hua.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
