import 'package:dio/dio.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:verinox_customer/core/customer_state.dart';
import 'package:verinox_customer/core/widgets/customer_components.dart';
import 'package:verinox_customer/features/support/verinox_ticket_detail_sheet.dart';

class CustomerSupportScreen extends ConsumerWidget {
  const CustomerSupportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final accounts = ref.watch(accountsProvider);
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const CustomerBrandMark(compact: true),
        const SizedBox(height: 26),
        Text(
          'Destek merkezi',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 6),
        const Text('Taleplerinizi takip edin ve ekibimizle iletişim kurun.'),
        const SizedBox(height: 20),
        accounts.when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (error, _) => CustomerMessageCard(
            text: 'Alanlar yüklenemedi. Bağlantınızı kontrol edip yeniden deneyin.',
            onRetry: () => ref.invalidate(accountsProvider),
          ),
          data: (items) => items.isEmpty
              ? const CustomerSectionCard(
                  icon: Icons.info_outline,
                  title: 'Şirket alanı yok',
                  detail:
                      'Destek talebi açmak için bir şirket alanı oluşturun.',
                )
              : Column(
                  children: items
                      .map(
                        (account) => account.role == 'owner'
                            ? _AccountTickets(account: account)
                            : _MemberSupportNotice(account: account),
                      )
                      .toList(),
                ),
        ),
      ],
    );
  }
}

class _MemberSupportNotice extends StatelessWidget {
  const _MemberSupportNotice({required this.account});

  final CustomerAccount account;

  @override
  Widget build(BuildContext context) => Card(
    margin: const EdgeInsets.only(bottom: 16),
    child: ListTile(
      leading: const Icon(Icons.info_outline),
      title: Text(account.name),
      subtitle: const Text(
        'Destek talepleri bu aşamada hesap sahibine açıktır. Ekip üyeliğiniz salt okunur erişim sağlar.',
      ),
    ),
  );
}

class _AccountTickets extends ConsumerWidget {
  const _AccountTickets({required this.account});
  final CustomerAccount account;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tickets = ref.watch(ticketsProvider(account.id));
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                account.name,
                style: Theme.of(context).textTheme.titleMedium
                    ?.copyWith(fontWeight: FontWeight.w700),
              ),
            ),
            IconButton(
              onPressed: () => _newTicket(context, ref),
              icon: const Icon(Icons.add_circle_outline),
              tooltip: 'Yeni talep',
            ),
          ],
        ),
        tickets.when(
          loading: () => const LinearProgressIndicator(),
          error: (error, _) => CustomerMessageCard(
            text: 'Destek talepleri yüklenemedi.',
            onRetry: () => ref.invalidate(ticketsProvider(account.id)),
          ),
          data: (items) => items.isEmpty
              ? const Padding(
                  padding: EdgeInsets.only(bottom: 22),
                  child: Text(
                    'Henüz destek talebi yok.',
                    style: TextStyle(color: Colors.black54),
                  ),
                )
              : Column(
                  children: items
                      .map(
                        (ticket) => Card(
                          margin: const EdgeInsets.only(bottom: 8),
                          child: ListTile(
                            leading: const Icon(
                              Icons.confirmation_number_outlined,
                            ),
                            title: Text(ticket.subject),
                            subtitle: Text(_statusLabel(ticket.status)),
                            trailing: const Icon(Icons.chevron_right),
                            onTap: () => showModalBottomSheet<void>(
                              context: context,
                              isScrollControlled: true,
                              useSafeArea: true,
                              builder: (_) => FractionallySizedBox(
                                heightFactor: 0.92,
                                child: VerinoxTicketDetailSheet(
                                  api: ref.read(apiClientProvider),
                                  accountId: account.id,
                                  ticketId: ticket.id,
                                ),
                              ),
                            ),
                          ),
                        ),
                      )
                      .toList(),
                ),
        ),
        const SizedBox(height: 16),
      ],
    );
  }

  Future<void> _newTicket(BuildContext context, WidgetRef ref) async {
    final subject = TextEditingController();
    final message = TextEditingController();
    final result = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Yeni destek talebi'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: subject,
                maxLength: 160,
                decoration: const InputDecoration(labelText: 'Konu'),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: message,
                minLines: 4,
                maxLines: 7,
                maxLength: 5000,
                decoration: const InputDecoration(labelText: 'Mesaj'),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('İptal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Gönder'),
          ),
        ],
      ),
    );
    if (result != true ||
        subject.text.trim().length < 3 ||
        message.text.trim().length < 10) {
      return;
    }
    try {
      await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/verinox/customer-accounts/${account.id}/support-tickets',
            method: 'POST',
            useUserSession: true,
            data: {
              'subject': subject.text.trim(),
              'category': 'general',
              'message': message.text.trim(),
            },
            options: Options(
              headers: {'Idempotency-Key': createIdempotencyKey()},
            ),
          );
      ref.invalidate(ticketsProvider(account.id));
    } catch (error) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
        ),
      );
    } finally {
      subject.dispose();
      message.dispose();
    }
  }
}

String _statusLabel(String status) => switch (status) {
  'open' => 'Açık',
  'in_progress' => 'İşlemde',
  'resolved' => 'Çözüldü',
  'closed' => 'Kapalı',
  _ => 'Beklemede',
};
