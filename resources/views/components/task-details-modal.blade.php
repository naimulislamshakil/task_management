@props([
    'view' => 'board',
    'statusFilter' => 'all',
    'workspaceMode' => 'legacy',
])

@php
    $workspaceView = in_array($view, ['board', 'list'], true) ? $view : 'board';
    $workspaceStatus = $workspaceView === 'list' && $statusFilter !== 'all' ? $statusFilter : null;
    $workspaceMode = in_array($workspaceMode, ['project', 'all'], true) ? $workspaceMode : 'legacy';
    $hasReopenTask = old('task_details_task_id') !== null;
@endphp

<dialog
    id="task-details-modal"
    data-task-details-modal
    data-task-details-update-base="{{ url('/tasks') }}"
    data-task-details-reopen="{{ $hasReopenTask ? 'true' : 'false' }}"
    data-task-details-reopen-id="{{ old('task_details_task_id') }}"
    data-task-details-old-name="{{ old('name') }}"
    data-task-details-old-description="{{ old('description') }}"
    data-task-details-old-status="{{ old('status') }}"
    class="m-auto w-[calc(100%-2rem)] max-w-2xl rounded-lg border border-border bg-surface p-0 text-text-primary shadow-xl backdrop:bg-slate-950/40"
    aria-labelledby="task-details-title"
>
    <div class="max-h-[min(90vh,48rem)] overflow-y-auto">
        <form
            action="{{ url('/tasks/0') }}"
            method="POST"
            class="p-5 sm:p-6"
            data-task-details-update-form
            data-disable-on-submit
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="task_details_task_id" data-task-details-id>
            <input type="hidden" name="view" value="{{ $workspaceView }}">
            @if ($workspaceMode !== 'legacy')
                <input type="hidden" name="workspace" value="{{ $workspaceMode }}">
            @endif
            @if ($workspaceStatus)
                <input type="hidden" name="filter_status" value="{{ $workspaceStatus }}">
            @endif

            <div class="flex items-start justify-between gap-4 border-b border-border pb-4">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-primary">Task details</p>
                    <h2 id="task-details-title" data-task-details-title class="mt-1 break-words text-xl font-semibold tracking-tight text-text-primary"></h2>
                </div>
                <button
                    type="button"
                    data-task-details-close
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-input text-xl text-text-secondary transition hover:bg-page hover:text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    aria-label="Close task details"
                >
                    <span aria-hidden="true">×</span>
                </button>
            </div>

            <div class="mt-5 grid gap-5 sm:grid-cols-[minmax(0,1fr)_12rem]">
                <div class="space-y-4">
                    <div>
                        <label for="task-details-name" class="block text-sm font-semibold text-text-primary">Task title</label>
                        <input
                            id="task-details-name"
                            name="name"
                            type="text"
                            maxlength="255"
                            required
                            data-task-details-name
                            @if ($errors->has('name')) aria-invalid="true" aria-describedby="task-details-name-error" @endif
                            class="mt-2 block min-h-11 w-full rounded-input border border-border bg-surface px-3 py-2.5 text-sm text-text-primary shadow-xs outline-none transition placeholder:text-text-secondary/70 focus:border-primary focus:ring-2 focus:ring-primary/20"
                        >
                        <x-form-error field="name" id="task-details-name-error" />
                    </div>

                    <div>
                        <label for="task-details-description" class="block text-sm font-semibold text-text-primary">Description <span class="font-normal text-text-secondary">(optional)</span></label>
                        <textarea
                            id="task-details-description"
                            name="description"
                            rows="7"
                            maxlength="5000"
                            data-task-details-description
                            @if ($errors->has('description')) aria-invalid="true" aria-describedby="task-details-description-error" @endif
                            class="mt-2 block w-full resize-y rounded-input border border-border bg-surface px-3 py-2.5 text-sm leading-6 text-text-primary shadow-xs outline-none transition placeholder:text-text-secondary/70 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            placeholder="Add context, acceptance criteria, or helpful notes."
                        ></textarea>
                        <p class="mt-2 text-xs text-text-secondary">Up to 5,000 characters. Line breaks are preserved.</p>
                        <x-form-error field="description" id="task-details-description-error" />
                    </div>
                </div>

                <dl class="space-y-3 rounded-input bg-page p-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Project</dt>
                        <dd data-task-details-project class="mt-1 break-words font-medium text-text-primary"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Status</dt>
                        <dd>
                            <label for="task-details-status" class="sr-only">Task status</label>
                            <select
                                id="task-details-status"
                                name="status"
                                required
                                data-task-details-status
                                @if ($errors->has('status')) aria-invalid="true" aria-describedby="task-details-status-error" @endif
                                class="mt-1 block min-h-10 w-full rounded-input border border-border bg-surface px-2.5 py-2 text-sm font-medium text-text-primary outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                            >
                                @foreach (\App\Enums\TaskStatus::cases() as $status)
                                    <option value="{{ $status->value }}">{{ ucfirst($status->value) }}</option>
                                @endforeach
                            </select>
                            <x-form-error field="status" id="task-details-status-error" />
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Priority</dt>
                        <dd data-task-details-priority class="mt-1 font-medium text-text-primary"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Created</dt>
                        <dd data-task-details-created class="mt-1 text-text-secondary"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Updated</dt>
                        <dd data-task-details-updated class="mt-1 text-text-secondary"></dd>
                    </div>
                </dl>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-border pt-4 sm:flex-row sm:items-center sm:justify-between">
                <button
                    type="button"
                    data-task-details-delete
                    class="inline-flex min-h-11 items-center justify-center rounded-input border border-danger/30 bg-surface px-4 py-2.5 text-sm font-semibold text-danger transition hover:bg-danger/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2"
                >
                    Delete task
                </button>

                <div class="flex flex-col-reverse gap-3 sm:flex-row">
                    <button
                        type="button"
                        data-task-details-cancel
                        class="inline-flex min-h-11 items-center justify-center rounded-input border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-text-primary transition hover:bg-page focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-input bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Save changes
                    </button>
                </div>
            </div>
        </form>

        <form
            action="{{ url('/tasks/0') }}"
            method="POST"
            class="hidden"
            data-task-details-delete-form
            data-disable-on-submit
        >
            @csrf
            @method('DELETE')
            <input type="hidden" name="view" value="{{ $workspaceView }}">
            @if ($workspaceMode !== 'legacy')
                <input type="hidden" name="workspace" value="{{ $workspaceMode }}">
            @endif
            @if ($workspaceStatus)
                <input type="hidden" name="filter_status" value="{{ $workspaceStatus }}">
            @endif
            <button type="submit" data-task-details-delete-submit>Delete task</button>
        </form>
    </div>
</dialog>
