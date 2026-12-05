import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_spacing.dart';
import '../theme/app_typography.dart';

/// APV Design v3 — EmptyState.
///
/// A utiliser chaque fois qu'une liste est vide, pour eviter un ecran blanc.
/// Tone : bienveillant, conversationnel (pas "Aucune donnee" mais
/// "Rien ici pour le moment, commencez par...").
///
/// ## Ce que ce widget garantit (#10210)
///
/// - **Une icône dans une bulle teintée** plutôt qu'une icône posée à même le
///   fond : l'état vide devient un objet visuel identifiable au premier coup
///   d'œil, au lieu de flotter dans la page.
/// - **Une variante [compact]** pour les blocs vides à l'intérieur d'une page
///   (une section de l'accueil, une carte) : même langage, moins de hauteur.
/// - **Une action mise en avant** : quand [action] est fourni, il est rendu
///   dans un bouton plein de 48 dp, pas dans un `TextButton` perdu sous le
///   texte.
/// - **Une annonce lecteur d'écran** unique (titre + description) et une
///   action annoncée comme bouton.
class EmptyState extends StatelessWidget {
  const EmptyState({
    super.key,
    required this.title,
    this.description,
    this.icon,
    this.action,
    this.compact = false,
  });

  final String title;
  final String? description;
  final IconData? icon;
  final Widget? action;

  /// Variante dense : icône plus petite, marges réduites, pas de titre en
  /// `title`. Utilisée à l'intérieur d'une section de page.
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final muted = AppColors.textSecondaryFor(context);
    final accent = AppColors.rh;
    final bubbleSize = compact ? 44.0 : 64.0;
    final iconSize = compact ? 22.0 : 30.0;

    // `Align(heightFactor: 1)` centre le bloc SANS lui donner la hauteur de
    // son parent : la variante `compact` reste réellement plus dense que la
    // variante pleine (#10279). Un `Center` étirait les deux à la hauteur de
    // l'écran, donc `compactHeight == fullHeight`.
    return Align(
      alignment: Alignment.center,
      heightFactor: 1,
      child: Padding(
        padding: compact ? AppSpacing.card : AppSpacing.stateBlock,
        child: Semantics(
          label: description != null ? '$title. $description' : title,
          container: true,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              ExcludeSemantics(
                child: Container(
                  width: bubbleSize,
                  height: bubbleSize,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: accent.withValues(alpha: 0.10),
                    border: Border.all(
                      color: accent.withValues(alpha: 0.22),
                      width: 0.7,
                    ),
                  ),
                  child: Icon(
                    icon ?? Icons.inbox_outlined,
                    size: iconSize,
                    color: accent,
                  ),
                ),
              ),
              SizedBox(height: compact ? AppSpacing.md : AppSpacing.lg),
              Text(
                title,
                style: (compact ? AppTypography.subtitle : AppTypography.title)
                    .copyWith(color: muted),
                textAlign: TextAlign.center,
              ),
              if (description != null) ...[
                const SizedBox(height: AppSpacing.sm),
                Text(
                  description!,
                  style: AppTypography.bodySmall.copyWith(color: muted),
                  textAlign: TextAlign.center,
                ),
              ],
              if (action != null) ...[
                SizedBox(height: compact ? AppSpacing.md : AppSpacing.lg),
                ConstrainedBox(
                  constraints: const BoxConstraints(
                    minHeight: AppTouchTarget.min,
                  ),
                  child: action!,
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
