import 'dart:ui';

import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_spacing.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';

/// Tuile « verre » du design system mobile.
///
/// ## Ce que ce widget garantit (#10208)
///
/// - **Une cible tactile de 48 dp minimum.** La représentation visuelle peut
///   être plus courte (titre seul, sans sous-titre) : la tuile garde une
///   hauteur de frappe de [AppTouchTarget.min].
/// - **Un retour visuel.** L'ancienne implémentation utilisait un
///   `GestureDetector`, donc aucun ripple, aucun état de focus clavier, aucun
///   retour au toucher. Le `InkWell` posé sur un `Ink` rend les trois.
/// - **Une annonce lecteur d'écran.** `Semantics(button: true)` avec le titre
///   et le sous-titre comme libellé ; une tuile non cliquable est annoncée
///   comme du contenu, pas comme un bouton.
class GlassTile extends StatelessWidget {
  final String title;
  final String? subtitle;
  final IconData icon;

  /// Optionnel : une tuile sans callback (null) n'est pas cliquable — on ne
  /// passe plus de noop `() {}` factice (nettoyage #2215).
  final VoidCallback? onTap;
  final Color? iconColor;

  const GlassTile({
    super.key,
    required this.title,
    this.subtitle,
    required this.icon,
    this.onTap,
    this.iconColor,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    // Stitch design : fond translucide, bordure très discrète.
    final bgColor = isDark
        ? AppColors.mobileDarkGlass.withValues(alpha: 0.4)
        : Colors.white.withValues(alpha: 0.7);
    final borderColor = isDark
        ? Colors.white.withValues(alpha: 0.1)
        : Colors.black.withValues(alpha: 0.05);
    final shadowColor = isDark
        ? Colors.black.withValues(alpha: 0.2)
        : Colors.black.withValues(alpha: 0.05);
    final defaultIconColor = iconColor ?? AppColors.rh;

    final radius = BorderRadius.circular(AppRadius.lg);

    // Une tuile peut recevoir une hauteur serrée : grille à ratio calculé,
    // texte système agrandi, ou carte de module à largeur fixe. Plutôt que de
    // déborder (bandes jaunes/noires en debug, contenu coupé en release), on
    // réduit la densité : icône plus petite, sous-titre masqué, titre sur une
    // ligne. Le contenu reste lisible et la cible tactile de 48 dp est tenue
    // par le `ConstrainedBox` extérieur.
    final content = LayoutBuilder(
      builder: (context, constraints) {
        final textScale = MediaQuery.textScalerOf(context).scale(1);
        final bounded = constraints.maxHeight.isFinite;
        // Seuil de densité proportionnel à l'échelle du texte : à 1.3x une
        // tuile de 146 dp est déjà « serrée ».
        final tight = bounded && constraints.maxHeight < 132 * textScale;
        final iconSize = tight ? 20.0 : 24.0;
        final iconPadding = tight ? AppSpacing.xs : AppSpacing.sm;
        final showSubtitle = subtitle != null && !tight;

        // `Flexible` n'est posé que sous une hauteur bornée : dans un parent
        // non contraint (liste défilante), il lèverait une assertion.
        Widget fit(Widget child) => bounded ? Flexible(child: child) : child;

        return Padding(
          padding:
              tight ? const EdgeInsets.all(AppSpacing.sm) : AppSpacing.card,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.center,
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: EdgeInsets.all(iconPadding),
                decoration: BoxDecoration(
                  color: defaultIconColor.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(AppRadius.md),
                ),
                child: Icon(icon, color: defaultIconColor, size: iconSize),
              ),
              SizedBox(height: tight ? AppSpacing.xs : AppSpacing.md),
              fit(
                Text(
                  title,
                  style:
                      AppTypography.title.copyWith(fontWeight: FontWeight.w600),
                  maxLines: tight ? 1 : 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              if (showSubtitle) ...[
                const SizedBox(height: AppSpacing.xs),
                fit(
                  Text(
                    subtitle!,
                    style: AppTypography.bodySmall.copyWith(
                      color: isDark ? Colors.white70 : Colors.black54,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ],
          ),
        );
      },
    );

    // Le `Material` transparent porte l'encre du `InkWell` ; le `Ink` porte la
    // décoration pour que le ripple se peigne PAR-DESSUS le fond de la tuile
    // (un `Container` opaque l'aurait masqué).
    final surface = Material(
      color: Colors.transparent,
      child: Ink(
        decoration: BoxDecoration(
          color: bgColor,
          borderRadius: radius,
          border: Border.all(color: borderColor, width: 1),
          boxShadow: [
            BoxShadow(
              color: shadowColor,
              blurRadius: 16,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: InkWell(
          onTap: onTap,
          borderRadius: radius,
          child: content,
        ),
      ),
    );

    final tile = ClipRRect(
      borderRadius: radius,
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 10, sigmaY: 10),
        child: surface,
      ),
    );

    final label = subtitle == null ? title : '$title. $subtitle';

    return Semantics(
      container: true,
      button: onTap != null,
      enabled: onTap != null,
      label: label,
      excludeSemantics: true,
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: AppTouchTarget.min),
        child: tile,
      ),
    );
  }
}
