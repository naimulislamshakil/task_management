@props([
    'task',
    'view' => 'board',
])

<article
    data-kanban-task-card
    data-task-id="{{ $task->id }}"
    class="rounded-card border border-slate-200 bg-white p-4 shadow-xs transition hover:border-[#BFDBFE] hover:shadow-sm"
>
    <div class="flex items-start gap-3">
        <span
            data-kanban-drag-handle
            class="js-drag-handle mt-0.5 inline-flex h-9 w-8 shrink-0 cursor-grab items-center justify-center rounded-input border border-dashed border-slate-300 bg-slate-50 text-sm tracking-[-0.2em] text-slate-400 active:cursor-grabbing"
            role="img"
            aria-label="Task drag handle"
            title="Task drag handle"
        >
            <span aria-hidden="true">⋮⋮</span>
        </span>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500">
                <span>Task #{{ $task->id }}</span>
                <span aria-hidden="true">·</span>
                                    <span data-kanban-priority>Priority {{ $task->priority }}</span>
            </div>

            <h3 class="mt-2 break-words text-sm font-semibold leading-6 text-slate-900">{{ $task->name }}</h3>

            <div class="mt-3 space-y-1 text-xs text-slate-500">
                <time datetime="{{ $task->created_at?->toIso8601String() }}">
                    Created {{ $task->created_at?->format('M j, Y g:i A') }}
                </time>
                <time class="block" datetime="{{ $task->updated_at?->toIso8601String() }}">
                    Updated {{ $task->updated_at?->format('M j, Y g:i A') }}
                </time>
            </div>
        </div>
    </div>

    <div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:items-center sm:justify-between">
        <select
            id="kanban-status-{{ $task->id }}"
            data-kanban-status-select
            aria-label="Move {{ $task->name }} to status"
            class="min-h-10 min-w-0 rounded-input border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
        >
            @foreach (\App\Enums\TaskStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected($task->status === $status)>
                    {{ ucfirst($status->value) }}
                </option>
            @endforeach
        </select>
        <div class="flex items-center gap-2" aria-label="Keyboard ordering controls for {{ $task->name }}">
            <button
                type="button"
                data-kanban-key-move="up"
                class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-input border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40"
                aria-label="Move {{ $task->name }} earlier in this status"
            >
                ↑
            </button>
            <button
                type="button"
                data-kanban-key-move="down"
                class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-input border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40"
                aria-label="Move {{ $task->name }} later in this status"
            >
                ↓
            </button>
        </div>
    </div>

    <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-100 pt-3" aria-label="Actions for {{ $task->name }}">
        <a
            href="{{ route('tasks.edit', $view === 'list' ? ['task' => $task, 'view' => $view] : $task) }}"
            class="inline-flex min-h-10 items-center justify-center rounded-input border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-[#2563EB] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
        >
            Edit
        </a>
        <form action="{{ route('tasks.destroy', $task) }}" method="POST" data-disable-on-submit>
            @csrf
            @method('DELETE')
            <input type="hidden" name="view" value="{{ $view }}">
            <button
                type="submit"
                data-confirm-target="#app-confirm-dialog"
                data-confirm-message="Delete {{ $task->name }}?"
                data-confirm-label="Delete task"
                data-confirm-submit="true"
                class="inline-flex min-h-10 items-center justify-center rounded-input border border-danger/30 bg-white px-3 text-sm font-semibold text-danger transition hover:bg-danger/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2"
            >
                Delete
            </button>
        </form>
    </div>
</article>
