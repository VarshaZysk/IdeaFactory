<x-layouts.layout :title="$idea->title.' · iDea'">
    @php
        $stepsTotal = $idea->steps->count();
        $stepsDone = $idea->steps->where('completed', true)->count();
        $stepsPercent = $stepsTotal > 0 ? (int) round($stepsDone / $stepsTotal * 100) : 0;

        // Steps are already loaded on this page, so pick the next one from the
        // collection instead of running another query. Same rule as Idea::nextStep():
        // the open step with the lowest id.
        $nextStep = $idea->steps->sortBy('id')->firstWhere('completed', false);

        $isCompleted = $idea->status === \App\IdeaStatus::Completed;

        // Every step is done, but the user hasn't marked the idea as completed yet.
        $readyToComplete = $stepsTotal > 0 && $stepsDone === $stepsTotal && ! $isCompleted;

        // The steps handed to Alpine so ticking can update the page without a reload.
        $stepsForAlpine = $idea->steps
            ->map(fn ($step) => ['id' => $step->id, 'completed' => (bool) $step->completed])
            ->values();

        $stepsMessage = match (true) {
            $stepsTotal === 0 => null,
            $stepsDone === 0 => 'Flick the switch: start with step one.',
            $stepsDone === $stepsTotal => $isCompleted ? 'Fully lit. Every step is done.' : 'Every step is done.',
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

                <x-due-date :date="$idea->due_on" :done="$idea->status === \App\IdeaStatus::Completed" />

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

        {{-- Actionable steps: ticking a box saves in the background (no page reload) --}}
        @if ($stepsTotal > 0)
            <section class="mt-10 rounded-3xl border border-border bg-card p-6 md:p-8"
                x-data="stepTracker({
                    steps: @js($stepsForAlpine),
                    ideaCompleted: @js($isCompleted),
                    csrfToken: @js(csrf_token()),
                })">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <h2 class="font-display text-2xl font-semibold">Actionable steps</h2>
                    <span class="font-display text-2xl font-semibold text-glow" x-text="percent + '%'">{{ $stepsPercent }}%</span>
                </div>

                <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-border">
                    <div class="h-full rounded-full bg-primary glow transition-all duration-300"
                        style="width: {{ $stepsPercent }}%" :style="{ width: percent + '%' }"></div>
                </div>

                <p class="mt-3 text-sm text-muted-foreground" x-text="message">{{ $stepsMessage }}</p>

                {{-- Shown if saving a tick fails (the tick is undone) --}}
                <p class="mt-3 rounded-xl border border-danger/40 bg-danger/10 px-4 py-2 text-sm text-danger"
                    x-show="error" x-text="error" style="display: none" data-test="step-error"></p>

                {{-- Nudge: all steps done, but the idea is not marked completed yet.
                     Always in the page for unfinished ideas; Alpine shows it the moment the last box is ticked. --}}
                @unless ($isCompleted)
                    <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-primary/40 bg-primary/10 p-4 sm:flex-row sm:items-center sm:justify-between"
                        data-test="ready-to-complete" data-ready="{{ $readyToComplete ? 'yes' : 'no' }}"
                        x-show="ready" x-transition @unless ($readyToComplete) style="display: none" @endunless>
                        <p class="text-sm">
                            <span class="font-semibold text-glow">All steps done.</span>
                            Mark this idea as completed?
                        </p>

                        <form action="{{ route('idea.complete', $idea) }}" method="POST">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn btn-sm" data-test="complete-idea-button">
                                Mark as completed
                            </button>
                        </form>
                    </div>
                @endunless

                <ul class="mt-6 space-y-2">
                    @foreach ($idea->steps as $step)
                        <li>
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-transparent px-3 py-2.5 transition hover:border-border hover:bg-background/50">
                                <input
                                    type="checkbox"
                                    {{ $step->completed ? 'checked' : '' }}
                                    :checked="isDone({{ $step->id }})"
                                    @change="toggle({{ $step->id }})"
                                    class="h-5 w-5 cursor-pointer rounded accent-primary"
                                    aria-label="Toggle step: {{ $step->description }}"
                                    data-test="step-checkbox"
                                >

                                <span :class="isDone({{ $step->id }}) ? 'text-muted-foreground line-through' : 'text-foreground'">
                                    {{ $step->description }}
                                </span>

                                <span class="ml-auto shrink-0 rounded-full bg-primary/15 px-2 py-0.5 text-xs font-semibold text-glow"
                                    x-show="nextId === {{ $step->id }}"
                                    @unless ($nextStep && $nextStep->is($step)) style="display: none" @endunless
                                    data-test="next-step-badge" data-next="{{ $nextStep && $nextStep->is($step) ? 'yes' : 'no' }}">
                                    Up next
                                </span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- AI step ideas: suggestions are only saved when the user picks them --}}
        <section class="mt-8 rounded-3xl border border-dashed border-primary/40 bg-card/50 p-6 md:p-8" data-test="ai-steps">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="font-display text-2xl font-semibold">Need ideas for next steps?</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Let AI suggest a few. Nothing is saved until you choose.
                    </p>
                </div>

                <form action="{{ route('step-suggestions.store', $idea) }}" method="POST"
                    x-data="{ loading: false }" @submit="loading = true">
                    @csrf

                    <button type="submit" class="btn btn-outlined disabled:cursor-wait disabled:opacity-60"
                        :disabled="loading" data-test="suggest-steps-button">
                        <span x-text="loading ? 'Thinking…' : 'Suggest steps with AI'">Suggest steps with AI</span>
                    </button>
                </form>
            </div>

            @session('ai_error')
                <p class="mt-4 rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger" data-test="ai-error">
                    {{ $value }}
                </p>
            @endsession

            @if ($suggestions = session('step_suggestions'))
                <form action="{{ route('step.store', $idea) }}" method="POST" class="mt-6"
                    x-data="{ selected: {{ count($suggestions) }} }" data-test="step-suggestions">
                    @csrf

                    <p class="mb-3 text-sm text-muted-foreground">Untick any you don't want, then add the rest.</p>

                    <ul class="space-y-2">
                        @foreach ($suggestions as $suggestion)
                            <li>
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-border bg-background/50 px-3 py-2.5 transition hover:border-primary/50">
                                    <input
                                        type="checkbox"
                                        name="steps[]"
                                        value="{{ $suggestion }}"
                                        checked
                                        @change="selected += $event.target.checked ? 1 : -1"
                                        class="h-5 w-5 cursor-pointer rounded accent-primary"
                                    >
                                    <span>{{ $suggestion }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
                        <a href="{{ route('idea.show', $idea) }}" class="btn btn-ghost btn-sm">Discard</a>

                        <button type="submit" class="btn btn-sm disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="selected === 0" data-test="add-suggested-steps-button">
                            Add selected steps
                        </button>
                    </div>
                </form>
            @endif

            @error('steps')
                <p class="mt-3 text-sm text-danger">{{ $message }}</p>
            @enderror
        </section>

        {{-- Similar ideas: found by meaning, using the stored embeddings --}}
        @if ($similarIdeas->isNotEmpty())
            <section class="mt-8" data-test="similar-ideas">
                <h2 class="font-display text-2xl font-semibold">Similar ideas</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    These mean nearly the same thing. Maybe merge them, or build on one?
                </p>

                <div class="mt-4 space-y-2">
                    @foreach ($similarIdeas as $match)
                        <a href="{{ route('idea.show', $match['idea']) }}"
                            class="flex items-center justify-between gap-3 rounded-xl border border-border bg-card px-4 py-3 transition hover:border-primary/50">
                            <span class="flex min-w-0 items-center gap-3">
                                <x-idea-status :status="$match['idea']->status" />
                                <span class="truncate font-medium">{{ $match['idea']->title }}</span>
                            </span>

                            <span class="shrink-0 text-sm font-semibold text-glow">
                                {{ (int) round($match['score'] * 100) }}% match
                            </span>
                        </a>
                    @endforeach
                </div>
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

    {{-- Step ticking without a page reload (used by the "Actionable steps" section) --}}
    <script>
        document.addEventListener('alpine:init', () => {
            window.Alpine.data('stepTracker', (config) => ({
                steps: config.steps,                 // [{ id, completed }], in order
                ideaCompleted: config.ideaCompleted,
                error: '',

                get total() {
                    return this.steps.length;
                },

                get done() {
                    return this.steps.filter((step) => step.completed).length;
                },

                get percent() {
                    return this.total > 0 ? Math.round((this.done / this.total) * 100) : 0;
                },

                // Same rule as Idea::nextStep(): the first step that is not done.
                get nextId() {
                    const next = this.steps.find((step) => ! step.completed);

                    return next ? next.id : null;
                },

                get ready() {
                    return this.total > 0 && this.done === this.total && ! this.ideaCompleted;
                },

                // Same messages as the PHP at the top of this page.
                get message() {
                    const left = this.total - this.done;

                    if (this.done === 0) return 'Flick the switch: start with step one.';
                    if (left === 0) return this.ideaCompleted ? 'Fully lit. Every step is done.' : 'Every step is done.';
                    if (left === 1) return 'One step left. Finish strong.';

                    return left + ' steps left until this idea glows.';
                },

                isDone(id) {
                    return this.steps.find((step) => step.id === id)?.completed ?? false;
                },

                async toggle(id) {
                    const step = this.steps.find((step) => step.id === id);
                    const previous = step.completed;

                    // 1. Update the page straight away, so it feels instant.
                    step.completed = ! previous;
                    this.error = '';

                    // 2. Save it in the background.
                    try {
                        const response = await fetch(`/steps/${id}`, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ completed: step.completed }),
                        });

                        if (! response.ok) {
                            throw new Error(`Saving failed with status ${response.status}`);
                        }
                    } catch (e) {
                        // 3. If saving failed, undo the tick and say so.
                        step.completed = previous;
                        this.error = 'Could not save that change. Check your connection and try again.';
                    }
                },
            }));
        });
    </script>

</x-layouts.layout>