import 'dart:async';
import 'dart:math';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/storage/app_preferences.dart';
import 'package:leopardo_core/core/storage/secure_storage.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const ProviderScope(child: VerinoxAdminApp()));
}

final adminStorageProvider = Provider<SecureStorage>((ref) => SecureStorage());
final adminApiProvider = Provider<ApiClient>(
  (ref) => ApiClient(
    ref.watch(adminStorageProvider),
    AppPreferences(),
    onUnauthorized: () => ref.read(adminAuthProvider.notifier).expire(),
  ),
);
final adminAuthProvider = NotifierProvider<AdminAuth, AdminAuthState>(
  AdminAuth.new,
);

final adminAccountsProvider = FutureProvider<List<AdminAccount>>((ref) async {
  final response = await ref
      .read(adminApiProvider)
      .requestWithRetry<Map<String, dynamic>>(
        '/platform/verinox/customer-accounts',
        maxRetriesOverride: 0,
      );
  final data = response.data?['data'];
  final rows = data is Map ? data['items'] : data;
  if (rows is! List) return const [];
  return rows
      .whereType<Map>()
      .map((row) => AdminAccount.fromJson(row.cast<String, dynamic>()))
      .toList();
});

final adminTicketsProvider = FutureProvider<List<AdminTicket>>((ref) async {
  final response = await ref
      .read(adminApiProvider)
      .requestWithRetry<Map<String, dynamic>>(
        '/platform/verinox/support-tickets',
        maxRetriesOverride: 0,
      );
  final data = response.data?['data'];
  final rows = data is Map ? data['items'] : data;
  if (rows is! List) return const [];
  return rows
      .whereType<Map>()
      .map((row) => AdminTicket.fromJson(row.cast<String, dynamic>()))
      .toList();
});

class AdminAccount {
  const AdminAccount({
    required this.id,
    required this.name,
    required this.status,
    required this.owner,
  });
  final String id;
  final String name;
  final String status;
  final String owner;

  factory AdminAccount.fromJson(Map<String, dynamic> json) => AdminAccount(
    id: json['id']?.toString() ?? '',
    name: json['display_name']?.toString() ?? 'Verinox hesabı',
    status: json['status']?.toString() ?? 'unknown',
    owner: json['owner_email']?.toString() ?? json['owner']?.toString() ?? '',
  );
}

class AdminTicket {
  const AdminTicket({
    required this.id,
    required this.accountName,
    required this.subject,
    required this.status,
    required this.priority,
  });
  final String id;
  final String accountName;
  final String subject;
  final String status;
  final String priority;

  factory AdminTicket.fromJson(Map<String, dynamic> json) => AdminTicket(
    id: json['id']?.toString() ?? '',
    accountName: json['account_name']?.toString() ?? 'Verinox hesabı',
    subject: json['subject']?.toString() ?? 'Destek talebi',
    status: json['status']?.toString() ?? 'open',
    priority: json['priority']?.toString() ?? 'normal',
  );
}

class AdminAuthState {
  const AdminAuthState({
    this.user,
    this.loading = true,
    this.error,
    this.requiresTwoFactor = false,
  });
  final Map<String, dynamic>? user;
  final bool loading;
  final String? error;
  final bool requiresTwoFactor;
  bool get signedIn => user != null;
}

class AdminAuth extends Notifier<AdminAuthState> {
  @override
  AdminAuthState build() {
    Future.microtask(_restore);
    return const AdminAuthState();
  }

  Future<void> _restore() async {
    final token = await ref.read(adminStorageProvider).getToken();
    if (token == null) {
      state = const AdminAuthState(loading: false);
      return;
    }
    try {
      final response = await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/auth/me',
            maxRetriesOverride: 0,
          );
      state = AdminAuthState(
        user: _asMap(response.data?['data']),
        loading: false,
      );
    } catch (_) {
      await ref.read(adminStorageProvider).deleteToken();
      state = const AdminAuthState(loading: false);
    }
  }

  Future<void> login({
    required String email,
    required String password,
    required String code,
  }) async {
    state = state.copyWith(loading: true, error: null);
    try {
      final response = await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/auth/login',
            method: 'POST',
            isLoginRequest: true,
            data: {
              'email': email.trim(),
              'password': password,
              'device_name': 'verinox-admin-mobile',
              if (code.trim().isNotEmpty) 'two_fa_code': code.trim(),
            },
          );
      final payload = response.data ?? const <String, dynamic>{};
      if (payload['error']?.toString() == 'TWO_FA_REQUIRED' ||
          response.statusCode == 202) {
        state = const AdminAuthState(loading: false, requiresTwoFactor: true);
        return;
      }
      final user = _asMap(payload['data']);
      final token = payload['token']?.toString() ?? '';
      if (user == null ||
          token.length < 16 ||
          payload['token_type'] != 'Bearer') {
        throw const FormatException('Operatör oturumu başlatılamadı.');
      }
      if (user['mfa_enrollment_required'] == true) {
        throw const FormatException(
          'Bu hesap Verinox operasyonlarına erişmeden önce MFA etkinleştirilmelidir.',
        );
      }
      await ref.read(adminStorageProvider).saveToken(token);
      state = AdminAuthState(user: user, loading: false);
    } catch (error) {
      state = AdminAuthState(
        loading: false,
        requiresTwoFactor: state.requiresTwoFactor,
        error: error.toString().replaceFirst('Exception: ', ''),
      );
    }
  }

  Future<void> logout() async {
    try {
      await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/auth/logout',
            method: 'POST',
            maxRetriesOverride: 0,
          );
    } catch (_) {
      // Always clear the local operator credential.
    }
    await ref.read(adminStorageProvider).deleteToken();
    state = const AdminAuthState(loading: false);
  }

  void expire() {
    unawaited(ref.read(adminStorageProvider).deleteToken());
    state = const AdminAuthState(loading: false);
  }
}

extension on AdminAuthState {
  AdminAuthState copyWith({bool? loading, String? error}) => AdminAuthState(
    user: user,
    loading: loading ?? this.loading,
    error: error,
    requiresTwoFactor: requiresTwoFactor,
  );
}

Map<String, dynamic>? _asMap(Object? value) =>
    value is Map ? value.cast<String, dynamic>() : null;

class VerinoxAdminApp extends ConsumerWidget {
  const VerinoxAdminApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => MaterialApp(
    title: 'Verinox Operasyon',
    debugShowCheckedModeBanner: false,
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(
        seedColor: AppColors.verinoxOperationsPrimary,
      ),
      scaffoldBackgroundColor: AppColors.verinoxOperationsBackground,
      useMaterial3: true,
      inputDecorationTheme: const InputDecorationTheme(
        border: OutlineInputBorder(),
        filled: true,
        fillColor: Colors.white,
      ),
    ),
    home: const AdminShell(),
  );
}

class AdminShell extends ConsumerStatefulWidget {
  const AdminShell({super.key});
  @override
  ConsumerState<AdminShell> createState() => _AdminShellState();
}

class _AdminShellState extends ConsumerState<AdminShell> {
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(adminAuthProvider);
    if (auth.loading && auth.user == null) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (!auth.signedIn) return const AdminLoginScreen();
    final pages = [
      const AdminOverviewScreen(),
      const AdminSupportScreen(),
      const AdminProfileScreen(),
    ];
    return Scaffold(
      body: SafeArea(child: pages[_tab]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (value) => setState(() => _tab = value),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            label: 'Genel Bakış',
          ),
          NavigationDestination(
            icon: Icon(Icons.support_agent),
            label: 'Destek',
          ),
          NavigationDestination(
            icon: Icon(Icons.admin_panel_settings_outlined),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}

class AdminLoginScreen extends ConsumerStatefulWidget {
  const AdminLoginScreen({super.key});
  @override
  ConsumerState<AdminLoginScreen> createState() => _AdminLoginScreenState();
}

class _AdminLoginScreenState extends ConsumerState<AdminLoginScreen> {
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
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: ListView(
              padding: const EdgeInsets.all(26),
              shrinkWrap: true,
              children: [
                const _AdminBrand(),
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
                TextField(
                  controller: _password,
                  obscureText: true,
                  autofillHints: const [AutofillHints.password],
                  decoration: const InputDecoration(labelText: 'Şifre'),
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
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _login() => ref
      .read(adminAuthProvider.notifier)
      .login(email: _email.text, password: _password.text, code: _code.text);
}

class AdminOverviewScreen extends ConsumerWidget {
  const AdminOverviewScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => RefreshIndicator(
    onRefresh: () => ref.refresh(adminAccountsProvider.future),
    child: ListView(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
      children: [
        const _AdminBrand(),
        const SizedBox(height: 26),
        Text(
          'Müşteri hesapları',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 6),
        const Text('Verinox müşteri alanları ve operasyon durumu.'),
        const SizedBox(height: 16),
        ref
            .watch(adminAccountsProvider)
            .when(
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.all(24),
                  child: CircularProgressIndicator(),
                ),
              ),
              error: (error, _) => _AdminError(
                text: 'Hesaplar yüklenemedi. Operatör yetkisini ve bağlantıyı kontrol edin.',
                onRetry: () => ref.invalidate(adminAccountsProvider),
              ),
              data: (accounts) => accounts.isEmpty
                  ? const _AdminNotice(text: 'Henüz kayıtlı müşteri alanı yok.')
                  : Column(
                      children: accounts
                          .map(
                            (account) => Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              child: ListTile(
                                leading: const CircleAvatar(
                                  child: Icon(Icons.business_outlined),
                                ),
                                title: Text(account.name),
                                subtitle: Text(
                                  '${account.status}${account.owner.isEmpty ? '' : ' · ${account.owner}'}',
                                ),
                                trailing: const Icon(Icons.chevron_right),
                              ),
                            ),
                          )
                          .toList(),
                    ),
            ),
        const SizedBox(height: 18),
        const _AdminNotice(
          text: 'Faturalama, alan adı, barındırma ve kurulum kontrolleri için sağlayıcı ve ticari kuralların yapılandırılması gerekir.',
        ),
      ],
    ),
  );
}

class AdminSupportScreen extends ConsumerWidget {
  const AdminSupportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => RefreshIndicator(
    onRefresh: () => ref.refresh(adminTicketsProvider.future),
    child: ListView(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
      children: [
        const _AdminBrand(),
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
              error: (error, _) => _AdminError(
                text: 'Destek talepleri yüklenemedi. Operatör yetkisini ve bağlantıyı kontrol edin.',
                onRetry: () => ref.invalidate(adminTicketsProvider),
              ),
              data: (tickets) => tickets.isEmpty
                  ? const _AdminNotice(text: 'Bekleyen destek talebi yok.')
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
                                  '${ticket.accountName} · ${_label(ticket.status)} · ${ticket.priority}',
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
      final data = _asMap(response.data?['data']) ?? const <String, dynamic>{};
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
                '${widget.ticket.accountName} · ${_label(widget.ticket.status)}',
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
    setState(() => _sending = true);
    try {
      await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/verinox/support-tickets/${widget.ticket.id}/reply',
            method: 'POST',
            data: {'message': body},
            options: Options(headers: {'Idempotency-Key': _idempotencyKey()}),
            maxRetriesOverride: 0,
          );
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

class AdminProfileScreen extends ConsumerWidget {
  const AdminProfileScreen({super.key});
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(adminAuthProvider).user ?? const <String, dynamic>{};
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const _AdminBrand(),
        const SizedBox(height: 28),
        Text(
          'Operatör profili',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 14),
        Card(
          child: ListTile(
            leading: const CircleAvatar(
              child: Icon(Icons.admin_panel_settings_outlined),
            ),
            title: Text(user['name']?.toString() ?? 'Verinox operatörü'),
            subtitle: Text(user['email']?.toString() ?? ''),
          ),
        ),
        const SizedBox(height: 12),
        const _AdminNotice(
          text: 'Operatör işlemleri için MFA ve API yetkileri gerekir. Bu uygulama tek başına erişim yetkisi vermez.',
        ),
        const SizedBox(height: 12),
        OutlinedButton.icon(
          onPressed: () => ref.read(adminAuthProvider.notifier).logout(),
          icon: const Icon(Icons.logout),
          label: const Text('Çıkış yap'),
        ),
      ],
    );
  }
}

class _AdminBrand extends StatelessWidget {
  const _AdminBrand();
  @override
  Widget build(BuildContext context) => Row(
    children: [
      Container(
        width: 42,
        height: 42,
        decoration: BoxDecoration(
          color: AppColors.verinoxOperationsPrimary,
          borderRadius: BorderRadius.circular(13),
        ),
        child: const Icon(Icons.shield_outlined, color: Colors.white),
      ),
      const SizedBox(width: 12),
      const Text(
        'VERINOX',
        style: TextStyle(
          letterSpacing: 2.2,
          fontWeight: FontWeight.w800,
          color: AppColors.verinoxOperationsPrimary,
        ),
      ),
    ],
  );
}

class _AdminNotice extends StatelessWidget {
  const _AdminNotice({required this.text});
  final String text;
  @override
  Widget build(BuildContext context) => Card(
    color: AppColors.verinoxOperationsAccent,
    child: Padding(
      padding: const EdgeInsets.all(15),
      child: Text(
        text,
        style: const TextStyle(color: AppColors.verinoxOperationsText),
      ),
    ),
  );
}

class _AdminError extends StatelessWidget {
  const _AdminError({required this.text, required this.onRetry});
  final String text;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        children: [
          Text(text),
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

String _label(String value) => switch (value) {
  'open' => 'Açık',
  'pending' => 'Müşteri yanıtı bekleniyor',
  'in_progress' => 'İşlemde',
  'resolved' => 'Çözüldü',
  'closed' => 'Kapalı',
  _ => value,
};

String _idempotencyKey() {
  final random = Random.secure();
  final suffix = List.generate(
    20,
    (_) => random.nextInt(16).toRadixString(16),
  ).join();
  return 'mobile-${DateTime.now().toUtc().microsecondsSinceEpoch}-$suffix';
}
