<x-layouts.layout title="Login · iDea">
    <x-form
        title="Welcome back"
        description="Your ideas have been waiting for you."
        heading="The light's still on. Pick up where you left off."
    >
        <form action="/login" method="POST" class="space-y-5">
            @csrf

            <x-form.field label="Email" name="email" type="email" placeholder="you@example.com" />
            <x-form.field label="Password" name="password" type="password" />

            <div class="-mt-2 text-right">
                <a href="{{ route('password.request') }}" class="text-sm text-primary hover:underline">Forgot password?</a>
            </div>

            <button type="submit" class="btn w-full">
                Sign In
            </button>

            <p class="text-center text-sm text-muted-foreground">
                New here?
                <a href="/register" class="font-medium text-primary hover:underline">Create an account</a>
            </p>
        </form>
    </x-form>
</x-layouts.layout>