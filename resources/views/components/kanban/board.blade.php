@props([
    'tasks',
    'projectId',
    'projectName' => '',
    'orderVersion' => 0,
    'view' => 'board',
    'workspaceMode' => 'legacy',
])

@php
    $statuses = [
        \App\Enums\TaskStatus::INCOMPLETE,
        \App\Enums\TaskStatus::ASSIGNED,
        \App\Enums\TaskStatus::PAUSED,
        \App\Enums\TaskStatus::COMPLETED,
    ];
    $tasksByStatus = collect($tasks)->groupBy(fn ($task) => $task->status->value);
@endphp

<section
    data-kanban-board
    data-kanban-move-url="{{ route('projects.tasks.kanban.move', $projectId) }}"
    data-order-version="{{ $orderVersion }}"
    class="min-w-0 overflow-hidden"
    aria-label="Kanban task board"
>
    <p class="sr-only">Tasks ordered by priority within each status column.</p>
    <div class="overflow-x-auto pb-2">
        <div class="grid min-w-[58rem] grid-cols-4 gap-3" role="list" aria-label="Task status columns">
            @foreach ($statuses as $status)
                @php
                    $columnTasks = $tasksByStatus
                        ->get($status->value, collect())
                        ->sortBy('priority')
                        ->values();
                @endphp

                <x-kanban.column
                    :status="$status"
                    :tasks="$columnTasks"
                    :project-id="$projectId"
                    :project-name="$projectName"
                    :view="$view"
                    :workspace-mode="$workspaceMode"
                />
            @endforeach
        </div>
    </div>
</section>
