<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::query()->latest();

        // Tenant scoping BelongsToTenant global scope se hoti hai:
        // tenant user sirf apne tenant ke logs dekhta hai, Super Admin sab.

        if ($request->filled('causer_id')) {
            $query->where('causer_id', $request->causer_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('model_type')) {
            $query->where('model_type', $request->model_type);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('causer_name', 'LIKE', "%{$search}%")
                  ->orWhere('record_id', 'LIKE', "%{$search}%")
                  ->orWhere('model_type', 'LIKE', "%{$search}%");
            });
        }

        $logs = $query->paginate(100)->withQueryString();

        $auth = auth()->user();
        $causers = User::where('is_active', true)
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $auth->tenant_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        $actions = ActivityLog::query()
            ->select('action')->distinct()->orderBy('action')->pluck('action');

        $modelTypes = ActivityLog::query()
            ->select('model_type')->distinct()->orderBy('model_type')->pluck('model_type');

        return view('activity-logs.index', compact('logs', 'causers', 'actions', 'modelTypes'));
    }
}
