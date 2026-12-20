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
    <body class="min-h-screen overflow-x-hidden bg-page text-text-primary antialiased">
        <a
            href="#main-content"
            class="sr-only z-50 rounded-input bg-surface px-4 py-3 text-sm font-semibold text-text-primary focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
        >
            Skip to content
        </a>

        <div class="min-h-screen w-full" data-app-shell>
            <x-topbar />

            <a href="{{ url('/projects') }}" class="sr-only">Manage Projects</a>

            <div class="flex min-h-[calc(100vh-4rem)] w-full items-stretch">
                <x-sidebar
                    :projects="isset($projects) ? $projects : null"
                    class="!min-h-[calc(100vh-4rem)]"
                />

                <button
                    type="button"
                    data-sidebar-backdrop
                    class="fixed bottom-0 left-[240px] right-0 top-16 z-30 hidden bg-slate-900/40 lg:hidden"
                    aria-label="Close sidebar"
                    tabindex="-1"
                ></button>

                <div class="min-w-0 flex-1">
                    @if (session('success') || session('error') || session('warning') || session('status'))
                        <div class="w-full px-4 pt-6 sm:px-6 lg:px-8" aria-label="Notifications">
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

                    <main id="main-content" class="w-full px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
                        @yield('content')
                    </main>
                </div>
            </div>
        </div>

        <x-confirm-dialog
            id="app-confirm-dialog"
            title="Confirm action"
            message="Are you sure you want to continue?"
        />

        @stack('scripts')
    </body>
</html>
