<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Offline Reports</h2>
                <p class="text-sm text-slate-500 mt-1">Device ke snapshot se bani estimate reports — asal final report sync ke baad server se banti hai</p>
            </div>
            <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white font-black text-sm transition shadow-md jt-mo-no-print">
                Print karen
            </button>
        </div>
    </x-slot>

    <div class="space-y-5 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl" id="jt-offline-reports-root">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg p-8 text-center" id="jt-offline-reports-loading">
            <p class="font-black text-[#0A2540]">Reports tayyar ho rahi hain…</p>
            <p class="text-sm text-slate-500 mt-1">Device ke snapshot se data parha ja raha hai.</p>
        </div>
        <div id="jt-offline-reports-body"></div>
    </div>

    @push('styles')
    <style>
        @media print {
            .jt-mo-no-print, #jt-main-offline-bar, header, aside, nav { display: none !important; }
            #jt-offline-reports-root { background: #fff !important; margin: 0 !important; padding: 0 !important; }
            .jt-mo-report-card { box-shadow: none !important; border: 1px solid #CBD5E1 !important; break-inside: avoid; }
        }
    </style>
    @endpush
</x-app-layout>
