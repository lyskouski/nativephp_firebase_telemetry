<?php

namespace Tercad\FirebaseTelemetry\Support;

use Throwable;

/**
 * Converts a PHP exception into the frame format expected by Crashlytics
 * (StackTraceElement on Android, StackFrame on iOS).
 */
final class StackTrace
{
    /**
     * @return list<array{symbol: string, file: string, line: int}>
     */
    public static function fromThrowable(Throwable $e, string $basePath = '', int $maxFrames = 64): array
    {
        $trace = $e->getTrace();

        // The throw site is not part of getTrace(): it is the location of the
        // first frame, executed inside the function named by $trace[0].
        $frames = [[
            'symbol' => isset($trace[0]) ? self::symbol($trace[0]) : '{main}',
            'file' => self::relative($e->getFile(), $basePath),
            'line' => $e->getLine(),
        ]];

        foreach ($trace as $index => $frame) {
            $caller = $trace[$index + 1] ?? null;

            $frames[] = [
                'symbol' => $caller !== null ? self::symbol($caller) : '{main}',
                'file' => self::relative($frame['file'] ?? '[internal]', $basePath),
                'line' => (int) ($frame['line'] ?? 0),
            ];
        }

        return array_slice($frames, 0, max(1, $maxFrames));
    }

    /**
     * @param  array<string, mixed>  $frame
     */
    private static function symbol(array $frame): string
    {
        $function = (string) ($frame['function'] ?? '{closure}');

        return isset($frame['class'])
            ? $frame['class'].($frame['type'] ?? '::').$function
            : $function;
    }

    /**
     * Strip the install-specific application path, so the same frame is
     * reported identically on every device and no local path leaks.
     */
    private static function relative(string $file, string $basePath): string
    {
        if ($basePath !== '' && str_starts_with($file, $basePath)) {
            return ltrim(substr($file, strlen($basePath)), '/\\');
        }

        return $file;
    }
}
