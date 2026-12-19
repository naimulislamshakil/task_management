@props([
    'id' => 'confirm-dialog',
    'title' => 'Confirm action',
    'message' => 'Are you sure you want to continue?',
    'confirmLabel' => 'Confirm',
    'cancelLabel' => 'Cancel',
    'tone' => 'danger',
])

@php
    $confirmStyles = $tone === 'primary'
        ? 'bg-primary text-white hover:bg-primary-hover focus-visible:ring-primary'
        : 'bg-danger text-white hover:bg-danger/90 focus-visible:ring-danger';
@endphp

<dialog
    id="{{ $id }}"
    data-confirm-dialog
    aria-labelledby="{{ $id }}-title"
    aria-describedby="{{ $id }}-message"
    {{ $attributes->class('w-[calc(100%-2rem)] max-w-md rounded-card border border-border bg-surface p-0 text-text-primary shadow-sm backdrop:bg-text-primary/30') }}
>
    <form method="dialog" class="rounded-card p-6 sm:p-7">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="{{ $id }}-title" class="text-lg font-semibold tracking-tight">{{ $title }}</h2>
                <p id="{{ $id }}-message" data-confirm-dialog-message class="mt-2 text-sm leading-6 text-text-secondary">
                    {{ $message }}
                </p>
            </div>

            <button
                type="submit"
                value="cancel"
                class="inline-flex min-h-8 min-w-8 shrink-0 items-center justify-center rounded-input text-text-secondary transition hover:bg-page hover:text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                aria-label="Close dialog"
            >
                <span aria-hidden="true" class="text-xl leading-none">&times;</span>
            </button>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button
                type="submit"
                value="cancel"
                class="inline-flex min-h-11 items-center justify-center rounded-input border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                {{ $cancelLabel }}
            </button>
            <button
                type="submit"
                value="confirm"
                data-confirm-dialog-confirm
                class="inline-flex min-h-11 items-center justify-center rounded-input px-4 py-2.5 text-sm font-semibold shadow-xs transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $confirmStyles }}"
            >
                {{ $confirmLabel }}
            </button>
        </div>
    </form>
</dialog>
