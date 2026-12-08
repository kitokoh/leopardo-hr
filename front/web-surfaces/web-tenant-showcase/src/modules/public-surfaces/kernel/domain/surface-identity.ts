/**
 * Identité d'une vitrine publique verticale.
 *
 * ## Ce que ce type N'EST PAS
 *
 * Ce n'est **pas** une marque de tenant. Le branding d'un tenant est un sujet
 * distinct, déjà traité ailleurs dans le produit : il ne doit jamais être
 * confondu avec l'identité d'une vitrine verticale grand public.
 *
 * Ici, l'identité est celle d'une **surface publique de verticale** : le site
 * grand public dédié au restaurant, au retail, à l'hôtellerie, au B2B, aux
 * billets ou à la pharmacie. Elle est unique par verticale, connue à la
 * compilation, et ne dépend d'aucune donnée client.
 *
 * ## Invariants (vérifiés par `assertSurfaceIdentity`)
 *
 * - `basePath` est un chemin absolu (`/restaurants`), jamais une URL.
 * - `canonicalDomain` est un hôte nu (`restaurants.exemple.tld`), sans schéma
 *   ni slash : le schéma dépend de l'environnement, pas de l'identité.
 * - `onPrimary` / `onSurface` atteignent le contraste AA sur leur fond — la
 *   lisibilité est une règle du domaine, pas une intention de design.
 * - `discoveryType` est le type canonique du contrat public de découverte :
 *   c'est lui qui relie la vitrine aux données réelles de la verticale.
 */

import { AA_NORMAL, meetsContrast, pickReadableOn } from './contrast';

/** Verticales grand public couvertes par les vitrines dédiées. */
export const SURFACE_VERTICALS = [
  'restaurant',
  'retail',
  'hospitality',
  'trade',
  'travel',
  'pharmacy',
  // #9622 — verticale Mobilité (VTC / taxi). `VtcDiscoverableProvider` sert
  // `vtc_operator` depuis P1-02 (#8773), `POST /public/vtc/marketplace/rides`
  // accepte les courses invitées — mais aucune vitrine ne portait la verticale :
  // son annuaire `/operateurs` rendait encore le gabarit `buildDirectoryPage`.
  // Une verticale découvrable sans vitrine n'a ni identité ni composition
  // propres, et son parcours grand public s'arrête à une liste sommaire.
  'vtc',
  // #9629 — verticale Emploi (Careers). Le socle API existait déjà
  // (`/public/careers*`, `POST .../apply`, `POST .../applications/track`) et
  // l'espace pro de publication aussi (`/recruitment` du dashboard tenant),
  // mais **aucune surface publique cross-tenant** ne l'exposait : un candidat
  // devait connaître le slug de l'entreprise pour voir ses offres.
  'careers',
] as const;

export type SurfaceVertical = (typeof SURFACE_VERTICALS)[number];

/** Palette propre à une vitrine. Aucune valeur n'est partagée entre verticales. */
export interface SurfacePalette {
  /** Couleur d'action principale (CTA, liens actifs). */
  readonly primary: string;
  /** Texte posé sur `primary` — calculé, jamais saisi. */
  readonly onPrimary: string;
  /** Accent secondaire (badges, soulignements). */
  readonly accent: string;
  /** Fond de page. */
  readonly surface: string;
  /** Texte principal sur `surface`. */
  readonly onSurface: string;
  /** Texte secondaire (légendes, métadonnées). */
  readonly muted: string;
}

/** Registre typographique de la vitrine (sans import Next/font dans le domaine). */
export type SurfaceTypographyStyle = 'editorial' | 'geometric' | 'modern';

export const SURFACE_TYPOGRAPHY_STYLES: readonly SurfaceTypographyStyle[] = [
  'editorial',
  'geometric',
  'modern',
] as const;

/** Identité complète d'une vitrine verticale. */
export interface SurfaceIdentity {
  readonly vertical: SurfaceVertical;
  /** Nom public de la vitrine (ex. « Leopardo Restaurants »). */
  readonly displayName: string;
  /** Nom court de marque / manifeste PWA (ex. « Restaurants »). */
  readonly shortName: string;
  /** Accroche d'une ligne, orientée visiteur. */
  readonly tagline: string;
  /** Hôte canonique de la vitrine, sans schéma. */
  readonly canonicalDomain: string;
  /** Chemin public de la vitrine dans l'application web. */
  readonly basePath: string;
  /**
   * Préfixes de routes publiques servies par cette vitrine sur son domaine
   * dédié (doit inclure `basePath`). Tout autre chemin hors routes légales
   * partagées ou slug de la verticale est refusé en 404.
   */
  readonly allowedPrefixes: readonly string[];
  /** Type canonique du contrat public de découverte. */
  readonly discoveryType: string;
  /** Chemin de l'icône / favicon SVG propre à la vitrine. */
  readonly iconPath: string;
  /** Chemin de l'image Open Graph propre à la vitrine. */
  readonly ogImagePath: string;
  /** Style typographique distinctif de la verticale. */
  readonly typographyStyle: SurfaceTypographyStyle;
  /** Type Schema.org racine de l'annuaire / surface (`Restaurant`, `Store`...). */
  readonly schemaType: string;
  readonly palette: SurfacePalette;
  /** Locales servies par la vitrine (au moins `fr`). */
  readonly locales: readonly string[];
}

/**
 * Jeu d'icônes d'installation d'une vitrine.
 *
 * ## Pourquoi ce type existe
 *
 * `iconPath` ne suffit pas à installer une surface. Un manifeste PWA et un
 * `apple-touch-icon` exigent du **PNG** : Android et iOS ignorent le SVG pour
 * l'icône d'écran d'accueil. Tant que ces PNG étaient écrits en dur
 * (`/icon-192.png`, `/apple-touch-icon.png`), chaque vitrine installée portait
 * l'icône du produit RH — le dernier résidu du modèle « un seul site avec des
 * routes ».
 *
 * Les cinq fichiers sont **dérivés du dossier de `iconPath`** : une verticale
 * ne peut pas déclarer une icône SVG et installer une autre image. Le dossier
 * `public/surfaces/<vertical>/` est la seule source.
 */
export interface SurfaceIconAssets {
  /** Icône vectorielle (onglet, `rel=icon`). */
  readonly svg: string;
  /** PNG 192×192 du manifeste PWA. */
  readonly png192: string;
  /** PNG 512×512 du manifeste PWA. */
  readonly png512: string;
  /** PNG 192×192 maskable (zone de sécurité de 12 %). */
  readonly maskable192: string;
  /** PNG 512×512 maskable. */
  readonly maskable512: string;
  /** PNG 180×180 exigé par iOS pour `apple-touch-icon`. */
  readonly appleTouch: string;
}

/**
 * Dérive les icônes d'installation d'une vitrine depuis son `iconPath`.
 *
 * Aucune valeur n'est saisie : le dossier de l'icône SVG est la seule entrée.
 * Une verticale qui change d'icône change les cinq fichiers d'un coup, et une
 * verticale qui n'a pas ses PNG échoue au test de présence — elle ne retombe
 * jamais silencieusement sur l'icône d'une autre partie du produit.
 */
export function surfaceIconAssets(identity: SurfaceIdentity): SurfaceIconAssets {
  const dir = identity.iconPath.replace(/\/[^/]+$/, '');
  return {
    svg: identity.iconPath,
    png192: `${dir}/icon-192.png`,
    png512: `${dir}/icon-512.png`,
    maskable192: `${dir}/icon-maskable-192.png`,
    maskable512: `${dir}/icon-maskable-512.png`,
    appleTouch: `${dir}/apple-touch-icon.png`,
  };
}

/**
 * Construit une palette dont les couleurs de texte sont **calculées**.
 *
 * L'appelant ne fournit que les couleurs de fond ; `onPrimary` et `onSurface`
 * sont dérivés pour garantir le contraste. Impossible de produire une palette
 * illisible par erreur de saisie.
 */
export function buildPalette(input: {
  primary: string;
  accent: string;
  surface: string;
  onSurface: string;
  muted: string;
}): SurfacePalette {
  return {
    primary: input.primary,
    onPrimary: pickReadableOn(input.primary),
    accent: input.accent,
    surface: input.surface,
    onSurface: input.onSurface,
    muted: input.muted,
  };
}

/**
 * Valide une identité et lève une erreur actionnable si un invariant casse.
 *
 * Appelée à la construction du registre : une identité invalide fait échouer le
 * démarrage (et donc la CI), jamais un rendu silencieusement dégradé.
 */
export function assertSurfaceIdentity(identity: SurfaceIdentity): void {
  const {
    vertical,
    displayName,
    shortName,
    tagline,
    canonicalDomain,
    basePath,
    allowedPrefixes,
    discoveryType,
    iconPath,
    ogImagePath,
    typographyStyle,
    schemaType,
    palette,
  } = identity;

  if (!SURFACE_VERTICALS.includes(vertical)) {
    throw new Error(`Verticale inconnue : ${String(vertical)}`);
  }

  if (displayName.trim() === '') {
    throw new Error(`[${vertical}] displayName vide`);
  }

  if (shortName.trim() === '') {
    throw new Error(`[${vertical}] shortName vide`);
  }

  if (tagline.trim() === '') {
    throw new Error(`[${vertical}] tagline vide`);
  }

  if (!basePath.startsWith('/') || basePath.endsWith('/')) {
    throw new Error(`[${vertical}] basePath doit être un chemin absolu sans slash final : ${basePath}`);
  }

  if (!Array.isArray(allowedPrefixes) || allowedPrefixes.length === 0 || !allowedPrefixes.includes(basePath)) {
    throw new Error(`[${vertical}] allowedPrefixes doit contenir au moins basePath (${basePath})`);
  }

  for (const prefix of allowedPrefixes) {
    if (!prefix.startsWith('/') || prefix.endsWith('/')) {
      throw new Error(`[${vertical}] préfixe allowedPrefixes invalide : ${prefix}`);
    }
  }

  if (/^https?:\/\//i.test(canonicalDomain) || canonicalDomain.includes('/')) {
    throw new Error(
      `[${vertical}] canonicalDomain doit être un hôte nu, sans schéma ni slash : ${canonicalDomain}`,
    );
  }

  if (discoveryType.trim() === '') {
    throw new Error(`[${vertical}] discoveryType vide`);
  }

  if (!iconPath.startsWith('/')) {
    throw new Error(`[${vertical}] iconPath doit être un chemin absolu : ${iconPath}`);
  }

  if (!ogImagePath.startsWith('/')) {
    throw new Error(`[${vertical}] ogImagePath doit être un chemin absolu : ${ogImagePath}`);
  }

  if (!SURFACE_TYPOGRAPHY_STYLES.includes(typographyStyle)) {
    throw new Error(`[${vertical}] typographyStyle invalide : ${String(typographyStyle)}`);
  }

  if (schemaType.trim() === '') {
    throw new Error(`[${vertical}] schemaType vide`);
  }

  if (identity.locales.length === 0) {
    throw new Error(`[${vertical}] au moins une locale est requise`);
  }

  if (!meetsContrast(palette.primary, palette.onPrimary, AA_NORMAL)) {
    throw new Error(`[${vertical}] contraste AA insuffisant : onPrimary sur primary`);
  }

  if (!meetsContrast(palette.surface, palette.onSurface, AA_NORMAL)) {
    throw new Error(`[${vertical}] contraste AA insuffisant : onSurface sur surface`);
  }
}
