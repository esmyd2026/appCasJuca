import 'package:dio/dio.dart';

import '../config/api_config.dart';
import '../errors/app_exception.dart';
import '../security/secure_storage_service.dart';

/// Thin wrapper around Dio: attaches the Bearer token to every request,
/// and translates transport/HTTP failures into [AppException] so the rest
/// of the app never has to know about Dio or HTTP status codes.
class ApiClient {
  ApiClient(this._secureStorage, {Dio? dio}) : _dio = dio ?? Dio(_baseOptions()) {
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await _secureStorage.readToken();
          if (token != null) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
        onError: (error, handler) async {
          if (error.response?.statusCode == 401) {
            await _secureStorage.clearToken();
            onUnauthorized?.call();
          }
          handler.next(error);
        },
      ),
    );
  }

  final Dio _dio;
  final SecureStorageService _secureStorage;

  /// Set by whoever owns the session (the auth provider) so a 401 from any
  /// request can immediately drop the app back to the login screen.
  void Function()? onUnauthorized;

  static BaseOptions _baseOptions() => BaseOptions(
    baseUrl: ApiConfig.baseUrl,
    connectTimeout: ApiConfig.connectTimeout,
    receiveTimeout: ApiConfig.receiveTimeout,
    headers: {'Accept': 'application/json'},
  );

  Future<Map<String, dynamic>> get(String path) => _unwrap(_dio.get<Map<String, dynamic>>(path));

  Future<Map<String, dynamic>> post(String path, {Map<String, dynamic>? data}) =>
      _unwrap(_dio.post<Map<String, dynamic>>(path, data: data));

  /// Generic verb dispatch used by the offline sync queue, where the HTTP
  /// method is data (stored alongside the queued operation) rather than
  /// known at the call site.
  Future<Map<String, dynamic>> request(String method, String path, {Map<String, dynamic>? data}) =>
      _unwrap(
        _dio.request<Map<String, dynamic>>(
          path,
          data: data,
          options: Options(method: method),
        ),
      );

  Future<Map<String, dynamic>> _unwrap(Future<Response<Map<String, dynamic>>> request) async {
    try {
      final response = await request;

      return response.data ?? {};
    } on DioException catch (error) {
      throw _toAppException(error);
    }
  }

  AppException _toAppException(DioException error) {
    final response = error.response;

    if (response == null) {
      return const AppException('No se pudo conectar con el servidor. Verifique su conexión.');
    }

    final body = response.data;
    final message = body is Map && body['message'] is String
        ? body['message'] as String
        : 'Ocurrió un error inesperado.';

    if (response.statusCode == 422 && body is Map && body['errors'] is Map) {
      final rawErrors = (body['errors'] as Map).cast<String, dynamic>();
      final fieldErrors = rawErrors.map(
        (key, value) => MapEntry(key, (value as List).cast<String>()),
      );

      return AppException(message, fieldErrors: fieldErrors);
    }

    return AppException(message);
  }
}
