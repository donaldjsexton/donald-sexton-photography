<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // CI runs tests before the frontend build, so there is no Vite manifest.
        $this->withoutVite();
        // CI uses a file cache store; clear it so rate limiters don't leak between tests.
        \Illuminate\Support\Facades\Cache::flush();
    }
}
