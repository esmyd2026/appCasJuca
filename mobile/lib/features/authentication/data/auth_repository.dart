import 'dart:convert';

import '../../../core/network/api_client.dart';
import '../../../core/security/device_identity.dart';
import '../../../core/security/secure_storage_service.dart';
import 'models/user_model.dart';

class AuthRepository {
  AuthRepository({
    required ApiClient apiClient,
    required SecureStorageService secureStorage,
    required DeviceIdentityService deviceIdentityService,
  }) : _apiClient = apiClient,
       _secureStorage = secureStorage,
       _deviceIdentityService = deviceIdentityService;

  final ApiClient _apiClient;
  final SecureStorageService _secureStorage;
  final DeviceIdentityService _deviceIdentityService;

  Future<UserModel> login(String username, String password) async {
    final device = await _deviceIdentityService.resolve();

    final response = await _apiClient.post(
      '/auth/login',
      data: {
        'username': username,
        'password': password,
        'device_id': device.uuid,
        'device_model': device.model,
        'app_version': device.appVersion,
      },
    );

    final data = response['data'] as Map<String, dynamic>;
    await _secureStorage.saveToken(data['token'] as String);
    await _cacheUser(data);

    return UserModel.fromJson(data);
  }

  Future<void> logout() async {
    try {
      await _apiClient.post('/auth/logout');
    } finally {
      await _secureStorage.clearToken();
      await _secureStorage.clearUserJson();
    }
  }

  /// Reads the session purely from local storage — no network involved.
  /// This is what lets the app open straight into a working session while
  /// offline, instead of forcing a login every time there's no connectivity.
  Future<UserModel?> cachedUser() async {
    final token = await _secureStorage.readToken();
    if (token == null) {
      return null;
    }

    final cachedJson = await _secureStorage.readUserJson();
    if (cachedJson == null) {
      return null;
    }

    return UserModel.fromJson(jsonDecode(cachedJson) as Map<String, dynamic>);
  }

  /// Revalidates the session against the backend and refreshes the cached
  /// profile (roles/permissions may have changed). Throws [AppException] on
  /// failure — the caller decides whether that should end the session (only
  /// a 401 should; a network error should not, see [ApiClient.onUnauthorized]).
  Future<UserModel> refreshProfile() async {
    final response = await _apiClient.get('/auth/me');
    final data = response['data'] as Map<String, dynamic>;

    await _cacheUser(data);

    return UserModel.fromJson(data);
  }

  Future<void> _cacheUser(Map<String, dynamic> userJson) =>
      _secureStorage.saveUserJson(jsonEncode(userJson));
}
