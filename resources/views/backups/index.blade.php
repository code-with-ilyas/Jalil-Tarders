@php
    $formatBytes = function ($bytes) {
        $bytes = (float) ($bytes ?? 0);
        if ($bytes <= 0) {
            return '0 Bytes';
        }
        $units = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        $power = min(floor(log($bytes, 1024)), count($units) - 1);
        return round($bytes / pow(1024, $power), 2) . ' ' . $units[$power];
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Auto Backup System</h2>
                <p class="text-sm text-slate-500 mt-1">Automated • Secure • Reliable Database Backups</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('create backups')
                <form action="{{ route('backups.runNow') }}" method="POST" class="inline-block" onsubmit="return confirm('Abhi naya backup banana hai?')">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-4 py-2.5 rounded-xl font-bold text-sm transition shadow-sm">
                        Backup Now
                    </button>
                </form>
                @endcan
                <a href="{{ route('admin.system-task-settings.index') }}"
                   class="inline-flex items-center gap-2 bg-[#0A2540] hover:bg-[#123A62] text-white px-4 py-2.5 rounded-xl font-bold text-sm transition shadow-sm">
                    Schedule Settings
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        {{-- Success Message --}}
        @if(session('success'))
        <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-lg font-semibold text-sm flex items-start gap-2">
            <svg class="w-5 h-5 shrink-0 text-[#00A651]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        {{-- Error Message --}}
        @if(session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg font-semibold text-sm flex items-start gap-2">
            <svg class="w-5 h-5 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        {{-- Info Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Total Backups</div>
                <div class="text-2xl font-black text-[#0A2540] tabular-nums">{{ $totalBackups ?? $backups->total() }}</div>
                <div class="text-[10px] font-semibold text-gray-400 mt-1">Total size: {{ $formatBytes($totalStorageBytes ?? 0) }}</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest mb-1">Latest Backup</div>
                <div class="text-lg font-black text-[#0A2540]">
                    {{ isset($lastBackup) && $lastBackup ? $lastBackup->created_at->format('d M, Y') : 'None yet' }}
                </div>
                <div class="text-[10px] font-semibold text-gray-400 mt-1">
                    {{ isset($lastBackup) && $lastBackup ? $lastBackup->created_at->diffForHumans() : 'Scheduled automatically' }}
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-red-700 uppercase tracking-widest mb-1">Auto Schedule</div>
                @if(!empty($backupSchedule) && $backupSchedule->is_enabled)
                    <div class="text-lg font-black text-[#0A2540]">
                        {{ ucfirst($backupSchedule->frequency) }} · {{ \Carbon\Carbon::parse($backupSchedule->run_time)->format('h:i A') }}
                    </div>
                    <div class="text-[10px] font-semibold text-[#00A651] mt-1">Active in System Settings</div>
                @else
                    <div class="text-lg font-black text-[#0A2540]">Manual / Not Set</div>
                    <div class="text-[10px] font-semibold text-gray-400 mt-1">
                        <a href="{{ route('admin.system-task-settings.index') }}" class="underline hover:text-[#E11D2E]">Configure in System Settings →</a>
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 border-t-[3px] border-t-[#123A62] shadow-sm">
                <div class="text-[10px] font-black text-[#0A2540] uppercase tracking-widest mb-1">Storage Location</div>
                <div class="text-sm font-black text-[#0A2540] break-all">storage/app/backups</div>
                <div class="text-[10px] font-semibold text-gray-400 mt-1">Local SQL snapshot</div>
            </div>

        </div>

        {{-- Backups Table --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">

            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>

            <div class="p-4 sm:p-5 border-b border-slate-200">
                <h3 class="font-black text-[#0A2540] text-lg">Backup History</h3>
                <p class="text-xs text-gray-500 mt-1">All automatic and manual backups. Click to download or restore.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-black text-white uppercase tracking-wider">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-black text-white uppercase tracking-wider">File Name</th>
                            <th class="px-6 py-3 text-left text-xs font-black text-white uppercase tracking-wider">Size</th>
                            <th class="px-6 py-3 text-left text-xs font-black text-white uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-black text-white uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>


                    <tbody class="bg-white divide-y divide-slate-100">

                        @forelse($backups as $backup)

                        <tr class="hover:bg-slate-50 transition">

                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-800">
                                {{ $backup->created_at->format('d M, Y') }}
                                <div class="text-xs text-gray-500">
                                    {{ $backup->created_at->format('h:i A') }}
                                </div>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-[#0A2540]">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-[#0A2540]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"></path>
                                    </svg>

                                    {{ $backup->file_name }}
                                </div>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-700 tabular-nums">
                                {{ $formatBytes($backup->file_size) }}
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-xs">
                                @if($backup->file_exists ?? false)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-green-50 text-[#00A651] border border-green-200 font-black">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#00A651]"></span>
                                        Available
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-red-50 text-[#E11D2E] border border-red-200 font-black">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#E11D2E]"></span>
                                        Missing File
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    {{-- View Button --}}
                                    <a href="{{ route('backups.show', $backup->id) }}"
                                        class="inline-flex items-center gap-1 bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white px-3 py-1.5 rounded-lg font-bold text-xs transition">

                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>

                                        View
                                    </a>

                                    @if($backup->file_exists ?? false)
                                        @canany(['create backups', 'restore backups'])
                                        {{-- Download Button --}}
                                        <a href="{{ route('backups.download', $backup->id) }}"
                                            class="inline-flex items-center gap-1 bg-blue-100 text-blue-700 border border-blue-300 hover:bg-blue-600 hover:text-white px-3 py-1.5 rounded-lg font-bold text-xs transition">

                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                            </svg>

                                            Download
                                        </a>
                                        @endcanany

                                        @can('restore backups')
                                        {{-- Restore Button --}}
                                        <form action="{{ route('backups.restore', $backup->id) }}"
                                            method="POST"
                                            class="inline-block"
                                            onsubmit="return confirm('WARNING: Restoring this backup will OVERWRITE all current database data. Are you sure?')">

                                            @csrf

                                            <button type="submit"
                                                class="inline-flex items-center gap-1 bg-orange-500 hover:bg-orange-600 text-white px-3 py-1.5 rounded-lg font-bold text-xs transition">

                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 014.582 9m0 0H9m11 11v-5h-.581a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                                </svg>

                                                Restore
                                            </button>
                                        </form>
                                        @endcan
                                    @endif

                                    @can('delete backups')
                                    {{-- Delete Button --}}
                                    <form action="{{ route('backups.destroy', $backup->id) }}"
                                        method="POST"
                                        class="inline-block"
                                        onsubmit="return confirm('Are you sure you want to permanently delete this backup? This action cannot be undone.');">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="inline-flex items-center gap-1 bg-red-600 hover:bg-[#B80A1A] text-white px-3 py-1.5 rounded-lg font-bold text-xs transition">

                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 7h12m-10 0V5a1 1 0 011-1h4a1 1 0 011 1v2m-7 0l1 13h8l1-13M10 11v5m4-5v5"></path>
                                            </svg>

                                            Delete
                                        </button>
                                    </form>
                                    @endcan
                                </div>
                            </td>

                        </tr>

                        @empty

                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">

                                <svg class="w-16 h-16 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"></path>
                                </svg>

                                <p class="text-gray-500 font-bold">No backups found</p>
                                <p class="text-gray-400 text-sm mt-1">
                                    Automatic backups will appear here according to your System Schedule
                                </p>

                            </td>
                        </tr>

                        @endforelse

                    </tbody>

                </table>
            </div>
            @if($backups->hasPages())
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
                    {{ $backups->links() }}
                </div>
            @endif
        </div>

        {{-- Info Footer --}}
        <div class="bg-white border border-slate-200 rounded-xl p-4 text-xs text-slate-600">
            <div class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-[#0A2540] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div>
                    <span class="font-bold text-[#0A2540]">Backup Storage Note:</span>
                    Daily automatic aur manual backups <code class="px-1.5 py-0.5 rounded bg-slate-100 text-[#0A2540] font-mono">storage/app/backups</code> mein save hote hain. Restore karne se pehle latest copy download karna mehfooz rehta hai.
                </div>
            </div>
        </div>

    </div>
</x-app-layout>