<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\MySqlDatabaseTestCase;

class TaskStatusTest extends MySqlDatabaseTestCase
{
    public function test_task_creation_persists_each_status(): void
    {
        $project = Project::factory()->create();

        foreach (TaskStatus::cases() as $status) {
            $response = $this->post(route('tasks.store'), [
                'project_id' => $project->id,
                'name' => 'Task '.$status->value,
                'status' => $status->value,
            ]);

            $response->assertRedirect(route('workspace', ['project' => $project]));
        }

        $this->assertSame(
            TaskStatus::cases(),
            Task::query()->where('project_id', $project->id)->orderBy('priority')->get()->pluck('status')->all()
        );
        $this->assertSame([1, 2, 3, 4], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('priority')->all());
        $this->assertSame(4, $project->fresh()->order_version);
    }

    public function test_omitted_creation_status_defaults_to_incomplete(): void
    {
        $project = Project::factory()->create();

        $this->post(route('tasks.store'), [
            'project_id' => $project->id,
            'name' => 'Default status task',
        ])->assertRedirect();

        $this->assertSame(TaskStatus::INCOMPLETE, Task::query()->firstOrFail()->status);
    }

    public function test_invalid_empty_and_null_creation_statuses_are_rejected(): void
    {
        $project = Project::factory()->create();

        foreach (['unknown', '', null] as $status) {
            $this->post(route('tasks.store'), [
                'project_id' => $project->id,
                'name' => 'Rejected status task',
                'status' => $status,
            ])->assertSessionHasErrors('status');
        }

        $this->assertDatabaseCount('tasks', 0);
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_status_update_persists_and_preserves_project_and_priority(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => 'Status task',
            'priority' => 3,
            'status' => TaskStatus::ASSIGNED,
        ]);

        $this->put(route('tasks.update', $task), [
            'name' => 'Renamed status task',
            'status' => TaskStatus::COMPLETED->value,
        ])->assertRedirect(route('workspace', ['project' => $project]));

        $updated = $task->fresh();
        $this->assertSame(TaskStatus::COMPLETED, $updated->status);
        $this->assertSame('Renamed status task', $updated->name);
        $this->assertSame($project->id, $updated->project_id);
        $this->assertSame(3, $updated->priority);
        $this->assertSame(1, $project->fresh()->order_version);
    }

    public function test_omitted_and_no_op_status_updates_preserve_status_and_version(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => 'Assigned task',
            'priority' => 2,
            'status' => TaskStatus::ASSIGNED,
        ]);

        $this->put(route('tasks.update', $task), [
            'name' => 'Renamed assigned task',
        ])->assertRedirect();

        $this->assertSame(TaskStatus::ASSIGNED, $task->fresh()->status);
        $this->assertSame(0, $project->fresh()->order_version);

        $this->put(route('tasks.update', $task), [
            'name' => 'Renamed assigned task',
            'status' => TaskStatus::ASSIGNED->value,
        ])->assertRedirect();

        $this->assertSame(TaskStatus::ASSIGNED, $task->fresh()->status);
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_invalid_empty_and_null_update_statuses_are_rejected(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create(['status' => TaskStatus::PAUSED]);

        foreach (['unknown', '', null] as $status) {
            $this->put(route('tasks.update', $task), [
                'name' => 'Still paused',
                'status' => $status,
            ])->assertSessionHasErrors('status');
        }

        $this->assertSame(TaskStatus::PAUSED, $task->fresh()->status);
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_migrated_task_rows_retain_existing_data_and_database_default(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => 'Existing task data',
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);
        $before = DB::table('tasks')->where('id', $task->id)->first([
            'project_id',
            'name',
            'priority',
            'created_at',
            'updated_at',
        ]);

        $this->assertTrue(Schema::hasColumn('tasks', 'status'));
        $after = DB::table('tasks')->where('id', $task->id)->first([
            'project_id',
            'name',
            'priority',
            'created_at',
            'updated_at',
        ]);
        $this->assertEquals($before, $after);

        DB::table('tasks')->insert([
            'project_id' => $project->id,
            'name' => 'Database default task',
            'priority' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(
            TaskStatus::INCOMPLETE->value,
            DB::table('tasks')->where('name', 'Database default task')->value('status')
        );
    }

    public function test_status_survives_existing_reorder_behavior(): void
    {
        $project = Project::factory()->create();
        $first = Task::factory()->for($project)->create([
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);
        $second = Task::factory()->for($project)->create([
            'priority' => 2,
            'status' => TaskStatus::PAUSED,
        ]);

        $this->patchJson(route('projects.tasks.reorder', $project), [
            'task_ids' => [$second->id, $first->id],
            'order_version' => 0,
        ])->assertOk();

        $this->assertSame(TaskStatus::ASSIGNED, $first->fresh()->status);
        $this->assertSame(TaskStatus::PAUSED, $second->fresh()->status);
        $this->assertSame(2, $first->fresh()->priority);
        $this->assertSame(1, $second->fresh()->priority);
        $this->assertSame(1, $project->fresh()->order_version);
    }
}
