import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:verinox_admin/core/admin_state.dart';
import 'package:verinox_admin/core/widgets/admin_components.dart';

class AdminProfileScreen extends ConsumerStatefulWidget {
  const AdminProfileScreen({super.key});

  @override
  ConsumerState<AdminProfileScreen> createState() => _AdminProfileScreenState();
}

class _AdminProfileScreenState extends ConsumerState<AdminProfileScreen> {
  final _name = TextEditingController();
  final _currentPassword = TextEditingController();
  final _newPassword = TextEditingController();
  final _confirmPassword = TextEditingController();
  bool _profileInitialized = false;
  bool _savingProfile = false;
  bool _savingPassword = false;
  String? _profileError;
  String? _passwordError;
  String? _notice;

  @override
  void dispose() {
    _name.dispose();
    _currentPassword.dispose();
    _newPassword.dispose();
    _confirmPassword.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(adminAuthProvider).user ?? const <String, dynamic>{};
    if (!_profileInitialized && user.isNotEmpty) {
      _name.text = user['name']?.toString() ?? '';
      _profileInitialized = true;
    }

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const AdminBrand(),
        const SizedBox(height: 28),
        Text(
          'Operatör profili',
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 6),
        const Text('Hesap bilgilerinizi ve erişim güvenliğinizi yönetin.'),
        const SizedBox(height: 16),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Hesap bilgileri',
                  style: Theme.of(context).textTheme.titleMedium
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 14),
                TextField(
                  controller: _name,
                  textCapitalization: TextCapitalization.words,
                  autofillHints: const [AutofillHints.name],
                  decoration: const InputDecoration(labelText: 'Görünen ad'),
                ),
                const SizedBox(height: 12),
                InputDecorator(
                  decoration: const InputDecoration(
                    labelText: 'Giriş e-postası',
                  ),
                  child: Text(user['email']?.toString() ?? '—'),
                ),
                const SizedBox(height: 6),
                const Text(
                  'Operatör erişimini korumak için e-posta değişikliği ayrı bir doğrulama gerektirir.',
                  style: TextStyle(
                    color: Colors.black54,
                    fontSize: AppTypography.sizeCaptionLarge,
                  ),
                ),
                if (_profileError != null) ...[
                  const SizedBox(height: 10),
                  Text(
                    _profileError!,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: _savingProfile ? null : _saveProfile,
                    icon: _savingProfile
                        ? const SizedBox.square(
                            dimension: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Icon(Icons.save_outlined),
                    label: Text(
                      _savingProfile ? 'Kaydediliyor…' : 'Adı kaydet',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 14),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Parolayı değiştir',
                  style: Theme.of(context).textTheme.titleMedium
                      ?.copyWith(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 14),
                TextField(
                  controller: _currentPassword,
                  obscureText: true,
                  autofillHints: const [AutofillHints.password],
                  decoration: const InputDecoration(labelText: 'Mevcut parola'),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _newPassword,
                  obscureText: true,
                  autofillHints: const [AutofillHints.newPassword],
                  decoration: const InputDecoration(labelText: 'Yeni parola'),
                ),
                const SizedBox(height: 8),
                const Text(
                  'En az 12 karakter ve bir rakam kullanın. Sunucu yaygın parolaları da engeller.',
                  style: TextStyle(
                    color: Colors.black54,
                    fontSize: AppTypography.sizeCaptionLarge,
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _confirmPassword,
                  obscureText: true,
                  autofillHints: const [AutofillHints.newPassword],
                  decoration: const InputDecoration(
                    labelText: 'Yeni parolayı doğrula',
                  ),
                ),
                if (_passwordError != null) ...[
                  const SizedBox(height: 10),
                  Text(
                    _passwordError!,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: _savingPassword ? null : _savePassword,
                    icon: _savingPassword
                        ? const SizedBox.square(
                            dimension: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Icon(Icons.lock_reset_outlined),
                    label: Text(
                      _savingPassword ? 'Güncelleniyor…' : 'Parolayı güncelle',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        if (_notice != null) ...[
          const SizedBox(height: 12),
          AdminNotice(text: _notice!),
        ],
        const SizedBox(height: 14),
        const AdminNotice(
          text: 'Operasyon erişimi MFA ve API izinleriyle korunur.',
        ),
        const SizedBox(height: 12),
        OutlinedButton.icon(
          onPressed: () => ref.read(adminAuthProvider.notifier).logout(),
          icon: const Icon(Icons.logout),
          label: const Text('Déconnexion'),
        ),
      ],
    );
  }

  Future<void> _saveProfile() async {
    final name = _name.text.trim();
    if (name.length < 2) {
      setState(() {
        _profileError = 'Görünen ad en az iki karakter olmalıdır.';
        _notice = null;
      });
      return;
    }
    setState(() {
      _savingProfile = true;
      _profileError = null;
      _notice = null;
    });
    try {
      await ref
          .read(adminAuthProvider.notifier)
          .updateProfile(
            name: name,
            email: ref.read(adminAuthProvider).user?['email']?.toString() ?? '',
          );
      if (mounted) setState(() => _notice = 'Adınız güncellendi.');
    } catch (error) {
      if (mounted) {
        setState(() {
          _profileError = error.toString().replaceFirst('Exception: ', '');
        });
      }
    } finally {
      if (mounted) setState(() => _savingProfile = false);
    }
  }

  Future<void> _savePassword() async {
    final current = _currentPassword.text;
    final next = _newPassword.text;
    if (current.isEmpty) {
      _setPasswordError('Mevcut parolanızı girin.');
      return;
    }
    if (next.length < 12 || !RegExp(r'\d').hasMatch(next)) {
      _setPasswordError('En az 12 karakter ve bir rakam kullanın.');
      return;
    }
    if (next != _confirmPassword.text) {
      _setPasswordError('Yeni parolalar eşleşmiyor.');
      return;
    }
    setState(() {
      _savingPassword = true;
      _passwordError = null;
      _notice = null;
    });
    try {
      await ref
          .read(adminAuthProvider.notifier)
          .changePassword(currentPassword: current, newPassword: next);
      _currentPassword.clear();
      _newPassword.clear();
      _confirmPassword.clear();
      if (mounted) {
        setState(() => _notice = 'Parolanız güncellendi.');
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _passwordError = error.toString().replaceFirst('Exception: ', '');
        });
      }
    } finally {
      if (mounted) setState(() => _savingPassword = false);
    }
  }

  void _setPasswordError(String message) {
    setState(() {
      _passwordError = message;
      _notice = null;
    });
  }
}
