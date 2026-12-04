<?php

namespace Tercad\FirebaseTelemetry\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool setCollectionEnabled(bool $analytics, bool $crashlytics)
 * @method static bool enable()
 * @method static bool disable()
 * @method static bool setConsent(array<string, bool> $consent)
 * @method static bool logEvent(string $name, array<string, string|int|float|bool|null> $parameters = [])
 * @method static bool logScreenView(string $screenName, ?string $screenClass = null)
 * @method static bool setUserId(?string $id)
 * @method static bool setUserProperty(string $name, ?string $value)
 * @method static bool resetAnalyticsData()
 * @method static bool recordException(\Throwable $e, array<string, string|int|float|bool> $customKeys = [])
 * @method static bool recordError(string $class, string $message, array<int, array{symbol: string, file: string, line: int}> $frames = [])
 * @method static bool log(string $message)
 * @method static bool setCustomKeys(array<string, string|int|float|bool> $keys)
 * @method static void testCrash()
 * @method static \Tercad\FirebaseTelemetry\FirebaseTelemetry redactUsing(?\Closure $redactor)
 * @method static bool isAvailable()
 *
 * @see \Tercad\FirebaseTelemetry\FirebaseTelemetry
 */
class FirebaseTelemetry extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Tercad\FirebaseTelemetry\FirebaseTelemetry::class;
    }
}
