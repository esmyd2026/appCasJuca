import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/hardware/barcode_scanner_provider.dart';
import '../../../../core/security/device_identity.dart';
import '../../../../shared/services/sync_provider.dart';
import '../../../../shared/widgets/sync_button.dart';
import '../../../authentication/presentation/providers/auth_provider.dart';

final deviceIdentityProvider = FutureProvider<DeviceIdentity>(
  (ref) => ref.watch(deviceIdentityServiceProvider).resolve(),
);

class DeviceInfoScreen extends ConsumerStatefulWidget {
  const DeviceInfoScreen({super.key});

  @override
  ConsumerState<DeviceInfoScreen> createState() => _DeviceInfoScreenState();
}

class _DeviceInfoScreenState extends ConsumerState<DeviceInfoScreen> {
  final _noteController = TextEditingController();
  bool _queuing = false;

  @override
  void dispose() {
    _noteController.dispose();
    super.dispose();
  }

  Future<void> _queueTestNote(String deviceUuid) async {
    if (_noteController.text.trim().isEmpty) {
      return;
    }

    setState(() => _queuing = true);

    await ref
        .read(syncQueueServiceProvider)
        .enqueue(
          module: 'test',
          endpoint: '/sync-test',
          payload: {'note': _noteController.text.trim(), 'device_id': deviceUuid},
        );

    _noteController.clear();

    if (!mounted) {
      return;
    }

    setState(() => _queuing = false);

    ScaffoldMessenger.of(
      context,
    ).showSnackBar(const SnackBar(content: Text('Dato guardado localmente. Toque sincronizar.')));
  }

  @override
  Widget build(BuildContext context) {
    final deviceAsync = ref.watch(deviceIdentityProvider);
    final lastScan = ref.watch(barcodeScanProvider).valueOrNull;

    return deviceAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (error, _) => Center(child: Text('No se pudo leer el dispositivo: $error')),
      data: (device) => ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: ListTile(
              leading: const Icon(Icons.phone_android),
              title: const Text('Modelo'),
              subtitle: Text(device.model),
            ),
          ),
          Card(
            child: ListTile(
              leading: const Icon(Icons.fingerprint),
              title: const Text('UUID del dispositivo'),
              subtitle: Text(device.uuid),
            ),
          ),
          Card(
            child: ListTile(
              leading: const Icon(Icons.info_outline),
              title: const Text('Versión de la aplicación'),
              subtitle: Text(device.appVersion),
            ),
          ),
          Card(
            child: ListTile(
              leading: const Icon(Icons.qr_code_scanner),
              title: const Text('Último código escaneado'),
              subtitle: Text(
                lastScan == null
                    ? 'Escanee un código con el lector del equipo para probarlo.'
                    : '${lastScan.data} (${lastScan.symbology})',
              ),
            ),
          ),
          const SizedBox(height: 8),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text(
                    'Prueba de sincronización',
                    style: TextStyle(fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Escriba un dato de prueba: se guarda en este dispositivo y se envía al '
                    'servidor cuando sincroniza (manual o automáticamente al recuperar conexión).',
                    style: TextStyle(fontSize: 12, color: Colors.black54),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: _noteController,
                    decoration: const InputDecoration(
                      labelText: 'Dato de prueba',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      FilledButton(
                        onPressed: _queuing ? null : () => _queueTestNote(device.uuid),
                        child: const Text('Guardar'),
                      ),
                      const SyncButton(module: 'test'),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
