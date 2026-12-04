# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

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
