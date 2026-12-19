<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to run when the application is not isolated to the testing
     * environment. A stale bootstrap/cache/config.php would otherwise make
     * RefreshDatabase wipe the local development database.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $environment = $app->environment();
        $database = (string) config('database.connections.mysql.database');

        if ($environment !== 'testing' || ! str_ends_with($database, '_testing')) {
            throw new RuntimeException(
                "Test environment is not isolated (env={$environment}, database={$database}). "
                .'Run "php artisan optimize:clear" and retry.'
            );
        }

        return $app;
    }
}
