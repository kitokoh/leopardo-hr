import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:verinox_customer/core/customer_state.dart';
import 'package:verinox_customer/core/widgets/customer_components.dart';

class CustomerLoginScreen extends ConsumerStatefulWidget {
  const CustomerLoginScreen({super.key});

  @override
  ConsumerState<CustomerLoginScreen> createState() =>
      _CustomerLoginScreenState();
}

class _CustomerLoginScreenState extends ConsumerState<CustomerLoginScreen> {
  final _firstName = TextEditingController();
  final _lastName = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirmation = TextEditingController();
  final _code = TextEditingController();
  bool _registering = false;
  bool _codeSent = false;
  bool _busy = false;
  String? _registrationError;

  @override
  void dispose() {
    _firstName.dispose();
    _lastName.dispose();
    _email.dispose();
    _password.dispose();
    _confirmation.dispose();
    _code.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(customerAuthProvider);
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 430),
            child: ListView(
              padding: const EdgeInsets.all(26),
              shrinkWrap: true,
              children: [
                const CustomerBrandMark(),
                const SizedBox(height: 34),
                Text(
                  _registering ? 'Hesap oluşturun' : 'Verinox müşteri alanı',
                  style: Theme.of(context).textTheme.headlineMedium
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                Text(
                  _registering
                      ? 'Verinox hesabınızı etkinleştirmek için e-posta adresinizi doğrulayın.'
                      : 'Hizmetlerinizi ve destek taleplerinizi tek yerden yönetin.',
                  style: Theme.of(context).textTheme.bodyLarge
                      ?.copyWith(color: Colors.black54),
                ),
                const SizedBox(height: 26),
                if (_registering && !_codeSent) ...[
                  TextField(
                    controller: _firstName,
                    textCapitalization: TextCapitalization.words,
                    autofillHints: const [AutofillHints.givenName],
                    decoration: const InputDecoration(labelText: 'Ad'),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: _lastName,
                    textCapitalization: TextCapitalization.words,
                    autofillHints: const [AutofillHints.familyName],
                    decoration: const InputDecoration(labelText: 'Soyad'),
                  ),
                  const SizedBox(height: 12),
                ],
                TextField(
                  controller: _email,
                  keyboardType: TextInputType.emailAddress,
                  autofillHints: const [AutofillHints.username],
                  decoration: const InputDecoration(
                    labelText: 'E-posta adresi',
                  ),
                ),
                if (!_registering || _codeSent) ...[
                  const SizedBox(height: 14),
                  if (_registering && _codeSent) ...[
                    TextField(
                      controller: _code,
                      keyboardType: TextInputType.number,
                      autofillHints: const [AutofillHints.oneTimeCode],
                      decoration: const InputDecoration(
                        labelText: 'E-postayla gönderilen 8 haneli kod',
                      ),
                    ),
                    const SizedBox(height: 12),
                  ],
                  TextField(
                    controller: _password,
                    obscureText: true,
                    autofillHints: const [AutofillHints.password],
                    decoration: InputDecoration(
                      labelText: _registering ? 'Şifre oluştur' : 'Şifre',
                    ),
                  ),
                  if (_registering) ...[
                    const SizedBox(height: 12),
                    TextField(
                      controller: _confirmation,
                      obscureText: true,
                      decoration: const InputDecoration(
                        labelText: 'Şifreyi tekrar girin',
                      ),
                    ),
                  ],
                ],
                if (_registrationError != null ||
                    (!_registering && state.error != null)) ...[
                  const SizedBox(height: 12),
                  Text(
                    _registrationError ?? state.error!,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
                ],
                const SizedBox(height: 20),
                FilledButton(
                  onPressed: (_busy || state.loading)
                      ? null
                      : (_registering ? _register : _submit),
                  child: (_busy || state.loading)
                      ? const SizedBox.square(
                          dimension: 20,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : Text(
                          _registering
                              ? (_codeSent
                                    ? 'Doğrula ve hesap oluştur'
                                    : 'Kod gönder')
                              : 'Giriş yap',
                        ),
                ),
                const SizedBox(height: 12),
                TextButton(
                  onPressed: _busy
                      ? null
                      : () => setState(() {
                          _registering = !_registering;
                          _codeSent = false;
                          _registrationError = null;
                        }),
                  child: Text(
                    _registering
                        ? 'Zaten hesabım var — giriş yap'
                        : 'Verinox hesabı oluştur',
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _submit() => ref
      .read(customerAuthProvider.notifier)
      .login(_email.text, _password.text);

  Future<void> _register() async {
    setState(() {
      _busy = true;
      _registrationError = null;
    });
    try {
      if (!_codeSent) {
        await ref
            .read(apiClientProvider)
            .requestWithRetry<Map<String, dynamic>>(
              '/user/registration/start',
              method: 'POST',
              data: {
                'first_name': _firstName.text.trim(),
                'last_name': _lastName.text.trim(),
                'email': _email.text.trim(),
              },
              maxRetriesOverride: 0,
            );
        if (mounted) setState(() => _codeSent = true);
      } else {
        if (_password.text != _confirmation.text) {
          throw const FormatException('Şifreler eşleşmiyor.');
        }
        final response = await ref
            .read(apiClientProvider)
            .requestWithRetry<Map<String, dynamic>>(
              '/user/registration/verify',
              method: 'POST',
              data: {
                'email': _email.text.trim(),
                'code': _code.text.trim(),
                'password': _password.text,
                'password_confirmation': _confirmation.text,
              },
              maxRetriesOverride: 0,
            );
        await ref
            .read(customerAuthProvider.notifier)
            .acceptVerifiedRegistration(response.data ?? const {});
      }
    } catch (error) {
      if (mounted) {
        setState(
          () => _registrationError = error.toString().replaceFirst(
            'Exception: ',
            '',
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }
}
