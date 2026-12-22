<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Creates the application and refuses to continue unless the default database
     * connection points at a dedicated test database.
     *
     * The check runs before traits such as RefreshDatabase touch the database, so a
     * misconfigured environment can never wipe development or production data.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = (string) $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_testing')) {
            throw new RuntimeException(sprintf(
                'Refusing to run tests against database "%s": the name must end in "_testing". Check phpunit.xml and your environment.',
                $database,
            ));
        }

        return $app;
    }
}
