import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:uuid/uuid.dart';

import '../../../../shared/services/sync_provider.dart';
import '../../../../shared/widgets/sync_button.dart';
import '../../../devices/presentation/screens/device_info_screen.dart';

/// Minimal "cliente" capture form: proves the full offline pipeline end to
/// end — queued locally, pushed to MySQL on sync, then reviewed and pushed
/// to Oracle by an admin from the web panel.
class NewClienteScreen extends ConsumerStatefulWidget {
  const NewClienteScreen({super.key});

  @override
  ConsumerState<NewClienteScreen> createState() => _NewClienteScreenState();
}

class _NewClienteScreenState extends ConsumerState<NewClienteScreen> {
  final _formKey = GlobalKey<FormState>();
  final _nombreController = TextEditingController();
  final _cedulaController = TextEditingController();
  final _ciudadController = TextEditingController();
  final _origenController = TextEditingController();
  bool _saving = false;

  @override
  void dispose() {
    _nombreController.dispose();
    _cedulaController.dispose();
    _ciudadController.dispose();
    _origenController.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() => _saving = true);

    final device = await ref.read(deviceIdentityProvider.future);

    await ref
        .read(syncQueueServiceProvider)
        .enqueue(
          module: 'clientes',
          endpoint: '/clientes',
          payload: {
            'uuid': const Uuid().v4(),
            'nombre': _nombreController.text.trim(),
            'cedula': _cedulaController.text.trim(),
            'ciudad': _ciudadController.text.trim(),
            'origen': _origenController.text.trim(),
            'device_id': device.uuid,
          },
        );

    _formKey.currentState!.reset();
    _nombreController.clear();
    _cedulaController.clear();
    _ciudadController.clear();
    _origenController.clear();

    if (!mounted) {
      return;
    }

    setState(() => _saving = false);

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Cliente guardado en el dispositivo. Toque sincronizar para enviarlo.'),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        const Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text('Nuevo cliente', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            SyncButton(module: 'clientes'),
          ],
        ),
        const SizedBox(height: 16),
        Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextFormField(
                controller: _nombreController,
                decoration: const InputDecoration(
                  labelText: 'Nombre',
                  border: OutlineInputBorder(),
                ),
                validator: (value) =>
                    (value == null || value.trim().isEmpty) ? 'Campo requerido' : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _cedulaController,
                decoration: const InputDecoration(
                  labelText: 'Cédula',
                  border: OutlineInputBorder(),
                ),
                keyboardType: TextInputType.number,
                validator: (value) =>
                    (value == null || value.trim().isEmpty) ? 'Campo requerido' : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _ciudadController,
                decoration: const InputDecoration(
                  labelText: 'Ciudad',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _origenController,
                decoration: const InputDecoration(
                  labelText: 'Origen',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 20),
              FilledButton(
                onPressed: _saving ? null : _save,
                style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(48)),
                child: _saving
                    ? const SizedBox(
                        height: 18,
                        width: 18,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : const Text('Guardar'),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
