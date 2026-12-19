import 'dart:async';
import 'dart:math';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/storage/app_preferences.dart';
import 'package:leopardo_core/core/storage/secure_storage.dart';
import 'package:verinox_customer/features/notifications/customer_notification_inbox.dart';
import 'package:verinox_customer/features/support/verinox_ticket_detail_sheet.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const ProviderScope(child: VerinoxCustomerApp()));
}

final secureStorageProvider = Provider<SecureStorage>((ref) => SecureStorage());
final preferencesProvider = Provider<AppPreferences>((ref) => AppPreferences());
final apiClientProvider = Provider<ApiClient>(
  (ref) => ApiClient(
    ref.watch(secureStorageProvider),
    ref.watch(preferencesProvider),
    onUnauthorized: () => ref.read(customerAuthProvider.notifier).expire(),
  ),
);

final customerAuthProvider = NotifierProvider<CustomerAuth, CustomerAuthState>(
  CustomerAuth.new,
);
final accountsProvider = FutureProvider<List<CustomerAccount>>((ref) async {
  final api = ref.watch(apiClientProvider);
  final response = await api.requestWithRetry<Map<String, dynamic>>(
    '/verinox/customer-accounts',
    useUserSession: true,
  );
  final data = response.data?['data'];
  if (data is! List) return const [];
  return data
      .whereType<Map>()
      .map((row) => CustomerAccount.fromJson(row.cast<String, dynamic>()))
      .toList();
});

final notificationPreferencesProvider = FutureProvider<Map<String, dynamic>>((
  ref,
) async {
  final response = await ref
      .watch(apiClientProvider)
      .requestWithRetry<Map<String, dynamic>>(
        '/verinox/notification-preferences',
        useUserSession: true,
      );
  final data = response.data?['data'];
  if (data is! Map) {
    throw const FormatException('Bildirim tercihleri alınamadı.');
  }
  final preferences = data.cast<String, dynamic>();
  for (final key in [
    'support_email_enabled',
    'support_whatsapp_enabled',
    'whatsapp_available',
    'whatsapp_phone_verified',
  ]) {
    if (preferences[key] is! bool) {
      throw const FormatException('Bildirim yanıtı geçersiz.');
    }
  }
  return preferences;
});

final ticketsProvider = FutureProvider.family<List<CustomerTicket>, String>((
  ref,
  accountId,
) async {
  final response = await ref
      .read(apiClientProvider)
      .requestWithRetry<Map<String, dynamic>>(
        '/verinox/customer-accounts/$accountId/support-tickets',
        useUserSession: true,
      );
  final data = response.data?['data'];
  final rows = data is Map ? data['items'] : data;
  if (rows is! List) return const [];
  return rows
      .whereType<Map>()
      .map((row) => CustomerTicket.fromJson(row.cast<String, dynamic>()))
      .toList();
});

class CustomerAccount {
  const CustomerAccount({
    required this.id,
    required this.name,
    required this.role,
  });
  final String id;
  final String name;
  final String role;

  factory CustomerAccount.fromJson(Map<String, dynamic> json) =>
      CustomerAccount(
        id: json['id']?.toString() ?? '',
        name: json['display_name']?.toString() ?? 'Verinox hesabı',
        role: json['role']?.toString() ?? 'member',
      );
}

class CustomerTicket {
  const CustomerTicket({
    required this.id,
    required this.subject,
    required this.status,
  });
  final String id;
  final String subject;
  final String status;

  factory CustomerTicket.fromJson(Map<String, dynamic> json) => CustomerTicket(
    id: json['id']?.toString() ?? '',
    subject: json['subject']?.toString() ?? 'Destek talebi',
    status: json['status']?.toString() ?? 'open',
  );
}

class CustomerAuthState {
  const CustomerAuthState({this.user, this.loading = true, this.error});
  final Map<String, dynamic>? user;
  final bool loading;
  final String? error;
  bool get signedIn => user != null;
}

class CustomerAuth extends Notifier<CustomerAuthState> {
  @override
  CustomerAuthState build() {
    Future.microtask(_restore);
    return const CustomerAuthState();
  }

  Future<void> _restore() async {
    final token = await ref.read(secureStorageProvider).getUserToken();
    if (token == null) {
      state = const CustomerAuthState(loading: false);
      return;
    }
    try {
      final response = await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/user/me',
            useUserSession: true,
            maxRetriesOverride: 0,
          );
      state = CustomerAuthState(
        user: _map(response.data?['data']),
        loading: false,
      );
    } catch (_) {
      await ref.read(secureStorageProvider).deleteUserToken();
      state = const CustomerAuthState(loading: false);
    }
  }

  Future<void> login(String email, String password) async {
    state = const CustomerAuthState(loading: true);
    try {
      final response = await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/user/login',
            method: 'POST',
            isLoginRequest: true,
            data: {
              'email': email.trim(),
              'password': password,
              'device_name': 'verinox-customer-mobile',
            },
          );
      final payload = response.data ?? const <String, dynamic>{};
      final token = payload['token']?.toString() ?? '';
      if (token.length < 16 || payload['token_type'] != 'Bearer') {
        throw const FormatException('Oturum açılamadı.');
      }
      await ref.read(secureStorageProvider).saveUserToken(token);
      state = CustomerAuthState(user: _map(payload['data']), loading: false);
      ref.invalidate(accountsProvider);
    } catch (error) {
      state = CustomerAuthState(
        loading: false,
        error: error.toString().replaceFirst('Exception: ', ''),
      );
    }
  }

  Future<void> acceptVerifiedRegistration(Map<String, dynamic> payload) async {
    final token = payload['token']?.toString() ?? '';
    if (token.length < 16 || payload['token_type'] != 'Bearer') {
      throw const FormatException('Doğrulama oturum açamadı.');
    }
    await ref.read(secureStorageProvider).saveUserToken(token);
    state = CustomerAuthState(user: _map(payload['data']), loading: false);
    ref.invalidate(accountsProvider);
  }

  Future<void> logout() async {
    try {
      await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/user/logout',
            method: 'POST',
            useUserSession: true,
            maxRetriesOverride: 0,
          );
    } catch (_) {
      // Local credential removal remains mandatory if the API is unavailable.
    }
    await ref.read(secureStorageProvider).deleteUserToken();
    state = const CustomerAuthState(loading: false);
  }

  void expire() {
    unawaited(ref.read(secureStorageProvider).deleteUserToken());
    state = const CustomerAuthState(loading: false);
  }
}

Map<String, dynamic>? _map(Object? value) =>
    value is Map ? value.cast<String, dynamic>() : null;

class VerinoxCustomerApp extends ConsumerWidget {
  const VerinoxCustomerApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => MaterialApp(
    title: 'Verinox',
    debugShowCheckedModeBanner: false,
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(
        seedColor: AppColors.verinoxCustomerPrimary,
      ),
      scaffoldBackgroundColor: AppColors.verinoxCustomerBackground,
      useMaterial3: true,
      inputDecorationTheme: const InputDecorationTheme(
        border: OutlineInputBorder(),
        filled: true,
        fillColor: Colors.white,
      ),
    ),
    home: const CustomerShell(),
  );
}

class CustomerShell extends ConsumerStatefulWidget {
  const CustomerShell({super.key});

  @override
  ConsumerState<CustomerShell> createState() => _CustomerShellState();
}

class _CustomerShellState extends ConsumerState<CustomerShell> {
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(customerAuthProvider);
    if (auth.loading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (!auth.signedIn) return const CustomerLoginScreen();

    final pages = [
      const CustomerHomeScreen(),
      const CustomerSupportScreen(),
      const CustomerNotificationsScreen(),
      const CustomerProfileScreen(),
    ];
    return Scaffold(
      body: SafeArea(child: pages[_tab]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (value) => setState(() => _tab = value),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.grid_view_rounded),
            label: 'Hesaplar',
          ),
          NavigationDestination(
            icon: Icon(Icons.support_agent),
            label: 'Destek',
          ),
          NavigationDestination(
            icon: Icon(Icons.notifications_outlined),
            label: 'Bildirimler',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}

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
                const _BrandMark(),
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

class CustomerHomeScreen extends ConsumerWidget {
  const CustomerHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final accounts = ref.watch(accountsProvider);
    final user =
        ref.watch(customerAuthProvider).user ?? const <String, dynamic>{};
    final name = user['name']?.toString().trim();
    return RefreshIndicator(
      onRefresh: () => ref.refresh(accountsProvider.future),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
        children: [
          const _BrandMark(compact: true),
          const SizedBox(height: 30),
          Text(
            'Merhaba${name == null || name.isEmpty ? '' : ', $name'}',
            style: Theme.of(context).textTheme.headlineSmall
                ?.copyWith(fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 6),
          const Text(
            'Verinox hizmetlerinizi güvenle yönetin.',
            style: TextStyle(color: Colors.black54),
          ),
          const SizedBox(height: 26),
          Row(
            children: [
              Expanded(
                child: Text(
                  'İşletme hesaplarınız',
                  style: Theme.of(context).textTheme.titleLarge
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
              ),
              IconButton(
                onPressed: () => _createAccount(context, ref),
                icon: const Icon(Icons.add_circle_outline),
                tooltip: 'Hesap oluştur',
              ),
            ],
          ),
          const SizedBox(height: 8),
          accounts.when(
            loading: () => const Padding(
              padding: EdgeInsets.all(28),
              child: Center(child: CircularProgressIndicator()),
            ),
            error: (error, _) => _MessageCard(
              text: 'Hesaplar yüklenemedi. Bağlantınızı kontrol edip yeniden deneyin.',
              onRetry: () => ref.invalidate(accountsProvider),
            ),
            data: (items) => items.isEmpty
                ? _EmptyAccounts(onCreate: () => _createAccount(context, ref))
                : Column(
                    children: items
                        .map(
                          (account) => Card(
                            margin: const EdgeInsets.only(bottom: 12),
                            child: ListTile(
                              contentPadding: const EdgeInsets.all(16),
                              leading: const CircleAvatar(
                                backgroundColor:
                                    AppColors.verinoxCustomerAccent,
                                child: Icon(
                                  Icons.business_outlined,
                                  color: AppColors.verinoxCustomerPrimary,
                                ),
                              ),
                              title: Text(
                                account.name,
                                style: const TextStyle(
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              subtitle: Text('Yetki: ${account.role}'),
                              trailing: const Icon(Icons.chevron_right),
                            ),
                          ),
                        )
                        .toList(),
                  ),
          ),
          const SizedBox(height: 22),
          const _SectionCard(
            icon: Icons.shield_outlined,
            title: 'Hesabınız güvende',
            detail: 'Alanlarınız birbirinden ayrıdır ve yalnızca yetkili üyeler tarafından görüntülenebilir.',
          ),
        ],
      ),
    );
  }

  Future<void> _createAccount(BuildContext context, WidgetRef ref) async {
    final name = TextEditingController();
    final legalName = TextEditingController();
    final result = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Şirket alanı oluştur'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: name,
              maxLength: 160,
              decoration: const InputDecoration(labelText: 'Görünen ad'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: legalName,
              maxLength: 200,
              decoration: const InputDecoration(
                labelText: 'Ticari unvan (isteğe bağlı)',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('İptal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Oluştur'),
          ),
        ],
      ),
    );
    if (result != true || name.text.trim().length < 2) return;
    try {
      await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/verinox/customer-accounts',
            method: 'POST',
            useUserSession: true,
            data: {
              'display_name': name.text.trim(),
              'legal_name': legalName.text.trim().isEmpty
                  ? null
                  : legalName.text.trim(),
            },
            options: Options(headers: {'Idempotency-Key': _idempotencyKey()}),
          );
      ref.invalidate(accountsProvider);
    } catch (error) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
        ),
      );
    } finally {
      name.dispose();
      legalName.dispose();
    }
  }
}

class CustomerSupportScreen extends ConsumerWidget {
  const CustomerSupportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final accounts = ref.watch(accountsProvider);
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const _BrandMark(compact: true),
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
          error: (error, _) => _MessageCard(
            text: 'Alanlar yüklenemedi. Bağlantınızı kontrol edip yeniden deneyin.',
            onRetry: () => ref.invalidate(accountsProvider),
          ),
          data: (items) => items.isEmpty
              ? const _SectionCard(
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
          error: (error, _) => _MessageCard(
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
            options: Options(headers: {'Idempotency-Key': _idempotencyKey()}),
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

class CustomerProfileScreen extends ConsumerWidget {
  const CustomerProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user =
        ref.watch(customerAuthProvider).user ?? const <String, dynamic>{};
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const _BrandMark(compact: true),
        const SizedBox(height: 30),
        Text(
          'Profil',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 16),
        Card(
          child: ListTile(
            leading: const CircleAvatar(child: Icon(Icons.person_outline)),
            title: Text(user['name']?.toString() ?? 'Client Verinox'),
            subtitle: Text(user['email']?.toString() ?? ''),
          ),
        ),
        const SizedBox(height: 16),
        OutlinedButton.icon(
          onPressed: () => ref.read(customerAuthProvider.notifier).logout(),
          icon: const Icon(Icons.logout),
          label: const Text('Çıkış yap'),
        ),
      ],
    );
  }
}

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
        const _BrandMark(compact: true),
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
          error: (error, _) => _MessageCard(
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

class _BrandMark extends StatelessWidget {
  const _BrandMark({this.compact = false});
  final bool compact;

  @override
  Widget build(BuildContext context) => Row(
    children: [
      Container(
        width: compact ? 38 : 48,
        height: compact ? 38 : 48,
        decoration: BoxDecoration(
          color: AppColors.verinoxCustomerPrimary,
          borderRadius: BorderRadius.circular(14),
        ),
        child: const Icon(Icons.change_circle_outlined, color: Colors.white),
      ),
      const SizedBox(width: 12),
      const Text(
        'VERINOX',
        style: TextStyle(
          fontSize: AppTypography.sizeSubtitle,
          letterSpacing: 2.2,
          fontWeight: FontWeight.w800,
          color: AppColors.verinoxCustomerText,
        ),
      ),
    ],
  );
}

class _EmptyAccounts extends StatelessWidget {
  const _EmptyAccounts({required this.onCreate});
  final VoidCallback onCreate;
  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(22),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(
            Icons.business_center_outlined,
            size: 34,
            color: AppColors.verinoxCustomerPrimary,
          ),
          const SizedBox(height: 14),
          Text(
            'İlk alanınızı oluşturun',
            style: Theme.of(context).textTheme.titleMedium
                ?.copyWith(fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 6),
          const Text(
            'Teklifler kullanıma açıldığında Verinox hizmetlerinizi bu alandan yönetebileceksiniz.',
          ),
          const SizedBox(height: 16),
          FilledButton.icon(
            onPressed: onCreate,
            icon: const Icon(Icons.add),
            label: const Text('Alan oluştur'),
          ),
        ],
      ),
    ),
  );
}

class _SectionCard extends StatelessWidget {
  const _SectionCard({
    required this.icon,
    required this.title,
    required this.detail,
  });
  final IconData icon;
  final String title;
  final String detail;
  @override
  Widget build(BuildContext context) => Card(
    color: AppColors.verinoxCustomerSurface,
    child: Padding(
      padding: const EdgeInsets.all(16),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: AppColors.verinoxCustomerPrimary),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 4),
                Text(detail, style: const TextStyle(color: Colors.black54)),
              ],
            ),
          ),
        ],
      ),
    ),
  );
}

class _MessageCard extends StatelessWidget {
  const _MessageCard({required this.text, required this.onRetry});
  final String text;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(18),
      child: Column(
        children: [
          Text(text),
          const SizedBox(height: 10),
          TextButton.icon(
            onPressed: onRetry,
            icon: const Icon(Icons.refresh),
            label: const Text('Yeniden dene'),
          ),
        ],
      ),
    ),
  );
}

String _statusLabel(String status) => switch (status) {
  'open' => 'Açık',
  'in_progress' => 'İşlemde',
  'resolved' => 'Çözüldü',
  'closed' => 'Kapalı',
  _ => 'Beklemede',
};

String _idempotencyKey() {
  final random = Random.secure();
  final suffix = List.generate(
    20,
    (_) => random.nextInt(16).toRadixString(16),
  ).join();
  return 'mobile-${DateTime.now().toUtc().microsecondsSinceEpoch}-$suffix';
}
