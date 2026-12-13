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

        $expectedHash = hash('sha256', SiteSetting::portalSecurityCode());
        $sessionHash  = (string) $request->session()->get('portal_security_hash', '');

        if (
            $request->session()->get('portal_security_verified') === true
            && $sessionHash !== ''
            && hash_equals($expectedHash, $sessionHash)
        ) {
            return $next($request);
        }

        // Clear any stale verification if the security code was changed
        $request->session()->forget(['portal_security_verified', 'portal_security_hash']);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Portal security code verification required.'], 403);
        }

        $params = $request->filled('client') ? ['client' => $request->query('client')] : [];

        return redirect()->route('portal.security', $params);
    }
}
