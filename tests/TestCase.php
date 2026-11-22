<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $configCache = dirname(__DIR__) . '/bootstrap/cache/config.php';

        // Never allow tests to boot with cached application configuration.
        if (is_file($configCache)) {
            throw new RuntimeException(
                'Tests aborted: configuration cache exists. Run php artisan config:clear first.'
            );
        }

        $app = parent::createApplication();

        $config = $app['config'];

        $safe =
            $config->get('database.default') === 'sqlite'
            && $config->get('database.connections.sqlite.driver') === 'sqlite'
            && $config->get('database.connections.sqlite.database') === ':memory:'
            && $config->get('database.connections.sqlite.url') === null;

        if (! $safe) {
            throw new RuntimeException(
                'Tests aborted: unsafe database configuration. '
                    . 'Expected SQLite in-memory database (:memory:). '
                    . 'No tests were allowed to run.'
            );
        }

        return $app;
    }
}
