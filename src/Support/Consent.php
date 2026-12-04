<?php

namespace Tercad\FirebaseTelemetry\Support;

use Tercad\FirebaseTelemetry\FirebaseTelemetry;

/**
 * Google Consent Mode v2 types accepted by {@see FirebaseTelemetry::setConsent()}.
 * Ad-related types are denied by default in the plugin manifest.
 */
final class Consent
{
    public const ANALYTICS_STORAGE = 'analytics_storage';

    public const AD_STORAGE = 'ad_storage';

    public const AD_USER_DATA = 'ad_user_data';

    public const AD_PERSONALIZATION = 'ad_personalization';

    public const TYPES = [
        self::ANALYTICS_STORAGE,
        self::AD_STORAGE,
        self::AD_USER_DATA,
        self::AD_PERSONALIZATION,
    ];
}
