<?php

use Tercad\FirebaseTelemetry\Support\StackTrace;

final class StackTraceFixture
{
    public function fail(): never
    {
        throw new RuntimeException('fixture');
    }
}

it('starts with the throw site inside the throwing method', function () {
    try {
        (new StackTraceFixture)->fail();
    } catch (RuntimeException $e) {
        $frames = StackTrace::fromThrowable($e, dirname(__DIR__, 2));
    }

    expect($frames[0])->toBe([
        'symbol' => 'StackTraceFixture->fail',
        'file' => 'tests/Unit/StackTraceTest.php',
        'line' => 9,
    ])->and($frames[1]['line'])->toBe(15);
});

it('limits the number of frames', function () {
    $frames = StackTrace::fromThrowable(new RuntimeException('x'), '', 3);

    expect($frames)->toHaveCount(3);
});
