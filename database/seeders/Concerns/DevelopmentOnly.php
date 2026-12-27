<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

/**
 * Demo accounts share a known password, so nothing built on them may reach a real server.
 */
trait DevelopmentOnly
{
    private function assertDevelopment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(static::class.' creates development data and runs only when APP_ENV is local or testing.');
        }
    }
}
