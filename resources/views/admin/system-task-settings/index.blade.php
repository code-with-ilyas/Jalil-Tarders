<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">System Settings &amp; Automation</h2>
                <p class="text-sm text-slate-500 mt-1">Manage automated daily email reports, push alerts, database backups &amp; monthly stock snapshots</p>
            </div>

            <a href="{{ route('admin.system-task-settings.create') }}"
               class="inline-flex items-center justify-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black shadow-lg shadow-red-200 hover:-translate-y-0.5 text-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
                Add Scheduled Task
            </a>
        </div>
    </x-slot>

    @php
        $collection = $tasks->getCollection();
        $totalCount   = $tasks->total();
        $enabledCount = $collection->where('is_enabled', true)->count();
        $dailyCount   = $collection->where('frequency', 'daily')->count();
        $monthlyCount = $collection->where('frequency', 'monthly')->count();
    @endphp

    <div class="w-full mx-auto space-y-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl text-sm font-bold shadow-sm flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#00A651] shrink-0"></span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- 4 KPI SUMMARY CARDS --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 border-t-[3px] border-t-[#0A2540] p-4 sm:p-5 shadow-sm">
                <div class="text-[10px] font-black uppercase tracking-widest text-slate-500">Total Tasks</div>
                <div class="text-2xl sm:text-3xl font-black text-[#0A2540] mt-1 tabular-nums">{{ $totalCount }}</div>
                <div class="text-xs font-semibold text-slate-500 mt-1">Configured automation jobs</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 border-t-[3px] border-t-[#00A651] p-4 sm:p-5 shadow-sm">
                <div class="text-[10px] font-black uppercase tracking-widest text-[#00A651]">Active &amp; Enabled</div>
                <div class="text-2xl sm:text-3xl font-black text-[#00A651] mt-1 tabular-nums">{{ $enabledCount }}</div>
                <div class="text-xs font-semibold text-slate-500 mt-1">Running automatically on schedule</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 border-t-[3px] border-t-[#123A62] p-4 sm:p-5 shadow-sm">
                <div class="text-[10px] font-black uppercase tracking-widest text-slate-500">Daily Jobs</div>
                <div class="text-2xl sm:text-3xl font-black text-[#0A2540] mt-1 tabular-nums">{{ $dailyCount }}</div>
                <div class="text-xs font-semibold text-slate-500 mt-1">Every 24 hours</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 border-t-[3px] border-t-[#E11D2E] p-4 sm:p-5 shadow-sm">
                <div class="text-[10px] font-black uppercase tracking-widest text-[#E11D2E]">Monthly Jobs</div>
                <div class="text-2xl sm:text-3xl font-black text-[#0A2540] mt-1 tabular-nums">{{ $monthlyCount }}</div>
                <div class="text-xs font-semibold text-slate-500 mt-1">Scheduled by day of month</div>
            </div>
        </div>

        {{-- MAIN SCHEDULE TABLE CARD --}}
        <div class="bg-white shadow-lg rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#E11D2E] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-black text-white" style="color: #ffffff;">Automation Schedule Matrix</h3>
                    <p class="text-xs text-blue-200 mt-0.5">Edit any task time, frequency, status, or Daily Report recipient email below</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[11px] font-bold text-emerald-300">
                    <span class="w-2 h-2 rounded-full bg-[#00A651] animate-pulse"></span>
                    Dynamic Scheduler Synced
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-black uppercase tracking-wider text-[#0A2540]">
                            <th class="px-5 py-3.5 w-14 text-center">#</th>
                            <th class="px-5 py-3.5">Task &amp; System Command</th>
                            <th class="px-5 py-3.5">Frequency</th>
                            <th class="px-5 py-3.5">Run Time</th>
                            <th class="px-5 py-3.5">Timezone</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse($tasks as $task)
                            @php
                                $cmdMeta = match($task->command) {
                                    'send:daily-report-email'       => ['bg' => 'bg-emerald-50 text-[#00A651] border-emerald-200', 'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                                    'send:daily-report'             => ['bg' => 'bg-amber-50 text-amber-600 border-amber-200', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
                                    'backup:daily'                  => ['bg' => 'bg-blue-50 text-[#0A2540] border-blue-200', 'icon' => 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4'],
                                    'stock:generate-monthly-report' => ['bg' => 'bg-rose-50 text-[#E11D2E] border-rose-200', 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                                    default                         => ['bg' => 'bg-slate-100 text-[#0A2540] border-slate-200', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/90 transition">
                                <td class="px-5 py-4 text-center font-black text-xs text-slate-400 tabular-nums">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-start gap-3">
                                        <div class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 {{ $cmdMeta['bg'] }}">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $cmdMeta['icon'] }}" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-black text-[#0A2540] text-sm">{{ $task->name }}</div>
                                            <div class="mt-0.5">
                                                <span class="font-mono text-[11px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200">
                                                    {{ $task->command }}
                                                </span>
                                            </div>
                                            @if($task->command === 'send:daily-report-email')
                                                @php
                                                    $shownEmail = $task->recipient_email
                                                        ?: (\App\Models\SiteSetting::getForTenant($task->tenant_id)['daily_report_email'] ?? '')
                                                        ?: (\App\Models\SiteSetting::brandContext($task->tenant_id)['email'] ?? '');
                                                @endphp
                                                @if($shownEmail !== '')
                                                    <div class="inline-flex items-center gap-1.5 mt-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-[#007A3D]">
                                                        <span>✉ Recipient:</span>
                                                        <span>{{ $shownEmail }}</span>
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-extrabold {{ $task->frequency === 'monthly' ? 'bg-blue-50 text-[#0A2540] border border-blue-200' : 'bg-slate-100 text-[#0A2540] border border-slate-200' }}">
                                        {{ ucfirst($task->frequency) }}
                                    </span>
                                    @if($task->frequency === 'monthly')
                                        <div class="text-[11px] font-bold text-slate-500 mt-1">
                                            Day {{ $task->day_of_month ?: 1 }} of month
                                        </div>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#0A2540]/5 border border-[#0A2540]/15 text-[#0A2540] font-black text-sm tabular-nums">
                                        {{ \Carbon\Carbon::parse($task->run_time)->format('h:i A') }}
                                    </div>
                                    <div class="text-[11px] font-mono text-slate-400 mt-1">
                                        24h: {{ substr($task->run_time, 0, 5) }}
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="text-xs font-bold text-slate-600">{{ $task->timezone }}</span>
                                </td>

                                <td class="px-5 py-4 text-center">
                                    @if($task->is_enabled)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-green-50 border border-green-200 text-[#007A3D] text-xs font-black">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#00A651]"></span>
                                            Enabled
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-50 border border-red-200 text-[#E11D2E] text-xs font-black">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#E11D2E]"></span>
                                            Disabled
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.system-task-settings.edit', $task) }}"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white font-bold text-xs transition shadow-sm">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="{{ route('admin.system-task-settings.destroy', $task) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this scheduled task?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl border border-red-200 bg-red-50 text-[#E11D2E] hover:bg-[#E11D2E] hover:text-white font-bold text-xs transition">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <div class="font-black text-base text-[#0A2540]">No scheduled tasks found</div>
                                    <p class="text-xs text-slate-500 mt-1">Click "+ Add Scheduled Task" to create your first automation rule.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($tasks->hasPages())
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $tasks->links() }}
                </div>
            @endif
        </div>

        @role('Super Admin')


        {{-- PORTAL SECURITY CODE CARD (Super Admin only) --}}
        <div class="bg-white shadow-lg rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#E11D2E] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-black text-white" style="color: #ffffff;">Portal Pre-Login Security Code</h3>
                    <p class="text-xs text-blue-200 mt-0.5">Home page se Login page open karne ke liye required security code</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[11px] font-black text-emerald-300">
                    {{ \App\Models\SiteSetting::isPortalSecurityEnabled() ? 'Protection Active' : 'Protection Disabled' }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.system-task-settings.portal-security') }}" class="p-6" x-data="{ showCode: false }">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-2">Security Gate</label>
                        <label class="flex items-center gap-3 px-4 py-3 rounded-xl border-2 border-slate-200 bg-slate-50 cursor-pointer">
                            <input type="hidden" name="portal_security_enabled" value="0">
                            <input type="checkbox" name="portal_security_enabled" value="1"
                                   {{ \App\Models\SiteSetting::isPortalSecurityEnabled() ? 'checked' : '' }}
                                   class="w-5 h-5 rounded accent-[#00A651]">
                            <span class="text-sm font-bold text-[#0A2540]">Require Code Before Login</span>
                        </label>
                    </div>

                    <div>
                        <label for="sys_portal_code" class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-2">Security Code</label>
                        <div class="relative">
                            <input :type="showCode ? 'text' : 'password'"
                                   id="sys_portal_code"
                                   name="portal_security_code"
                                   value="" placeholder="Naya code likhen — khali chhoda to purana code rahega"
                                   minlength="4"
                                   class="w-full pr-16 px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-[#E11D2E] outline-none bg-slate-50 focus:bg-white text-sm font-bold text-[#0A2540]">
                            <button type="button" @click="showCode = !showCode"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-black text-[#0A2540] hover:text-[#E11D2E]">
                                <span x-text="showCode ? 'Hide' : 'Show'"></span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <button type="submit"
                                class="w-full bg-[#00A651] hover:bg-[#007A3D] text-white px-5 py-3 rounded-xl font-black text-sm transition shadow-md shadow-green-200">
                            Save Security Code
                        </button>
                    </div>
                </div>
            </form>
        </div>

        @endrole


        {{-- CRON DEPLOYMENT REFERENCE STRIP --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-black uppercase tracking-wider text-[#0A2540] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#00A651]"></span>
                    Local PC Automation (Laragon / Windows)
                </div>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                    Any time or email edited here updates immediately via the minute-by-minute Windows Task Scheduler (<span class="font-mono font-bold text-[#0A2540]">JalilTraders-Laravel-Scheduler</span>).
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-black uppercase tracking-wider text-[#0A2540] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#E11D2E]"></span>
                    Live cPanel Server Cron Command
                </div>
                <div class="mt-2 px-3 py-2 rounded-xl bg-slate-900 text-emerald-300 font-mono text-[11px] overflow-x-auto whitespace-nowrap">
                    * * * * * /usr/local/bin/php /home/USER/public_html/artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
