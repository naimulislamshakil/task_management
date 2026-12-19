<?php

namespace Tests\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DatabaseSafetyGuard
{
    public const EXPECTED_ENV = 'testing';

    public const EXPECTED_DRIVER = 'mysql';

    public const EXPECTED_DATABASE = 'task_manager_test';

    public const EXPECTED_USERNAME = 'task_manager_test';

    private const ALLOWED_MYSQL_ACCOUNTS = [
        'task_manager_test@127.0.0.1',
        'task_manager_test@localhost',
    ];

    /**
     * Validate configuration and live MySQL identity before any destructive test setup.
     */
    public static function assertSafeApplication(Application $app): void
    {
        $config = $app['config'];
        $defaultConnection = (string) $config->get('database.default', '');
        $connectionConfig = (array) $config->get("database.connections.{$defaultConnection}", []);

        self::assertSafeConfiguration(
            appEnvironment: (string) $app->environment(),
            configurationIsCached: $app->configurationIsCached(),
            defaultConnection: $defaultConnection,
            driver: (string) ($connectionConfig['driver'] ?? ''),
            database: (string) ($connectionConfig['database'] ?? ''),
            username: (string) ($connectionConfig['username'] ?? ''),
        );

        $identity = DB::connection($defaultConnection)->selectOne(
            'SELECT DATABASE() AS db_name, CURRENT_USER() AS mysql_account'
        );

        self::assertSafeLiveIdentity(
            connectedDatabase: (string) ($identity->db_name ?? ''),
            authenticatedAccount: (string) ($identity->mysql_account ?? ''),
        );
    }

    /**
     * Fail closed if configuration is not strictly isolated to the dedicated test database.
     */
    public static function assertSafeConfiguration(
        string $appEnvironment,
        bool $configurationIsCached,
        string $defaultConnection,
        string $driver,
        string $database,
        string $username,
    ): void {
        if ($configurationIsCached) {
            throw new RuntimeException(
                'Database tests aborted: cached configuration detected. Run "php artisan config:clear" before testing.'
            );
        }

        if ($appEnvironment !== self::EXPECTED_ENV) {
            throw new RuntimeException(
                sprintf('Database tests aborted: APP_ENV must be "%s", got "%s".', self::EXPECTED_ENV, $appEnvironment)
            );
        }

        if ($defaultConnection !== self::EXPECTED_DRIVER || $driver !== self::EXPECTED_DRIVER) {
            throw new RuntimeException(
                sprintf(
                    'Database tests aborted: connection driver must be "%s", got default "%s" (driver "%s").',
                    self::EXPECTED_DRIVER,
                    $defaultConnection,
                    $driver
                )
            );
        }

        if ($database !== self::EXPECTED_DATABASE) {
            throw new RuntimeException(
                sprintf('Database tests aborted: configured database must be "%s", got "%s".', self::EXPECTED_DATABASE, $database)
            );
        }

        if ($username !== self::EXPECTED_USERNAME) {
            throw new RuntimeException(
                sprintf('Database tests aborted: configured database user must be "%s", got "%s".', self::EXPECTED_USERNAME, $username)
            );
        }
    }

    /**
     * Fail closed if the actual MySQL session is not connected to the isolated test schema and account.
     */
    public static function assertSafeLiveIdentity(
        string $connectedDatabase,
        string $authenticatedAccount,
    ): void {
        if ($connectedDatabase !== self::EXPECTED_DATABASE) {
            throw new RuntimeException(
                sprintf('Database tests aborted: connected database must be "%s", got "%s".', self::EXPECTED_DATABASE, $connectedDatabase)
            );
        }

        if (! in_array($authenticatedAccount, self::ALLOWED_MYSQL_ACCOUNTS, true)) {
            throw new RuntimeException(
                sprintf(
                    'Database tests aborted: authenticated MySQL account "%s" is not an allowed test account.',
                    $authenticatedAccount
                )
            );
        }
    }
}
