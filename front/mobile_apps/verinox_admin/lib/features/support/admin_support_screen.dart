import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:verinox_admin/core/admin_request_helpers.dart';
import 'package:verinox_admin/core/admin_state.dart';
import 'package:verinox_admin/core/widgets/admin_components.dart';

class AdminSupportScreen extends ConsumerWidget {
  const AdminSupportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => RefreshIndicator(
    onRefresh: () => ref.refresh(adminTicketsProvider.future),
    child: ListView(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
      children: [
        const AdminBrand(),
        const SizedBox(height: 26),
        Text(
          'Destek talepleri',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 6),
        const Text(
          'Müşteri mesajları gizlidir ve işlemler kayıt altına alınır.',
        ),
        const SizedBox(height: 16),
        ref
            .watch(adminTicketsProvider)
            .when(
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.all(24),
                  child: CircularProgressIndicator(),
                ),
              ),
              error: (error, _) => AdminError(
                text: 'Destek talepleri yüklenemedi. Operatör yetkisini ve bağlantıyı kontrol edin.',
                onRetry: () => ref.invalidate(adminTicketsProvider),
              ),
              data: (tickets) => tickets.isEmpty
                  ? const AdminNotice(text: 'Bekleyen destek talebi yok.')
                  : Column(
                      children: tickets
                          .map(
                            (ticket) => Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              child: ListTile(
                                leading: const Icon(
                                  Icons.confirmation_number_outlined,
                                ),
                                title: Text(ticket.subject),
                                subtitle: Text(
                                  '${ticket.accountName} · ${adminStatusLabel(ticket.status)} · ${ticket.priority}',
                                ),
                                trailing: const Icon(Icons.chevron_right),
                                onTap: () => _openTicket(context, ref, ticket),
                              ),
                            ),
                          )
                          .toList(),
                    ),
            ),
      ],
    ),
  );

  Future<void> _openTicket(
    BuildContext context,
    WidgetRef ref,
    AdminTicket ticket,
  ) async {
    try {
      final response = await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/verinox/support-tickets/${ticket.id}',
            maxRetriesOverride: 0,
          );
      final data =
          asAdminMap(response.data?['data']) ?? const <String, dynamic>{};
      if (!context.mounted) return;
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        builder: (context) => _TicketSheet(ticket: ticket, detail: data),
      );
      ref.invalidate(adminTicketsProvider);
    } catch (error) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
        ),
      );
    }
  }
}

class _TicketSheet extends ConsumerStatefulWidget {
  const _TicketSheet({required this.ticket, required this.detail});
  final AdminTicket ticket;
  final Map<String, dynamic> detail;
  @override
  ConsumerState<_TicketSheet> createState() => _TicketSheetState();
}

class _TicketSheetState extends ConsumerState<_TicketSheet> {
  final _reply = TextEditingController();
  bool _sending = false;
  String? _pendingReplyBody;
  String? _pendingReplyKey;

  @override
  void dispose() {
    _reply.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final messages = widget.detail['messages'];
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.fromLTRB(
          20,
          18,
          20,
          MediaQuery.viewInsetsOf(context).bottom + 20,
        ),
        child: SizedBox(
          height: MediaQuery.sizeOf(context).height * .78,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                widget.ticket.subject,
                style: Theme.of(context).textTheme.titleLarge
                    ?.copyWith(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 4),
              Text(
                '${widget.ticket.accountName} · ${adminStatusLabel(widget.ticket.status)}',
              ),
              const Divider(height: 24),
              Expanded(
                child: messages is List && messages.isNotEmpty
                    ? ListView(
                        children: messages.whereType<Map>().map((message) {
                          final row = message.cast<String, dynamic>();
                          return Card(
                            child: Padding(
                              padding: const EdgeInsets.all(12),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    row['sender_type']?.toString() == 'platform'
                                        ? 'Verinox ekibi'
                                        : 'Müşteri',
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  const SizedBox(height: 6),
                                  Text(row['body']?.toString() ?? ''),
                                ],
                              ),
                            ),
                          );
                        }).toList(),
                      )
                    : const Center(child: Text('Henüz mesaj yok.')),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _reply,
                minLines: 2,
                maxLines: 4,
                maxLength: 5000,
                decoration: const InputDecoration(labelText: 'Müşteriye yanıt'),
              ),
              const SizedBox(height: 8),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _sending ? null : _sendReply,
                  child: _sending
                      ? const SizedBox.square(
                          dimension: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Yanıtı gönder'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _sendReply() async {
    final body = _reply.text.trim();
    if (body.length < 2) return;
    if (_pendingReplyBody != body || _pendingReplyKey == null) {
      _pendingReplyBody = body;
      _pendingReplyKey = createAdminIdempotencyKey();
    }
    final idempotencyKey = _pendingReplyKey!;
    setState(() => _sending = true);
    try {
      await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/verinox/support-tickets/${widget.ticket.id}/reply',
            method: 'POST',
            data: {'message': body},
            options: Options(headers: {'Idempotency-Key': idempotencyKey}),
            maxRetriesOverride: 0,
          );
      _pendingReplyBody = null;
      _pendingReplyKey = null;
      if (mounted) Navigator.pop(context);
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(error.toString().replaceFirst('Exception: ', '')),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }
}
