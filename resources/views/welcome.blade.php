@extends('layouts.app')

@section('title', 'Workspace')

@section('content')
    @php
        $dedicatedWorkspace = $dedicatedWorkspace ?? false;
        $workspaceMode = $dedicatedWorkspace ? 'project' : 'legacy';
        $workspaceRouteName = $dedicatedWorkspace ? 'projects.tasks.workspace' : 'workspace';
        $workspaceNavigationParameters = $view === 'list' ? ['view' => 'list'] : [];
        $workspaceRouteParameters = $dedicatedWorkspace ? ['project' => $selectedProject] : [];
        $taskStoreAction = $dedicatedWorkspace
            ? route('projects.tasks.store', $selectedProject)
            : route('tasks.store');

        if ($view === 'list' && $statusFilter !== 'all') {
            $workspaceNavigationParameters['status'] = $statusFilter;
        }
    @endphp

    <div class="min-w-0 space-y-4">
        @if ($projects->isEmpty())
            <section class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-5 sm:px-5" aria-labelledby="workspace-title">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">Projects / Workspace</p>
                <h1 id="workspace-title" class="mt-1 text-xl font-semibold tracking-tight text-[#0F172A]">Task Manager</h1>
                <p class="sr-only">Organize projects and tasks in one focused workspace.</p>

                <div class="mt-6 border-t border-[#E2E8F0] pt-6" role="status">
                    <h2 class="text-base font-semibold text-[#0F172A]">No projects yet</h2>
                    <p class="mt-1 text-sm text-slate-500">Use Projects in the sidebar to create your first workspace.</p>
                </div>
            </section>
        @else
            <section class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-3 shadow-xs sm:px-5" aria-labelledby="workspace-title">
                <nav class="flex items-center gap-2 text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                    <a href="{{ route('projects.index') }}" class="rounded-sm transition hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2">Projects</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Workspace</span>
                </nav>

                <div class="mt-2 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0">
                        <h1 id="workspace-title" class="truncate text-xl font-semibold tracking-tight text-[#0F172A] sm:text-2xl">
                            {{ $selectedProject->name }}
                        </h1>
                        <p class="mt-0.5 text-sm text-slate-500">
                            {{ $selectedProject->tasks_count }} {{ $selectedProject->tasks_count === 1 ? 'task' : 'tasks' }}
                        </p>
                        <p class="sr-only">Organize projects and tasks in one focused workspace.</p>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        @if ($dedicatedWorkspace)
                            <div class="min-w-0 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 sm:max-w-[15rem]" aria-label="Selected project">
                                <p class="text-[0.7rem] font-semibold uppercase tracking-wide text-slate-500">Project</p>
                                <p class="truncate text-sm font-semibold text-[#0F172A]" title="{{ $selectedProject->name }}">{{ $selectedProject->name }}</p>
                            </div>
                        @else
                            <label for="project-selector" class="sr-only">Selected project</label>
                            <select
                                id="project-selector"
                                data-project-selector
                                data-navigation-base="{{ route('workspace', $workspaceNavigationParameters) }}"
                                name="project"
                                class="h-9 min-w-0 rounded-md border border-[#E2E8F0] bg-white px-3 text-sm text-[#0F172A] outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20 sm:max-w-[15rem]"
                                aria-describedby="project-selector-help"
                            >
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" @selected($selectedProject?->id === $project->id)>
                                        {{ $project->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p id="project-selector-help" class="sr-only">Changing this selection updates the workspace URL.</p>
                        @endif

                        <button
                            type="button"
                            data-task-create-open
                            data-task-status="incomplete"
                            class="inline-flex h-9 items-center justify-center rounded-md bg-[#2563EB] px-3 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                        >
                            Create task
                        </button>
                    </div>
                </div>

                <div class="mt-3 flex flex-col gap-3 border-t border-[#E2E8F0] pt-3 xl:flex-row xl:items-center xl:justify-between">
                    <nav class="flex items-center gap-1" aria-label="Workspace views">
                        <a
                            href="{{ route($workspaceRouteName, array_merge($workspaceRouteParameters, ['view' => 'board'])) }}"
                            class="inline-flex h-8 items-center rounded-md px-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 {{ $view === 'board' ? 'bg-[#EFF6FF] text-[#2563EB]' : 'text-slate-500 hover:bg-slate-50 hover:text-[#0F172A]' }}"
                            @if ($view === 'board') aria-current="page" @endif
                        >
                            Board
                        </a>
                        <a
                            href="{{ route($workspaceRouteName, array_merge($workspaceRouteParameters, ['view' => 'list'], $workspaceNavigationParameters)) }}"
                            class="inline-flex h-8 items-center rounded-md px-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 {{ $view === 'list' ? 'bg-[#EFF6FF] text-[#2563EB]' : 'text-slate-500 hover:bg-slate-50 hover:text-[#0F172A]' }}"
                            @if ($view === 'list') aria-current="page" @endif
                        >
                            List
                        </a>
                    </nav>

                    @if ($view === 'list')
                        <form action="{{ route($workspaceRouteName, $workspaceRouteParameters) }}" method="GET" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="project" value="{{ $selectedProject->id }}">
                            <input type="hidden" name="view" value="list">
                            <label for="task-status-filter" class="text-xs font-semibold text-slate-500">Filter by status</label>
                            <select
                                id="task-status-filter"
                                name="status"
                                class="h-8 rounded-md border border-[#E2E8F0] bg-white px-2.5 text-sm text-[#0F172A] outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
                            >
                                <option value="all" @selected($statusFilter === 'all')>All statuses</option>
                                @foreach (\App\Enums\TaskStatus::cases() as $status)
                                    <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>
                                        {{ ucfirst($status->value) }}
                                    </option>
                                @endforeach
                            </select>
                            <button
                                type="submit"
                                class="inline-flex h-8 items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                            >
                                Apply
                            </button>
                        </form>
                    @endif
                </div>

                @if ($view === 'list' && $statusFilter !== 'all')
                    <p class="mt-2 text-xs text-slate-500">
                        Reordering requires the complete task list. Select All statuses to restore ordering controls.
                    </p>
                @endif

                <p data-reorder-feedback data-kanban-feedback class="mt-2 hidden text-sm font-medium" role="status" aria-live="polite"></p>
                <p data-reorder-announcement data-kanban-announcement class="sr-only" aria-live="polite" aria-atomic="true"></p>
            </section>

            <h2 id="task-workspace-title" class="sr-only">Tasks in {{ $selectedProject->name }}</h2>

            <dialog
                id="task-create-modal"
                data-task-create-modal
                @if (old('creation_source') === 'modal' && $errors->any()) data-task-create-open="true" @endif
                class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-lg border border-[#E2E8F0] bg-white p-0 text-[#0F172A] shadow-xl backdrop:bg-slate-950/40"
                aria-labelledby="task-create-title"
            >
                <form action="{{ $taskStoreAction }}" method="POST" class="p-5" data-disable-on-submit>
                    @csrf
                    <input type="hidden" name="creation_source" value="modal">
                    <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">
                    <input type="hidden" name="view" value="{{ $view }}">
                    @if ($dedicatedWorkspace)
                        <input type="hidden" name="workspace" value="project">
                    @endif
                    @if ($view === 'list' && $statusFilter !== 'all')
                        <input type="hidden" name="filter_status" value="{{ $statusFilter }}">
                    @endif

                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#2563EB]">New task</p>
                            <h2 id="task-create-title" class="mt-1 text-lg font-semibold">Create task</h2>
                        </div>
                        <button
                            type="button"
                            data-task-create-close
                            class="inline-flex h-9 w-9 items-center justify-center rounded-md text-xl text-slate-400 transition hover:bg-slate-50 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                            aria-label="Close create task dialog"
                        >
                            <span aria-hidden="true">×</span>
                        </button>
                    </div>

                    <div class="mt-5 space-y-4">
                        @if ($dedicatedWorkspace)
                            <div class="rounded-md bg-[#F8FAFC] px-3 py-2.5">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Project</p>
                                <p class="mt-1 truncate text-sm font-medium text-[#0F172A]" title="{{ $selectedProject->name }}">{{ $selectedProject->name }}</p>
                            </div>
                        @endif
                        <div>
                            <label for="task-name" class="block text-sm font-semibold text-[#0F172A]">Task name</label>
                            <input
                                id="task-name"
                                name="name"
                                type="text"
                                value="{{ old('creation_source') === 'modal' ? old('name') : '' }}"
                                maxlength="255"
                                required
                                @if (old('creation_source') === 'modal' && $errors->has('name')) aria-invalid="true" aria-describedby="task-name-error" @endif
                                class="mt-2 min-h-11 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] outline-none transition placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
                                placeholder="e.g. Review project requirements"
                            >
                            <x-form-error field="name" id="task-name-error" />
                        </div>

                        <div>
                            <label for="task-description" class="block text-sm font-semibold text-[#0F172A]">Description <span class="font-normal text-slate-500">(optional)</span></label>
                            <textarea
                                id="task-description"
                                name="description"
                                rows="5"
                                maxlength="5000"
                                @if (old('creation_source') === 'modal' && $errors->has('description')) aria-invalid="true" aria-describedby="task-description-error" @endif
                                class="mt-2 min-h-28 w-full resize-y rounded-md border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm leading-6 text-[#0F172A] outline-none transition placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
                                placeholder="Add context, acceptance criteria, or helpful notes."
                            >{{ old('creation_source') === 'modal' ? old('description') : '' }}</textarea>
                            <p class="mt-2 text-xs text-slate-500">Up to 5,000 characters.</p>
                            <x-form-error field="description" id="task-description-error" />
                        </div>

                        <div>
                            <label for="task-create-status" class="block text-sm font-semibold text-[#0F172A]">Status</label>
                            <select
                                id="task-create-status"
                                name="status"
                                class="mt-2 min-h-11 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
                            >
                                @foreach (\App\Enums\TaskStatus::cases() as $status)
                                    <option value="{{ $status->value }}" @selected(old('creation_source') === 'modal' ? old('status', 'incomplete') === $status->value : $status->value === 'incomplete')>
                                        {{ ucfirst($status->value) }}
                                    </option>
                                @endforeach
                            </select>
                            <x-form-error field="status" />
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-2 border-t border-[#E2E8F0] pt-4">
                        <button
                            type="button"
                            data-task-create-close
                            class="inline-flex min-h-10 items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="inline-flex min-h-10 items-center justify-center rounded-md bg-[#2563EB] px-3 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                        >
                            Create task
                        </button>
                    </div>
                </form>
            </dialog>

            @if ($view === 'board')
                @if ($selectedProject->tasks->isEmpty())
                    <p class="sr-only" role="status">No tasks yet</p>
                @endif
                <x-kanban.board
                    :tasks="$selectedProject->tasks"
                    :project-id="$selectedProject->id"
                    :project-name="$selectedProject->name"
                    :order-version="$selectedProject->order_version"
                    :workspace-mode="$workspaceMode"
                    :view="$view"
                />
            @else
                @if ($workspaceTasks->isEmpty())
                    <section class="rounded-lg border border-dashed border-[#E2E8F0] bg-white px-5 py-8 text-center" role="status">
                        <h3 class="text-sm font-semibold text-[#0F172A]">
                            {{ $statusFilter === 'all' ? 'No tasks yet' : 'No matching tasks' }}
                        </h3>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $statusFilter === 'all' ? 'Create a task to start organizing this project.' : 'No tasks match the selected status filter.' }}
                        </p>
                    </section>
                @else
                    <div class="overflow-x-auto rounded-lg border border-[#E2E8F0] bg-white">
                        <table class="min-w-[46rem] w-full border-collapse text-left" aria-label="Tasks ordered by global priority">
                            <caption class="sr-only">Tasks ordered by global priority with status and available actions. Created dates are omitted from this compact view.</caption>
                            <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr class="border-b border-[#E2E8F0]">
                                    <th scope="col" class="w-14 px-3 py-3 sm:px-4">Move</th>
                                    <th scope="col" class="w-20 px-3 py-3 sm:px-4">Priority</th>
                                    <th scope="col" class="min-w-[16rem] px-3 py-3 sm:px-4">Task</th>
                                    <th scope="col" class="w-32 px-3 py-3 sm:px-4">Status</th>
                                    <th scope="col" class="w-20 px-3 py-3 text-right sm:px-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody
                                id="task-list"
                                data-task-list
                                data-project-id="{{ $selectedProject->id }}"
                                data-order-version="{{ $selectedProject->order_version }}"
                                data-reorder-url="{{ route('projects.tasks.reorder', $selectedProject) }}"
                                data-reorder-enabled="{{ $statusFilter === 'all' ? 'true' : 'false' }}"
                                class="divide-y divide-[#E2E8F0]"
                            >
                                @foreach ($workspaceTasks as $task)
                                    <tr data-task-row data-task-id="{{ $task->id }}" class="bg-white transition hover:bg-[#F8FAFC]">
                                        <td class="px-3 py-3 align-middle sm:px-4">
                                            <button
                                                type="button"
                                                data-drag-handle
                                                class="js-drag-handle inline-flex h-9 w-9 cursor-grab items-center justify-center rounded-md border border-[#E2E8F0] bg-white text-lg tracking-[-0.25em] text-slate-400 transition hover:bg-[#F8FAFC] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 active:cursor-grabbing disabled:cursor-not-allowed disabled:opacity-40"
                                                aria-label="Drag {{ $task->name }} to change priority"
                                                title="{{ $statusFilter === 'all' ? 'Drag to change priority' : 'Reordering requires the complete task list' }}"
                                                @disabled($statusFilter !== 'all')
                                            >
                                                <span aria-hidden="true">⋮⋮</span>
                                            </button>
                                        </td>
                                        <td class="px-3 py-3 align-middle sm:px-4">
                                            <span data-priority-badge class="inline-flex min-h-7 min-w-9 items-center justify-center rounded-md bg-[#EFF6FF] px-2 text-xs font-semibold text-[#2563EB]" aria-label="Priority {{ $task->priority }}">
                                                #{{ $task->priority }}
                                            </span>
                                        </td>
                                        <th scope="row" class="max-w-0 px-3 py-3 align-middle sm:px-4">
                                                <button
                                                    type="button"
                                                    data-task-details-trigger
                                                    data-task-id="{{ $task->id }}"
                                                    data-task-name="{{ $task->name }}"
                                                    data-task-description="{{ $task->description ?? '' }}"
                                                    data-task-project-name="{{ $selectedProject->name }}"
                                                    data-task-status="{{ $task->status->value }}"
                                                    data-task-priority="{{ $task->priority }}"
                                                    data-task-created="{{ $task->created_at?->format('M j, Y g:i A') }}"
                                                    data-task-updated="{{ $task->updated_at?->format('M j, Y g:i A') }}"
                                                    class="block max-w-full truncate text-left text-sm font-semibold text-[#0F172A] focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                                                    title="Open details for {{ $task->name }}"
                                                >
                                                    {{ $task->name }}
                                                </button>
                                        </th>
                                        <td class="px-3 py-3 align-middle sm:px-4">
                                            <span class="inline-flex items-center rounded-md bg-[#EFF6FF] px-2.5 py-1 text-xs font-semibold capitalize text-[#2563EB]">
                                                {{ $task->status->value }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-right align-middle sm:px-4">
                                            <details data-list-action-menu class="relative inline-block text-left">
                                                <summary
                                                    class="inline-flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-md text-slate-500 transition hover:bg-[#F8FAFC] hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 [&::-webkit-details-marker]:hidden"
                                                    aria-label="Open actions for {{ $task->name }}"
                                                >
                                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <circle cx="4" cy="10" r="1.5" />
                                                        <circle cx="10" cy="10" r="1.5" />
                                                        <circle cx="16" cy="10" r="1.5" />
                                                    </svg>
                                                    <span class="sr-only">Open task actions</span>
                                                </summary>

                                                <div class="absolute right-0 top-10 z-30 w-56 rounded-md border border-[#E2E8F0] bg-white p-2 shadow-lg" aria-label="Actions for {{ $task->name }}">
                                                    <div class="flex items-center gap-2" aria-label="Reorder {{ $task->name }}">
                                                        <button type="button" data-move-task="up" class="inline-flex min-h-9 flex-1 items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-2 text-sm font-semibold text-[#0F172A] transition hover:bg-[#F8FAFC] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Move {{ $task->name }} up" @disabled($statusFilter !== 'all' || $loop->first)>Move up</button>
                                                        <button type="button" data-move-task="down" class="inline-flex min-h-9 flex-1 items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-2 text-sm font-semibold text-[#0F172A] transition hover:bg-[#F8FAFC] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Move {{ $task->name }} down" @disabled($statusFilter !== 'all' || $loop->last)>Move down</button>
                                                    </div>
                                                    @php
                                                        $editParameters = $view === 'list'
                                                            ? array_filter(['task' => $task, 'view' => $view, 'status' => $statusFilter !== 'all' ? $statusFilter : null])
                                                            : ['task' => $task];

                                                        if ($dedicatedWorkspace) {
                                                            $editParameters['workspace'] = 'project';
                                                        }
                                                    @endphp
                                                    <a href="{{ route('tasks.edit', $editParameters) }}" class="mt-2 inline-flex min-h-9 w-full items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-3 text-sm font-semibold text-[#0F172A] transition hover:bg-[#F8FAFC] hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2">Edit</a>
                                                    <form action="{{ route('tasks.destroy', $task) }}" method="POST" class="mt-2" data-disable-on-submit>
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="view" value="{{ $view }}">
                                                        @if ($dedicatedWorkspace)
                                                            <input type="hidden" name="workspace" value="project">
                                                        @endif
                                                        @if ($view === 'list' && $statusFilter !== 'all')
                                                            <input type="hidden" name="filter_status" value="{{ $statusFilter }}">
                                                        @endif
                                                        <button type="submit" data-confirm-target="#app-confirm-dialog" data-confirm-message="Delete {{ $task->name }}?" data-confirm-label="Delete task" data-confirm-submit="true" class="inline-flex min-h-9 w-full items-center justify-center rounded-md border border-danger/30 bg-white px-3 text-sm font-semibold text-danger transition hover:bg-danger/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2">Delete</button>
                                                    </form>
                                                </div>
                                            </details>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endif

            <x-task-details-modal
                :view="$view"
                :status-filter="$statusFilter"
                :workspace-mode="$workspaceMode"
            />
        @endif
    </div>
@endsection
