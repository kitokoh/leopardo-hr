import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:verinox_customer/features/support/verinox_ticket_detail_sheet.dart';

final customerNotificationsProvider =
    FutureProvider.family<CustomerNotificationInbox, ApiClient>((
      ref,
      api,
    ) async {
      final response = await api.requestWithRetry<Map<String, dynamic>>(
        '/user/notifications',
        useUserSession: true,
      );
      final payload = response.data;
      final data = payload?['data'];
      final meta = payload?['meta'];
      if (data is! List || meta is! Map || meta['unread'] is! num) {
        throw const FormatException('Bildirim yanıtı geçersiz.');
      }
      return CustomerNotificationInbox(
        items: data
            .whereType<Map>()
            .map(
              (row) =>
                  CustomerNotification.fromJson(row.cast<String, dynamic>()),
            )
            .where((notification) => notification.id > 0)
            .toList(),
        unread: (meta['unread'] as num).toInt(),
      );
    });

class CustomerNotificationInbox {
  const CustomerNotificationInbox({required this.items, required this.unread});

  final List<CustomerNotification> items;
  final int unread;
}

class CustomerNotification {
  const CustomerNotification({
    required this.id,
    required this.type,
    required this.title,
    required this.body,
    required this.data,
    required this.read,
    required this.createdAt,
  });

  final int id;
  final String type;
  final String title;
  final String body;
  final Map<String, dynamic> data;
  final bool read;
  final DateTime? createdAt;

  factory CustomerNotification.fromJson(Map<String, dynamic> json) {
    final rawData = json['data'];
    final rawDate = json['created_at'];
    return CustomerNotification(
      id: (json['id'] as num?)?.toInt() ?? 0,
      type: json['type']?.toString() ?? '',
      title: json['title']?.toString() ?? 'Bildirim',
      body: json['body']?.toString() ?? '',
      data: rawData is Map ? rawData.cast<String, dynamic>() : const {},
      read: json['read'] == true,
      createdAt: rawDate is String ? DateTime.tryParse(rawDate) : null,
    );
  }
}

class CustomerNotificationInboxSection extends ConsumerWidget {
  const CustomerNotificationInboxSection({required this.api, super.key});

  final ApiClient api;

  static final _uuid = RegExp(
    r'^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$',
    caseSensitive: false,
  );

  Future<void> _markRead(WidgetRef ref, {int? notificationId}) async {
    final path = notificationId == null
        ? '/user/notifications/read-all'
        : '/user/notifications/$notificationId/read';
    await api.requestWithRetry<Map<String, dynamic>>(
      path,
      method: 'POST',
      useUserSession: true,
    );
    ref.invalidate(customerNotificationsProvider(api));
  }

  Future<void> _open(
    WidgetRef ref,
    BuildContext context,
    CustomerNotification notification,
  ) async {
    try {
      if (!notification.read) {
        await _markRead(ref, notificationId: notification.id);
      }
      final accountId = notification.data['account_id']?.toString() ?? '';
      final ticketId = notification.data['ticket_id']?.toString() ?? '';
      if (notification.type == 'verinox_support_reply' &&
          _uuid.hasMatch(accountId) &&
          _uuid.hasMatch(ticketId) &&
          context.mounted) {
        await showModalBottomSheet<void>(
          context: context,
          isScrollControlled: true,
          useSafeArea: true,
          builder: (_) => FractionallySizedBox(
            heightFactor: 0.92,
            child: VerinoxTicketDetailSheet(
              api: api,
              accountId: accountId,
              ticketId: ticketId,
            ),
          ),
        );
      }
    } catch (error) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final inbox = ref.watch(customerNotificationsProvider(api));
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Gelen kutusu',
                        style: Theme.of(context).textTheme.titleMedium
                            ?.copyWith(fontWeight: FontWeight.w700),
                      ),
                      inbox.when(
                        data: (value) => Text('${value.unread} okunmamış'),
                        loading: () => const Text('Bildirimler yükleniyor…'),
                        error: (_, _) => const Text('Bildirimler alınamadı.'),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  tooltip: 'Bildirimleri yenile',
                  onPressed: () =>
                      ref.invalidate(customerNotificationsProvider(api)),
                  icon: const Icon(Icons.refresh),
                ),
              ],
            ),
            inbox.when(
              loading: () => const Padding(
                padding: EdgeInsets.symmetric(vertical: 18),
                child: Center(child: CircularProgressIndicator()),
              ),
              error: (_, _) => Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Bildirimler geçici olarak alınamıyor.',
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
                  TextButton(
                    onPressed: () =>
                        ref.invalidate(customerNotificationsProvider(api)),
                    child: const Text('Yeniden dene'),
                  ),
                ],
              ),
              data: (value) {
                if (value.items.isEmpty) {
                  return const Padding(
                    padding: EdgeInsets.symmetric(vertical: 12),
                    child: Text('Şu anda bildiriminiz yok.'),
                  );
                }
                return Column(
                  children: [
                    if (value.unread > 0)
                      Align(
                        alignment: Alignment.centerRight,
                        child: TextButton.icon(
                          onPressed: () async {
                            try {
                              await _markRead(ref);
                            } catch (error) {
                              if (!context.mounted) return;
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(
                                    error.toString().replaceFirst(
                                      'Exception: ',
                                      '',
                                    ),
                                  ),
                                ),
                              );
                            }
                          },
                          icon: const Icon(Icons.done_all),
                          label: const Text('Tümünü okundu işaretle'),
                        ),
                      ),
                    ...value.items.map(
                      (notification) => ListTile(
                        contentPadding: EdgeInsets.zero,
                        leading: Icon(
                          notification.read
                              ? Icons.notifications_none
                              : Icons.notifications_active_outlined,
                          color: notification.read
                              ? Colors.black54
                              : AppColors.verinoxCustomerPrimary,
                        ),
                        title: Text(
                          notification.title,
                          style: TextStyle(
                            fontWeight: notification.read
                                ? FontWeight.w500
                                : FontWeight.w700,
                          ),
                        ),
                        subtitle: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(notification.body),
                            if (notification.createdAt != null)
                              Text(
                                notification.createdAt!
                                    .toLocal()
                                    .toString()
                                    .substring(0, 16),
                                style: Theme.of(context).textTheme.bodySmall,
                              ),
                            if (notification.type == 'verinox_support_reply')
                              const Text('Destek talebini görüntüle'),
                          ],
                        ),
                        isThreeLine: notification.createdAt != null,
                        onTap: () => _open(ref, context, notification),
                      ),
                    ),
                  ],
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}
