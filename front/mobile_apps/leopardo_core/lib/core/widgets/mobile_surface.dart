import 'package:material_ui/material_ui.dart';

import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_spacing.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/shimmer_loading.dart';

class MobileSurface {
  MobileSurface._();

  static const Color background = AppColors.mobileDarkBg;
  static const Color surface = AppColors.mobileDarkSurface;
  static const Color chip = AppColors.mobileDarkField;
  static const Color border = AppColors.mobileDarkBorder;
  static const Color text = AppColors.mobileDarkText;
  static const Color muted = AppColors.mobileDarkMutedAlt;
  static const Color secondary = AppColors.mobileDarkSecondary;
  static const Color disabled = AppColors.mobileDarkDisabled;
  static const Color card = AppColors.mobileDarkSurfaceAlt;

  static BoxDecoration cardDecoration({
    Color color = surface,
    double radius = 16,
    Color borderColor = border,
  }) {
    return BoxDecoration(
      color: color,
      borderRadius: BorderRadius.circular(radius),
      border: Border.all(color: borderColor, width: 0.7),
    );
  }
}

class MobilePage extends StatelessWidget {
  const MobilePage({
    super.key,
    required this.children,
    this.padding = AppSpacing.page,
    this.appBar,
    this.bottom,
    this.title,
    this.showBackButton = false,
    this.onBack,
  });

  final List<Widget> children;
  final EdgeInsetsGeometry padding;
  final PreferredSizeWidget? appBar;
  final Widget? bottom;
  final String? title;
  final bool showBackButton;
  final VoidCallback? onBack;

  @override
  Widget build(BuildContext context) {
    final PreferredSizeWidget? resolvedAppBar = appBar ??
        (title == null
            ? null
            : MobileTopBar(
                title: title!,
                leading: showBackButton
                    ? IconButton(
                        icon: const Icon(Icons.arrow_back_ios_new, size: 18),
                        color: MobileSurface.text,
                        onPressed: onBack ?? () => Navigator.maybePop(context),
                      )
                    : null,
              ));

    return Scaffold(
      backgroundColor: MobileSurface.background,
      appBar: resolvedAppBar,
      bottomNavigationBar: bottom,
      body: SafeArea(
        child: ListView(padding: padding, children: children),
      ),
    );
  }
}

class MobileTopBar extends StatelessWidget implements PreferredSizeWidget {
  const MobileTopBar({
    super.key,
    required this.title,
    this.subtitle,
    this.leading,
    this.actions = const [],
  });

  final String title;
  final String? subtitle;
  final Widget? leading;
  final List<Widget> actions;

  @override
  Size get preferredSize => const Size.fromHeight(72);

  @override
  Widget build(BuildContext context) {
    return AppBar(
      backgroundColor: MobileSurface.background,
      elevation: 0,
      leading: leading,
      actions: actions,
      titleSpacing: leading == null ? 20 : 0,
      title: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            title,
            style: AppTypography.subtitle.copyWith(
              color: MobileSurface.text,
              fontWeight: FontWeight.w600,
            ),
          ),
          if (subtitle != null) ...[
            const SizedBox(height: 2),
            Text(
              subtitle!,
              style: AppTypography.caption.copyWith(color: MobileSurface.muted),
            ),
          ],
        ],
      ),
      iconTheme: const IconThemeData(color: MobileSurface.secondary),
    );
  }
}

class MobilePanel extends StatelessWidget {
  const MobilePanel({
    super.key,
    required this.child,
    this.padding = AppSpacing.card,
    this.margin,
    this.color = MobileSurface.surface,
    this.radius = AppRadius.lg,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final EdgeInsetsGeometry? margin;
  final Color color;
  final double radius;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: margin,
      padding: padding,
      decoration: MobileSurface.cardDecoration(color: color, radius: radius),
      child: child,
    );
  }
}

class MobileSectionLabel extends StatelessWidget {
  const MobileSectionLabel(this.label, {super.key});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 6, bottom: 8),
      child: Text(
        label.toUpperCase(),
        style: AppTypography.caption.copyWith(
          color: MobileSurface.disabled,
          letterSpacing: 0.6,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}

class MobileIconBubble extends StatelessWidget {
  const MobileIconBubble({
    super.key,
    required this.icon,
    required this.color,
    this.size = 40,
  });

  final IconData icon;
  final Color color;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: color.withValues(alpha: 0.12),
      ),
      child: Icon(icon, color: color, size: size * 0.48),
    );
  }
}

class MobileStatusPill extends StatelessWidget {
  const MobileStatusPill({
    super.key,
    required this.label,
    required this.color,
    this.icon,
  });

  final String label;
  final Color color;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.10),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: 0.25), width: 0.7),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 13, color: color),
            const SizedBox(width: 5),
          ],
          Text(
            label,
            style: AppTypography.caption.copyWith(
              color: color,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}

class MobilePrimaryAction extends StatelessWidget {
  const MobilePrimaryAction({
    super.key,
    required this.icon,
    required this.label,
    required this.onPressed,
  });

  final IconData icon;
  final String label;
  final VoidCallback? onPressed;

  @override
  Widget build(BuildContext context) {
    return ElevatedButton.icon(
      onPressed: onPressed,
      icon: Icon(icon, size: 18),
      label: Text(label),
      style: ElevatedButton.styleFrom(
        backgroundColor: AppColors.rh,
        foregroundColor: Colors.white,
        minimumSize: const Size.fromHeight(46),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
    );
  }
}

/// État de chargement du design system.
///
/// ## Pourquoi un squelette par défaut (#10210)
///
/// Un spinner centré occupe une hauteur arbitraire puis disparaît : quand les
/// données arrivent, le contenu « saute » à l'écran (décalage de mise en page).
/// Un squelette qui reprend la forme du contenu final réserve la bonne hauteur
/// et rend la transition continue.
///
/// [skeleton] vaut `true` par défaut ; passer `false` restaure le spinner
/// historique pour les écrans dont la forme finale n'est pas connue.
class MobileEmptyLoading extends StatelessWidget {
  const MobileEmptyLoading({
    super.key,
    required this.label,
    this.skeleton = true,
    this.skeletonLines = 3,
  });

  final String label;
  final bool skeleton;
  final int skeletonLines;

  @override
  Widget build(BuildContext context) {
    if (!skeleton) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const CircularProgressIndicator(),
            const SizedBox(height: AppSpacing.md),
            Text(
              label,
              style: AppTypography.bodySmall.copyWith(
                color: MobileSurface.secondary,
              ),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      );
    }

    return Semantics(
      label: label,
      liveRegion: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          ExcludeSemantics(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                for (var i = 0; i < skeletonLines; i++) ...[
                  ShimmerLoading(
                    width: double.infinity,
                    height: i == 0 ? 20 : 14,
                    borderRadius: AppRadius.sm,
                  ),
                  if (i != skeletonLines - 1)
                    const SizedBox(height: AppSpacing.md),
                ],
              ],
            ),
          ),
          // Le libellé reste visible sous le squelette : il porte le sens
          // (« Chargement des absences ») que des barres grises ne portent pas,
          // et il est annoncé par le lecteur d'écran via le `Semantics` parent.
          const SizedBox(height: AppSpacing.md),
          Text(
            label,
            style: AppTypography.caption.copyWith(color: MobileSurface.secondary),
            textAlign: TextAlign.start,
          ),
        ],
      ),
    );
  }
}

/// Panneau d'erreur du design system.
///
/// ## Ce qui change (#10210)
///
/// Le titre était figé sur « Connexion indisponible » : une erreur serveur
/// 500 s'affichait donc comme une panne réseau, et l'utilisateur cherchait un
/// problème de wifi inexistant. [title] est désormais paramétrable ; sa valeur
/// par défaut reste « Connexion indisponible » pour ne rien casser chez les
/// appelants existants.
///
/// L'action « Réessayer » est annoncée comme bouton et garantit 48 dp.
class MobileErrorPanel extends StatelessWidget {
  const MobileErrorPanel({
    super.key,
    required this.message,
    this.onRetry,
    this.title = 'Connexion indisponible',
    this.icon = Icons.wifi_off_rounded,
  });

  final String message;
  final VoidCallback? onRetry;
  final String title;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return MobilePanel(
      color: AppColors.danger.withValues(alpha: 0.08),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          MobileIconBubble(icon: icon, color: AppColors.danger),
          const SizedBox(height: AppSpacing.md),
          Text(
            title,
            style: AppTypography.subtitle.copyWith(color: MobileSurface.text),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: AppSpacing.xs),
          Text(
            message,
            style: AppTypography.bodySmall.copyWith(
              color: MobileSurface.secondary,
            ),
            textAlign: TextAlign.center,
          ),
          if (onRetry != null) ...[
            const SizedBox(height: AppSpacing.lg),
            Semantics(
              button: true,
              label: 'Réessayer',
              child: ConstrainedBox(
                constraints: const BoxConstraints(
                  minHeight: AppTouchTarget.min,
                ),
                child: OutlinedButton.icon(
                  onPressed: onRetry,
                  icon: const Icon(Icons.refresh_rounded),
                  label: const Text('Reessayer'),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class MobileListCard extends StatelessWidget {
  const MobileListCard({
    super.key,
    required this.icon,
    required this.iconColor,
    required this.title,
    required this.subtitle,
    this.trailing,
    this.onTap,
    this.footer,
  });

  final IconData icon;
  final Color iconColor;
  final String title;
  final String subtitle;
  final Widget? trailing;
  final VoidCallback? onTap;
  final Widget? footer;

  @override
  Widget build(BuildContext context) {
    final content = MobilePanel(
      padding: AppSpacing.listItem,
      margin: const EdgeInsets.only(bottom: AppSpacing.md),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              MobileIconBubble(icon: icon, color: iconColor),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: AppTypography.bodySmall.copyWith(
                        color: MobileSurface.text,
                        fontWeight: FontWeight.w700,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      subtitle,
                      style: AppTypography.caption.copyWith(
                        color: MobileSurface.secondary,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              if (trailing != null) ...[const SizedBox(width: 10), trailing!],
            ],
          ),
          if (footer != null) ...[const SizedBox(height: 12), footer!],
        ],
      ),
    );

    if (onTap == null) return content;

    return Semantics(
      button: true,
      label: subtitle.isEmpty ? title : '$title. $subtitle',
      excludeSemantics: true,
      child: InkWell(
        borderRadius: BorderRadius.circular(AppRadius.lg),
        onTap: onTap,
        child: content,
      ),
    );
  }
}

class MobileMetricTile extends StatelessWidget {
  const MobileMetricTile({
    super.key,
    required this.value,
    required this.label,
    required this.color,
  });

  final String value;
  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.10),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: color.withValues(alpha: 0.20), width: 0.7),
        ),
        child: Column(
          children: [
            Text(
              value,
              style: AppTypography.subtitle.copyWith(color: color),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            const SizedBox(height: 3),
            Text(
              label,
              style: AppTypography.caption.copyWith(
                color: MobileSurface.secondary,
              ),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }
}
