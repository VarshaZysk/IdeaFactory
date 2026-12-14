<x-layouts.layout :title="$idea->title.' · iDea'">
    @php
        $stepsTotal = $idea->steps->count();
        $stepsDone = $idea->steps->where('completed', true)->count();
        $stepsPercent = $stepsTotal > 0 ? (int) round($stepsDone / $stepsTotal * 100) : 0;

        $stepsMessage = match (true) {
            $stepsTotal === 0 => null,
            $stepsDone === 0 => 'Flick the switch: start with step one.',
            $stepsDone === $stepsTotal => 'Fully lit. Every step is done.',
            $stepsTotal - $stepsDone === 1 => 'One step left. Finish strong.',
            default => ($stepsTotal - $stepsDone).' steps left until this idea glows.',
        };
    @endphp

    <div class="mx-auto max-w-3xl" x-data="{}">

        {{-- Top bar --}}
        <div class="mb-8 flex items-center justify-between">
            <a href="/ideas" class="flex items-center gap-2 text-sm text-muted-foreground transition hover:text-foreground">
                <x-icons.arrow-back class="h-4 w-4" />
                Back to Ideas
            </a>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    data-test="edit-idea-button"
                    @click="$dispatch('open-modal', 'edit-idea')"
                    class="btn btn-outlined btn-sm"
                >
                    Edit
                </button>

                <form action="/ideas/{{ $idea->id }}" method="POST">
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-danger btn-sm">
                        Delete
                    </button>
                </form>
            </div>
        </div>

        {{-- Featured image --}}
        @if ($idea->featured_image)
            <div class="mb-8 overflow-hidden rounded-3xl border border-border">
                <img
                    src="{{ asset('storage/' . $idea->featured_image) }}"
                    alt="{{ $idea->title }}"
                    class="max-h-80 w-full object-cover"
                >
            </div>
        @endif

        {{-- Title + meta --}}
        <div class="flex flex-wrap items-center gap-3">
            <x-idea-status :status="$idea->status" />

            <span class="text-sm text-muted-foreground">
                Updated {{ $idea->updated_at->diffForHumans() }}
            </span>
        </div>

        <h1 class="mt-4 font-display text-4xl font-semibold leading-tight md:text-5xl">
            {{ $idea->title }}
        </h1>

        @if ($idea->description)
            {{-- Rendered Markdown. Safe to output unescaped because the
                 Idea model strips raw HTML and unsafe links first. --}}
            <div class="prose prose-filament prose-lg mt-5 max-w-none">
                {!! $idea->formatted_description !!}
            </div>
        @endif

        {{-- Actionable steps --}}
        @if ($stepsTotal > 0)
            <section class="mt-10 rounded-3xl border border-border bg-card p-6 md:p-8">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <h2 class="font-display text-2xl font-semibold">Actionable steps</h2>
                    <span class="font-display text-2xl font-semibold text-glow">{{ $stepsPercent }}%</span>
                </div>

                <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-border">
                    <div class="h-full rounded-full bg-primary glow transition-all" style="width: {{ $stepsPercent }}%"></div>
                </div>

                <p class="mt-3 text-sm text-muted-foreground">{{ $stepsMessage }}</p>

                <ul class="mt-6 space-y-2">
                    @foreach ($idea->steps as $step)
                        <li>
                            <form action="{{ route('step.update', $step) }}" method="POST"
                                class="flex items-center gap-3 rounded-xl border border-transparent px-3 py-2.5 transition hover:border-border hover:bg-background/50">
                                @csrf
                                @method('PATCH')

                                <input
                                    type="checkbox"
                                    onchange="this.form.submit()"
                                    {{ $step->completed ? 'checked' : '' }}
                                    class="h-5 w-5 cursor-pointer rounded accent-primary"
                                    aria-label="Toggle step: {{ $step->description }}"
                                >

                                <span class="{{ $step->completed ? 'text-muted-foreground line-through' : 'text-foreground' }}">
                                    {{ $step->description }}
                                </span>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Relevant links --}}
        @if ($idea->links && count($idea->links))
            <section class="mt-8">
                <h2 class="font-display text-2xl font-semibold">Relevant links</h2>

                <div class="mt-4 space-y-2">
                    @foreach ($idea->links as $link)
                        <a href="{{ $link }}" target="_blank" rel="noopener"
                            class="flex items-center justify-between gap-3 rounded-xl border border-border bg-card px-4 py-3 text-sm transition hover:border-primary/50 hover:text-primary">
                            <span class="truncate">{{ $link }}</span>
                            <x-icons.external class="h-4 w-4 shrink-0" />
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

    </div>

    {{-- Reusable idea modal --}}
    <x-ideas.modal :idea="$idea" />

</x-layouts.layout>