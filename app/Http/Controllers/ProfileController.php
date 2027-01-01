<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail
                && config('auth.verification_required'),
            'googleLinked' => $request->user()->google_id !== null,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->safe()->except('current_password'));

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
            // Card 7599: the Google account belonged to the old address. Once the new
            // address is verified, signing in with its Google account links that one.
            $request->user()->google_id = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Card 7599: remove the linked Google account. It asks for the password, so
     * nobody removes their only way in.
     */
    public function unlinkGoogle(Request $request): RedirectResponse
    {
        $request->validate([
            'google_password' => ['required', 'string', 'current_password'],
        ]);

        $request->user()->forceFill(['google_id' => null])->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): SymfonyResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Inertia::clearHistory();

        // A full load: the page the browser has open still holds the account's data.
        return Inertia::location('/');
    }
}
