<?php

namespace Tests\Unit\Database;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\DatabaseSafetyGuard;

class DatabaseSafetyGuardTest extends TestCase
{
    public function test_accepts_isolated_testing_configuration_and_live_identity(): void
    {
        DatabaseSafetyGuard::assertSafeConfiguration(
            appEnvironment: 'testing',
            configurationIsCached: false,
            defaultConnection: 'mysql',
            driver: 'mysql',
            database: 'task_manager_test',
            username: 'task_manager_test',
        );

        DatabaseSafetyGuard::assertSafeLiveIdentity(
            connectedDatabase: 'task_manager_test',
            authenticatedAccount: 'task_manager_test@127.0.0.1',
        );

        DatabaseSafetyGuard::assertSafeLiveIdentity(
            connectedDatabase: 'task_manager_test',
            authenticatedAccount: 'task_manager_test@localhost',
        );

        $this->addToAssertionCount(1);
    }

    public function test_rejects_cached_configuration(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('cached configuration');

        DatabaseSafetyGuard::assertSafeConfiguration(
            appEnvironment: 'testing',
            configurationIsCached: true,
            defaultConnection: 'mysql',
            driver: 'mysql',
            database: 'task_manager_test',
            username: 'task_manager_test',
        );
    }

    public function test_rejects_non_testing_environment(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_ENV must be "testing"');

        DatabaseSafetyGuard::assertSafeConfiguration(
            appEnvironment: 'local',
            configurationIsCached: false,
            defaultConnection: 'mysql',
            driver: 'mysql',
            database: 'task_manager_test',
            username: 'task_manager_test',
        );
    }

    public function test_rejects_sqlite_or_unapproved_database_driver(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('connection driver must be "mysql"');

        DatabaseSafetyGuard::assertSafeConfiguration(
            appEnvironment: 'testing',
            configurationIsCached: false,
            defaultConnection: 'sqlite',
            driver: 'sqlite',
            database: ':memory:',
            username: '',
        );
    }

    public function test_rejects_development_database_name(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('configured database must be "task_manager_test"');

        DatabaseSafetyGuard::assertSafeConfiguration(
            appEnvironment: 'testing',
            configurationIsCached: false,
            defaultConnection: 'mysql',
            driver: 'mysql',
            database: 'task_manager',
            username: 'task_manager_test',
        );
    }

    public function test_rejects_development_database_username(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('configured database user must be "task_manager_test"');

        DatabaseSafetyGuard::assertSafeConfiguration(
            appEnvironment: 'testing',
            configurationIsCached: false,
            defaultConnection: 'mysql',
            driver: 'mysql',
            database: 'task_manager_test',
            username: 'task_manager',
        );
    }

    public function test_rejects_unexpected_connected_database(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('connected database must be "task_manager_test"');

        DatabaseSafetyGuard::assertSafeLiveIdentity(
            connectedDatabase: 'task_manager',
            authenticatedAccount: 'task_manager_test@127.0.0.1',
        );
    }

    public function test_rejects_unexpected_authenticated_mysql_account(): void
    {
        $invalidAccounts = [
            'root@localhost',
            'task_manager@127.0.0.1',
            'task_manager_test@%',
            'task_manager_test_other@127.0.0.1',
            '',
        ];

        foreach ($invalidAccounts as $account) {
            try {
                DatabaseSafetyGuard::assertSafeLiveIdentity(
                    connectedDatabase: 'task_manager_test',
                    authenticatedAccount: $account,
                );
                $this->fail(sprintf('Expected account "%s" to be rejected.', $account));
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('not an allowed test account', $exception->getMessage());
            }
        }
    }
}
