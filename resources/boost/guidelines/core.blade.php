## tercad/nativephp-firebase-telemetry

Firebase Analytics and Crashlytics for NativePHP Mobile. Collection is disabled until the app enables it.

### Rules

- Call `FirebaseTelemetry::setCollectionEnabled()` only after user consent, and again on every app start.
- Never pass e-mails, nicknames, account IDs, or free text as user IDs, event parameters, or custom keys.
- Use the constants in `Tercad\FirebaseTelemetry\Support\Event` for event and parameter names.
- Call `FirebaseTelemetry::logScreenView()` on navigation: Firebase cannot detect NativePHP or WebView screens.
- Do not wrap calls in `function_exists('nativephp_call')`: the plugin already checks for it.

### Usage

@verbatim
<code-snippet name="Consent and events" lang="php">
use Tercad\FirebaseTelemetry\Facades\FirebaseTelemetry;
use Tercad\FirebaseTelemetry\Support\Event;

FirebaseTelemetry::setCollectionEnabled(analytics: true, crashlytics: true);
FirebaseTelemetry::logScreenView('settings');
FirebaseTelemetry::logEvent(Event::LEVEL_UP, [Event::PARAM_LEVEL => 5]);
</code-snippet>

<code-snippet name="Errors" lang="php">
// Reported exceptions are forwarded automatically (config: firebase-telemetry.report_exceptions).
FirebaseTelemetry::recordException($e, ['screen' => 'forum']);
FirebaseTelemetry::log('breadcrumb');
</code-snippet>

<code-snippet name="Tests" lang="php">
$bridge = \Native\Mobile\Testing\FakeBridge::enable();
// ...
$bridge->assertTelemetryEventLogged('screen_view', ['screen_name' => 'settings']);
</code-snippet>
@endverbatim
