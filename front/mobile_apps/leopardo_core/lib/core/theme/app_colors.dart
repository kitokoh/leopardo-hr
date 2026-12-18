import 'package:material_ui/material_ui.dart';

/// APV L.05 — Couleur = domaine. L.07 — Grille partagee.
///
/// Source de vérité mobile des palettes Leopardo et Verinox.
/// Toute modification doit etre repercutee dans :
///   - la couche de tokens web
///   - docs/REFERENTIEL_PRODUIT/COULEURS.md (doc)
/// Les tokens Verinox sont nommés par surface pour rester indépendants de la
/// palette Leopardo et des couleurs entre les apps client et opérations.
///
/// Jamais de valeur hex hardcodee dans les ecrans : toujours passer par
/// AppColors.* pour garder l'alignement mobile <-> web.
class AppColors {
  AppColors._();

  // â”€â”€â”€ Domaines (immuables une fois publies) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  /// RH — module de base, toujours actif.
  static const Color rh = Color(0xFF10B981); // emerald-500
  static const Color rhLight = Color(0xFFD1FAE5); // emerald-100
  static const Color rhDark = Color(0xFF047857); // emerald-700

  /// Finance — Phase 2, activable par company.
  static const Color finance = Color(0xFFF59E0B); // amber-500
  static const Color financeLight = Color(0xFFFEF3C7); // amber-100
  static const Color financeDark = Color(0xFFB45309); // amber-700

  /// Securite / Cameras — Phase 2.
  static const Color security = Color(0xFF3B82F6); // blue-500
  static const Color securityLight = Color(0xFFDBEAFE); // blue-100
  static const Color securityDark = Color(0xFF1D4ED8); // blue-700

  /// Leo IA / Intelligence — Phase 2.
  static const Color ia = Color(0xFF7C3AED); // violet-600
  static const Color iaLight = Color(0xFFEDE9FE); // violet-100
  static const Color iaDark = Color(0xFF5B21B6); // violet-800

  /// Cabinet numerique — documents et dossiers.
  static const Color cabinet = Color(0xFF8B6914); // gold/amber
  static const Color cabinetLight = Color(0xFFFEF3C7); // amber-100
  static const Color cabinetDark = Color(0xFF6B4F10); // darker gold

  // â”€â”€â”€ Semantique (alerte / succes / info) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  static const Color success = Color(0xFF10B981);
  static const Color warning = Color(0xFFF59E0B);
  static const Color danger = Color(0xFFEF4444);
  static const Color info = Color(0xFF3B82F6);

  // â”€â”€â”€ Neutres â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  static const Color bgLight = Color(0xFFFFFFFF);
  static const Color cardLight = Color(0xFFF8FAFC); // slate-50
  static const Color borderLight = Color(0xFFE2E8F0); // slate-200

  static const Color border = Color(
    0xFFE2E8F0,
  ); // slate-200 (alias de borderLight)

  static const Color bgDark = Color(0xFF0F172A); // slate-900
  static const Color cardDark = Color(0xFF1E293B); // slate-800
  static const Color borderDark = Color(0xFF334155); // slate-700

  static const Color textLight = Color(0xFF0F172A); // slate-900 sur bg clair
  static const Color textMuted = Color(0xFF64748B); // slate-500 (muted clair)
  static const Color textDark = Color(0xFFF1F5F9); // slate-100 sur bg sombre
  static const Color textMutedDark = Color(
    0xFF94A3B8,
  ); // slate-400 (muted sombre)

  /// @Deprecated Utilisez [textDark]. Conserve pour compat avec [AppTheme.textPrimary].
  static const Color textOnDark = textDark;

  // â”€â”€â”€ Palette mobile sombre "pointage" (PA2-MOB-011) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  // Ecrans attendance/ + attendance_geo/ + widgets core partages sur les 3
  // apps mobiles (employee/manager/hr) redefinissaient chacun les memes
  // Color(0x...) litteraux au lieu de partager une seule source de verite.
  // Ces tokens couvrent le theme sombre dedie "pointage" utilise par ces
  // ecrans (distinct de [bgDark]/[cardDark]/[borderDark] generiques ci-dessus,
  // qui restent le theme sombre par defaut de l'app). Toute nouvelle valeur
  // hex sur un ecran de pointage doit etre ajoutee ici plutot que hardcodee.
  static const Color mobileDarkBg = Color(0xFF0B1326);
  static const Color mobileDarkSurface = Color(0xFF171F33);
  static const Color mobileDarkSurfaceAlt = Color(0xFF2A3C5A);
  static const Color mobileDarkField = Color(0xFF0C1525);
  static const Color mobileDarkFieldAlt = Color(0xFF1E3050);
  static const Color mobileDarkBorder = Color(0xFF1A2B44);
  static const Color mobileDarkText = Color(0xFFE2EAF6);
  static const Color mobileDarkTextSoft = Color(0xFFC8D8F0);
  static const Color mobileDarkMuted = Color(0xFF7A9CC0);
  static const Color mobileDarkMutedAlt = Color(0xFF8EA9C8);
  static const Color mobileDarkSecondary = Color(0xFFB8C7DA);
  static const Color mobileDarkDisabled = Color(0xFF6F86A5);

  // Tonalites glass / startup gate (issues #1476, valeurs historiques
  // conservees a l'identique pour ne pas changer le rendu visuel).
  static const Color mobileDarkGlass = Color(0xFF31394D);
  static const Color mobileDarkSurfaceLow = Color(0xFF131B2E);
  static const Color mobileMint = Color(0xFF4EDEA3);
  static const Color mobileLavender = Color(0xFFDAE2FD);

  // Tokens de marque officiels (kit #9194) — surfaces sombres et accents
  // declares dans docs/REFERENTIEL_PRODUIT/COULEURS.md (regle APV L.07 :
  // COULEURS.md, app_colors.dart et les configs Tailwind bougent ensemble).
  static const Color brandSurfaceVariant = Color(0xFF2D3449);
  static const Color brandOnSurfaceVariant = Color(0xFFBBCABF);
  static const Color brandAmberLight = Color(0xFFFCD34D);
  static const Color brandAmberDeep = Color(0xFFD97706);

  // Accents statut ecrans pointage (valeurs historiques distinctes des
  // couleurs semantiques generiques success/warning/danger/info ci-dessus ;
  // conservees a l'identique pour ne pas changer le rendu visuel existant).
  static const Color mobileAccentBlue = Color(0xFF2196F3);
  static const Color mobileAccentSkyBlue = Color(0xFF38BDF8);
  static const Color mobileAccentGreen = Color(0xFF4CAF50);
  static const Color mobileAccentPurple = Color(0xFF9C27B0);
  static const Color mobileAccentRed = Color(0xFFF44336);
  static const Color mobileAccentRedLight = Color(0xFFEF5350);
  static const Color mobileAccentRedSoft = Color(0xFFEF9A9A);
  static const Color mobileAccentOrange = Color(0xFFFFA726);
  static const Color mobileAccentGrey = Color(0xFF607D8B);
  static const Color mobileAccentTeal = Color(0xFF14B8A6);

  // Degrades bouton de pointage (PulseButton) entree/sortie.
  static const Color mobilePunchInGradientStart = Color(0xFF0D5C3A);
  static const Color mobilePunchOutGradientStart = Color(0xFFB91C1C);
  static const Color mobilePunchOutGradientEnd = Color(0xFF7F1D1D);

  static bool isDark(BuildContext context) =>
      Theme.of(context).brightness == Brightness.dark;

  static Color backgroundFor(BuildContext context) =>
      isDark(context) ? bgDark : bgLight;

  static Color surfaceFor(BuildContext context) =>
      isDark(context) ? cardDark : cardLight;

  static Color borderFor(BuildContext context) =>
      isDark(context) ? borderDark : borderLight;

  static Color textPrimaryFor(BuildContext context) =>
      isDark(context) ? textDark : textLight;

  static Color textSecondaryFor(BuildContext context) =>
      isDark(context) ? textMutedDark : textMuted;

  static Color tint(
    BuildContext context,
    Color color, {
    double lightAlpha = 0.12,
    double darkAlpha = 0.18,
  }) {
    return color.withValues(alpha: isDark(context) ? darkAlpha : lightAlpha);
  }

  // â”€â”€â”€ Helpers domaine â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  /// Retourne la couleur principale d'un domaine module.
  static Color forDomain(String domain) {
    switch (domain) {
      case 'rh':
        return rh;
      case 'finance':
        return finance;
      case 'security':
      case 'cameras':
        return security;
      case 'ia':
      case 'leo_ai':
        return ia;
      case 'cabinet':
      case 'documents':
        return cabinet;
      default:
        return textMuted;
    }
  }

  /// Retourne la couleur claire (badge/fond) d'un domaine.
  static Color forDomainLight(String domain) {
    switch (domain) {
      case 'rh':
        return rhLight;
      case 'finance':
        return financeLight;
      case 'security':
      case 'cameras':
        return securityLight;
      case 'ia':
      case 'leo_ai':
        return iaLight;
      case 'cabinet':
      case 'documents':
        return cabinetLight;
      default:
        return borderLight;
    }
  }

  /// Couleur semantique pour un statut de pointage / invitation / employe.
  /// Voir docs/STATUTS.md pour la table complete.
  static Color forStatus(String status) {
    switch (status) {
      case 'present':
      case 'accepted':
      case 'active':
      case 'enabled':
        return success;
      case 'late':
      case 'early_leave':
      case 'pending':
      case 'trial':
      case 'suspended':
        return warning;
      case 'absent':
      case 'expired':
        return danger;
      case 'half_day':
      case 'holiday':
      case 'weekend':
      case 'sent':
      case 'on_leave':
        return info;
      case 'archived':
      case 'revoked':
      case 'disabled':
      default:
        return textMuted;
    }
  }

  // ─── Échelle cyan — parité web/admin (issue #7129, L.07) ────────────────
  // Référence : palette cyan par défaut de Tailwind, alignée sur
  // tailwind.config.ts (web) et tailwind.config.js (admin). Déclarée ici pour
  // que COULEURS.md, AppColors et les configs Tailwind restent synchronisés
  // (garde check-design-token-sync.py). Usage mobile : surfaces secondaires /
  // liens si besoin — sinon échelle réservée web/admin.
  static const Color cyan50 = Color(0xFFECFEFF);
  static const Color cyan100 = Color(0xFFCFFAFE);
  static const Color cyan200 = Color(0xFFA5F3FC);
  static const Color cyan300 = Color(0xFF67E8F9);
  static const Color cyan400 = Color(0xFF22D3EE);
  static const Color cyan500 = Color(0xFF06B6D4);
  static const Color cyan600 = Color(0xFF0891B2);
  static const Color cyan700 = Color(0xFF0E7490);
  static const Color cyan800 = Color(0xFF155E75);
  static const Color cyan900 = Color(0xFF164E63);
  static const Color cyan950 = Color(0xFF083344);

  // Échelle emerald (palette Tailwind par défaut) — tokens déclarés pour la
  // parité L.07 avec docs/REFERENTIEL_PRODUIT/COULEURS.md (garde
  // check-design-token-sync.py), sur le modèle de l'échelle cyan ci-dessus.
  // Les steps 500/100/700 existent déjà comme tokens métier [rh], [rhLight]
  // et [rhDark] ; les constantes ci-dessous complètent l'échelle documentée
  // (usage mobile si besoin — sinon échelle réservée web/admin et scènes 3D
  // de la vitrine, dont l'émissif sombre emerald900 #064E3B).
  static const Color emerald50 = Color(0xFFECFDF5);
  static const Color emerald100 = Color(0xFFD1FAE5);
  static const Color emerald200 = Color(0xFFA7F3D0);
  static const Color emerald300 = Color(0xFF6EE7B7);
  static const Color emerald400 = Color(0xFF34D399);
  static const Color emerald500 = Color(0xFF10B981);
  static const Color emerald600 = Color(0xFF059669);
  static const Color emerald700 = Color(0xFF047857);
  static const Color emerald800 = Color(0xFF065F46);
  static const Color emerald900 = Color(0xFF064E3B);
  static const Color emerald950 = Color(0xFF022C22);

  // -------------------------------------------------------------------------
  // Palette « plan de sièges Travel OS » (mission BC-24, 2026-10-17).
  //
  // Règle L.07 : `docs/REFERENTIEL_PRODUIT/COULEURS.md` (§ « Palette du plan de
  // sièges Travel OS ») et les configs Tailwind web/admin bougent ensemble avec
  // cette échelle — garde `check-design-token-sync.py`. Ces teintes portent les
  // ÉTATS d'un siège sur le plan visuel du véhicule (front grand public, admin,
  // et toute surface mobile de vente/embarquement). La couleur n'y est jamais la
  // seule information : chaque état porte aussi un symbole et un libellé texte
  // (`travel.seats.state.*`, parité i18n 4 langues).
  // -------------------------------------------------------------------------

  /// Siège libre (disponible) — neutre clair.
  static const Color seatFree = Color(0xFFFFFFFF); // white
  static const Color seatFreeBorder = Color(0xFFCBD5E1); // slate-300

  /// Siège sélectionné par l'utilisateur (état de vue, non persisté).
  static const Color seatSelected = Color(0xFF2563EB); // blue-600
  static const Color seatSelectedRing = Color(0xFFBFDBFE); // blue-200

  /// Réservation temporairement en cours (grâce period, `reserved_until`).
  static const Color seatHeld = Color(0xFFFEF3C7); // amber-100
  static const Color seatHeldBorder = Color(0xFFFBBF24); // amber-400
  static const Color seatHeldText = Color(0xFF92400E); // amber-800

  /// Réservé (en attente de paiement / confirmation).
  static const Color seatReserved = Color(0xFFFFEDD5); // orange-100
  static const Color seatReservedBorder = Color(0xFFFB923C); // orange-400
  static const Color seatReservedText = Color(0xFF9A3412); // orange-800

  /// Paiement en attente (statut de paiement non abouti) — état de vue.
  static const Color seatPendingPayment = Color(0xFFEDE9FE); // violet-100
  static const Color seatPendingPaymentBorder = Color(0xFFA78BFA); // violet-400
  static const Color seatPendingPaymentText = Color(0xFF5B21B6); // violet-800

  /// Vendu (réservé et confirmé) — plus jamais libéré par l'expiration.
  static const Color seatSold = Color(0xFF64748B); // slate-500
  static const Color seatSoldBorder = Color(0xFF94A3B8); // slate-400
  static const Color seatSoldText = Color(0xFFF1F5F9); // slate-100

  /// Bloqué par l'opérateur (raison opérationnelle).
  static const Color seatBlocked = Color(0xFFFEE2E2); // red-100
  static const Color seatBlockedBorder = Color(0xFFF87171); // red-400
  static const Color seatBlockedText = Color(0xFF991B1B); // red-800

  /// Indisponible pour une raison documentée.
  static const Color seatUnavailable = Color(0xFFF1F5F9); // slate-100
  static const Color seatUnavailableBorder = Color(0xFFE2E8F0); // slate-200
  static const Color seatUnavailableText = Color(0xFF94A3B8); // slate-400

  /// Encre secondaire du plan (résumé, légende).
  static const Color seatMapMuted = Color(0xFF475569); // slate-600
  static const Color seatMapInk = Color(0xFF334155); // slate-700

  // ── Portail grand public (#9359) ────────────────────────────────────────
  // Tokens du portail web (`front/web/tailwind.config.ts`), consommés par
  // `leopardo_public/lib/core/theme/public_theme.dart`.
  //
  // Ils vivent ICI et non dans le thème de l'app : la garde
  // `dev-hub/tools/validate-mobile-color-tokens.ps1` interdit tout littéral
  // `Color(0x...)` hors de ce fichier, précisément pour qu'une palette ne
  // puisse pas se dupliquer entre apps. Ajouter une couleur au portail public
  // se fait donc en deux temps : un token ici, une référence dans le thème.
  //
  // Les valeurs sont identiques à la palette Tailwind utilisée par le web :
  // emerald-50/100/400/500/600/700 et slate-50/100/200/400/500/600/900/950.

  /// emerald-50 — fond des puces et badges clairs.
  static const Color publicEmerald50 = Color(0xFFECFDF5);

  /// emerald-100 — fond des icônes de catégorie (mode clair).
  static const Color publicEmerald100 = Color(0xFFD1FAE5);

  /// emerald-400 — primaire du mode sombre.
  static const Color publicEmerald400 = Color(0xFF34D399);

  /// emerald-500 — CTA sur fond sombre.
  static const Color publicEmerald500 = Color(0xFF10B981);

  /// emerald-600 — CTA principal du mode clair.
  static const Color publicEmerald600 = Color(0xFF059669);

  /// emerald-700 — liens et texte d'accent (mode clair).
  static const Color publicEmerald700 = Color(0xFF047857);

  /// slate-50 — fond du mode clair.
  static const Color publicSlate50 = Color(0xFFF8FAFC);

  /// slate-100 — surfaces alternées (mode clair).
  static const Color publicSlate100 = Color(0xFFF1F5F9);

  /// slate-200 — bordures (mode clair).
  static const Color publicSlate200 = Color(0xFFE2E8F0);

  /// slate-400 — texte secondaire (mode sombre).
  static const Color publicSlate400 = Color(0xFF94A3B8);

  /// slate-500 — texte secondaire (mode clair).
  static const Color publicSlate500 = Color(0xFF64748B);

  /// slate-600 — corps de texte (mode clair).
  static const Color publicSlate600 = Color(0xFF475569);

  /// slate-900 — texte principal (mode clair) et fond des blocs sombres.
  static const Color publicSlate900 = Color(0xFF0F172A);

  /// slate-950 — fond du mode sombre.
  static const Color publicSlate950 = Color(0xFF020617);

  /// Surface des cartes en mode sombre (entre slate-950 et slate-900).
  static const Color publicSurfaceDark = Color(0xFF0B1220);

  /// Surface alternée en mode sombre (slate-800).
  static const Color publicSurfaceDarkAlt = Color(0xFF1E293B);

  /// Bordure en mode sombre (slate-700).
  static const Color publicBorderDark = Color(0xFF334155);

  /// Texte principal en mode sombre (slate-100).
  static const Color publicTextDark = Color(0xFFF1F5F9);

  /// Erreur (red-600) — aligné sur `text-red-600` du web.
  static const Color publicError = Color(0xFFDC2626);

  /// Erreur en mode sombre (red-400).
  static const Color publicErrorDark = Color(0xFFF87171);

  // ─── Vitrines publiques verticales (#9577) ───────────────────────────────
  //
  // Chaque verticale grand public porte sa propre palette, alignée sur
  // `front/web/src/modules/public-surfaces/<vertical>/identity/` et sur
  // docs/REFERENTIEL_PRODUIT/COULEURS.md (règle L.07 : même commit).
  //
  // Ces couleurs servent aux apps publiques verticales. Elles ne remplacent
  // aucune couleur existante : les apps mobiles indépendantes déjà livrées
  // gardent leurs tokens, et une app qui n'embarque pas de vitrine n'utilise
  // simplement pas ces constantes.

  /// Texte posé sur la couleur d'action d'une vitrine verticale.
  ///
  /// Blanc : les six couleurs d'action des vitrines sont toutes assez sombres
  /// pour que le blanc atteigne le contraste AA (vérifié par les tests du
  /// module web `public-surfaces`). Côté mobile, `readableOn()` recalcule le
  /// meilleur candidat si une palette venait à changer.
  static const Color surfaceOnPrimary = Color(0xFFFFFFFF);

  /// Restaurant — action principale (braise).
  static const Color surfaceRestaurantPrimary = Color(0xFFC2410C);

  /// Restaurant — accent (ambre).
  static const Color surfaceRestaurantAccent = Color(0xFFF59E0B);

  /// Restaurant — fond de page.
  static const Color surfaceRestaurantSurface = Color(0xFFFFFBF5);

  /// Restaurant — texte principal.
  static const Color surfaceRestaurantOnSurface = Color(0xFF1C1917);

  /// Restaurant — texte secondaire.
  static const Color surfaceRestaurantMuted = Color(0xFF78716C);

  /// Retail — action principale (indigo).
  static const Color surfaceRetailPrimary = Color(0xFF4338CA);

  /// Retail — accent (cyan).
  static const Color surfaceRetailAccent = Color(0xFF0EA5E9);

  /// Retail — fond de page.
  static const Color surfaceRetailSurface = Color(0xFFF8FAFC);

  /// Retail — texte principal.
  static const Color surfaceRetailOnSurface = Color(0xFF0F172A);

  /// Retail — texte secondaire.
  static const Color surfaceRetailMuted = Color(0xFF64748B);

  /// Hôtellerie — action principale (teal profond).
  static const Color surfaceHospitalityPrimary = Color(0xFF0F766E);

  /// Hôtellerie — accent (teal clair).
  static const Color surfaceHospitalityAccent = Color(0xFF14B8A6);

  /// Hôtellerie — fond de page.
  static const Color surfaceHospitalitySurface = Color(0xFFF7FAF9);

  /// Hôtellerie — texte principal.
  static const Color surfaceHospitalityOnSurface = Color(0xFF0B1F1C);

  /// Hôtellerie — texte secondaire.
  static const Color surfaceHospitalityMuted = Color(0xFF5F7A76);

  /// B2B — action principale (bleu nuit).
  static const Color surfaceTradePrimary = Color(0xFF1E3A8A);

  /// B2B — accent (bleu acier).
  static const Color surfaceTradeAccent = Color(0xFF3B82F6);

  /// B2B — fond de page.
  static const Color surfaceTradeSurface = Color(0xFFF8FAFC);

  /// B2B — texte principal.
  static const Color surfaceTradeOnSurface = Color(0xFF0B1220);

  /// B2B — texte secondaire.
  static const Color surfaceTradeMuted = Color(0xFF64748B);

  /// Billets — action principale (violet).
  static const Color surfaceTravelPrimary = Color(0xFF6D28D9);

  /// Billets — accent (cyan).
  static const Color surfaceTravelAccent = Color(0xFF06B6D4);

  /// Billets — fond de page.
  static const Color surfaceTravelSurface = Color(0xFFFAF8FF);

  /// Billets — texte principal.
  static const Color surfaceTravelOnSurface = Color(0xFF1B1035);

  /// Billets — texte secondaire.
  static const Color surfaceTravelMuted = Color(0xFF6B6480);

  /// Pharmacie — action principale (vert clinique).
  static const Color surfacePharmacyPrimary = Color(0xFF047857);

  /// Pharmacie — accent (vert clair).
  static const Color surfacePharmacyAccent = Color(0xFF22C55E);

  /// Pharmacie — fond de page.
  static const Color surfacePharmacySurface = Color(0xFFF7FBF8);

  /// Pharmacie — texte principal.
  static const Color surfacePharmacyOnSurface = Color(0xFF0A1F16);

  /// Pharmacie — texte secondaire.
  static const Color surfacePharmacyMuted = Color(0xFF5B7A6B);

  /// Mobilité — action principale (ardoise profonde).
  static const Color surfaceMobilityPrimary = Color(0xFF1F2937);

  /// Mobilité — accent (ambre, signal de disponibilité).
  static const Color surfaceMobilityAccent = Color(0xFFF59E0B);

  /// Mobilité — fond de page.
  static const Color surfaceMobilitySurface = Color(0xFFFBFAF8);

  /// Mobilité — texte principal.
  static const Color surfaceMobilityOnSurface = Color(0xFF111827);

  /// Mobilité — texte secondaire.
  static const Color surfaceMobilityMuted = Color(0xFF6B7280);

  /// Emploi — action principale (vert forêt, registre « recrutement »).
  static const Color surfaceCareersPrimary = Color(0xFF166534);

  /// Emploi — accent (ambre, signal d'offre ouverte).
  static const Color surfaceCareersAccent = Color(0xFFF59E0B);

  /// Emploi — fond de page.
  static const Color surfaceCareersSurface = Color(0xFFF7FDF9);

  /// Emploi — texte principal.
  static const Color surfaceCareersOnSurface = Color(0xFF052E1B);

  /// Emploi — texte secondaire.
  static const Color surfaceCareersMuted = Color(0xFF5B6B62);

  /// Verinox client — identité turquoise indépendante des surfaces Leopardo.
  static const Color verinoxCustomerPrimary = Color(0xFF0B796D);
  static const Color verinoxCustomerAccent = Color(0xFFD8F3E8);
  static const Color verinoxCustomerBackground = Color(0xFFF7F9F7);
  static const Color verinoxCustomerSurface = Color(0xFFE2E9E6);
  static const Color verinoxCustomerText = Color(0xFF102B34);

  /// Verinox operations — identité ardoise indépendante des surfaces client.
  static const Color verinoxOperationsPrimary = Color(0xFF09232B);
  static const Color verinoxOperationsAccent = Color(0xFFE2E9E6);
  static const Color verinoxOperationsBackground = Color(0xFFF7F9F7);
  static const Color verinoxOperationsText = Color(0xFF62767A);

  /// Salon — action principale (cuivre).
  static const Color surfaceSalonPrimary = Color(0xFFB87333);

  /// Salon — accent (cuivre clair).
  static const Color surfaceSalonAccent = Color(0xFFD6A06A);

  /// Salon — fond crème.
  static const Color surfaceSalonSurface = Color(0xFFF7F1E8);

  /// Salon — texte encre.
  static const Color surfaceSalonOnSurface = Color(0xFF14110F);

  /// Salon — texte secondaire.
  static const Color surfaceSalonMuted = Color(0xFF6B5D4D);
}
