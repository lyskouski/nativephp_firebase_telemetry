<?php

namespace Tercad\FirebaseTelemetry\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Tercad\FirebaseTelemetry\FirebaseTelemetryServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [FirebaseTelemetryServiceProvider::class];
    }
}
