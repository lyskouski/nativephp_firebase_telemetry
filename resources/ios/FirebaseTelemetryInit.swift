import FirebaseCore

/// Called once at startup from the generated plugin registration
/// (`FirebaseTelemetryInit.configure()`), before the first bridge call.
///
/// Collection stays disabled by the Info.plist defaults until PHP calls
/// FirebaseTelemetry.SetCollectionEnabled. The guard keeps the call
/// idempotent when another plugin (e.g. push notifications) has already
/// configured the default app.
enum FirebaseTelemetryInit {
    static func configure() {
        guard FirebaseApp.app() == nil else { return }
        FirebaseApp.configure()
    }
}
