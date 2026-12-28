package com.casjuca.casjuca_mobile

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import androidx.core.content.ContextCompat
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.EventChannel

/**
 * Bridges Zebra DataWedge barcode scans into Flutter.
 *
 * This only reads an intent broadcast — the physical scanner itself is
 * configured separately on the device via the DataWedge app/StageNow,
 * pointed at the SCAN_ACTION below as an "Intent" output plugin.
 */
class MainActivity : FlutterActivity() {
    private val channelName = "com.casjuca.mobile/scanner"
    private val scanAction = "com.casjuca.mobile.SCANNER"

    private var scanReceiver: BroadcastReceiver? = null

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        EventChannel(flutterEngine.dartExecutor.binaryMessenger, channelName).setStreamHandler(
            object : EventChannel.StreamHandler {
                override fun onListen(arguments: Any?, events: EventChannel.EventSink) {
                    val receiver = object : BroadcastReceiver() {
                        override fun onReceive(context: Context, intent: Intent) {
                            val data = intent.getStringExtra("com.symbol.datawedge.data_string")
                            val symbology = intent.getStringExtra("com.symbol.datawedge.label_type")

                            if (!data.isNullOrEmpty()) {
                                events.success(mapOf("data" to data, "symbology" to (symbology ?: "")))
                            }
                        }
                    }

                    ContextCompat.registerReceiver(
                        this@MainActivity,
                        receiver,
                        IntentFilter(scanAction),
                        ContextCompat.RECEIVER_EXPORTED,
                    )
                    scanReceiver = receiver
                }

                override fun onCancel(arguments: Any?) {
                    scanReceiver?.let { unregisterReceiver(it) }
                    scanReceiver = null
                }
            },
        )
    }
}
