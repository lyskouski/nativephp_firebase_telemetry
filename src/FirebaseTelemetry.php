<?php

namespace Tercad\FirebaseTelemetry;

use Closure;
use Illuminate\Support\Facades\Log;
use Native\Mobile\Testing\FakeBridge;
use Tercad\FirebaseTelemetry\Exceptions\InvalidTelemetryData;
use Tercad\FirebaseTelemetry\Support\AnalyticsRules;
use Tercad\FirebaseTelemetry\Support\Consent;
use Tercad\FirebaseTelemetry\Support\Event;
use Tercad\FirebaseTelemetry\Support\StackTrace;
use Throwable;

/**
 * PHP side of the Firebase Analytics and Crashlytics bridge.
 *
 * Every method is a no-op that returns false outside of the mobile runtime
 * (in a browser, a queue worker on a server, or a unit test without a
 * FakeBridge), so application code never has to guard its calls.
 */
class FirebaseTelemetry
{
    /** @var (Closure(string, Throwable): string)|null */
    protected ?Closure $redactor = null;

    /**
     * @param  array{strict?: bool, max_frames?: int}  $config
     */
    public function __construct(protected array $config = []) {}

    // =========================================================================
    // Collection and consent
    // =========================================================================

    /**
     * Turn data collection on or off. Collection is disabled by default in the
     * native manifests, so nothing is sent before this method is called.
     * Disabling Crashlytics also deletes reports cached on the device.
     */
    public function setCollectionEnabled(bool $analytics, bool $crashlytics): bool
    {
        return $this->call('FirebaseTelemetry.SetCollectionEnabled', [
            'analytics' => $analytics,
            'crashlytics' => $crashlytics,
        ]);
    }

    public function enable(): bool
    {
        return $this->setCollectionEnabled(analytics: true, crashlytics: true);
    }

    public function disable(): bool
    {
        return $this->setCollectionEnabled(analytics: false, crashlytics: false);
    }

    /**
     * Update Google Consent Mode v2 states.
     *
     * @param  array<string, bool>  $consent  keys from {@see Consent}
     */
    public function setConsent(array $consent): bool
    {
        $unknown = array_diff(array_keys($consent), Consent::TYPES);

        if ($unknown !== []) {
            return $this->reject('Unknown consent type(s): '.implode(', ', $unknown));
        }

        return $this->call('FirebaseTelemetry.SetConsent', array_map(fn ($granted) => (bool) $granted, $consent));
    }

    // =========================================================================
    // Analytics
    // =========================================================================

    /**
     * Log an Analytics event. The name and parameter keys must follow Firebase
     * rules (see {@see AnalyticsRules}); string values longer than 100
     * characters are truncated, booleans are sent as 0 / 1.
     *
     * @param  array<string, string|int|float|bool|null>  $parameters
     */
    public function logEvent(string $name, array $parameters = []): bool
    {
        try {
            AnalyticsRules::assertEventName($name);
            $parameters = AnalyticsRules::normalizeParameters($parameters);
        } catch (InvalidTelemetryData $e) {
            return $this->reject($e);
        }

        return $this->call('FirebaseTelemetry.LogEvent', [
            'name' => $name,
            'parameters' => (object) $parameters,
        ]);
    }

    /**
     * Log a screen view. WebView and NativePHP UI navigation does not change
     * native activities / view controllers, so Firebase cannot detect it.
     */
    public function logScreenView(string $screenName, ?string $screenClass = null): bool
    {
        return $this->logEvent(Event::SCREEN_VIEW, array_filter([
            Event::PARAM_SCREEN_NAME => $screenName,
            Event::PARAM_SCREEN_CLASS => $screenClass,
        ], fn ($value) => $value !== null));
    }

    /**
     * Set the user identifier for Analytics and Crashlytics. Use a random,
     * app-generated value, never an e-mail, a nickname, or an account ID.
     */
    public function setUserId(?string $id): bool
    {
        if ($id !== null && mb_strlen($id) > AnalyticsRules::MAX_USER_ID_LENGTH) {
            return $this->reject('User ID must not exceed '.AnalyticsRules::MAX_USER_ID_LENGTH.' characters');
        }

        return $this->call('FirebaseTelemetry.SetUserId', ['id' => $id]);
    }

    public function setUserProperty(string $name, ?string $value): bool
    {
        try {
            AnalyticsRules::assertUserPropertyName($name);
        } catch (InvalidTelemetryData $e) {
            return $this->reject($e);
        }

        return $this->call('FirebaseTelemetry.SetUserProperty', [
            'name' => $name,
            'value' => $value === null ? null : mb_substr($value, 0, AnalyticsRules::MAX_USER_PROPERTY_VALUE_LENGTH),
        ]);
    }

    /**
     * Delete Analytics data stored on the device and reset the app instance
     * ID, e.g. when the user withdraws consent.
     */
    public function resetAnalyticsData(): bool
    {
        return $this->call('FirebaseTelemetry.ResetAnalyticsData');
    }

    // =========================================================================
    // Crashlytics
    // =========================================================================

    /**
     * Record a PHP exception as a non-fatal Crashlytics issue. The PHP frames
     * become the issue's stack trace, so issues are grouped by where they were
     * thrown; previous exceptions are attached as breadcrumbs.
     *
     * @param  array<string, string|int|float|bool>  $customKeys
     */
    public function recordException(Throwable $e, array $customKeys = []): bool
    {
        try {
            for ($previous = $e->getPrevious(); $previous !== null; $previous = $previous->getPrevious()) {
                $this->log('Caused by '.$previous::class.': '.$this->message($previous));
            }

            if ($customKeys !== []) {
                $this->setCustomKeys($customKeys);
            }

            return $this->recordError(
                class: $e::class,
                message: $this->message($e),
                frames: StackTrace::fromThrowable($e, $this->basePath(), $this->config['max_frames'] ?? 64),
            );
        } catch (Throwable) {
            // Telemetry must never break the code path that reports an error.
            return false;
        }
    }

    /**
     * Record a non-fatal issue from raw data (e.g. a JavaScript error
     * forwarded from a WebView).
     *
     * @param  list<array{symbol: string, file: string, line: int}>  $frames
     */
    public function recordError(string $class, string $message, array $frames = []): bool
    {
        return $this->call('FirebaseTelemetry.RecordError', [
            'class' => $class,
            'message' => $message,
            'frames' => $frames,
        ]);
    }

    /**
     * Add a breadcrumb that is sent with the next crash or non-fatal report.
     */
    public function log(string $message): bool
    {
        return $this->call('FirebaseTelemetry.Log', ['message' => $message]);
    }

    /**
     * @param  array<string, string|int|float|bool>  $keys
     */
    public function setCustomKeys(array $keys): bool
    {
        return $this->call('FirebaseTelemetry.SetCustomKeys', ['keys' => (object) $keys]);
    }

    /**
     * Crash the application on purpose to verify the Crashlytics setup. The
     * report is sent on the next launch, and only if collection is enabled.
     */
    public function testCrash(): void
    {
        $this->call('FirebaseTelemetry.TestCrash');
    }

    /**
     * Rewrite exception messages before they leave the device, e.g. to strip
     * SQL bindings or user input.
     *
     * @param  Closure(string, Throwable): string  $redactor
     */
    public function redactUsing(?Closure $redactor): static
    {
        $this->redactor = $redactor;

        return $this;
    }

    // =========================================================================
    // Internals
    // =========================================================================

    /**
     * Whether a native bridge is available to receive calls.
     */
    public function isAvailable(): bool
    {
        if (! function_exists('nativephp_call')) {
            return false;
        }

        // On a developer machine nativephp_call() is a polyfill that relays to
        // a Jump session; inside a test suite only a FakeBridge may answer.
        if (function_exists('app') && app()->runningUnitTests()) {
            return class_exists(FakeBridge::class) && FakeBridge::current() !== null;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    protected function call(string $method, array $parameters = []): bool
    {
        if (! $this->isAvailable()) {
            return false;
        }

        $result = nativephp_call($method, json_encode((object) $parameters, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}');

        if ($result === null || $result === '') {
            return false;
        }

        $decoded = json_decode($result, true);

        return is_array($decoded) && ($decoded['status'] ?? null) !== 'error';
    }

    protected function reject(string|InvalidTelemetryData $error): bool
    {
        $exception = is_string($error) ? new InvalidTelemetryData($error) : $error;

        if ($this->config['strict'] ?? true) {
            throw $exception;
        }

        Log::warning('[firebase-telemetry] '.$exception->getMessage());

        return false;
    }

    protected function message(Throwable $e): string
    {
        $message = $e->getMessage();

        return $this->redactor ? ($this->redactor)($message, $e) : $message;
    }

    protected function basePath(): string
    {
        return function_exists('base_path') ? base_path() : '';
    }
}
