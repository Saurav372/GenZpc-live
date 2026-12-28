<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $db = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.$db.database");
        if (! ($db === 'sqlite' && $database === ':memory:') && ! ($db === 'mariadb' && $database === 'genzpc_test')) {
            throw new \RuntimeException('Tests require isolated in-memory SQLite or genzpc_test MariaDB.');
        }

        return $app;
    }
}
