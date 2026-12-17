<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Super Admin Control Center</h2>
                <p class="text-sm text-slate-500 mt-1">Platform-wide client tenants, branches, subscriptions &amp; white-label SaaS overview</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.backup') }}"
                   class="inline-flex items-center gap-2 bg-[#0A2540] hover:bg-[#123A62] text-white px-4 py-2.5 rounded-xl font-bold text-sm transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Download Backup
                </a>
                <a href="{{ route('admin.tenants.index') }}"
                   class="inline-flex items-center gap-2 bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-5 py-2.5 rounded-xl font-black text-sm transition shadow-lg shadow-red-200 hover:-translate-y-0.5">
                    + Add / Manage Clients
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm">
                {{ session('success') }}
            </div>
        @endif

        {{-- SaaS KPIs Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Total Clients</div>
                <div class="text-3xl font-black text-[#0A2540] mt-1 tabular-nums">{{ $totalClients }}</div>
                <div class="text-xs font-bold mt-2 flex items-center gap-2">
                    <span class="text-[#00A651]">{{ $activeClients }} Active</span>
                    <span class="text-slate-300">•</span>
                    <span class="text-[#E11D2E]">{{ $suspendedClients }} Suspended</span>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#123A62] shadow-sm">
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Single vs Multi Branch</div>
                <div class="text-2xl font-black text-[#0A2540] mt-1 tabular-nums">
                    {{ $singleBranchCount }} <span class="text-slate-300 font-normal">/</span> {{ $multiBranchCount }}
                </div>
                <div class="text-xs text-slate-500 font-semibold mt-2">Single-Branch vs Multi-Branch</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest">Total Branches</div>
                <div class="text-3xl font-black text-[#0A2540] mt-1 tabular-nums">{{ $totalBranches }}</div>
                <div class="text-xs text-slate-500 font-semibold mt-2">Stations / Locations</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm">
                <div class="text-[10px] font-black text-[#E11D2E] uppercase tracking-widest">Total Tenant Users</div>
                <div class="text-3xl font-black text-[#0A2540] mt-1 tabular-nums">{{ $totalTenantUsers }}</div>
                <div class="text-xs text-slate-500 font-semibold mt-2">Across all client accounts</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-[#00A651] uppercase tracking-widest">Subscription Revenue</div>
                <div class="text-2xl font-black text-[#00A651] mt-1 tabular-nums">Rs. {{ number_format($totalRevenue, 0) }}</div>
                <div class="text-xs text-slate-500 font-semibold mt-2">Recorded subscriptions</div>
            </div>
        </div>

        {{-- Expiring & 7-Day Grace Period Alerts --}}
        @if($graceAlerts->isNotEmpty() || $expiringSoonAlerts->isNotEmpty() || $expiredAlerts->isNotEmpty())
        <div class="bg-white rounded-2xl border border-red-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#E11D2E] to-amber-500"></div>
            <div class="p-5">
                <div class="flex items-center justify-between flex-wrap gap-2 mb-3">
                    <h3 class="font-black text-base text-[#0A2540]">Subscription &amp; 7-Day Grace Period Alerts</h3>
                    <span class="px-3 py-1 rounded-full bg-red-50 text-[#E11D2E] border border-red-200 text-[11px] font-black uppercase">
                        {{ $graceAlerts->count() + $expiringSoonAlerts->count() + $expiredAlerts->count() }} Attention Needed
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($graceAlerts as $t)
                        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-black text-sm text-[#0A2540] truncate">{{ $t->name }}</div>
                                <div class="text-xs font-bold text-amber-800 mt-0.5">
                                    In 7-Day Grace Period (Ends {{ $t->graceEndsAt()?->format('d M Y') }})
                                </div>
                            </div>
                            <a href="{{ route('admin.tenants.index') }}" class="px-3 py-1.5 rounded-lg bg-[#0A2540] text-white text-xs font-bold shrink-0">Renew</a>
                        </div>
                    @endforeach

                    @foreach($expiringSoonAlerts as $t)
                        <div class="p-3.5 rounded-xl bg-blue-50 border border-slate-200 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-black text-sm text-[#0A2540] truncate">{{ $t->name }}</div>
                                <div class="text-xs font-bold text-[#0A2540] mt-0.5">
                                    Expiring {{ $t->subscription_expires_at?->format('d M Y') }}
                                </div>
                            </div>
                            <a href="{{ route('admin.tenants.index') }}" class="px-3 py-1.5 rounded-lg bg-[#00A651] text-white text-xs font-bold shrink-0">Manage</a>
                        </div>
                    @endforeach

                    @foreach($expiredAlerts as $t)
                        <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-black text-sm text-[#0A2540] truncate">{{ $t->name }}</div>
                                <div class="text-xs font-bold text-[#E11D2E] mt-0.5">
                                    Expired (Grace ended {{ $t->graceEndsAt()?->format('d M Y') }})
                                </div>
                            </div>
                            <a href="{{ route('admin.tenants.index') }}" class="px-3 py-1.5 rounded-lg bg-[#E11D2E] text-white text-xs font-bold shrink-0">Renew</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- Offline Master Toggles: Driver Offline + Main Offline (dono alag alag) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

            {{-- Driver Offline App (PWA & Auto-Sync) Master Toggle --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#00A651] to-[#E11D2E]"></div>
                <div class="p-5 flex flex-col gap-4 h-full">
                    <div class="space-y-1 min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-black text-base text-[#0A2540]">Driver Offline (PWA &amp; Auto-Sync)</h3>
                            @if($offlinePwaEnabled)
                                <span class="px-3 py-0.5 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[10px] font-black uppercase tracking-wider">
                                    Enabled (ON)
                                </span>
                            @else
                                <span class="px-3 py-0.5 rounded-full bg-red-50 text-[#E11D2E] border border-red-200 text-[10px] font-black uppercase tracking-wider">
                                    Disabled (OFF)
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-600 font-medium">
                            Jab yeh option <strong>ON</strong> ho ga tabhi drivers mobile me app install, bina internet (offline) billing/payment save aur net aane par auto-upload use kar sakeinge. <strong>OFF</strong> hone par driver offline mode completely band rehta hai.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.toggle-offline-pwa') }}" class="shrink-0">
                        @csrf
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl font-black text-xs text-white transition shadow-md {{ $offlinePwaEnabled ? 'bg-[#E11D2E] hover:bg-[#B80A1A]' : 'bg-[#00A651] hover:bg-[#007A3D]' }}"
                                style="background-color: {{ $offlinePwaEnabled ? '#E11D2E' : '#00A651' }};">
                            {{ $offlinePwaEnabled ? 'Turn OFF Driver Offline' : 'Turn ON Driver Offline' }}
                        </button>
                    </form>
                </div>
            </div>

            {{-- Main Offline (POS & Office Sync) Master Toggle --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#00A651]"></div>
                <div class="p-5 flex flex-col gap-4 h-full">
                    <div class="space-y-1 min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-black text-base text-[#0A2540]">Main Offline (POS &amp; Office Sync)</h3>
                            @if($mainOfflineEnabled)
                                <span class="px-3 py-0.5 rounded-full bg-green-50 text-[#00A651] border border-green-200 text-[10px] font-black uppercase tracking-wider">
                                    Enabled (ON)
                                </span>
                            @else
                                <span class="px-3 py-0.5 rounded-full bg-red-50 text-[#E11D2E] border border-red-200 text-[10px] font-black uppercase tracking-wider">
                                    Disabled (OFF)
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-600 font-medium">
                            Main system (counter POS / office) ke liye offline billing. Yeh global toggle <strong>ON</strong> karne ke sath har client ke liye uske modules mein <strong>Offline Mode</strong> bhi ON karna hoga — main offline sirf tab chalta hai jab <strong>dono ON</strong> hon. Stock kam parne par sale record ho jati hai aur kami client ke Admin Review mein jati hai.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.toggle-main-offline-pwa') }}" class="shrink-0">
                        @csrf
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl font-black text-xs text-white transition shadow-md {{ $mainOfflineEnabled ? 'bg-[#E11D2E] hover:bg-[#B80A1A]' : 'bg-[#00A651] hover:bg-[#007A3D]' }}"
                                style="background-color: {{ $mainOfflineEnabled ? '#E11D2E' : '#00A651' }};">
                            {{ $mainOfflineEnabled ? 'Turn OFF Main Offline' : 'Turn ON Main Offline' }}
                        </button>
                    </form>
                </div>
            </div>

        </div>

        {{-- Recent Registered Clients --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1 bg-gradient-to-r from-[#0A2540] via-[#123A62] to-[#E11D2E]"></div>
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h3 class="font-black text-lg text-[#0A2540]">Recent Registered Clients</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Quick overview and instant Activate / Suspend controls</p>
                </div>
                <a href="{{ route('admin.settings.index') }}"
                   class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-[#0A2540] text-[#0A2540] hover:text-white font-bold text-xs transition">
                    Customize Home Page &amp; Branding →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                        <tr>
                            <th class="px-5 py-3.5 text-[11px] font-black uppercase tracking-wider">Company / Owner</th>
                            <th class="px-5 py-3.5 text-[11px] font-black uppercase tracking-wider">Mode &amp; Branches</th>
                            <th class="px-5 py-3.5 text-[11px] font-black uppercase tracking-wider">Users</th>
                            <th class="px-5 py-3.5 text-[11px] font-black uppercase tracking-wider">Subscription</th>
                            <th class="px-5 py-3.5 text-[11px] font-black uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3.5 text-[11px] font-black uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentTenants as $tenant)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-4">
                                <div class="font-black text-[#0A2540]">{{ $tenant->name }}</div>
                                <div class="text-xs text-slate-500">{{ $tenant->owner_name }} · {{ $tenant->email }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-black uppercase {{ $tenant->isMultiBranch() ? 'bg-blue-50 text-[#0A2540] border border-slate-200' : 'bg-slate-100 text-slate-700' }}">
                                    {{ ucfirst($tenant->mode) }}
                                </span>
                                <span class="text-xs font-bold text-slate-600 ml-1">
                                    {{ $tenant->branches_count }} / {{ $tenant->branchLimitLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-4 font-bold text-[#0A2540] tabular-nums">
                                {{ $tenant->users_count }}
                            </td>
                            <td class="px-5 py-4 text-xs">
                                @if($tenant->isLifetime())
                                    <span class="font-black text-[#00A651]">Lifetime</span>
                                @else
                                    <div class="font-bold text-[#0A2540]">Expires {{ $tenant->subscription_expires_at?->format('d M Y') ?? 'N/A' }}</div>
                                    <div class="text-[11px] text-slate-400">Grace: {{ $tenant->grace_days }} days</div>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @php $status = $tenant->statusLabel(); @endphp
                                <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-black uppercase
                                    {{ $status === 'ACTIVE' || $status === 'LIFETIME' ? 'bg-green-50 text-[#00A651] border border-green-200' : ($status === 'SUSPENDED' || $status === 'EXPIRED' ? 'bg-red-50 text-[#E11D2E] border border-red-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                    {{ $status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.settings.index', ['tenant_id' => $tenant->id]) }}"
                                       class="px-3 py-1.5 rounded-lg bg-blue-50 text-[#0A2540] border border-slate-200 hover:bg-[#123A62] hover:text-white font-bold text-xs transition">
                                        CMS
                                    </a>
                                    <form method="POST" action="{{ route('admin.tenants.toggle', $tenant) }}">
                                        @csrf
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg font-bold text-xs transition {{ $tenant->is_active ? 'bg-red-50 text-[#E11D2E] border border-red-200 hover:bg-[#E11D2E] hover:text-white' : 'bg-[#00A651] text-white hover:bg-[#007A3D]' }}">
                                            {{ $tenant->is_active ? 'Suspend' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500 font-semibold">
                                No client tenants registered yet. Click "+ Add / Manage Clients" to create your first client.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
