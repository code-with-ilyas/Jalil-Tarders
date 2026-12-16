<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Activity Log</h2>
                <p class="text-sm text-slate-500 mt-1">System mein kis ne, kab, kya change kiya — tamam record yahan hai.</p>
            </div>
            <a href="{{ route('dashboard') }}"
               class="px-5 py-2.5 rounded-xl border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 font-bold transition text-sm">
                ← Dashboard
            </a>
        </div>
    </x-slot>

    <div class="space-y-4 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Filters --}}
        <form method="GET" action="{{ route('activity-logs.index') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div>
                    <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">User</label>
                    <select name="causer_id" class="mt-1 w-full px-3 py-2 border-2 border-slate-200 focus:border-[#E11D2E] outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                        <option value="">All Users</option>
                        @foreach($causers as $causer)
                            <option value="{{ $causer->id }}" {{ (string) request('causer_id') === (string) $causer->id ? 'selected' : '' }}>{{ $causer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Action</label>
                    <select name="action" class="mt-1 w-full px-3 py-2 border-2 border-slate-200 focus:border-[#E11D2E] outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                        <option value="">All Actions</option>
                        @foreach($actions as $action)
                            <option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>{{ ucfirst($action) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Module</label>
                    <select name="model_type" class="mt-1 w-full px-3 py-2 border-2 border-slate-200 focus:border-[#E11D2E] outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                        <option value="">All Modules</option>
                        @foreach($modelTypes as $modelType)
                            <option value="{{ $modelType }}" {{ request('model_type') === $modelType ? 'selected' : '' }}>{{ class_basename($modelType) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                           class="mt-1 w-full px-3 py-2 border-2 border-slate-200 focus:border-[#E11D2E] outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-500 uppercase tracking-widest">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}"
                           class="mt-1 w-full px-3 py-2 border-2 border-slate-200 focus:border-[#E11D2E] outline-none rounded-xl font-semibold bg-slate-50 focus:bg-white text-gray-900 text-sm">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="px-5 py-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white rounded-xl font-black text-sm transition shadow-md">Filter</button>
                    <a href="{{ route('activity-logs.index') }}" class="px-4 py-2 border-2 border-slate-200 text-[#0A2540] hover:bg-gray-50 rounded-xl font-bold text-sm transition">Reset</a>
                </div>
            </div>
        </form>

        {{-- Logs Table --}}
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Date / Time</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">User</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Action</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Module</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Record</th>
                            <th class="px-4 py-3 text-left text-[10px] font-black uppercase tracking-widest">Changes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($logs as $log)
                            <tr class="hover:bg-slate-50 transition align-top">
                                <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                                    <div class="font-semibold">{{ $log->created_at->format('d M, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $log->created_at->format('h:i A') }}</div>
                                </td>
                                <td class="px-4 py-3 font-bold text-sm text-[#0A2540]">{{ $log->causer_name ?? 'System' }}</td>
                                <td class="px-4 py-3">
                                    @php
                                        $actionClass = match($log->action) {
                                            'created' => 'bg-green-50 text-[#00A651] border-green-200',
                                            'deleted' => 'bg-red-50 text-red-600 border-red-200',
                                            default => 'bg-blue-50 text-[#0A2540] border-slate-200',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider border {{ $actionClass }}">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-bold text-sm text-gray-900">{{ class_basename($log->model_type) }}</td>
                                <td class="px-4 py-3 text-xs font-mono text-gray-600">#{{ $log->record_id ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600 max-w-md">
                                    @php
                                        $changes = [];
                                        $old = is_array($log->old_values) ? $log->old_values : [];
                                        $new = is_array($log->new_values) ? $log->new_values : [];
                                        foreach ($new as $key => $value) {
                                            if (in_array($key, ['updated_at', 'created_at'], true)) continue;
                                            $oldVal = $old[$key] ?? null;
                                            if ($log->action === 'updated' && (string) $oldVal === (string) $value) continue;
                                            $changes[] = $key . ': ' . ($log->action === 'updated' ? ((is_scalar($oldVal) ? $oldVal : '—') . ' → ') : '') . (is_scalar($value) ? $value : json_encode($value));
                                        }
                                    @endphp
                                    @if(!empty($changes))
                                        <div class="space-y-0.5">
                                            @foreach(array_slice($changes, 0, 6) as $change)
                                                <div class="truncate" title="{{ $change }}">{{ $change }}</div>
                                            @endforeach
                                            @if(count($changes) > 6)
                                                <div class="text-slate-400 font-semibold">+ {{ count($changes) - 6 }} aur changes…</div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-gray-400 italic">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <div class="text-lg font-black text-gray-500">Koi activity record nahi mila</div>
                                    <p class="text-sm text-gray-400 mt-1">Filter badal kar dobara dekhein.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
