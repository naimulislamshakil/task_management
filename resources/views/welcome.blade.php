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
                    Organize projects and tasks in one focused workspace.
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

            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-xs" aria-labelledby="task-workspace-title">
                <div class="border-b border-border px-6 py-5 sm:px-8">
                    <p class="text-sm font-medium text-primary">Task management</p>
                    <h2 id="task-workspace-title" class="mt-1 text-xl font-semibold tracking-tight text-text-primary">
                        Tasks in {{ $selectedProject->name }}
                    </h2>
                    <p class="mt-1 text-sm text-text-secondary">
                        New tasks are added to the end of the project list. Use the handle or keyboard controls to change priority.
                    </p>
                    <p data-reorder-feedback class="mt-3 hidden text-sm font-medium" role="status" aria-live="polite"></p>
                    <p data-reorder-announcement class="sr-only" aria-live="polite" aria-atomic="true"></p>
                </div>

                <div class="border-b border-border bg-page/60 px-6 py-5 sm:px-8">
                    <form action="{{ route('tasks.store') }}" method="POST" class="space-y-4" data-disable-on-submit>
                        @csrf
                        <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">
                        <div>
                            <label for="task-name" class="block text-sm font-semibold text-text-primary">Add a task</label>
                            <div class="mt-2 flex flex-col gap-3 sm:flex-row">
                                <input
                                    id="task-name"
                                    name="name"
                                    type="text"
                                    value="{{ old('name') }}"
                                    maxlength="255"
                                    required
                                    @if ($errors->has('name')) aria-invalid="true" aria-describedby="task-name-error" @endif
                                    class="min-h-11 min-w-0 flex-1 rounded-input border border-border bg-surface px-3 py-2.5 text-sm text-text-primary shadow-xs outline-none transition placeholder:text-text-secondary/70 focus:border-primary focus:ring-2 focus:ring-primary/20"
                                    placeholder="e.g. Review project requirements"
                                >
                                <button
                                    type="submit"
                                    class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 sm:shrink-0"
                                >
                                    Add task
                                </button>
                            </div>
                            <p class="mt-2 text-sm text-text-secondary">Task names may be up to 255 characters. Duplicate names are allowed.</p>
                            <x-form-error field="name" id="task-name-error" />
                            <x-form-error field="project_id" />
                        </div>
                    </form>
                </div>

                @if ($selectedProject->tasks->isEmpty())
                    <x-empty-state
                        title="No tasks yet"
                        message="Add the first task to start organizing this project."
                        icon="＋"
                    />
                @else
                    <ol
                        id="task-list"
                        data-task-list
                        data-project-id="{{ $selectedProject->id }}"
                        data-order-version="{{ $selectedProject->order_version }}"
                        data-reorder-url="{{ route('projects.tasks.reorder', $selectedProject) }}"
                        class="divide-y divide-border"
                        aria-label="Tasks ordered by priority"
                    >
                        @foreach ($selectedProject->tasks as $task)
                            <li
                                data-task-row
                                data-task-id="{{ $task->id }}"
                                class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8"
                            >
                                <div class="flex min-w-0 items-start gap-4">
                                    <button
                                        type="button"
                                        data-drag-handle
                                        class="js-drag-handle inline-flex min-h-11 min-w-11 shrink-0 cursor-grab items-center justify-center rounded-input border border-border bg-surface text-lg tracking-[-0.25em] text-text-secondary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 active:cursor-grabbing"
                                        aria-label="Drag {{ $task->name }} to change priority"
                                        title="Drag to change priority"
                                    >
                                        <span aria-hidden="true">⋮⋮</span>
                                    </button>
                                    <span data-priority-badge class="inline-flex min-h-9 min-w-12 shrink-0 items-center justify-center rounded-input bg-primary-subtle px-2 text-sm font-semibold text-primary" aria-label="Priority {{ $task->priority }}">
                                        #{{ $task->priority }}
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="break-words text-base font-semibold text-text-primary">{{ $task->name }}</h3>
                                        <div class="mt-1 flex flex-col gap-1 text-xs text-text-secondary sm:flex-row sm:gap-3">
                                            <time datetime="{{ $task->created_at?->toIso8601String() }}">
                                                Created {{ $task->created_at?->format('M j, Y g:i A') }}
                                            </time>
                                            <time datetime="{{ $task->updated_at?->toIso8601String() }}">
                                                Updated {{ $task->updated_at?->format('M j, Y g:i A') }}
                                            </time>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center" aria-label="Actions for {{ $task->name }}">
                                    <div class="flex items-center gap-2" aria-label="Reorder {{ $task->name }}">
                                        <button
                                            type="button"
                                            data-move-task="up"
                                            class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-input border border-border bg-surface px-3 text-lg font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40"
                                            aria-label="Move {{ $task->name }} up"
                                            @disabled($loop->first)
                                        >
                                            ↑
                                        </button>
                                        <button
                                            type="button"
                                            data-move-task="down"
                                            class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-input border border-border bg-surface px-3 text-lg font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40"
                                            aria-label="Move {{ $task->name }} down"
                                            @disabled($loop->last)
                                        >
                                            ↓
                                        </button>
                                    </div>
                                    <a
                                        href="{{ route('tasks.edit', $task) }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-input border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                    >
                                        Edit
                                    </a>
                                    <form action="{{ route('tasks.destroy', $task) }}" method="POST" data-disable-on-submit>
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            data-confirm-target="#app-confirm-dialog"
                                            data-confirm-message="Delete {{ $task->name }}?"
                                            data-confirm-label="Delete task"
                                            data-confirm-submit="true"
                                            class="inline-flex min-h-11 w-full items-center justify-center rounded-input border border-danger/30 bg-surface px-4 py-2.5 text-sm font-semibold text-danger transition hover:bg-danger/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2 sm:w-auto"
                                        >
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endif
    </div>
@endsection
