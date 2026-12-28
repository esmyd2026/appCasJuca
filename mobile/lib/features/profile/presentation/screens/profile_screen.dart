import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../authentication/presentation/providers/auth_provider.dart';

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(authProvider).user;

    if (user == null) {
      return const SizedBox.shrink();
    }

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        _InfoTile(label: 'Nombre completo', value: user.fullName),
        _InfoTile(label: 'Usuario', value: user.username),
        _InfoTile(label: 'Correo electrónico', value: user.email),
        const SizedBox(height: 16),
        Text('Roles', style: Theme.of(context).textTheme.titleMedium),
        Wrap(spacing: 6, children: user.roles.map((role) => Chip(label: Text(role))).toList()),
        const SizedBox(height: 16),
        Text('Permisos', style: Theme.of(context).textTheme.titleMedium),
        Wrap(
          spacing: 6,
          runSpacing: 6,
          children: user.permissions
              .map(
                (permission) => Chip(
                  label: Text(permission, style: const TextStyle(fontSize: 11)),
                  visualDensity: VisualDensity.compact,
                ),
              )
              .toList(),
        ),
      ],
    );
  }
}

class _InfoTile extends StatelessWidget {
  const _InfoTile({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(color: Colors.black54, fontSize: 12)),
          Text(value, style: const TextStyle(fontSize: 16)),
        ],
      ),
    );
  }
}
