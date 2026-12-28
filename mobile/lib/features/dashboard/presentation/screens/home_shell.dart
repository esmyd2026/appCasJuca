import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../authentication/presentation/providers/auth_provider.dart';
import '../../../clientes/presentation/screens/new_cliente_screen.dart';
import '../../../devices/presentation/screens/device_info_screen.dart';
import '../../../profile/presentation/screens/profile_screen.dart';
import 'dashboard_screen.dart';

/// The authenticated shell: a drawer menu built from the user's permissions,
/// plus the three Phase 1 screens. Hiding a tile here is a convenience, not
/// security — every action it leads to is re-checked by the Laravel backend.
class HomeShell extends ConsumerStatefulWidget {
  const HomeShell({super.key});

  @override
  ConsumerState<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends ConsumerState<HomeShell> {
  int _index = 0;

  static const _screens = [
    DashboardScreen(),
    ProfileScreen(),
    DeviceInfoScreen(),
    NewClienteScreen(),
  ];
  static const _titles = ['Dashboard', 'Mi perfil', 'Dispositivo', 'Clientes'];

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(authProvider).user;
    final canSeeInventory = user?.can('inventory.view') ?? false;

    return Scaffold(
      appBar: AppBar(title: Text(_titles[_index])),
      drawer: Drawer(
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            DrawerHeader(
              decoration: BoxDecoration(color: Theme.of(context).colorScheme.primary),
              child: Align(
                alignment: Alignment.bottomLeft,
                child: Text(
                  user?.fullName ?? '',
                  style: const TextStyle(color: Colors.white, fontSize: 18),
                ),
              ),
            ),
            ListTile(
              leading: const Icon(Icons.dashboard_outlined),
              title: const Text('Dashboard'),
              selected: _index == 0,
              onTap: () => _select(0),
            ),
            ListTile(
              leading: const Icon(Icons.person_outline),
              title: const Text('Mi perfil'),
              selected: _index == 1,
              onTap: () => _select(1),
            ),
            ListTile(
              leading: const Icon(Icons.phone_android_outlined),
              title: const Text('Dispositivo'),
              selected: _index == 2,
              onTap: () => _select(2),
            ),
            ListTile(
              leading: const Icon(Icons.badge_outlined),
              title: const Text('Clientes'),
              selected: _index == 3,
              onTap: () => _select(3),
            ),
            if (canSeeInventory)
              const ListTile(
                enabled: false,
                leading: Icon(Icons.inventory_2_outlined),
                title: Text('Inventario'),
                subtitle: Text('Próximamente'),
              ),
            const Divider(),
            ListTile(
              leading: const Icon(Icons.logout),
              title: const Text('Cerrar sesión'),
              onTap: () => ref.read(authProvider.notifier).logout(),
            ),
          ],
        ),
      ),
      body: _screens[_index],
    );
  }

  void _select(int index) {
    setState(() => _index = index);
    Navigator.of(context).pop();
  }
}
