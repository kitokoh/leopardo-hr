import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:verinox_customer/core/customer_state.dart';

Future<void> openCustomerTicket(
  BuildContext context, {
  required String accountId,
  required String accountName,
  String category = 'general',
  String subject = '',
}) async {
  final sent = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (_) => _TicketDialog(
      accountId: accountId,
      accountName: accountName,
      category: category,
      subject: subject,
    ),
  );
  if (sent == true && context.mounted) {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text(
          'Talebiniz oluşturuldu. Destek bölümünden takip edebilirsiniz.',
        ),
      ),
    );
  }
}

class _TicketDialog extends ConsumerStatefulWidget {
  const _TicketDialog({
    required this.accountId,
    required this.accountName,
    required this.category,
    required this.subject,
  });

  final String accountId;
  final String accountName;
  final String category;
  final String subject;

  @override
  ConsumerState<_TicketDialog> createState() => _TicketDialogState();
}

class _TicketDialogState extends ConsumerState<_TicketDialog> {
  final _form = GlobalKey<FormState>();
  late final _subject = TextEditingController(text: widget.subject);
  final _message = TextEditingController();
  bool _submitting = false;
  String? _error;
  (String, String)? _lastDraft;
  String? _requestKey;

  @override
  void dispose() {
    _subject.dispose();
    _message.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    if (_submitting || !_form.currentState!.validate()) return;
    final draft = (_subject.text.trim(), _message.text.trim());
    // Retry an unchanged draft with the same key after an ambiguous timeout.
    if (_lastDraft != draft) {
      _lastDraft = draft;
      _requestKey = createIdempotencyKey();
    }
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      final response = await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/verinox/customer-accounts/${Uri.encodeComponent(widget.accountId)}/support-tickets',
            method: 'POST',
            useUserSession: true,
            data: {
              'subject': draft.$1,
              'category': widget.category,
              'message': draft.$2,
            },
            options: Options(headers: {'Idempotency-Key': _requestKey}),
          );
      if (!mounted) return;
      final data = response.data?['data'];
      if (data is! Map ||
          data['id'] is! String ||
          (data['id'] as String).isEmpty) {
        throw const FormatException();
      }
      ref.invalidate(ticketsProvider(widget.accountId));
      Navigator.of(context).pop(true);
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _error = 'Talebinizin iletildiği doğrulanamadı. Yeniden deneyin.';
      });
    }
  }

  @override
  Widget build(BuildContext context) => PopScope(
    canPop: !_submitting,
    child: AlertDialog(
      title: const Text('Yeni destek talebi'),
      content: SingleChildScrollView(
        child: Form(
          key: _form,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                widget.accountName,
                style: Theme.of(context).textTheme.titleSmall,
              ),
              const SizedBox(height: 16),
              TextFormField(
                controller: _subject,
                readOnly: _submitting,
                maxLength: 200,
                decoration: const InputDecoration(labelText: 'Konu'),
                validator: (v) => _validate(v, 3, 200),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _message,
                readOnly: _submitting,
                minLines: 3,
                maxLines: 6,
                maxLength: 5000,
                decoration: const InputDecoration(
                  labelText: 'Mesaj',
                  helperText: 'Parola veya kart bilgisi paylaşmayın.',
                  helperMaxLines: 3,
                ),
                validator: (v) => _validate(v, 10, 5000),
              ),
              if (_error != null)
                Text(
                  _error!,
                  style: TextStyle(color: Theme.of(context).colorScheme.error),
                ),
            ],
          ),
        ),
      ),
      actions: [
        TextButton(
          onPressed: _submitting ? null : () => Navigator.pop(context, false),
          child: const Text('İptal'),
        ),
        FilledButton(
          onPressed: _submitting ? null : _send,
          child: Text(_submitting ? 'Gönderiliyor…' : 'Gönder'),
        ),
      ],
    ),
  );

  static String? _validate(String? value, int min, int max) {
    final length = (value ?? '').trim().runes.length;
    return length < min || length > max ? '$min–$max karakter girin.' : null;
  }
}
