<?php

namespace Tercad\FirebaseTelemetry;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\ServiceProvider;
use Native\Mobile\Testing\FakeBridge;
use PHPUnit\Framework\Assert;
use Tercad\FirebaseTelemetry\Commands\UploadSymbolsCommand;
use Throwable;

class FirebaseTelemetryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/firebase-telemetry.php', 'firebase-telemetry');

        $this->app->singleton(FirebaseTelemetry::class, fn ($app) => new FirebaseTelemetry(
            (array) $app['config']->get('firebase-telemetry', [])
        ));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/firebase-telemetry.php' => config_path('firebase-telemetry.php'),
            ], 'firebase-telemetry-config');

            $this->commands([UploadSymbolsCommand::class]);
        }

        if ($this->app['config']->get('firebase-telemetry.report_exceptions', true)) {
            $this->callAfterResolving(ExceptionHandler::class, function ($handler): void {
                if (method_exists($handler, 'reportable')) {
                    // Returning nothing keeps Laravel's own reporting (logs) intact.
                    $handler->reportable(function (Throwable $e): void {
                        $this->app->make(FirebaseTelemetry::class)->recordException($e);
                    });
                }
            });
        }

        if (class_exists(FakeBridge::class)) {
            $this->registerTestingMacros();
        }
    }

    /**
     * Teach the NativePHP FakeBridge this plugin's vocabulary, so application
     * tests assert in domain terms instead of raw bridge method names.
     */
    protected function registerTestingMacros(): void
    {
        FakeBridge::macro('assertTelemetryEventLogged', function (string $name, ?array $parameters = null): FakeBridge {
            /** @var FakeBridge $this */
            return $this->assertCalled('FirebaseTelemetry.LogEvent', fn (array $params): bool => ($params['name'] ?? null) === $name
                && ($parameters === null || ($params['parameters'] ?? []) == $parameters));
        });

        FakeBridge::macro('assertTelemetryEventNotLogged', function (string $name): FakeBridge {
            /** @var FakeBridge $this */
            $calls = array_filter($this->callsTo('FirebaseTelemetry.LogEvent'), fn (array $call): bool => ($call['params']['name'] ?? null) === $name);
            Assert::assertEmpty($calls, "Telemetry event [{$name}] was logged unexpectedly.");

            return $this;
        });

        FakeBridge::macro('assertTelemetryCollection', function (bool $analytics, bool $crashlytics): FakeBridge {
            /** @var FakeBridge $this */
            $calls = $this->callsTo('FirebaseTelemetry.SetCollectionEnabled');
            $last = $calls === [] ? null : end($calls)['params'];
            Assert::assertNotNull($last, 'Telemetry collection was never configured.');
            Assert::assertSame(
                ['analytics' => $analytics, 'crashlytics' => $crashlytics],
                ['analytics' => $last['analytics'] ?? null, 'crashlytics' => $last['crashlytics'] ?? null],
                'Telemetry collection state does not match.'
            );

            return $this;
        });

        FakeBridge::macro('assertTelemetryErrorRecorded', function (?string $class = null): FakeBridge {
            /** @var FakeBridge $this */
            return $this->assertCalled('FirebaseTelemetry.RecordError', fn (array $params): bool => $class === null || ($params['class'] ?? null) === $class);
        });
    }
}
