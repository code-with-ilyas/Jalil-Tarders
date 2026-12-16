<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\SystemTaskSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SystemTaskSettingController extends Controller
{
    private function allowedCommands(): array
    {
        return [
            'send:daily-report-email',
            'send:daily-report',
            'backup:daily',
            'stock:generate-monthly-report',
        ];
    }

    public function index()
    {
        $tasks = SystemTaskSetting::orderBy('id')->paginate(15);

        return view('admin.system-task-settings.index', compact('tasks'));
    }

    public function create()
    {
        return view('admin.system-task-settings.create');
    }

    public function store(Request $request)
    {
        $tenantId = auth()->user()?->tenant_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'command' => [
                'required',
                Rule::in($this->allowedCommands()),
                Rule::unique('system_task_settings', 'command')->where('tenant_id', $tenantId),
            ],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'frequency' => ['required', Rule::in(['daily', 'monthly'])],
            'run_time' => ['required', 'date_format:H:i'],
            'day_of_month' => ['nullable', 'integer', 'between:1,31'],
            'timezone' => ['required', 'timezone'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        if ($data['frequency'] === 'monthly' && empty($data['day_of_month'])) {
            return back()->withErrors([
                'day_of_month' => 'Please select the day of the month.',
            ])->withInput();
        }

        $data['is_enabled'] = $request->boolean('is_enabled');
        $data['recipient_email'] = $data['command'] === 'send:daily-report-email'
            ? (trim((string) ($data['recipient_email'] ?? '')) ?: null)
            : null;

        $created = SystemTaskSetting::create($data);

        if ($created->command === 'send:daily-report-email' && !empty($created->recipient_email)) {
            SiteSetting::setForTenant($tenantId, ['daily_report_email' => $created->recipient_email]);
        }

        return redirect()
            ->route('admin.system-task-settings.index')
            ->with('success', 'System task created successfully.');
    }

    public function edit(SystemTaskSetting $system_task_setting)
    {
        return view('admin.system-task-settings.edit', [
            'task' => $system_task_setting,
        ]);
    }

    public function update(Request $request, SystemTaskSetting $system_task_setting)
    {
        $tenantId = auth()->user()?->tenant_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'command' => [
                'required',
                Rule::in($this->allowedCommands()),
                Rule::unique('system_task_settings', 'command')
                    ->where('tenant_id', $tenantId)
                    ->ignore($system_task_setting->id),
            ],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'frequency' => ['required', Rule::in(['daily', 'monthly'])],
            'run_time' => ['required', 'date_format:H:i'],
            'day_of_month' => ['nullable', 'integer', 'between:1,31'],
            'timezone' => ['required', 'timezone'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        if ($data['frequency'] === 'monthly' && empty($data['day_of_month'])) {
            return back()->withErrors([
                'day_of_month' => 'Please select the day of the month.',
            ])->withInput();
        }

        $data['is_enabled'] = $request->boolean('is_enabled');
        $data['recipient_email'] = $data['command'] === 'send:daily-report-email'
            ? (trim((string) ($data['recipient_email'] ?? '')) ?: null)
            : null;

        $system_task_setting->update($data);

        if ($system_task_setting->command === 'send:daily-report-email') {
            SiteSetting::setForTenant($tenantId, [
                'daily_report_email' => $system_task_setting->recipient_email ?? '',
            ]);
        }

        return redirect()
            ->route('admin.system-task-settings.index')
            ->with('success', 'System task updated successfully.');
    }

    public function destroy(SystemTaskSetting $system_task_setting)
    {
        $system_task_setting->delete();

        return redirect()
            ->route('admin.system-task-settings.index')
            ->with('success', 'System task deleted successfully.');
    }

    public function updatePortalSecurity(Request $request)
    {
        $data = $request->validate([
            'portal_security_enabled' => ['nullable', 'boolean'],
            // Blank = keep the existing code (the stored code is hashed and
            // is never shown back in the form).
            'portal_security_code'    => ['nullable', 'string', 'min:4', 'max:100'],
        ]);

        $enabled = $request->boolean('portal_security_enabled');
        $code    = trim((string) ($data['portal_security_code'] ?? ''));

        if ($enabled && $code === '' && !SiteSetting::isPortalSecurityConfigured()) {
            return redirect()
                ->route('admin.system-task-settings.index')
                ->with('error', 'Portal security on karne se pehle security code set karen — baghair code ke entry band rahegi.');
        }

        SiteSetting::setForTenant(null, [
            'portal_security_enabled' => $enabled ? '1' : '0',
        ]);

        if ($code !== '') {
            SiteSetting::setPortalSecurityCode($code);
        }

        return redirect()
            ->route('admin.system-task-settings.index')
            ->with('success', 'Portal security code updated successfully.');
    }
}