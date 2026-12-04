package com.tercad.nativephp.firebasetelemetry

import android.content.Context
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import com.google.firebase.analytics.FirebaseAnalytics
import com.google.firebase.analytics.FirebaseAnalytics.ConsentStatus
import com.google.firebase.analytics.FirebaseAnalytics.ConsentType
import com.google.firebase.crashlytics.FirebaseCrashlytics
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import org.json.JSONArray
import org.json.JSONObject

/**
 * FirebaseTelemetry bridge functions for Android.
 *
 * Parameters arrive as decoded JSON: nested objects are JSONObject, arrays
 * are JSONArray, and a PHP null is JSONObject.NULL.
 */
object FirebaseTelemetryFunctions {

    /** A PHP or JavaScript exception rebuilt with its original frames. */
    class ForeignException(className: String, message: String) :
        RuntimeException(if (message.isEmpty()) className else "$className: $message")

    private fun Map<String, Any>.string(key: String): String? =
        (this[key] as? String)?.takeUnless { this[key] == JSONObject.NULL }

    private fun Map<String, Any>.bool(key: String): Boolean? = this[key] as? Boolean

    private fun analytics(context: Context) = FirebaseAnalytics.getInstance(context)

    private fun crashlytics() = FirebaseCrashlytics.getInstance()

    /** Enable or disable collection; disabling Crashlytics drops cached reports. */
    class SetCollectionEnabled(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val analytics = parameters.bool("analytics") ?: false
            val crashlytics = parameters.bool("crashlytics") ?: false

            analytics(context).setAnalyticsCollectionEnabled(analytics)
            crashlytics().setCrashlyticsCollectionEnabled(crashlytics)

            if (!crashlytics) {
                crashlytics().deleteUnsentReports()
            }

            return BridgeResponse.success(
                mapOf("analytics" to analytics, "crashlytics" to crashlytics)
            )
        }
    }

    /** Update Google Consent Mode v2 states. */
    class SetConsent(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val types = mapOf(
                "analytics_storage" to ConsentType.ANALYTICS_STORAGE,
                "ad_storage" to ConsentType.AD_STORAGE,
                "ad_user_data" to ConsentType.AD_USER_DATA,
                "ad_personalization" to ConsentType.AD_PERSONALIZATION,
            )

            val consent = types.mapNotNull { (key, type) ->
                parameters.bool(key)?.let { granted ->
                    type to if (granted) ConsentStatus.GRANTED else ConsentStatus.DENIED
                }
            }.toMap()

            analytics(context).setConsent(consent)

            return BridgeResponse.success(mapOf("updated" to consent.size))
        }
    }

    /** Log an Analytics event; values are strings, longs, or doubles. */
    class LogEvent(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val name = parameters.string("name")
                ?: return BridgeResponse.error("INVALID_PARAMETERS", "Event name is required")

            val bundle = Bundle()
            (parameters["parameters"] as? JSONObject)?.let { values ->
                values.keys().forEach { key ->
                    when (val value = values.get(key)) {
                        is String -> bundle.putString(key, value)
                        is Int -> bundle.putLong(key, value.toLong())
                        is Long -> bundle.putLong(key, value)
                        is Number -> bundle.putDouble(key, value.toDouble())
                        is Boolean -> bundle.putLong(key, if (value) 1L else 0L)
                    }
                }
            }

            analytics(context).logEvent(name, bundle)

            return BridgeResponse.success(mapOf("name" to name))
        }
    }

    /** Set or clear the user ID for Analytics and Crashlytics. */
    class SetUserId(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters.string("id")

            analytics(context).setUserId(id)
            crashlytics().setUserId(id ?: "")

            return BridgeResponse.success(mapOf("cleared" to (id == null)))
        }
    }

    /** Set or clear an Analytics user property. */
    class SetUserProperty(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val name = parameters.string("name")
                ?: return BridgeResponse.error("INVALID_PARAMETERS", "Property name is required")

            analytics(context).setUserProperty(name, parameters.string("value"))

            return BridgeResponse.success(mapOf("name" to name))
        }
    }

    /** Delete Analytics data on the device and reset the app instance ID. */
    class ResetAnalyticsData(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            analytics(context).resetAnalyticsData()

            return BridgeResponse.success()
        }
    }

    /**
     * Record a non-fatal issue. The foreign frames replace the Kotlin stack, so
     * Crashlytics groups issues by the PHP / JavaScript location of the error.
     */
    class RecordError(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val className = parameters.string("class") ?: "Error"
            val exception = ForeignException(className, parameters.string("message") ?: "")

            val frames = parameters["frames"] as? JSONArray
            if (frames != null && frames.length() > 0) {
                exception.stackTrace = Array(frames.length()) { index ->
                    val frame = frames.optJSONObject(index) ?: JSONObject()
                    val symbol = frame.optString("symbol", "{main}")
                    val separator = maxOf(symbol.lastIndexOf("::"), symbol.lastIndexOf("->"))

                    StackTraceElement(
                        if (separator > 0) symbol.substring(0, separator) else "",
                        if (separator > 0) symbol.substring(separator + 2) else symbol,
                        frame.optString("file", "[unknown]"),
                        frame.optInt("line", 0),
                    )
                }
            }

            crashlytics().setCustomKey("foreign_class", className)
            crashlytics().recordException(exception)

            return BridgeResponse.success(mapOf("recorded" to true))
        }
    }

    /** Add a breadcrumb to the next report. */
    class Log(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            parameters.string("message")?.let { crashlytics().log(it) }

            return BridgeResponse.success()
        }
    }

    /** Attach key/value pairs to subsequent reports. */
    class SetCustomKeys(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val keys = parameters["keys"] as? JSONObject ?: JSONObject()
            val crashlytics = crashlytics()

            keys.keys().forEach { key ->
                when (val value = keys.get(key)) {
                    is String -> crashlytics.setCustomKey(key, value)
                    is Boolean -> crashlytics.setCustomKey(key, value)
                    is Int -> crashlytics.setCustomKey(key, value)
                    is Long -> crashlytics.setCustomKey(key, value)
                    is Number -> crashlytics.setCustomKey(key, value.toDouble())
                    else -> crashlytics.setCustomKey(key, value.toString())
                }
            }

            return BridgeResponse.success(mapOf("count" to keys.length()))
        }
    }

    /**
     * Crash on the main thread, outside the bridge's error handling, so the
     * crash is a real uncaught exception for Crashlytics.
     */
    class TestCrash(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            Handler(Looper.getMainLooper()).postDelayed({
                throw RuntimeException("FirebaseTelemetry test crash")
            }, 250)

            return BridgeResponse.success(mapOf("scheduled" to true))
        }
    }
}
