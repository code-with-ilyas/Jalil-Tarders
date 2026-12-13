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
    public function show(Request $request): View|RedirectResponse
    {
        $clientParam = $request->filled('client') ? ['client' => $request->query('client')] : [];

        if (!SiteSetting::isPortalSecurityEnabled()) {
            return redirect()->route('login', $clientParam);
        }

        $expectedHash = hash('sha256', SiteSetting::portalSecurityCode());
        $sessionHash  = (string) $request->session()->get('portal_security_hash', '');

        if (
            $request->session()->get('portal_security_verified') === true
            && $sessionHash !== ''
            && hash_equals($expectedHash, $sessionHash)
        ) {
            return redirect()->route('login', $clientParam);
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

        $expectedCode  = SiteSetting::portalSecurityCode();
        $submittedCode = trim((string) $request->input('security_code', ''));

        if (!hash_equals($expectedCode, $submittedCode)) {
            RateLimiter::hit($throttleKey, 60);

            return redirect()
                ->route('portal.security', $clientParam)
                ->with('access_denied', 'Access Denied — Incorrect Security Code.');
        }

        RateLimiter::clear($throttleKey);

        $request->session()->put([
            'portal_security_verified' => true,
            'portal_security_hash'     => hash('sha256', $expectedCode),
        ]);

        return redirect()->route('login', $clientParam);
    }
}
