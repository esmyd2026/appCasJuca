import 'package:flutter/services.dart';

class BarcodeScan {
  const BarcodeScan({required this.data, required this.symbology});

  final String data;
  final String symbology;
}

/// Receives barcode scans forwarded by Zebra DataWedge through the native
/// Android side (see MainActivity.kt). The DataWedge profile on the device
/// must be configured to output via Intent to "com.casjuca.mobile.SCANNER" —
/// that is a one-time device provisioning step, not something this app
/// configures at runtime.
class BarcodeScannerService {
  static const _channel = EventChannel('com.casjuca.mobile/scanner');

  Stream<BarcodeScan>? _stream;

  Stream<BarcodeScan> scans() {
    return _stream ??= _channel.receiveBroadcastStream().map((event) {
      final map = (event as Map).cast<String, dynamic>();

      return BarcodeScan(
        data: map['data'] as String? ?? '',
        symbology: map['symbology'] as String? ?? '',
      );
    });
  }
}
