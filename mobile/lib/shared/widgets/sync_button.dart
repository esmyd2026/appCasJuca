import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../services/sync_provider.dart';

/// Drop this into any module screen to get a manual "sync now" action with
/// a live pending-operations badge. It calls the shared [SyncQueueService],
/// so every module shares the same retry/backoff behavior for free.
class SyncButton extends ConsumerStatefulWidget {
  const SyncButton({super.key, this.module});

  /// Restrict to one module's queued operations, or null to sync everything.
  final String? module;

  @override
  ConsumerState<SyncButton> createState() => _SyncButtonState();
}

class _SyncButtonState extends ConsumerState<SyncButton> {
  bool _syncing = false;

  Future<void> _sync() async {
    setState(() => _syncing = true);

    final result = await ref.read(syncQueueServiceProvider).processPending(module: widget.module);

    if (!mounted) {
      return;
    }

    setState(() => _syncing = false);

    final messenger = ScaffoldMessenger.of(context);
    messenger.showSnackBar(
      SnackBar(
        content: Text(
          result.total == 0
              ? 'No hay operaciones pendientes.'
              : '${result.succeeded} sincronizadas, ${result.failed} pendientes de reintento.',
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final pendingCount = ref.watch(pendingSyncCountProvider(widget.module)).valueOrNull ?? 0;

    return OutlinedButton.icon(
      onPressed: _syncing ? null : _sync,
      icon: _syncing
          ? const SizedBox(height: 16, width: 16, child: CircularProgressIndicator(strokeWidth: 2))
          : const Icon(Icons.sync, size: 18),
      label: Text(pendingCount > 0 ? 'Sincronizar ($pendingCount)' : 'Sincronizar'),
    );
  }
}
