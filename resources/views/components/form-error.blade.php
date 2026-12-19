@props([
    'field',
    'id' => null,
])

@if (isset($errors) && $errors->has($field))
    <p
        id="{{ $id ?: $field . '-error' }}"
        role="alert"
        {{ $attributes->class('mt-2 text-sm font-medium text-danger') }}
    >
        {{ $errors->first($field) }}
    </p>
@endif
