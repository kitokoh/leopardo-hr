import 'package:material_ui/material_ui.dart';

/// APV Design v3 — Typographie Leopardo.
///
/// ## Contrat de police (ADR-0038, issues #10082 / #10084)
///
/// **Un seul point de déclaration pour tout le mobile : ce package.**
/// `leopardo_core/pubspec.yaml` déclare la famille `Inter` (variable + italique)
/// et c'est la SEULE déclaration du dépôt. Les 21 applications Flutter en
/// héritent par leur dépendance `leopardo_core` — aucune ne doit redéclarer
/// `fonts:` ni embarquer de `.ttf` (c'était 10,2 Mo de doublons, #10082).
///
/// ## Pourquoi le préfixe `packages/leopardo_core/`
///
/// Flutter enregistre une police déclarée dans un package sous le nom
/// `packages/<package>/<famille>`. Le nom nu `Inter` ne résout donc PAS depuis
/// une application dépendante : elle retombait silencieusement sur Roboto.
/// C'était le « contrat implicite » relevé par l'audit (#10084). Le préfixe
/// rend la résolution explicite et fonctionne aussi DANS ce package.
///
/// ## Règles
///  - Police : Inter, une seule famille pour tout le mobile.
///  - Échelle fermée : 12, 14, 16, 20, 28 (voir les constantes ci-dessous).
///  - 2 poids : regular (400) et semibold (600).
///  - Les valeurs sont exposées via [AppTypography.buildTextTheme] pour les
///    injecter dans le [ThemeData].
class AppTypography {
  AppTypography._();

  /// Famille réellement enregistrée par Flutter pour une police de package.
  static const String fontFamily = 'packages/leopardo_core/Inter';

  static const TextStyle display = TextStyle(
    fontFamily: fontFamily,
    fontSize: 28,
    fontWeight: FontWeight.w600,
    height: 1.2,
  );

  static const TextStyle title = TextStyle(
    fontFamily: fontFamily,
    fontSize: 20,
    fontWeight: FontWeight.w600,
    height: 1.3,
  );

  static const TextStyle subtitle = TextStyle(
    fontFamily: fontFamily,
    fontSize: 16,
    fontWeight: FontWeight.w600,
    height: 1.4,
  );

  static const TextStyle body = TextStyle(
    fontFamily: fontFamily,
    fontSize: 16,
    fontWeight: FontWeight.w400,
    height: 1.5,
  );

  static const TextStyle bodySmall = TextStyle(
    fontFamily: fontFamily,
    fontSize: 14,
    fontWeight: FontWeight.w400,
    height: 1.5,
  );

  static const TextStyle caption = TextStyle(
    fontFamily: fontFamily,
    fontSize: 12,
    fontWeight: FontWeight.w500,
    height: 1.4,
  );

  static TextTheme buildTextTheme(Color baseColor) {
    return TextTheme(
      displaySmall: display.copyWith(color: baseColor),
      headlineSmall: title.copyWith(color: baseColor),
      titleLarge: title.copyWith(color: baseColor),
      titleMedium: subtitle.copyWith(color: baseColor),
      bodyLarge: body.copyWith(color: baseColor),
      bodyMedium: bodySmall.copyWith(color: baseColor),
      bodySmall: caption.copyWith(color: baseColor),
      labelLarge: subtitle.copyWith(color: baseColor, fontSize: 15),
      labelMedium: bodySmall.copyWith(color: baseColor),
      labelSmall: caption.copyWith(color: baseColor),
    );
  }
}
