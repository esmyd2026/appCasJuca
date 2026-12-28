import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../shared/services/connectivity_provider.dart';
import '../../../../shared/services/sync_provider.dart';
import '../../../../shared/widgets/sync_button.dart';
import '../../../authentication/presentation/providers/auth_provider.dart';

class DashboardScreen extends ConsumerWidget {
  const DashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(authProvider).user;
    final isOnline = ref.watch(connectivityProvider).valueOrNull ?? true;
    final pendingCount = ref.watch(pendingSyncCountProvider(null)).valueOrNull ?? 0;

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text('Hola, ${user?.fullName ?? ''}', style: Theme.of(context).textTheme.headlineSmall),
        const SizedBox(height: 4),
        Wrap(
          spacing: 6,
          children: (user?.roles ?? [])
              .map((role) => Chip(label: Text(role), visualDensity: VisualDensity.compact))
              .toList(),
        ),
        const SizedBox(height: 16),
        Card(
          child: ListTile(
            leading: Icon(
              isOnline ? Icons.wifi : Icons.wifi_off,
              color: isOnline ? Colors.green : Colors.red,
            ),
            title: Text(isOnline ? 'Conectado' : 'Sin conexión'),
            subtitle: const Text('Estado de la red del dispositivo'),
          ),
        ),
        Card(
          child: ListTile(
            leading: Icon(
              pendingCount == 0 ? Icons.cloud_done_outlined : Icons.cloud_upload_outlined,
              color: pendingCount == 0 ? Colors.green : Colors.orange,
            ),
            title: const Text('Sincronización'),
            subtitle: Text(
              pendingCount == 0
                  ? 'Sin operaciones pendientes'
                  : '$pendingCount operación(es) pendiente(s) de enviar',
            ),
            trailing: const SyncButton(),
          ),
        ),
      ],
    );
  }
}
