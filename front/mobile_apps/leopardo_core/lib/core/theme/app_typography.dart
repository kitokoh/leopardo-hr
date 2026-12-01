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

  // ---------------------------------------------------------------------------
  // Échelle nommée (#10101 — résorption de la dette `fontSize:` littérale)
  // ---------------------------------------------------------------------------
  //
  // Les 6 rôles ci-dessus (display/title/subtitle/body/bodySmall/caption) sont
  // l'API de COMPOSITION : ils portent taille + graisse + interligne.
  //
  // Les constantes ci-dessous sont l'API de TAILLE : elles servent aux endroits
  // qui ont besoin d'une taille seule, dans un `TextStyle` qui porte déjà sa
  // graisse et sa couleur. C'est le cas de la très grande majorité des 340
  // littéraux relevés par l'audit — les remplacer par un rôle complet aurait
  // changé la graisse et donc le rendu.
  //
  // Toutes sont `const` : elles restent utilisables dans un `const TextStyle`.
  //
  // L'échelle est FERMÉE. Une taille qui n'y figure pas doit être ajoutée ici
  // avec sa justification, jamais écrite en littéral dans un écran.

  /// 9 — pastilles de conformité (payroll_compliance_pill), contenu contraint.
  static const double sizeMicro = 9;

  /// 10 — libellés de badges et de navigation compacte.
  static const double sizeTiny = 10;

  /// 11 — métadonnées secondaires, légendes denses.
  static const double sizeCaption = 11;

  /// 11.5 — pastille de statut à contenu contraint (demi-pixel historique).
  static const double sizeCaptionHalf = 11.5;

  /// 12 — caption (aligné sur [caption]).
  static const double sizeCaptionLarge = 12;

  /// 13 — corps compact (listes denses, POS).
  static const double sizeBodyCompact = 13;

  /// 14 — bodySmall (aligné sur [bodySmall]).
  static const double sizeBodySmall = 14;

  /// 15 — corps intermédiaire (aligné sur `labelLarge` du TextTheme).
  static const double sizeBodyMedium = 15;

  /// 16 — body (aligné sur [body]).
  static const double sizeBody = 16;

  /// 17 — corps accentué (POS, totaux).
  static const double sizeBodyLarge = 17;

  /// 18 — sous-titre de section.
  static const double sizeSubtitle = 18;

  /// 19 — titre de carte.
  static const double sizeTitleSmall = 19;

  /// 20 — title (aligné sur [title]).
  static const double sizeTitle = 20;

  /// 21 — titre accentué.
  static const double sizeTitleMedium = 21;

  /// 22 — titre de section.
  static const double sizeTitleLarge = 22;

  /// 24 — en-tête d'écran.
  static const double sizeHeadline = 24;

  /// 26 — titre d'accueil / de connexion.
  static const double sizeHeadlineLarge = 26;

  /// 28 — display (aligné sur [display]).
  static const double sizeDisplay = 28;

  /// 30 — chiffre de pavé numérique, titre de paiement.
  static const double sizeDisplayLarge = 30;

  /// 34 — chiffre de synthèse mensuelle.
  static const double sizeMetric = 34;

  /// 40 — icône-chiffre de l'écran de démarrage.
  static const double sizeHero = 40;

  /// 50 — chronomètre de pointage (plein écran, lu à distance).
  static const double sizeTimer = 50;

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
