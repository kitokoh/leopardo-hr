import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:verinox_customer/core/customer_state.dart';
import 'package:verinox_customer/core/widgets/customer_components.dart';
import 'package:verinox_customer/features/notifications/customer_notification_inbox.dart';

class CustomerNotificationsScreen extends ConsumerStatefulWidget {
  const CustomerNotificationsScreen({super.key});

  @override
  ConsumerState<CustomerNotificationsScreen> createState() =>
      _CustomerNotificationsScreenState();
}

class _CustomerNotificationsScreenState
    extends ConsumerState<CustomerNotificationsScreen> {
  bool _busy = false;
  bool _phoneCodeSent = false;
  bool _phoneFormOpen = false;
  final _phoneController = TextEditingController();
  final _phonePasswordController = TextEditingController();
  final _phoneCodeController = TextEditingController();

  @override
  void dispose() {
    _phoneController.dispose();
    _phonePasswordController.dispose();
    _phoneCodeController.dispose();
    super.dispose();
  }

  Future<void> _save(
    Map<String, dynamic> current, {
    bool? email,
    bool? whatsapp,
  }) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/verinox/notification-preferences',
            method: 'PATCH',
            useUserSession: true,
            data: {
              'support_email_enabled':
                  email ?? current['support_email_enabled'],
              'support_whatsapp_enabled':
                  whatsapp ?? current['support_whatsapp_enabled'],
            },
          );
      ref.invalidate(notificationPreferencesProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Bildirim tercihleriniz kaydedildi.')),
        );
      }
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(error.toString().replaceFirst('Exception: ', '')),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _verifyPhone(String operation) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      final response = await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/user/phone/verification/$operation',
            method: 'POST',
            useUserSession: true,
            data: {
              'phone_e164': _phoneController.text.trim(),
              'current_password': _phonePasswordController.text,
              if (operation == 'verify')
                'code': _phoneCodeController.text.trim(),
            },
          );
      if (!mounted) return;
      if (operation == 'request') {
        final data = response.data?['data'];
        if (data is Map && data['already_verified'] == true) {
          ref.invalidate(notificationPreferencesProvider);
          setState(() {
            _phoneFormOpen = false;
            _phoneController.clear();
            _phonePasswordController.clear();
            _phoneCodeController.clear();
            _phoneCodeSent = false;
          });
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text(
                'Bu telefon numarası hesabınızda zaten doğrulanmış.',
              ),
            ),
          );
          return;
        }
        setState(() => _phoneCodeSent = true);
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Doğrulama kodu gönderildi.')),
          );
        }
      } else {
        ref.invalidate(notificationPreferencesProvider);
        setState(() {
          _phoneCodeSent = false;
          _phoneFormOpen = false;
          _phoneController.clear();
          _phoneCodeController.clear();
          _phonePasswordController.clear();
        });
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Telefon numaranız doğrulandı.')),
          );
        }
      }
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(error.toString().replaceFirst('Exception: ', '')),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final preferences = ref.watch(notificationPreferencesProvider);
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const CustomerBrandMark(compact: true),
        const SizedBox(height: 28),
        Text(
          'Bildirim tercihleri',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 8),
        const Text(
          'Destek taleplerinize yanıt verildiğinde nasıl haber almak istediğinizi seçin. Hesap içi bildirimleriniz gelen kutusunda kalır.',
        ),
        const SizedBox(height: 18),
        CustomerNotificationInboxSection(api: ref.watch(apiClientProvider)),
        const SizedBox(height: 18),
        preferences.when(
          loading: () => const Center(
            child: Padding(
              padding: EdgeInsets.all(24),
              child: CircularProgressIndicator(),
            ),
          ),
          error: (error, _) => CustomerMessageCard(
            text: error.toString().replaceFirst('Exception: ', ''),
            onRetry: () => ref.invalidate(notificationPreferencesProvider),
          ),
          data: (data) => Card(
            child: Column(
              children: [
                SwitchListTile(
                  title: const Text('Destek yanıtlarını e-postayla al'),
                  value: data['support_email_enabled'] as bool,
                  onChanged: _busy
                      ? null
                      : (value) => _save(data, email: value),
                ),
                const Divider(height: 1),
                SwitchListTile(
                  title: const Text('Destek yanıtlarını WhatsApp ile al'),
                  value: data['support_whatsapp_enabled'] as bool,
                  onChanged:
                      _busy ||
                          (!(data['whatsapp_available'] as bool) &&
                              !(data['support_whatsapp_enabled'] as bool))
                      ? null
                      : (value) => _save(data, whatsapp: value),
                ),
              ],
            ),
          ),
        ),
        preferences.when(
          loading: () => const SizedBox.shrink(),
          error: (_, _) => const SizedBox.shrink(),
          data: (data) => !(data['whatsapp_available'] as bool)
              ? Padding(
                  padding: const EdgeInsets.only(top: 10),
                  child: Text(
                    (data['whatsapp_phone_verified'] as bool)
                        ? 'WhatsApp, Verinox etkinleştirene dek kullanılamaz.'
                        : 'WhatsApp bildirimlerini açmak için telefon numaranızın doğrulanması ve Verinox WhatsApp hizmetinin etkin olması gerekir.',
                    style: const TextStyle(color: Colors.black54),
                  ),
                )
              : const SizedBox.shrink(),
        ),
        preferences.when(
          loading: () => const SizedBox.shrink(),
          error: (_, _) => const SizedBox.shrink(),
          data: (data) =>
              (!(data['whatsapp_phone_verified'] as bool) || _phoneFormOpen)
              ? Card(
                  margin: const EdgeInsets.only(top: 14),
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          (data['whatsapp_phone_verified'] as bool)
                              ? 'Telefon numaranızı değiştirin'
                              : 'Telefon numaranızı doğrulayın',
                          style: Theme.of(context).textTheme.titleMedium
                              ?.copyWith(fontWeight: FontWeight.w700),
                        ),
                        const SizedBox(height: 6),
                        const Text(
                          'Numaranızı uluslararası biçimde yazın (ör. +905551234567). SMS kodu numara sahipliğinizi doğrular; WhatsApp bildirimleri yalnızca bu tercihi açtığınızda gönderilir.',
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: _phoneController,
                          enabled: !_busy && !_phoneCodeSent,
                          keyboardType: TextInputType.phone,
                          autofillHints: const [AutofillHints.telephoneNumber],
                          decoration: const InputDecoration(
                            labelText: 'Telefon numarası',
                            hintText: '+905551234567',
                          ),
                          onChanged: (_) => setState(() {}),
                        ),
                        const SizedBox(height: 10),
                        TextField(
                          controller: _phonePasswordController,
                          enabled: !_busy,
                          obscureText: true,
                          autofillHints: const [AutofillHints.password],
                          decoration: const InputDecoration(
                            labelText: 'Mevcut parola',
                          ),
                          onChanged: (_) => setState(() {}),
                        ),
                        if (_phoneCodeSent) ...[
                          const SizedBox(height: 10),
                          TextField(
                            controller: _phoneCodeController,
                            enabled: !_busy,
                            keyboardType: TextInputType.number,
                            autofillHints: const [AutofillHints.oneTimeCode],
                            maxLength: 6,
                            decoration: const InputDecoration(
                              labelText: 'Doğrulama kodu',
                            ),
                            onChanged: (_) => setState(() {}),
                          ),
                        ],
                        const SizedBox(height: 12),
                        FilledButton(
                          onPressed:
                              _busy ||
                                  _phonePasswordController.text.isEmpty ||
                                  _phoneController.text.trim().isEmpty
                              ? null
                              : () => _verifyPhone(
                                  _phoneCodeSent ? 'verify' : 'request',
                                ),
                          child: Text(
                            _busy
                                ? 'İşleniyor…'
                                : _phoneCodeSent
                                ? 'Telefonu doğrula'
                                : 'Doğrulama kodu gönder',
                          ),
                        ),
                        if (_phoneCodeSent)
                          Align(
                            alignment: Alignment.centerLeft,
                            child: TextButton.icon(
                              onPressed: _busy
                                  ? null
                                  : () => _verifyPhone('request'),
                              icon: const Icon(Icons.refresh),
                              label: const Text('Yeni kod gönder'),
                            ),
                          ),
                        if (_phoneFormOpen &&
                            (data['whatsapp_phone_verified'] as bool))
                          Align(
                            alignment: Alignment.centerLeft,
                            child: TextButton(
                              onPressed: _busy
                                  ? null
                                  : () => setState(() {
                                      _phoneFormOpen = false;
                                      _phoneCodeSent = false;
                                      _phoneController.clear();
                                      _phonePasswordController.clear();
                                      _phoneCodeController.clear();
                                    }),
                              child: const Text('Vazgeç'),
                            ),
                          ),
                      ],
                    ),
                  ),
                )
              : Card(
                  margin: const EdgeInsets.only(top: 14),
                  child: ListTile(
                    leading: const Icon(Icons.verified_user_outlined),
                    title: const Text('Telefon numaranız doğrulandı'),
                    trailing: TextButton(
                      onPressed: _busy
                          ? null
                          : () => setState(() => _phoneFormOpen = true),
                      child: const Text('Değiştir'),
                    ),
                  ),
                ),
        ),
        if (_busy)
          const Padding(
            padding: EdgeInsets.all(12),
            child: Center(child: CircularProgressIndicator()),
          ),
      ],
    );
  }
}
