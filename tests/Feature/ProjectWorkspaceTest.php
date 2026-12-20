<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Tests\Support\MySqlDatabaseTestCase;

class ProjectWorkspaceTest extends MySqlDatabaseTestCase
{
    public function test_dedicated_project_workspace_uses_binding_and_isolates_tasks(): void
    {
        $project = Project::factory()->create(['name' => 'Dedicated project']);
        $otherProject = Project::factory()->create(['name' => 'Other project']);

        Task::factory()->for($project)->create(['name' => 'Dedicated task', 'priority' => 1]);
        Task::factory()->for($otherProject)->create(['name' => 'Other task', 'priority' => 1]);

        $this->get(route('projects.tasks.workspace', $project))
            ->assertOk()
            ->assertSee('Dedicated task')
            ->assertDontSee('Other task')
            ->assertDontSee('id="project-selector"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee(route('projects.tasks.workspace', $project), false);

        $this->get(route('projects.tasks.workspace', ['project' => 999999]))
            ->assertNotFound();
    }

    public function test_dedicated_workspace_preserves_board_list_and_status_context(): void
    {
        $project = Project::factory()->create(['name' => 'Context project']);
        Task::factory()->for($project)->create([
            'name' => 'Assigned context task',
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);
        Task::factory()->for($project)->create([
            'name' => 'Incomplete context task',
            'priority' => 2,
            'status' => TaskStatus::INCOMPLETE,
        ]);

        $this->get(route('projects.tasks.workspace', [
            'project' => $project,
            'view' => 'list',
            'status' => TaskStatus::ASSIGNED->value,
        ]))
            ->assertOk()
            ->assertSee('data-task-list', false)
            ->assertSee('Assigned context task')
            ->assertDontSee('Incomplete context task')
            ->assertSee('name="status"', false)
            ->assertSee('value="assigned"', false)
            ->assertSee('action="'.route('projects.tasks.workspace', $project).'"', false);
    }

    public function test_dedicated_creation_uses_route_project_and_rejects_conflicting_project_ids(): void
    {
        $project = Project::factory()->create();
        $otherProject = Project::factory()->create();

        $this->post(route('projects.tasks.store', $project), [
            'project_id' => $project->id,
            'name' => 'Route-scoped task',
            'status' => TaskStatus::PAUSED->value,
        ])->assertRedirect(route('projects.tasks.workspace', $project));

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'name' => 'Route-scoped task',
            'status' => TaskStatus::PAUSED->value,
        ]);

        $this->from(route('projects.tasks.workspace', $project))
            ->post(route('projects.tasks.store', $project), [
                'project_id' => $otherProject->id,
                'name' => 'Conflicting task',
            ])
            ->assertRedirect(route('projects.tasks.workspace', $project))
            ->assertSessionHasErrors('project_id');

        $this->assertDatabaseMissing('tasks', ['name' => 'Conflicting task']);
    }

    public function test_sidebar_lists_projects_and_marks_the_current_workspace(): void
    {
        $project = Project::factory()->create(['name' => 'Sidebar project']);
        $otherProject = Project::factory()->create(['name' => 'Second sidebar project']);

        $response = $this->get(route('projects.tasks.workspace', $project));

        $response->assertSee('Manage projects')
            ->assertSee('Create project')
            ->assertSee('All tasks')
            ->assertSee(route('projects.tasks.workspace', $project), false)
            ->assertSee(route('projects.tasks.workspace', $otherProject), false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Sidebar project')
            ->assertSee('Second sidebar project');
    }

    public function test_all_tasks_workspace_filters_paginates_and_disables_reordering(): void
    {
        $firstProject = Project::factory()->create(['name' => 'All tasks project']);
        $secondProject = Project::factory()->create(['name' => 'Filtered project']);

        for ($priority = 1; $priority <= 21; $priority++) {
            Task::factory()->for($firstProject)->create([
                'name' => 'All task '.$priority,
                'priority' => $priority,
                'status' => $priority === 1 ? TaskStatus::ASSIGNED : TaskStatus::INCOMPLETE,
            ]);
        }

        Task::factory()->for($secondProject)->create([
            'name' => 'Filtered assigned task',
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);

        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('All tasks')
            ->assertSee('All task 1')
            ->assertDontSee('All task 21')
            ->assertSee('page=2', false)
            ->assertDontSee('data-task-list', false)
            ->assertDontSee('data-kanban-board', false)
            ->assertSee('id="all-task-project"', false)
            ->assertSee('name="project_id"', false)
            ->assertSee('data-task-details-modal', false);

        $this->get(route('tasks.index', [
            'project' => $secondProject->id,
            'status' => TaskStatus::ASSIGNED->value,
        ]))
            ->assertOk()
            ->assertSee('Filtered assigned task')
            ->assertDontSee('All task 1')
            ->assertSee('value="'.$secondProject->id.'"', false)
            ->assertSee('value="assigned"', false);
    }

    public function test_all_tasks_creation_requires_a_project_and_preserves_all_tasks_context(): void
    {
        $project = Project::factory()->create();

        $this->post(route('tasks.store'), [
            'workspace' => 'all',
            'view' => 'list',
            'name' => 'All workspace task',
            'status' => TaskStatus::COMPLETED->value,
        ])->assertSessionHasErrors('project_id');

        $this->post(route('tasks.store'), [
            'workspace' => 'all',
            'view' => 'list',
            'project_id' => $project->id,
            'name' => 'All workspace task',
            'status' => TaskStatus::COMPLETED->value,
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'name' => 'All workspace task',
            'status' => TaskStatus::COMPLETED->value,
        ]);
    }
}
