@extends('layouts.app')

@section('title', 'Projects')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-primary">Project management</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight text-text-primary">Projects</h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-text-secondary">
                    Create and manage the workspaces that organize your tasks.
                </p>
            </div>

            <a
                href="{{ route('projects.create') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                New Project
            </a>
        </div>

        @if ($projects->isEmpty())
            <section class="rounded-card border border-border bg-surface shadow-xs">
                <x-empty-state
                    title="No projects yet"
                    message="Create your first project to start organizing tasks."
                    icon="＋"
                >
                    <x-slot:action>
                        <a
                            href="{{ route('projects.create') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                        >
                            Create Project
                        </a>
                    </x-slot:action>
                </x-empty-state>
            </section>
        @else
            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-xs" aria-labelledby="project-list-title">
                <div class="border-b border-border px-6 py-5 sm:px-8">
                    <h2 id="project-list-title" class="text-lg font-semibold tracking-tight text-text-primary">All projects</h2>
                    <p class="mt-1 text-sm text-text-secondary">{{ $projects->count() }} {{ $projects->count() === 1 ? 'project' : 'projects' }} in creation order.</p>
                </div>

                <ul class="divide-y divide-border">
                    @foreach ($projects as $project)
                        <li class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-semibold text-text-primary">{{ $project->name }}</h3>
                                <p class="mt-1 text-sm text-text-secondary">
                                    {{ $project->tasks_count }} {{ $project->tasks_count === 1 ? 'task' : 'tasks' }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center" aria-label="Actions for {{ $project->name }}">
                                <a
                                    href="{{ route('projects.edit', $project) }}"
                                    class="inline-flex min-h-11 items-center justify-center rounded-input border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                >
                                    Edit
                                </a>
                                <form action="{{ route('projects.destroy', $project) }}" method="POST" data-disable-on-submit>
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        data-confirm-target="#app-confirm-dialog"
                                        data-confirm-message="Delete {{ $project->name }}? Projects with tasks cannot be deleted."
                                        data-confirm-label="Delete project"
                                        data-confirm-submit="true"
                                        class="inline-flex min-h-11 w-full items-center justify-center rounded-input border border-danger/30 bg-surface px-4 py-2.5 text-sm font-semibold text-danger transition hover:bg-danger/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2 sm:w-auto"
                                    >
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
