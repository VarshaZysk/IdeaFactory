@props([
    'date' => null,   // a Carbon date, or null (then nothing is shown)
    'done' => false,  // completed ideas never show as overdue
])

@if ($date)
    @php
        // The words come from one place (App\Support\DueLabel), shared with the reminders.
        ['state' => $state, 'label' => $label] = \App\Support\DueLabel::for($date);

        if ($done) {
            [$state, $label] = ['done', \App\Support\DueLabel::plain($date)];
        }

        $tone = match ($state) {
            'overdue' => 'border-danger/50 bg-danger/10 text-danger',
            'today', 'tomorrow' => 'border-primary/60 bg-primary/15 text-glow',
            'soon' => 'border-primary/40 text-glow',
            default => 'border-border text-muted-foreground',
        };
    @endphp

    <span {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-medium {$tone}"]) }}
        data-test="due-date" data-due-state="{{ $state }}">
        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18" /></svg>
        {{ $label }}
    </span>
@endif