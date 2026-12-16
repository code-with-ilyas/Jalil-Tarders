<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PortalSecurityController extends Controller
{
    private const NOT_CONFIGURED_MESSAGE = 'Access Denied — Portal security code is not configured. Please contact the administrator.';

    public function show(Request $request): View|RedirectResponse
    {
        $clientParam = $request->filled('client') ? ['client' => $request->query('client')] : [];

        if (!SiteSetting::isPortalSecurityEnabled()) {
            return redirect()->route('login', $clientParam);
        }

        $expectedToken = SiteSetting::portalSecuritySessionToken();
        $sessionHash   = (string) $request->session()->get('portal_security_hash', '');

        if (
            $expectedToken !== null
            && $request->session()->get('portal_security_verified') === true
            && $sessionHash !== ''
            && hash_equals($expectedToken, $sessionHash)
        ) {
            return redirect()->route('login', $clientParam);
        }

        // Fail-closed: enabled but no code configured => entry stays denied.
        if (!SiteSetting::isPortalSecurityConfigured()) {
            $request->session()->flash('access_denied', self::NOT_CONFIGURED_MESSAGE);
        }

        return view('auth.portal-security');
    }

    public function verify(Request $request): RedirectResponse
    {
        $throttleKey = 'portal-security|' . $request->ip();
        $clientParam = $request->filled('client') ? ['client' => $request->input('client')] : [];

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return redirect()
                ->route('portal.security', $clientParam)
                ->with('access_denied', "Access Denied — Too many incorrect attempts. Please try again in {$seconds} seconds.");
        }

        $request->validate([
            'security_code' => ['required', 'string', 'max:100'],
        ]);

        // Fail-closed: no configured code => no submission is accepted.
        if (!SiteSetting::isPortalSecurityConfigured()) {
            return redirect()
                ->route('portal.security', $clientParam)
                ->with('access_denied', self::NOT_CONFIGURED_MESSAGE);
        }

        $submittedCode = trim((string) $request->input('security_code', ''));

        if (!SiteSetting::verifyPortalSecurityCode($submittedCode)) {
            RateLimiter::hit($throttleKey, 60);

            return redirect()
                ->route('portal.security', $clientParam)
                ->with('access_denied', 'Access Denied — Incorrect Security Code.');
        }

        RateLimiter::clear($throttleKey);

        $request->session()->put([
            'portal_security_verified' => true,
            // Fresh token: verify may have upgraded a legacy plaintext row.
            'portal_security_hash'     => SiteSetting::portalSecuritySessionToken(),
        ]);

        return redirect()->route('login', $clientParam);
    }
}
