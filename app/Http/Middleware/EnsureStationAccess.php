<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureStationAccess
{
    /**
     * Enforce single-vs-multiple branch mode, branch-level authorization,
     * and per-client enabled module access.
     *
     * Usage:
     *   station.access
     *   station.access:multi
     *   station.access:module,inventory
     */
    public function handle(Request $request, Closure $next, ?string $rule = null, ?string $param = null)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $tenant = $user->tenant;
        $branch = $user->branch;

        if ($branch && !$branch->is_active) {
            abort(403, 'Your assigned branch is currently inactive.');
        }

        // Block multi-branch management for Single-mode tenants
        if ($rule === 'multi') {
            if (!$tenant || !$tenant->isMultiBranch()) {
                abort(403, 'Multi-branch access is not enabled for your plan.');
            }
        }

        // Enforce per-client / per-branch enabled modules
        if ($rule === 'module' && $param) {
            if ($tenant && !$tenant->hasModule($param)) {
                abort(403, 'This module is disabled for your account.');
            }
            if ($branch && !$branch->hasModule($param)) {
                abort(403, 'This module is disabled for your branch.');
            }
        }

        return $next($request);
    }
}
