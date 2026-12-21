import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';

class AdminBrand extends StatelessWidget {
  const AdminBrand({super.key});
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

class AdminNotice extends StatelessWidget {
  const AdminNotice({super.key, required this.text});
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

class AdminError extends StatelessWidget {
  const AdminError({super.key, required this.text, required this.onRetry});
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
