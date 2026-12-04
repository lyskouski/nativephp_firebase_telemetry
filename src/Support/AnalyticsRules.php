<?php

namespace Tercad\FirebaseTelemetry\Support;

use Tercad\FirebaseTelemetry\Exceptions\InvalidTelemetryData;

/**
 * Firebase Analytics naming rules and limits. The SDK drops invalid events
 * silently on the device, so they are checked before crossing the bridge.
 *
 * @see https://support.google.com/analytics/answer/9267744
 */
final class AnalyticsRules
{
    public const MAX_EVENT_NAME_LENGTH = 40;

    public const MAX_PARAMETERS = 25;

    public const MAX_PARAMETER_NAME_LENGTH = 40;

    public const MAX_PARAMETER_VALUE_LENGTH = 100;

    public const MAX_USER_PROPERTY_NAME_LENGTH = 24;

    public const MAX_USER_PROPERTY_VALUE_LENGTH = 36;

    public const MAX_USER_ID_LENGTH = 256;

    public const RESERVED_PREFIXES = ['firebase_', 'google_', 'ga_'];

    public const RESERVED_EVENTS = [
        'ad_activeview', 'ad_click', 'ad_exposure', 'ad_query', 'ad_reward', 'adunit_exposure',
        'app_background', 'app_clear_data', 'app_exception', 'app_remove', 'app_store_refund',
        'app_store_subscription_cancel', 'app_store_subscription_convert', 'app_store_subscription_renew',
        'app_update', 'app_upgrade', 'dynamic_link_app_open', 'dynamic_link_app_update',
        'dynamic_link_first_open', 'error', 'first_open', 'first_visit', 'in_app_purchase',
        'notification_dismiss', 'notification_foreground', 'notification_open', 'notification_receive',
        'os_update', 'session_start', 'session_start_with_rollout', 'user_engagement',
    ];

    public const RESERVED_USER_PROPERTIES = ['first_open_time', 'last_deep_link_referrer', 'user_id'];

    private const NAME_PATTERN = '/^[A-Za-z][A-Za-z0-9_]*$/';

    public static function assertEventName(string $name): void
    {
        self::assertName('Event name', $name, self::MAX_EVENT_NAME_LENGTH);

        if (in_array($name, self::RESERVED_EVENTS, true)) {
            throw new InvalidTelemetryData("Event name '{$name}' is reserved by Firebase");
        }
    }

    public static function assertUserPropertyName(string $name): void
    {
        self::assertName('User property', $name, self::MAX_USER_PROPERTY_NAME_LENGTH);

        if (in_array($name, self::RESERVED_USER_PROPERTIES, true)) {
            throw new InvalidTelemetryData("User property '{$name}' is reserved by Firebase");
        }
    }

    /**
     * Validate parameter keys and convert values to types both SDKs accept:
     * strings (truncated), integers, and floats. Null values are dropped.
     *
     * @param  array<array-key, mixed>  $parameters
     * @return array<string, string|int|float>
     */
    public static function normalizeParameters(array $parameters): array
    {
        $parameters = array_filter($parameters, fn ($value) => $value !== null);

        if (count($parameters) > self::MAX_PARAMETERS) {
            throw new InvalidTelemetryData('An event may carry at most '.self::MAX_PARAMETERS.' parameters');
        }

        $normalized = [];

        foreach ($parameters as $key => $value) {
            if (! is_string($key)) {
                throw new InvalidTelemetryData('Event parameters must be an associative array');
            }

            self::assertName('Parameter', $key, self::MAX_PARAMETER_NAME_LENGTH);

            $normalized[$key] = match (true) {
                is_bool($value) => (int) $value,
                is_int($value), is_float($value) => $value,
                is_string($value) => mb_substr($value, 0, self::MAX_PARAMETER_VALUE_LENGTH),
                $value instanceof \Stringable => mb_substr((string) $value, 0, self::MAX_PARAMETER_VALUE_LENGTH),
                $value instanceof \BackedEnum => is_string($value->value)
                    ? mb_substr($value->value, 0, self::MAX_PARAMETER_VALUE_LENGTH)
                    : $value->value,
                default => throw new InvalidTelemetryData(
                    "Parameter '{$key}' must be a string, number, or boolean, ".get_debug_type($value).' given'
                ),
            };
        }

        return $normalized;
    }

    private static function assertName(string $kind, string $name, int $maxLength): void
    {
        if (! preg_match(self::NAME_PATTERN, $name)) {
            throw new InvalidTelemetryData(
                "{$kind} '{$name}' must start with a letter and contain only letters, digits, and underscores"
            );
        }

        if (strlen($name) > $maxLength) {
            throw new InvalidTelemetryData("{$kind} '{$name}' must not exceed {$maxLength} characters");
        }

        foreach (self::RESERVED_PREFIXES as $prefix) {
            if (str_starts_with($name, $prefix)) {
                throw new InvalidTelemetryData("{$kind} '{$name}' uses the reserved prefix '{$prefix}'");
            }
        }
    }
}
