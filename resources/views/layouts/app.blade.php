<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Workspace') · {{ config('app.name', 'Task Manager') }}</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
        @stack('head')
    </head>
    <body class="min-h-screen bg-page text-text-primary antialiased">
        <a
            href="#main-content"
            class="sr-only z-50 rounded-input bg-surface px-4 py-3 text-sm font-semibold text-text-primary focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
        >
            Skip to content
        </a>

        <div class="min-h-screen">
            <header class="border-b border-border bg-surface">
                <div class="mx-auto flex min-h-16 w-full max-w-5xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <a
                        href="{{ url('/') }}"
                        class="inline-flex min-h-11 items-center rounded-input px-2 text-base font-semibold tracking-tight text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Task Manager
                    </a>

                    <nav aria-label="Primary navigation">
                        <a
                            href="{{ url('/projects') }}"
                            class="inline-flex min-h-11 items-center rounded-input px-3 text-sm font-medium text-text-secondary transition hover:bg-primary-subtle hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                        >
                            Manage Projects
                        </a>
                    </nav>
                </div>
            </header>

            @if (session('success') || session('error') || session('warning') || session('status'))
                <div class="mx-auto w-full max-w-5xl px-4 pt-6 sm:px-6 lg:px-8" aria-label="Notifications">
                    @if (session('success'))
                        <x-alert type="success" :message="session('success')" />
                    @elseif (session('error'))
                        <x-alert type="error" :message="session('error')" />
                    @elseif (session('warning'))
                        <x-alert type="warning" :message="session('warning')" />
                    @elseif (session('status'))
                        <x-alert type="success" :message="session('status')" />
                    @endif
                </div>
            @endif

            <main id="main-content" class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
                @yield('content')
            </main>
        </div>

        <x-confirm-dialog
            id="app-confirm-dialog"
            title="Confirm action"
            message="Are you sure you want to continue?"
        />

        @stack('scripts')
    </body>
</html>
