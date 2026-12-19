<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Services\TaskPriorityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\MySqlDatabaseTestCase;

class TaskManagementTest extends MySqlDatabaseTestCase
{
    public function test_task_can_be_created_with_a_trimmed_name_and_initial_priority(): void
    {
        $project = Project::factory()->create();

        $response = $this->post(route('tasks.store'), [
            'project_id' => $project->id,
            'name' => '  Review requirements  ',
        ]);

        $response->assertRedirect(route('workspace', ['project' => $project]));
        $response->assertSessionHas('success', 'Task created successfully.');
        $task = Task::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertNotNull($task->created_at);
        $this->assertNotNull($task->updated_at);
        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'name' => 'Review requirements',
            'priority' => 1,
        ]);
        $this->assertSame(1, $project->fresh()->order_version);
    }

    public function test_new_tasks_append_to_the_selected_project_and_increment_only_its_version(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();

        $this->post(route('tasks.store'), ['project_id' => $projectA->id, 'name' => 'A one']);
        $this->post(route('tasks.store'), ['project_id' => $projectA->id, 'name' => 'A two']);
        $this->post(route('tasks.store'), ['project_id' => $projectB->id, 'name' => 'B one']);

        $this->assertSame(
            [1, 2],
            Task::query()->where('project_id', $projectA->id)->orderBy('priority')->pluck('priority')->all()
        );
        $this->assertSame([1], Task::query()->where('project_id', $projectB->id)->pluck('priority')->all());
        $this->assertSame(2, $projectA->fresh()->order_version);
        $this->assertSame(1, $projectB->fresh()->order_version);
    }

    public function test_task_creation_requires_an_existing_project_and_valid_name(): void
    {
        $project = Project::factory()->create();

        $this->post(route('tasks.store'), ['name' => 'Missing project'])
            ->assertSessionHasErrors('project_id');
        $this->post(route('tasks.store'), ['project_id' => $project->id + 9999, 'name' => 'Unknown project'])
            ->assertSessionHasErrors('project_id');
        $this->post(route('tasks.store'), ['project_id' => $project->id, 'name' => " \t "])
            ->assertSessionHasErrors('name');
        $this->post(route('tasks.store'), ['project_id' => $project->id, 'name' => str_repeat('a', 256)])
            ->assertSessionHasErrors('name');
        $this->assertDatabaseCount('tasks', 0);
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_duplicate_task_names_are_allowed_within_a_project(): void
    {
        $project = Project::factory()->create();

        $this->post(route('tasks.store'), ['project_id' => $project->id, 'name' => 'Repeated task']);
        $this->post(route('tasks.store'), ['project_id' => $project->id, 'name' => 'Repeated task']);

        $this->assertSame(
            2,
            Task::query()->where('project_id', $project->id)->where('name', 'Repeated task')->count()
        );
    }

    public function test_task_creation_path_locks_the_parent_project_before_allocating_priority(): void
    {
        $project = Project::factory()->create();
        $lockQueryObserved = false;

        DB::listen(function ($query) use (&$lockQueryObserved): void {
            $sql = strtolower($query->sql);

            if (str_contains($sql, 'from `projects`') && str_contains($sql, 'for update')) {
                $lockQueryObserved = true;
            }
        });

        app(TaskPriorityService::class)->createTask($project, 'Serialized creation');

        $this->assertTrue($lockQueryObserved, 'Task creation must lock its parent project row.');
        $this->assertDatabaseHas('tasks', ['project_id' => $project->id, 'priority' => 1]);
    }

    public function test_task_name_can_be_updated_without_reassignment_or_priority_changes(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $task = Task::factory()->for($projectA)->create(['name' => 'Original', 'priority' => 2]);
        $oldUpdatedAt = now()->subDays(2)->startOfSecond();
        DB::table('tasks')->where('id', $task->id)->update(['updated_at' => $oldUpdatedAt]);
        $oldVersion = $projectA->fresh()->order_version;

        $response = $this->put(route('tasks.update', $task), [
            'name' => '  Renamed task  ',
            'project_id' => $projectB->id,
            'priority' => 99,
            'order_version' => 99,
        ]);

        $response->assertRedirect(route('workspace', ['project' => $projectA]));
        $updated = $task->fresh();
        $this->assertSame('Renamed task', $updated->name);
        $this->assertSame($projectA->id, $updated->project_id);
        $this->assertSame(2, $updated->priority);
        $this->assertTrue($updated->updated_at->greaterThan($oldUpdatedAt));
        $this->assertSame($oldVersion, $projectA->fresh()->order_version);
        $this->assertDatabaseMissing('tasks', ['project_id' => $projectB->id, 'name' => 'Renamed task']);
    }

    public function test_task_update_rejects_empty_or_overlong_names(): void
    {
        $task = Task::factory()->create(['name' => 'Original']);

        $empty = $this->put(route('tasks.update', $task), ['name' => '   ']);
        $long = $this->put(route('tasks.update', $task), ['name' => str_repeat('a', 256)]);

        $empty->assertSessionHasErrors('name');
        $long->assertSessionHasErrors('name');
        $this->assertSame('Original', $task->fresh()->name);
    }

    public function test_deleting_a_middle_task_normalizes_priorities_and_updates_only_shifted_timestamps(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second', 'Third', 'Fourth']);
        $timestamps = [
            1 => now()->subDays(4)->startOfSecond(),
            2 => now()->subDays(3)->startOfSecond(),
            3 => now()->subDays(2)->startOfSecond(),
            4 => now()->subDay()->startOfSecond(),
        ];

        foreach ($tasks as $task) {
            DB::table('tasks')->where('id', $task->id)->update([
                'created_at' => $timestamps[$task->priority],
                'updated_at' => $timestamps[$task->priority],
            ]);
        }

        $response = $this->delete(route('tasks.destroy', $tasks[1]));

        $response->assertRedirect(route('workspace', ['project' => $project]));
        $remaining = Task::query()->where('project_id', $project->id)->orderBy('priority')->get();
        $this->assertSame(['First', 'Third', 'Fourth'], $remaining->pluck('name')->all());
        $this->assertSame([1, 2, 3], $remaining->pluck('priority')->all());
        $this->assertTrue($remaining[0]->updated_at->equalTo($timestamps[1]));
        $this->assertTrue($remaining[1]->updated_at->greaterThan($timestamps[3]));
        $this->assertTrue($remaining[2]->updated_at->greaterThan($timestamps[4]));
        $this->assertSame(1, $project->fresh()->order_version);
    }

    public function test_deleting_first_and_last_tasks_keeps_a_contiguous_sequence(): void
    {
        $project = Project::factory()->create();
        $tasks = $this->createSequentialTasks($project, ['First', 'Second', 'Third']);

        $this->delete(route('tasks.destroy', $tasks[0]))->assertRedirect();
        $this->assertSame([1, 2], Task::query()->where('project_id', $project->id)->orderBy('priority')->pluck('priority')->all());

        $lastTask = Task::query()->where('project_id', $project->id)->orderByDesc('priority')->firstOrFail();
        $this->delete(route('tasks.destroy', $lastTask))->assertRedirect();
        $this->assertSame([1], Task::query()->where('project_id', $project->id)->pluck('priority')->all());

        $remainingTask = Task::query()->where('project_id', $project->id)->firstOrFail();
        $this->delete(route('tasks.destroy', $remainingTask))->assertRedirect();
        $this->assertDatabaseCount('tasks', 0);
        $this->assertSame(3, $project->fresh()->order_version);
    }

    public function test_task_deletion_is_isolated_to_its_project(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $tasksA = $this->createSequentialTasks($projectA, ['A one', 'A two', 'A three']);
        $tasksB = $this->createSequentialTasks($projectB, ['B one', 'B two']);

        $this->delete(route('tasks.destroy', $tasksA[1]))->assertRedirect();

        $this->assertSame(['A one', 'A three'], Task::query()->where('project_id', $projectA->id)->orderBy('priority')->pluck('name')->all());
        $this->assertSame([1, 2], Task::query()->where('project_id', $projectA->id)->orderBy('priority')->pluck('priority')->all());
        $this->assertSame(['B one', 'B two'], Task::query()->where('project_id', $projectB->id)->orderBy('priority')->pluck('name')->all());
        $this->assertSame([1, 2], Task::query()->where('project_id', $projectB->id)->orderBy('priority')->pluck('priority')->all());
        $this->assertSame(1, $projectA->fresh()->order_version);
        $this->assertSame(0, $projectB->fresh()->order_version);
    }

    public function test_failed_normalization_rolls_back_task_deletion_and_version_changes(): void
    {
        $project = Project::factory()->create();
        $first = Task::factory()->for($project)->create(['name' => 'First', 'priority' => 1]);
        $corrupt = Task::factory()->for($project)->create([
            'name' => 'Unexpected priority',
            'priority' => 2_147_483_648,
        ]);

        try {
            app(TaskPriorityService::class)->deleteTask($first);
            $this->fail('Expected unsafe priority normalization to roll back.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('cannot be normalized safely', $exception->getMessage());
        }

        $this->assertDatabaseHas('tasks', ['id' => $first->id, 'priority' => 1]);
        $this->assertDatabaseHas('tasks', ['id' => $corrupt->id, 'priority' => 2_147_483_648]);
        $this->assertSame(0, $project->fresh()->order_version);
    }

    public function test_unknown_task_identifiers_return_not_found(): void
    {
        $this->get('/tasks/999999999/edit')->assertNotFound();
        $this->get('/tasks/not-a-task/edit')->assertNotFound();
        $this->delete('/tasks/999999999')->assertNotFound();
    }

    public function test_task_mutations_use_web_middleware_and_render_csrf_tokens(): void
    {
        foreach (['tasks.store', 'tasks.update', 'tasks.destroy'] as $routeName) {
            $this->assertContains('web', Route::getRoutes()->getByName($routeName)->gatherMiddleware());
        }

        $project = Project::factory()->create();
        $response = $this->get(route('workspace', ['project' => $project]));

        $response->assertSee('name="_token"', false);
        $response->assertSee('name="project_id"', false);
    }

    public function test_workspace_renders_distinct_no_tasks_state_and_accessible_task_actions(): void
    {
        $project = Project::factory()->create(['name' => 'Accessible workspace']);

        $emptyResponse = $this->get(route('workspace', ['project' => $project]));
        $emptyResponse->assertSee('No tasks yet');
        $emptyResponse->assertSee('for="task-name"', false);

        $task = Task::factory()->for($project)->create(['name' => 'Accessible task', 'priority' => 1]);
        $taskResponse = $this->get(route('workspace', ['project' => $project]));
        $taskResponse->assertSee('Tasks ordered by priority', false);
        $taskResponse->assertSee('Accessible task');
        $taskResponse->assertSee('Priority 1');
        $taskResponse->assertSee(route('tasks.edit', $task), false);
        $taskResponse->assertSee('data-confirm-target="#app-confirm-dialog"', false);
        $taskResponse->assertSee('<time', false);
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
