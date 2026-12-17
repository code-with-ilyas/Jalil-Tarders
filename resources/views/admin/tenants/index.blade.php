<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-[#0A2540] tracking-tight">Clients &amp; Subscriptions</h2>
                <p class="text-sm text-slate-500 mt-1">
                    Section-wise tenant onboarding, branch limits, billing plans &amp; white-label module control
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.settings.index') }}"
                   class="inline-flex items-center gap-2 bg-white hover:bg-slate-50 text-[#0A2540] border border-slate-300 px-4 py-2.5 rounded-xl font-bold text-sm transition shadow-sm">
                    Platform &amp; CMS Settings
                </a>
                <a href="{{ route('admin.dashboard') }}"
                   class="inline-flex items-center gap-2 bg-[#0A2540] hover:bg-[#123A62] text-white px-4 py-2.5 rounded-xl font-bold text-sm transition shadow-sm">
                    ← Super Admin Dashboard
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl"
         x-data="{
            mode: 'single',
            subType: 'lifetime',
            showCreateForm: {{ $errors->any() ? 'true' : 'true' }},
            toggleModuleGroup(containerId, checked) {
                const container = document.getElementById(containerId);
                if (!container) return;
                container.querySelectorAll('input[type=checkbox]').forEach(cb => cb.checked = checked);
            }
         }">

        @if(session('success'))
            <div class="bg-green-50 border-l-4 border-[#00A651] text-green-800 px-4 py-3 rounded-xl font-semibold text-sm shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-xl text-sm font-semibold shadow-sm">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ═════════════ TOP SAAS DIRECTORY KPI STRIP ═════════════ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#0A2540] shadow-sm">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Clients</div>
                <div class="text-3xl font-black text-[#0A2540] mt-1 tabular-nums">{{ $stats['total'] ?? $tenants->total() }}</div>
                <div class="text-xs font-bold mt-2 text-slate-500">Registered SaaS Accounts</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#00A651] shadow-sm">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Active &amp; Suspended</div>
                <div class="text-3xl font-black text-[#00A651] mt-1 tabular-nums">
                    {{ $stats['active'] ?? 0 }}
                    <span class="text-sm font-bold text-[#E11D2E]">/ {{ $stats['suspended'] ?? 0 }} Susp.</span>
                </div>
                <div class="text-xs font-semibold text-slate-500 mt-2">Real-time access enforcement</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#123A62] shadow-sm">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Branch Topology</div>
                <div class="text-2xl font-black text-[#0A2540] mt-1 tabular-nums">
                    {{ $stats['single'] ?? 0 }} <span class="text-xs font-bold text-slate-400">Single</span>
                    · {{ $stats['multiple'] ?? 0 }} <span class="text-xs font-bold text-[#00A651]">Multi</span>
                </div>
                <div class="text-xs font-semibold text-slate-500 mt-2">Single vs multi-branch licenses</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 border-t-[3px] border-t-[#E11D2E] shadow-sm flex flex-col justify-between">
                <div>
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Lifetime Plans</div>
                    <div class="text-3xl font-black text-[#0A2540] mt-1 tabular-nums">{{ $stats['lifetime'] ?? 0 }}</div>
                </div>
                <button type="button" @click="showCreateForm = !showCreateForm"
                        class="mt-2 w-full text-center px-3 py-1.5 rounded-xl bg-[#E11D2E] hover:bg-[#B80A1A] text-white text-xs font-black transition shadow-sm">
                    <span x-text="showCreateForm ? '− Hide Onboarding Form' : '+ New Client Account'"></span>
                </button>
            </div>
        </div>

        {{-- ═════════════ SECTION-WISE CLIENT ONBOARDING WIZARD ═════════════ --}}
        <div x-show="showCreateForm" x-transition class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#E11D2E] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-black text-lg text-white" style="color: #ffffff;">+ Onboard New White-Label Client</h3>
                    <p class="text-xs text-blue-200 mt-0.5">Atomic 4-section setup: Company, Primary Branch, Owner Login, Subscription &amp; Modules</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#00A651]/20 text-emerald-200 border border-emerald-400/30 text-[11px] font-black uppercase tracking-wider">
                    DB Transaction Safe
                </span>
            </div>

            <form method="POST" action="{{ route('admin.tenants.store') }}" enctype="multipart/form-data" class="p-6 space-y-6">
                @csrf

                {{-- SECTION 1: COMPANY & OWNER IDENTITY --}}
                <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-50/50">
                    <div class="px-4 py-2.5 bg-[#123A62] text-white flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-[#E11D2E] text-white font-black text-xs flex items-center justify-center">1</span>
                            <h4 class="font-black text-sm text-white" style="color: #ffffff;">Company, Branch &amp; Owner Identity</h4>
                        </div>
                        <span class="text-[11px] font-semibold text-blue-200">Required Account Credentials</span>
                    </div>
                    <div class="p-5 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Company Name *</label>
                                <input type="text" name="company_name" value="{{ old('company_name') }}" required
                                       placeholder="e.g. Al-Noor Distributors"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-[#E11D2E] outline-none text-sm font-semibold text-[#0A2540]">
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Owner Name *</label>
                                <input type="text" name="owner_name" value="{{ old('owner_name') }}" required
                                       placeholder="e.g. Muhammad Ali"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-[#E11D2E] outline-none text-sm font-semibold text-[#0A2540]">
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Initial Branch Name</label>
                                <input type="text" name="branch_name" value="{{ old('branch_name', 'Main Branch') }}"
                                       placeholder="Main Branch"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-[#E11D2E] outline-none text-sm font-semibold text-[#0A2540]">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Owner Login Email *</label>
                                <input type="email" name="email" value="{{ old('email') }}" required
                                       placeholder="owner@company.com"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-[#E11D2E] outline-none text-sm font-semibold text-[#0A2540]">
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Phone / WhatsApp</label>
                                <input type="text" name="phone" value="{{ old('phone') }}"
                                       placeholder="+92 300 0000000"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-[#E11D2E] outline-none text-sm font-semibold text-[#0A2540]">
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Owner Password *</label>
                                <input type="password" name="password" required minlength="8"
                                       placeholder="Min 8 characters"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-[#E11D2E] outline-none text-sm font-semibold text-[#0A2540]">
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1.5">Owner Profile Photo</label>
                                <input type="file" name="profile_photo" accept="image/*"
                                       class="block w-full text-xs text-slate-600 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0A2540] file:text-white hover:file:bg-[#123A62] cursor-pointer">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SECTION 2 & 3: BRANCH MODE + SUBSCRIPTION PLAN --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    {{-- SECTION 2: ACCESS MODE --}}
                    <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-50/50">
                        <div class="px-4 py-2.5 bg-[#123A62] text-white flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-md bg-[#E11D2E] text-white font-black text-xs flex items-center justify-center">2</span>
                                <h4 class="font-black text-sm text-white" style="color: #ffffff;">Access Mode &amp; Branch Limit</h4>
                            </div>
                            <span class="text-[11px] font-semibold text-blue-200">Single or Multi-Branch</span>
                        </div>
                        <div class="p-5 space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex items-start gap-2.5 p-3.5 rounded-xl bg-white border-2 cursor-pointer transition"
                                       :class="mode === 'single' ? 'border-[#E11D2E] ring-2 ring-red-100' : 'border-slate-200'">
                                    <input type="radio" name="mode" value="single" x-model="mode" class="mt-0.5 text-[#E11D2E]">
                                    <div>
                                        <div class="font-black text-sm text-[#0A2540]">Single Branch</div>
                                        <div class="text-[11px] text-slate-500 leading-snug">Locked to 1 branch, multi-branch blocked</div>
                                    </div>
                                </label>
                                <label class="flex items-start gap-2.5 p-3.5 rounded-xl bg-white border-2 cursor-pointer transition"
                                       :class="mode === 'multiple' ? 'border-[#00A651] ring-2 ring-green-100' : 'border-slate-200'">
                                    <input type="radio" name="mode" value="multiple" x-model="mode" class="mt-0.5 text-[#00A651]">
                                    <div>
                                        <div class="font-black text-sm text-[#0A2540]">Multiple Branches</div>
                                        <div class="text-[11px] text-slate-500 leading-snug">Up to N branches or unlimited</div>
                                    </div>
                                </label>
                            </div>
                            <div x-show="mode === 'multiple'" style="display: none;">
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1">Max Branches Limit (Blank = Unlimited)</label>
                                <input type="number" name="branch_limit" min="1" placeholder="Unlimited"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-bold text-[#0A2540]">
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 3: SUBSCRIPTION PLAN --}}
                    <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-50/50">
                        <div class="px-4 py-2.5 bg-[#123A62] text-white flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-md bg-[#00A651] text-white font-black text-xs flex items-center justify-center">3</span>
                                <h4 class="font-black text-sm text-white" style="color: #ffffff;">Subscription &amp; 7-Day Grace</h4>
                            </div>
                            <span class="text-[11px] font-semibold text-emerald-200">Billing &amp; Expiry</span>
                        </div>
                        <div class="p-5 space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex items-start gap-2.5 p-3.5 rounded-xl bg-white border-2 cursor-pointer transition"
                                       :class="subType === 'lifetime' ? 'border-[#00A651] ring-2 ring-green-100' : 'border-slate-200'">
                                    <input type="radio" name="subscription_type" value="lifetime" x-model="subType" class="mt-0.5 text-[#00A651]">
                                    <div>
                                        <div class="font-black text-sm text-[#0A2540]">Lifetime</div>
                                        <div class="text-[11px] text-slate-500 leading-snug">Permanent access, never expires</div>
                                    </div>
                                </label>
                                <label class="flex items-start gap-2.5 p-3.5 rounded-xl bg-white border-2 cursor-pointer transition"
                                       :class="subType === 'expiring' ? 'border-[#E11D2E] ring-2 ring-red-100' : 'border-slate-200'">
                                    <input type="radio" name="subscription_type" value="expiring" x-model="subType" class="mt-0.5 text-[#E11D2E]">
                                    <div>
                                        <div class="font-black text-sm text-[#0A2540]">Expiring Plan</div>
                                        <div class="text-[11px] text-slate-500 leading-snug">+ 7-day automatic grace window</div>
                                    </div>
                                </label>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1">Subscription Amount (Rs.)</label>
                                    <input type="number" name="subscription_amount" min="0" step="0.01" value="0"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-bold text-[#0A2540]">
                                </div>
                                <div x-show="subType === 'expiring'" style="display: none;">
                                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[#0A2540] mb-1">Expires On</label>
                                    <input type="date" name="expires_at" value="{{ now()->addMonth()->format('Y-m-d') }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-bold text-[#0A2540]">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SECTION 4: ENABLED MODULES --}}
                <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-50/50">
                    <div class="px-4 py-2.5 bg-[#123A62] text-white flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-[#00A651] text-white font-black text-xs flex items-center justify-center">4</span>
                            <h4 class="font-black text-sm text-white" style="color: #ffffff;">Enabled Sections &amp; Modules for Client</h4>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="toggleModuleGroup('create-modules-grid', true)"
                                    class="px-2.5 py-1 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-[11px] font-black transition">
                                Select All
                            </button>
                            <button type="button" @click="toggleModuleGroup('create-modules-grid', false)"
                                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-[11px] font-bold transition">
                                Clear All
                            </button>
                        </div>
                    </div>
                    <div class="p-5">
                        <div id="create-modules-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach($availableModules as $modKey => $modInfo)
                                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-white hover:border-[#00A651] transition cursor-pointer">
                                    <input type="checkbox" name="enabled_modules[]" value="{{ $modKey }}" {{ in_array($modKey, \App\Models\Tenant::OPT_IN_MODULES, true) ? '' : 'checked' }}
                                           class="mt-0.5 rounded border-slate-300 text-[#00A651] focus:ring-[#00A651]">
                                    <div class="min-w-0">
                                        <div class="font-bold text-xs text-[#0A2540]">{{ $modInfo['label'] }}</div>
                                        <div class="text-[11px] text-slate-500 leading-snug">{{ $modInfo['desc'] }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                    <span class="text-xs font-semibold text-slate-500">Unchecked modules remain hidden from sidebar and return 403.</span>
                    <button type="submit"
                            class="bg-[#E11D2E] hover:bg-[#B80A1A] text-white px-7 py-3 rounded-xl font-black text-sm shadow-lg shadow-red-200 transition">
                        + Create Client &amp; Owner Account
                    </button>
                </div>
            </form>
        </div>

        {{-- ═════════════ SECTION-WISE CLIENT DIRECTORY ═════════════ --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="px-6 py-4 bg-[#0A2540] text-white border-b-2 border-[#00A651] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h3 class="font-black text-lg text-white" style="color: #ffffff;">All Registered Clients ({{ $tenants->total() }})</h3>
                    <p class="text-xs text-blue-200 mt-0.5">Manage branch limits, renew subscriptions, configure modules &amp; open white-label CMS per client</p>
                </div>

                <form method="GET" action="{{ route('admin.tenants.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search company, owner, email..."
                           class="px-3.5 py-2 rounded-xl border border-white/20 text-sm font-semibold text-[#0A2540] bg-white min-w-[210px]">
                    <select name="status" class="px-3 py-2 rounded-xl border border-white/20 text-sm font-bold text-[#0A2540] bg-white">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Clients</option>
                        <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Active Only</option>
                        <option value="suspended" {{ $statusFilter === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="single" {{ $statusFilter === 'single' ? 'selected' : '' }}>Single Branch</option>
                        <option value="multiple" {{ $statusFilter === 'multiple' ? 'selected' : '' }}>Multi Branch</option>
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#00A651] hover:bg-[#007A3D] text-white font-black text-xs transition">
                        Apply Filter
                    </button>
                    @if($search !== '' || $statusFilter !== 'all')
                        <a href="{{ route('admin.tenants.index') }}" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold text-xs transition">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="p-5 space-y-5 bg-[#F8FAFC]">
                @forelse($tenants as $tenant)
                    @php
                        $status = $tenant->statusLabel();
                        $enabledCount = collect(array_keys($availableModules))->filter(fn ($k) => $tenant->hasModule($k))->count();
                        $tenantInitials = strtoupper(substr($tenant->name ?: 'C', 0, 2));
                        $modContainerId = 'tenant-modules-' . $tenant->id;
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition overflow-hidden">
                        {{-- CLIENT SECTION HEADER --}}
                        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="flex items-start gap-3.5 min-w-0">
                                <div class="w-12 h-12 rounded-2xl bg-[#0A2540] text-white font-black text-sm flex items-center justify-center shrink-0 shadow-sm">
                                    {{ $tenantInitials }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="font-black text-base text-[#0A2540]">{{ $tenant->name }}</h4>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase
                                            {{ $status === 'ACTIVE' || $status === 'LIFETIME' ? 'bg-green-50 text-[#00A651] border border-green-200' : ($status === 'SUSPENDED' || $status === 'EXPIRED' ? 'bg-red-50 text-[#E11D2E] border border-red-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                            {{ $status }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-200/70 text-[#0A2540]">
                                            {{ strtoupper($tenant->mode) }} · {{ $tenant->branches_count }}/{{ $tenant->branchLimitLabel() }} Branches
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-[#0A2540] border border-blue-200">
                                            {{ $tenant->users_count }} Users
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-[#00A651] border border-emerald-200">
                                            Rs. {{ number_format((float) $tenant->subscription_amount, 0) }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-600 mt-1">
                                        Owner: <strong>{{ $tenant->owner_name }}</strong> · {{ $tenant->email }}
                                        @if($tenant->phone) · {{ $tenant->phone }} @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-1 flex flex-wrap items-center gap-2">
                                        <span>Client Home:</span>
                                        <a href="{{ url('/?client=' . $tenant->slug) }}" target="_blank" class="font-mono font-bold text-[#0A2540] underline">
                                            {{ url('/?client=' . $tenant->slug) }}
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ route('admin.settings.index', ['tenant_id' => $tenant->id]) }}"
                                   class="px-3.5 py-2 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white font-bold text-xs transition shadow-sm">
                                    Home Page &amp; Logo CMS →
                                </a>
                                <form method="POST" action="{{ route('admin.tenants.toggle', $tenant) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl font-black text-xs transition shadow-sm {{ $tenant->is_active ? 'bg-red-50 text-[#E11D2E] border border-red-200 hover:bg-[#E11D2E] hover:text-white' : 'bg-[#00A651] text-white hover:bg-[#007A3D]' }}">
                                        {{ $tenant->is_active ? 'Suspend Access' : 'Activate Client' }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        {{-- BODY SECTIONS A & B + C --}}
                        <div class="p-5 space-y-4">
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                {{-- SECTION A: MODE & BRANCH LIMIT --}}
                                <div class="rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                                    <div class="px-3.5 py-2 bg-[#0A2540]/5 border-b border-slate-200 flex items-center justify-between">
                                        <span class="text-[11px] font-black uppercase tracking-wider text-[#0A2540]">Section A · Mode &amp; Branch Allocation</span>
                                        <span class="text-[10px] font-bold text-slate-500">{{ ucfirst($tenant->mode) }} Mode</span>
                                    </div>
                                    <form method="POST" action="{{ route('admin.tenants.limit', $tenant) }}" class="p-3.5 flex flex-wrap items-center gap-2">
                                        @csrf
                                        <select name="mode" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold bg-white text-[#0A2540]">
                                            <option value="single" {{ $tenant->mode === 'single' ? 'selected' : '' }}>Single Branch</option>
                                            <option value="multiple" {{ $tenant->mode === 'multiple' ? 'selected' : '' }}>Multiple Branches</option>
                                        </select>
                                        <input type="number" name="branch_limit" min="1"
                                               value="{{ $tenant->mode === 'multiple' ? $tenant->branch_limit : '' }}"
                                               placeholder="Unlimited"
                                               class="w-32 px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold bg-white text-[#0A2540]">
                                        <button type="submit" class="ml-auto px-4 py-2 rounded-lg bg-[#0A2540] hover:bg-[#123A62] text-white text-xs font-black transition">
                                            Save Limit
                                        </button>
                                    </form>
                                </div>

                                {{-- SECTION B: SUBSCRIPTION & BILLING --}}
                                <div class="rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                                    <div class="px-3.5 py-2 bg-[#0A2540]/5 border-b border-slate-200 flex items-center justify-between">
                                        <span class="text-[11px] font-black uppercase tracking-wider text-[#0A2540]">Section B · Subscription Plan &amp; Expiry</span>
                                        <span class="text-[10px] font-bold {{ $tenant->isLifetime() ? 'text-[#00A651]' : 'text-[#E11D2E]' }}">
                                            {{ $tenant->isLifetime() ? 'Lifetime' : ($tenant->subscription_expires_at ? 'Exp ' . $tenant->subscription_expires_at->format('d M Y') : 'Expiring') }}
                                        </span>
                                    </div>
                                    <form method="POST" action="{{ route('admin.tenants.renew', $tenant) }}" class="p-3.5 flex flex-wrap items-center gap-2">
                                        @csrf
                                        <select name="subscription_type" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold bg-white text-[#0A2540]">
                                            <option value="lifetime" {{ $tenant->isLifetime() ? 'selected' : '' }}>Lifetime</option>
                                            <option value="expiring" {{ !$tenant->isLifetime() ? 'selected' : '' }}>Expiring</option>
                                        </select>
                                        <input type="date" name="expires_at"
                                               value="{{ $tenant->subscription_expires_at ? $tenant->subscription_expires_at->format('Y-m-d') : now()->addMonth()->format('Y-m-d') }}"
                                               class="px-2.5 py-2 rounded-lg border border-slate-300 text-xs font-bold bg-white text-[#0A2540]">
                                        <input type="number" name="subscription_amount" step="0.01" min="0"
                                               value="{{ $tenant->subscription_amount }}"
                                               placeholder="Amount"
                                               class="w-24 px-2.5 py-2 rounded-lg border border-slate-300 text-xs font-bold bg-white text-[#0A2540]">
                                        <button type="submit" class="ml-auto px-4 py-2 rounded-lg bg-[#00A651] hover:bg-[#007A3D] text-white text-xs font-black transition">
                                            Save Plan
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {{-- SECTION C: ENABLED MODULES ACCORDION --}}
                            <details class="rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                                <summary class="cursor-pointer px-4 py-2.5 bg-[#0A2540]/5 hover:bg-[#0A2540]/10 text-xs font-black text-[#0A2540] select-none flex items-center justify-between transition">
                                    <span>Section C · Configure Enabled Modules ({{ $enabledCount }}/{{ count($availableModules) }})</span>
                                    <span class="text-[10px] font-bold text-[#00A651]">Click to expand / edit ▾</span>
                                </summary>
                                <form method="POST" action="{{ route('admin.tenants.modules', $tenant) }}" class="p-4 space-y-3 border-t border-slate-200">
                                    @csrf
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-slate-500">Toggle modules available to this client's users</span>
                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="toggleModuleGroup('{{ $modContainerId }}', true)"
                                                    class="px-2.5 py-1 rounded-lg bg-[#00A651] text-white text-[11px] font-bold">Select All</button>
                                            <button type="button" @click="toggleModuleGroup('{{ $modContainerId }}', false)"
                                                    class="px-2.5 py-1 rounded-lg bg-slate-200 text-[#0A2540] text-[11px] font-bold">Clear All</button>
                                        </div>
                                    </div>
                                    <div id="{{ $modContainerId }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                                        @foreach($availableModules as $mKey => $mInfo)
                                            <label class="flex items-center gap-2 p-2.5 rounded-lg bg-white border border-slate-200 hover:border-[#00A651] text-xs font-bold text-[#0A2540] cursor-pointer">
                                                <input type="checkbox" name="enabled_modules[]" value="{{ $mKey }}"
                                                       {{ $tenant->hasModule($mKey) ? 'checked' : '' }}
                                                       class="rounded border-slate-300 text-[#00A651]">
                                                <span class="truncate">{{ $mInfo['label'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="flex justify-end pt-1">
                                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#0A2540] hover:bg-[#123A62] text-white text-xs font-black transition shadow-sm">
                                            Update Modules
                                        </button>
                                    </div>
                                </form>
                            </details>
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center bg-white rounded-2xl border border-slate-200 text-slate-500 font-semibold">
                        No clients found matching your filter.
                    </div>
                @endforelse
            </div>

            @if($tenants->hasPages())
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
                    {{ $tenants->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
