<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class MySqlDatabaseTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * Enforce fail-closed database isolation BEFORE RefreshDatabase runs any migration or transaction.
     */
    protected function setUpTraits(): array
    {
        DatabaseSafetyGuard::assertSafeApplication($this->app);

        return parent::setUpTraits();
    }
}
