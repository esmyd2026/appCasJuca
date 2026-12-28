/// API connection settings. Override at build/run time with:
/// flutter run --dart-define=API_BASE_URL=http://192.168.1.50:8000/api/v1
class ApiConfig {
  const ApiConfig._();

  /// 10.0.2.2 is the Android emulator's alias for the host machine's localhost.
  /// A physical Zebra device needs the host's real LAN IP instead.
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api/v1',
  );

  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 15);
}
