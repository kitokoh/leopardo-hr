import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:verinox_customer/core/customer_state.dart';
import 'package:verinox_customer/core/widgets/customer_components.dart';
import 'package:verinox_customer/features/support/customer_ticket_dialog.dart';
import 'package:verinox_customer/features/workspace/workspace_date.dart';

class CustomerWorkspaceScreen extends ConsumerWidget {
  const CustomerWorkspaceScreen({
    super.key,
    required this.accountId,
    required this.accountName,
  });

  final String accountId;
  final String accountName;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final workspace = ref.watch(customerWorkspaceProvider(accountId));
    return Scaffold(
      appBar: AppBar(title: Text(accountName)),
      body: RefreshIndicator(
        onRefresh: () async {
          try {
            ref.invalidate(customerWorkspaceProvider(accountId));
            await ref.read(customerWorkspaceProvider(accountId).future);
          } catch (_) {
            // The provider renders its error and offers a retry.
          }
        },
        child: workspace.when(
          skipLoadingOnRefresh: false,
          loading: () => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              SizedBox(height: 180),
              Center(child: CircularProgressIndicator()),
            ],
          ),
          error: (_, _) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(20),
            children: [
              CustomerMessageCard(
                text: 'Hesap bilgileri yüklenemedi. Bağlantınızı kontrol edip yeniden deneyin.',
                onRetry: () =>
                    ref.invalidate(customerWorkspaceProvider(accountId)),
              ),
            ],
          ),
          data: (data) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(20, 18, 20, 32),
            children: [
              const CustomerBrandMark(compact: true),
              const SizedBox(height: 20),
              Text(
                'Hizmetler ve faturalar',
                style: Theme.of(context).textTheme.headlineSmall
                    ?.copyWith(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 6),
              if (data.services.items.isNotEmpty ||
                  data.mailboxes.items.isNotEmpty ||
                  data.invoices.items.isNotEmpty)
                const Text(
                  'Ayrıntılar ve destek için bir kayıt seçin.',
                  style: TextStyle(color: Colors.black54),
                ),
              const SizedBox(height: 18),
              _WorkspaceSection(
                title: 'Hizmetler',
                icon: Icons.dns_outlined,
                section: data.services,
                itemBuilder: _serviceTile,
              ),
              _WorkspaceSection(
                title: 'E-posta kutuları',
                icon: Icons.alternate_email,
                section: data.mailboxes,
                itemBuilder: _mailboxTile,
              ),
              _WorkspaceSection(
                title: 'Faturalar',
                icon: Icons.receipt_long_outlined,
                section: data.invoices,
                itemBuilder: _invoiceTile,
              ),
              OutlinedButton.icon(
                onPressed: () => openCustomerTicket(
                  context,
                  accountId: accountId,
                  accountName: accountName,
                ),
                icon: const Icon(Icons.support_agent),
                label: const Text('Hesap için destek al'),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _serviceTile(Map<String, dynamic> item) {
    final name = _text(item['name']) ?? 'Hizmet';
    final renewal = formatWorkspaceDate(item['renewal_at']);
    final renewalLabel = isWorkspaceInstant(item['renewal_at'])
        ? 'Yenileme (UTC)'
        : 'Yenileme';
    final type = switch (item['service_type']) {
      'domain' => 'Alan adı',
      'hosting' => 'Hosting',
      'vds' => 'Sanal sunucu',
      'backup' => 'Yedekleme',
      'email' => 'Kurumsal e-posta',
      _ => null,
    };
    return _entry(
      title: name,
      summary: _status(item['status']),
      details: [
        if (type != null) 'Hizmet türü: $type',
        renewal == null
            ? 'Yenileme tarihi belirtilmedi.'
            : '$renewalLabel: $renewal',
      ],
      category: switch (item['service_type']) {
        'domain' => 'domain',
        'hosting' => 'hosting',
        _ => 'technical',
      },
      subject: 'Hizmet desteği · $name',
    );
  }

  Widget _mailboxTile(Map<String, dynamic> item) {
    final used = _bytes(item['used_bytes']);
    final quota = _bytes(item['quota_bytes']);
    return _entry(
      title: _text(item['address']) ?? 'E-posta kutusu',
      summary: _status(item['status']),
      details: [
        if (used != null) 'Kullanılan alan: $used',
        if (quota != null) 'Kota: $quota',
        if (quota == null && used == null) 'Kullanım bilgisi belirtilmedi.',
      ],
      category: 'technical',
      subject: 'Kurumsal e-posta desteği',
    );
  }

  Widget _invoiceTile(Map<String, dynamic> item) {
    final number = _text(item['number']) ?? 'Fatura';
    final due = formatWorkspaceDate(item['due_at']);
    final paid = item['status'] == 'paid'
        ? formatWorkspaceDate(item['paid_at'])
        : null;
    final dueLabel = isWorkspaceInstant(item['due_at'])
        ? 'Son ödeme tarihi (UTC)'
        : 'Son ödeme tarihi';
    final paidLabel = isWorkspaceInstant(item['paid_at'])
        ? 'Ödeme tarihi (UTC)'
        : 'Ödeme tarihi';
    final amount = formatInvoiceTotal(item['total_minor'], item['currency']);
    return _entry(
      title: number,
      summary: [_status(item['status']), ?amount].join(' · '),
      details: [
        if (amount == null) 'Tutar bilgisi gösterilemiyor.',
        if (due != null) '$dueLabel: $due',
        if (paid != null) '$paidLabel: $paid',
        if (item['pdf_available'] == true) 'Fatura belgesi hazır.',
        if (const {'open', 'overdue', 'unpaid'}.contains(item['status']))
          'Uygulama üzerinden ödeme henüz kullanılamıyor.',
      ],
      category: 'billing',
      subject: 'Fatura desteği · $number',
    );
  }

  Widget _entry({
    required String title,
    required String summary,
    required List<String> details,
    required String category,
    required String subject,
  }) => ExpansionTile(
    title: Text(title),
    subtitle: Text(summary),
    expandedCrossAxisAlignment: CrossAxisAlignment.stretch,
    childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
    children: [
      for (final detail in details) Text(detail),
      const SizedBox(height: 8),
      Builder(
        builder: (context) => OutlinedButton.icon(
          icon: const Icon(Icons.support_agent),
          label: const Text('Destek talebi aç'),
          onPressed: () => openCustomerTicket(
            context,
            accountId: accountId,
            accountName: accountName,
            category: category,
            subject: subject.runes.length <= 200 ? subject : '',
          ),
        ),
      ),
    ],
  );

  static String? _text(Object? value) {
    if (value is! String || value.trim().isEmpty) return null;
    return value.trim();
  }

  static String _status(Object? value) {
    final status = _text(value);
    return switch (status) {
      'active' => 'Etkin',
      'pending' => 'Bekliyor',
      'suspended' => 'Askıda',
      'paid' => 'Ödendi',
      'overdue' => 'Vadesi geçti',
      'open' => 'Açık',
      'cancelled' => 'İptal edildi',
      'unpaid' => 'Ödenmedi',
      'refunded' => 'İade edildi',
      'expired' => 'Süresi doldu',
      _ => 'Bilinmiyor',
    };
  }

  static String? _bytes(Object? value) {
    if (value is! int || value < 0) return null;
    final bytes = value.toDouble();
    if (bytes < 1024) return '${bytes.toStringAsFixed(0)} B';
    if (bytes < 1024 * 1024) return '${(bytes / 1024).toStringAsFixed(1)} KB';
    if (bytes < 1024 * 1024 * 1024) {
      return '${(bytes / (1024 * 1024)).toStringAsFixed(1)} MB';
    }
    return '${(bytes / (1024 * 1024 * 1024)).toStringAsFixed(1)} GB';
  }
}

/// The commercial offer specifies TRY in kuruş. Do not assume the same
/// scale for currencies without a contract, or round through a double.
String? formatInvoiceTotal(Object? minor, Object? currency) {
  if (currency != 'TRY' ||
      minor is! int ||
      minor < 0 ||
      minor > 9007199254740991) {
    return null;
  }
  final whole = (minor ~/ 100).toString();
  final groups = <String>[];
  for (var end = whole.length; end > 0; end -= 3) {
    groups.add(whole.substring(end < 3 ? 0 : end - 3, end));
  }
  return "${groups.reversed.join('.')},${(minor % 100).toString().padLeft(2, '0')} TRY";
}

class _WorkspaceSection extends StatelessWidget {
  const _WorkspaceSection({
    required this.title,
    required this.icon,
    required this.section,
    required this.itemBuilder,
  });

  final String title;
  final IconData icon;
  final CustomerWorkspaceSection section;
  final Widget Function(Map<String, dynamic>) itemBuilder;

  @override
  Widget build(BuildContext context) {
    if (!section.available) {
      final detail = switch (section.reasonCode) {
        'billing_not_configured' => 'Faturalama bağlantısı henüz kurulmadı.',
        'provider_not_configured' =>
          'Bu hizmet için sağlayıcı bağlantısı henüz kurulmadı.',
        _ => 'Bilgiler şu anda alınamıyor. Lütfen daha sonra tekrar deneyin.',
      };
      return Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: CustomerSectionCard(icon: icon, title: title, detail: detail),
      );
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
              child: Row(
                children: [
                  Icon(icon),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      title,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                  ),
                ],
              ),
            ),
            if (section.items.isEmpty)
              const Padding(
                padding: EdgeInsets.fromLTRB(16, 10, 16, 12),
                child: Text('Bu hesapta henüz kayıt yok.'),
              )
            else
              ...section.items.map(itemBuilder),
          ],
        ),
      ),
    );
  }
}
