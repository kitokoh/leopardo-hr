import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_hr/core/providers/core_providers.dart';
import 'package:leopardo_hr/features/organigramme/data/organigramme_repository.dart';
import 'package:leopardo_core/l10n/l10n.dart';

final orgChartProvider = FutureProvider<List<OrgNode>>((ref) async {
  final apiClient = ref.watch(apiClientProvider);
  final repo = OrganigrammeRepository(apiClient);
  return repo.getOrgChart();
});

class OrganigrammeScreen extends ConsumerWidget {
  const OrganigrammeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final orgChartAsync = ref.watch(orgChartProvider);

    // #10454 — thème clair/sombre et marque tenant respectés : les couleurs
    // passent par les accesseurs sensibles au thème, pas par la palette
    // sombre codée en dur.
    return Scaffold(
      // #10454 : palette sensible au theme (le fond `bgDark` en dur ignorait
      // `ThemeMode.system` et le theme tenant applique par `app.dart`).
      backgroundColor: AppColors.backgroundFor(context),
      appBar: AppBar(
        backgroundColor: AppColors.backgroundFor(context),
        elevation: 0,
        title: Text(
          context.l10n.organigrammeTitle,
          style: AppTypography.subtitle.copyWith(
            color: AppColors.textPrimaryFor(context),
          ),
        ),
        leading: IconButton(
          icon: Icon(
            Icons.arrow_back,
            color: AppColors.textPrimaryFor(context),
          ),
          tooltip: context.l10n.organigrammeBackTooltip,
          onPressed: () => context.pop(),
        ),
      ),
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(orgChartProvider),
        child: orgChartAsync.when(
          data: (nodes) {
            if (nodes.isEmpty) {
              return ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  const SizedBox(height: 80),
                  EmptyState(
                    icon: Icons.account_tree,
                    title: context.l10n.organigrammeEmptyTitle,
                    description: context.l10n.orgChartEmpty,
                  ),
                ],
              );
            }
            return SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              scrollDirection: Axis.vertical,
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: nodes
                      .map((node) => _OrgTreeWidget(node: node, depth: 0))
                      .toList(),
                ),
              ),
            );
          },
          loading: () => Center(
            child: CircularProgressIndicator(
              semanticsLabel: context.l10n.organigrammeLoading,
            ),
          ),
          // #audit-mobile : etat d'erreur brut (`e.toString()`) remplace par
          // un etat vide traduit avec une action de reprise.
          error: (e, _) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              const SizedBox(height: 80),
              EmptyState(
                icon: Icons.cloud_off_outlined,
                title: context.l10n.errorUnexpected,
                action: FilledButton.icon(
                  onPressed: () => ref.invalidate(orgChartProvider),
                  icon: const Icon(Icons.refresh),
                  label: Text(context.l10n.retry),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _OrgTreeWidget extends StatefulWidget {
  final OrgNode node;
  final int depth;

  const _OrgTreeWidget({required this.node, required this.depth});

  @override
  State<_OrgTreeWidget> createState() => _OrgTreeWidgetState();
}

class _OrgTreeWidgetState extends State<_OrgTreeWidget> {
  bool _expanded = true;

  @override
  Widget build(BuildContext context) {
    final node = widget.node;
    final hasChildren = node.children.isNotEmpty;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: EdgeInsets.only(left: widget.depth * 32.0),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (widget.depth > 0)
                Container(
                  width: 24,
                  height: 2,
                  color: AppColors.borderFor(context).withValues(alpha: 0.6),
                  margin: const EdgeInsets.only(right: 4),
                ),
              GestureDetector(
                onTap: hasChildren
                    ? () => setState(() => _expanded = !_expanded)
                    : null,
                child: Container(
                  constraints: const BoxConstraints(
                    minWidth: 180,
                    maxWidth: 280,
                  ),
                  margin: const EdgeInsets.symmetric(vertical: 4),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: widget.depth == 0
                        ? AppColors.rh.withValues(alpha: 0.15)
                        : AppColors.surfaceFor(context),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: widget.depth == 0
                          ? AppColors.rh.withValues(alpha: 0.4)
                          : AppColors.borderFor(context),
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      CircleAvatar(
                        radius: 20,
                        backgroundColor: AppColors.rh.withValues(alpha: 0.2),
                        backgroundImage: node.photoUrl != null
                            ? NetworkImage(node.photoUrl!)
                            : null,
                        child: node.photoUrl == null
                            ? Text(
                                _initials(node.name),
                                style: AppTypography.bodySmall.copyWith(
                                  color: AppColors.rh,
                                  fontWeight: FontWeight.bold,
                                ),
                              )
                            : null,
                      ),
                      const SizedBox(width: 10),
                      Flexible(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              node.name,
                              style: AppTypography.subtitle.copyWith(
                                color: AppColors.textPrimaryFor(context),
                                fontSize: AppTypography.sizeBodyCompact,
                              ),
                              overflow: TextOverflow.ellipsis,
                            ),
                            if (node.position != null)
                              Text(
                                node.position!,
                                style: AppTypography.bodySmall.copyWith(
                                  color: AppColors.textSecondaryFor(context),
                                  fontSize: AppTypography.sizeCaption,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            if (node.department != null)
                              Text(
                                node.department!,
                                style: AppTypography.bodySmall.copyWith(
                                  color: AppColors.info,
                                  fontSize: AppTypography.sizeTiny,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                          ],
                        ),
                      ),
                      if (hasChildren) ...[
                        const SizedBox(width: 4),
                        Icon(
                          _expanded ? Icons.expand_less : Icons.expand_more,
                          color: AppColors.textSecondaryFor(context),
                          size: 18,
                          semanticLabel: _expanded
                              ? context.l10n.orgChartCollapse
                              : context.l10n.orgChartExpand,
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
        if (hasChildren && _expanded)
          ...node.children.map(
            (child) => _OrgTreeWidget(node: child, depth: widget.depth + 1),
          ),
      ],
    );
  }

  String _initials(String name) {
    // #10453 : `name.trim()` etait calcule puis JETE — le repli testait
    // `name.isNotEmpty` sur la chaine NON rognee. Un nom fait uniquement
    // d'espaces (`' '`, `'   '`) passait donc le test et `name[0]` renvoyait
    // l'espace lui-meme : l'avatar affichait un caractere invisible au lieu
    // du repli `'?'`. On ne travaille plus que sur la valeur rognee.
    final trimmed = name.trim();
    if (trimmed.isEmpty) return '?';
    // `split(' ')` peut produire des segments vides sur une suite d'espaces
    // (« A  B ») : on filtre pour ne garder que les mots reels.
    final parts = trimmed.split(' ').where((p) => p.isNotEmpty).toList();
    if (parts.length >= 2) {
      return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
    }
    return trimmed[0].toUpperCase();
  }
}
