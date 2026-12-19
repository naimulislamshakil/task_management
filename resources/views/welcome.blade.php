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

        @if ($projects->isEmpty())
            <section class="rounded-card border border-border bg-surface shadow-xs" aria-labelledby="no-projects-title">
                <x-empty-state
                    title="No projects yet"
                    message="Create a project to give your task workspace a place to start."
                    icon="＋"
                >
                    <x-slot:action>
                        <a
                            href="{{ route('projects.create') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                        >
                            New Project
                        </a>
                    </x-slot:action>
                </x-empty-state>
            </section>
        @else
            <section class="rounded-card border border-border bg-surface p-6 shadow-xs sm:p-8" aria-labelledby="project-controls-title">
                <div class="flex flex-col gap-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="text-sm font-medium text-primary">Project controls</p>
                            <h2 id="project-controls-title" class="mt-1 text-xl font-semibold tracking-tight text-text-primary">
                                Choose a workspace
                            </h2>
                        </div>

                        <a
                            href="{{ route('projects.create') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                        >
                            New Project
                        </a>
                    </div>

                    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(15rem,0.7fr)] lg:items-end">
                        <div>
                            <label for="project-selector" class="block text-sm font-semibold text-text-primary">
                                Selected project
                            </label>
                            <select
                                id="project-selector"
                                data-project-selector
                                data-navigation-base="{{ url('/') }}"
                                name="project"
                                class="mt-2 block min-h-11 w-full rounded-input border border-border bg-surface px-3 py-2.5 text-sm text-text-primary shadow-xs outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                                aria-describedby="project-selector-help"
                            >
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" @selected($selectedProject?->id === $project->id)>
                                        {{ $project->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p id="project-selector-help" class="mt-2 text-sm text-text-secondary">
                                Changing this selection updates the workspace URL.
                            </p>
                        </div>

                        <div class="rounded-input border border-border bg-page px-4 py-3" aria-label="Selected project summary">
                            <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Current project</p>
                            <p class="mt-1 truncate text-sm font-semibold text-text-primary">{{ $selectedProject->name }}</p>
                            <p class="mt-1 text-sm text-text-secondary">
                                {{ $selectedProject->tasks_count }} {{ $selectedProject->tasks_count === 1 ? 'task' : 'tasks' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-border pt-6 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-text-secondary">Manage this project without leaving the workspace.</p>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <a
                                href="{{ route('projects.edit', $selectedProject) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-input border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                            >
                                Edit Project
                            </a>
                            <form action="{{ route('projects.destroy', $selectedProject) }}" method="POST" data-disable-on-submit>
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    data-confirm-target="#app-confirm-dialog"
                                    data-confirm-message="Delete {{ $selectedProject->name }}? Projects with tasks cannot be deleted."
                                    data-confirm-label="Delete project"
                                    data-confirm-submit="true"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-input border border-danger/30 bg-surface px-4 py-2.5 text-sm font-semibold text-danger transition hover:bg-danger/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2 sm:w-auto"
                                >
                                    Delete Project
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-card border border-border bg-surface shadow-xs" aria-labelledby="task-workspace-title">
                <x-empty-state
                    title="Task workspace ready"
                    message="Task creation and task ordering will be added in the next approved phases."
                    icon="→"
                />
            </section>
        @endif
    </div>
@endsection
