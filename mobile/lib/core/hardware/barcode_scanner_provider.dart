import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'barcode_scanner_service.dart';

final barcodeScannerServiceProvider = Provider((_) => BarcodeScannerService());

/// Any future module screen can watch this to react to scans while mounted.
final barcodeScanProvider = StreamProvider<BarcodeScan>(
  (ref) => ref.watch(barcodeScannerServiceProvider).scans(),
);
