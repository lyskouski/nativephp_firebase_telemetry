<?php

namespace Tercad\FirebaseTelemetry\Support;

/**
 * Recommended Firebase event and parameter names. Prefer them to custom
 * names: Google Analytics reports and audiences understand them out of the box.
 *
 * @see https://developers.google.com/analytics/devguides/collection/ga4/reference/events
 */
final class Event
{
    public const SCREEN_VIEW = 'screen_view';

    public const LOGIN = 'login';

    public const SIGN_UP = 'sign_up';

    public const SEARCH = 'search';

    public const SELECT_CONTENT = 'select_content';

    public const SHARE = 'share';

    public const TUTORIAL_BEGIN = 'tutorial_begin';

    public const TUTORIAL_COMPLETE = 'tutorial_complete';

    public const LEVEL_START = 'level_start';

    public const LEVEL_END = 'level_end';

    public const LEVEL_UP = 'level_up';

    public const POST_SCORE = 'post_score';

    public const UNLOCK_ACHIEVEMENT = 'unlock_achievement';

    public const EARN_VIRTUAL_CURRENCY = 'earn_virtual_currency';

    public const SPEND_VIRTUAL_CURRENCY = 'spend_virtual_currency';

    public const PARAM_SCREEN_NAME = 'screen_name';

    public const PARAM_SCREEN_CLASS = 'screen_class';

    public const PARAM_METHOD = 'method';

    public const PARAM_CONTENT_TYPE = 'content_type';

    public const PARAM_ITEM_ID = 'item_id';

    public const PARAM_SEARCH_TERM = 'search_term';

    public const PARAM_LEVEL = 'level';

    public const PARAM_LEVEL_NAME = 'level_name';

    public const PARAM_SUCCESS = 'success';

    public const PARAM_SCORE = 'score';

    public const PARAM_VALUE = 'value';

    public const PARAM_VIRTUAL_CURRENCY_NAME = 'virtual_currency_name';

    public const PARAM_ACHIEVEMENT_ID = 'achievement_id';
}
