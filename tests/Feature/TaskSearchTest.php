<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\MySqlDatabaseTestCase;

class TaskSearchTest extends MySqlDatabaseTestCase
{
    public function test_search_returns_case_insensitive_partial_matches_across_projects_in_deterministic_order(): void
    {
        $firstProject = Project::factory()->create(['name' => 'Alpha project']);
        $secondProject = Project::factory()->create(['name' => 'Beta project']);

        Task::factory()->for($secondProject)->create([
            'name' => 'Review the SEARCH result',
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);
        Task::factory()->for($firstProject)->create([
            'name' => 'Search requirements',
            'priority' => 2,
            'status' => TaskStatus::COMPLETED,
        ]);
        Task::factory()->for($firstProject)->create([
            'name' => 'Unrelated task',
            'priority' => 1,
        ]);

        $response = $this->getJson(route('tasks.search', ['q' => '  seArCh  ']));

        $response->assertOk()
            ->assertJsonStructure([
                'results' => [[
                    'id',
                    'name',
                    'status',
                    'priority',
                    'project_id',
                    'project_name',
                ]],
            ])
            ->assertJsonCount(2, 'results')
            ->assertJsonPath('results.0.name', 'Search requirements')
            ->assertJsonPath('results.0.status', TaskStatus::COMPLETED->value)
            ->assertJsonPath('results.0.priority', 2)
            ->assertJsonPath('results.0.project_id', $firstProject->id)
            ->assertJsonPath('results.0.project_name', 'Alpha project')
            ->assertJsonPath('results.1.name', 'Review the SEARCH result')
            ->assertJsonPath('results.1.project_id', $secondProject->id)
            ->assertJsonPath('results.1.project_name', 'Beta project');
    }

    public function test_blank_search_returns_empty_results_without_writing_data(): void
    {
        $project = Project::factory()->create(['order_version' => 4]);
        $task = Task::factory()->for($project)->create(['name' => 'Existing task', 'priority' => 1]);
        $writes = [];

        DB::listen(function ($query) use (&$writes): void {
            if (preg_match('/^\s*(insert|update|delete|replace|alter|drop|truncate)\b/i', $query->sql)) {
                $writes[] = $query->sql;
            }
        });

        $response = $this->getJson(route('tasks.search', ['q' => '   ']));

        $response->assertOk()->assertExactJson(['results' => []]);
        $this->assertSame([], $writes);
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'order_version' => 4]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'name' => 'Existing task']);
    }

    public function test_search_rejects_overlong_and_malformed_queries(): void
    {
        $this->getJson(route('tasks.search', ['q' => str_repeat('a', 101)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('q');

        $this->getJson(route('tasks.search', ['q' => ['nested']]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('q');
    }

    public function test_search_is_limited_to_twenty_results_and_handles_special_characters_safely(): void
    {
        $project = Project::factory()->create(['name' => 'Special <Project>']);

        for ($priority = 1; $priority <= 21; $priority++) {
            Task::factory()->for($project)->create([
                'name' => $priority === 1 ? '<script>alert("x")</script> match' : "Match {$priority}",
                'priority' => $priority,
            ]);
        }

        $response = $this->getJson(route('tasks.search', ['q' => 'match']));

        $response->assertOk()
            ->assertJsonCount(20, 'results')
            ->assertJsonPath('results.0.name', '<script>alert("x")</script> match')
            ->assertJsonPath('results.0.project_name', 'Special <Project>')
            ->assertJsonMissingPath('results.20');
    }

    public function test_search_route_is_read_only_get_and_uses_web_middleware(): void
    {
        $route = Route::getRoutes()->getByName('tasks.search');

        $this->assertSame(['GET', 'HEAD'], $route->methods());
        $this->assertContains('web', $route->gatherMiddleware());
        $this->postJson(route('tasks.search'), ['q' => 'task'])->assertStatus(405);
    }
}
