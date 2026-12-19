<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\MySqlDatabaseTestCase;

class SecurityPerformanceAuditTest extends MySqlDatabaseTestCase
{
    public function test_workspace_uses_bounded_queries_without_task_n_plus_one(): void
    {
        $projects = Project::factory()->count(3)->create();

        foreach ($projects as $project) {
            for ($priority = 1; $priority <= 2; $priority++) {
                $task = new Task(['name' => "Task {$project->id}-{$priority}"]);
                $task->project_id = $project->id;
                $task->priority = $priority;
                $task->save();
            }
        }

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = strtolower($query->sql);
        });

        $response = $this->get(route('workspace', ['project' => $projects[1]]));

        $selects = array_values(array_filter(
            $queries,
            static fn (string $sql): bool => str_starts_with(trim($sql), 'select')
        ));

        $response->assertOk();
        $this->assertCount(2, $selects);
        $this->assertCount(1, array_filter($selects, static fn (string $sql): bool => str_contains($sql, 'from `projects`')));
        $this->assertCount(1, array_filter($selects, static fn (string $sql): bool => str_contains($sql, 'select * from `tasks`')));
    }

    public function test_debug_disabled_server_errors_do_not_expose_sql_or_stack_traces(): void
    {
        config(['app.debug' => false]);

        $project = Project::factory()->create();
        DB::table('projects')->where('id', $project->id)->update(['order_version' => 4_294_967_295]);

        $task = new Task(['name' => 'Audit error task']);
        $task->project_id = $project->id;
        $task->priority = 1;
        $task->save();

        $response = $this->delete(route('tasks.destroy', $task));

        $response->assertStatus(500)
            ->assertDontSee('SQLSTATE')
            ->assertDontSee('Stack trace')
            ->assertDontSee('order version range is exhausted');
    }
}
