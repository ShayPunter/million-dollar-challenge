<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        // Card 7605: sent after the answer, so the wait is the same for every address.
        $credentials = $request->only('email');
        defer(fn () => rescue(fn () => Password::sendResetLink($credentials)));

        // Card 5532: the same answer whether or not the address has an account
        // (and when the broker throttles a repeat, which only follows a real send).
        return back()->with('status', __(Password::RESET_LINK_SENT));
    }
}
