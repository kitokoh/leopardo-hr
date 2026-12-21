import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';

class CustomerBrandMark extends StatelessWidget {
  const CustomerBrandMark({super.key, this.compact = false});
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

class CustomerEmptyAccounts extends StatelessWidget {
  const CustomerEmptyAccounts({super.key, required this.onCreate});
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

class CustomerSectionCard extends StatelessWidget {
  const CustomerSectionCard({
    super.key,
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

class CustomerMessageCard extends StatelessWidget {
  const CustomerMessageCard({
    super.key,
    required this.text,
    required this.onRetry,
  });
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
