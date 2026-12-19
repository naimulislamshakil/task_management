@extends('layouts.app')

@section('title', 'Workspace')

@section('content')
    <div class="space-y-6">
        <section class="rounded-card border border-border bg-surface p-6 shadow-xs sm:p-8" aria-labelledby="workspace-title">
            <div class="max-w-2xl">
                <p class="text-sm font-medium text-primary">Task workspace</p>
                <h1 id="workspace-title" class="mt-2 text-3xl font-semibold tracking-tight text-text-primary sm:text-4xl">
                    Task Manager
                </h1>
                <p class="mt-3 max-w-xl text-base leading-7 text-text-secondary">
                    Application foundation initialized
                </p>
            </div>
        </section>

        <section class="rounded-card border border-border bg-surface shadow-xs" aria-labelledby="workspace-ready-title">
            <x-empty-state
                title="Workspace ready"
                message="Project and task workflows will appear here as they are implemented."
                icon="＋"
            >
                <x-slot:action>
                    <a
                        href="{{ url('/projects') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Manage Projects
                    </a>
                </x-slot:action>
            </x-empty-state>
        </section>
    </div>
@endsection
