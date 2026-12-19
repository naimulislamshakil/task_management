<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Services\TaskPriorityService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\MySqlDatabaseTestCase;

class TaskReorderingTest extends MySqlDatabaseTestCase
{
    public function test_effective_reorder_returns_authoritative_tasks_and_increments_version_once(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second', 'Third']);
        DB::table('projects')->where('id', $project->id)->update(['order_version' => 4]);

        $response = $this->patchJson(route('projects.tasks.reorder', $project), [
            'task_ids' => [$tasks[2]->id, $tasks[0]->id, $tasks[1]->id],
            'order_version' => 4,
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'tasks' => [['id', 'name', 'priority', 'created_at', 'updated_at']],
                'order_version',
                'changed',
            ])
            ->assertJsonPath('order_version', 5)
            ->assertJsonPath('changed', true);
        $this->assertSame([$tasks[2]->id, $tasks[0]->id, $tasks[1]->id], collect($response->json('tasks'))->pluck('id')->all());
        $this->assertSame([1, 2, 3], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('priority')->all());
        $this->assertSame(5, $project->fresh()->order_version);
    }

    public function test_no_op_reorder_performs_no_writes_and_preserves_version_and_timestamps(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second', 'Third']);
        $timestamps = [
            1 => now()->subDays(3)->startOfSecond(),
            2 => now()->subDays(2)->startOfSecond(),
            3 => now()->subDay()->startOfSecond(),
        ];

        foreach ($tasks as $task) {
            DB::table('tasks')->where('id', $task->id)->update([
                'created_at' => $timestamps[$task->priority],
                'updated_at' => $timestamps[$task->priority],
            ]);
        }

        $response = $this->patchJson(route('projects.tasks.reorder', $project), [
            'task_ids' => [$tasks[0]->id, $tasks[1]->id, $tasks[2]->id],
            'order_version' => 0,
        ]);

        $response->assertOk()
            ->assertJsonPath('changed', false)
            ->assertJsonPath('order_version', 0);
        $this->assertTrue($tasks[0]->fresh()->updated_at->equalTo($timestamps[1]));
        $this->assertTrue($tasks[1]->fresh()->updated_at->equalTo($timestamps[2]));
        $this->assertTrue($tasks[2]->fresh()->updated_at->equalTo($timestamps[3]));
    }

    public function test_stale_order_version_returns_conflict_without_mutation(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second', 'Third']);
        DB::table('projects')->where('id', $project->id)->update(['order_version' => 7]);

        $response = $this->patchJson(route('projects.tasks.reorder', $project), [
            'task_ids' => [$tasks[2]->id, $tasks[0]->id, $tasks[1]->id],
            'order_version' => 6,
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('order_version', 7)
            ->assertJsonPath('message', 'The task order is stale. Reload the project before reordering.');
        $this->assertSame([$tasks[0]->id, $tasks[1]->id, $tasks[2]->id], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('id')->all());
        $this->assertSame(7, $project->fresh()->order_version);
    }

    public function test_duplicate_task_ids_are_rejected_by_request_validation(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second']);

        $response = $this->patchJson(route('projects.tasks.reorder', $project), [
            'task_ids' => [$tasks[0]->id, $tasks[0]->id],
            'order_version' => 0,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['task_ids.1']);
    }

    public function test_missing_task_ids_are_rejected_without_mutation(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second', 'Third']);

        $response = $this->patchJson(route('projects.tasks.reorder', $project), [
            'task_ids' => [$tasks[0]->id, $tasks[2]->id],
            'order_version' => 0,
        ]);

        $response->assertStatus(422)->assertJsonPath('message', 'The submitted task order must contain exactly the tasks in this project.');
        $this->assertSame([1, 2, 3], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('priority')->all());
    }

    public function test_unknown_task_ids_are_rejected_without_mutation(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second']);

        $response = $this->patchJson(route('projects.tasks.reorder', $project), [
            'task_ids' => [$tasks[0]->id, 999999999],
            'order_version' => 0,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('task_ids');
        $this->assertSame([1, 2], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('priority')->all());
    }

    public function test_cross_project_task_ids_are_rejected_without_cross_project_mutation(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $tasksA = $this->createSequentialTasks($projectA, ['A one', 'A two']);
        $taskB = $this->createSequentialTasks($projectB, ['B one'])[0];

        $response = $this->patchJson(route('projects.tasks.reorder', $projectA), [
            'task_ids' => [$tasksA[0]->id, $taskB->id],
            'order_version' => 0,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('task_ids');
        $this->assertSame([1, 2], Task::query()->where('project_id', $projectA->id)->orderBy('priority')->pluck('priority')->all());
        $this->assertSame(1, $taskB->fresh()->priority);
        $this->assertSame(0, $projectA->fresh()->order_version);
        $this->assertSame(0, $projectB->fresh()->order_version);
    }

    public function test_invalid_order_version_is_rejected_by_request_validation(): void
    {
        $project = Project::factory()->create();
        $task = $this->createSequentialTasks($project, ['First'])[0];

        $response = $this->patchJson(route('projects.tasks.reorder', $project), [
            'task_ids' => [$task->id],
            'order_version' => -1,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('order_version');
    }

    public function test_changed_tasks_get_new_timestamps_but_unchanged_final_positions_do_not(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second', 'Third']);
        $timestamps = [
            1 => now()->subDays(3)->startOfSecond(),
            2 => now()->subDays(2)->startOfSecond(),
            3 => now()->subDay()->startOfSecond(),
        ];

        foreach ($tasks as $task) {
            DB::table('tasks')->where('id', $task->id)->update(['updated_at' => $timestamps[$task->priority]]);
        }

        $this->patchJson(route('projects.tasks.reorder', $project), [
            'task_ids' => [$tasks[2]->id, $tasks[1]->id, $tasks[0]->id],
            'order_version' => 0,
        ])->assertOk();

        $this->assertTrue($tasks[1]->fresh()->updated_at->equalTo($timestamps[2]));
        $this->assertTrue($tasks[0]->fresh()->updated_at->greaterThan($timestamps[1]));
        $this->assertTrue($tasks[2]->fresh()->updated_at->greaterThan($timestamps[3]));
    }

    public function test_reorder_keeps_other_projects_and_existing_mutations_isolated(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $tasksA = $this->createSequentialTasks($projectA, ['A one', 'A two', 'A three']);
        $this->createSequentialTasks($projectB, ['B one', 'B two']);

        $this->patchJson(route('projects.tasks.reorder', $projectA), [
            'task_ids' => [$tasksA[2]->id, $tasksA[0]->id, $tasksA[1]->id],
            'order_version' => 0,
        ])->assertOk();

        $this->post(route('tasks.store'), ['project_id' => $projectA->id, 'name' => 'A four'])->assertRedirect();
        $this->assertSame([1, 2, 3, 4], Task::query()->where('project_id', $projectA->id)->orderBy('priority')->pluck('priority')->all());
        $this->assertSame(['B one', 'B two'], Task::query()->where('project_id', $projectB->id)->orderBy('priority')->pluck('name')->all());
        $this->assertSame([1, 2], Task::query()->where('project_id', $projectB->id)->orderBy('priority')->pluck('priority')->all());
        $this->assertSame(2, $projectA->fresh()->order_version);
        $this->assertSame(0, $projectB->fresh()->order_version);
    }

    public function test_priority_overflow_is_rejected_before_reorder_mutation(): void
    {
        $project = Project::factory()->create();
        $first = Task::factory()->for($project)->create(['name' => 'First', 'priority' => 1]);
        $second = Task::factory()->for($project)->create(['name' => 'Second', 'priority' => 2_147_483_648]);

        try {
            app(TaskPriorityService::class)->reorderTasks($project, [$second->id, $first->id], 0);
            $this->fail('Expected unsafe priority reordering to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('cannot be normalized safely', $exception->getMessage());
        }

        $this->assertSame([1, 2_147_483_648], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('priority')->all());
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_reorder_failure_rolls_back_temporary_priority_shift_and_version(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second', 'Third']);
        $injected = false;

        DB::listen(function (QueryExecuted $query) use (&$injected): void {
            $sql = strtolower($query->sql);

            if (! $injected && str_contains($sql, 'update') && str_contains($sql, 'tasks') && str_contains($sql, 'priority +')) {
                $injected = true;
                throw new \RuntimeException('Injected reorder failure.');
            }
        });

        try {
            app(TaskPriorityService::class)->reorderTasks($project, [$tasks[2]->id, $tasks[0]->id, $tasks[1]->id], 0);
            $this->fail('Expected injected reorder failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Injected reorder failure.', $exception->getMessage());
        }

        $this->assertSame([1, 2, 3], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('priority')->all());
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_route_binding_middleware_and_workspace_reorder_semantics_are_present(): void
    {
        $route = Route::getRoutes()->getByName('projects.tasks.reorder');
        $this->assertContains('web', $route->gatherMiddleware());

        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second']);
        $response = $this->get(route('workspace', ['project' => $project, 'view' => 'list']));

        $response->assertOk()
            ->assertSee('data-task-list', false)
            ->assertSee('data-reorder-url="'.route('projects.tasks.reorder', $project).'"', false)
            ->assertSee('data-order-version="0"', false)
            ->assertSee('class="js-drag-handle', false)
            ->assertSee('data-move-task="up"', false)
            ->assertSee('data-move-task="down"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('name="_token"', false);
        $this->patchJson('/projects/999999999/tasks/reorder', [
            'task_ids' => [$tasks[0]->id, $tasks[1]->id],
            'order_version' => 0,
        ])->assertNotFound();
        $this->assertCount(2, $tasks);
    }

    private function createSequentialTasks(Project $project, array $names): array
    {
        $tasks = [];

        foreach ($names as $index => $name) {
            $tasks[] = Task::factory()->for($project)->create([
                'name' => $name,
                'priority' => $index + 1,
            ]);
        }

        return $tasks;
    }
}
