<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;

class EnsurePortalSecurityCode
{
    public function handle(Request $request, Closure $next)
    {
        if (!SiteSetting::isPortalSecurityEnabled()) {
            return $next($request);
        }

        if ($request->user()) {
            return $next($request);
        }

        $expectedToken = SiteSetting::portalSecuritySessionToken();
        $sessionHash   = (string) $request->session()->get('portal_security_hash', '');

        if (
            $expectedToken !== null
            && $request->session()->get('portal_security_verified') === true
            && $sessionHash !== ''
            && hash_equals($expectedToken, $sessionHash)
        ) {
            return $next($request);
        }

        // Clear any stale verification if the security code was changed.
        // Fail-closed: when no code is configured the token is null and no
        // session can pass — the portal page shows the not-configured denial.
        $request->session()->forget(['portal_security_verified', 'portal_security_hash']);

        if ($request->expectsJson()) {
            $message = SiteSetting::isPortalSecurityConfigured()
                ? 'Portal security code verification required.'
                : 'Portal security code is not configured. Please contact the administrator.';

            return response()->json(['message' => $message], 403);
        }

        $params = $request->filled('client') ? ['client' => $request->query('client')] : [];

        return redirect()->route('portal.security', $params);
    }
}
