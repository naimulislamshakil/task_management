@extends('layouts.app')

@section('title', 'Projects')

@section('content')
    <nav aria-label="Primary navigation" class="sr-only">
        <a href="{{ route('projects.index') }}">Projects</a>
    </nav>

    <div class="space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Workspace management</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight text-text-primary sm:text-4xl">Projects</h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-text-secondary">Organize the workspaces that keep your tasks moving.</p>
            </div>

            <a
                href="{{ route('projects.create') }}"
                class="inline-flex min-h-11 items-center justify-center gap-2 self-start rounded-input bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 sm:self-auto"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4" aria-hidden="true">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                </svg>
                <span>Create Project</span>
            </a>
        </header>

        @if ($projects->isEmpty())
            <section class="rounded-card border border-border bg-surface shadow-xs" aria-label="Projects empty state">
                <x-empty-state
                    title="No projects yet"
                    message="Create your first project to start organizing tasks."
                    icon="＋"
                >
                    <x-slot:action>
                        <a
                            href="{{ route('projects.create') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-input bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                        >
                            Create Project
                        </a>
                    </x-slot:action>
                </x-empty-state>
            </section>
        @else
            <section class="overflow-hidden rounded-card border border-border bg-surface shadow-xs" aria-labelledby="project-list-title">
                <div class="flex flex-col gap-2 border-b border-border px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 id="project-list-title" class="text-lg font-semibold tracking-tight text-text-primary">All projects</h2>
                        <p class="mt-1 text-sm text-text-secondary">{{ $projects->count() }} {{ $projects->count() === 1 ? 'project' : 'projects' }} in creation order.</p>
                    </div>
                    <p class="text-sm text-text-secondary">Select a project to open its task workspace.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-[42rem] w-full text-left">
                        <caption class="sr-only">Projects with task counts and available actions</caption>
                        <thead class="bg-page/70 text-xs font-semibold uppercase tracking-[0.08em] text-text-secondary">
                            <tr>
                                <th scope="col" class="px-4 py-3.5 sm:px-6">Project name</th>
                                <th scope="col" class="w-40 px-4 py-3.5 sm:px-6">Tasks</th>
                                <th scope="col" class="w-56 px-4 py-3.5 text-right sm:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($projects as $project)
                                <tr class="transition-colors hover:bg-page/60">
                                    <th scope="row" class="px-4 py-4 sm:px-6">
                                        <a
                                            href="{{ route('workspace', ['project' => $project->id]) }}"
                                            class="group inline-flex min-h-11 max-w-full items-center gap-3 rounded-input pr-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                                            aria-label="Open {{ $project->name }} task workspace"
                                        >
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-input bg-[#EFF6FF] text-[#2563EB]" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75A2.25 2.25 0 0 1 6 4.5h4.086a2.25 2.25 0 0 1 1.59.66l1.164 1.164a2.25 2.25 0 0 0 1.59.66H18A2.25 2.25 0 0 1 20.25 9.25v8A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25v-10.5Z" />
                                                </svg>
                                            </span>
                                            <span class="truncate text-sm font-semibold text-text-primary transition group-hover:text-[#2563EB] sm:text-base">{{ $project->name }}</span>
                                        </a>
                                    </th>
                                    <td class="px-4 py-4 sm:px-6">
                                        <span class="inline-flex items-center rounded-full bg-page px-2.5 py-1 text-sm font-medium text-text-secondary">
                                            {{ $project->tasks_count }} {{ $project->tasks_count === 1 ? 'task' : 'tasks' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 sm:px-6">
                                        <div class="flex items-center justify-end gap-2" aria-label="Actions for {{ $project->name }}">
                                            <a
                                                href="{{ route('projects.edit', $project) }}"
                                                class="inline-flex min-h-11 items-center justify-center rounded-input border border-border bg-surface px-3.5 py-2.5 text-sm font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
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
                                                    class="inline-flex min-h-11 items-center justify-center rounded-input border border-danger/30 bg-surface px-3.5 py-2.5 text-sm font-semibold text-danger transition hover:bg-danger/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2"
                                                >
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
