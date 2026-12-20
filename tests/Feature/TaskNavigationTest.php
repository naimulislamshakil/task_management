<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\Support\MySqlDatabaseTestCase;

class TaskNavigationTest extends MySqlDatabaseTestCase
{
    public function test_tasks_navigation_renders_the_all_tasks_workspace(): void
    {
        $response = $this->get(route('tasks.index'));

        $response->assertOk()
            ->assertSee('All tasks')
            ->assertSee('all-tasks-project-filter', false);
    }

    public function test_all_tasks_navigation_preserves_valid_project_and_status_filters(): void
    {
        $project = Project::factory()->create();

        $response = $this->get(route('tasks.index', [
            'project' => $project->id,
            'status' => 'paused',
            'redirect' => 'https://example.test/untrusted',
        ]));

        $response->assertOk()
            ->assertSee('name="project"', false)
            ->assertSee('name="status"', false)
            ->assertSee('value="paused"', false)
            ->assertDontSee('example.test');
    }

    public function test_invalid_all_tasks_filters_are_rejected(): void
    {
        $project = Project::factory()->create();

        $this->get(route('tasks.index', [
            'project' => $project->id,
            'status' => 'unknown',
        ]))->assertStatus(422);

        $this->get(route('tasks.index', ['project' => 'unknown']))
            ->assertStatus(422);
    }

    public function test_post_tasks_remains_the_task_creation_route(): void
    {
        $route = Route::getRoutes()->getByName('tasks.store');

        $this->assertSame(['POST'], $route->methods());
    }

    public function test_sidebar_exposes_all_tasks_and_search_keeps_workspace_contract(): void
    {
        $sidebar = Blade::render('<x-sidebar />');
        $topbar = Blade::render('<x-topbar />');

        $this->assertStringContainsString('href="'.route('workspace').'"', $sidebar);
        $this->assertStringContainsString('href="'.route('tasks.index').'"', $sidebar);
        $this->assertStringContainsString('data-workspace-url="'.route('workspace').'"', $topbar);
        $this->assertStringContainsString('data-workspace-url-template="'.url('/projects/__PROJECT__/tasks').'"', $topbar);
    }
}
