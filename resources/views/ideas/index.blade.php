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

            {{-- Create idea --}}
            <button
                type="button"
                data-test="create-idea-button"
                @click="$dispatch('open-modal', 'create-idea')"
                class="group mb-6 flex w-full items-center gap-5 rounded-2xl border border-dashed border-border bg-card/50 p-6 text-left transition hover:border-primary/60 hover:bg-card"
            >
                <span class="flex h-12 w-12 items-center justify-center rounded-xl border border-border text-2xl text-muted-foreground transition group-hover:border-primary group-hover:text-primary">
                    +
                </span>
                <span>
                    <span class="block text-lg font-semibold">New idea</span>
                    <span class="block text-sm text-muted-foreground">What's the spark? Catch it before it fades.</span>
                </span>
            </button>

            {{-- Idea cards --}}
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($ideas as $idea)
                    @php
                        $stepsTotal = $idea->steps->count();
                        $stepsDone = $idea->steps->where('completed', true)->count();
                    @endphp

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

                        <div class="mb-3">
                            <x-idea-status :status="$idea->status" />
                        </div>

                        <h3 class="text-lg font-semibold transition group-hover:text-primary">
                            {{ $idea->title }}
                        </h3>

                        <p class="mt-2 line-clamp-3 flex-1 text-sm leading-6 text-muted-foreground">
                            {{ $idea->description
                                ? Str::limit(strip_tags($idea->formatted_description), 160)
                                : 'No description added yet.' }}
                        </p>

                        @if ($stepsTotal > 0)
                            <div class="mt-4">
                                <div class="mb-1.5 flex justify-between text-xs text-muted-foreground">
                                    <span>Steps</span>
                                    <span>{{ $stepsDone }}/{{ $stepsTotal }}</span>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-border">
                                    <div class="h-full rounded-full bg-primary" style="width: {{ round($stepsDone / $stepsTotal * 100) }}%"></div>
                                </div>
                            </div>
                        @endif

                        <div class="mt-5 flex items-center justify-between border-t border-border pt-4">
                            <span class="text-xs text-muted-foreground">
                                {{ $idea->created_at->format('M d, Y') }}
                            </span>

                            <span class="text-sm font-medium text-primary transition group-hover:translate-x-1">
                                View idea →
                            </span>
                        </div>
                    </x-card>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-border px-6 py-16 text-center">
                        <x-logo size="lg" class="mx-auto opacity-60" />

                        <h3 class="mt-6 font-display text-2xl font-semibold">
                            The room is dark
                        </h3>

                        <p class="mt-2 text-sm text-muted-foreground">
                            Add your first idea and switch on the light.
                        </p>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Reusable idea modal --}}
        <x-ideas.modal />

    </div>
</x-layouts.layout>