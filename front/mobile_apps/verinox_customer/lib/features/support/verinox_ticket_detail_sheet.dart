import 'dart:math';

import 'package:dio/dio.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/api/api_client.dart';

class VerinoxTicketDetailSheet extends ConsumerStatefulWidget {
  const VerinoxTicketDetailSheet({
    required this.api,
    required this.accountId,
    required this.ticketId,
    super.key,
  });

  final ApiClient api;
  final String accountId;
  final String ticketId;

  @override
  ConsumerState<VerinoxTicketDetailSheet> createState() =>
      _VerinoxTicketDetailSheetState();
}

class _VerinoxTicketDetailSheetState
    extends ConsumerState<VerinoxTicketDetailSheet> {
  final _replyController = TextEditingController();
  Map<String, dynamic>? _ticket;
  bool _loading = true;
  bool _busy = false;
  String? _error;
  String? _replyKey;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  @override
  void dispose() {
    _replyController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final response = await widget.api.requestWithRetry<Map<String, dynamic>>(
        '/verinox/customer-accounts/${widget.accountId}/support-tickets/${widget.ticketId}',
        useUserSession: true,
      );
      final data = response.data?['data'];
      if (data is! Map) {
        throw const FormatException('Destek talebi yanıtı geçersiz.');
      }
      if (!mounted) return;
      setState(() => _ticket = data.cast<String, dynamic>());
    } catch (error) {
      if (!mounted) return;
      setState(() => _error = error.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _reply() async {
    final message = _replyController.text.trim();
    if (_busy || message.length < 2 || message.length > 5000) return;
    final key = _replyKey ?? _idempotencyKey();
    _replyKey = key;
    setState(() => _busy = true);
    try {
      await widget.api.requestWithRetry<Map<String, dynamic>>(
        '/verinox/customer-accounts/${widget.accountId}/support-tickets/${widget.ticketId}/reply',
        method: 'POST',
        useUserSession: true,
        data: {'message': message},
        options: Options(headers: {'Idempotency-Key': key}),
      );
      _replyKey = null;
      _replyController.clear();
      await _load();
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
        ),
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final ticket = _ticket;
    final messages = ticket?['messages'];
    final status = ticket?['status']?.toString() ?? '';
    return Padding(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 12,
        bottom: MediaQuery.viewInsetsOf(context).bottom + 16,
      ),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  ticket?['subject']?.toString() ?? 'Destek talebi',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: Theme.of(context).textTheme.titleLarge
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
              ),
              IconButton(
                tooltip: 'Kapat',
                onPressed: () => Navigator.of(context).pop(),
                icon: const Icon(Icons.close),
              ),
            ],
          ),
          if (_loading) const LinearProgressIndicator(),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  Text(_error!, textAlign: TextAlign.center),
                  TextButton(
                    onPressed: _load,
                    child: const Text('Yeniden dene'),
                  ),
                ],
              ),
            ),
          if (ticket != null)
            Align(
              alignment: Alignment.centerLeft,
              child: Text(switch (status) {
                'open' => 'Açık',
                'pending' => 'Yanıt bekleniyor',
                'resolved' => 'Çözüldü',
                'closed' => 'Kapalı',
                _ => status,
              }),
            ),
          Expanded(
            child: _loading && ticket == null
                ? const Center(child: CircularProgressIndicator())
                : _error != null && ticket == null
                ? const SizedBox.shrink()
                : ListView(
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    children: [
                      if (messages is List)
                        ...messages.whereType<Map>().map((raw) {
                          final message = raw.cast<String, dynamic>();
                          final isPlatform =
                              message['sender_type'] == 'platform';
                          return Card(
                            color: isPlatform
                                ? Theme.of(context)
                                      .colorScheme
                                      .surfaceContainerHighest
                                : null,
                            child: Padding(
                              padding: const EdgeInsets.all(14),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    isPlatform ? 'Verinox Destek' : 'Hesabınız',
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  const SizedBox(height: 6),
                                  Text(message['body']?.toString() ?? ''),
                                ],
                              ),
                            ),
                          );
                        }),
                    ],
                  ),
          ),
          if (ticket != null && status != 'closed')
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Expanded(
                  child: TextField(
                    controller: _replyController,
                    enabled: !_busy,
                    minLines: 1,
                    maxLines: 4,
                    maxLength: 5000,
                    onChanged: (_) => setState(() => _replyKey = null),
                    decoration: const InputDecoration(
                      labelText: 'Yanıtınız',
                      border: OutlineInputBorder(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton.filled(
                  tooltip: 'Yanıt gönder',
                  onPressed: _busy || _replyController.text.trim().length < 2
                      ? null
                      : _reply,
                  icon: _busy
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.send),
                ),
              ],
            ),
        ],
      ),
    );
  }
}

String _idempotencyKey() {
  final random = Random.secure();
  final suffix = List.generate(
    20,
    (_) => random.nextInt(16).toRadixString(16),
  ).join();
  return 'mobile-${DateTime.now().toUtc().microsecondsSinceEpoch}-$suffix';
}
