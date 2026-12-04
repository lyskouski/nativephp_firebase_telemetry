<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->buildPath = sys_get_temp_dir().'/firebase-telemetry-'.uniqid();
    File::ensureDirectoryExists($this->buildPath);
});

afterEach(function () {
    File::deleteDirectory($this->buildPath);
});

function runHook(string $platform, string $buildPath, bool $release = true): int
{
    return test()->artisan('nativephp:firebase-telemetry:upload-symbols', [
        '--platform' => $platform,
        '--build-path' => $buildPath,
        '--config' => json_encode(['release' => $release]),
    ])->run();
}

it('does nothing for Android builds', function () {
    expect(runHook('android', $this->buildPath))->toBe(0);
});

it('skips debug builds by default', function () {
    $this->artisan('nativephp:firebase-telemetry:upload-symbols', [
        '--platform' => 'ios',
        '--build-path' => $this->buildPath,
        '--config' => json_encode(['release' => false]),
    ])->expectsOutputToContain('skipped')->assertExitCode(0);
});

it('warns without failing the build when the uploader is missing', function () {
    $this->artisan('nativephp:firebase-telemetry:upload-symbols', [
        '--platform' => 'ios',
        '--build-path' => $this->buildPath,
        '--config' => json_encode(['release' => true]),
    ])->expectsOutputToContain('uploader not found')->assertExitCode(0);
});

it('fails the build on upload errors when configured', function () {
    config()->set('firebase-telemetry.fail_on_upload_error', true);

    expect(runHook('ios', $this->buildPath))->toBe(1);
});

it('uploads the archived dSYMs with the project plist', function () {
    $tool = $this->buildPath.'/Pods/FirebaseCrashlytics/upload-symbols';
    $log = $this->buildPath.'/args.log';
    File::ensureDirectoryExists(dirname($tool));
    File::put($tool, "#!/bin/sh\necho \"\$@\" > {$log}\n");
    chmod($tool, 0755);
    File::ensureDirectoryExists($this->buildPath.'/NativePHP');
    File::put($this->buildPath.'/NativePHP/GoogleService-Info.plist', '<plist/>');
    File::ensureDirectoryExists($this->buildPath.'/build/NativePHP.xcarchive/dSYMs/NativePHP.app.dSYM');

    expect(runHook('ios', $this->buildPath))->toBe(0)
        ->and(File::get($log))
        ->toContain('-gsp '.$this->buildPath.'/NativePHP/GoogleService-Info.plist -p ios')
        ->toContain('NativePHP.xcarchive/dSYMs/NativePHP.app.dSYM');
})->skipOnWindows();
