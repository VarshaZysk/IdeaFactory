<x-layouts.layout title="Edit Profile · iDea">
    <x-form
        title="Edit your account"
        description="Update your name, email, or password."
        heading="Keep your workshop tidy. Your ideas will thank you."
    >
        <form action="{{ route('profile.update') }}" method="POST" class="space-y-5">
            @csrf
            @method('PATCH')

            <x-form.field label="Name" name="name" :value="$user->name" />
            <x-form.field label="Email" name="email" type="email" :value="$user->email" />

            <div class="border-t border-border pt-5">
                <p class="mb-4 text-sm text-muted-foreground">
                    Leave the password fields blank to keep your current password.
                </p>

                <div class="space-y-5">
                    <x-form.field
                        label="New Password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                    />

                    <x-form.field
                        label="Confirm New Password"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                    />
                </div>
            </div>

            <button type="submit" class="btn w-full">
                Update Account
            </button>
        </form>
    </x-form>
</x-layouts.layout>