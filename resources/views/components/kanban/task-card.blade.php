@props([
    'task',
    'projectName' => '',
    'view' => 'board',
    'workspaceMode' => 'legacy',
])

@php
    $workspaceMode = in_array($workspaceMode, ['project', 'all'], true) ? $workspaceMode : 'legacy';
    $editParameters = $view === 'list' ? ['task' => $task, 'view' => $view] : ['task' => $task];

    if ($workspaceMode !== 'legacy') {
        $editParameters['workspace'] = $workspaceMode;
    }
@endphp

<article
    data-kanban-task-card
    data-task-details-trigger
    data-task-id="{{ $task->id }}"
    data-task-name="{{ $task->name }}"
    data-task-description="{{ $task->description ?? '' }}"
    data-task-project-name="{{ $projectName }}"
    data-task-status="{{ $task->status->value }}"
    data-task-priority="{{ $task->priority }}"
    data-task-created="{{ $task->created_at?->format('M j, Y g:i A') }}"
    data-task-updated="{{ $task->updated_at?->format('M j, Y g:i A') }}"
    tabindex="-1"
    aria-label="{{ $task->name }}"
    class="relative cursor-grab touch-pan-y rounded-md border border-[#E2E8F0] bg-white p-3 shadow-xs transition hover:border-[#BFDBFE] hover:shadow-sm active:cursor-grabbing"
>
    <div class="flex min-w-0 items-center gap-2">
        <h3 class="min-w-0 flex-1 truncate text-sm font-semibold leading-5 text-[#0F172A]">
            <button
                type="button"
                data-task-details-title
                class="block max-w-full truncate text-left focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                title="Open details for {{ $task->name }}"
            >
                {{ $task->name }}
            </button>
        </h3>

        <details data-kanban-action-menu class="relative shrink-0">
            <summary
                class="flex h-8 w-8 cursor-pointer list-none items-center justify-center rounded-md text-slate-500 transition hover:bg-[#F8FAFC] hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 [&::-webkit-details-marker]:hidden"
                aria-label="Open actions for {{ $task->name }}"
            >
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <circle cx="4" cy="10" r="1.5" />
                    <circle cx="10" cy="10" r="1.5" />
                    <circle cx="16" cy="10" r="1.5" />
                </svg>
                <span class="sr-only">Open task actions</span>
            </summary>

            <div class="absolute right-0 top-10 z-30 w-64 rounded-md border border-[#E2E8F0] bg-white p-3 shadow-lg" aria-label="Actions for {{ $task->name }}">
                <div>
                    <label for="kanban-status-{{ $task->id }}" class="block text-xs font-semibold text-[#0F172A]">Status</label>
                    <select
                        id="kanban-status-{{ $task->id }}"
                        data-kanban-status-select
                        aria-label="Move {{ $task->name }} to status"
                        class="mt-1.5 min-h-9 w-full rounded-md border border-[#E2E8F0] bg-white px-2.5 py-2 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
                    >
                        @foreach (\App\Enums\TaskStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($task->status === $status)>
                                {{ ucfirst($status->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mt-3 border-t border-[#F1F5F9] pt-3" aria-label="Keyboard ordering controls for {{ $task->name }}">
                    <p class="text-xs font-semibold text-[#0F172A]">Order</p>
                    <div class="mt-1.5 flex items-center gap-2">
                        <button
                            type="button"
                            data-kanban-key-move="up"
                            class="inline-flex min-h-9 flex-1 items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40"
                            aria-label="Move {{ $task->name }} earlier in this status"
                        >
                            Move up
                        </button>
                        <button
                            type="button"
                            data-kanban-key-move="down"
                            class="inline-flex min-h-9 flex-1 items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40"
                            aria-label="Move {{ $task->name }} later in this status"
                        >
                            Move down
                        </button>
                    </div>
                </div>

                <div class="mt-3 flex items-center gap-2 border-t border-[#F1F5F9] pt-3">
                    <a
                        href="{{ route('tasks.edit', $editParameters) }}"
                        class="inline-flex min-h-9 flex-1 items-center justify-center rounded-md border border-[#E2E8F0] bg-white px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
                    >
                        Edit
                    </a>
                    <form action="{{ route('tasks.destroy', $task) }}" method="POST" data-disable-on-submit>
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="view" value="{{ $view }}">
                        @if ($workspaceMode !== 'legacy')
                            <input type="hidden" name="workspace" value="{{ $workspaceMode }}">
                        @endif
                        <button
                            type="submit"
                            data-confirm-target="#app-confirm-dialog"
                            data-confirm-message="Delete {{ $task->name }}?"
                            data-confirm-label="Delete task"
                            data-confirm-submit="true"
                            class="inline-flex min-h-9 items-center justify-center rounded-md border border-danger/30 bg-white px-3 text-sm font-semibold text-danger transition hover:bg-danger/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2"
                        >
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </details>
    </div>

    <span data-kanban-priority class="sr-only">Priority {{ $task->priority }}</span>
    <div class="sr-only">
        <span>Task #{{ $task->id }}</span>
        <time datetime="{{ $task->created_at?->toIso8601String() }}">Created {{ $task->created_at?->format('M j, Y g:i A') }}</time>
        <time datetime="{{ $task->updated_at?->toIso8601String() }}">Updated {{ $task->updated_at?->format('M j, Y g:i A') }}</time>
    </div>
</article>
