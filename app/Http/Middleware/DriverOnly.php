<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class DriverOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user || !$user->isDriver()) {
            return redirect()->route('dashboard')
                ->with('error', 'You are not authorized to access the driver panel.');
        }

        // Allow dashboard and sales history even before a vehicle is assigned
        // so the driver never gets caught in an infinite redirect loop.
        if (
            !$user->vehicle
            && !$request->routeIs('driver.dashboard', 'driver.sales', 'driver.sale.show')
        ) {
            return redirect()->route('driver.dashboard')
                ->with('error', 'No vehicle assigned to you yet. Please contact Admin.');
        }

        return $next($request);
    }
}
