<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('success', 'Profil mis à jour.');
    }

    /**
     * Change the password. The account's other sessions end on their next request (auth.session middleware);
     * this one is renewed with the new password, along with its "remember me" cookie when it has one.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], ['current_password' => 'mot de passe actuel', 'password' => 'nouveau mot de passe']);

        $user = $request->user();
        $user->update(['password' => $validated['password']]);

        Auth::guard('web')->login($user, remember: $request->hasCookie(Auth::guard('web')->getRecallerName()));

        return back()->with('success', 'Mot de passe modifié.');
    }
}
