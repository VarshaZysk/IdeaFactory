<x-layouts.layout title="My Ideas · iDea">
    @php
        $total = $statusCounts['all'];
        $done = $statusCounts['completed'] ?? 0;
        $percent = $total > 0 ? (int) round($done / $total * 100) : 0;

        $message = match (true) {
            $total === 0 => 'No bulbs yet. Capture your first spark below.',
            $percent === 0 => 'Every bulb is waiting. Flick the switch on one today.',
            $percent < 50 => 'The filament is warming up. Keep going.',
            $percent < 100 => 'Almost fully lit. Finish strong.',
            default => 'Every bulb is glowing. Time for a new spark?',
        };

        $filters = [
            null => ['label' => 'All', 'count' => $statusCounts['all']],
            'pending' => ['label' => 'Pending', 'count' => $statusCounts['pending'] ?? 0],
            'in_progress' => ['label' => 'In Progress', 'count' => $statusCounts['in_progress'] ?? 0],
            'completed' => ['label' => 'Completed', 'count' => $statusCounts['completed'] ?? 0],
        ];
    @endphp

    <div class="space-y-10" x-data="{}">

        {{-- Hero: motivation + overall progress --}}
        <section class="relative overflow-hidden rounded-3xl border border-border bg-card p-8 md:p-10">
            <div class="pointer-events-none absolute -right-20 -top-20 h-72 w-72 rounded-full bg-primary/20 blur-3xl"></div>

            <div class="relative flex flex-col gap-8 md:flex-row md:items-center md:justify-between">
                <div class="max-w-xl">
                    <p class="text-sm font-medium uppercase tracking-widest text-primary">
                        Hello, {{ auth()->user()->name }}
                    </p>

                    <h1 class="mt-3 font-display text-4xl font-semibold leading-tight md:text-5xl">
                        Great ideas take time to <span class="text-primary glow-text">glow</span>.
                    </h1>

                    <p class="mt-4 text-muted-foreground">{{ $message }}</p>
                </div>

                {{-- Progress card --}}
                <div class="w-full rounded-2xl border border-border bg-background/60 p-6 md:w-72">
                    <div class="flex items-end justify-between">
                        <span class="text-sm text-muted-foreground">Ideas lit</span>
                        <span class="font-display text-3xl font-semibold text-glow">{{ $percent }}%</span>
                    </div>

                    <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-border">
                        <div class="h-full rounded-full bg-primary glow transition-all" style="width: {{ $percent }}%"></div>
                    </div>

                    <p class="mt-3 text-sm text-muted-foreground">
                        <span class="font-semibold text-foreground">{{ $done }}</span> of {{ $total }} ideas completed
                    </p>
                </div>
            </div>
        </section>

        <section>
            {{-- Heading --}}
            <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="font-display text-3xl font-semibold">Your ideas</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Everything you're dreaming up and building.
                    </p>
                </div>

                {{-- Status filters --}}
                <div class="flex flex-wrap gap-2">
                    @foreach ($filters as $value => $filter)
                        @php $active = request('status') === ($value ?: null); @endphp

                        <a href="{{ $value ? '/ideas?status='.$value : '/ideas' }}"
                            class="rounded-full border px-4 py-1.5 text-sm transition
                            {{ $active
                                ? 'border-primary bg-primary font-semibold text-primary-foreground'
                                : 'border-border text-muted-foreground hover:border-primary/50 hover:text-foreground' }}">
                            {{ $filter['label'] }}
                            <span class="{{ $active ? 'opacity-70' : 'text-muted-foreground/70' }}">{{ $filter['count'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Search by meaning --}}
            <form action="/ideas" method="GET" class="mb-6" role="search" data-test="idea-search">
                @if (request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif

                <label for="q" class="sr-only">Search your ideas by meaning</label>

                <div class="flex gap-2">
                    <input
                        type="search"
                        id="q"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Search by meaning, e.g. &quot;something about cooking&quot;"
                        class="input"
                    >

                    <button type="submit" class="btn shrink-0">Search</button>
                </div>

                <p class="mt-2 text-xs text-muted-foreground">
                    Finds ideas with the same meaning, even when they use different words.
                </p>
            </form>

            @if ($search !== '')
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-card px-4 py-3 text-sm"
                    data-test="search-summary">
                    <span>
                        @if ($searchFallback)
                            Meaning search is unavailable right now, so these are plain word matches for
                        @else
                            {{ $ideas->count() }} {{ Str::plural('idea', $ideas->count()) }} matching the meaning of
                        @endif
                        <span class="font-semibold text-glow">"{{ $search }}"</span>
                    </span>

                    <a href="{{ request('status') ? '/ideas?status='.request('status') : '/ideas' }}"
                        class="text-muted-foreground transition hover:text-foreground">
                        Clear search
                    </a>
                </div>
            @endif

            {{-- Create idea: type it, or speak it --}}
            <div class="mb-6 grid gap-4 md:grid-cols-3">
                <button
                    type="button"
                    data-test="create-idea-button"
                    @click="$dispatch('open-modal', 'create-idea')"
                    class="group flex w-full items-center gap-5 rounded-2xl border border-dashed border-border bg-card/50 p-6 text-left transition hover:border-primary/60 hover:bg-card md:col-span-2"
                >
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-border text-2xl text-muted-foreground transition group-hover:border-primary group-hover:text-primary">
                        +
                    </span>
                    <span>
                        <span class="block text-lg font-semibold">New idea</span>
                        <span class="block text-sm text-muted-foreground">What's the spark? Catch it before it fades.</span>
                    </span>
                </button>

                <button
                    type="button"
                    data-test="speak-idea-button"
                    @click="$dispatch('open-modal', 'voice-idea')"
                    class="group flex w-full items-center gap-5 rounded-2xl border border-dashed border-primary/40 bg-primary/5 p-6 text-left transition hover:border-primary hover:bg-primary/10"
                >
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-primary/50 text-primary transition group-hover:bg-primary group-hover:text-primary-foreground">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="9" y="2" width="6" height="12" rx="3" />
                            <path d="M5 10a7 7 0 0 0 14 0M12 17v4M8 21h8" />
                        </svg>
                    </span>
                    <span>
                        <span class="block text-lg font-semibold">Speak an idea</span>
                        <span class="block text-sm text-muted-foreground">Talk. AI turns it into a plan.</span>
                    </span>
                </button>
            </div>

            {{-- Idea cards --}}
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($ideas as $idea)
                    <x-card href="{{ route('idea.show', $idea) }}"
                        class="group flex flex-col transition duration-200 hover:-translate-y-1 hover:border-primary/50 hover:bg-card-hover">

                        @if ($idea->featured_image)
                            <div class="-mx-5 -mt-5 mb-5 overflow-hidden rounded-t-2xl">
                                <img
                                    src="{{ asset('storage/' . $idea->featured_image) }}"
                                    alt="{{ $idea->title }}"
                                    class="aspect-[8/5] w-full object-cover transition duration-300 group-hover:scale-105"
                                >
                            </div>
                        @endif

                        <div class="mb-3 flex items-center justify-between gap-2">
                            <x-idea-status :status="$idea->status" />

                            @isset($scores[$idea->id])
                                <span class="rounded-full border border-primary/50 px-2 py-0.5 text-xs font-semibold text-glow"
                                    data-test="match-score">
                                    {{ $scores[$idea->id] }}% match
                                </span>
                            @endisset
                        </div>

                        <h3 class="text-lg font-semibold transition group-hover:text-primary">
                            {{ $idea->title }}
                        </h3>

                        <p class="mt-2 line-clamp-3 flex-1 text-sm leading-6 text-muted-foreground">
                            {{ $idea->description
                                ? Str::limit(strip_tags($idea->formatted_description), 160)
                                : 'No description added yet.' }}
                        </p>

                        {{-- Progress + next step (counts come from withProgress(), no step rows loaded) --}}
                        @if ($idea->steps_count > 0)
                            <div class="mt-4" data-test="idea-progress">
                                <div class="mb-1.5 flex justify-between text-xs text-muted-foreground">
                                    <span>{{ $idea->completed_steps_count }}/{{ $idea->steps_count }} steps</span>
                                    <span class="font-semibold {{ $idea->progress === 100 ? 'text-glow' : 'text-foreground' }}">{{ $idea->progress }}%</span>
                                </div>

                                <div class="h-1.5 overflow-hidden rounded-full bg-border"
                                    role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $idea->progress }}"
                                    aria-label="{{ $idea->title }} progress">
                                    <div class="h-full rounded-full bg-primary {{ $idea->progress === 100 ? 'glow' : '' }}"
                                        style="width: {{ $idea->progress }}%"></div>
                                </div>

                                @if ($idea->nextStep)
                                    <p class="mt-3 flex items-start gap-2 text-sm" data-test="idea-next-step">
                                        <span class="shrink-0 rounded-full bg-primary/15 px-2 py-0.5 text-xs font-semibold text-glow">Up next</span>
                                        <span class="line-clamp-1 text-foreground">{{ $idea->nextStep->description }}</span>
                                    </p>
                                @elseif ($idea->status === \App\IdeaStatus::Completed)
                                    <p class="mt-3 text-sm font-medium text-glow" data-test="idea-next-step">
                                        All steps done. This idea is fully lit.
                                    </p>
                                @else
                                    <p class="mt-3 flex items-start gap-2 text-sm" data-test="idea-next-step">
                                        <span class="shrink-0 rounded-full border border-primary/60 px-2 py-0.5 text-xs font-semibold text-glow">Ready</span>
                                        <span class="text-foreground">All steps done. Ready to mark as completed.</span>
                                    </p>
                                @endif
                            </div>
                        @else
                            <p class="mt-4 text-sm text-muted-foreground" data-test="idea-next-step">
                                No steps yet. Add one to start making progress.
                            </p>
                        @endif

                        <div class="mt-5 flex items-center justify-between border-t border-border pt-4">
                            <span class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                {{ $idea->created_at->format('M d, Y') }}

                                <x-due-date :date="$idea->due_on" :done="$idea->status === \App\IdeaStatus::Completed" />
                            </span>

                            <span class="text-sm font-medium text-primary transition group-hover:translate-x-1">
                                View idea →
                            </span>
                        </div>
                    </x-card>
                @empty
                    @if ($search !== '')
                        <div class="col-span-full rounded-2xl border border-dashed border-border px-6 py-16 text-center">
                            <h3 class="font-display text-2xl font-semibold">Nothing close to that</h3>

                            <p class="mt-2 text-sm text-muted-foreground">
                                No idea matches the meaning of "{{ $search }}". Try describing it differently.
                            </p>
                        </div>
                    @else
                        <div class="col-span-full rounded-2xl border border-dashed border-border px-6 py-16 text-center">
                            <x-logo size="lg" class="mx-auto opacity-60" />

                            <h3 class="mt-6 font-display text-2xl font-semibold">
                                The room is dark
                            </h3>

                            <p class="mt-2 text-sm text-muted-foreground">
                                Add your first idea and switch on the light.
                            </p>
                        </div>
                    @endif
                @endforelse
            </div>
        </section>

        {{-- Reusable idea modal --}}
        <x-ideas.modal />

        
        {{-- "Speak an idea" --}}
        <x-ideas.voice-modal />

    </div>
</x-layouts.layout>