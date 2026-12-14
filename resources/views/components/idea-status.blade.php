@props(['status'])

@php
    // Unlit -> warming up -> fully glowing
    $classes = match ($status) {
        \App\IdeaStatus::Pending => 'bg-border/60 text-muted-foreground',
        \App\IdeaStatus::InProgress => 'bg-primary/15 text-glow',
        \App\IdeaStatus::Completed => 'bg-primary text-primary-foreground glow',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold $classes"]) }}>
    <svg viewBox="0 0 24 24" class="h-3.5 w-3.5"
        fill="{{ $status === \App\IdeaStatus::Completed ? 'currentColor' : 'none' }}"
        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M9 18h6" />
        <path d="M10 21h4" />
        <path d="M12 3a6 6 0 0 0-3.6 10.8c.7.5 1.1 1.3 1.1 2.2v.5h5v-.5c0-.9.4-1.7 1.1-2.2A6 6 0 0 0 12 3Z" />
    </svg>
    {{ $status->label() }}
</span>