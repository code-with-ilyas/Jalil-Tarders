<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Main Offline Phase 4 — device PIN lock ki settings.
 *
 * Har user apni profile se 4-digit PIN set/badlay/hata sakta hai
 * (current password ki tasdeeq ke sath). Tenant Admin kisi user ka
 * PIN reset (clear) kar sakta hai — masalan PIN bhool jane par.
 */
class OfflinePinController extends Controller
{
    /** Apna PIN set ya change karein (current password zaroori). */
    public function store(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'pin'              => 'required|string|regex:/^\d{4}$/',
            'pin_confirmation' => 'required|string|same:pin',
        ], [
            'pin.regex' => 'PIN sirf 4 hindsay (0-9) ka hona chahiye.',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password ghalat hai.'])->withInput();
        }

        $user->setOfflinePin($request->pin);

        return back()->with('success', 'Offline PIN set ho gaya hai. Ab shared device par offline kaam se pehle PIN manga jayega.');
    }

    /** Apna PIN hatayein (current password zaroori). */
    public function destroy(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password ghalat hai.'])->withInput();
        }

        $user->clearOfflinePin();

        return back()->with('success', 'Offline PIN hata diya gaya hai.');
    }

    /** Tenant Admin: kisi user ka PIN reset (clear) karein. */
    public function reset(Request $request, User $user)
    {
        $admin = $request->user();

        // Sirf apne tenant ke user ka PIN reset ho sakta hai
        // (Super Admin ke liye tenant_id null hota hai — woh yahan nahi aata).
        if (!$admin->isSuperAdmin() && (int) $user->tenant_id !== (int) $admin->tenant_id) {
            abort(403, 'Yeh user aap ke account ka nahi hai.');
        }

        $user->clearOfflinePin();

        return back()->with('success', $user->name . ' ka Offline PIN reset kar diya gaya hai. User profile se naya PIN set kar sakta hai.');
    }
}
