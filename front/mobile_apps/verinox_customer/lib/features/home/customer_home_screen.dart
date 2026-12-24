import 'package:dio/dio.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:verinox_customer/core/customer_state.dart';
import 'package:verinox_customer/core/widgets/customer_components.dart';
import 'package:verinox_customer/features/workspace/customer_workspace_screen.dart';

class CustomerHomeScreen extends ConsumerWidget {
  const CustomerHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final accounts = ref.watch(accountsProvider);
    final user =
        ref.watch(customerAuthProvider).user ?? const <String, dynamic>{};
    final name = user['name']?.toString().trim();
    return RefreshIndicator(
      onRefresh: () => ref.refresh(accountsProvider.future),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
        children: [
          const CustomerBrandMark(compact: true),
          const SizedBox(height: 30),
          Text(
            'Merhaba${name == null || name.isEmpty ? '' : ', $name'}',
            style: Theme.of(context).textTheme.headlineSmall
                ?.copyWith(fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 6),
          const Text(
            'Verinox hizmetlerinizi güvenle yönetin.',
            style: TextStyle(color: Colors.black54),
          ),
          const SizedBox(height: 26),
          Row(
            children: [
              Expanded(
                child: Text(
                  'İşletme hesaplarınız',
                  style: Theme.of(context).textTheme.titleLarge
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
              ),
              IconButton(
                onPressed: () => _createAccount(context, ref),
                icon: const Icon(Icons.add_circle_outline),
                tooltip: 'Hesap oluştur',
              ),
            ],
          ),
          const SizedBox(height: 8),
          accounts.when(
            loading: () => const Padding(
              padding: EdgeInsets.all(28),
              child: Center(child: CircularProgressIndicator()),
            ),
            error: (error, _) => CustomerMessageCard(
              text: 'Hesaplar yüklenemedi. Bağlantınızı kontrol edip yeniden deneyin.',
              onRetry: () => ref.invalidate(accountsProvider),
            ),
            data: (items) => items.isEmpty
                ? CustomerEmptyAccounts(
                    onCreate: () => _createAccount(context, ref),
                  )
                : Column(
                    children: items
                        .map(
                          (account) => Card(
                            margin: const EdgeInsets.only(bottom: 12),
                            child: ListTile(
                              contentPadding: const EdgeInsets.all(16),
                              leading: const CircleAvatar(
                                backgroundColor:
                                    AppColors.verinoxCustomerAccent,
                                child: Icon(
                                  Icons.business_outlined,
                                  color: AppColors.verinoxCustomerPrimary,
                                ),
                              ),
                              title: Text(
                                account.name,
                                style: const TextStyle(
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              subtitle: Text('Yetki: ${account.role}'),
                              trailing: Icon(
                                account.role == 'owner'
                                    ? Icons.chevron_right
                                    : Icons.lock_outline,
                              ),
                              onTap: account.role == 'owner'
                                  ? () => Navigator.of(context).push(
                                      MaterialPageRoute<void>(
                                        builder: (_) =>
                                            CustomerWorkspaceScreen(
                                              accountId: account.id,
                                              accountName: account.name,
                                            ),
                                      ),
                                    )
                                  : null,
                            ),
                          ),
                        )
                        .toList(),
                  ),
          ),
          const SizedBox(height: 22),
          const CustomerSectionCard(
            icon: Icons.shield_outlined,
            title: 'Hesabınız güvende',
            detail: 'Alanlarınız birbirinden ayrıdır ve yalnızca yetkili üyeler tarafından görüntülenebilir.',
          ),
        ],
      ),
    );
  }

  Future<void> _createAccount(BuildContext context, WidgetRef ref) async {
    final name = TextEditingController();
    final legalName = TextEditingController();
    final result = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Şirket alanı oluştur'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: name,
              maxLength: 160,
              decoration: const InputDecoration(labelText: 'Görünen ad'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: legalName,
              maxLength: 200,
              decoration: const InputDecoration(
                labelText: 'Ticari unvan (isteğe bağlı)',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('İptal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Oluştur'),
          ),
        ],
      ),
    );
    if (result != true || name.text.trim().length < 2) return;
    try {
      await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/verinox/customer-accounts',
            method: 'POST',
            useUserSession: true,
            data: {
              'display_name': name.text.trim(),
              'legal_name': legalName.text.trim().isEmpty
                  ? null
                  : legalName.text.trim(),
            },
            options: Options(
              headers: {'Idempotency-Key': createIdempotencyKey()},
            ),
          );
      ref.invalidate(accountsProvider);
    } catch (error) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
        ),
      );
    } finally {
      name.dispose();
      legalName.dispose();
    }
  }
}
