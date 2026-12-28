import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/database/app_database.dart';
import '../../core/sync/sync_queue_service.dart';
import '../../features/authentication/presentation/providers/auth_provider.dart';

final appDatabaseProvider = Provider<AppDatabase>((ref) {
  final database = AppDatabase();
  ref.onDispose(database.close);

  return database;
});

final syncQueueServiceProvider = Provider(
  (ref) => SyncQueueService(ref.watch(appDatabaseProvider), ref.watch(apiClientProvider)),
);

/// Live pending-operation count, optionally scoped to one module (null = all).
final pendingSyncCountProvider = StreamProvider.family<int, String?>(
  (ref, module) => ref.watch(syncQueueServiceProvider).pendingCount(module: module),
);
