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

                {{-- Bell: due-date reminders --}}
                @php
                    $unreadCount = auth()->user()->unreadNotifications()->count();
                    $latestNotifications = auth()->user()->notifications()->latest()->take(5)->get();
                @endphp

                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" @click="open = ! open"
                        class="relative flex h-9 w-9 items-center justify-center rounded-xl text-muted-foreground transition hover:bg-card-hover hover:text-foreground"
                        aria-label="Reminders{{ $unreadCount ? ', '.$unreadCount.' unread' : '' }}" :aria-expanded="open"
                        data-test="notification-bell">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2 -3v-3a7 7 0 0 1 4 -6" />
                            <path d="M9 17v1a3 3 0 0 0 6 0v-1" />
                        </svg>

                        @if ($unreadCount)
                            <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-primary-foreground"
                                data-test="notification-count">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </button>

                    <div x-show="open" x-transition style="display: none"
                        class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-border bg-card shadow-xl">
                        <div class="flex items-center justify-between border-b border-border px-4 py-3">
                            <span class="text-sm font-semibold">Reminders</span>

                            @if ($unreadCount)
                                <form action="{{ route('notifications.read-all') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium text-primary hover:underline">
                                        Mark all as read
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="max-h-96 overflow-y-auto">
                            @forelse ($latestNotifications as $notification)
                                <div class="border-b border-border px-4 py-3 last:border-0 {{ $notification->read_at ? 'opacity-60' : '' }}">
                                    @php
                                        // The heading opens the first idea in the reminder (most reminders have just one).
                                        $firstItem = $notification->data['items'][0] ?? null;
                                    @endphp

                                    <a href="{{ route('notifications.open', ['notification' => $notification->id, 'to' => $firstItem['url'] ?? '']) }}"
                                        class="flex items-center gap-2 text-sm font-medium hover:text-primary"
                                        data-test="notification-heading">
                                        @unless ($notification->read_at)
                                            <span class="h-2 w-2 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                                        @endunless
                                        {{ $notification->data['summary'] ?? 'Reminder' }}
                                    </a>

                                    <ul class="mt-2 space-y-1">
                                        @foreach ($notification->data['items'] ?? [] as $item)
                                            <li>
                                                <a href="{{ route('notifications.open', ['notification' => $notification->id, 'to' => $item['url']]) }}"
                                                    class="block rounded-lg px-2 py-1 text-xs transition hover:bg-card-hover">
                                                    <span class="{{ ($item['state'] ?? '') === 'overdue' ? 'text-danger' : 'text-glow' }}">{{ $item['label'] }}</span>
                                                    <span class="text-foreground"> · {{ $item['title'] }}</span>
                                                    <span class="block text-muted-foreground">{{ $item['next'] }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <p class="mt-1 text-[11px] text-muted-foreground">{{ $notification->created_at->diffForHumans() }}</p>
                                </div>
                            @empty
                                <p class="px-4 py-6 text-center text-sm text-muted-foreground">
                                    No reminders yet. You'll see due dates here.
                                </p>
                            @endforelse
                        </div>
                    </div>
                </div>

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