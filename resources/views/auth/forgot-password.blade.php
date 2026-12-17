<x-layouts.layout title="Forgot password · iDea">
    <x-form
        title="Forgot your password?"
        description="Type your email and we'll send you a link to choose a new one."
        heading="Lost the key? We'll light the way back in."
    >
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-primary/30 bg-primary/10 px-4 py-3 text-sm text-glow" data-test="reset-status">
                {{ session('status') }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-5">
            @csrf

            <x-form.field label="Email" name="email" type="email" placeholder="you@example.com" autofocus />

            <button type="submit" class="btn w-full">
                Email me a reset link
            </button>

            <p class="text-center text-sm text-muted-foreground">
                Remembered it?
                <a href="{{ route('login') }}" class="font-medium text-primary hover:underline">Back to sign in</a>
            </p>
        </form>
    </x-form>
</x-layouts.layout>