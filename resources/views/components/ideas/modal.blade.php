@props(['idea' => null])

@php
    $isEditing = $idea !== null;

    $initialSteps = old(
        'steps',
        $idea
            ? $idea->steps->map(fn ($step) => [
                'id' => $step->id,
                'description' => $step->description,
                'completed' => $step->completed,
            ])->values()->all()
            : []
    );

    $initialLinks = old('links', $idea?->links ?? []);
@endphp

<x-modal
    :name="$isEditing ? 'edit-idea' : 'create-idea'"
    :title="$isEditing ? 'Edit idea' : 'New idea'"
>
    <form
        action="{{ $isEditing ? '/ideas/'.$idea->id : '/ideas' }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-6"
        x-data="{
            newLink: '',
            links: @js($initialLinks),
            newStep: '',
            steps: @js($initialSteps),
            selectedStatus: @js(old('status', $idea?->status->value ?? 'pending'))
        }"
    >
        @csrf

        @if ($isEditing)
            @method('PATCH')
        @endif

        {{-- Idea title --}}
        <x-form.field
            label="Idea title"
            name="title"
            placeholder="Give your idea a title"
            :value="$idea?->title"
            required
        />

        {{-- Status selection --}}
        <div class="space-y-3">
            <label class="label">
                Status
            </label>

            <div class="flex flex-wrap gap-3">
                @foreach (\App\IdeaStatus::cases() as $status)
                    <button
                        type="button"
                        data-test="button-status-{{ $status->value }}"
                        @click="selectedStatus = '{{ $status->value }}'"
                        :class="selectedStatus === '{{ $status->value }}'
                            ? 'bg-primary text-primary-foreground border-primary glow'
                            : 'bg-input text-muted-foreground border-border hover:text-foreground hover:border-primary/50'"
                        class="rounded-full border px-4 py-2 text-sm font-medium transition"
                    >
                        {{ $status->label() }}
                    </button>
                @endforeach
            </div>

            <input type="hidden" name="status" :value="selectedStatus">

            <x-form.error name="status" />
        </div>

        {{-- Description --}}
        <x-form.field
            label="Description"
            name="description"
            type="textarea"
            placeholder="Describe your idea..."
            rows="4"
            :value="$idea?->description"
        />

        {{-- Featured Image --}}
        <div class="space-y-2">
            <label for="image" class="label">
                Featured Image
            </label>

            <input
                type="file"
                name="image"
                id="image"
                accept="image/*"
                class="input"
            >

            <x-form.error name="image" />
        </div>

        {{-- Actionable Steps --}}
        <div class="space-y-3">
            <label class="label">
                Actionable Steps
            </label>

            <template x-for="(step, index) in steps" :key="step.id ?? index">
                <div class="flex items-center gap-2">
                    <input
                        type="hidden"
                        :name="`steps[${index}][completed]`"
                        :value="step.completed ? 1 : 0"
                    >

                    <input
                        type="checkbox"
                        x-model="step.completed"
                        class="h-5 w-5 shrink-0 cursor-pointer accent-primary"
                        :aria-label="`Mark step ${index + 1} as completed`"
                    >

                    <input
                        type="text"
                        :name="`steps[${index}][description]`"
                        x-model="step.description"
                        class="input"
                    >

                    <button
                        type="button"
                        @click="steps.splice(index, 1)"
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xl text-muted-foreground transition hover:bg-danger/10 hover:text-danger"
                        aria-label="Remove step"
                    >
                        &times;
                    </button>
                </div>
            </template>

            <div class="flex gap-2">
                <input
                    type="text"
                    data-test="new-step"
                    x-model="newStep"
                    placeholder="What needs to be done?"
                    class="input"
                >

                <button
                    type="button"
                    data-test="submit-new-step-button"
                    @click="if (newStep.trim()) {
                        steps.push({
                            description: newStep.trim(),
                            completed: false
                        });
                        newStep = '';
                    }"
                    class="btn btn-outlined h-11 shrink-0 text-lg"
                >
                    +
                </button>
            </div>
        </div>

        {{-- Relevant Links --}}
        <div class="space-y-3">
            <label class="label">
                Relevant Links
            </label>

            <div class="space-y-3">
                <template x-for="(link, index) in links" :key="index">
                    <div class="flex items-center gap-2">
                        <input
                            type="url"
                            name="links[]"
                            x-model="links[index]"
                            class="input"
                        >

                        <button
                            type="button"
                            @click="links.splice(index, 1)"
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xl text-muted-foreground transition hover:bg-danger/10 hover:text-danger"
                            aria-label="Remove link"
                        >
                            &times;
                        </button>
                    </div>
                </template>
            </div>

            <div class="flex gap-2">
                <input
                    type="url"
                    data-test="new-link"
                    x-model="newLink"
                    placeholder="Enter a URL (e.g. https://laravel.com)"
                    class="input"
                >

                <button
                    type="button"
                    data-test="submit-new-link-button"
                    @click="if (newLink.trim()) {
                        links.push(newLink.trim());
                        newLink = '';
                    }"
                    class="btn btn-outlined h-11 shrink-0 text-lg"
                >
                    +
                </button>
            </div>
        </div>

        {{-- Form buttons --}}
        <div class="flex items-center justify-end gap-3 border-t border-border pt-5">
            <button
                type="button"
                @click="$dispatch('close-modal')"
                class="btn btn-ghost"
            >
                Cancel
            </button>

            <button
                type="submit"
                class="btn"
            >
                {{ $isEditing ? 'Update idea' : 'Create idea' }}
            </button>
        </div>
    </form>
</x-modal>