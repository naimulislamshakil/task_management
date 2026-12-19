@props([
    'status',
    'tasks',
    'projectId',
    'view' => 'board',
])

@php
    $statusLabels = [
        'incomplete' => 'Incomplete',
        'assigned' => 'Assigned',
        'paused' => 'Paused',
        'completed' => 'Completed',
    ];
    $statusStyles = [
        'incomplete' => 'bg-slate-100 text-slate-700',
        'assigned' => 'bg-[#EFF6FF] text-[#2563EB]',
        'paused' => 'bg-amber-50 text-amber-700',
        'completed' => 'bg-emerald-50 text-emerald-700',
    ];
    $statusValue = $status->value;
    $statusLabel = $statusLabels[$statusValue] ?? ucfirst($statusValue);
    $showErrors = old('status', 'incomplete') === $statusValue;
    $taskInputId = 'kanban-task-name-'.$statusValue;
@endphp

<section
    data-kanban-column="{{ $statusValue }}"
    class="flex min-h-[32rem] w-[19rem] shrink-0 flex-col rounded-card border border-slate-200 bg-slate-50/80 p-3"
    aria-labelledby="kanban-column-{{ $statusValue }}"
>
    <header class="flex items-center justify-between gap-3 px-2 pb-3">
        <div class="flex min-w-0 items-center gap-2">
            <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $statusStyles[$statusValue] ?? 'bg-slate-100 text-slate-700' }}" aria-hidden="true"></span>
            <h2 id="kanban-column-{{ $statusValue }}" class="truncate text-sm font-semibold text-slate-900">{{ $statusLabel }}</h2>
        </div>
        <span data-kanban-column-count class="inline-flex min-w-7 items-center justify-center rounded-full bg-white px-2 py-1 text-xs font-semibold text-slate-500" aria-label="{{ $tasks->count() }} tasks">
            {{ $tasks->count() }}
        </span>
    </header>

    <div class="flex-1 space-y-3" data-kanban-column-tasks>
        @forelse ($tasks as $task)
            <x-kanban.task-card :task="$task" :view="$view" />
        @empty
            <div data-kanban-empty class="rounded-card border border-dashed border-slate-300 bg-white/70 px-4 py-8 text-center" role="status">
                <p class="text-sm font-medium text-slate-600">No {{ strtolower($statusLabel) }} tasks</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Add a task below to get started.</p>
            </div>
        @endforelse
    </div>

    <form action="{{ route('tasks.store') }}" method="POST" class="mt-3 rounded-card border border-slate-200 bg-white p-3 shadow-xs" data-disable-on-submit>
        @csrf
        <input type="hidden" name="project_id" value="{{ $projectId }}">
        <input type="hidden" name="status" value="{{ $statusValue }}">
        <input type="hidden" name="view" value="{{ $view }}">
        <label for="{{ $taskInputId }}" class="block text-xs font-semibold text-slate-700">Add to {{ $statusLabel }}</label>
        <input
            id="{{ $taskInputId }}"
            name="name"
            type="text"
            value="{{ $showErrors ? old('name') : '' }}"
            maxlength="255"
            required
            @if ($showErrors && $errors->has('name')) aria-invalid="true" aria-describedby="{{ $taskInputId }}-error" @endif
            class="mt-2 min-h-10 w-full rounded-input border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
            placeholder="Add a task"
        >
        @if ($showErrors)
            <x-form-error field="name" id="{{ $taskInputId }}-error" />
            <x-form-error field="project_id" />
            <x-form-error field="status" />
        @endif
        <button
            type="submit"
            class="mt-2 inline-flex min-h-10 w-full items-center justify-center rounded-input bg-[#2563EB] px-3 py-2 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
        >
            Add task
        </button>
    </form>
</section>
