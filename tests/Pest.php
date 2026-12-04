<?php

use Tercad\FirebaseTelemetry\Tests\TestCase;

/*
 * The nativephp_call() polyfill consults FakeBridge before falling through to
 * the Jump TCP relay, which makes the PHP wrapper testable in-process.
 */
require_once __DIR__.'/../vendor/nativephp/mobile/src/jump_bridge_functions.php';

uses(TestCase::class)->in('Feature', 'Unit');
