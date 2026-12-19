<?php

namespace Tests\Feature;

use Tests\Support\MySqlDatabaseTestCase;

class ApplicationBootTest extends MySqlDatabaseTestCase
{
    public function test_homepage_returns_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Task Manager');
        $response->assertSee('Organize projects and tasks in one focused workspace.');
    }
}
