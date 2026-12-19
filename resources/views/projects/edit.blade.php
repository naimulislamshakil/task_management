@extends('layouts.app')

@section('title', 'Edit Project')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <a
                href="{{ route('projects.index') }}"
                class="inline-flex min-h-11 items-center rounded-input px-2 text-sm font-medium text-text-secondary transition hover:bg-primary-subtle hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                ← Back to projects
            </a>
            <p class="mt-6 text-sm font-medium text-primary">Project management</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight text-text-primary">Edit project</h1>
            <p class="mt-2 text-sm leading-6 text-text-secondary">Update the project name without changing its identity.</p>
        </div>

        <section class="rounded-card border border-border bg-surface p-6 shadow-xs sm:p-8" aria-labelledby="edit-project-form-title">
            <h2 id="edit-project-form-title" class="sr-only">Edit project form</h2>
            @include('projects._form', ['project' => $project])
        </section>
    </div>
@endsection
