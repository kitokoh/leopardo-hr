import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_spacing.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/theme/mobile_experience_icons.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_core/core/widgets/glass_card.dart';
import 'package:leopardo_core/core/widgets/glass_tile.dart';
import 'package:leopardo_core/core/widgets/leopardo_badge.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';
import 'package:leopardo_core/core/widgets/shimmer_loading.dart';
import 'package:leopardo_core/core/branding/tenant_brand_mark.dart';
import 'package:leopardo_core/core/branding/tenant_branding.dart';
import 'package:leopardo_core/features/auth/providers/auth_provider.dart';
import 'package:leopardo_employee/features/company_branding/providers/tenant_branding_provider.dart';
import 'package:leopardo_core/models/mobile_experience.dart';
import 'package:leopardo_core/core/i18n/device_locale.dart';
import 'package:leopardo_core/l10n/l10n.dart';

/// Écran d'accueil de l'app employé.
///
/// ## Ce qui change (#10212)
///
/// 1. **Un état de chargement.** Pendant que `authProvider` résout la session,
///    l'écran affichait « Actions rapides » au-dessus d'une grille vide, puis
///    le contenu apparaissait d'un coup. Un squelette reprend désormais la
///    forme du header et de la grille, sans saut de mise en page.
/// 2. **Un état vide.** Quand `quickActions` ou `activeModules` sont vides, un
///    titre de section restait orphelin au-dessus de rien. Chaque section a
///    maintenant son `EmptyState` compact avec un texte utile.
/// 3. **Une hiérarchie visuelle.** Le header porte la salutation en `display`,
///    la date en `caption` avec icône, et un badge de stage ; la carte
///    d'onboarding passe en `GlassCard` teintée.
/// 4. **Une grille qui ne déborde pas.** Le `childAspectRatio` est calculé à
///    partir de la largeur réelle et du facteur d'échelle du texte, au lieu
///    d'un `1.04` figé qui tronquait les titres à deux lignes.
class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final auth = ref.watch(authProvider);
    final employee = auth.employee;
    final experience = employee?.mobileExperience ??
        const MobileExperience(
          stage: 'regular',
          modules: <MobileModule>[],
          quickActions: <MobileQuickAction>[],
        );
    final stage = experience.stage;
    final quickActions = experience.quickActions.take(3).toList();
    final activeModules = experience.activeModules.take(4).toList();
    final firstName = employee?.firstName.isNotEmpty == true
        ? employee!.firstName
        : employee?.email.split('@').first ?? '';
    final branding = ref.watch(
      tenantBrandingProvider.select(
        (value) => value.maybeWhen(data: (data) => data, orElse: () => null),
      ),
    );
    final primary = branding?.safePrimaryColor ?? AppColors.rh;
    final accent = branding?.safeAccentColor ?? AppColors.ia;
    const background = MobileSurface.background;

    // Chargement initial : ni employé ni erreur — on montre la forme du
    // contenu plutôt qu'un écran à moitié vide.
    final isBooting = auth.isLoading && employee == null;

    return Scaffold(
      backgroundColor: background,
      body: DecoratedBox(
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [
              primary.withValues(alpha: 0.08),
              background,
              accent.withValues(alpha: 0.05),
            ],
          ),
        ),
        child: SafeArea(
          child: isBooting
              ? const _HomeSkeleton()
              : ListView(
                  padding: AppSpacing.page,
                  children: [
                    _HeaderRow(
                      firstName: firstName,
                      stage: stage,
                      branding: branding,
                    ),
                    if (stage == 'new') ...[
                      const SizedBox(height: AppSpacing.md),
                      // T117 (QA omnichannel 2026-08-15) : l'onboarding était
                      // déclaré dans le routeur mais injoignable — entrée
                      // visible quand le stage est « new ».
                      _OnboardingEntryCard(primary: primary),
                    ],
                    const SizedBox(height: AppSpacing.xl),
                    _SectionTitle(
                      title: context.l10n.homeQuickActionsTitle,
                      subtitle: stage == 'new'
                          ? context.l10n.homeQuickActionsSubtitleNew
                          : context.l10n.homeQuickActionsSubtitle,
                    ),
                    const SizedBox(height: AppSpacing.md),
                    if (quickActions.isEmpty)
                      EmptyState(
                        compact: true,
                        icon: Icons.bolt_outlined,
                        title: context.l10n.homeQuickActionsEmptyTitle,
                        description:
                            context.l10n.homeQuickActionsEmptyDescription,
                      )
                    else
                      _QuickActionsGrid(actions: quickActions),
                    const SizedBox(height: AppSpacing.xxl),
                    _SectionTitle(
                      title: context.l10n.homeModulesTitle,
                      subtitle: context.l10n.homeModulesSubtitle,
                    ),
                    const SizedBox(height: AppSpacing.md),
                    if (activeModules.isEmpty)
                      EmptyState(
                        compact: true,
                        icon: Icons.widgets_outlined,
                        title: context.l10n.homeModulesEmptyTitle,
                        description: context.l10n.homeModulesEmptyDescription,
                      )
                    else
                      _ModulesScroller(modules: activeModules),
                  ],
                ),
        ),
      ),
    );
  }
}

/// Squelette de l'accueil : reprend la forme du header et de la grille pour
/// que l'arrivée des données ne déplace rien.
class _HomeSkeleton extends StatelessWidget {
  const _HomeSkeleton();

  @override
  Widget build(BuildContext context) {
    return Semantics(
      label: context.l10n.homeLoadingLabel,
      liveRegion: true,
      child: ExcludeSemantics(
        child: ListView(
          padding: AppSpacing.page,
          children: [
            const ShimmerLoading(
              width: double.infinity,
              height: 132,
              borderRadius: AppRadius.xl,
            ),
            const SizedBox(height: AppSpacing.xl),
            const ShimmerLoading(
              width: 160,
              height: 18,
              borderRadius: AppRadius.sm,
            ),
            const SizedBox(height: AppSpacing.md),
            Row(
              children: const [
                Expanded(
                  child: ShimmerLoading(
                    width: double.infinity,
                    height: 120,
                    borderRadius: AppRadius.lg,
                  ),
                ),
                SizedBox(width: AppSpacing.md),
                Expanded(
                  child: ShimmerLoading(
                    width: double.infinity,
                    height: 120,
                    borderRadius: AppRadius.lg,
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.xxl),
            const ShimmerLoading(
              width: 140,
              height: 18,
              borderRadius: AppRadius.sm,
            ),
            const SizedBox(height: AppSpacing.md),
            const ShimmerLoading(
              width: double.infinity,
              height: 96,
              borderRadius: AppRadius.lg,
            ),
          ],
        ),
      ),
    );
  }
}

class _HeaderRow extends StatelessWidget {
  const _HeaderRow({
    required this.firstName,
    required this.stage,
    required this.branding,
  });

  final String firstName;
  final String stage;
  final TenantBranding? branding;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: _HeroHeader(
            firstName: firstName,
            stage: stage,
            branding: branding,
          ),
        ),
        const SizedBox(width: AppSpacing.md),
        Container(
          decoration: MobileSurface.cardDecoration(
            color: MobileSurface.chip,
            radius: AppRadius.tile,
          ),
          child: IconButton(
            onPressed: () => context.push('/settings'),
            icon: const Icon(Icons.tune, color: MobileSurface.secondary),
            tooltip: 'Parametres',
          ),
        ),
      ],
    );
  }
}

class _HeroHeader extends StatelessWidget {
  const _HeroHeader({
    required this.firstName,
    required this.stage,
    required this.branding,
  });

  final String firstName;
  final String stage;
  final TenantBranding? branding;

  @override
  Widget build(BuildContext context) {
    const text = MobileSurface.text;
    const muted = MobileSurface.muted;
    final dateLabel = DateFormat.EEEE(deviceIntlDateLocale)
        .add_d()
        .add_MMMM()
        .format(DateTime.now());

    return Container(
      padding: AppSpacing.card,
      decoration: BoxDecoration(
        color: MobileSurface.surface,
        borderRadius: BorderRadius.circular(AppRadius.xl),
        border: Border.all(color: MobileSurface.border, width: 0.7),
        boxShadow: [
          BoxShadow(
            color: AppColors.rh.withValues(alpha: 0.05),
            blurRadius: 20,
            offset: const Offset(0, 10),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: AppSpacing.sm,
            runSpacing: AppSpacing.sm,
            children: [
              TenantBrandMark(branding: branding, compact: true),
              LeopardoBadge.domain(
                'rh',
                'Experience employe',
                icon: Icons.smartphone,
              ),
              LeopardoBadge.forStatus(
                stage == 'new' ? 'pending' : 'active',
                stage == 'new' ? 'Nouveau parcours' : 'Flux complet',
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.lg),
          Text(
            firstName.isEmpty
                ? _greetingForHour(DateTime.now().hour)
                : '${_greetingForHour(DateTime.now().hour)}, $firstName',
            style: AppTypography.display.copyWith(color: text),
          ),
          const SizedBox(height: AppSpacing.sm),
          Row(
            children: [
              const Icon(
                Icons.calendar_today_outlined,
                size: 13,
                color: muted,
              ),
              const SizedBox(width: AppSpacing.xs),
              Expanded(
                child: Text(
                  dateLabel,
                  style: AppTypography.caption.copyWith(color: muted),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  static String _greetingForHour(int hour) {
    if (hour < 12) return 'Bonjour';
    if (hour < 18) return 'Bon apres-midi';
    return 'Bonsoir';
  }
}

class _SectionTitle extends StatelessWidget {
  const _SectionTitle({required this.title, required this.subtitle});

  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    const text = MobileSurface.text;
    const muted = MobileSurface.secondary;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(title, style: AppTypography.subtitle.copyWith(color: text)),
        const SizedBox(height: AppSpacing.xs),
        Text(subtitle, style: AppTypography.bodySmall.copyWith(color: muted)),
      ],
    );
  }
}

class _QuickActionsGrid extends StatelessWidget {
  const _QuickActionsGrid({required this.actions});

  final List<MobileQuickAction> actions;

  @override
  Widget build(BuildContext context) {
    if (actions.isEmpty) {
      return const SizedBox.shrink();
    }

    return LayoutBuilder(
      builder: (context, constraints) {
        final columns = constraints.maxWidth > 540 ? 3 : 2;
        final spacing = AppSpacing.md;
        final tileWidth =
            (constraints.maxWidth - spacing * (columns - 1)) / columns;
        // Le ratio est calculé pour laisser la place à un titre sur deux
        // lignes et à un sous-titre, en tenant compte de l'agrandissement du
        // texte système : un ratio figé tronquait le contenu.
        final textScale = MediaQuery.textScalerOf(context).scale(1);
        // 168 dp : icone + titre sur deux lignes + sous-titre tiennent sans
        // troncature. L'ancien 132 dp forcait le contenu a deborder.
        final tileHeight = 168 + (textScale - 1).clamp(0, 1) * 56;

        return GridView.count(
          crossAxisCount: columns,
          mainAxisSpacing: spacing,
          crossAxisSpacing: spacing,
          childAspectRatio: tileWidth / tileHeight,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          children: actions
              .map((action) => _QuickActionCard(action: action))
              .toList(),
        );
      },
    );
  }
}

class _QuickActionCard extends StatelessWidget {
  const _QuickActionCard({required this.action});

  final MobileQuickAction action;

  @override
  Widget build(BuildContext context) {
    final color = AppColors.forDomain(action.domain);

    return GlassTile(
      title: action.title,
      subtitle: action.description,
      icon: MobileExperienceIcons.forAction(action.key, action.icon),
      iconColor: color,
      onTap: () => context.push(action.route),
    );
  }
}

class _ModulesScroller extends StatelessWidget {
  const _ModulesScroller({required this.modules});

  final List<MobileModule> modules;

  @override
  Widget build(BuildContext context) {
    if (modules.isEmpty) {
      return const SizedBox.shrink();
    }

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          for (final module in modules) ...[
            _ModuleCard(module: module),
            const SizedBox(width: AppSpacing.md),
          ],
        ],
      ),
    );
  }
}

class _ModuleCard extends StatelessWidget {
  const _ModuleCard({required this.module});

  final MobileModule module;

  @override
  Widget build(BuildContext context) {
    final color = AppColors.forDomain(module.domain);

    return SizedBox(
      width: 180,
      child: GlassTile(
        title: module.title,
        subtitle: module.description,
        icon: MobileExperienceIcons.forModule(module.key),
        iconColor: color,
        onTap: module.isActive ? () => context.push(module.route!) : null,
      ),
    );
  }
}

/// T117 (QA omnichannel 2026-08-15) — entrée vers l'écran /onboarding,
/// affichée quand le stage mobile est « new » (checklist non complétée).
class _OnboardingEntryCard extends StatelessWidget {
  const _OnboardingEntryCard({required this.primary});

  final Color primary;

  @override
  Widget build(BuildContext context) {
    return GlassCard(
      radius: AppRadius.lg,
      color: primary.withValues(alpha: 0.10),
      borderColor: primary.withValues(alpha: 0.30),
      onTap: () => context.push('/onboarding'),
      child: Row(
        children: [
          Icon(Icons.rocket_launch, color: primary),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  context.l10n.homeCompleteOnboarding,
                  style: AppTypography.body.copyWith(
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: AppSpacing.xxs),
                Text(
                  context.l10n.homeOnboardingHint,
                  style: AppTypography.caption,
                ),
              ],
            ),
          ),
          Icon(Icons.chevron_right, color: primary),
        ],
      ),
    );
  }
}
