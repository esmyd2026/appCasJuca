import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:uuid/uuid.dart';

import '../database/app_database.dart';
import '../errors/app_exception.dart';
import '../network/api_client.dart';

class SyncResult {
  const SyncResult({required this.succeeded, required this.failed});

  final int succeeded;
  final int failed;

  int get total => succeeded + failed;
}

/// Generic offline queue: any future operational module enqueues its writes
/// here while offline (or even while online, for a consistent retry path)
/// instead of calling the API directly. Nothing module-specific lives here —
/// that keeps this service usable by inventory, reception, dispatch, etc.
/// the moment those modules exist, with no changes to this class.
class SyncQueueService {
  SyncQueueService(this._database, this._apiClient);

  final AppDatabase _database;
  final ApiClient _apiClient;

  Future<void> enqueue({
    required String module,
    required String endpoint,
    required Map<String, dynamic> payload,
    String method = 'POST',
  }) {
    return _database
        .into(_database.syncQueueEntries)
        .insert(
          SyncQueueEntriesCompanion.insert(
            uuid: const Uuid().v4(),
            module: module,
            endpoint: endpoint,
            method: method,
            payload: jsonEncode(payload),
          ),
        );
  }

  /// Live count of operations still waiting to reach the backend, optionally
  /// scoped to one module — this is what a module's sync button badges.
  Stream<int> pendingCount({String? module}) {
    final query = _database.select(_database.syncQueueEntries)
      ..where((row) => row.status.equals('pending'));

    if (module != null) {
      query.where((row) => row.module.equals(module));
    }

    return query.watch().map((rows) => rows.length);
  }

  /// Pushes every pending entry (optionally scoped to one module) to the
  /// backend in creation order. A failed entry stays pending with its
  /// attempt count and last error recorded, ready to retry later — it is
  /// never silently dropped.
  Future<SyncResult> processPending({String? module}) async {
    final query = _database.select(_database.syncQueueEntries)
      ..where((row) => row.status.equals('pending'))
      ..orderBy([(row) => OrderingTerm.asc(row.createdAt)]);

    if (module != null) {
      query.where((row) => row.module.equals(module));
    }

    final entries = await query.get();

    var succeeded = 0;
    var failed = 0;

    for (final entry in entries) {
      try {
        await _apiClient.request(
          entry.method,
          entry.endpoint,
          data: jsonDecode(entry.payload) as Map<String, dynamic>,
        );

        await _markSynced(entry.uuid);
        succeeded++;
      } on AppException catch (error) {
        await _markFailedAttempt(entry.uuid, entry.attempts + 1, error.message);
        failed++;
      }
    }

    return SyncResult(succeeded: succeeded, failed: failed);
  }

  Future<void> _markSynced(String uuid) {
    return (_database.update(
      _database.syncQueueEntries,
    )..where((row) => row.uuid.equals(uuid))).write(
      SyncQueueEntriesCompanion(status: const Value('synced'), syncedAt: Value(DateTime.now())),
    );
  }

  Future<void> _markFailedAttempt(String uuid, int attempts, String error) {
    return (_database.update(_database.syncQueueEntries)..where((row) => row.uuid.equals(uuid)))
        .write(SyncQueueEntriesCompanion(attempts: Value(attempts), lastError: Value(error)));
  }
}
