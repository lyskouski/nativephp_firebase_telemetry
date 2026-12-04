package com.tercad.nativephp.firebasetelemetry

import android.content.Context
import com.google.firebase.FirebaseApp

/**
 * Called once at startup from the generated plugin registration.
 *
 * Firebase normally initializes itself through its content provider; this
 * guard covers processes where the provider did not run (e.g. a cold start
 * of a background worker). Collection stays disabled by the manifest
 * meta-data until PHP calls FirebaseTelemetry.SetCollectionEnabled.
 */
fun initializeFirebaseTelemetry(context: Context) {
    if (FirebaseApp.getApps(context).isEmpty()) {
        FirebaseApp.initializeApp(context)
    }
}
