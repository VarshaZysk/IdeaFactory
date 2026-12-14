<x-layouts.layout title="Register · iDea">
    <x-form
        title="Create your account"
        description="Start turning sparks into finished ideas."
        heading="Every bright idea starts with a flick of the switch."
    >
        <form action="/register" method="POST" class="space-y-5">
            @csrf

            <x-form.field label="Name" name="name" placeholder="Varsha" />
            <x-form.field label="Email" name="email" type="email" placeholder="you@example.com" />
            <x-form.field label="Password" name="password" type="password" placeholder="At least 8 characters" />

            <button type="submit" class="btn w-full">
                Create Account
            </button>

            <p class="text-center text-sm text-muted-foreground">
                Already have an account?
                <a href="/login" class="font-medium text-primary hover:underline">Log in</a>
            </p>
        </form>
    </x-form>
</x-layouts.layout>