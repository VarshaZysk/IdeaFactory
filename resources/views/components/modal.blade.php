@props(['name', 'title'])

@php
    // After a failed save, reopen the form that was sent so its errors are visible.
    // Only the create and edit forms do this; other modals (like "Speak an idea") stay closed.
    $reopen = $errors->any() && match ($name) {
        'create-idea' => old('_method') === null,
        'edit-idea' => old('_method') === 'PATCH',
        default => false,
    };
@endphp

<div
    x-data="{ show: {{ $reopen ? 'true' : 'false' }}, name: @js($name) }"
    x-show="show"
    @open-modal.window="show = ($event.detail === name)"
    @close-modal.window="show = false"
    x-on:keydown.escape.window="show = false"
    x-transition:enter="ease-out duration-250"
    x-transition:enter-start="opacity-0 -translate-y-4"
    x-transition:enter-end="opacity-100"
    x-transition:leave="ease-in duration-250"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0 -translate-y-4"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm"
    style="display: none;"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-{{ $name }}-title"
    :aria-hidden="!show"
    tabindex="-1"
>
    <x-card
        is="div"
        class="relative max-h-[85vh] w-full max-w-2xl overflow-y-auto p-6 md:p-8"
        @click.away="show = false"
    >
        <button
            type="button"
            @click="show = false"
            class="absolute right-5 top-5 flex h-8 w-8 items-center justify-center rounded-lg text-xl text-muted-foreground transition hover:bg-card-hover hover:text-foreground"
            aria-label="Close modal"
        >
            &times;
        </button>

        <div class="flex items-center gap-3">
            <x-logo size="sm" />
            <h2
                id="modal-{{ $name }}-title"
                class="font-display text-2xl font-semibold"
            >
                {{ $title }}
            </h2>
        </div>

        <div class="mt-6">
            {{ $slot }}
        </div>
    </x-card>
</div>