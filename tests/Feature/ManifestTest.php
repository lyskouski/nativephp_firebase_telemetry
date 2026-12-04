<?php

use Native\Mobile\Plugins\PluginManifest;

it('has a manifest NativePHP accepts', function () {
    $manifest = PluginManifest::fromFile(__DIR__.'/../../nativephp.json');

    expect($manifest->namespace)->toBe('FirebaseTelemetry')
        ->and($manifest->bridgeFunctions)->not->toBeEmpty();
});

it('implements every bridge function on both platforms', function () {
    $manifest = json_decode(file_get_contents(__DIR__.'/../../nativephp.json'), true);
    $kotlin = file_get_contents(__DIR__.'/../../resources/android/FirebaseTelemetryFunctions.kt');
    $swift = file_get_contents(__DIR__.'/../../resources/ios/FirebaseTelemetryFunctions.swift');

    foreach ($manifest['bridge_functions'] as $function) {
        $class = substr($function['ios'], strrpos($function['ios'], '.') + 1);

        expect($function['name'])->toBe('FirebaseTelemetry.'.$class)
            ->and($function['android'])->toEndWith('.FirebaseTelemetryFunctions.'.$class)
            ->and($kotlin)->toContain("class {$class}(private val context: Context) : BridgeFunction")
            ->and($swift)->toContain("class {$class}: BridgeFunction");
    }
});

it('keeps collection disabled by default on both platforms', function () {
    $manifest = json_decode(file_get_contents(__DIR__.'/../../nativephp.json'), true);
    $metaData = array_column($manifest['android']['meta_data'], 'value', 'name');

    expect($metaData['firebase_analytics_collection_enabled'])->toBeFalse()
        ->and($metaData['firebase_crashlytics_collection_enabled'])->toBeFalse()
        ->and($manifest['ios']['info_plist']['FIREBASE_ANALYTICS_COLLECTION_ENABLED'])->toBeFalse()
        ->and($manifest['ios']['info_plist']['FirebaseCrashlyticsCollectionEnabled'])->toBeFalse();
});
