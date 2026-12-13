<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->fill([
            'name'  => $validated['name'],
            'email' => $validated['email'],
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->boolean('remove_photo') && $user->profile_photo) {
            $this->deleteLocalFile($user->profile_photo);
            $user->profile_photo = null;
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo) {
                $this->deleteLocalFile($user->profile_photo);
            }

            $dir = public_path('uploads/profiles');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $file = $request->file('profile_photo');
            $filename = 'user-' . $user->id . '-' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $user->profile_photo = 'uploads/profiles/' . $filename;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->profile_photo) {
            $this->deleteLocalFile($user->profile_photo);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    private function deleteLocalFile(string $relativePath): void
    {
        if (str_starts_with($relativePath, 'uploads/')) {
            $full = public_path($relativePath);
            if (is_file($full)) {
                @File::delete($full);
            }
        }
    }
}
