@props([
    'title',
    'message' => null,
    'icon' => '○',
])

<div {{ $attributes->class('flex flex-col items-center justify-center px-6 py-14 text-center sm:px-8') }} role="status">
    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary-subtle text-2xl font-medium text-primary" aria-hidden="true">
        {{ $icon }}
    </div>
    <h2 class="mt-5 text-lg font-semibold tracking-tight text-text-primary">{{ $title }}</h2>

    @if ($message)
        <p class="mt-2 max-w-md text-sm leading-6 text-text-secondary">{{ $message }}</p>
    @endif

    @if (isset($action) && $action->isNotEmpty())
        <div class="mt-6">{{ $action }}</div>
    @elseif ($slot->isNotEmpty())
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
