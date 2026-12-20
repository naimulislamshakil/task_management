<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Exceptions\StaleTaskOrderException;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class TaskPriorityService
{
    private const MAX_UNSIGNED_INTEGER = 4_294_967_295;

    public function createTask(
        Project $project,
        string $name,
        TaskStatus $status = TaskStatus::INCOMPLETE,
        ?string $description = null
    ): Task {
        return DB::transaction(function () use ($project, $name, $status, $description): Task {
            $lockedProject = Project::query()
                ->whereKey($project->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertOrderVersionCanIncrement($lockedProject);

            $maxPriority = Task::query()
                ->where('project_id', $lockedProject->getKey())
                ->max('priority');
            $nextPriority = ((int) ($maxPriority ?? 0)) + 1;

            if ($nextPriority > self::MAX_UNSIGNED_INTEGER) {
                throw new RuntimeException('The project task priority range is exhausted.');
            }

            $task = new Task(['name' => $name]);
            $task->project_id = $lockedProject->getKey();
            $task->priority = $nextPriority;
            $task->status = $status;
            $task->description = $description;
            $task->save();

            $this->incrementOrderVersion($lockedProject);

            return $task;
        }, 3);
    }

    public function updateTask(
        Task $task,
        string $name,
        ?TaskStatus $status = null,
        ?string $description = null,
        bool $descriptionProvided = false
    ): Task {
        return DB::transaction(function () use ($task, $name, $status, $description, $descriptionProvided): Task {
            $lockedProject = Project::query()
                ->whereKey($task->project_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTask = Task::query()
                ->whereKey($task->getKey())
                ->where('project_id', $lockedProject->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $statusChanged = $status !== null && $lockedTask->status !== $status;

            if ($statusChanged) {
                $this->assertOrderVersionCanIncrement($lockedProject);
            }

            $lockedTask->name = $name;

            if ($status !== null) {
                $lockedTask->status = $status;
            }

            if ($descriptionProvided) {
                $lockedTask->description = $description;
            }

            if ($lockedTask->isDirty()) {
                $lockedTask->save();
            }

            if ($statusChanged) {
                $this->incrementOrderVersion($lockedProject);
            }

            return $lockedTask;
        }, 3);
    }

    public function deleteTask(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            $lockedProject = Project::query()
                ->whereKey($task->project_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTask = Task::query()
                ->whereKey($task->getKey())
                ->where('project_id', $lockedProject->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertOrderVersionCanIncrement($lockedProject);

            $lockedTask->delete();
            $this->normalizeRemainingTasks($lockedProject);
            $this->incrementOrderVersion($lockedProject);
        }, 3);
    }

    public function reorderTasks(Project $project, array $orderedTaskIds, int $expectedOrderVersion): array
    {
        return DB::transaction(function () use ($project, $orderedTaskIds, $expectedOrderVersion): array {
            $lockedProject = Project::query()
                ->whereKey($project->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProject->order_version !== $expectedOrderVersion) {
                throw new StaleTaskOrderException($lockedProject->order_version);
            }

            $lockedTasks = Task::query()
                ->where('project_id', $lockedProject->getKey())
                ->orderBy('priority')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $submittedIds = array_map('intval', $orderedTaskIds);
            $authoritativeIds = $lockedTasks->pluck('id')->map(fn ($id): int => (int) $id)->all();

            $hasExactTaskSet = count($submittedIds) === count($authoritativeIds)
                && count($submittedIds) === count(array_unique($submittedIds))
                && ! array_diff($submittedIds, $authoritativeIds)
                && ! array_diff($authoritativeIds, $submittedIds);

            if (! $hasExactTaskSet) {
                throw new InvalidArgumentException('The submitted task order must contain exactly the tasks in this project.');
            }

            if ($submittedIds === $authoritativeIds) {
                return [
                    'tasks' => $this->taskPayload($lockedTasks),
                    'order_version' => $lockedProject->order_version,
                    'changed' => false,
                ];
            }

            $this->assertOrderVersionCanIncrement($lockedProject);
            $maxPriority = (int) $lockedTasks->max('priority');
            $this->assertPriorityBandCanBeShifted($maxPriority);
            $originalPriorities = $lockedTasks
                ->mapWithKeys(fn (Task $task): array => [(string) $task->getKey() => (int) $task->priority])
                ->all();

            DB::table('tasks')
                ->where('project_id', $lockedProject->getKey())
                ->update([
                    'priority' => DB::raw('priority + '.$maxPriority),
                    'updated_at' => DB::raw('updated_at'),
                ]);

            $now = now();

            foreach ($submittedIds as $index => $taskId) {
                $newPriority = $index + 1;
                $originalPriority = $originalPriorities[(string) $taskId];
                $values = [
                    'priority' => $newPriority,
                    'updated_at' => $originalPriority === $newPriority
                        ? DB::raw('updated_at')
                        : $now,
                ];

                DB::table('tasks')
                    ->where('project_id', $lockedProject->getKey())
                    ->where('id', $taskId)
                    ->update($values);
            }

            $this->incrementOrderVersion($lockedProject);
            $lockedProject->order_version++;

            $orderedTasks = Task::query()
                ->where('project_id', $lockedProject->getKey())
                ->orderBy('priority')
                ->orderBy('id')
                ->get();

            return [
                'tasks' => $this->taskPayload($orderedTasks),
                'order_version' => $lockedProject->order_version,
                'changed' => true,
            ];
        }, 3);
    }

    public function moveKanbanTasks(Project $project, array $columns, int $expectedOrderVersion): array
    {
        $normalizedColumns = $this->normalizeKanbanColumns($columns);

        return DB::transaction(function () use ($project, $normalizedColumns, $expectedOrderVersion): array {
            $lockedProject = Project::query()
                ->whereKey($project->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProject->order_version !== $expectedOrderVersion) {
                throw new StaleTaskOrderException($lockedProject->order_version);
            }

            $lockedTasks = Task::query()
                ->where('project_id', $lockedProject->getKey())
                ->orderBy('priority')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $submittedIds = array_merge(...array_values($normalizedColumns));
            $authoritativeIds = $lockedTasks
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $hasExactTaskSet = count($submittedIds) === count($authoritativeIds)
                && count($submittedIds) === count(array_unique($submittedIds))
                && ! array_diff($submittedIds, $authoritativeIds)
                && ! array_diff($authoritativeIds, $submittedIds);

            if (! $hasExactTaskSet) {
                throw new InvalidArgumentException(
                    'The submitted Kanban columns must contain exactly the tasks in this project.'
                );
            }

            $currentIds = $authoritativeIds;
            $currentPriorities = $lockedTasks
                ->map(fn (Task $task): int => (int) $task->priority)
                ->all();
            $desiredStatuses = [];
            $statusOnly = true;

            foreach ($normalizedColumns as $status => $taskIds) {
                $desiredStatuses += array_fill_keys($taskIds, $status);

                $expectedColumnOrder = array_values(array_filter(
                    $currentIds,
                    static fn (int $taskId): bool => in_array($taskId, $taskIds, true)
                ));

                if ($taskIds !== $expectedColumnOrder) {
                    $statusOnly = false;
                }
            }

            $prioritiesAreContiguous = $currentPriorities === []
                || $currentPriorities === range(1, count($currentPriorities));
            $targetIds = $statusOnly ? $currentIds : $submittedIds;
            $priorityChanged = ! $prioritiesAreContiguous || $targetIds !== $currentIds;
            $statusChanged = $lockedTasks->contains(
                fn (Task $task): bool => $task->status->value !== $desiredStatuses[(int) $task->getKey()]
            );

            if (! $priorityChanged && ! $statusChanged) {
                return [
                    'tasks' => $this->kanbanTaskPayload($lockedTasks),
                    'order_version' => $lockedProject->order_version,
                    'changed' => false,
                ];
            }

            $this->assertOrderVersionCanIncrement($lockedProject);
            $now = now();

            if ($priorityChanged) {
                $priorityOffset = max(
                    (int) ($lockedTasks->max('priority') ?? 0),
                    count($lockedTasks)
                );
                $this->assertPriorityBandCanBeShifted($priorityOffset);

                DB::table('tasks')
                    ->where('project_id', $lockedProject->getKey())
                    ->update([
                        'priority' => DB::raw('priority + '.$priorityOffset),
                        'updated_at' => DB::raw('updated_at'),
                    ]);

                $originalTasks = $lockedTasks->keyBy(fn (Task $task): int => (int) $task->getKey());

                foreach ($targetIds as $index => $taskId) {
                    $task = $originalTasks[$taskId];
                    $newPriority = $index + 1;
                    $taskChanged = (int) $task->priority !== $newPriority
                        || $task->status->value !== $desiredStatuses[$taskId];
                    $values = [
                        'priority' => $newPriority,
                        'status' => $desiredStatuses[$taskId],
                        'updated_at' => $taskChanged ? $now : DB::raw('updated_at'),
                    ];

                    DB::table('tasks')
                        ->where('project_id', $lockedProject->getKey())
                        ->where('id', $taskId)
                        ->update($values);
                }
            } else {
                foreach ($desiredStatuses as $taskId => $status) {
                    $task = $lockedTasks->firstWhere('id', (int) $taskId);

                    if ($task?->status->value === $status) {
                        continue;
                    }

                    DB::table('tasks')
                        ->where('project_id', $lockedProject->getKey())
                        ->where('id', $taskId)
                        ->update([
                            'status' => $status,
                            'updated_at' => $now,
                        ]);
                }
            }

            $this->incrementOrderVersion($lockedProject);
            $lockedProject->order_version++;

            $authoritativeTasks = Task::query()
                ->where('project_id', $lockedProject->getKey())
                ->orderBy('priority')
                ->orderBy('id')
                ->get();

            return [
                'tasks' => $this->kanbanTaskPayload($authoritativeTasks),
                'order_version' => $lockedProject->order_version,
                'changed' => true,
            ];
        }, 3);
    }

    private function normalizeRemainingTasks(Project $project): void
    {
        $remainingTasks = Task::query()
            ->where('project_id', $project->getKey())
            ->orderBy('priority')
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'priority']);

        if ($remainingTasks->isEmpty()) {
            return;
        }

        $maxPriority = (int) $remainingTasks->max('priority');
        $this->assertPriorityBandCanBeShifted($maxPriority);

        DB::table('tasks')
            ->where('project_id', $project->getKey())
            ->update([
                'priority' => DB::raw('priority + '.$maxPriority),
                'updated_at' => DB::raw('updated_at'),
            ]);

        $now = now();

        foreach ($remainingTasks as $index => $remainingTask) {
            $newPriority = $index + 1;
            $values = [
                'priority' => $newPriority,
                'updated_at' => $remainingTask->priority === $newPriority
                    ? DB::raw('updated_at')
                    : $now,
            ];

            DB::table('tasks')
                ->where('project_id', $project->getKey())
                ->where('id', $remainingTask->id)
                ->update($values);
        }
    }

    private function assertOrderVersionCanIncrement(Project $project): void
    {
        if ($project->order_version >= self::MAX_UNSIGNED_INTEGER) {
            throw new RuntimeException('The project order version range is exhausted.');
        }
    }

    private function assertPriorityBandCanBeShifted(int $maxPriority): void
    {
        if ($maxPriority < 1 || $maxPriority > intdiv(self::MAX_UNSIGNED_INTEGER, 2)) {
            throw new RuntimeException('The project task priority range cannot be normalized safely.');
        }
    }

    private function incrementOrderVersion(Project $project): void
    {
        $updated = Project::query()
            ->whereKey($project->getKey())
            ->update(['order_version' => DB::raw('order_version + 1')]);

        if ($updated !== 1) {
            throw new RuntimeException('The project order version could not be updated.');
        }
    }

    private function taskPayload(Collection $tasks): array
    {
        return $tasks->map(static fn (Task $task): array => [
            'id' => (int) $task->getKey(),
            'name' => $task->name,
            'priority' => (int) $task->priority,
            'created_at' => $task->created_at?->toIso8601String(),
            'updated_at' => $task->updated_at?->toIso8601String(),
        ])->values()->all();
    }

    private function kanbanTaskPayload(Collection $tasks): array
    {
        return $tasks->map(static fn (Task $task): array => [
            'id' => (int) $task->getKey(),
            'name' => $task->name,
            'status' => $task->status->value,
            'priority' => (int) $task->priority,
            'created_at' => $task->created_at?->toIso8601String(),
            'updated_at' => $task->updated_at?->toIso8601String(),
        ])->values()->all();
    }

    private function normalizeKanbanColumns(array $columns): array
    {
        $allowedStatuses = array_map(
            static fn (TaskStatus $status): string => $status->value,
            TaskStatus::cases()
        );

        if (
            count($columns) !== count($allowedStatuses)
            || array_diff(array_keys($columns), $allowedStatuses) !== []
            || array_diff($allowedStatuses, array_keys($columns)) !== []
        ) {
            throw new InvalidArgumentException('The Kanban payload must contain exactly four known status columns.');
        }

        $normalizedColumns = [];
        $allTaskIds = [];

        foreach ($allowedStatuses as $status) {
            if (! is_array($columns[$status])) {
                throw new InvalidArgumentException('Each Kanban status column must be an ordered task array.');
            }

            $normalizedColumns[$status] = [];

            foreach ($columns[$status] as $taskId) {
                if (is_int($taskId)) {
                    $normalizedTaskId = $taskId;
                } elseif (is_string($taskId) && ctype_digit($taskId)) {
                    $normalizedTaskId = (int) $taskId;
                } else {
                    throw new InvalidArgumentException('Kanban task identifiers must be positive integers.');
                }

                if ($normalizedTaskId < 1) {
                    throw new InvalidArgumentException('Kanban task identifiers must be positive integers.');
                }

                $normalizedColumns[$status][] = $normalizedTaskId;
                $allTaskIds[] = $normalizedTaskId;
            }
        }

        if (count($allTaskIds) !== count(array_unique($allTaskIds))) {
            throw new InvalidArgumentException('A task may appear only once across the Kanban columns.');
        }

        return $normalizedColumns;
    }
}
