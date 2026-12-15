@props(['status'])

@php
    // Unlit -> warming up -> fully glowing
    $classes = match ($status) {
        \App\IdeaStatus::Pending => 'bg-border/60 text-muted-foreground',
        \App\IdeaStatus::InProgress => 'bg-primary/15 text-glow',
        \App\IdeaStatus::Completed => 'bg-primary text-primary-foreground glow',
    };

    // The bulb tells the status at a glance:
    // Pending = off, In Progress = flickering, Completed = fully lit.
    $bulb = match ($status) {
        \App\IdeaStatus::Pending => 'off',
        \App\IdeaStatus::InProgress => 'flicker',
        \App\IdeaStatus::Completed => 'lit',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold $classes"]) }}>
    @if ($bulb === 'lit')
        {{-- Completed: the bulb sits in a dark socket and glows --}}
        <span class="bulb-orb" data-test="status-bulb-lit">
            <svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 18h6" />
                <path d="M10 21h4" />
                <path d="M12 3a6 6 0 0 0-3.6 10.8c.7.5 1.1 1.3 1.1 2.2v.5h5v-.5c0-.9.4-1.7 1.1-2.2A6 6 0 0 0 12 3Z" />
            </svg>
        </span>
    @elseif ($bulb === 'flicker')
        {{-- In Progress: half-lit filament that flickers.
             The random negative delay makes every card flicker at a different moment. --}}
        <svg viewBox="0 0 24 24" class="bulb-flicker h-4.5 w-4.5" fill="currentColor"
            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
            style="animation-delay: -{{ mt_rand(0, 2200) }}ms"
            data-test="status-bulb-flicker">
            <path d="M9 18h6" />
            <path d="M10 21h4" />
            <path d="M12 3a6 6 0 0 0-3.6 10.8c.7.5 1.1 1.3 1.1 2.2v.5h5v-.5c0-.9.4-1.7 1.1-2.2A6 6 0 0 0 12 3Z" />
        </svg>
    @else
        {{-- Pending: the bulb is off, just a dim outline --}}
        <svg viewBox="0 0 24 24" class="h-4.5 w-4.5 opacity-60" fill="none"
            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
            data-test="status-bulb-off">
            <path d="M9 18h6" />
            <path d="M10 21h4" />
            <path d="M12 3a6 6 0 0 0-3.6 10.8c.7.5 1.1 1.3 1.1 2.2v.5h5v-.5c0-.9.4-1.7 1.1-2.2A6 6 0 0 0 12 3Z" />
        </svg>
    @endif

    {{ $status->label() }}
</span>