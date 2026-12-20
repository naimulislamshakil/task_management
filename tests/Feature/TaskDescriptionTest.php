<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\MySqlDatabaseTestCase;

class TaskDescriptionTest extends MySqlDatabaseTestCase
{
    public function test_task_creation_accepts_an_optional_description_and_defaults_to_null(): void
    {
        $project = Project::factory()->create();

        $this->post(route('tasks.store'), [
            'project_id' => $project->id,
            'name' => 'Described task',
            'description' => "Line one\nLine two",
        ])->assertRedirect(route('workspace', ['project' => $project]));

        $this->post(route('tasks.store'), [
            'project_id' => $project->id,
            'name' => 'Undescribed task',
        ])->assertRedirect(route('workspace', ['project' => $project]));

        $this->assertSame(
            "Line one\nLine two",
            Task::query()->where('name', 'Described task')->value('description')
        );
        $this->assertNull(Task::query()->where('name', 'Undescribed task')->value('description'));
    }

    public function test_description_validation_accepts_empty_values_and_rejects_overlong_values(): void
    {
        $project = Project::factory()->create();

        $this->post(route('tasks.store'), [
            'project_id' => $project->id,
            'name' => 'Empty description',
            'description' => '',
        ])->assertRedirect();

        $this->post(route('tasks.store'), [
            'project_id' => $project->id,
            'name' => 'Overlong description',
            'description' => str_repeat('a', 5001),
        ])->assertSessionHasErrors('description');

        $this->assertNull(Task::query()->where('name', 'Empty description')->value('description'));
        $this->assertDatabaseMissing('tasks', ['name' => 'Overlong description']);
    }

    public function test_description_updates_preserve_omitted_values_and_do_not_change_order_version(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => 'Original task',
            'description' => 'Original description',
            'priority' => 1,
        ]);

        $this->put(route('tasks.update', $task), [
            'name' => 'Renamed task',
        ])->assertRedirect(route('workspace', ['project' => $project]));

        $this->assertSame('Original description', $task->fresh()->description);
        $this->assertSame(0, $project->fresh()->order_version);

        $this->put(route('tasks.update', $task), [
            'name' => 'Renamed task',
            'description' => 'Updated description',
        ])->assertRedirect(route('workspace', ['project' => $project]));

        $this->assertSame('Updated description', $task->fresh()->description);
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_explicit_description_clearing_is_persisted_without_changing_order_version(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'description' => 'Remove this description',
        ]);

        $this->put(route('tasks.update', $task), [
            'name' => $task->name,
            'description' => '',
        ])->assertRedirect();

        $this->assertNull($task->fresh()->description);
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_description_validation_preserves_existing_data_on_failure(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'description' => 'Keep this description',
        ]);

        $this->put(route('tasks.update', $task), [
            'name' => 'Still original',
            'description' => str_repeat('x', 5001),
        ])->assertSessionHasErrors('description');

        $this->assertSame('Keep this description', $task->fresh()->description);
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_migration_keeps_existing_task_columns_and_adds_a_nullable_description(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => 'Existing task',
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);

        $before = DB::table('tasks')->where('id', $task->id)->first([
            'id',
            'project_id',
            'name',
            'priority',
            'status',
            'created_at',
            'updated_at',
        ]);

        $this->assertTrue(Schema::hasColumn('tasks', 'description'));
        $after = DB::table('tasks')->where('id', $task->id)->first([
            'id',
            'project_id',
            'name',
            'priority',
            'status',
            'created_at',
            'updated_at',
        ]);

        $this->assertEquals($before, $after);
        $this->assertNull(DB::table('tasks')->where('id', $task->id)->value('description'));
    }
}
