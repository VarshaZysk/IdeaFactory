@props([
    'label' => null,
    'name',
    'type' => 'text',
    'value' => null,
])

<div class="space-y-2">
    @if ($label)
        <label for="{{ $name }}" class="label">
            {{ $label }}
        </label>
    @endif

    @if ($type === 'textarea')
        <textarea
            name="{{ $name }}"
            id="{{ $name }}"
            {{ $attributes->merge(['class' => 'input']) }}
        >{{ old($name, $value) }}</textarea>
    @else
        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $name }}"
            value="{{ old($name, $value) }}"
            {{ $attributes->merge(['class' => 'input']) }}
        >
    @endif

    <x-form.error :name="$name" />
</div>