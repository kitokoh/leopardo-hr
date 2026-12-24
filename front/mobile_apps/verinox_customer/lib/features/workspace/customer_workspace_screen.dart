import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:verinox_customer/core/customer_state.dart';
import 'package:verinox_customer/core/widgets/customer_components.dart';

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
        onRefresh:
            () => ref.refresh(customerWorkspaceProvider(accountId).future),
        child: workspace.when(
          loading:
              () => const ListView(
                children: [
                  SizedBox(height: 180),
                  Center(child: CircularProgressIndicator()),
                ],
              ),
          error:
              (_, _) => ListView(
                padding: const EdgeInsets.all(20),
                children: [
                  CustomerMessageCard(
                    text:
                        'Hesap bilgileri yüklenemedi. Bağlantınızı kontrol edip yeniden deneyin.',
                    onRetry:
                        () => ref.invalidate(
                          customerWorkspaceProvider(accountId),
                        ),
                  ),
                ],
              ),
          data:
              (data) => ListView(
                padding: const EdgeInsets.fromLTRB(20, 18, 20, 32),
                children: [
                  const CustomerBrandMark(compact: true),
                  const SizedBox(height: 20),
                  Text(
                    'Hizmetler ve faturalar',
                    style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 6),
                  const Text(
                    'Yalnızca hesap için doğrulanmış sunucu verileri gösterilir.',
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
                ],
              ),
        ),
      ),
    );
  }

  static Widget _serviceTile(Map<String, dynamic> item) {
    final name = _text(item['name']) ?? 'Hizmet';
    final status = _status(item['status']);
    final renewal = _date(item['renews_at'] ?? item['renewal_at']);
    return ListTile(
      leading: const Icon(Icons.dns_outlined),
      title: Text(name),
      subtitle: Text(
        renewal == null
            ? 'Durum: $status'
            : 'Durum: $status · Yenileme: $renewal',
      ),
    );
  }

  static Widget _mailboxTile(Map<String, dynamic> item) {
    final address = _text(item['address']) ?? 'E-posta kutusu';
    final used = _bytes(item['used_bytes']);
    final quota = _bytes(item['quota_bytes']);
    final usage = used == null || quota == null ? null : '$used / $quota';
    return ListTile(
      leading: const Icon(Icons.alternate_email),
      title: Text(address),
      subtitle: Text(
        usage == null
            ? 'Durum: ${_status(item['status'])}'
            : 'Durum: ${_status(item['status'])} · Kullanım: $usage',
      ),
    );
  }

  static Widget _invoiceTile(Map<String, dynamic> item) {
    final number = _text(item['number']) ?? 'Fatura';
    final dueAt = _date(item['due_at'] ?? item['due_date']);
    final documentAvailable = item['pdf_available'] == true;
    final detail =
        dueAt == null
            ? 'Durum: ${_status(item['status'])}'
            : 'Durum: ${_status(item['status'])} · Vade: $dueAt';
    return ListTile(
      leading: const Icon(Icons.receipt_long_outlined),
      title: Text(number),
      subtitle: Text(documentAvailable ? '$detail · Belge hazır' : detail),
    );
  }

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
      null => 'Bilinmiyor',
      _ => status,
    };
  }

  static String? _date(Object? value) {
    if (value is! String) return null;
    final parsed = DateTime.tryParse(value);
    if (parsed == null) return null;
    final local = parsed.toLocal();
    final month = local.month.toString().padLeft(2, '0');
    final day = local.day.toString().padLeft(2, '0');
    return '$day.$month.${local.year}';
  }

  static String? _bytes(Object? value) {
    if (value is! num || value < 0) return null;
    final bytes = value.toDouble();
    if (bytes < 1024) return '${bytes.toStringAsFixed(0)} B';
    if (bytes < 1024 * 1024) return '${(bytes / 1024).toStringAsFixed(1)} KB';
    if (bytes < 1024 * 1024 * 1024) {
      return '${(bytes / (1024 * 1024)).toStringAsFixed(1)} MB';
    }
    return '${(bytes / (1024 * 1024 * 1024)).toStringAsFixed(1)} GB';
  }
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
      final detail =
          section.reasonCode == 'billing_not_configured'
              ? 'Faturalama bağlantısı kurulmadığı için doğrulanmış fatura verisi gösterilemiyor.'
              : 'Sağlayıcı bağlantısı kurulmadığı için doğrulanmış hizmet verisi gösterilemiyor.';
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
                  Text(
                    title,
                    style: const TextStyle(fontWeight: FontWeight.w700),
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
