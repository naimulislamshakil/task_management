<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TaskPriorityService
{
    private const MAX_UNSIGNED_INTEGER = 4_294_967_295;

    public function createTask(Project $project, string $name): Task
    {
        return DB::transaction(function () use ($project, $name): Task {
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
            $task->save();

            $this->incrementOrderVersion($lockedProject);

            return $task;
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
}
