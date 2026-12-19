@props([
    'tasks',
    'projectId',
    'orderVersion' => 0,
    'view' => 'board',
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
    <div class="overflow-x-auto pb-4">
        <div class="flex min-w-max gap-4" role="list" aria-label="Task status columns">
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
                    :view="$view"
                />
            @endforeach
        </div>
    </div>
</section>
