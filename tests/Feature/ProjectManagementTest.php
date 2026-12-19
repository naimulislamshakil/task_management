<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\MySqlDatabaseTestCase;

class ProjectManagementTest extends MySqlDatabaseTestCase
{
    public function test_project_can_be_created_with_a_trimmed_name(): void
    {
        $response = $this->from(route('projects.create'))->post(route('projects.store'), [
            'name' => '  Website Redesign  ',
        ]);

        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('success', 'Project created successfully.');
        $this->assertDatabaseHas('projects', ['name' => 'Website Redesign']);
    }

    public function test_project_name_must_not_be_empty_or_whitespace_only(): void
    {
        $response = $this->post(route('projects.store'), ['name' => " \t "]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_project_name_cannot_exceed_255_characters(): void
    {
        $response = $this->post(route('projects.store'), ['name' => str_repeat('a', 256)]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_case_and_accent_equivalent_project_names_are_rejected(): void
    {
        Project::factory()->create(['name' => 'Cafe Launch']);

        $caseResponse = $this->post(route('projects.store'), ['name' => 'cafe launch']);
        $accentResponse = $this->post(route('projects.store'), ['name' => 'Café Launch']);

        $caseResponse->assertSessionHasErrors('name');
        $accentResponse->assertSessionHasErrors('name');
        $this->assertDatabaseCount('projects', 1);
    }

    public function test_project_can_retain_its_existing_name_on_update(): void
    {
        $project = Project::factory()->create(['name' => 'Operations']);

        $response = $this->put(route('projects.update', $project), [
            'name' => '  Operations  ',
        ]);

        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('success', 'Project updated successfully.');
        $this->assertSame('Operations', $project->fresh()->name);
    }

    public function test_concurrent_duplicate_insert_is_returned_as_validation_feedback(): void
    {
        $this->injectDuplicateAfterUniqueValidation('Racing Project');

        $response = $this->post(route('projects.store'), ['name' => 'Racing Project']);

        $response->assertSessionHasErrors('name');
        $response->assertDontSee('SQLSTATE');
        $this->assertDatabaseCount('projects', 1);
    }

    public function test_concurrent_duplicate_update_is_returned_as_validation_feedback(): void
    {
        $project = Project::factory()->create(['name' => 'Original Project']);
        $this->injectDuplicateAfterUniqueValidation('Racing Update');

        $response = $this->put(route('projects.update', $project), ['name' => 'Racing Update']);

        $response->assertSessionHasErrors('name');
        $response->assertDontSee('SQLSTATE');
        $this->assertSame('Original Project', $project->fresh()->name);
        $this->assertDatabaseHas('projects', ['name' => 'Racing Update']);
    }

    public function test_projects_are_listed_in_deterministic_creation_order(): void
    {
        $first = Project::factory()->create(['name' => 'First Project']);
        $second = Project::factory()->create(['name' => 'Second Project']);

        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $projects = $response->viewData('projects');
        $this->assertSame([$first->id, $second->id], $projects->pluck('id')->all());
        $response->assertSeeInOrder(['First Project', 'Second Project']);
    }

    public function test_empty_project_list_has_a_create_action(): void
    {
        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertSee('No projects yet');
        $response->assertSee('Create Project');
        $response->assertSee('href="'.route('projects.create').'"', false);
    }

    public function test_empty_project_can_be_deleted(): void
    {
        $project = Project::factory()->create();

        $response = $this->delete(route('projects.destroy', $project));

        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('success', 'Project deleted successfully.');
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_project_with_tasks_cannot_be_deleted_and_data_is_preserved(): void
    {
        $project = Project::factory()->create(['name' => 'Protected Project']);
        $task = Task::factory()->for($project)->create(['priority' => 1]);

        $response = $this->delete(route('projects.destroy', $project));

        $response->assertSessionHas('error', 'This project cannot be deleted while it contains tasks.');
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Protected Project']);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'project_id' => $project->id]);
    }

    public function test_project_routes_use_binding_and_return_not_found_for_unknown_projects(): void
    {
        $this->get('/projects/999999999/edit')->assertNotFound();
        $this->get('/projects/not-a-project/edit')->assertNotFound();
        $this->delete('/projects/999999999')->assertNotFound();
    }

    public function test_state_changing_project_routes_require_csrf_protection(): void
    {
        $route = Route::getRoutes()->getByName('projects.store');

        $this->assertContains('web', $route->gatherMiddleware());
        $this->get(route('projects.create'))->assertSee('name="_token"', false);
    }

    public function test_workspace_defaults_to_the_first_project_and_supports_explicit_selection(): void
    {
        $first = Project::factory()->create(['name' => 'First Workspace']);
        $second = Project::factory()->create(['name' => 'Second Workspace']);

        $defaultResponse = $this->get(route('workspace'));
        $selectedResponse = $this->get(route('workspace', ['project' => $second->id]));

        $defaultResponse->assertOk();
        $this->assertSame($first->id, $defaultResponse->viewData('selectedProject')->id);
        $this->assertSame($second->id, $selectedResponse->viewData('selectedProject')->id);
        $defaultResponse->assertSee('data-project-selector', false);
        $defaultResponse->assertSee('First Workspace');
    }

    public function test_workspace_returns_not_found_for_invalid_explicit_project_ids(): void
    {
        $project = Project::factory()->create();

        $this->get(route('workspace', ['project' => 'not-an-id']))->assertNotFound();
        $this->get(route('workspace', ['project' => $project->id + 9999]))->assertNotFound();
        $this->get('/?project=0')->assertNotFound();
    }

    public function test_project_views_expose_accessible_form_and_action_semantics(): void
    {
        Project::factory()->create(['name' => 'Accessible Project']);

        $createResponse = $this->get(route('projects.create'));
        $indexResponse = $this->get(route('projects.index'));

        $createResponse->assertSee('for="project-name"', false);
        $createResponse->assertSee('name="_token"', false);
        $createResponse->assertSee('name="name"', false);
        $createResponse->assertSee('data-disable-on-submit', false);
        $indexResponse->assertSee('aria-label="Primary navigation"', false);
        $indexResponse->assertSee('data-confirm-target="#app-confirm-dialog"', false);
    }

    private function injectDuplicateAfterUniqueValidation(string $name): void
    {
        $injected = false;

        DB::listen(function (QueryExecuted $query) use (&$injected, $name): void {
            $sql = strtolower($query->sql);

            if ($injected || ! str_contains($sql, 'count(*) as aggregate') || ! str_contains($sql, 'from `projects`')) {
                return;
            }

            $injected = true;
            DB::table('projects')->insert([
                'name' => $name,
                'order_version' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
