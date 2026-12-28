import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/errors/app_exception.dart';
import '../../../../core/network/api_client.dart';
import '../../../../core/security/device_identity.dart';
import '../../../../core/security/secure_storage_service.dart';
import '../../data/auth_repository.dart';
import 'auth_state.dart';

final secureStorageProvider = Provider((_) => SecureStorageService());

final deviceIdentityServiceProvider = Provider(
  (ref) => DeviceIdentityService(ref.watch(secureStorageProvider)),
);

final apiClientProvider = Provider((ref) => ApiClient(ref.watch(secureStorageProvider)));

final authRepositoryProvider = Provider(
  (ref) => AuthRepository(
    apiClient: ref.watch(apiClientProvider),
    secureStorage: ref.watch(secureStorageProvider),
    deviceIdentityService: ref.watch(deviceIdentityServiceProvider),
  ),
);

final authProvider = StateNotifierProvider<AuthNotifier, AuthState>(
  (ref) => AuthNotifier(ref.watch(authRepositoryProvider), ref.watch(apiClientProvider)),
);

class AuthNotifier extends StateNotifier<AuthState> {
  AuthNotifier(this._repository, ApiClient apiClient) : super(const AuthState()) {
    apiClient.onUnauthorized = () {
      state = const AuthState(status: AuthStatus.unauthenticated);
    };
  }

  final AuthRepository _repository;

  /// Restores the session from local storage first — no network required —
  /// so the app opens straight into a working state even with zero
  /// connectivity. It then tries to refresh the profile in the background;
  /// a network failure there is silently ignored and the cached session
  /// keeps working. Only an explicit 401 (handled by [ApiClient.onUnauthorized])
  /// ever forces a logout.
  Future<void> restoreSession() async {
    final cachedUser = await _repository.cachedUser();

    if (cachedUser == null) {
      state = const AuthState(status: AuthStatus.unauthenticated);
      return;
    }

    state = AuthState(status: AuthStatus.authenticated, user: cachedUser);
    await refreshProfile();
  }

  /// Re-syncs roles/permissions from the backend when connectivity allows.
  /// Safe to call opportunistically (e.g. when connectivity comes back).
  Future<void> refreshProfile() async {
    if (state.status != AuthStatus.authenticated) {
      return;
    }

    try {
      final user = await _repository.refreshProfile();
      state = state.copyWith(user: user);
    } on AppException {
      // Offline or the server is unreachable — keep working with cached data.
    }
  }

  Future<void> login(String username, String password) async {
    state = state.copyWith(status: AuthStatus.authenticating);

    try {
      final user = await _repository.login(username, password);
      state = AuthState(status: AuthStatus.authenticated, user: user);
    } on AppException catch (error) {
      state = AuthState(
        status: AuthStatus.unauthenticated,
        errorMessage: error.fieldErrors['username']?.first ?? error.message,
      );
    }
  }

  Future<void> logout() async {
    try {
      await _repository.logout();
    } on AppException {
      // The local session is already cleared by the repository regardless
      // of whether the server-side revoke call succeeded; proceed either way.
    }

    state = const AuthState(status: AuthStatus.unauthenticated);
  }
}
