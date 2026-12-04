/**
 * FirebaseTelemetry client for WebView pages of NativePHP Mobile apps.
 *
 * @example
 * import { firebaseTelemetry } from '../../vendor/tercad/nativephp-firebase-telemetry/resources/js/firebaseTelemetry.js';
 *
 * firebaseTelemetry.installErrorHandler();       // forward uncaught JS errors
 * await firebaseTelemetry.logScreenView('forum');
 */

const baseUrl = '/_native/api/call';

async function bridgeCall(method, params = {}) {
    const response = await fetch(baseUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        },
        body: JSON.stringify({ method, params }),
    });

    const result = await response.json();

    if (result.status === 'error') {
        throw new Error(result.message || 'Native call failed');
    }

    const nativeResponse = result.data;

    return nativeResponse && nativeResponse.data !== undefined ? nativeResponse.data : nativeResponse;
}

/**
 * Parse an Error.stack string (V8 / WebKit formats) into Crashlytics frames.
 * @param {string} stack
 * @returns {{symbol: string, file: string, line: number}[]}
 */
export function parseStack(stack = '') {
    const origin = typeof location !== 'undefined' ? location.origin : '';

    return stack
        .split('\n')
        .map((line) => {
            // V8:     "    at fn (https://host/app.js:10:5)" or "    at https://host/app.js:10:5"
            // WebKit: "fn@https://host/app.js:10:5"
            const match = line.match(/^\s*at (?:(.+?) \()?(.+?):(\d+):\d+\)?$/)
                || line.match(/^(.*?)@(.+?):(\d+):\d+$/);

            if (!match) {
                return null;
            }

            return {
                symbol: match[1] || '{anonymous}',
                file: match[2].replace(origin, ''),
                line: Number(match[3]),
            };
        })
        .filter(Boolean)
        .slice(0, 64);
}

/** @param {string} name @param {Object<string, string|number|boolean>} parameters */
export async function logEvent(name, parameters = {}) {
    return bridgeCall('FirebaseTelemetry.LogEvent', { name, parameters });
}

/** @param {string} screenName @param {string|null} screenClass */
export async function logScreenView(screenName, screenClass = null) {
    const parameters = { screen_name: screenName };

    if (screenClass) {
        parameters.screen_class = screenClass;
    }

    return logEvent('screen_view', parameters);
}

/** @param {string} message */
export async function log(message) {
    return bridgeCall('FirebaseTelemetry.Log', { message });
}

/**
 * Record a JavaScript error as a non-fatal Crashlytics issue.
 * @param {Error|string} error
 */
export async function recordError(error) {
    const err = error instanceof Error ? error : new Error(String(error));

    return bridgeCall('FirebaseTelemetry.RecordError', {
        class: `JS.${err.name || 'Error'}`,
        message: err.message,
        frames: parseStack(err.stack),
    });
}

/**
 * Forward uncaught errors and unhandled promise rejections. Failures of the
 * bridge itself are swallowed, so reporting can never cause a reporting loop.
 * @returns {() => void} function that removes the handlers
 */
export function installErrorHandler() {
    const onError = (event) => {
        recordError(event.error || event.message).catch(() => {});
    };
    const onRejection = (event) => {
        recordError(event.reason).catch(() => {});
    };

    window.addEventListener('error', onError);
    window.addEventListener('unhandledrejection', onRejection);

    return () => {
        window.removeEventListener('error', onError);
        window.removeEventListener('unhandledrejection', onRejection);
    };
}

export const firebaseTelemetry = {
    logEvent,
    logScreenView,
    log,
    recordError,
    installErrorHandler,
    parseStack,
};

export default firebaseTelemetry;
