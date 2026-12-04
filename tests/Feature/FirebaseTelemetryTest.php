<?php

use Illuminate\Contracts\Debug\ExceptionHandler;
use Native\Mobile\Testing\FakeBridge;
use Tercad\FirebaseTelemetry\Exceptions\InvalidTelemetryData;
use Tercad\FirebaseTelemetry\Facades\FirebaseTelemetry;
use Tercad\FirebaseTelemetry\FirebaseTelemetry as Telemetry;
use Tercad\FirebaseTelemetry\Support\Consent;
use Tercad\FirebaseTelemetry\Support\Event;

beforeEach(function () {
    $this->bridge = FakeBridge::enable();
});

afterEach(function () {
    FakeBridge::disable();
});

it('does nothing in a test suite without a FakeBridge', function () {
    FakeBridge::disable();

    expect(FirebaseTelemetry::isAvailable())->toBeFalse()
        ->and(FirebaseTelemetry::logEvent('level_start'))->toBeFalse();
});

it('enables and disables collection', function () {
    $this->bridge->respondTo('FirebaseTelemetry.SetCollectionEnabled', fn (array $p) => $p);

    expect(FirebaseTelemetry::setCollectionEnabled(analytics: false, crashlytics: true))->toBeTrue();
    $this->bridge->assertTelemetryCollection(analytics: false, crashlytics: true);

    FirebaseTelemetry::enable();
    $this->bridge->assertTelemetryCollection(analytics: true, crashlytics: true);

    FirebaseTelemetry::disable();
    $this->bridge->assertTelemetryCollection(analytics: false, crashlytics: false);
});

it('reports a native error response as failure', function () {
    $this->bridge->respondTo('FirebaseTelemetry.LogEvent', ['status' => 'error', 'code' => 'X', 'message' => 'boom']);

    expect(FirebaseTelemetry::logEvent('level_start'))->toBeFalse();
});

it('logs an event with normalized parameters', function () {
    FirebaseTelemetry::logEvent(Event::LEVEL_END, [
        Event::PARAM_LEVEL_NAME => str_repeat('a', 150),
        Event::PARAM_SUCCESS => true,
        Event::PARAM_SCORE => 12.5,
        'skipped' => null,
    ]);

    $this->bridge->assertTelemetryEventLogged(Event::LEVEL_END, [
        'level_name' => str_repeat('a', 100),
        'success' => 1,
        'score' => 12.5,
    ]);
});

it('logs a screen view', function () {
    FirebaseTelemetry::logScreenView('forum');

    $this->bridge->assertTelemetryEventLogged('screen_view', ['screen_name' => 'forum'])
        ->assertTelemetryEventNotLogged('level_start');
});

it('rejects invalid event names in strict mode', function (string $name) {
    FirebaseTelemetry::logEvent($name);
})->with([
    'reserved event' => 'session_start',
    'reserved prefix' => 'firebase_custom',
    'invalid characters' => 'level-start',
    'leading digit' => '1st_level',
    'too long' => str_repeat('a', 41),
])->throws(InvalidTelemetryData::class);

it('rejects too many parameters', function () {
    FirebaseTelemetry::logEvent('custom', array_fill_keys(array_map(fn ($i) => "p{$i}", range(1, 26)), 1));
})->throws(InvalidTelemetryData::class);

it('drops invalid events with a warning in non-strict mode', function () {
    config()->set('firebase-telemetry.strict', false);
    app()->forgetInstance(Telemetry::class);
    FirebaseTelemetry::clearResolvedInstances();

    expect(FirebaseTelemetry::logEvent('error'))->toBeFalse();
    $this->bridge->assertNotCalled('FirebaseTelemetry.LogEvent');
});

it('sets consent and rejects unknown types', function () {
    FirebaseTelemetry::setConsent([Consent::ANALYTICS_STORAGE => true, Consent::AD_STORAGE => false]);

    $this->bridge->assertCalled('FirebaseTelemetry.SetConsent', fn (array $p) => $p === [
        'analytics_storage' => true,
        'ad_storage' => false,
    ]);

    expect(fn () => FirebaseTelemetry::setConsent(['marketing' => true]))->toThrow(InvalidTelemetryData::class);
});

it('sets the user id and user properties', function () {
    FirebaseTelemetry::setUserId('0b6f3c9e');
    FirebaseTelemetry::setUserId(null);
    FirebaseTelemetry::setUserProperty('clan', str_repeat('x', 50));

    $this->bridge
        ->assertCalledTimes('FirebaseTelemetry.SetUserId', 2)
        ->assertCalled('FirebaseTelemetry.SetUserId', fn (array $p) => $p['id'] === null)
        ->assertCalled('FirebaseTelemetry.SetUserProperty', fn (array $p) => $p['value'] === str_repeat('x', 36));

    expect(fn () => FirebaseTelemetry::setUserProperty('user_id', 'x'))->toThrow(InvalidTelemetryData::class);
});

it('records an exception with PHP frames relative to the base path', function () {
    $previous = new LogicException('root cause');
    $exception = new RuntimeException('Parser failed', 0, $previous);

    FirebaseTelemetry::recordException($exception, ['screen' => 'forum']);

    $this->bridge
        ->assertCalled('FirebaseTelemetry.Log', fn (array $p) => $p['message'] === 'Caused by LogicException: root cause')
        ->assertCalled('FirebaseTelemetry.SetCustomKeys', fn (array $p) => $p['keys'] === ['screen' => 'forum'])
        ->assertTelemetryErrorRecorded(RuntimeException::class);

    $params = $this->bridge->callsTo('FirebaseTelemetry.RecordError')[0]['params'];

    expect($params['message'])->toBe('Parser failed')
        ->and($params['frames'][0])->toMatchArray(['line' => $exception->getLine()])
        ->and($params['frames'][0]['file'])->toEndWith('FirebaseTelemetryTest.php')
        ->and(count($params['frames']))->toBeLessThanOrEqual(64);
});

it('redacts exception messages', function () {
    FirebaseTelemetry::redactUsing(fn (string $message) => preg_replace('/\d+/', '?', $message));

    FirebaseTelemetry::recordException(new RuntimeException('user 42 not found'));

    $this->bridge->assertCalled('FirebaseTelemetry.RecordError', fn (array $p) => $p['message'] === 'user ? not found');
});

it('forwards reported exceptions to Crashlytics', function () {
    app(ExceptionHandler::class)->report(new DomainException('reported'));

    $this->bridge->assertTelemetryErrorRecorded(DomainException::class);
});
