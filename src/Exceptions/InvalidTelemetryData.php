<?php

namespace Tercad\FirebaseTelemetry\Exceptions;

use InvalidArgumentException;

/**
 * Thrown in strict mode when an event, parameter, or user property violates
 * Firebase naming rules. In non-strict mode the call is logged and dropped.
 */
class InvalidTelemetryData extends InvalidArgumentException {}
