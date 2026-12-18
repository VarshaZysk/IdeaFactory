<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\EmailChanged;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(#[CurrentUser] User $user): Response
    {
        return Inertia::render('Profile/Edit', [
            'profile' => $user->only('name', 'email'),
        ]);
    }

    public function update(Request $request, #[CurrentUser] User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        // Remember the old address before we overwrite it.
        $originalEmail = $user->email;

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        // Only change the password when one was typed in.
        // (A blank value would hit the NOT NULL constraint on the column.)
        if (filled($validated['password'] ?? null)) {
            $user->password = $validated['password']; // hashed by the model cast
        }

        $user->save();

        // Tell the OLD address, in case someone else made this change.
        // $user->notify() would go to the new address, so we route it on demand.
        if ($originalEmail !== $user->email) {
            Notification::route('mail', $originalEmail)
                ->notify(new EmailChanged($user, $originalEmail));
        }

        return redirect()->route('profile.edit')
            ->with('success', 'Profile updated.');
    }
}
