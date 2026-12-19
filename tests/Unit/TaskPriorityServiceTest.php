<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Models\Task;
use App\Services\TaskPriorityService;
use Illuminate\Support\Facades\DB;
use Tests\Support\MySqlDatabaseTestCase;

class TaskPriorityServiceTest extends MySqlDatabaseTestCase
{
    public function test_create_task_assigns_next_priority_and_advances_project_version_once(): void
    {
        $project = Project::factory()->create();
        $service = app(TaskPriorityService::class);

        $first = $service->createTask($project, 'First task');
        $second = $service->createTask($project, 'Second task');

        $this->assertSame(1, $first->fresh()->priority);
        $this->assertSame(2, $second->fresh()->priority);
        $this->assertSame(2, $project->fresh()->order_version);
    }

    public function test_create_task_does_not_accept_priority_or_project_as_service_attributes(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();

        $task = app(TaskPriorityService::class)->createTask($projectA, 'Trusted task');

        $this->assertSame($projectA->id, $task->fresh()->project_id);
        $this->assertSame(1, $task->fresh()->priority);
        $this->assertDatabaseMissing('tasks', ['project_id' => $projectB->id, 'name' => 'Trusted task']);
    }

    public function test_delete_task_normalizes_and_preserves_unaffected_task_timestamp(): void
    {
        $project = Project::factory()->create();
        $first = Task::factory()->for($project)->create(['name' => 'First', 'priority' => 1]);
        $second = Task::factory()->for($project)->create(['name' => 'Second', 'priority' => 2]);
        $third = Task::factory()->for($project)->create(['name' => 'Third', 'priority' => 3]);

        $oldFirstUpdatedAt = now()->subDays(3)->startOfSecond();
        $oldThirdUpdatedAt = now()->subDays(2)->startOfSecond();
        DB::table('tasks')->where('id', $first->id)->update(['updated_at' => $oldFirstUpdatedAt]);
        DB::table('tasks')->where('id', $third->id)->update(['updated_at' => $oldThirdUpdatedAt]);

        app(TaskPriorityService::class)->deleteTask($second);

        $this->assertDatabaseMissing('tasks', ['id' => $second->id]);
        $this->assertSame(1, $first->fresh()->priority);
        $this->assertSame(2, $third->fresh()->priority);
        $this->assertTrue($first->fresh()->updated_at->equalTo($oldFirstUpdatedAt));
        $this->assertTrue($third->fresh()->updated_at->greaterThan($oldThirdUpdatedAt));
        $this->assertSame(1, $project->fresh()->order_version);
    }

    public function test_failed_service_mutation_leaves_project_and_tasks_unchanged(): void
    {
        $project = Project::factory()->create();
        DB::table('projects')->where('id', $project->id)->update(['order_version' => 4_294_967_295]);
        $task = Task::factory()->for($project)->create(['priority' => 1]);

        try {
            app(TaskPriorityService::class)->deleteTask($task);
            $this->fail('Expected order version exhaustion to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('order version range is exhausted', $exception->getMessage());
        }

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'priority' => 1]);
        $this->assertSame(4_294_967_295, $project->fresh()->order_version);
    }
}
