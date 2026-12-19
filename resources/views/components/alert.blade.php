@props([
    'type' => 'success',
    'message' => null,
    'title' => null,
    'dismissible' => true,
])

@php
    $isError = in_array($type, ['error', 'danger'], true);
    $role = $isError ? 'alert' : 'status';
    $styles = match ($type) {
        'error', 'danger' => 'border-danger/30 bg-surface text-danger',
        'warning' => 'border-primary/30 bg-primary-subtle text-text-primary',
        default => 'border-success/30 bg-surface text-success',
    };
@endphp

<div
    data-alert
    role="{{ $role }}"
    aria-live="{{ $isError ? 'assertive' : 'polite' }}"
    {{ $attributes->class("flex items-start gap-3 rounded-input border px-4 py-3 text-sm {$styles}") }}
>
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif

        @if ($message)
            <p @class(['font-medium' => $title, 'font-normal' => ! $title])>{{ $message }}</p>
        @endif

        @if ($slot->isNotEmpty())
            <div class="{{ $message || $title ? 'mt-1' : '' }}">{{ $slot }}</div>
        @endif
    </div>

    @if ($dismissible)
        <button
            type="button"
            data-dismiss-alert
            class="inline-flex min-h-8 min-w-8 shrink-0 items-center justify-center rounded-input text-current/80 transition hover:bg-surface/60 hover:text-current focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-current focus-visible:ring-offset-2"
            aria-label="Dismiss alert"
        >
            <span aria-hidden="true" class="text-lg leading-none">&times;</span>
        </button>
    @endif
</div>
