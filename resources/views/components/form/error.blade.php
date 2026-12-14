@props(['name'])

@error($name)
    <p class="text-sm text-danger">
        {{ $message }}
    </p>
@enderror