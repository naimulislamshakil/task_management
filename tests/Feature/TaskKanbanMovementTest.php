<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Exceptions\StaleTaskOrderException;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskPriorityService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\MySqlDatabaseTestCase;

class TaskKanbanMovementTest extends MySqlDatabaseTestCase
{
    public function test_status_only_movement_preserves_global_priority_slots(): void
    {
        $project = Project::factory()->create();
        [$first, $second, $third] = $this->createTasks($project, [
            ['First', 1, TaskStatus::INCOMPLETE],
            ['Second', 2, TaskStatus::ASSIGNED],
            ['Third', 3, TaskStatus::PAUSED],
        ]);
        $timestamps = [
            $first->id => now()->subDays(3)->startOfSecond(),
            $second->id => now()->subDays(2)->startOfSecond(),
            $third->id => now()->subDay()->startOfSecond(),
        ];

        foreach ($timestamps as $taskId => $updatedAt) {
            DB::table('tasks')->where('id', $taskId)->update(['updated_at' => $updatedAt]);
        }

        $result = $this->move($project, [
            'incomplete' => [$first->id],
            'assigned' => [$second->id, $third->id],
            'paused' => [],
            'completed' => [],
        ]);

        $this->assertTrue($result['changed']);
        $this->assertSame(1, $result['order_version']);
        $this->assertSame([$first->id, $second->id, $third->id], array_column($result['tasks'], 'id'));
        $this->assertSame(['incomplete', 'assigned', 'assigned'], array_column($result['tasks'], 'status'));
        $this->assertSame([1, 2, 3], array_column($result['tasks'], 'priority'));
        $this->assertTrue($first->fresh()->updated_at->equalTo($timestamps[$first->id]));
        $this->assertTrue($second->fresh()->updated_at->equalTo($timestamps[$second->id]));
        $this->assertTrue($third->fresh()->updated_at->greaterThan($timestamps[$third->id]));
    }

    public function test_effective_column_reordering_uses_deterministic_global_sequence(): void
    {
        $project = Project::factory()->create();
        [$first, $second, $third] = $this->createTasks($project, [
            ['First', 1, TaskStatus::INCOMPLETE],
            ['Second', 2, TaskStatus::INCOMPLETE],
            ['Third', 3, TaskStatus::ASSIGNED],
        ]);

        $result = $this->move($project, [
            'incomplete' => [$second->id],
            'assigned' => [$third->id, $first->id],
            'paused' => [],
            'completed' => [],
        ]);

        $this->assertTrue($result['changed']);
        $this->assertSame([$second->id, $third->id, $first->id], array_column($result['tasks'], 'id'));
        $this->assertSame([1, 2, 3], array_column($result['tasks'], 'priority'));
        $this->assertSame(['incomplete', 'assigned', 'assigned'], array_column($result['tasks'], 'status'));
        $this->assertSame(1, $project->fresh()->order_version);
    }

    public function test_empty_column_movement_and_no_op_preserve_expected_state(): void
    {
        $project = Project::factory()->create();
        [$task] = $this->createTasks($project, [
            ['First', 1, TaskStatus::INCOMPLETE],
        ]);
        $oldUpdatedAt = now()->subDay()->startOfSecond();
        DB::table('tasks')->where('id', $task->id)->update(['updated_at' => $oldUpdatedAt]);

        $emptyColumnBoard = $this->move($project, [
            'incomplete' => [],
            'assigned' => [],
            'paused' => [],
            'completed' => [$task->id],
        ]);

        $this->assertTrue($emptyColumnBoard['changed']);
        $this->assertSame(1, $emptyColumnBoard['order_version']);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'priority' => 1]);
        $afterMoveUpdatedAt = $task->fresh()->updated_at;

        $noOp = $this->move($project, [
            'incomplete' => [],
            'assigned' => [],
            'paused' => [],
            'completed' => [$task->id],
        ], 1);

        $this->assertFalse($noOp['changed']);
        $this->assertSame(1, $project->fresh()->order_version);
        $this->assertTrue($task->fresh()->updated_at->equalTo($afterMoveUpdatedAt));
    }

    public function test_stale_version_and_invalid_task_sets_do_not_mutate(): void
    {
        $project = Project::factory()->create();
        [$first, $second] = $this->createTasks($project, [
            ['First', 1, TaskStatus::INCOMPLETE],
            ['Second', 2, TaskStatus::ASSIGNED],
        ]);
        DB::table('projects')->where('id', $project->id)->update(['order_version' => 4]);

        try {
            $this->move($project, [
                'incomplete' => [$second->id],
                'assigned' => [$first->id],
                'paused' => [],
                'completed' => [],
            ], 3);
            $this->fail('Expected a stale Kanban order exception.');
        } catch (StaleTaskOrderException $exception) {
            $this->assertSame(4, $exception->currentOrderVersion);
        }

        $this->assertSame([$first->id, $second->id], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('id')->all());

        $this->expectException(\InvalidArgumentException::class);
        $this->move($project, [
            'incomplete' => [$first->id],
            'assigned' => [],
            'paused' => [],
            'completed' => [],
        ], 4);
    }

    public function test_foreign_task_ids_are_rejected_and_other_project_is_unchanged(): void
    {
        $project = Project::factory()->create();
        $otherProject = Project::factory()->create();
        [$task] = $this->createTasks($project, [
            ['Project task', 1, TaskStatus::INCOMPLETE],
        ]);
        [$foreignTask] = $this->createTasks($otherProject, [
            ['Foreign task', 1, TaskStatus::ASSIGNED],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        try {
            $this->move($project, [
                'incomplete' => [$task->id],
                'assigned' => [$foreignTask->id],
                'paused' => [],
                'completed' => [],
            ]);
        } finally {
            $this->assertSame(0, $project->fresh()->order_version);
            $this->assertSame(TaskStatus::ASSIGNED, $foreignTask->fresh()->status);
            $this->assertSame(1, $foreignTask->fresh()->priority);
        }
    }

    public function test_priority_shift_failure_rolls_back_status_priorities_and_version(): void
    {
        $project = Project::factory()->create();
        [$first, $second, $third] = $this->createTasks($project, [
            ['First', 1, TaskStatus::INCOMPLETE],
            ['Second', 2, TaskStatus::INCOMPLETE],
            ['Third', 3, TaskStatus::ASSIGNED],
        ]);
        $injected = false;

        DB::listen(function (QueryExecuted $query) use (&$injected): void {
            $sql = strtolower($query->sql);

            if (! $injected && str_contains($sql, 'update') && str_contains($sql, 'tasks') && str_contains($sql, 'priority +')) {
                $injected = true;
                throw new \RuntimeException('Injected Kanban movement failure.');
            }
        });

        $this->expectException(\RuntimeException::class);
        try {
            $this->move($project, [
                'incomplete' => [$second->id],
                'assigned' => [$third->id, $first->id],
                'paused' => [],
                'completed' => [],
            ]);
        } finally {
            $this->assertSame([1, 2, 3], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('priority')->all());
            $this->assertSame(TaskStatus::INCOMPLETE, $first->fresh()->status);
            $this->assertSame(TaskStatus::INCOMPLETE, $second->fresh()->status);
            $this->assertSame(TaskStatus::ASSIGNED, $third->fresh()->status);
            $this->assertSame(0, $project->fresh()->order_version);
        }
    }

    private function move(Project $project, array $columns, int $version = 0): array
    {
        return app(TaskPriorityService::class)->moveKanbanTasks($project, $columns, $version);
    }

    private function createTasks(Project $project, array $definitions): array
    {
        return array_map(
            fn (array $definition): Task => Task::factory()->for($project)->create([
                'name' => $definition[0],
                'priority' => $definition[1],
                'status' => $definition[2],
            ]),
            $definitions
        );
    }
}
