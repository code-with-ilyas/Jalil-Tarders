<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class EnsureTenantActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Super Admin is never locked out by tenant state
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Check user-level activation
        if (!$user->is_active) {
            return response()->view('errors.tenant-suspended', [
                'reason'  => 'user_inactive',
                'title'   => 'Account Deactivated',
                'message' => 'Your staff account has been deactivated. Please contact your business administrator.',
                'tenant'  => $user->tenant,
            ], 403);
        }

        $tenant = $user->tenant;

        if ($tenant) {
            if (!$tenant->is_active) {
                return response()->view('errors.tenant-suspended', [
                    'reason'  => 'suspended',
                    'title'   => 'Account Suspended',
                    'message' => 'This company account is temporarily suspended by the platform administrator. All of your business data remains safely preserved.',
                    'tenant'  => $tenant,
                ], 403);
            }

            if ($tenant->isHardExpired()) {
                return response()->view('errors.tenant-suspended', [
                    'reason'  => 'expired',
                    'title'   => 'Subscription Expired',
                    'message' => 'Your subscription and 7-day grace period have ended. Contact platform support to renew access — all your records are preserved.',
                    'tenant'  => $tenant,
                ], 403);
            }

            if ($tenant->isInGracePeriod()) {
                $graceEnd = $tenant->graceEndsAt();
                View::share('tenantGraceWarning', [
                    'expired_at'   => $tenant->subscription_expires_at,
                    'grace_ends_at'=> $graceEnd,
                    'days_left'    => max(0, (int) now()->diffInDays($graceEnd, false)),
                ]);
            }
        }

        return $next($request);
    }
}
