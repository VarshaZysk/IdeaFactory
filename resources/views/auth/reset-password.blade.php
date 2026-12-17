<x-layouts.layout title="Choose a new password · iDea">
    <x-form
        title="Choose a new password"
        description="At least 8 characters. You'll use it to sign in from now on."
        heading="A fresh start. Your ideas are right where you left them."
    >
        <form action="{{ route('password.update') }}" method="POST" class="space-y-5">
            @csrf

            {{-- The secret token from the email link --}}
            <input type="hidden" name="token" value="{{ $token }}">

            <x-form.field label="Email" name="email" type="email" :value="$email" />
            <x-form.field label="New password" name="password" type="password" autofocus />
            <x-form.field label="Confirm new password" name="password_confirmation" type="password" />

            <button type="submit" class="btn w-full">
                Save new password
            </button>
        </form>
    </x-form>
</x-layouts.layout>