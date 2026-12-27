<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase drops every table, so refuse to run against anything but a test database.
     * This runs before any testing trait is set up.
     */
    protected function setUpTraits()
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');

        if (! str_ends_with($database, '_testing')) {
            throw new RuntimeException("Refusing to test against non-test database [{$database}]. Run `php artisan config:clear`.");
        }

        return parent::setUpTraits();
    }
}
