import 'dart:async';

import 'package:material_ui/material_ui.dart';

import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/l10n/l10n.dart';

typedef StartupInitializer = Future<void> Function();

class StartupGate extends StatefulWidget {
  const StartupGate({
    required this.initializer,
    required this.child,
    required this.appName,
    this.criticalInitializer,
    this.optionalInitializer,
    this.criticalTimeout = const Duration(seconds: 6),
    this.optionalTimeout = const Duration(seconds: 8),
    super.key,
  });

  final StartupInitializer initializer;
  final StartupInitializer? criticalInitializer;
  final StartupInitializer? optionalInitializer;
  final Widget child;
  final String appName;
  final Duration criticalTimeout;
  final Duration optionalTimeout;

  @override
  State<StartupGate> createState() => _StartupGateState();
}

class _StartupGateState extends State<StartupGate> {
  static const Duration _degradedAutoContinueDelay = Duration(
    milliseconds: 1200,
  );

  bool _showStartupGuard = true;

  /// #10458 : la raison du repli est portée par une valeur, jamais par un
  /// texte. Le libellé est résolu au rendu (`context.l10n`) : une chaîne
  /// française codée en dur ici s'affichait telle quelle à un utilisateur
  /// anglophone, arabophone ou turcophone.
  _StartupWarning? _startupWarning;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      unawaited(_runStartup());
    });
  }

  Future<void> _runStartup() async {
    final critical = widget.criticalInitializer ?? widget.initializer;
    _StartupWarning? warning;

    try {
      await critical().timeout(widget.criticalTimeout);
    } on TimeoutException catch (error, stackTrace) {
      debugPrint('${widget.appName} critical startup timed out: $error');
      debugPrintStack(stackTrace: stackTrace);
      warning = _StartupWarning.safeMode;
    } catch (error, stackTrace) {
      debugPrint('${widget.appName} critical startup failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      warning = _StartupWarning.partialInit;
    }

    if (mounted) {
      if (warning == null) {
        setState(() {
          _showStartupGuard = false;
          _startupWarning = null;
        });
      } else {
        setState(() {
          _startupWarning = warning;
        });
        unawaited(_autoContinueAfterWarning());
      }
    }

    if (widget.optionalInitializer != null) {
      unawaited(
        widget.optionalInitializer!()
            .timeout(widget.optionalTimeout)
            .catchError(
          (Object error, StackTrace stackTrace) {
            debugPrint(
              '${widget.appName} optional startup timed out or failed: $error',
            );
            debugPrintStack(stackTrace: stackTrace);
          },
        ),
      );
    }
  }

  Future<void> _autoContinueAfterWarning() async {
    await Future<void>.delayed(_degradedAutoContinueDelay);
    if (!mounted) return;
    setState(() {
      _showStartupGuard = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    return Stack(
      textDirection: TextDirection.ltr,
      children: [
        widget.child,
        if (_showStartupGuard)
          Positioned.fill(
            child: Directionality(
              textDirection: TextDirection.ltr,
              child: Material(
                color: AppColors.mobileDarkBg, // Stitch-bg
                child: Container(
                  decoration: const BoxDecoration(
                    gradient: LinearGradient(
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                      colors: [
                        AppColors.mobileDarkBg,
                        AppColors.mobileDarkSurfaceLow, // surface_container_low
                      ],
                    ),
                  ),
                  child: SafeArea(
                    child: Center(
                      child: Padding(
                        padding: const EdgeInsets.all(32),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            // Glowing Logo
                            Container(
                              width: 80,
                              height: 80,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: AppColors.success.withValues(alpha: 0.1),
                                border: Border.all(
                                  color: AppColors.success.withValues(
                                    alpha: 0.3,
                                  ),
                                  width: 1.5,
                                ),
                                boxShadow: [
                                  BoxShadow(
                                    color: AppColors.success.withValues(
                                      alpha: 0.3,
                                    ),
                                    blurRadius: 30,
                                    spreadRadius: 2,
                                  ),
                                ],
                              ),
                              alignment: Alignment.center,
                              child: const Text(
                                'L',
                                style: TextStyle(
                                  color: AppColors.mobileMint,
                                  fontSize: AppTypography.sizeHero,
                                  fontWeight: FontWeight.w900,
                                ),
                              ),
                            ),
                            const SizedBox(height: 32),
                            Text(
                              widget.appName,
                              textAlign: TextAlign.center,
                              style: const TextStyle(
                                color: AppColors.mobileLavender, // on-surface
                                fontSize: AppTypography.sizeTitleLarge,
                                fontWeight: FontWeight.w700,
                                letterSpacing: -0.5,
                              ),
                            ),
                            const SizedBox(height: 12),
                            if (_startupWarning == null) ...[
                              const SizedBox(
                                width: 24,
                                height: 24,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation<Color>(
                                    AppColors.rh,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 12),
                              Text(
                                context.l10n.startupOpeningWorkspace,
                                textAlign: TextAlign.center,
                                style: const TextStyle(
                                  color: AppColors
                                      .brandOnSurfaceVariant, // on-surface-variant
                                  fontSize: AppTypography.sizeBodySmall,
                                  height: 1.4,
                                ),
                              ),
                            ] else
                              Text(
                                switch (_startupWarning!) {
                                  _StartupWarning.safeMode =>
                                    context.l10n.startupSafeModeWarning,
                                  _StartupWarning.partialInit =>
                                    context.l10n.startupPartialInitWarning,
                                },
                                textAlign: TextAlign.center,
                                style: const TextStyle(
                                  color: AppColors
                                      .brandOnSurfaceVariant, // on-surface-variant
                                  fontSize: AppTypography.sizeBodySmall,
                                  height: 1.4,
                                ),
                              ),
                            if (_startupWarning != null) ...[
                              const SizedBox(height: 24),
                              OutlinedButton(
                                onPressed: () => setState(() {
                                  _showStartupGuard = false;
                                }),
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: AppColors.mobileLavender,
                                  side: BorderSide(
                                    color: AppColors.mobileLavender.withValues(
                                      alpha: 0.2,
                                    ),
                                  ),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 24,
                                    vertical: 12,
                                  ),
                                ),
                                child: Text(
                                  context.l10n.startupContinue,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}

/// #10458 : raison du repli du démarrage. Un texte résolu au rendu plutôt
/// qu'une chaîne stockée permet d'ajouter une langue sans toucher la logique.
enum _StartupWarning { safeMode, partialInit }
