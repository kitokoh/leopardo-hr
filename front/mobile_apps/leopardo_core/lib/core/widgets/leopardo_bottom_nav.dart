import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_spacing.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';

/// Item descriptor for [LeopardoBottomNav].
class LeopardoNavItem {
  const LeopardoNavItem({
    required this.icon,
    required this.activeIcon,
    required this.label,
    required this.route,
  });

  final IconData icon;
  final IconData activeIcon;
  final String label;
  final String route;
}

/// Premium glass-style bottom navigation bar shared across all Leopardo
/// mobile apps (employee, manager, platform_admin).
///
/// ## Ce que cette barre garantit (#10209)
///
/// - **Le fond couvre l'inset bas.** Le `SafeArea` est posé À L'EXTÉRIEUR du
///   conteneur décoré : sur un iPhone récent, la barre de fond descend
///   jusqu'au bord de l'écran au lieu de laisser une bande transparente sous
///   la zone du geste système.
/// - **Une hauteur stable de 56 dp** hors inset, quelle que soit la longueur
///   des libellés — la barre ne « saute » plus quand on change d'onglet.
/// - **Une cible tactile de 48 dp** par item, y compris quand le libellé est
///   court.
/// - **Un indicateur actif animé** synchronisé avec la couleur de l'icône
///   ([AppMotion.standard]) au lieu d'apparaître d'un coup.
/// - **Un retour haptique léger** au changement d'onglet, best-effort : un
///   échec de la plateforme (tests, web) ne casse jamais la navigation.
/// - **Une annonce lecteur d'écran** : chaque item est un bouton, l'item actif
///   est annoncé `selected`.
///
/// Usage:
/// ```dart
/// LeopardoBottomNav(
///   currentRoute: GoRouterState.of(context).matchedLocation,
///   items: [ ... ],
///   onTap: (route) => context.go(route),
/// )
/// ```
class LeopardoBottomNav extends StatelessWidget {
  const LeopardoBottomNav({
    super.key,
    required this.currentRoute,
    required this.items,
    required this.onTap,
  });

  final String currentRoute;
  final List<LeopardoNavItem> items;
  final ValueChanged<String> onTap;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: BoxDecoration(
        color: MobileSurface.surface,
        border: Border(
          top: BorderSide(color: MobileSurface.border, width: 0.7),
        ),
      ),
      // Le SafeArea est EXTÉRIEUR à la décoration : le fond et la bordure
      // couvrent l'inset bas (zone du geste système).
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: AppTouchTarget.navigationBar,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: AppSpacing.sm),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: items.map((item) {
                final isActive = currentRoute == item.route ||
                    (item.route != '/' && currentRoute.startsWith(item.route));
                return _NavBarItem(
                  item: item,
                  isActive: isActive,
                  onTap: () => onTap(item.route),
                );
              }).toList(),
            ),
          ),
        ),
      ),
    );
  }
}

class _NavBarItem extends StatelessWidget {
  const _NavBarItem({
    required this.item,
    required this.isActive,
    required this.onTap,
  });

  final LeopardoNavItem item;
  final bool isActive;
  final VoidCallback onTap;

  void _handleTap() {
    // La navigation part AVANT le retour haptique : `onTap` ne doit jamais
    // dépendre de la résolution d'un canal plateforme. Sur les plateformes
    // sans retour haptique (tests, web) le canal peut ne jamais répondre —
    // l'ancien `await` laissait alors `onTap` non appelé (#10279).
    onTap();
    // Best-effort : un échec de vibration ne casse jamais la navigation.
    // ignore: empty_catches
    try {
      HapticFeedback.selectionClick();
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    final color = isActive ? AppColors.rh : MobileSurface.muted;

    return Expanded(
      child: Semantics(
        button: true,
        selected: isActive,
        label: item.label,
        excludeSemantics: true,
        child: InkWell(
          onTap: _handleTap,
          borderRadius: BorderRadius.circular(AppRadius.md),
          child: ConstrainedBox(
            constraints: const BoxConstraints(minHeight: AppTouchTarget.min),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              mainAxisSize: MainAxisSize.min,
              children: [
                AnimatedSwitcher(
                  duration: AppMotion.standard,
                  switchInCurve: Curves.easeOutCubic,
                  switchOutCurve: Curves.easeInCubic,
                  child: Icon(
                    isActive ? item.activeIcon : item.icon,
                    key: ValueKey<bool>(isActive),
                    color: color,
                    size: 22,
                  ),
                ),
                const SizedBox(height: AppSpacing.xxs),
                // Le libellé ne doit pas faire exploser la barre quand
                // l'utilisateur agrandit le texte système.
                MediaQuery.withClampedTextScaling(
                  maxScaleFactor: 1.2,
                  child: Text(
                    item.label,
                    style: AppTypography.caption.copyWith(
                      color: color,
                      fontWeight: isActive ? FontWeight.w600 : FontWeight.w400,
                      fontSize: AppTypography.sizeTiny,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                // Indicateur actif animé : il glisse en opacité au lieu
                // d'apparaître/disparaître d'un coup.
                AnimatedOpacity(
                  duration: AppMotion.standard,
                  curve: Curves.easeOutCubic,
                  opacity: isActive ? 1 : 0,
                  child: Container(
                    margin: const EdgeInsets.only(top: AppSpacing.xxs),
                    width: 18,
                    height: 2.5,
                    decoration: BoxDecoration(
                      color: AppColors.rh,
                      borderRadius: BorderRadius.circular(AppRadius.pill),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
