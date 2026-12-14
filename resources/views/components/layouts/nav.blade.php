<nav class="sticky top-0 z-40 border-b border-border/70 bg-background/80 backdrop-blur">
    <div class="mx-auto flex h-18 max-w-6xl items-center justify-between px-6">

        {{-- Logo + wordmark --}}
        <a href="/ideas" class="flex items-center gap-3">
            <x-logo />
            <span class="font-display text-2xl font-semibold tracking-tight">
                <span class="text-primary glow-text">i</span>Dea
            </span>
        </a>

        <div class="flex items-center gap-3">
            @guest
                <a href="/login" class="btn btn-ghost btn-sm">Login</a>
                <a href="/register" class="btn btn-sm">Get started</a>
            @endguest

            @auth
                <a href="/ideas" class="btn btn-ghost btn-sm hidden sm:inline-flex">My ideas</a>

                <a href="{{ route('profile.edit') }}"
                    class="flex items-center gap-2 rounded-xl px-2 py-1 text-sm font-medium transition hover:bg-card-hover">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary/15 text-sm font-semibold text-primary">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                </a>

                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outlined btn-sm">
                        Logout
                    </button>
                </form>
            @endauth
        </div>

    </div>
</nav>