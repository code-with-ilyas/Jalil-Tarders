<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ImpersonateController extends Controller
{
    /**
     * Admin ko kisi bhi User ke account mein login karwana
     */
    public function loginAs(User $user)
    {
        // 1. Agar pehle se impersonate chal rahi hai toh wapis bhej dein
        if (session()->has('impersonate')) {
            return redirect()->route('dashboard')->with('error', 'Aap pehle se kisi account mein hain. Pehle wapis jayein.');
        }

        $actor = auth()->user();

        // 2. Sirf Admin hi apne tenant ke andar impersonate kar sakta hai (Super Admin ko nahi)
        if (!$actor->hasRole('Admin') || $actor->isSuperAdmin()) {
            abort(403, 'Unauthorized action.');
        }

        if ($user->isSuperAdmin() || (int) $user->tenant_id !== (int) $actor->tenant_id) {
            abort(403, 'Unauthorized cross-tenant impersonation.');
        }

        // 3. Admin khud ko impersonate na kare ya inactive account par na jaye
        if (auth()->id() === $user->id) {
            return redirect()->route('dashboard')->with('error', 'Aap khud ko impersonate nahi kar sakte.');
        }

        if (!$user->is_active) {
            return back()->with('error', $user->name . ' ka account inactive hai. Pehle account active karein.');
        }

        // Asal Admin ki ID session mein save karein
        session(['impersonate' => auth()->id()]);

        // Us user ke account mein login karein
        Auth::login($user);

        // Role nikalne ka behtar tareeqa
        $roleName = $user->roles->first()->name ?? 'No Role';
        $targetRoute = $user->isDriver() ? 'driver.dashboard' : 'dashboard';

        // Behtar aur professional success message
        return redirect()->route($targetRoute)
            ->with('success', '✅ Aap ab ' . $user->name . ' (' . $roleName . ') ke account mein hain — Impersonation Mode');
    }

    /**
     * Wapis Admin ke account mein jana
     */
    public function leave()
    {
        // Check karein ke impersonation chal rahi hai
        if (session()->has('impersonate')) {
            $adminId = session()->get('impersonate');
            
            // Session se impersonate hata dein
            session()->forget('impersonate');
            
            // Wapis Admin ke account mein login karein
            Auth::loginUsingId($adminId);

            return redirect()->route('dashboard')
                ->with('success', '✅ Aap wapis Admin account mein aa gaye hain.');
        }

        return redirect()->route('dashboard')
            ->with('error', 'Aap impersonation mode mein nahi hain.');
    }
}