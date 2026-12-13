<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Add Scheduled Task</h2>
                <p class="text-sm text-slate-500 mt-1">Configure automated execution time, frequency &amp; notification settings</p>
            </div>

            <a href="{{ route('admin.system-task-settings.index') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border-2 border-slate-200 bg-white text-[#0A2540] hover:bg-slate-50 font-bold transition text-sm">
                ← Back to Schedule
            </a>
        </div>
    </x-slot>

    <div class="w-full max-w-5xl mx-auto bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="bg-white shadow-lg rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#00A651] flex items-center justify-between gap-3">
                <div>
                    <h3 class="font-black text-base text-white" style="color: #ffffff;">New Automation Rule</h3>
                    <p class="text-xs text-blue-200 mt-0.5">Select the system job, execution clock time &amp; active status</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[11px] font-bold text-emerald-300">
                    Create Mode
                </span>
            </div>

            <div class="p-6 sm:p-8">
                @include('admin.system-task-settings.form', [
                    'task' => null,
                    'action' => route('admin.system-task-settings.store'),
                    'method' => 'POST'
                ])
            </div>
        </div>
    </div>
</x-app-layout>
