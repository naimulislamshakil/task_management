<?php

namespace Tests\Feature;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Tests\Support\MySqlDatabaseTestCase;

class SecurityRegressionTest extends MySqlDatabaseTestCase
{
    public function test_mutation_endpoints_register_csrf_middleware(): void
    {
        $this->assertContains(
            ValidateCsrfToken::class,
            app(Kernel::class)->getMiddlewareGroups()['web'] ?? []
        );

        foreach ([
            'projects.store',
            'projects.update',
            'projects.destroy',
            'tasks.store',
            'tasks.update',
            'tasks.destroy',
            'projects.tasks.reorder',
            'projects.tasks.kanban.move',
        ] as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertContains('web', $route->gatherMiddleware());
        }
    }
}
