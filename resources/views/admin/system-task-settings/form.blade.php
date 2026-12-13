<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if($method === 'PUT')
        @method('PUT')
    @endif

    @if($errors->any())
        <div class="bg-red-50 border-l-4 border-[#E11D2E] text-red-800 px-4 py-3 rounded-xl text-sm shadow-sm">
            <div class="font-black text-xs uppercase tracking-wider text-[#E11D2E] mb-1">Please fix the following:</div>
            <ul class="list-disc list-inside font-semibold space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $commands = [
            'send:daily-report-email'       => 'Daily Report Email (SMTP Summary)',
            'send:daily-report'             => 'Daily Push Notification (Browser Alert)',
            'backup:daily'                  => 'Automatic Database Backup (.SQL)',
            'stock:generate-monthly-report' => 'Monthly Stock Report (1st of Month)',
        ];
        $selectedCmd  = old('command', $task?->command ?? 'send:daily-report-email');
        $selectedFreq = old('frequency', $task?->frequency ?? 'daily');
        $selectedTime = old('run_time', $task ? substr($task->run_time, 0, 5) : '00:00');
        $selectedTz   = old('timezone', $task?->timezone ?? 'Asia/Karachi');
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- LEFT 8 COLS: STRUCTURED SECTIONED FORM --}}
        <div class="lg:col-span-8 space-y-5">

            {{-- CARD 1: TASK IDENTITY & EMAIL TARGET --}}
            <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-200 pb-2.5">
                    <span class="w-6 h-6 rounded-lg bg-[#0A2540] text-white text-xs font-black flex items-center justify-center">1</span>
                    <h4 class="text-sm font-black text-[#0A2540] uppercase tracking-wider">Task Identity &amp; Command</h4>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-1.5">
                            Task Name *
                        </label>
                        <input type="text" id="name" name="name"
                               value="{{ old('name', $task?->name) }}"
                               placeholder="e.g. Daily Report Email"
                               required
                               class="w-full rounded-xl border-2 border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-[#0A2540] focus:border-[#E11D2E] focus:ring-2 focus:ring-red-100 outline-none">
                    </div>

                    <div>
                        <label for="command" class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-1.5">
                            System Command *
                        </label>
                        <select id="command" name="command" required
                                class="w-full rounded-xl border-2 border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-[#0A2540] focus:border-[#E11D2E] focus:ring-2 focus:ring-red-100 outline-none">
                            @foreach($commands as $value => $label)
                                <option value="{{ $value }}" @selected($selectedCmd === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="recipient-email-group"
                     class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200"
                     style="{{ $selectedCmd === 'send:daily-report-email' ? '' : 'display:none;' }}">
                    <label for="recipient_email" class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-1.5">
                        Report Recipient Email Address
                    </label>
                    <input type="email" id="recipient_email" name="recipient_email"
                           value="{{ old('recipient_email', $task?->recipient_email) }}"
                           placeholder="e.g. admin@yourcompany.com"
                           class="w-full rounded-xl border-2 border-emerald-200 bg-white px-4 py-2.5 text-sm font-bold text-[#0A2540] focus:border-[#00A651] focus:ring-2 focus:ring-emerald-100 outline-none">
                    <p class="text-[11px] font-semibold text-[#007A3D] mt-1.5">
                        Daily Sales Report email will be sent automatically to this address at the scheduled time (falls back to Company Support Email if blank).
                    </p>
                </div>
            </div>

            {{-- CARD 2: SCHEDULE TIMING & RECURRENCE --}}
            <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-200 pb-2.5">
                    <span class="w-6 h-6 rounded-lg bg-[#00A651] text-white text-xs font-black flex items-center justify-center">2</span>
                    <h4 class="text-sm font-black text-[#0A2540] uppercase tracking-wider">Timing &amp; Frequency</h4>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="frequency" class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-1.5">
                            Frequency *
                        </label>
                        <select id="frequency" name="frequency" required
                                class="w-full rounded-xl border-2 border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-[#0A2540] focus:border-[#E11D2E] focus:ring-2 focus:ring-red-100 outline-none">
                            <option value="daily" @selected($selectedFreq === 'daily')>Daily (Every Day)</option>
                            <option value="monthly" @selected($selectedFreq === 'monthly')>Monthly (Specific Date)</option>
                        </select>
                    </div>

                    <div id="day-of-month-wrap" style="{{ $selectedFreq === 'monthly' ? '' : 'opacity:0.55;' }}">
                        <label for="day_of_month" class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-1.5">
                            Day of Month (1 – 31)
                        </label>
                        <input type="number" id="day_of_month" name="day_of_month"
                               min="1" max="31"
                               value="{{ old('day_of_month', $task?->day_of_month ?? 1) }}"
                               class="w-full rounded-xl border-2 border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-[#0A2540] focus:border-[#E11D2E] focus:ring-2 focus:ring-red-100 outline-none">
                        <p class="text-[11px] font-semibold text-slate-500 mt-1">Used when frequency is Monthly.</p>
                    </div>

                    <div>
                        <label for="run_time" class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-1.5">
                            Execution Time (24-Hour) *
                        </label>
                        <input type="time" id="run_time" name="run_time"
                               value="{{ $selectedTime }}"
                               required
                               class="w-full rounded-xl border-2 border-slate-200 bg-white px-4 py-2.5 text-sm font-black text-[#0A2540] focus:border-[#E11D2E] focus:ring-2 focus:ring-red-100 outline-none">

                        {{-- Quick Time Presets --}}
                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            <span class="text-[10px] font-black uppercase text-slate-400">Quick:</span>
                            <button type="button" onclick="setTaskTime('00:00')" class="px-2 py-0.5 rounded-md bg-white border border-slate-200 hover:border-[#0A2540] text-[11px] font-bold text-[#0A2540]">12:00 AM</button>
                            <button type="button" onclick="setTaskTime('00:05')" class="px-2 py-0.5 rounded-md bg-white border border-slate-200 hover:border-[#0A2540] text-[11px] font-bold text-[#0A2540]">12:05 AM</button>
                            <button type="button" onclick="setTaskTime('20:00')" class="px-2 py-0.5 rounded-md bg-white border border-slate-200 hover:border-[#0A2540] text-[11px] font-bold text-[#0A2540]">08:00 PM</button>
                            <button type="button" onclick="setTaskTime('22:00')" class="px-2 py-0.5 rounded-md bg-white border border-slate-200 hover:border-[#0A2540] text-[11px] font-bold text-[#0A2540]">10:00 PM</button>
                        </div>
                    </div>

                    <div>
                        <label for="timezone" class="block text-xs font-black uppercase tracking-wider text-[#0A2540] mb-1.5">
                            Timezone *
                        </label>
                        <select id="timezone" name="timezone" required
                                class="w-full rounded-xl border-2 border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-[#0A2540] focus:border-[#E11D2E] focus:ring-2 focus:ring-red-100 outline-none">
                            <option value="Asia/Karachi" @selected($selectedTz === 'Asia/Karachi')>Pakistan — Asia/Karachi (PKT)</option>
                            <option value="UTC" @selected($selectedTz === 'UTC')>UTC (Universal Coordinated)</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- CARD 3: STATUS SWITCH --}}
            <div class="p-4 rounded-2xl bg-white border-2 border-slate-200 hover:border-[#00A651] transition">
                <label for="is_enabled" class="flex items-center justify-between gap-4 cursor-pointer select-none">
                    <div>
                        <div class="text-sm font-black text-[#0A2540]">Enable Scheduled Task</div>
                        <p class="text-xs text-slate-500 mt-0.5">When active, the scheduler runs this task automatically at the configured time.</p>
                    </div>
                    <input type="checkbox" id="is_enabled" name="is_enabled" value="1"
                           @checked(old('is_enabled', $task?->is_enabled ?? true))
                           class="h-5 w-5 rounded border-slate-300 accent-[#00A651] focus:ring-[#00A651] shrink-0">
                </label>
            </div>
        </div>

        {{-- RIGHT 4 COLS: LIVE SCHEDULE PREVIEW CARD --}}
        <div class="lg:col-span-4 space-y-4">
            <div class="rounded-2xl bg-[#0A2540] text-white p-5 shadow-lg border-b-4 border-[#00A651] space-y-4">
                <div class="flex items-center justify-between border-b border-white/15 pb-3">
                    <span class="text-[11px] font-black uppercase tracking-widest text-emerald-300">Live Schedule Preview</span>
                    <span id="prev-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-[#00A651] text-white">
                        Enabled
                    </span>
                </div>

                <div>
                    <div class="text-[10px] font-bold uppercase text-blue-200">Task</div>
                    <div id="prev-task-name" class="text-base font-black text-white mt-0.5">{{ old('name', $task?->name ?: 'New Scheduled Task') }}</div>
                    <div id="prev-task-cmd" class="font-mono text-[11px] text-emerald-300 mt-1">{{ $selectedCmd }}</div>
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-white/15">
                    <div class="rounded-xl bg-white/10 p-3">
                        <div class="text-[10px] font-bold uppercase text-blue-200">Runs At</div>
                        <div id="prev-run-time" class="text-sm font-black text-white mt-0.5">12:00 AM</div>
                    </div>
                    <div class="rounded-xl bg-white/10 p-3">
                        <div class="text-[10px] font-bold uppercase text-blue-200">Repeat</div>
                        <div id="prev-freq-label" class="text-sm font-black text-white mt-0.5">{{ ucfirst($selectedFreq) }}</div>
                    </div>
                </div>

                <div id="prev-email-wrap" class="rounded-xl bg-white/10 p-3" style="{{ $selectedCmd === 'send:daily-report-email' ? '' : 'display:none;' }}">
                    <div class="text-[10px] font-bold uppercase text-blue-200">Report Email Target</div>
                    <div id="prev-email-val" class="text-xs font-bold text-emerald-300 mt-0.5 truncate">
                        {{ old('recipient_email', $task?->recipient_email ?: 'Company Support Email') }}
                    </div>
                </div>

                <div class="text-[11px] text-blue-100/90 leading-relaxed pt-1 border-t border-white/15">
                    • Midnight (<strong>12:00 AM</strong>) daily reports summarize the completed day automatically.<br>
                    • Changes take effect immediately on the next scheduler cycle.
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-slate-200">
        <a href="{{ route('admin.system-task-settings.index') }}"
           class="px-6 py-3 rounded-xl border-2 border-slate-200 bg-white text-[#0A2540] hover:bg-slate-50 font-bold transition text-sm text-center">
            Cancel
        </a>

        <button type="submit"
                class="inline-flex items-center justify-center gap-2 bg-[#00A651] hover:bg-[#007A3D] text-white px-7 py-3 rounded-xl font-black shadow-lg shadow-green-200 text-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
            </svg>
            {{ $method === 'PUT' ? 'Update Settings' : 'Save Task' }}
        </button>
    </div>
</form>

<script>
    function setTaskTime(hhmm) {
        const el = document.getElementById('run_time');
        if (el) {
            el.value = hhmm;
            el.dispatchEvent(new Event('input'));
        }
    }

    (function () {
        const nameEl   = document.getElementById('name');
        const cmdEl    = document.getElementById('command');
        const emailEl  = document.getElementById('recipient_email');
        const freqEl   = document.getElementById('frequency');
        const dayEl    = document.getElementById('day_of_month');
        const dayWrap  = document.getElementById('day-of-month-wrap');
        const timeEl   = document.getElementById('run_time');
        const enableEl = document.getElementById('is_enabled');

        const emailGroup    = document.getElementById('recipient-email-group');
        const prevEmailWrap = document.getElementById('prev-email-wrap');
        const prevName      = document.getElementById('prev-task-name');
        const prevCmd       = document.getElementById('prev-task-cmd');
        const prevTime      = document.getElementById('prev-run-time');
        const prevFreq      = document.getElementById('prev-freq-label');
        const prevEmail     = document.getElementById('prev-email-val');
        const prevStatus    = document.getElementById('prev-status-badge');

        function format12Hour(hhmm) {
            if (!hhmm || !hhmm.includes(':')) return '--:--';
            const [hStr, mStr] = hhmm.split(':');
            let h = parseInt(hStr, 10);
            const ampm = h >= 12 ? 'PM' : 'AM';
            h = h % 12 || 12;
            return `${String(h).padStart(2, '0')}:${mStr} ${ampm}`;
        }

        function syncPreview() {
            const isEmail = cmdEl?.value === 'send:daily-report-email';
            const isMonthly = freqEl?.value === 'monthly';

            if (emailGroup) emailGroup.style.display = isEmail ? '' : 'none';
            if (prevEmailWrap) prevEmailWrap.style.display = isEmail ? '' : 'none';
            if (dayWrap) dayWrap.style.opacity = isMonthly ? '1' : '0.55';
            if (dayEl) dayEl.readOnly = !isMonthly;

            if (prevName) prevName.textContent = (nameEl?.value || '').trim() || 'New Scheduled Task';
            if (prevCmd && cmdEl) prevCmd.textContent = cmdEl.value;
            if (prevTime && timeEl) prevTime.textContent = format12Hour(timeEl.value);
            if (prevFreq && freqEl) {
                prevFreq.textContent = isMonthly ? `Monthly (Day ${dayEl?.value || 1})` : 'Daily';
            }
            if (prevEmail && emailEl) {
                prevEmail.textContent = (emailEl.value || '').trim() || 'Company Support Email';
            }
            if (prevStatus && enableEl) {
                if (enableEl.checked) {
                    prevStatus.textContent = 'Enabled';
                    prevStatus.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-[#00A651] text-white';
                } else {
                    prevStatus.textContent = 'Disabled';
                    prevStatus.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-[#E11D2E] text-white';
                }
            }
        }

        [nameEl, cmdEl, emailEl, freqEl, dayEl, timeEl, enableEl].forEach(el => {
            if (el) {
                el.addEventListener('input', syncPreview);
                el.addEventListener('change', syncPreview);
            }
        });
        syncPreview();
    })();
</script>
