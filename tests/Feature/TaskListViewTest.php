<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Tests\Support\MySqlDatabaseTestCase;

class TaskListViewTest extends MySqlDatabaseTestCase
{
    public function test_list_view_renders_the_responsive_table_with_escaped_tasks_in_global_priority_order(): void
    {
        $project = Project::factory()->create(['name' => 'List project']);
        $otherProject = Project::factory()->create(['name' => 'Other project']);

        $firstTask = Task::factory()->for($project)->create([
            'name' => '<script>alert("xss")</script>',
            'priority' => 1,
            'status' => TaskStatus::INCOMPLETE,
        ]);
        $secondTask = Task::factory()->for($project)->create([
            'name' => 'Second list task',
            'priority' => 2,
            'status' => TaskStatus::ASSIGNED,
        ]);
        Task::factory()->for($otherProject)->create([
            'name' => 'Isolated list task',
            'priority' => 1,
        ]);

        $response = $this->get(route('workspace', [
            'project' => $project,
            'view' => 'list',
        ]));

        $response->assertOk()
            ->assertSee('data-task-list', false)
            ->assertSee('Tasks ordered by global priority')
            ->assertSee('Move')
            ->assertSee('Priority')
            ->assertSee('Status')
            ->assertSee('Created')
            ->assertSee('Actions')
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('Second list task')
            ->assertDontSee('Isolated list task')
            ->assertSee('data-reorder-enabled="true"', false)
            ->assertSee('name="_token"', false);

        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'data-task-id="'.$secondTask->id.'"'),
            strpos($content, 'data-task-id="'.$firstTask->id.'"'),
            'List rows must be rendered in ascending global priority order.'
        );
    }

    public function test_list_status_filter_is_allowlisted_and_preserves_actual_global_priority_numbers(): void
    {
        $project = Project::factory()->create();
        $otherProject = Project::factory()->create();

        Task::factory()->for($project)->create([
            'name' => 'Incomplete item',
            'priority' => 1,
            'status' => TaskStatus::INCOMPLETE,
        ]);
        Task::factory()->for($project)->create([
            'name' => 'Assigned item',
            'priority' => 2,
            'status' => TaskStatus::ASSIGNED,
        ]);
        Task::factory()->for($project)->create([
            'name' => 'Completed item',
            'priority' => 3,
            'status' => TaskStatus::COMPLETED,
        ]);
        Task::factory()->for($project)->create([
            'name' => 'Paused item',
            'priority' => 4,
            'status' => TaskStatus::PAUSED,
        ]);
        Task::factory()->for($otherProject)->create([
            'name' => 'Foreign assigned item',
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);

        foreach (TaskStatus::cases() as $status) {
            $response = $this->get(route('workspace', [
                'project' => $project,
                'view' => 'list',
                'status' => $status->value,
            ]));

            $response->assertOk()
                ->assertSee('Filter by status')
                ->assertSee('value="'.$status->value.'"', false)
                ->assertSee('Reordering requires the complete task list')
                ->assertSee('data-reorder-enabled="false"', false)
                ->assertSee('disabled', false)
                ->assertDontSee('Foreign assigned item');

            $visibleName = ucfirst($status->value).' item';
            $response->assertSee($visibleName);

            foreach (TaskStatus::cases() as $otherStatus) {
                if ($otherStatus === $status) {
                    continue;
                }

                $response->assertDontSee(ucfirst($otherStatus->value).' item');
            }
        }

        $assignedResponse = $this->get(route('workspace', [
            'project' => $project,
            'view' => 'list',
            'status' => TaskStatus::ASSIGNED->value,
        ]));

        $assignedResponse->assertSee('aria-label="Priority 2"', false)
            ->assertDontSee('aria-label="Priority 1"', false)
            ->assertDontSee('aria-label="Priority 3"', false);

        $this->get(route('workspace', [
            'project' => $project,
            'view' => 'list',
            'status' => 'not-a-status',
        ]))->assertStatus(422);
    }

    public function test_all_statuses_restores_list_reordering_and_board_view_remains_unfiltered(): void
    {
        $project = Project::factory()->create();
        Task::factory()->for($project)->create([
            'name' => 'Assigned task',
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);

        $this->get(route('workspace', [
            'project' => $project,
            'view' => 'list',
            'status' => 'all',
        ]))
            ->assertOk()
            ->assertSee('data-reorder-enabled="true"', false)
            ->assertSee('data-move-task="up"', false)
            ->assertSee('data-drag-handle', false);

        $this->get(route('workspace', [
            'project' => $project,
            'view' => 'board',
            'status' => TaskStatus::ASSIGNED->value,
        ]))
            ->assertOk()
            ->assertSee('data-kanban-board', false)
            ->assertSee('Assigned task')
            ->assertSee('data-kanban-column="assigned"', false);
    }

    public function test_filtered_list_preserves_status_through_task_edit_and_delete_redirects(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create([
            'name' => 'Filtered task',
            'priority' => 1,
            'status' => TaskStatus::ASSIGNED,
        ]);

        $this->get(route('tasks.edit', [
            'task' => $task,
            'view' => 'list',
            'status' => TaskStatus::ASSIGNED->value,
        ]))
            ->assertOk()
            ->assertSee('name="filter_status" value="assigned"', false)
            ->assertSee('status=assigned', false);

        $this->put(route('tasks.update', $task), [
            'name' => 'Updated filtered task',
            'view' => 'list',
            'filter_status' => TaskStatus::ASSIGNED->value,
        ])->assertRedirect(route('workspace', [
            'project' => $project,
            'view' => 'list',
            'status' => TaskStatus::ASSIGNED->value,
        ]));

        $this->delete(route('tasks.destroy', $task), [
            'view' => 'list',
            'filter_status' => TaskStatus::ASSIGNED->value,
        ])->assertRedirect(route('workspace', [
            'project' => $project,
            'view' => 'list',
            'status' => TaskStatus::ASSIGNED->value,
        ]));
    }
}
