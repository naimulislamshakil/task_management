<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\Route;
use Tests\Support\MySqlDatabaseTestCase;

class TaskKanbanEndpointTest extends MySqlDatabaseTestCase
{
    public function test_kanban_endpoint_persists_a_move_and_returns_authoritative_statuses(): void
    {
        $project = Project::factory()->create();
        $first = Task::factory()->for($project)->create([
            'name' => 'First',
            'priority' => 1,
            'status' => TaskStatus::INCOMPLETE,
        ]);
        $second = Task::factory()->for($project)->create([
            'name' => 'Second',
            'priority' => 2,
            'status' => TaskStatus::ASSIGNED,
        ]);

        $response = $this->patchJson(route('projects.tasks.kanban.move', $project), [
            'order_version' => 0,
            'columns' => [
                'incomplete' => [],
                'assigned' => [$second->id, $first->id],
                'paused' => [],
                'completed' => [],
            ],
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'tasks' => [['id', 'name', 'status', 'priority', 'created_at', 'updated_at']],
                'order_version',
                'changed',
            ])
            ->assertJsonPath('order_version', 1)
            ->assertJsonPath('changed', true)
            ->assertJsonPath('tasks.0.id', $second->id)
            ->assertJsonPath('tasks.0.status', TaskStatus::ASSIGNED->value)
            ->assertJsonPath('tasks.0.priority', 1)
            ->assertJsonPath('tasks.1.id', $first->id)
            ->assertJsonPath('tasks.1.status', TaskStatus::ASSIGNED->value)
            ->assertJsonPath('tasks.1.priority', 2);
    }

    public function test_stale_versions_return_conflict_without_mutation(): void
    {
        $project = Project::factory()->create(['order_version' => 3]);
        $task = Task::factory()->for($project)->create(['priority' => 1]);

        $response = $this->patchJson(route('projects.tasks.kanban.move', $project), [
            'order_version' => 2,
            'columns' => $this->columns(['assigned' => [$task->id]]),
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('order_version', 3)
            ->assertJsonMissingPath('exception');
        $this->assertSame(TaskStatus::INCOMPLETE, $task->fresh()->status);
        $this->assertSame(1, $task->fresh()->priority);
    }

    public function test_invalid_and_foreign_task_sets_return_unprocessable_json(): void
    {
        $project = Project::factory()->create();
        $otherProject = Project::factory()->create();
        $task = Task::factory()->for($project)->create(['priority' => 1]);
        $foreignTask = Task::factory()->for($otherProject)->create(['priority' => 1]);

        $missing = $this->patchJson(route('projects.tasks.kanban.move', $project), [
            'order_version' => 0,
            'columns' => $this->columns(),
        ]);
        $missing->assertStatus(422)->assertJsonPath('message', 'The submitted Kanban columns must contain exactly the tasks in this project.');

        $foreign = $this->patchJson(route('projects.tasks.kanban.move', $project), [
            'order_version' => 0,
            'columns' => $this->columns(['incomplete' => [$task->id], 'assigned' => [$foreignTask->id]]),
        ]);
        $foreign->assertStatus(422)
            ->assertJsonPath('message', 'The submitted Kanban columns must contain exactly the tasks in this project.')
            ->assertJsonMissingPath('exception');
    }

    public function test_endpoint_uses_web_middleware_and_unknown_projects_return_not_found(): void
    {
        $route = Route::getRoutes()->getByName('projects.tasks.kanban.move');
        $this->assertContains('web', $route->gatherMiddleware());

        $this->patchJson('/projects/999999999/tasks/kanban', [
            'order_version' => 0,
            'columns' => $this->columns(),
        ])->assertNotFound();
    }

    private function columns(array $overrides = []): array
    {
        return array_replace([
            'incomplete' => [],
            'assigned' => [],
            'paused' => [],
            'completed' => [],
        ], $overrides);
    }
}
