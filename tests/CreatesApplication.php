<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use RuntimeException;

trait CreatesApplication
{
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        $db = strtolower((string) $app['db']->connection()->getDatabaseName());
        if ($db === '' || !str_contains($db, 'test')) {
            throw new RuntimeException("Refusing to run tests against database '{$db}'. Use a database whose name contains 'test'.");
        }

        return $app;
    }
}
