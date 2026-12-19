<?php

namespace Tests\Feature\Database;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\QueryException;
use Tests\Support\MySqlDatabaseTestCase;

class ProjectModelTest extends MySqlDatabaseTestCase
{
    public function test_project_can_be_persisted_with_timestamps_and_default_order_version(): void
    {
        $project = Project::factory()->create(['name' => 'Alpha Project']);
        $fresh = $project->fresh();

        $this->assertNotNull($fresh);
        $this->assertSame('Alpha Project', $fresh->name);
        $this->assertNotNull($fresh->created_at);
        $this->assertNotNull($fresh->updated_at);
        $this->assertSame(0, $fresh->order_version);
        $this->assertIsInt($fresh->order_version);
    }

    public function test_project_has_many_tasks(): void
    {
        $project = Project::factory()->create();

        Task::factory()
            ->for($project)
            ->count(2)
            ->sequence(
                ['name' => 'First task', 'priority' => 1],
                ['name' => 'Second task', 'priority' => 2],
            )
            ->create();

        $this->assertCount(2, $project->tasks);
        $this->assertTrue($project->tasks->every(fn (Task $task) => $task->project_id === $project->id));
    }

    public function test_duplicate_project_name_is_rejected_by_mysql(): void
    {
        Project::factory()->create(['name' => 'Website Redesign']);

        try {
            Project::factory()->create(['name' => 'Website Redesign']);
            $this->fail('Expected duplicate project name to fail with MySQL 1062.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1062, $exception->errorInfo[1] ?? null);
        }
    }

    public function test_case_equivalent_project_name_is_rejected(): void
    {
        Project::factory()->create(['name' => 'Website Redesign']);

        try {
            Project::factory()->create(['name' => 'website redesign']);
            $this->fail('Expected case-equivalent project name to fail with MySQL 1062.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1062, $exception->errorInfo[1] ?? null);
        }
    }

    public function test_accent_equivalent_project_name_is_rejected_under_utf8mb4_unicode_ci(): void
    {
        Project::factory()->create(['name' => 'Cafe Launch']);

        try {
            Project::factory()->create(['name' => 'Café Launch']);
            $this->fail('Expected accent-equivalent project name to fail with MySQL 1062.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1062, $exception->errorInfo[1] ?? null);
        }
    }

    public function test_project_can_retain_its_existing_name_on_update(): void
    {
        $project = Project::factory()->create(['name' => 'Operations']);
        $project->fill(['name' => 'Operations']);
        $saved = $project->save();

        $this->assertTrue($saved);
        $this->assertSame('Operations', $project->fresh()->name);
    }

    public function test_mass_assignment_cannot_override_protected_project_attributes(): void
    {
        $originalCreated = now()->subDays(5)->startOfSecond();
        $originalUpdated = now()->subDays(2)->startOfSecond();

        $project = new Project([
            'id' => 999999,
            'name' => 'Guarded Project',
            'order_version' => 42,
            'created_at' => $originalCreated,
            'updated_at' => $originalUpdated,
        ]);
        $project->save();

        $fresh = $project->fresh();

        $this->assertNotSame(999999, $fresh->id);
        $this->assertSame(0, $fresh->order_version);
        $this->assertFalse($fresh->created_at->equalTo($originalCreated));
        $this->assertFalse($fresh->updated_at->equalTo($originalUpdated));
    }
}
