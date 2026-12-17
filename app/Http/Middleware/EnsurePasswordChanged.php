<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Offline bana user temporary password ke sath aata hai.
 * Pehle login par password badalna lazmi hai — tab tak sirf
 * profile/password aur logout routes khule rehte hain.
 */
class EnsurePasswordChanged
{
    private const ALLOWED_ROUTES = [
        'profile.edit',
        'profile.update',
        'password.update',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            $routeName = $request->route()?->getName();

            if (!in_array($routeName, self::ALLOWED_ROUTES, true)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Pehle apna password badlein — temporary password ke sath system istemal nahi ho sakta.',
                    ], 403);
                }

                return redirect()->route('profile.edit')
                    ->with('error', 'Aap ka account temporary password ke sath bana hai. Aage barhne se pehle apna password badlein.');
            }
        }

        return $next($request);
    }
}
