@props(['is' => 'a'])

<{{ $is }} {{ $attributes->merge([
    'class' => 'block rounded-2xl border border-border bg-card p-5'
]) }}>
    {{ $slot }}
</{{ $is }}>