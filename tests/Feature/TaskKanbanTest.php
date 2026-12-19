<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Tests\Support\MySqlDatabaseTestCase;

class TaskKanbanTest extends MySqlDatabaseTestCase
{
    public function test_workspace_defaults_to_four_status_columns_with_priority_order_and_project_isolation(): void
    {
        $project = Project::factory()->create(['name' => 'Kanban project']);
        $otherProject = Project::factory()->create(['name' => 'Other project']);

        Task::factory()->for($project)->create([
            'name' => 'Incomplete first',
            'priority' => 1,
            'status' => TaskStatus::INCOMPLETE,
        ]);
        Task::factory()->for($project)->create([
            'name' => 'Incomplete second',
            'priority' => 2,
            'status' => TaskStatus::INCOMPLETE,
        ]);
        Task::factory()->for($project)->create([
            'name' => 'Assigned task',
            'priority' => 3,
            'status' => TaskStatus::ASSIGNED,
        ]);
        Task::factory()->for($otherProject)->create([
            'name' => 'Isolated task',
            'priority' => 1,
            'status' => TaskStatus::COMPLETED,
        ]);

        $response = $this->get(route('workspace', ['project' => $project]));
        $content = $response->getContent();

        $response->assertOk()
            ->assertSee('data-kanban-board', false)
            ->assertSee('data-kanban-column="incomplete"', false)
            ->assertSee('data-kanban-column="assigned"', false)
            ->assertSee('data-kanban-column="paused"', false)
            ->assertSee('data-kanban-column="completed"', false)
            ->assertSee('Incomplete first')
            ->assertSee('Incomplete second')
            ->assertSee('Assigned task')
            ->assertDontSee('Isolated task')
            ->assertSee('name="_token"', false)
            ->assertSee('name="status" value="incomplete"', false)
            ->assertSee('name="status" value="assigned"', false)
            ->assertSee('name="status" value="paused"', false)
            ->assertSee('name="status" value="completed"', false);

        $this->assertLessThan(
            strpos($content, 'Incomplete second'),
            strpos($content, 'Incomplete first'),
            'Tasks must be rendered in ascending priority order within a column.'
        );
        $this->assertLessThan(
            strpos($content, 'Assigned'),
            strpos($content, 'Incomplete'),
            'Kanban columns must retain their approved order.'
        );
    }

    public function test_tasks_can_be_created_directly_in_each_status_column(): void
    {
        $project = Project::factory()->create();

        foreach (TaskStatus::cases() as $status) {
            $this->post(route('tasks.store'), [
                'project_id' => $project->id,
                'name' => ucfirst($status->value).' task',
                'status' => $status->value,
                'view' => 'board',
            ])->assertRedirect(route('workspace', ['project' => $project]));
        }

        $tasks = Task::query()
            ->where('project_id', $project->id)
            ->orderBy('priority')
            ->get();

        $this->assertSame(
            TaskStatus::cases(),
            $tasks->pluck('status')->all()
        );
        $this->assertSame([1, 2, 3, 4], $tasks->pluck('priority')->all());
    }

    public function test_board_and_list_views_are_allowlisted_and_keep_the_selected_project(): void
    {
        $firstProject = Project::factory()->create(['name' => 'First project']);
        $secondProject = Project::factory()->create(['name' => 'Second project']);
        Task::factory()->for($secondProject)->create(['name' => 'Second project task']);

        $this->get(route('workspace', ['project' => $secondProject, 'view' => 'list']))
            ->assertOk()
            ->assertSee('data-task-list', false)
            ->assertDontSee('data-kanban-board', false)
            ->assertSee('Second project')
            ->assertDontSee('First project task');

        $this->get(route('workspace', ['project' => $firstProject, 'view' => 'board']))
            ->assertOk()
            ->assertSee('data-kanban-board', false)
            ->assertDontSee('data-task-list', false)
            ->assertSee('First project');

        $this->get(route('workspace', [
            'project' => $secondProject,
            'view' => 'arbitrary-view',
        ]))
            ->assertOk()
            ->assertSee('data-kanban-board', false)
            ->assertDontSee('arbitrary-view');
    }

    public function test_task_editing_and_deletion_preserve_the_allowlisted_list_view(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => 'Editable task',
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);

        $this->get(route('tasks.edit', ['task' => $task, 'view' => 'list']))
            ->assertOk()
            ->assertSee('name="view" value="list"', false)
            ->assertSee('name="status"', false)
            ->assertSee('value="assigned"', false)
            ->assertSeeInOrder(['value="assigned"', 'selected'], false);

        $this->put(route('tasks.update', $task), [
            'name' => 'Updated task',
            'status' => TaskStatus::PAUSED->value,
            'view' => 'list',
        ])->assertRedirect(route('workspace', ['project' => $project, 'view' => 'list']));

        $this->assertSame(TaskStatus::PAUSED, $task->fresh()->status);

        $this->delete(route('tasks.destroy', $task), ['view' => 'list'])
            ->assertRedirect(route('workspace', ['project' => $project, 'view' => 'list']));
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_empty_projects_and_empty_columns_have_accessible_states(): void
    {
        $emptyProject = Project::factory()->create();

        $this->get(route('workspace', ['project' => $emptyProject]))
            ->assertOk()
            ->assertSee('No tasks yet')
            ->assertSee('No incomplete tasks')
            ->assertSee('No assigned tasks')
            ->assertSee('No paused tasks')
            ->assertSee('No completed tasks');
    }

    public function test_board_escapes_task_names_and_renders_csrf_protected_mutations(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => '<script>alert("xss")</script>',
            'priority' => 1,
        ]);

        $response = $this->get(route('workspace', ['project' => $project]));

        $response->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertSee('name="_token"', false)
            ->assertSee(route('tasks.edit', $task), false)
            ->assertSee('method="POST"', false);
    }
}
