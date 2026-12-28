import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'features/authentication/presentation/providers/auth_provider.dart';
import 'features/authentication/presentation/providers/auth_state.dart';
import 'features/authentication/presentation/screens/login_screen.dart';
import 'features/dashboard/presentation/screens/home_shell.dart';
import 'shared/services/connectivity_provider.dart';
import 'shared/services/sync_provider.dart';

void main() {
  runApp(const ProviderScope(child: CasJucaApp()));
}

class CasJucaApp extends StatelessWidget {
  const CasJucaApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'CasJuca',
      theme: ThemeData(colorScheme: ColorScheme.fromSeed(seedColor: Colors.indigo)),
      home: const _AuthGate(),
    );
  }
}

/// Routes between the login screen and the authenticated shell purely from
/// [authProvider]'s status, so a 401 from any API call (session expired,
/// device revoked) drops the whole app back to login automatically.
class _AuthGate extends ConsumerStatefulWidget {
  const _AuthGate();

  @override
  ConsumerState<_AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends ConsumerState<_AuthGate> {
  bool _wasOnline = true;

  @override
  void initState() {
    super.initState();
    Future.microtask(() => ref.read(authProvider.notifier).restoreSession());
  }

  @override
  Widget build(BuildContext context) {
    final status = ref.watch(authProvider.select((state) => state.status));

    // When connectivity comes back, opportunistically refresh the profile
    // (roles/permissions may have changed) and push anything queued offline.
    // A network error from either call is swallowed by design — see
    // AuthNotifier.refreshProfile and SyncQueueService.processPending.
    ref.listen(connectivityProvider, (previous, next) {
      final isOnline = next.valueOrNull ?? false;
      if (isOnline && !_wasOnline) {
        ref.read(authProvider.notifier).refreshProfile();
        ref.read(syncQueueServiceProvider).processPending();
      }
      _wasOnline = isOnline;
    });

    return switch (status) {
      AuthStatus.unknown => const Scaffold(body: Center(child: CircularProgressIndicator())),
      AuthStatus.authenticated => const HomeShell(),
      AuthStatus.authenticating || AuthStatus.unauthenticated => const LoginScreen(),
    };
  }
}
