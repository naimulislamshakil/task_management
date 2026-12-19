<?php

namespace Tests\Feature\Database;

use App\Models\Project;
use App\Models\Task;
use Database\Seeders\DemoDataSeeder;
use RuntimeException;
use Tests\Support\MySqlDatabaseTestCase;

class DemoDataSeederTest extends MySqlDatabaseTestCase
{
    public function test_demo_seeder_creates_projects_with_sequential_tasks_and_versions(): void
    {
        $this->seed(DemoDataSeeder::class);

        $website = Project::query()->where('name', 'Website Redesign')->firstOrFail();
        $launch = Project::query()->where('name', 'Product Launch')->firstOrFail();

        $this->assertSame(4, $website->order_version);
        $this->assertSame(
            [1, 2, 3, 4],
            $website->tasks()->orderBy('priority')->pluck('priority')->all()
        );

        $this->assertSame(3, $launch->order_version);
        $this->assertSame(
            [1, 2, 3],
            $launch->tasks()->orderBy('priority')->pluck('priority')->all()
        );
    }

    public function test_demo_seeder_is_idempotent_and_preserves_existing_data_and_versions(): void
    {
        $unrelated = Project::factory()->create(['name' => 'Custom Project']);
        $unrelated->order_version = 7;
        $unrelated->save();
        Task::factory()->for($unrelated)->create(['name' => 'Custom Task', 'priority' => 1]);

        $this->seed(DemoDataSeeder::class);

        $website = Project::query()->where('name', 'Website Redesign')->firstOrFail();
        $website->order_version = 10;
        $website->save();
        $firstTask = $website->tasks()->where('priority', 1)->firstOrFail();
        $firstTask->update(['name' => 'Edited By User']);

        $this->seed(DemoDataSeeder::class);

        $this->assertSame(3, Project::query()->count());
        $this->assertSame(8, Task::query()->count());
        $this->assertSame(10, $website->fresh()->order_version);
        $this->assertSame('Edited By User', $firstTask->fresh()->name);
        $this->assertSame(7, $unrelated->fresh()->order_version);
        $this->assertSame('Custom Task', $unrelated->tasks()->firstOrFail()->name);
    }

    public function test_demo_seeder_rejects_unauthorized_environment(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('local or testing');

            (new DemoDataSeeder)->run();
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
