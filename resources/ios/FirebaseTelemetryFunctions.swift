import Foundation
import FirebaseAnalytics
import FirebaseCrashlytics

/// FirebaseTelemetry bridge functions for iOS.
///
/// Parameters arrive as decoded JSON: nested objects are dictionaries,
/// arrays are arrays, and a PHP null is NSNull.
enum FirebaseTelemetryFunctions {

    /// Enable or disable collection; disabling Crashlytics drops cached reports.
    class SetCollectionEnabled: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let analytics = parameters["analytics"] as? Bool ?? false
            let crashlytics = parameters["crashlytics"] as? Bool ?? false

            Analytics.setAnalyticsCollectionEnabled(analytics)
            Crashlytics.crashlytics().setCrashlyticsCollectionEnabled(crashlytics)

            if !crashlytics {
                Crashlytics.crashlytics().deleteUnsentReports()
            }

            return BridgeResponse.success(data: ["analytics": analytics, "crashlytics": crashlytics])
        }
    }

    /// Update Google Consent Mode v2 states.
    class SetConsent: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let types: [String: ConsentType] = [
                "analytics_storage": .analyticsStorage,
                "ad_storage": .adStorage,
                "ad_user_data": .adUserData,
                "ad_personalization": .adPersonalization,
            ]

            var consent: [ConsentType: ConsentStatus] = [:]
            for (key, type) in types {
                if let granted = parameters[key] as? Bool {
                    consent[type] = granted ? .granted : .denied
                }
            }

            Analytics.setConsent(consent)

            return BridgeResponse.success(data: ["updated": consent.count])
        }
    }

    /// Log an Analytics event; values are strings or numbers.
    class LogEvent: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            guard let name = parameters["name"] as? String else {
                return BridgeResponse.error(code: "INVALID_PARAMETERS", message: "Event name is required")
            }

            let values = (parameters["parameters"] as? [String: Any])?
                .filter { $0.value is String || $0.value is NSNumber }

            Analytics.logEvent(name, parameters: values?.isEmpty == false ? values : nil)

            return BridgeResponse.success(data: ["name": name])
        }
    }

    /// Set or clear the user ID for Analytics and Crashlytics.
    class SetUserId: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let id = parameters["id"] as? String

            Analytics.setUserID(id)
            Crashlytics.crashlytics().setUserID(id ?? "")

            return BridgeResponse.success(data: ["cleared": id == nil])
        }
    }

    /// Set or clear an Analytics user property.
    class SetUserProperty: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            guard let name = parameters["name"] as? String else {
                return BridgeResponse.error(code: "INVALID_PARAMETERS", message: "Property name is required")
            }

            Analytics.setUserProperty(parameters["value"] as? String, forName: name)

            return BridgeResponse.success(data: ["name": name])
        }
    }

    /// Delete Analytics data on the device and reset the app instance ID.
    class ResetAnalyticsData: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            Analytics.resetAnalyticsData()

            return BridgeResponse.success()
        }
    }

    /// Record a non-fatal issue. `ExceptionModel` is grouped by its name and
    /// frames, so each PHP / JavaScript error class and location becomes its
    /// own issue (an NSError would group everything by domain and code).
    class RecordError: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let name = parameters["class"] as? String ?? "Error"
            let model = ExceptionModel(name: name, reason: parameters["message"] as? String ?? "")

            if let frames = parameters["frames"] as? [[String: Any]] {
                model.stackTrace = frames.map { frame in
                    StackFrame(
                        symbol: frame["symbol"] as? String ?? "{main}",
                        file: frame["file"] as? String ?? "[unknown]",
                        line: frame["line"] as? Int ?? 0
                    )
                }
            }

            Crashlytics.crashlytics().setCustomValue(name, forKey: "foreign_class")
            Crashlytics.crashlytics().record(exceptionModel: model)

            return BridgeResponse.success(data: ["recorded": true])
        }
    }

    /// Add a breadcrumb to the next report.
    class Log: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            if let message = parameters["message"] as? String {
                Crashlytics.crashlytics().log(message)
            }

            return BridgeResponse.success()
        }
    }

    /// Attach key/value pairs to subsequent reports.
    class SetCustomKeys: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let keys = (parameters["keys"] as? [String: Any] ?? [:])
                .filter { !($0.value is NSNull) }

            Crashlytics.crashlytics().setCustomKeysAndValues(keys)

            return BridgeResponse.success(data: ["count": keys.count])
        }
    }

    /// Crash on the main thread, outside the bridge's error handling, so the
    /// crash is a real uncaught signal for Crashlytics.
    class TestCrash: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            DispatchQueue.main.asyncAfter(deadline: .now() + 0.25) {
                fatalError("FirebaseTelemetry test crash")
            }

            return BridgeResponse.success(data: ["scheduled": true])
        }
    }
}
