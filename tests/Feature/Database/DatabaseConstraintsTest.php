<?php

namespace Tests\Feature\Database;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\MySqlDatabaseTestCase;

class DatabaseConstraintsTest extends MySqlDatabaseTestCase
{
    public function test_task_cannot_reference_nonexistent_project(): void
    {
        try {
            DB::table('tasks')->insert([
                'project_id' => 999999999,
                'name' => 'Orphan task',
                'priority' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected foreign key violation (MySQL 1452).');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1452, $exception->errorInfo[1] ?? null);
        }
    }

    public function test_task_rejects_null_project_id(): void
    {
        try {
            DB::table('tasks')->insert([
                'project_id' => null,
                'name' => 'Null project task',
                'priority' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected NOT NULL violation (MySQL 1048).');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1048, $exception->errorInfo[1] ?? null);
        }
    }

    public function test_duplicate_priority_within_same_project_is_rejected(): void
    {
        $project = Project::factory()->create();
        Task::factory()->for($project)->create(['priority' => 1]);

        try {
            Task::factory()->for($project)->create(['priority' => 1]);
            $this->fail('Expected composite unique violation (MySQL 1062).');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1062, $exception->errorInfo[1] ?? null);
        }
    }

    public function test_project_with_tasks_cannot_be_deleted(): void
    {
        $project = Project::factory()->create();
        Task::factory()->for($project)->create(['priority' => 1]);

        try {
            DB::table('projects')->where('id', $project->id)->delete();
            $this->fail('Expected ON DELETE RESTRICT violation (MySQL 1451).');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1451, $exception->errorInfo[1] ?? null);
        }

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_empty_project_can_be_deleted(): void
    {
        $project = Project::factory()->create();
        $project->delete();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_required_columns_reject_null_values(): void
    {
        $project = Project::factory()->create();

        try {
            DB::table('projects')->insert([
                'name' => null,
                'order_version' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected NOT NULL violation on projects.name (MySQL 1048).');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1048, $exception->errorInfo[1] ?? null);
        }

        try {
            DB::table('tasks')->insert([
                'project_id' => $project->id,
                'name' => null,
                'priority' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected NOT NULL violation on tasks.name (MySQL 1048).');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1048, $exception->errorInfo[1] ?? null);
        }

        try {
            DB::table('tasks')->insert([
                'project_id' => $project->id,
                'name' => 'Missing priority',
                'priority' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected NOT NULL violation on tasks.priority (MySQL 1048).');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
            $this->assertSame(1048, $exception->errorInfo[1] ?? null);
        }
    }

    public function test_unsigned_columns_reject_negative_values_under_strict_mode(): void
    {
        $project = Project::factory()->create();

        try {
            DB::table('projects')->insert([
                'name' => 'Negative version project',
                'order_version' => -1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected out-of-range violation on projects.order_version (MySQL 1264).');
        } catch (QueryException $exception) {
            $this->assertSame('22003', $exception->getCode());
            $this->assertSame(1264, $exception->errorInfo[1] ?? null);
        }

        try {
            DB::table('tasks')->insert([
                'project_id' => $project->id,
                'name' => 'Negative priority task',
                'priority' => -1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected out-of-range violation on tasks.priority (MySQL 1264).');
        } catch (QueryException $exception) {
            $this->assertSame('22003', $exception->getCode());
            $this->assertSame(1264, $exception->errorInfo[1] ?? null);
        }
    }

    public function test_transaction_rollback_reverts_inserted_records(): void
    {
        $project = Project::factory()->create(['name' => 'Rollback Test Project']);

        DB::beginTransaction();
        $task = Task::factory()->for($project)->create([
            'name' => 'Should roll back',
            'priority' => 1,
        ]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
        DB::rollBack();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }
}
