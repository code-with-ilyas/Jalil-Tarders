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
        // Shop Orders bhi allow hain — order booking gaari ke stock se
        // bandhi nahi hai, driver bina gaari ke bhi order le sakta hai.
        // Offline bootstrap/sync bhi allow hain: gaari wale ops (sale,
        // stock_return) sync ke andar khud vehicle check karte hain,
        // jabke shop_order/payment/customer ops gaari ke baghair chalte hain.
        if (
            !$user->vehicle
            && !$request->routeIs('driver.dashboard', 'driver.sales', 'driver.sale.show', 'driver.orders*', 'driver.offline.bootstrap', 'driver.offline.sync')
        ) {
            return redirect()->route('driver.dashboard')
                ->with('error', 'No vehicle assigned to you yet. Please contact Admin.');
        }

        return $next($request);
    }
}
