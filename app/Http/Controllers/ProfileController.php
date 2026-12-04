<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * The logged-in user's own profile: name + photo. No permission
     * needed — every authenticated user manages only their own.
     */
    public function edit(): View
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = auth()->user();
        $user->name = $validated['name'];

        if ($request->hasFile('profile_photo')) {
            $user->deleteProfilePhoto();
            $user->profile_photo_path = User::storeProfilePhoto($request->file('profile_photo'));
        }

        $user->save();

        return redirect()->route('profile.edit')
            ->with('success', 'Profile updated.');
    }
}
