<?php

namespace Tests\Feature\Database;

use App\Models\Project;
use App\Models\Task;
use Tests\Support\MySqlDatabaseTestCase;

class TaskModelTest extends MySqlDatabaseTestCase
{
    public function test_task_can_be_persisted_with_project_relationship_and_integer_casts(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => 'Verify schema',
            'priority' => 1,
        ]);

        $fresh = $task->fresh();

        $this->assertNotNull($fresh);
        $this->assertSame('Verify schema', $fresh->name);
        $this->assertSame($project->id, $fresh->project_id);
        $this->assertIsInt($fresh->project_id);
        $this->assertSame(1, $fresh->priority);
        $this->assertIsInt($fresh->priority);
        $this->assertNotNull($fresh->created_at);
        $this->assertNotNull($fresh->updated_at);
        $this->assertTrue($fresh->project->is($project));
    }

    public function test_duplicate_task_names_are_allowed_within_a_project(): void
    {
        $project = Project::factory()->create();

        Task::factory()
            ->for($project)
            ->count(2)
            ->sequence(
                ['name' => 'Repeated Task', 'priority' => 1],
                ['name' => 'Repeated Task', 'priority' => 2],
            )
            ->create();

        $this->assertSame(
            2,
            Task::query()->where('project_id', $project->id)->where('name', 'Repeated Task')->count()
        );
    }

    public function test_identical_priorities_are_allowed_across_different_projects(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();

        $taskA = Task::factory()->for($projectA)->create(['priority' => 1]);
        $taskB = Task::factory()->for($projectB)->create(['priority' => 1]);

        $this->assertSame(1, $taskA->fresh()->priority);
        $this->assertSame(1, $taskB->fresh()->priority);
        $this->assertNotSame($taskA->project_id, $taskB->project_id);
    }

    public function test_mass_assignment_cannot_override_protected_task_attributes(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $originalCreated = now()->subDays(5)->startOfSecond();
        $originalUpdated = now()->subDays(2)->startOfSecond();

        $task = new Task([
            'id' => 888888,
            'project_id' => $projectB->id,
            'name' => 'Protected Task',
            'priority' => 99,
            'created_at' => $originalCreated,
            'updated_at' => $originalUpdated,
        ]);
        $task->project_id = $projectA->id;
        $task->priority = 1;
        $task->save();

        $task->fill([
            'id' => 777777,
            'project_id' => $projectB->id,
            'priority' => 50,
            'created_at' => $originalCreated,
            'updated_at' => $originalUpdated,
        ]);
        $task->save();

        $fresh = $task->fresh();

        $this->assertNotSame(888888, $fresh->id);
        $this->assertNotSame(777777, $fresh->id);
        $this->assertSame($projectA->id, $fresh->project_id);
        $this->assertSame(1, $fresh->priority);
        $this->assertFalse($fresh->created_at->equalTo($originalCreated));
        $this->assertFalse($fresh->updated_at->equalTo($originalUpdated));
    }
}
