<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Tests\Support\MySqlDatabaseTestCase;

class TaskDetailsModalTest extends MySqlDatabaseTestCase
{
    public function test_workspace_renders_one_reusable_details_modal_with_escaped_task_data(): void
    {
        $project = Project::factory()->create(['name' => 'Details project']);
        $task = Task::factory()->for($project)->create([
            'name' => '<script>alert("title")</script>',
            'description' => "<img src=x onerror=alert(1)>\nSecond line",
            'priority' => 1,
            'status' => TaskStatus::PAUSED,
        ]);

        $response = $this->get(route('workspace', ['project' => $project]));
        $content = $response->getContent();

        $response->assertOk()
            ->assertSee('data-task-details-modal', false)
            ->assertSee('Task details')
            ->assertSee('Description')
            ->assertSee('Project')
            ->assertSee('Priority')
            ->assertSee('Created')
            ->assertSee('Updated')
            ->assertSee('data-task-details-trigger', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('method="POST"', false)
            ->assertDontSee('<script>alert("title")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);

        $this->assertSame(1, substr_count($content, 'data-task-details-modal'));
        $this->assertStringContainsString(
            route('tasks.edit', $task),
            $content
        );
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;title&quot;)&lt;/script&gt;', $content);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $content);
    }

    public function test_list_task_titles_are_details_triggers_and_keep_list_context(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => 'List details task',
            'description' => 'List description',
        ]);

        $response = $this->get(route('workspace', [
            'project' => $project,
            'view' => 'list',
            'status' => TaskStatus::INCOMPLETE->value,
        ]));

        $response->assertOk()
            ->assertSee('data-task-details-trigger', false)
            ->assertSee('List details task')
            ->assertSee('data-task-project-name="'.$project->name.'"', false)
            ->assertSee('name="view" value="list"', false)
            ->assertSee('name="filter_status" value="incomplete"', false);

        $this->assertStringContainsString('data-task-id="'.$task->id.'"', $response->getContent());
    }

    public function test_edit_form_and_column_creation_form_expose_optional_descriptions(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'description' => 'Existing description',
        ]);

        $this->get(route('workspace', ['project' => $project]))
            ->assertSee('id="task-description"', false)
            ->assertSee('id="kanban-task-description-incomplete"', false)
            ->assertSee('maxlength="5000"', false);

        $this->get(route('tasks.edit', ['task' => $task, 'view' => 'board']))
            ->assertSee('id="task-description"', false)
            ->assertSee('Existing description')
            ->assertSee('name="description"', false)
            ->assertSee('maxlength="5000"', false);
    }

    public function test_modal_script_uses_text_values_and_keyboard_dialog_controls(): void
    {
        $script = file_get_contents(resource_path('js/app.js'));

        $this->assertIsString($script);
        $this->assertStringContainsString('initializeTaskDetailsModal', $script);
        $this->assertStringContainsString('textContent', $script);
        $this->assertStringContainsString('showModal()', $script);
        $this->assertStringContainsString("event.key === 'Escape'", $script);
        $this->assertStringContainsString("event.key !== 'Tab'", $script);
        $this->assertStringNotContainsString('innerHTML', $script);
    }
}
