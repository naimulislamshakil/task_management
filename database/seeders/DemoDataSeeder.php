<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    private const DEMO_PROJECTS = [
        'Website Redesign' => [
            'Review existing requirements',
            'Create database schema',
            'Implement project management',
            'Review responsive layout',
        ],
        'Product Launch' => [
            'Prepare launch checklist',
            'Review product requirements',
            'Finalize release documentation',
        ],
    ];

    /**
     * Seed development-only demo data idempotently without modifying existing records.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'DemoDataSeeder may only run in local or testing environments.'
            );
        }

        DB::transaction(function (): void {
            foreach (self::DEMO_PROJECTS as $projectName => $taskNames) {
                $existingProject = Project::query()
                    ->where('name', $projectName)
                    ->first();

                if ($existingProject !== null) {
                    continue;
                }

                $project = new Project(['name' => $projectName]);
                $project->order_version = count($taskNames);
                $project->save();

                foreach ($taskNames as $index => $taskName) {
                    $task = new Task(['name' => $taskName]);
                    $task->project_id = $project->id;
                    $task->priority = $index + 1;
                    $task->save();
                }
            }
        });
    }
}
