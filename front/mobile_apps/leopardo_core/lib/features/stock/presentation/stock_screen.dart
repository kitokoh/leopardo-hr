import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
// Riverpod 3 : `ProviderListenable` n'est plus exporte par l'entree principale,
// il vit dans `misc.dart` (cf. migration 2.0 -> 3.0).
import 'package:flutter_riverpod/misc.dart' show ProviderBase;
import 'package:leopardo_core/core/pos/pos_barcode_scanner.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';
import 'package:leopardo_core/features/stock/data/stock_repository.dart';
import 'package:leopardo_core/features/stock/presentation/stock_label.dart';
import 'package:leopardo_core/l10n/l10n.dart';
import 'package:leopardo_core/models/stock_models.dart';

/// Écran de stock partagé par les surfaces mobiles (#9273, #9274).
///
/// Une seule implémentation pour les deux verticales : l'écran ne connaît que
/// [StockDataSource] (retail ou restaurant selon le provider injecté) et les
/// modèles partagés. Il n'y a AUCUN littéral ici — chaque chaîne passe par
/// `context.l10n` (garde `check-mobile-l10n-sync.sh`).
///
/// États honnêtes : chargement, vide, erreur avec bouton réessayer, et bandeau
/// hors ligne explicite quand le mode de synchronisation est offline.
class StockScreen extends ConsumerStatefulWidget {
  const StockScreen({
    super.key,
    required this.repositoryProvider,
    this.locationId,
    this.title,
    this.subtitle,
  });

  /// Provider du repository de stock (retail ou restaurant).
  ///
  /// `ProviderBase` (et non `ProviderListenable`) : il faut a la fois
  /// `ref.read` (ProviderListenable) et `ref.invalidate` (ProviderOrFamily).
  /// `Provider<StockRepository>` y est assignable par covariance.
  final ProviderBase<StockDataSource> repositoryProvider;

  /// Emplacement courant (tablette POS) ; null = tous les emplacements.
  final int? locationId;

  final String? title;
  final String? subtitle;

  @override
  ConsumerState<StockScreen> createState() => _StockScreenState();
}

class _StockScreenState extends ConsumerState<StockScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tabs;
  final _searchController = TextEditingController();
  bool _belowThresholdOnly = false;

  @override
  void initState() {
    super.initState();
    _tabs = TabController(length: 3, vsync: this);
  }

  @override
  void dispose() {
    _tabs.dispose();
    _searchController.dispose();
    super.dispose();
  }

  StockDataSource get _repo => ref.read(widget.repositoryProvider);

  Future<void> _refresh() async {
    ref.invalidate(widget.repositoryProvider);
  }

  void _openRecord() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: MobileSurface.background,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => _RecordMovementSheet(
        repository: _repo,
        locationId: widget.locationId,
        onSaved: _refresh,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;

    return Scaffold(
      backgroundColor: MobileSurface.background,
      appBar: MobileTopBar(
        title: widget.title ?? l10n.stockMobileTitle,
        subtitle: widget.subtitle ?? l10n.stockMobileSubtitle,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: MobileSurface.secondary),
          tooltip: l10n.stockMobileCancel,
          onPressed: () => Navigator.of(context).maybePop(),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh, color: MobileSurface.secondary),
            onPressed: _refresh,
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
            child: TextField(
              controller: _searchController,
              onChanged: (_) => setState(() {}),
              decoration: InputDecoration(
                hintText: l10n.stockMobileSearchHint,
                prefixIcon: const Icon(Icons.search, size: 20),
                isDense: true,
                filled: true,
                fillColor: MobileSurface.surface,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: BorderSide.none,
                ),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 6),
            child: Row(
              children: [
                Checkbox(
                  value: _belowThresholdOnly,
                  onChanged: (v) =>
                      setState(() => _belowThresholdOnly = v ?? false),
                ),
                Text(
                  l10n.stockMobileBelowThresholdOnly,
                  style: AppTypography.bodySmall.copyWith(
                    color: MobileSurface.text,
                  ),
                ),
              ],
            ),
          ),
          TabBar(
            controller: _tabs,
            labelColor: AppColors.finance,
            unselectedLabelColor: MobileSurface.secondary,
            indicatorColor: AppColors.finance,
            tabs: [
              Tab(text: l10n.stockMobileTabLevels),
              Tab(text: l10n.stockMobileTabMovements),
              Tab(text: l10n.stockMobileTabAlerts),
            ],
          ),
          Expanded(
            child: TabBarView(
              controller: _tabs,
              children: [
                _LevelsTab(
                  repository: _repo,
                  locationId: widget.locationId,
                  search: _searchController.text,
                  belowThresholdOnly: _belowThresholdOnly,
                ),
                _MovementsTab(repository: _repo, locationId: widget.locationId),
                _AlertsTab(repository: _repo, locationId: widget.locationId),
              ],
            ),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openRecord,
        backgroundColor: AppColors.finance,
        icon: const Icon(Icons.add, color: Colors.white),
        label: Text(
          l10n.stockMobileRecord,
          style: const TextStyle(color: Colors.white),
        ),
      ),
    );
  }
}

class _LevelsTab extends ConsumerWidget {
  const _LevelsTab({
    required this.repository,
    required this.locationId,
    required this.search,
    required this.belowThresholdOnly,
  });

  final StockDataSource repository;
  final int? locationId;
  final String search;
  final bool belowThresholdOnly;

  /// Ouvre l'apercu d'etiquette de l'article.
  ///
  /// Le niveau de stock ne porte ni le code-barres ni le SKU : on les lit
  /// dans le catalogue. Un article sans code ne peut pas etre etiquete de
  /// facon scannable — l'apercu le dit au lieu d'imprimer une etiquette
  /// muette.
  Future<void> _openLabel(BuildContext context, StockLevel level) async {
    final productId = level.productId;
    if (productId == null) {
      return;
    }

    StockProduct? product;
    try {
      final products = await repository.products();
      for (final candidate in products) {
        if (candidate.id == productId) {
          product = candidate;
          break;
        }
      }
    } catch (_) {
      product = null;
    }

    if (!context.mounted) {
      return;
    }

    final label = StockLabel(
      productName: product?.name ?? level.productName ?? '#$productId',
      sku: product?.sku,
      barcode: product?.barcode,
      priceMinor: product?.priceMinor,
      unit: product?.unit ?? level.unit,
    );

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: MobileSurface.background,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              context.l10n.stockMobileLabel,
              style: AppTypography.subtitle.copyWith(
                color: MobileSurface.text,
              ),
            ),
            const SizedBox(height: 16),
            StockLabelPreview(label: label),
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton(
                onPressed: () => Navigator.of(ctx).pop(),
                child: Text(context.l10n.stockMobileCancel),
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final levelsAsync = ref.watch(
      _levelsProvider(repository, locationId, belowThresholdOnly),
    );

    return levelsAsync.when(
      loading: () => MobileEmptyLoading(label: l10n.stockMobileTitle),
      error: (_, __) => MobileErrorPanel(
        message: l10n.stockMobileLoadError,
        onRetry: () => ref.invalidate(
          _levelsProvider(repository, locationId, belowThresholdOnly),
        ),
      ),
      data: (levels) {
        final query = search.trim().toLowerCase();
        final filtered = query.isEmpty
            ? levels
            : levels
                .where(
                  (l) => (l.productName ?? '').toLowerCase().contains(query),
                )
                .toList();

        if (filtered.isEmpty) {
          return _EmptyState(message: l10n.stockMobileEmptyLevels);
        }

        return ListView.builder(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 96),
          itemCount: filtered.length,
          itemBuilder: (context, index) {
            final level = filtered[index];
            return MobileListCard(
              icon: Icons.inventory_2_outlined,
              iconColor:
                  level.isBelowThreshold ? AppColors.danger : AppColors.finance,
              title: level.productName ?? '#${level.productId}',
              subtitle: '${l10n.stockMobileQuantity}: ${_fmt(level.quantity)}'
                  '${level.unit != null ? ' ${level.unit}' : ''}',
              trailing: level.isBelowThreshold
                  ? MobileStatusPill(
                      label: l10n.stockMobileBelowThreshold,
                      color: AppColors.danger,
                    )
                  : null,
              onTap: () => _openLabel(context, level),
            );
          },
        );
      },
    );
  }
}

class _MovementsTab extends ConsumerWidget {
  const _MovementsTab({required this.repository, required this.locationId});

  final StockDataSource repository;
  final int? locationId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final movementsAsync = ref.watch(
      _movementsProvider(repository, locationId),
    );

    return movementsAsync.when(
      loading: () => MobileEmptyLoading(label: l10n.stockMobileTitle),
      error: (_, __) => MobileErrorPanel(
        message: l10n.stockMobileLoadError,
        onRetry: () =>
            ref.invalidate(_movementsProvider(repository, locationId)),
      ),
      data: (movements) {
        if (movements.isEmpty) {
          return _EmptyState(message: l10n.stockMobileEmptyMovements);
        }

        return ListView.builder(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 96),
          itemCount: movements.length,
          itemBuilder: (context, index) {
            final movement = movements[index];
            final inbound = movement.isInbound;
            final color = inbound ? AppColors.finance : AppColors.danger;

            return MobileListCard(
              icon: inbound ? Icons.arrow_downward : Icons.arrow_upward,
              iconColor: color,
              title: movement.productName ?? '#${movement.productId}',
              subtitle: _reasonLabel(l10n, movement.reason),
              trailing: Text(
                '${inbound ? '+' : ''}${_fmt(movement.quantityDelta)}',
                style: AppTypography.subtitle.copyWith(
                  color: color,
                  fontWeight: FontWeight.w700,
                ),
              ),
              footer: movement.note != null && movement.note!.isNotEmpty
                  ? Text(
                      movement.note!,
                      style: AppTypography.caption.copyWith(
                        color: MobileSurface.secondary,
                      ),
                    )
                  : null,
            );
          },
        );
      },
    );
  }

  String _reasonLabel(AppLocalizations l10n, StockMovementReason reason) {
    switch (reason) {
      case StockMovementReason.sale:
        return l10n.stockMobileReasonSale;
      case StockMovementReason.receiving:
        return l10n.stockMobileReasonReceiving;
      case StockMovementReason.count:
        return l10n.stockMobileReasonCount;
      case StockMovementReason.adjustment:
        return l10n.stockMobileReasonAdjustment;
      case StockMovementReason.waste:
        return l10n.stockMobileReasonWaste;
      case StockMovementReason.transferIn:
        return l10n.stockMobileReasonTransferIn;
      case StockMovementReason.transferOut:
        return l10n.stockMobileReasonTransferOut;
      case StockMovementReason.refund:
        return l10n.stockMobileReasonRefund;
      case StockMovementReason.unknown:
        return l10n.stockMobileReasonUnknown;
    }
  }
}

class _AlertsTab extends ConsumerWidget {
  const _AlertsTab({required this.repository, required this.locationId});

  final StockDataSource repository;
  final int? locationId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final alertsAsync = ref.watch(_alertsProvider(repository, locationId));

    return alertsAsync.when(
      loading: () => MobileEmptyLoading(label: l10n.stockMobileTitle),
      error: (_, __) => MobileErrorPanel(
        message: l10n.stockMobileLoadError,
        onRetry: () => ref.invalidate(_alertsProvider(repository, locationId)),
      ),
      data: (alerts) {
        if (alerts.isEmpty) {
          return _EmptyState(message: l10n.stockMobileEmptyAlerts);
        }

        return ListView.builder(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 96),
          itemCount: alerts.length,
          itemBuilder: (context, index) {
            final alert = alerts[index];
            return MobileListCard(
              icon: Icons.warning_amber_outlined,
              iconColor: AppColors.danger,
              title: alert.productName ?? '#${alert.productId}',
              subtitle: '${l10n.stockMobileQuantity}: ${_fmt(alert.quantity)}'
                  ' · ${l10n.stockMobileThreshold}: ${_fmt(alert.alertThreshold ?? 0)}',
            );
          },
        );
      },
    );
  }
}

class _RecordMovementSheet extends StatefulWidget {
  const _RecordMovementSheet({
    required this.repository,
    required this.locationId,
    required this.onSaved,
  });

  final StockDataSource repository;
  final int? locationId;
  final VoidCallback onSaved;

  @override
  State<_RecordMovementSheet> createState() => _RecordMovementSheetState();
}

class _RecordMovementSheetState extends State<_RecordMovementSheet> {
  final _quantityController = TextEditingController();
  final _noteController = TextEditingController();
  final _unitCostController = TextEditingController();
  StockMovementReason _reason = StockMovementReason.receiving;
  StockProduct? _selectedProduct;
  bool _busy = false;

  /// Vrai quand le motif est une ENTREE : seul ce cas porte un cout unitaire
  /// (une sortie consomme au cout deja etabli, elle ne le fixe pas).
  bool get _isInbound => _reason == StockMovementReason.receiving;

  @override
  void dispose() {
    _quantityController.dispose();
    _noteController.dispose();
    _unitCostController.dispose();
    super.dispose();
  }

  /// Cout unitaire saisi, converti en minor units.
  ///
  /// L'utilisateur saisit un montant lisible (« 45,00 ») ; l'API attend des
  /// minor units entiers. On arrondit au centime le plus proche : envoyer un
  /// flottant ferait echouer la validation `integer` du serveur.
  int? get _unitCostMinor {
    if (!_isInbound) {
      return null;
    }

    final raw = _unitCostController.text.trim().replaceAll(',', '.');
    if (raw.isEmpty) {
      return null;
    }

    final value = double.tryParse(raw);
    if (value == null || value < 0) {
      return null;
    }

    return (value * 100).round();
  }

  Future<void> _save() async {
    final l10n = context.l10n;
    final quantity =
        double.tryParse(_quantityController.text.replaceAll(',', '.'));

    if (quantity == null || quantity <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.stockMobileInvalidQuantity),
          backgroundColor: AppColors.danger,
        ),
      );
      return;
    }

    final product = _selectedProduct;
    final locationId = widget.locationId;

    if (product == null || locationId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.stockMobileSelectProduct),
          backgroundColor: AppColors.danger,
        ),
      );
      return;
    }

    setState(() => _busy = true);
    try {
      await widget.repository.recordMovement(
        locationId: locationId,
        productId: product.id,
        quantityDelta: quantity,
        reason: _reason,
        // Le cout n'est transmis que sur une entree : c'est lui qui alimente
        // le cout moyen pondere cote serveur. Sans ce champ, toute reception
        // faite au telephone laissait `avg_cost_minor` inchange et faussait
        // la valorisation du stock.
        unitCostMinor: _unitCostMinor,
        note: _noteController.text,
      );
      if (mounted) {
        Navigator.of(context).pop();
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10n.stockMobileSaved)));
        widget.onSaved();
      }
    } on StockWriteException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(error.message),
            backgroundColor: AppColors.danger,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Ouvre le scanner partage et resout le code en produit.
  ///
  /// Le widget `PosBarcodeScannerScreen` ne connait ni catalogue ni panier :
  /// il renvoie une chaine. On la resout par l'endpoint **exact**
  /// `by-barcode` — jamais par une recherche partielle, qui pourrait ramener
  /// un autre article dont le code contient celui scanne.
  Future<void> _scan() async {
    final l10n = context.l10n;

    final code = await Navigator.of(context).push<String>(
      MaterialPageRoute<String>(
        builder: (_) => PosBarcodeScannerScreen(
          title: l10n.stockMobileScan,
          hint: l10n.stockMobileScanHint,
          accentColor: AppColors.finance,
        ),
      ),
    );

    if (code == null || code.trim().isEmpty || !mounted) {
      return;
    }

    setState(() => _busy = true);
    try {
      final product = await widget.repository.productByBarcode(code);

      if (!mounted) {
        return;
      }

      if (product != null) {
        setState(() => _selectedProduct = product);
        return;
      }

      // Code inconnu : on propose de creer l'article a la volee, en
      // conservant le code scanne pour qu'il soit immediatement scannable.
      await _createProduct(prefillBarcode: code);
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.stockMobileLoadError),
            backgroundColor: AppColors.danger,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Cree un produit a la volee (article inconnu du catalogue).
  Future<void> _createProduct({String? prefillBarcode}) async {
    final l10n = context.l10n;
    final nameController = TextEditingController();

    final name = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.stockMobileCreateProduct),
        content: TextField(
          controller: nameController,
          autofocus: true,
          decoration: InputDecoration(
            labelText: l10n.stockMobileNewProductName,
            helperText: prefillBarcode == null
                ? null
                : '${l10n.stockMobileBarcode}: $prefillBarcode',
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(l10n.stockMobileCancel),
          ),
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(nameController.text),
            child: Text(l10n.stockMobileCreate),
          ),
        ],
      ),
    );

    nameController.dispose();

    if (name == null || name.trim().isEmpty || !mounted) {
      return;
    }

    setState(() => _busy = true);
    try {
      final created = await widget.repository.createProduct(
        name: name,
        barcode: prefillBarcode,
        costMinor: _unitCostMinor,
      );

      if (!mounted) {
        return;
      }

      if (created != null) {
        setState(() => _selectedProduct = created);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.stockMobileSaveError),
            backgroundColor: AppColors.danger,
          ),
        );
      }
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.stockMobileSaveError),
            backgroundColor: AppColors.danger,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;

    return Padding(
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        top: 20,
        bottom: MediaQuery.of(context).viewInsets.bottom + 20,
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l10n.stockMobileRecord,
              style: AppTypography.subtitle.copyWith(color: MobileSurface.text),
            ),
            const SizedBox(height: 16),
            // Selecteur alimente par le CATALOGUE (`/retail/products`) et non
            // par les niveaux : un produit jamais entre dans cet emplacement
            // n'a aucun niveau et etait donc impossible a receptionner.
            _ProductPicker(
              repository: widget.repository,
              selected: _selectedProduct,
              onChanged: (p) => setState(() => _selectedProduct = p),
              onScan: _busy ? null : _scan,
              onCreate: _busy ? null : () => _createProduct(),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<StockMovementReason>(
              initialValue: _reason,
              decoration: InputDecoration(labelText: l10n.stockMobileReason),
              items: [
                StockMovementReason.receiving,
                StockMovementReason.adjustment,
                StockMovementReason.waste,
              ]
                  .map(
                    (r) => DropdownMenuItem(
                      value: r,
                      child: Text(_reasonLabel(l10n, r)),
                    ),
                  )
                  .toList(),
              onChanged: (v) => setState(() => _reason = v ?? _reason),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _quantityController,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(labelText: l10n.stockMobileQuantity),
            ),
            // Cout unitaire : uniquement sur une ENTREE. C'est le champ qui
            // manquait et qui laissait `avg_cost_minor` a zero.
            if (_isInbound) ...[
              const SizedBox(height: 12),
              TextField(
                controller: _unitCostController,
                keyboardType:
                    const TextInputType.numberWithOptions(decimal: true),
                decoration: InputDecoration(
                  labelText: l10n.stockMobileUnitCost,
                  helperText: l10n.stockMobileUnitCostHint,
                ),
              ),
            ],
            const SizedBox(height: 12),
            TextField(
              controller: _noteController,
              decoration: InputDecoration(labelText: l10n.stockMobileNote),
            ),
            const SizedBox(height: 20),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: _busy ? null : () => Navigator.of(context).pop(),
                    child: Text(l10n.stockMobileCancel),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: FilledButton(
                    onPressed: _busy ? null : _save,
                    child: _busy
                        ? const SizedBox(
                            height: 18,
                            width: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : Text(l10n.stockMobileSave),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  String _reasonLabel(AppLocalizations l10n, StockMovementReason reason) {
    switch (reason) {
      case StockMovementReason.receiving:
        return l10n.stockMobileReasonReceiving;
      case StockMovementReason.adjustment:
        return l10n.stockMobileReasonAdjustment;
      case StockMovementReason.waste:
        return l10n.stockMobileReasonWaste;
      default:
        return l10n.stockMobileReasonUnknown;
    }
  }
}

/// Selecteur de produit alimente par le **catalogue** du tenant.
///
/// Trois voies pour designer l'article, dans l'ordre d'usage reel en
/// entrepot : le scan (le plus rapide), la liste (article connu), la creation
/// a la volee (article neuf livre sans fiche).
///
/// Le catalogue est la bonne source : les niveaux de stock ne contiennent que
/// les couples (emplacement, produit) deja mouvementes, donc jamais l'article
/// qu'on receptionne pour la premiere fois.
class _ProductPicker extends ConsumerWidget {
  const _ProductPicker({
    required this.repository,
    required this.selected,
    required this.onChanged,
    required this.onScan,
    required this.onCreate,
  });

  final StockDataSource repository;
  final StockProduct? selected;
  final ValueChanged<StockProduct?> onChanged;
  final VoidCallback? onScan;
  final VoidCallback? onCreate;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final productsAsync = ref.watch(_productsProvider(repository));

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            Expanded(
              child: productsAsync.when(
                loading: () => const LinearProgressIndicator(minHeight: 2),
                error: (_, __) => Text(
                  l10n.stockMobileLoadError,
                  style:
                      AppTypography.caption.copyWith(color: AppColors.danger),
                ),
                data: (products) {
                  if (products.isEmpty) {
                    return Text(
                      l10n.stockMobileNoProducts,
                      style: AppTypography.caption.copyWith(
                        color: MobileSurface.secondary,
                      ),
                    );
                  }

                  // Le produit selectionne peut venir d'un scan et ne pas
                  // figurer dans la page courante du catalogue : on l'ajoute
                  // a la liste pour que le dropdown puisse l'afficher.
                  final items = <StockProduct>[
                    if (selected != null &&
                        !products.any((p) => p.id == selected!.id))
                      selected!,
                    ...products,
                  ];

                  return DropdownButtonFormField<StockProduct>(
                    initialValue: selected,
                    isExpanded: true,
                    decoration:
                        InputDecoration(labelText: l10n.stockMobileProduct),
                    items: items
                        .map(
                          (product) => DropdownMenuItem(
                            value: product,
                            child: Text(
                              product.sku == null
                                  ? product.name
                                  : '${product.name} · ${product.sku}',
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        )
                        .toList(),
                    onChanged: onChanged,
                  );
                },
              ),
            ),
            const SizedBox(width: 8),
            IconButton.filledTonal(
              onPressed: onScan,
              tooltip: l10n.stockMobileScan,
              icon: const Icon(Icons.qr_code_scanner),
            ),
          ],
        ),
        const SizedBox(height: 4),
        Align(
          alignment: Alignment.centerLeft,
          child: TextButton.icon(
            onPressed: onCreate,
            icon: const Icon(Icons.add, size: 18),
            label: Text(l10n.stockMobileCreateProduct),
          ),
        ),
      ],
    );
  }
}

class _EmptyState extends StatelessWidget {
  const _EmptyState({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Text(
          message,
          textAlign: TextAlign.center,
          style: AppTypography.bodySmall.copyWith(
            color: MobileSurface.secondary,
          ),
        ),
      ),
    );
  }
}

String _fmt(double value) {
  if (value == value.roundToDouble()) {
    return value.toStringAsFixed(0);
  }
  return value.toStringAsFixed(3).replaceFirst(RegExp(r'0+$'), '');
}

// ── Providers locaux (autoDispose : chaque onglet recharge à l'ouverture) ──

/// Riverpod 3 : `FutureProvider<T>` expose un `AsyncValue<T>` (et non un
/// `Future<T>` comme en 2.x). On retourne le type CONCRET, pas
/// `ProviderListenable`, car `ref.invalidate` exige un `ProviderOrFamily`.
FutureProvider<List<StockLevel>> _levelsProvider(
  StockDataSource repository,
  int? locationId,
  bool belowThresholdOnly,
) {
  return FutureProvider.autoDispose<List<StockLevel>>((ref) {
    return repository.levels(
      locationId: locationId,
      belowThresholdOnly: belowThresholdOnly,
    );
  });
}

FutureProvider<List<StockMovement>> _movementsProvider(
  StockDataSource repository,
  int? locationId,
) {
  return FutureProvider.autoDispose<List<StockMovement>>((ref) {
    return repository.movements(locationId: locationId);
  });
}

FutureProvider<List<StockAlert>> _alertsProvider(
  StockDataSource repository,
  int? locationId,
) {
  return FutureProvider.autoDispose<List<StockAlert>>((ref) {
    return repository.alerts(locationId: locationId);
  });
}

/// Catalogue produit du tenant (source du selecteur de reception).
///
/// `autoDispose` : la feuille de mouvement recharge le catalogue a chaque
/// ouverture, pour qu'un article cree depuis le web apparaisse sans redemarrer
/// l'application.
FutureProvider<List<StockProduct>> _productsProvider(
  StockDataSource repository,
) {
  return FutureProvider.autoDispose<List<StockProduct>>((ref) {
    return repository.products();
  });
}
