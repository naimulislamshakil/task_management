@extends('layouts.app')

@section('title', 'Not Found')

@section('content')
    <section class="rounded-card border border-border bg-surface shadow-xs" aria-labelledby="not-found-title">
        <x-empty-state
            title="Project not found"
            message="The project requested by this link does not exist. Return to the workspace to choose another project."
            icon="?"
        >
            <x-slot:action>
                <a
                    href="{{ url('/') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                >
                    Back to workspace
                </a>
            </x-slot:action>
        </x-empty-state>
    </section>
@endsection
