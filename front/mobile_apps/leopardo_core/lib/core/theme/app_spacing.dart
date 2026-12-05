/// APV Design v3 — Échelle d'espacement, de rayon et de cible tactile.
///
/// ## Le défaut que ce fichier ferme (#10211)
///
/// La typographie a une échelle nommée ([AppTypography.size*]) et la couleur
/// une source de vérité ([AppColors]) ; l'espacement, lui, n'existait qu'en
/// littéraux dispersés : `EdgeInsets.all(16)` ici, `EdgeInsets.all(14)` là,
/// `radius: 18` dans un widget et `radius: 20` dans son voisin. Deux écrans
/// qui décrivent la même densité finissaient donc par ne plus se ressembler,
/// sans qu'aucune décision ne l'ait voulu.
///
/// ## Doctrine
///
/// - **Un pas de 4.** Toute valeur d'espacement est un multiple de 4. Les
///   demi-pas (`xxs` = 2) existent pour les écarts intra-ligne (icône ↔ texte)
///   et ne servent jamais de padding de conteneur.
/// - **Un nom, pas un nombre.** Un écran écrit `AppSpacing.lg`, jamais `16`.
///   Le jour où la densité générale change, elle change ici et partout.
/// - **Les rayons suivent la même règle** ([AppRadius]) : `lg` (16) est le
///   rayon de carte par défaut du mobile sombre, `pill` (999) celui de toute
///   pastille.
/// - **La cible tactile est un plancher, pas une préférence.** 48 dp vient des
///   recommandations Material et d'Apple (44 pt) arrondies vers le haut ;
///   [AppTouchTarget.min] est le minimum qu'un widget interactif doit
///   garantir, et les tests du design system l'assertent.
///
/// Ce fichier ne dépend que du framework : il est importable depuis n'importe
/// quel widget sans tirer le thème complet.
library;

import 'package:material_ui/material_ui.dart';

/// Échelle d'espacement 4 pt du design system mobile.
///
/// Les valeurs sont des `double` demi-ouverts : elles s'utilisent indifféremment
/// dans un `EdgeInsets`, un `SizedBox`, un `gap` de `Column` ou un `padding`.
class AppSpacing {
  AppSpacing._();

  /// 2 — écart intra-ligne (icône ↔ libellé, puce ↔ texte).
  static const double xxs = 2;

  /// 4 — écart minimal entre deux éléments d'un même bloc.
  static const double xs = 4;

  /// 8 — écart entre un titre et son sous-titre.
  static const double sm = 8;

  /// 12 — écart entre deux cartes d'une grille, gouttière compacte.
  static const double md = 12;

  /// 16 — padding de carte standard (défaut de [MobilePanel]).
  static const double lg = 16;

  /// 20 — padding de page horizontal sur mobile.
  static const double xl = 20;

  /// 24 — séparation entre deux sections.
  static const double xxl = 24;

  /// 32 — respiration de fin de page / bloc vide.
  static const double xxxl = 32;

  // ─── EdgeInsets nommés ──────────────────────────────────────────────────
  //
  // Les compositions récurrentes du mobile : une page, une carte, une ligne
  // de liste. Les écrans qui ont besoin d'une variante l'expriment avec les
  // constantes ci-dessus plutôt qu'en recopiant un `EdgeInsets` littéral.

  /// Padding de page : 20 horizontal, 16 haut, 28 bas (le bas laisse la place
  /// à la barre de navigation et à l'inset geste).
  static const page = _page;

  /// Padding interne d'une carte / d'un panneau : 16 de tous les côtés.
  static const card = _card;

  /// Padding d'une ligne de liste compacte : 14 horizontal, 12 vertical.
  static const listItem = _listItem;

  /// Padding d'un bloc vide / d'erreur : 24 de tous les côtés.
  static const stateBlock = _stateBlock;
}

const _page = EdgeInsets.fromLTRB(
  AppSpacing.xl,
  AppSpacing.lg,
  AppSpacing.xl,
  28,
);
const _card = EdgeInsets.all(AppSpacing.lg);
const _listItem = EdgeInsets.symmetric(
  horizontal: 14,
  vertical: AppSpacing.md,
);
const _stateBlock = EdgeInsets.all(AppSpacing.xxl);

/// Rayons du design system mobile.
///
/// Les valeurs correspondent aux rayons historiques, pour que la migration
/// depuis les littéraux ne change AUCUN pixel : `lg` = 16 est le rayon de
/// carte du thème sombre, `xl` = 20 celui du header d'accueil.
class AppRadius {
  AppRadius._();

  /// 8 — petits éléments (badge rectangulaire, puce de saisie).
  static const double sm = 8;

  /// 12 — boutons et champs (aligné sur `_buildTheme`).
  static const double md = 12;

  /// 14 — tuile interne / pastille d'icône.
  static const double tile = 14;

  /// 16 — carte et panneau (défaut de [MobilePanel] et `GlassTile`).
  static const double lg = 16;

  /// 20 — en-tête de page / grande carte.
  static const double xl = 20;

  /// 28 — feuille modale (`bottomSheetTheme`).
  static const double sheet = 28;

  /// 999 — pastille et bouton complètement arrondis.
  static const double pill = 999;
}

/// Planchers d'ergonomie tactile.
///
/// [AppTouchTarget.min] est le côté minimal d'une zone cliquable. Un widget
/// du design system ne doit jamais descendre en dessous : quand sa
/// représentation visuelle est plus petite (une pastille de statut, une icône
/// de 22 dp), il garde une zone de frappe invisible de 48 dp autour.
class AppTouchTarget {
  AppTouchTarget._();

  /// 48 dp — minimum Material pour une cible tactile.
  static const double min = 48;

  /// 56 dp — hauteur de la barre de navigation basse (au-dessus de l'inset).
  static const double navigationBar = 56;

  /// 44 dp — minimum Apple HIG ; conservé pour les contrôles compacts.
  static const double compact = 44;
}

/// Durées d'animation partagées.
///
/// Elles étaient éparpillées en `Duration(milliseconds: 200)` et `160` dans
/// les widgets : une seule source pour que deux transitions simultanées
/// (icône + indicateur de navigation) restent synchronisées.
class AppMotion {
  AppMotion._();

  /// 160 ms — changement d'état d'un petit élément (couleur, opacité).
  static const fast = Duration(milliseconds: 160);

  /// 200 ms — transition standard (icône active, indicateur).
  static const standard = Duration(milliseconds: 200);

  /// 320 ms — apparition d'un bloc (squelette → contenu).
  static const slow = Duration(milliseconds: 320);
}
