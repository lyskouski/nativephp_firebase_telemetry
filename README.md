# NativePHP Firebase Telemetry

Firebase **Analytics** and **Crashlytics** for [NativePHP Mobile](https://nativephp.com/docs/mobile) v4 apps,
with consent-first defaults.

- Nothing is collected until your app enables it at runtime.
- PHP exceptions become Crashlytics issues with **PHP stack frames**, grouped by where they were thrown.
- WebView JavaScript errors can be forwarded too.
- Analytics events are checked against Firebase naming rules before they reach the device, where invalid events would otherwise be dropped without a warning.
- iOS dSYM files are uploaded after each release build.

The official NativePHP `firebase` plugin covers push notifications. This plugin can be installed next to it.

## Requirements

- PHP 8.3+, Laravel 11–13, `nativephp/mobile` ^4.0
- Android API 24+, iOS 15+
- Android dependencies use the Firebase BoM 34.10.0: newer BoMs ship libraries compiled with Kotlin 2.2+, which the
  Kotlin 2.0 compiler of the NativePHP v4 Android project cannot read
- A Firebase project with an Android app and/or an iOS app registered for your `NATIVEPHP_APP_ID`

## Installation

```bash
composer require tercad/nativephp-firebase-telemetry

# First time only: create app/Providers/NativeServiceProvider.php
php artisan vendor:publish --tag=nativephp-plugins-provider

php artisan native:plugin:register tercad/nativephp-firebase-telemetry
php artisan native:plugin:list
```

Download the Firebase configuration files from the Firebase console and put them in the project root
(or in a `firebase/` folder):

```
google-services.json        # Android
GoogleService-Info.plist    # iOS
```

They are copied into the generated native projects on every build. The build fails early if the file for
the target platform is missing. Keep them out of public repositories: add them to `.gitignore`, and restore them in
CI from base64-encoded secrets.

Optionally publish the config:

```bash
php artisan vendor:publish --tag=firebase-telemetry-config
```

## Consent first

Collection is **disabled** in the Android manifest and the iOS `Info.plist`. Ad-related Consent Mode signals
are denied by default, and advertising ID collection is off on Android. Enable collection only after the user agrees, and
apply the stored choice again on every start, e.g. in `NativeServiceProvider::boot()`:

```php
use Tercad\FirebaseTelemetry\Facades\FirebaseTelemetry;
use Tercad\FirebaseTelemetry\Support\Consent;

FirebaseTelemetry::setCollectionEnabled(analytics: $userAgreed && $isAdult, crashlytics: $userAgreed);

FirebaseTelemetry::setConsent([
    Consent::ANALYTICS_STORAGE => true,
    Consent::AD_STORAGE => false,
]);
```

Disabling Crashlytics also deletes crash reports cached on the device. `FirebaseTelemetry::resetAnalyticsData()`
clears Analytics data when consent is withdrawn.

## Analytics

```php
use Tercad\FirebaseTelemetry\Support\Event;

FirebaseTelemetry::logScreenView('forum');

FirebaseTelemetry::logEvent(Event::LEVEL_END, [
    Event::PARAM_LEVEL_NAME => 'citadel',
    Event::PARAM_SUCCESS => true,     // sent as 1
]);

FirebaseTelemetry::setUserId($randomInstallUuid); // never an e-mail or account name
FirebaseTelemetry::setUserProperty('theme', 'dark');
```

NativePHP UI and WebView navigation do not change native activities or view controllers, so Firebase cannot track
screens automatically. Call `logScreenView()` yourself.

Names are validated against the Firebase rules: letters, digits and underscores, 40 characters at most,
no reserved names or `firebase_` / `google_` / `ga_` prefixes, and at most 25 parameters. In strict mode (the default)
an invalid name throws `InvalidTelemetryData`. With `FIREBASE_TELEMETRY_STRICT=false` the call is logged and
dropped. String values longer than 100 characters are truncated.

## Crashlytics

Every exception that Laravel reports is forwarded as a non-fatal issue (`report_exceptions`, enabled by
default). Exceptions in `dontReport` are skipped. You can also report manually:

```php
FirebaseTelemetry::recordException($e, ['screen' => 'forum']);
FirebaseTelemetry::log('Opened the citadel map');   // breadcrumb
FirebaseTelemetry::setCustomKeys(['server' => 'eu-1']);
```

File paths are reported relative to the app's base path, so the same frame reads the same on every device.
To remove personal data from messages before they leave the device:

```php
FirebaseTelemetry::redactUsing(fn (string $message, Throwable $e) => preg_replace('/\d{3,}/', '***', $message));
```

To check the setup, enable collection, call `FirebaseTelemetry::testCrash()`, and start the app again. The report
is sent on the next launch.

### iOS symbol upload

After an iOS build, the `post_build` hook runs `nativephp:firebase-telemetry:upload-symbols`, which uploads the dSYM
files with the uploader bundled in the `FirebaseCrashlytics` pod. By default this happens only for release builds.
Set `FIREBASE_TELEMETRY_UPLOAD_SYMBOLS` to `always` to upload for every build, or to `never` to turn the upload off.
A failed upload prints a warning. Set `FIREBASE_TELEMETRY_FAIL_ON_UPLOAD_ERROR=true` to make it fail the build instead.

On Android, the Crashlytics Gradle plugin uploads the R8 mapping files itself.

## WebView JavaScript

```js
import { firebaseTelemetry } from '../../vendor/tercad/nativephp-firebase-telemetry/resources/js/firebaseTelemetry.js';

firebaseTelemetry.installErrorHandler();   // uncaught errors + unhandled rejections
firebaseTelemetry.logScreenView('forum');
```

## Testing your app

Outside a device every method is a no-op that returns `false`. Inside a test suite, calls reach only a NativePHP
`FakeBridge`. The plugin adds assertions to it:

```php
use Native\Mobile\Testing\FakeBridge;

$bridge = FakeBridge::enable();

// ... exercise your code ...

$bridge->assertTelemetryCollection(analytics: false, crashlytics: true)
    ->assertTelemetryEventLogged('screen_view', ['screen_name' => 'forum'])
    ->assertTelemetryEventNotLogged('level_start')
    ->assertTelemetryErrorRecorded(RuntimeException::class);
```

## Verifying events

Analytics sends events in batches about once an hour. To see them in real time in the Firebase **DebugView**:

```bash
# Android
adb shell setprop debug.firebase.analytics.app <your.app.id>
# iOS: add the launch argument -FIRDebugEnabled to the Xcode scheme
```

## Store disclosures

Declare the collected data in the Google Play **Data safety** form and the App Store **App Privacy** section.
The Firebase SDKs ship their own iOS privacy manifests.


## Support (Sponsorship)

As an open-source project, any help is greatly appreciated. Financial support would serve as
an investment in the continuous evolution and improvement of the application. So, if you'd like to 
contribute financially towards the efforts, please consider these options:

* [Github Sponsorship](https://github.com/users/lyskouski/sponsorship)
* [Paypal](https://www.paypal.me/terCAD)
* [Patreon](https://www.patreon.com/terCAD)
* [Donorbox](https://donorbox.org/tercad)

Or, [buy a :coffee:](https://www.buymeacoffee.com/lyskouski).

## License

MIT

