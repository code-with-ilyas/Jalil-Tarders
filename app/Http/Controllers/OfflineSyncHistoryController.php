<?php

namespace App\Http\Controllers;

use App\Models\OfflineDevice;
use App\Models\OfflineSyncLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Main Offline Phase 4 — Sync History page.
 *
 * Tenant Admin yahan dekh sakta hai: kis user/device ne kab sync
 * kiya, kitne records sync/duplicate/review/error hue, aur kaun se
 * devices offline istemal ho rahe hain (aakhri snapshot kab liya).
 */
class OfflineSyncHistoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'user_id'   => $request->get('user_id'),
            'source'    => in_array($request->get('source'), ['main', 'driver'], true) ? $request->get('source') : '',
            'date_from' => $request->get('date_from'),
            'date_to'   => $request->get('date_to'),
        ];

        $query = OfflineSyncLog::with('user')->latest();

        $search = trim((string) $request->get('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('source', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('email', 'LIKE', "%{$search}%"));
            });
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }
        if ($filters['source'] !== '') {
            $query->where('source', $filters['source']);
        }
        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $logs = $query->paginate(100)->withQueryString();

        $devices = OfflineDevice::with('user')
            ->orderByDesc('last_seen_at')
            ->limit(50)
            ->get();

        $today = OfflineSyncLog::whereDate('created_at', now()->toDateString());
        $summary = [
            'batches_today' => (clone $today)->count(),
            'ops_today'     => (int) (clone $today)->sum('ops_count'),
            'synced_today'  => (int) (clone $today)->sum('synced_count'),
            'errors_today'  => (int) (clone $today)->sum('error_count'),
            'devices'       => OfflineDevice::count(),
        ];

        $users = User::where('is_active', true)
            ->where('tenant_id', $request->user()->tenant_id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('offline-sync-history.index', compact('logs', 'devices', 'summary', 'users', 'filters'));
    }
}
