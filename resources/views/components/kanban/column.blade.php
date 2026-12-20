@props([
    'status',
    'tasks',
    'projectId',
    'projectName' => '',
    'view' => 'board',
    'workspaceMode' => 'legacy',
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
    $descriptionInputId = 'kanban-task-description-'.$statusValue;
    $workspaceMode = in_array($workspaceMode, ['project', 'all'], true) ? $workspaceMode : 'legacy';
    $taskStoreAction = $workspaceMode === 'project'
        ? route('projects.tasks.store', $projectId)
        : route('tasks.store');
@endphp

<section
    data-kanban-column="{{ $statusValue }}"
    class="flex min-h-[18rem] min-w-0 flex-col rounded-lg border border-[#E2E8F0] bg-[#F1F5F9] p-3"
    aria-labelledby="kanban-column-{{ $statusValue }}"
>
    <header class="flex items-center justify-between gap-3 border-b border-[#E2E8F0] px-1 pb-3">
        <div class="flex min-w-0 items-center gap-2">
            <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $statusStyles[$statusValue] ?? 'bg-slate-100 text-slate-700' }}" aria-hidden="true"></span>
            <h2 id="kanban-column-{{ $statusValue }}" class="truncate text-sm font-semibold text-[#0F172A]">{{ $statusLabel }}</h2>
        </div>
        <span data-kanban-column-count class="inline-flex min-w-7 items-center justify-center rounded-md bg-white px-2 py-1 text-xs font-semibold text-slate-500" aria-label="{{ $tasks->count() }} tasks">
            {{ $tasks->count() }}
        </span>
    </header>

    <div class="flex-1 space-y-2 pt-3" data-kanban-column-tasks>
        @forelse ($tasks as $task)
            <x-kanban.task-card
                :task="$task"
                :project-name="$projectName"
                :view="$view"
                :workspace-mode="$workspaceMode"
            />
        @empty
            <div data-kanban-empty class="rounded-md border border-dashed border-[#CBD5E1] bg-white/60 px-3 py-6 text-center" role="status">
                <p class="text-sm font-medium text-slate-600">No {{ strtolower($statusLabel) }} tasks</p>
            </div>
        @endforelse
    </div>

    <details class="mt-3 group" @if ($showErrors && old('creation_source') === 'column') open @endif>
        <summary class="flex min-h-9 cursor-pointer list-none items-center justify-between gap-2 rounded-md px-2 text-sm font-semibold text-[#2563EB] transition hover:bg-white/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2 [&::-webkit-details-marker]:hidden">
            <span class="flex items-center gap-1.5"><span class="text-lg leading-none" aria-hidden="true">+</span> Add task</span>
            <span class="text-xs font-medium text-slate-500">{{ $statusLabel }}</span>
        </summary>

        <form action="{{ $taskStoreAction }}" method="POST" class="mt-2 rounded-md border border-[#E2E8F0] bg-white p-3" data-disable-on-submit>
            @csrf
            <input type="hidden" name="creation_source" value="column">
            <input type="hidden" name="project_id" value="{{ $projectId }}">
            <input type="hidden" name="status" value="{{ $statusValue }}">
            <input type="hidden" name="view" value="{{ $view }}">
            @if ($workspaceMode !== 'legacy')
                <input type="hidden" name="workspace" value="{{ $workspaceMode }}">
            @endif
            <label for="{{ $taskInputId }}" class="block text-xs font-semibold text-[#0F172A]">Task name</label>
            <input
                id="{{ $taskInputId }}"
                name="name"
                type="text"
                value="{{ $showErrors && old('creation_source') === 'column' ? old('name') : '' }}"
                maxlength="255"
                required
                @if ($showErrors && old('creation_source') === 'column' && $errors->has('name')) aria-invalid="true" aria-describedby="{{ $taskInputId }}-error" @endif
                class="mt-2 min-h-10 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2 text-sm text-[#0F172A] outline-none transition placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
                placeholder="Add a task"
            >
            <label for="{{ $descriptionInputId }}" class="mt-3 block text-xs font-semibold text-[#0F172A]">Description <span class="font-normal text-slate-500">(optional)</span></label>
            <textarea
                id="{{ $descriptionInputId }}"
                name="description"
                rows="3"
                maxlength="5000"
                @if ($showErrors && old('creation_source') === 'column' && $errors->has('description')) aria-invalid="true" aria-describedby="{{ $descriptionInputId }}-error" @endif
                class="mt-2 w-full resize-y rounded-md border border-[#E2E8F0] bg-white px-3 py-2 text-sm leading-5 text-[#0F172A] outline-none transition placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20"
                placeholder="Add context or notes"
            >{{ $showErrors && old('creation_source') === 'column' ? old('description') : '' }}</textarea>
            @if ($showErrors && old('creation_source') === 'column')
                <x-form-error field="name" id="{{ $taskInputId }}-error" />
                <x-form-error field="description" id="{{ $descriptionInputId }}-error" />
                <x-form-error field="project_id" />
                <x-form-error field="status" />
            @endif
            <button
                type="submit"
                class="mt-2 inline-flex min-h-9 w-full items-center justify-center rounded-md bg-[#2563EB] px-3 py-2 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-2"
            >
                Add task
            </button>
        </form>
    </details>
</section>
