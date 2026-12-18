<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Step 1 of "Forgot password": the user types their email,
 * and we email them a link to choose a new password.
 */
class PasswordResetLinkController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function store(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Laravel creates a one-time token (valid 60 minutes) and emails the link.
        $status = Password::sendResetLink($request->only('email'));

        // Asked again within 60 seconds: ask them to wait.
        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Please wait a minute before asking again.']);
        }

        // Same message whether or not the email has an account,
        // so nobody can use this form to find out who is registered.
        return back()->with('status', 'If that email has an account, a reset link is on its way. Check your inbox.');
    }
}
