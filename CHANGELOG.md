# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project adheres to [Semantic Versioning](https://semver.org/).


## v1.0.2

### Fixed
- iOS build failing in `pod install`: the `FirebaseAnalytics` and
  `FirebaseCrashlytics` pods required `~> 13.0`, a version that does not exist;
  they now require `~> 12.0` (12.19.0 at the time of writing, iOS 15+).


## v1.0.1

### Fixed
- Android build failing with "Module was compiled with an incompatible version
  of Kotlin" on NativePHP Mobile v4, whose generated project compiles with
  Kotlin 2.0: the Firebase BoM is pinned to 34.10.0, the last one whose
  `play-services-measurement` libraries carry Kotlin 2.1 metadata
  (35.x ships 2.4, 34.11+ ships 2.2).


## v1.0.0

### Added
- Firebase Analytics: events with Firebase rule validation, screen views,
  user ID, user properties, data reset, and Google Consent Mode v2.
- Firebase Crashlytics: non-fatal issues from PHP exceptions with PHP frames,
  breadcrumbs, custom keys, automatic reporting through Laravel's exception
  handler, message redaction, and a test crash.
- Collection disabled by default on Android and iOS; disabling Crashlytics
  deletes unsent reports.
- `post_build` hook uploading iOS dSYM files to Crashlytics.
- JavaScript client for WebView pages with a global error handler.
- FakeBridge test macros for application test suites.
