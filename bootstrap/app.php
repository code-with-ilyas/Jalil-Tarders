<?php

use App\Database\Connectors\ResilientMySqlConnector;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias([
            'driver'             => \App\Http\Middleware\DriverOnly::class,
            'tenant.active'      => \App\Http\Middleware\EnsureTenantActive::class,
            'station.access'     => \App\Http\Middleware\EnsureStationAccess::class,
            'portal.security'    => \App\Http\Middleware\EnsurePortalSecurityCode::class,
            'password.changed'   => \App\Http\Middleware\EnsurePasswordChanged::class,
            'role'               => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'         => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();

            if ($user && $user->hasRole('Super Admin')) {
                return route('admin.dashboard');
            }

            if ($user && $user->hasRole('Driver')) {
                return route('driver.dashboard');
            }

            return route('dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! ResilientMySqlConnector::isTooManyConnectionsException($e)) {
                return null;
            }

            if ($request->expectsJson() || $request->is('api/*', 'driver/offline-*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Server abhi busy hai, kuch seconds baad dobara try karein.',
                ], 503, ['Retry-After' => '3']);
            }

            return response()->view('errors.db-busy', [], 503, ['Retry-After' => '3']);
        });
    })->create();
