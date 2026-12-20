@extends('layouts.app')

@section('title', 'Edit Task')

@section('content')
    @php($workspaceView = $view ?? 'board')
    @php($workspaceStatus = $workspaceView === 'list' && ($statusFilter ?? 'all') !== 'all' ? $statusFilter : null)
    @php($workspaceMode = in_array($workspaceMode ?? 'legacy', ['project', 'all'], true) ? $workspaceMode : 'legacy')
    @php($workspaceParameters = array_filter(['project' => $task->project_id, 'view' => $workspaceView, 'status' => $workspaceStatus]))
    @php($workspaceRoute = route('workspace', $workspaceParameters))

    @if ($workspaceMode === 'project')
        @php($workspaceRoute = route('projects.tasks.workspace', array_filter(['project' => $task->project_id, 'view' => $workspaceView, 'status' => $workspaceStatus])))
    @elseif ($workspaceMode === 'all')
        @php($workspaceRoute = route('tasks.index', array_filter(['project' => request()->query('filter_project'), 'status' => $workspaceStatus])))
    @endif

    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <a
                href="{{ $workspaceRoute }}"
                class="inline-flex min-h-11 items-center rounded-input px-2 text-sm font-medium text-text-secondary transition hover:bg-primary-subtle hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                ← Back to workspace
            </a>
            <p class="mt-6 text-sm font-medium text-primary">Task management</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight text-text-primary">Edit task</h1>
            <p class="mt-2 text-sm leading-6 text-text-secondary">Update the task name, description, or status without changing its project or priority.</p>
        </div>

        <section class="rounded-card border border-border bg-surface p-6 shadow-xs sm:p-8" aria-labelledby="edit-task-form-title">
            <h2 id="edit-task-form-title" class="sr-only">Edit task form</h2>
            <form action="{{ route('tasks.update', $task) }}" method="POST" class="space-y-6" data-disable-on-submit>
                @csrf
                @method('PUT')
                <input type="hidden" name="view" value="{{ $workspaceView }}">
                @if ($workspaceMode !== 'legacy')
                    <input type="hidden" name="workspace" value="{{ $workspaceMode }}">
                @endif
                @if ($workspaceStatus)
                    <input type="hidden" name="filter_status" value="{{ $workspaceStatus }}">
                @endif
                @if ($workspaceMode === 'all' && request()->query('filter_project') !== null)
                    <input type="hidden" name="filter_project" value="{{ request()->query('filter_project') }}">
                @endif

                <div>
                    <label for="task-name" class="block text-sm font-semibold text-text-primary">Task name</label>
                    <input
                        id="task-name"
                        name="name"
                        type="text"
                        value="{{ old('name', $task->name) }}"
                        maxlength="255"
                        required
                        @if ($errors->has('name')) aria-invalid="true" aria-describedby="task-name-error" @endif
                        class="mt-2 block min-h-11 w-full rounded-input border border-border bg-surface px-3 py-2.5 text-sm text-text-primary shadow-xs outline-none transition placeholder:text-text-secondary/70 focus:border-primary focus:ring-2 focus:ring-primary/20"
                    >
                    <p class="mt-2 text-sm text-text-secondary">Update the task name or status. Project and priority remain unchanged.</p>
                    <x-form-error field="name" id="task-name-error" />
                </div>

                <div>
                    <label for="task-description" class="block text-sm font-semibold text-text-primary">Description <span class="font-normal text-text-secondary">(optional)</span></label>
                    <textarea
                        id="task-description"
                        name="description"
                        rows="6"
                        maxlength="5000"
                        @if ($errors->has('description')) aria-invalid="true" aria-describedby="task-description-error" @endif
                        class="mt-2 block w-full resize-y rounded-input border border-border bg-surface px-3 py-2.5 text-sm leading-6 text-text-primary shadow-xs outline-none transition placeholder:text-text-secondary/70 focus:border-primary focus:ring-2 focus:ring-primary/20"
                        placeholder="Add context, acceptance criteria, or helpful notes."
                    >{{ old('description', $task->description) }}</textarea>
                    <p class="mt-2 text-sm text-text-secondary">Descriptions may contain up to 5,000 characters.</p>
                    <x-form-error field="description" id="task-description-error" />
                </div>

                <div>
                    <label for="task-status" class="block text-sm font-semibold text-text-primary">Status</label>
                    <select
                        id="task-status"
                        name="status"
                        required
                        @if ($errors->has('status')) aria-invalid="true" aria-describedby="task-status-error" @endif
                        class="mt-2 block min-h-11 w-full rounded-input border border-border bg-surface px-3 py-2.5 text-sm text-text-primary shadow-xs outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                    >
                        @foreach (\App\Enums\TaskStatus::cases() as $status)
                            <option
                                value="{{ $status->value }}"
                                @selected(old('status', $task->status->value) === $status->value)
                            >
                                {{ ucfirst($status->value) }}
                            </option>
                        @endforeach
                    </select>
                    <x-form-error field="status" id="task-status-error" />
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <a
                        href="{{ $workspaceRoute }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-input border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Save changes
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
