@extends('layouts.app')

@section('title', 'All Tasks')

@section('content')
    <div class="min-w-0 space-y-4">
        <section class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-3 shadow-xs sm:px-5" aria-labelledby="all-tasks-title">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">Workspace / All tasks</p>
                    <h1 id="all-tasks-title" class="mt-1 text-xl font-semibold tracking-tight text-[#0F172A] sm:text-2xl">All tasks</h1>
                    <p class="mt-0.5 text-sm text-slate-500">{{ $tasks->total() }} {{ $tasks->total() === 1 ? 'task' : 'tasks' }} across all projects</p>
                </div>

                <button
                    type="button"
                    data-task-create-open
                    data-task-status="incomplete"
                    class="inline-flex h-9 items-center justify-center rounded-md bg-[#2563EB] px-3 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                >
                    Create task
                </button>
            </div>

            <form action="{{ route('tasks.index') }}" method="GET" class="mt-3 flex flex-col gap-2 border-t border-[#E2E8F0] pt-3 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="min-w-0 flex-1 sm:min-w-[12rem]">
                    <label for="all-tasks-project-filter" class="block text-xs font-semibold text-slate-500">Project</label>
                    <select
                        id="all-tasks-project-filter"
                        name="project"
                        class="mt-1.5 h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-2.5 text-sm text-[#0F172A] outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
                    >
                        <option value="">All projects</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected($projectFilter === (int) $project->id)>{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0 flex-1 sm:min-w-[12rem]">
                    <label for="all-tasks-status-filter" class="block text-xs font-semibold text-slate-500">Status</label>
                    <select
                        id="all-tasks-status-filter"
                        name="status"
                        class="mt-1.5 h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-2.5 text-sm text-[#0F172A] outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
                    >
                        <option value="all" @selected($statusFilter === 'all')>All statuses</option>
                        @foreach (\App\Enums\TaskStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ ucfirst($status->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <button
                    type="submit"
                    class="inline-flex h-9 items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                >
                    Apply filters
                </button>
            </form>
        </section>

        @if ($tasks->isEmpty())
            <section class="rounded-lg border border-dashed border-[#E2E8F0] bg-white px-5 py-10 text-center" role="status">
                <h2 class="text-sm font-semibold text-[#0F172A]">No matching tasks</h2>
                <p class="mt-1 text-sm text-slate-500">Create a task or adjust the project and status filters.</p>
            </section>
        @else
            <div class="overflow-x-auto rounded-lg border border-[#E2E8F0] bg-white">
                <table class="min-w-[50rem] w-full border-collapse text-left" aria-label="All tasks">
                    <caption class="sr-only">All tasks across projects with status and available actions.</caption>
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr class="border-b border-[#E2E8F0]">
                            <th scope="col" class="min-w-[18rem] px-4 py-3">Task</th>
                            <th scope="col" class="min-w-[12rem] px-4 py-3">Project</th>
                            <th scope="col" class="w-32 px-4 py-3">Status</th>
                            <th scope="col" class="w-20 px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach ($tasks as $task)
                            <tr data-all-task-row data-task-id="{{ $task->id }}" class="bg-white transition hover:bg-[#F8FAFC]">
                                <th scope="row" class="max-w-0 px-4 py-3 align-middle">
                                    <button
                                        type="button"
                                        data-task-details-trigger
                                        data-task-id="{{ $task->id }}"
                                        data-task-name="{{ $task->name }}"
                                        data-task-description="{{ $task->description ?? '' }}"
                                        data-task-project-name="{{ $task->project->name }}"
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
                                <td class="max-w-0 px-4 py-3 align-middle">
                                    <span class="block truncate text-sm text-slate-600" title="{{ $task->project->name }}">{{ $task->project->name }}</span>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <span class="inline-flex items-center rounded-md bg-[#EFF6FF] px-2.5 py-1 text-xs font-semibold capitalize text-[#2563EB]">{{ $task->status->value }}</span>
                                </td>
                                <td class="px-4 py-3 text-right align-middle">
                                    <details class="relative inline-block text-left" data-all-task-action-menu>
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
                                            <a
                                                href="{{ route('tasks.edit', array_filter(['task' => $task, 'view' => 'list', 'workspace' => 'all', 'status' => $statusFilter !== 'all' ? $statusFilter : null, 'filter_project' => $projectFilter])) }}"
                                                class="inline-flex min-h-9 w-full items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-3 text-sm font-semibold text-[#0F172A] transition hover:bg-[#F8FAFC] hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                                            >
                                                Edit
                                            </a>
                                            <form action="{{ route('tasks.destroy', $task) }}" method="POST" class="mt-2" data-disable-on-submit>
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="view" value="list">
                                                <input type="hidden" name="workspace" value="all">
                                                @if ($statusFilter !== 'all')
                                                    <input type="hidden" name="filter_status" value="{{ $statusFilter }}">
                                                @endif
                                                @if ($projectFilter !== null)
                                                    <input type="hidden" name="filter_project" value="{{ $projectFilter }}">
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

            @if ($tasks->hasPages())
                <nav aria-label="All tasks pagination" class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-3">
                    {{ $tasks->links() }}
                </nav>
            @endif
        @endif

        <dialog
            id="task-create-modal"
            data-task-create-modal
            @if (old('workspace') === 'all' && $errors->any()) data-task-create-open="true" @endif
            class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-lg border border-[#E2E8F0] bg-white p-0 text-[#0F172A] shadow-xl backdrop:bg-slate-950/40"
            aria-labelledby="task-create-title"
        >
            <form action="{{ route('tasks.store') }}" method="POST" class="p-5" data-disable-on-submit>
                @csrf
                <input type="hidden" name="creation_source" value="modal">
                <input type="hidden" name="workspace" value="all">
                <input type="hidden" name="view" value="list">
                @if ($statusFilter !== 'all')
                    <input type="hidden" name="filter_status" value="{{ $statusFilter }}">
                @endif
                @if ($projectFilter !== null)
                    <input type="hidden" name="filter_project" value="{{ $projectFilter }}">
                @endif

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#2563EB]">New task</p>
                        <h2 id="task-create-title" class="mt-1 text-lg font-semibold">Create task</h2>
                    </div>
                    <button type="button" data-task-create-close class="inline-flex h-9 w-9 items-center justify-center rounded-md text-xl text-slate-400 transition hover:bg-slate-50 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2" aria-label="Close create task dialog"><span aria-hidden="true">×</span></button>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="all-task-project" class="block text-sm font-semibold text-[#0F172A]">Project</label>
                        <select id="all-task-project" name="project_id" required class="mt-2 min-h-11 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                            <option value="">Choose a project</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((string) old('project_id') === (string) $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                        <x-form-error field="project_id" />
                    </div>
                    <div>
                        <label for="task-name" class="block text-sm font-semibold text-[#0F172A]">Task name</label>
                        <input id="task-name" name="name" type="text" value="{{ old('workspace') === 'all' ? old('name') : '' }}" maxlength="255" required class="mt-2 min-h-11 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] outline-none transition placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20" placeholder="e.g. Review project requirements">
                        <x-form-error field="name" />
                    </div>
                    <div>
                        <label for="task-description" class="block text-sm font-semibold text-[#0F172A]">Description <span class="font-normal text-slate-500">(optional)</span></label>
                        <textarea id="task-description" name="description" rows="5" maxlength="5000" class="mt-2 min-h-28 w-full resize-y rounded-md border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm leading-6 text-[#0F172A] outline-none transition placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20" placeholder="Add context, acceptance criteria, or helpful notes.">{{ old('workspace') === 'all' ? old('description') : '' }}</textarea>
                        <x-form-error field="description" />
                    </div>
                    <div>
                        <label for="task-create-status" class="block text-sm font-semibold text-[#0F172A]">Status</label>
                        <select id="task-create-status" name="status" class="mt-2 min-h-11 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                            @foreach (\App\Enums\TaskStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(old('workspace') === 'all' ? old('status', 'incomplete') === $status->value : $status->value === 'incomplete')>{{ ucfirst($status->value) }}</option>
                            @endforeach
                        </select>
                        <x-form-error field="status" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2 border-t border-[#E2E8F0] pt-4">
                    <button type="button" data-task-create-close class="inline-flex min-h-10 items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2">Cancel</button>
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-md bg-[#2563EB] px-3 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2">Create task</button>
                </div>
            </form>
        </dialog>

        <x-task-details-modal view="list" :status-filter="$statusFilter" workspace-mode="all" />
    </div>
@endsection
