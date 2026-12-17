<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Sync History — Offline Audit</h2>
                <p class="text-sm text-slate-500 mt-1">Kis user/device ne kab sync kiya, kitne records sync hue aur kaun se devices offline istemal ho rahe hain</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] to-[#123A62]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-slate-500">Aaj ke Sync Batches</p>
                    <h3 class="text-2xl font-black text-[#0A2540] mt-2">{{ $summary['batches_today'] }}</h3>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] to-[#123A62]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-slate-500">Aaj ke Records (Ops)</p>
                    <h3 class="text-2xl font-black text-[#0A2540] mt-2">{{ $summary['ops_today'] }}</h3>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#00A651] to-[#007A3D]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-[#00A651]">Aaj Sync Hue</p>
                    <h3 class="text-2xl font-black text-[#00A651] mt-2">{{ $summary['synced_today'] }}</h3>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#E11D2E] to-[#B80A1A]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-red-700">Aaj ke Errors</p>
                    <h3 class="text-2xl font-black text-[#E11D2E] mt-2">{{ $summary['errors_today'] }}</h3>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#B45309] to-[#92400E]"></div>
                <div class="p-5">
                    <p class="text-xs font-black uppercase tracking-widest text-amber-700">Registered Devices</p>
                    <h3 class="text-2xl font-black text-[#B45309] mt-2">{{ $summary['devices'] }}</h3>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('offline-sync-history.index') }}" class="bg-white rounded-2xl border border-slate-200 shadow-lg p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">User</label>
                    <select name="user_id" class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                        <option value="">Sab users</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected((string) $filters['user_id'] === (string) $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Source</label>
                    <select name="source" class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                        <option value="">Main + Driver dono</option>
                        <option value="main" @selected($filters['source'] === 'main')>Main System</option>
                        <option value="driver" @selected($filters['source'] === 'driver')>Driver App</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Date From</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                </div>
                <div>
                    <label class="text-xs font-black text-[#0A2540] uppercase tracking-wider">Date To</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-1 w-full px-3 py-2 rounded-lg border-2 border-slate-200 bg-slate-50 focus:bg-white focus:border-[#0A2540] outline-none text-sm font-medium">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white text-sm font-black transition shadow-sm">Filter</button>
                    <a href="{{ route('offline-sync-history.index') }}" class="px-4 py-2 rounded-lg bg-white border-2 border-slate-200 text-[#0A2540] text-sm font-black transition">Reset</a>
                </div>
            </div>
        </form>

        {{-- Sync Batches --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#00A651]"></div>
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="font-black text-[#0A2540]">Sync Batches</h3>
                <p class="text-xs text-slate-500 mt-0.5">Har batch ek sync ki koshish hai — records ki tadaad aur nateeja</p>
            </div>

            @if($logs->isEmpty())
                <div class="p-10 text-center">
                    <p class="font-black text-[#0A2540]">Abhi tak koi sync record nahi hai.</p>
                    <p class="text-sm text-slate-500 mt-1">Jab koi device offline kaam sync karega to yahan nazar aayega.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-left">
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Waqt</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">User</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Device</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Source</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Records</th>
                                <th class="px-4 py-3 font-black text-[#00A651] text-xs uppercase tracking-wider text-right">Sync</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider text-right">Duplicate</th>
                                <th class="px-4 py-3 font-black text-[#B45309] text-xs uppercase tracking-wider text-right">Review</th>
                                <th class="px-4 py-3 font-black text-[#E11D2E] text-xs uppercase tracking-wider text-right">Error</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($logs as $log)
                                <tr class="border-b border-slate-100 {{ $log->hasErrors() ? 'bg-red-50/50' : '' }}">
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                                    <td class="px-4 py-3 font-bold text-[#0A2540]">{{ $log->user?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $log->device_label ?: '—' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider whitespace-nowrap {{ $log->source === 'driver' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">{{ $log->sourceLabel() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-[#0A2540] tabular-nums">{{ $log->ops_count }}</td>
                                    <td class="px-4 py-3 text-right font-black text-[#00A651] tabular-nums">{{ $log->synced_count }}</td>
                                    <td class="px-4 py-3 text-right text-slate-600 tabular-nums">{{ $log->duplicate_count }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-[#B45309] tabular-nums">{{ $log->review_count }}</td>
                                    <td class="px-4 py-3 text-right font-black text-[#E11D2E] tabular-nums">{{ $log->error_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-3 border-t border-slate-100">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>

        {{-- Devices --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#B45309] to-[#92400E]"></div>
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="font-black text-[#0A2540]">Devices</h3>
                <p class="text-xs text-slate-500 mt-0.5">Offline istemal hone wale browsers/devices — aakhri rabta aur aakhri snapshot</p>
            </div>

            @if($devices->isEmpty())
                <div class="p-10 text-center">
                    <p class="font-black text-[#0A2540]">Abhi koi device register nahi hua.</p>
                    <p class="text-sm text-slate-500 mt-1">Device pehli dafa offline data lete hi yahan aa jayega.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-left">
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Device</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">User</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Source</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Aakhri Rabta</th>
                                <th class="px-4 py-3 font-black text-[#0A2540] text-xs uppercase tracking-wider">Aakhri Snapshot</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($devices as $device)
                                <tr class="border-b border-slate-100">
                                    <td class="px-4 py-3">
                                        <span class="font-bold text-[#0A2540]">{{ $device->label ?: 'Device' }}</span>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ \Illuminate\Support\Str::limit($device->device_id, 18) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $device->user?->name ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider whitespace-nowrap {{ $device->source === 'driver' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">{{ $device->sourceLabel() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $device->last_seen_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $device->last_snapshot_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <p class="text-xs text-slate-500 font-medium">
            Note: <strong>Review</strong> wale records Offline Reviews page par hain — wahan se stock theek karke resolve karein.
            <strong>Error</strong> wale records device mein mehfooz rehte hain aur agli sync par dobara try hote hain.
        </p>
    </div>
</x-app-layout>
