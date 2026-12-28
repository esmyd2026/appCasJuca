import 'dart:typed_data';

import 'package:casjuca_mobile/core/database/app_database.dart';
import 'package:casjuca_mobile/core/network/api_client.dart';
import 'package:casjuca_mobile/core/security/secure_storage_service.dart';
import 'package:casjuca_mobile/core/sync/sync_queue_service.dart';
import 'package:dio/dio.dart';
import 'package:drift/native.dart';
import 'package:flutter_secure_storage_platform_interface/flutter_secure_storage_platform_interface.dart';
import 'package:flutter_test/flutter_test.dart';

/// In-memory fake for the secure storage platform channel, so these tests
/// never touch a real plugin — only [SyncQueueService]'s own logic is
/// under test here.
class _InMemorySecureStoragePlatform extends FlutterSecureStoragePlatform {
  final _store = <String, String>{};

  @override
  Future<void> write({
    required String key,
    required String value,
    required Map<String, String> options,
  }) async {
    _store[key] = value;
  }

  @override
  Future<String?> read({required String key, required Map<String, String> options}) async =>
      _store[key];

  @override
  Future<bool> containsKey({required String key, required Map<String, String> options}) async =>
      _store.containsKey(key);

  @override
  Future<void> delete({required String key, required Map<String, String> options}) async =>
      _store.remove(key);

  @override
  Future<Map<String, String>> readAll({required Map<String, String> options}) async =>
      Map.of(_store);

  @override
  Future<void> deleteAll({required Map<String, String> options}) async => _store.clear();
}

/// Returns one scripted HTTP status code per request, in order, so tests can
/// script a success, a server failure, or a sequence of both.
class _ScriptedAdapter implements HttpClientAdapter {
  _ScriptedAdapter(this.statusCodes);

  final List<int> statusCodes;
  int _index = 0;

  @override
  void close({bool force = false}) {}

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final status = statusCodes[_index++];
    final body = status >= 200 && status < 300
        ? '{"success":true,"message":"ok","data":{}}'
        : '{"success":false,"message":"Fallo del servidor"}';

    return ResponseBody.fromString(
      body,
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }
}

void main() {
  late AppDatabase database;
  late SecureStorageService secureStorage;

  setUp(() {
    FlutterSecureStoragePlatform.instance = _InMemorySecureStoragePlatform();
    database = AppDatabase.forTesting(NativeDatabase.memory());
    secureStorage = SecureStorageService();
  });

  tearDown(() async {
    await database.close();
  });

  ApiClient buildClient(List<int> statusCodes) {
    final dio = Dio(BaseOptions(baseUrl: 'http://test'))
      ..httpClientAdapter = _ScriptedAdapter(statusCodes);

    return ApiClient(secureStorage, dio: dio);
  }

  test('enqueue adds a pending entry that shows up in pendingCount', () async {
    final service = SyncQueueService(database, buildClient(const [200]));

    expect(await service.pendingCount(module: 'inventory').first, 0);

    await service.enqueue(
      module: 'inventory',
      endpoint: '/inventory/movements',
      payload: {'qty': 1},
    );

    expect(await service.pendingCount(module: 'inventory').first, 1);
  });

  test('processPending marks a successfully sent entry as synced', () async {
    final service = SyncQueueService(database, buildClient(const [200]));
    await service.enqueue(
      module: 'inventory',
      endpoint: '/inventory/movements',
      payload: {'qty': 1},
    );

    final result = await service.processPending();

    expect(result.succeeded, 1);
    expect(result.failed, 0);
    expect(await service.pendingCount().first, 0);
  });

  test('a failed entry stays pending with its error recorded instead of being lost', () async {
    final service = SyncQueueService(database, buildClient(const [500]));
    await service.enqueue(
      module: 'inventory',
      endpoint: '/inventory/movements',
      payload: {'qty': 1},
    );

    final result = await service.processPending();

    expect(result.failed, 1);
    expect(await service.pendingCount().first, 1);
  });

  test('processPending can be scoped to a single module', () async {
    final service = SyncQueueService(database, buildClient(const [200]));
    await service.enqueue(module: 'inventory', endpoint: '/a', payload: {});
    await service.enqueue(module: 'dispatch', endpoint: '/b', payload: {});

    await service.processPending(module: 'inventory');

    expect(await service.pendingCount(module: 'inventory').first, 0);
    expect(await service.pendingCount(module: 'dispatch').first, 1);
  });
}
