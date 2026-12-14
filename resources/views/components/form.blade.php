@props([
    'title',
    'description',
    'heading' => 'Great ideas take time to glow.',
])

{{-- Two-column wrapper used by register, login and profile pages --}}
<div class="flex min-h-[calc(100vh-12rem)] items-center justify-center">
    <div class="grid w-full max-w-5xl overflow-hidden rounded-3xl border border-border bg-card md:grid-cols-2">

        {{-- Left: the motivating panel (hidden on small screens) --}}
        <div class="relative hidden flex-col justify-between overflow-hidden border-r border-border p-10 md:flex">
            <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-primary/20 blur-3xl"></div>

            <div class="relative">
                <x-logo size="lg" />

                <h2 class="mt-8 font-display text-4xl font-semibold leading-tight">
                    {{ $heading }}
                </h2>
            </div>

            <ul class="relative mt-10 space-y-4 text-sm">
                <li class="flex items-center gap-3 text-muted-foreground">
                    <span class="h-2.5 w-2.5 rounded-full bg-border"></span>
                    Capture the spark before it fades.
                </li>
                <li class="flex items-center gap-3 text-glow/80">
                    <span class="h-2.5 w-2.5 rounded-full bg-primary/50"></span>
                    Break it into small, doable steps.
                </li>
                <li class="flex items-center gap-3 text-glow">
                    <span class="h-2.5 w-2.5 rounded-full bg-primary glow"></span>
                    Finish it and watch it glow.
                </li>
            </ul>
        </div>

        {{-- Right: the form itself --}}
        <div class="p-8 sm:p-10">
            <h1 class="font-display text-3xl font-semibold">{{ $title }}</h1>

            <p class="mt-2 mb-8 text-muted-foreground">
                {{ $description }}
            </p>

            {{ $slot }}
        </div>
    </div>
</div>