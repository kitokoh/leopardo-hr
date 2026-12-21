import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_sign_in/google_sign_in.dart';
import 'package:material_ui/material_ui.dart';
import 'package:msal_auth/msal_auth.dart';
import 'package:verinox_admin/core/admin_state.dart';
import 'package:verinox_admin/core/widgets/admin_components.dart';

class AdminLoginScreen extends ConsumerStatefulWidget {
  const AdminLoginScreen({super.key});

  @override
  ConsumerState<AdminLoginScreen> createState() => _AdminLoginScreenState();
}

class _AdminLoginScreenState extends ConsumerState<AdminLoginScreen> {
  static Future<void>? _googleInitialized;
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _code = TextEditingController();

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    _code.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(adminAuthProvider);
    final providerSettings =
        ref.watch(adminSsoProviderSettings).asData?.value ?? const {};
    final googleSettings = providerSettings['google'] is Map
        ? (providerSettings['google'] as Map).cast<String, dynamic>()
        : const <String, dynamic>{};
    final microsoftSettings = providerSettings['microsoft'] is Map
        ? (providerSettings['microsoft'] as Map).cast<String, dynamic>()
        : const <String, dynamic>{};
    const fallbackGoogleClientId = String.fromEnvironment(
      'GOOGLE_WEB_CLIENT_ID',
    );
    const fallbackGoogleIosClientId = String.fromEnvironment(
      'GOOGLE_IOS_CLIENT_ID',
    );
    const fallbackMicrosoftClientId = String.fromEnvironment(
      'MICROSOFT_PLATFORM_CLIENT_ID',
    );
    const fallbackMicrosoftTenantId = String.fromEnvironment(
      'MICROSOFT_PLATFORM_TENANT_ID',
    );
    const fallbackMicrosoftAndroidRedirectUri = String.fromEnvironment(
      'MICROSOFT_ANDROID_REDIRECT_URI',
    );
    const fallbackMicrosoftIosRedirectUri = String.fromEnvironment(
      'MICROSOFT_IOS_REDIRECT_URI',
    );
    String settingOrFallback(dynamic value, String fallback) {
      if (value is String && value.trim().isNotEmpty) return value.trim();
      return fallback.trim();
    }

    final googleClientId = settingOrFallback(
      googleSettings['web_client_id'],
      fallbackGoogleClientId,
    );
    final googleIosClientId = settingOrFallback(
      googleSettings['ios_client_id'],
      fallbackGoogleIosClientId,
    );
    final googleConfigured =
        googleClientId.isNotEmpty &&
        (defaultTargetPlatform != TargetPlatform.iOS ||
            googleIosClientId.isNotEmpty);
    final microsoftClientId = settingOrFallback(
      microsoftSettings['client_id'],
      fallbackMicrosoftClientId,
    );
    final microsoftTenantId = settingOrFallback(
      microsoftSettings['tenant_id'],
      fallbackMicrosoftTenantId,
    );
    final microsoftAndroidRedirectUri = settingOrFallback(
      microsoftSettings['android_redirect_uri'],
      fallbackMicrosoftAndroidRedirectUri,
    );
    final microsoftIosRedirectUri = settingOrFallback(
      microsoftSettings['ios_redirect_uri'],
      fallbackMicrosoftIosRedirectUri,
    );
    final microsoftConfigured =
        microsoftClientId.isNotEmpty &&
        microsoftTenantId.isNotEmpty &&
        (defaultTargetPlatform == TargetPlatform.android
            ? microsoftAndroidRedirectUri.isNotEmpty
            : defaultTargetPlatform == TargetPlatform.iOS &&
                  microsoftIosRedirectUri.isNotEmpty);
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: ListView(
              padding: const EdgeInsets.all(26),
              shrinkWrap: true,
              children: [
                const AdminBrand(),
                const SizedBox(height: 34),
                Text(
                  'Verinox Operasyon',
                  style: Theme.of(context).textTheme.headlineMedium
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Yalnızca yetkili operatörler içindir. MFA doğrulaması zorunludur.',
                ),
                const SizedBox(height: 24),
                TextField(
                  controller: _email,
                  keyboardType: TextInputType.emailAddress,
                  autofillHints: const [AutofillHints.username],
                  decoration: const InputDecoration(
                    labelText: 'Operatör e-posta adresi',
                  ),
                ),
                const SizedBox(height: 12),
                if (state.ssoChallengeId == null)
                  TextField(
                    controller: _password,
                    obscureText: true,
                    autofillHints: const [AutofillHints.password],
                    decoration: const InputDecoration(labelText: 'Şifre'),
                  )
                else
                  const Text(
                    'Kimlik doğrulandı. Devam etmek için MFA kodunuzu girin.',
                  ),
                if (state.requiresTwoFactor) ...[
                  const SizedBox(height: 12),
                  TextField(
                    controller: _code,
                    keyboardType: TextInputType.number,
                    autofillHints: const [AutofillHints.oneTimeCode],
                    decoration: const InputDecoration(labelText: 'MFA kodu'),
                  ),
                ],
                if (state.error != null) ...[
                  const SizedBox(height: 12),
                  Text(
                    state.error!,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
                ],
                const SizedBox(height: 18),
                FilledButton(
                  onPressed: state.loading ? null : _login,
                  child: state.loading
                      ? const SizedBox.square(
                          dimension: 20,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : Text(
                          state.requiresTwoFactor
                              ? 'MFA kodunu doğrula'
                              : 'Güvenli giriş',
                        ),
                ),
                Align(
                  alignment: Alignment.centerRight,
                  child: TextButton(
                    onPressed: state.loading ? null : _forgotPassword,
                    child: const Text('Parolanızı mı unuttunuz?'),
                  ),
                ),
                if (!state.requiresTwoFactor) ...[
                  const SizedBox(height: 4),
                  const Center(child: Text('veya')),
                  const SizedBox(height: 4),
                  OutlinedButton.icon(
                    onPressed: state.loading || !googleConfigured
                        ? null
                        : () => _googleSignIn(
                            serverClientId: googleClientId,
                            iosClientId: googleIosClientId,
                          ),
                    icon: const Icon(Icons.g_mobiledata),
                    label: const Text('Google ile devam et'),
                  ),
                  OutlinedButton.icon(
                    onPressed: state.loading || !microsoftConfigured
                        ? null
                        : () => _microsoftSignIn(
                            microsoftClientId: microsoftClientId,
                            microsoftTenantId: microsoftTenantId,
                            androidRedirectUri: microsoftAndroidRedirectUri,
                            iosRedirectUri: microsoftIosRedirectUri,
                          ),
                    icon: const Icon(Icons.business_outlined),
                    label: const Text('Microsoft ile devam et'),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _login() {
    final auth = ref.read(adminAuthProvider.notifier);
    final currentState = ref.read(adminAuthProvider);
    if (currentState.ssoChallengeId != null) {
      return auth.verifySsoMfa(_code.text);
    }
    return auth.login(
      email: _email.text,
      password: _password.text,
      code: _code.text,
    );
  }

  Future<void> _googleSignIn({
    required String serverClientId,
    required String iosClientId,
  }) async {
    try {
      _googleInitialized ??= GoogleSignIn.instance.initialize(
        clientId: defaultTargetPlatform == TargetPlatform.iOS
            ? iosClientId
            : null,
        serverClientId: serverClientId,
      );
      await _googleInitialized;
      final account = await GoogleSignIn.instance.authenticate();
      final idToken = account.authentication.idToken;
      if (idToken == null || idToken.isEmpty) {
        throw const FormatException(
          'Google n’a pas renvoyé de jeton vérifiable.',
        );
      }
      await ref
          .read(adminAuthProvider.notifier)
          .signInWithSso(provider: 'google', idToken: idToken);
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    }
  }

  Future<void> _microsoftSignIn({
    required String microsoftClientId,
    required String microsoftTenantId,
    required String androidRedirectUri,
    required String iosRedirectUri,
  }) async {
    try {
      final authority = 'https://login.microsoftonline.com/$microsoftTenantId';
      final platform = defaultTargetPlatform;
      final client = await SingleAccountPca.create(
        clientId: microsoftClientId,
        androidConfig: platform == TargetPlatform.android
            ? AndroidConfig(
                configFilePath: 'assets/msal_config.json',
                redirectUri: androidRedirectUri,
              )
            : null,
        appleConfig: platform == TargetPlatform.iOS
            ? AppleConfig(
                authority: authority,
                authorityType: AuthorityType.aad,
                broker: Broker.safariBrowser,
                redirectUri: iosRedirectUri,
              )
            : null,
      );
      final result = await client.acquireToken(
        scopes: const ['openid', 'profile', 'email'],
        prompt: Prompt.selectAccount,
        authority: authority,
      );
      final idToken = result.idToken;
      if (idToken == null || idToken.isEmpty) {
        throw const FormatException(
          'Microsoft n’a pas renvoyé de jeton d’identité vérifiable.',
        );
      }
      await ref
          .read(adminAuthProvider.notifier)
          .signInWithSso(provider: 'microsoft', idToken: idToken);
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    }
  }

  Future<void> _forgotPassword() async {
    final email = TextEditingController(text: _email.text.trim());
    final resetCode = TextEditingController();
    final newPassword = TextEditingController();
    final confirmPassword = TextEditingController();
    var codeRequested = false;
    var busy = false;
    String? error;

    try {
      final changed = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => StatefulBuilder(
          builder: (context, setDialogState) => AlertDialog(
            title: const Text('Parola kurtarma'),
            content: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TextField(
                    controller: email,
                    keyboardType: TextInputType.emailAddress,
                    autofillHints: const [AutofillHints.email],
                    decoration: const InputDecoration(
                      labelText: 'Operatör e-posta adresi',
                    ),
                  ),
                  if (codeRequested) ...[
                    const SizedBox(height: 12),
                    const Text(
                      'Hesap mevcutsa e-posta adresinize tek kullanımlık bir kod gönderildi. Kod 15 dakika geçerlidir.',
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: resetCode,
                      keyboardType: TextInputType.text,
                      autofillHints: const [AutofillHints.oneTimeCode],
                      decoration: const InputDecoration(labelText: 'Kod'),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: newPassword,
                      obscureText: true,
                      autofillHints: const [AutofillHints.newPassword],
                      decoration: const InputDecoration(
                        labelText: 'Yeni parola',
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: confirmPassword,
                      obscureText: true,
                      autofillHints: const [AutofillHints.newPassword],
                      decoration: const InputDecoration(
                        labelText: 'Yeni parolayı doğrula',
                      ),
                    ),
                  ],
                  if (error != null) ...[
                    const SizedBox(height: 12),
                    Text(
                      error!,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                      ),
                    ),
                  ],
                ],
              ),
            ),
            actions: [
              TextButton(
                onPressed: busy ? null : () => Navigator.pop(dialogContext),
                child: const Text('Vazgeç'),
              ),
              FilledButton(
                onPressed: busy
                    ? null
                    : () async {
                        final enteredEmail = email.text.trim();
                        if (!codeRequested) {
                          if (!enteredEmail.contains('@')) {
                            setDialogState(() {
                              error = 'Geçerli bir e-posta adresi girin.';
                            });
                            return;
                          }
                          setDialogState(() {
                            busy = true;
                            error = null;
                          });
                          try {
                            await ref
                                .read(adminAuthProvider.notifier)
                                .requestPasswordReset(enteredEmail);
                            setDialogState(() {
                              codeRequested = true;
                              busy = false;
                            });
                          } catch (exception) {
                            setDialogState(() {
                              busy = false;
                              error = exception.toString().replaceFirst(
                                'Exception: ',
                                '',
                              );
                            });
                          }
                          return;
                        }

                        final password = newPassword.text;
                        if (resetCode.text.trim().isEmpty ||
                            password.length < 12 ||
                            !RegExp(r'\d').hasMatch(password)) {
                          setDialogState(() {
                            error = 'Kodu girin; parola en az 12 karakter ve bir rakam içermelidir.';
                          });
                          return;
                        }
                        if (password != confirmPassword.text) {
                          setDialogState(() {
                            error = 'Yeni parolalar eşleşmiyor.';
                          });
                          return;
                        }
                        setDialogState(() {
                          busy = true;
                          error = null;
                        });
                        try {
                          await ref
                              .read(adminAuthProvider.notifier)
                              .completePasswordReset(
                                email: enteredEmail,
                                code: resetCode.text,
                                newPassword: password,
                              );
                          if (dialogContext.mounted) {
                            Navigator.pop(dialogContext, true);
                          }
                        } catch (exception) {
                          setDialogState(() {
                            busy = false;
                            error = exception.toString().replaceFirst(
                              'Exception: ',
                              '',
                            );
                          });
                        }
                      },
                child: Text(
                  busy
                      ? 'Bekleyin…'
                      : codeRequested
                      ? 'Parolayı güncelle'
                      : 'Kurtarma kodu gönder',
                ),
              ),
            ],
          ),
        ),
      );
      if (changed == true && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Parola güncellendi. Yeni parolanızla giriş yapın.'),
          ),
        );
      }
    } finally {
      email.dispose();
      resetCode.dispose();
      newPassword.dispose();
      confirmPassword.dispose();
    }
  }
}
