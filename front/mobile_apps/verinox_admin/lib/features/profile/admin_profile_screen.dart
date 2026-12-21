import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:verinox_admin/core/admin_state.dart';
import 'package:verinox_admin/core/widgets/admin_components.dart';

class AdminProfileScreen extends ConsumerWidget {
  const AdminProfileScreen({super.key});
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(adminAuthProvider).user ?? const <String, dynamic>{};
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const AdminBrand(),
        const SizedBox(height: 28),
        Text(
          'Operatör profili',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 14),
        Card(
          child: ListTile(
            leading: const CircleAvatar(
              child: Icon(Icons.admin_panel_settings_outlined),
            ),
            title: Text(user['name']?.toString() ?? 'Verinox operatörü'),
            subtitle: Text(user['email']?.toString() ?? ''),
          ),
        ),
        const SizedBox(height: 12),
        const AdminNotice(
          text: 'Operatör işlemleri için MFA ve API yetkileri gerekir. Bu uygulama tek başına erişim yetkisi vermez.',
        ),
        const SizedBox(height: 12),
        OutlinedButton.icon(
          onPressed: () => ref.read(adminAuthProvider.notifier).logout(),
          icon: const Icon(Icons.logout),
          label: const Text('Çıkış yap'),
        ),
      ],
    );
  }
}
