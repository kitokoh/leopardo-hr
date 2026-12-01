import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_marketing/core/providers/core_providers.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';

/// Écran d'accueil de l'app Marketing — hub de navigation.
///
/// Donne accès aux publications planifiées/publiées et à la création de post.
/// Issue #3910 : les écrans social posts sont maintenant fonctionnels.
class MarketingHomeScreen extends ConsumerWidget {
  const MarketingHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Leopardo Marketing'),
        backgroundColor: AppColors.mobileDarkBg,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            tooltip: 'Se déconnecter',
            onPressed: () => ref.read(authProvider.notifier).logout(),
          ),
        ],
      ),
      backgroundColor: AppColors.mobileDarkBg,
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Publication réseaux sociaux',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: AppTypography.sizeHeadline,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 6),
              const Text(
                'Planifiez et publiez en 1 clic sur LinkedIn, Facebook, Instagram et Twitter.',
                style: TextStyle(
                    color: Colors.white54,
                    fontSize: AppTypography.sizeBodySmall),
              ),
              const SizedBox(height: 32),
              _ActionCard(
                icon: Icons.campaign_rounded,
                color: AppColors.rh,
                title: 'Mes publications',
                subtitle: 'Historique, brouillons et posts planifiés.',
                onTap: () => context.push('/posts'),
              ),
              const SizedBox(height: 12),
              _ActionCard(
                icon: Icons.add_circle_rounded,
                color: AppColors.success,
                title: 'Créer un post',
                subtitle: 'Rédigez et publiez ou planifiez un nouveau contenu.',
                onTap: () => context.push('/create-post'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ActionCard extends StatelessWidget {
  const _ActionCard({
    required this.icon,
    required this.color,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final Color color;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      color: Colors.white.withValues(alpha: 0.07),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Row(
            children: [
              Container(
                width: 50,
                height: 50,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: color, size: 24),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: AppTypography.sizeBodyMedium,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      subtitle,
                      style: const TextStyle(
                        color: Colors.white54,
                        fontSize: AppTypography.sizeCaptionLarge,
                      ),
                    ),
                  ],
                ),
              ),
              const Icon(Icons.chevron_right_rounded, color: Colors.white38),
            ],
          ),
        ),
      ),
    );
  }
}
