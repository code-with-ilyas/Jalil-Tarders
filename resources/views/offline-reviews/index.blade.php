<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Offline Review — Stock Farq</h2>
                <p class="text-sm text-slate-500 mt-1">Offline sync par stock/quantity ke farq ki list — type ke hisaab se stock theek karke Resolve karein ya note ke sath Dismiss karein</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-lg font-semibold text-sm">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-lg font-semibold text-sm">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#E11D2E] to-[#B80A1A]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-red-700">Pending Reviews</p>
                    <h3 class="text-2xl font-black text-[#E11D2E] mt-2">{{ $pendingCount }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Total shortfall: {{ number_format($pendingShortfall, 2) }} qty</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#007A3D]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-[#00A651]">Resolved</p>
                    <h3 class="text-2xl font-black text-[#00A651] mt-2">{{ $resolvedCount }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Stock add karke band kiye gaye</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] to-[#123A62]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-slate-500">Dismissed</p>
                    <h3 class="text-2xl font-black text-[#0A2540] mt-2">{{ $dismissedCount }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Note ke sath band kiye gaye</p>
                </div>
            </div>
        </div>

        {{-- Status Tabs --}}
        <div class="flex flex-wrap gap-2">
            @foreach(['pending' => 'Pending', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'all' => 'Sab'] as $key => $label)
                <a href="{{ route('offline-reviews.index', ['status' => $key]) }}"
                   class="px-4 py-2 rounded-xl text-xs font-black transition {{ $status === $key ? 'bg-[#0A2540] text-white shadow-md' : 'bg-white text-[#0A2540] border border-slate-200 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Reviews List --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            @if($reviews->isEmpty())
                <div class="p-10 text-center">
                    <p class="font-black text-[#0A2540]">Is list mein koi review nahi hai.</p>
                    <p class="text-sm text-slate-500 mt-1">Offline sync par stock ya quantity ka farq pare to yahan nazar aayega.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-left">
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Reference</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Type</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Product</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Location</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Manga Gaya</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Available Tha</th>
                                <th class="px-4 py-3 font-black text-[#E11D2E] text-xs uppercase tracking-wider text-right">Farq (Review Qty)</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Date</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Status / Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reviews as $review)
                                <tr class="border-b border-slate-100 align-top">
                                    <td class="px-4 py-3">
                                        @if($review->sale)
                                            <a href="{{ route('sales.show', $review->sale) }}" class="font-mono font-black text-xs text-[#0A2540] bg-blue-50 px-2 py-1 rounded border border-slate-200 hover:bg-blue-100">
                                                {{ $review->sale->invoice_no }}
                                            </a>
                                            <div class="text-xs text-slate-500 mt-1">{{ $review->sale->customer?->name ?? 'Walk-in Customer' }}</div>
                                        @elseif($review->referenceLabel())
                                            <span class="font-mono font-black text-xs text-[#0A2540] bg-blue-50 px-2 py-1 rounded border border-slate-200">{{ $review->referenceLabel() }}</span>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-black uppercase tracking-wider whitespace-nowrap">{{ $review->typeLabel() }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($review->isMasterConflict())
                                            <span class="font-bold text-[#0A2540]">{{ $review->conflictEntityLabel() ?? 'Master record' }}</span>
                                            <div class="text-xs text-slate-400">{{ count($review->conflictFields()) }} field(s) mein farq</div>
                                        @else
                                            <span class="font-bold text-[#0A2540]">{{ $review->product?->name ?? 'Product #' . $review->product_id }}</span>
                                            @if($review->product?->sku)
                                                <div class="text-xs text-slate-400">{{ $review->product->sku }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $review->location?->name ?? '—' }}</td>
                                    @if($review->isMasterConflict())
                                        <td class="px-4 py-3" colspan="3">
                                            <div class="rounded-xl border border-amber-200 bg-amber-50/60 overflow-hidden">
                                                <table class="w-full text-xs">
                                                    <thead>
                                                        <tr class="bg-amber-100/70 text-left">
                                                            <th class="px-3 py-2 font-black text-[#0A2540]">Field</th>
                                                            <th class="px-3 py-2 font-black text-[#0A2540]">Server par abhi</th>
                                                            <th class="px-3 py-2 font-black text-[#B45309]">Offline tabdeeli</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($review->conflictFields() as $fieldKey => $info)
                                                            <tr class="border-t border-amber-100">
                                                                <td class="px-3 py-2 font-bold text-[#0A2540]">{{ $info['label'] ?? $fieldKey }}</td>
                                                                <td class="px-3 py-2 text-slate-600">{{ $info['server_display'] ?? '—' }}</td>
                                                                <td class="px-3 py-2 font-black text-[#B45309]">{{ $info['client_display'] ?? '—' }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                            @if(!empty($review->conflictPayload()['synced_by_name']))
                                                <div class="text-[11px] text-slate-400 mt-1">Offline tabdeeli: {{ $review->conflictPayload()['synced_by_name'] }}</div>
                                            @endif
                                        </td>
                                    @else
                                        <td class="px-4 py-3 text-right font-bold text-[#0A2540] tabular-nums">{{ number_format((float) $review->requested_qty, 2) }}</td>
                                        <td class="px-4 py-3 text-right text-slate-600 tabular-nums">{{ number_format((float) $review->available_qty, 2) }}</td>
                                        <td class="px-4 py-3 text-right font-black text-[#E11D2E] tabular-nums">{{ number_format((float) $review->shortfall_qty, 2) }}</td>
                                    @endif
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $review->created_at->format('d M Y, h:i A') }}</td>
                                    <td class="px-4 py-3 min-w-[260px]">
                                        @if($review->isPending())
                                            <form method="POST" action="{{ route('offline-reviews.resolve', $review) }}" class="space-y-2">
                                                @csrf
                                                <input type="text" name="note" maxlength="500" placeholder="Note (optional) — e.g. godam se stock aa gaya"
                                                       class="w-full px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#00A651] focus:ring-2 focus:ring-green-200 outline-none bg-slate-50 focus:bg-white text-xs font-medium">
                                                <div class="flex gap-2">
                                                    <button type="submit"
                                                            class="px-3 py-2 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-xs font-black transition shadow-sm">
                                                        @switch($review->type)
                                                            @case('master_conflict') Offline Wali Tabdeeli Lagao @break
                                                            @case('return_excess') Zyada Maal Stock Mein Qabool Karen @break
                                                            @case('stock_return_excess') Zyada Stock Warehouse Layen @break
                                                            @case('adjustment_short') Note ke Sath Resolve @break
                                                            @default Stock Add karke Resolve
                                                        @endswitch
                                                    </button>
                                                </div>
                                            </form>
                                            <form method="POST" action="{{ route('offline-reviews.dismiss', $review) }}" class="mt-2 flex gap-2">
                                                @csrf
                                                <input type="text" name="note" required maxlength="500" placeholder="{{ $review->isMasterConflict() ? 'Server wali rehne dene ki wajah (zaroori)' : 'Dismiss ki wajah (zaroori)' }}"
                                                       class="flex-1 px-3 py-2 rounded-lg border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-2 focus:ring-red-200 outline-none bg-slate-50 focus:bg-white text-xs font-medium">
                                                <button type="submit"
                                                        class="px-3 py-2 rounded-lg bg-white border-2 border-[#E11D2E] text-[#E11D2E] hover:bg-red-50 text-xs font-black transition shrink-0">
                                                    {{ $review->isMasterConflict() ? 'Server Wali Rehne Do' : 'Dismiss' }}
                                                </button>
                                            </form>
                                        @else
                                            @if($review->status === 'resolved')
                                                <span class="px-3 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[10px] font-black uppercase tracking-wider">Resolved</span>
                                            @else
                                                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-black uppercase tracking-wider">Dismissed</span>
                                            @endif
                                            <div class="text-xs text-slate-500 mt-2">
                                                {{ $review->resolver?->name ?? '—' }}
                                                @if($review->resolved_at) • {{ $review->resolved_at->format('d M Y, h:i A') }} @endif
                                            </div>
                                            @if($review->note)
                                                <div class="text-xs text-slate-600 mt-1 bg-slate-50 border border-slate-100 rounded-lg px-2 py-1.5">{{ $review->note }}</div>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-4 py-3 border-t border-slate-100">
                    {{ $reviews->links() }}
                </div>
            @endif
        </div>

        <p class="text-xs text-slate-500 font-medium">
            Note: <strong>Resolve</strong> type ke hisaab se stock theek karta hai — sale/assignment ki kami par stock add, zyada return par maal stock mein qabool, zyada stock return par maal warehouse, aur adjustment farq par sirf note ke sath band.
            <strong>Dismiss</strong> par stock change nahi hota — sirf note ke sath review band hota hai. Asal record (sale/return/assignment) dono sooraton mein rehta hai.
        </p>
    </div>
</x-app-layout>
