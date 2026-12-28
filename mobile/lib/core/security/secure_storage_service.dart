import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:uuid/uuid.dart';

/// Encrypted storage for the session token and the device's own identity.
/// Never store the user's password here — only the issued Bearer token.
class SecureStorageService {
  SecureStorageService({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage();

  static const _tokenKey = 'auth_token';
  static const _userKey = 'auth_user';
  static const _deviceUuidKey = 'device_uuid';

  final FlutterSecureStorage _storage;

  Future<void> saveToken(String token) => _storage.write(key: _tokenKey, value: token);

  Future<String?> readToken() => _storage.read(key: _tokenKey);

  Future<void> clearToken() => _storage.delete(key: _tokenKey);

  /// Caches the last known profile (roles/permissions included) so the app
  /// can restore a working session without a network round-trip. This is
  /// what lets a device stay logged in through a shift with no connectivity.
  Future<void> saveUserJson(String json) => _storage.write(key: _userKey, value: json);

  Future<String?> readUserJson() => _storage.read(key: _userKey);

  Future<void> clearUserJson() => _storage.delete(key: _userKey);

  /// Returns this installation's stable device UUID, generating and
  /// persisting one on first launch.
  Future<String> deviceUuid() async {
    final existing = await _storage.read(key: _deviceUuidKey);
    if (existing != null) {
      return existing;
    }

    final generated = const Uuid().v4();
    await _storage.write(key: _deviceUuidKey, value: generated);

    return generated;
  }
}
