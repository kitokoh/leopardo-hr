import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:verinox_admin/core/admin_state.dart';
import 'package:verinox_admin/core/widgets/admin_components.dart';

class AdminOverviewScreen extends ConsumerWidget {
  const AdminOverviewScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => RefreshIndicator(
    onRefresh: () => ref.refresh(adminAccountsProvider.future),
    child: ListView(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
      children: [
        const AdminBrand(),
        const SizedBox(height: 26),
        Text(
          'Müşteri hesapları',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 6),
        const Text('Verinox müşteri alanları ve operasyon durumu.'),
        const SizedBox(height: 16),
        ref
            .watch(adminAccountsProvider)
            .when(
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.all(24),
                  child: CircularProgressIndicator(),
                ),
              ),
              error: (error, _) => AdminError(
                text: 'Hesaplar yüklenemedi. Operatör yetkisini ve bağlantıyı kontrol edin.',
                onRetry: () => ref.invalidate(adminAccountsProvider),
              ),
              data: (accounts) => accounts.isEmpty
                  ? const AdminNotice(text: 'Henüz kayıtlı müşteri alanı yok.')
                  : Column(
                      children: accounts
                          .map(
                            (account) => Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              child: ListTile(
                                leading: const CircleAvatar(
                                  child: Icon(Icons.business_outlined),
                                ),
                                title: Text(account.name),
                                subtitle: Text(
                                  '${account.status}${account.owner.isEmpty ? '' : ' · ${account.owner}'}',
                                ),
                                trailing: const Icon(Icons.chevron_right),
                              ),
                            ),
                          )
                          .toList(),
                    ),
            ),
        const SizedBox(height: 18),
        const AdminNotice(
          text: 'Faturalama, alan adı, barındırma ve kurulum kontrolleri için sağlayıcı ve ticari kuralların yapılandırılması gerekir.',
        ),
      ],
    ),
  );
}
