/**
 * Gamme de marques grand public — registre du domaine.
 *
 * ## Le besoin que ce fichier sert (#10276)
 *
 * Pour piloter le marketing, il faut deux familles de marques :
 *
 * 1. **des marques spécialisées** — une identité personnelle par problème bien
 *    défini (restaurant, marché, séjours…) ;
 * 2. **une marque tout-en-un** — la solution qui résout presque tout à la fois,
 *    pour servir d'étalon de mesure.
 *
 * Distribuées sous des **noms et des domaines différents**, elles permettent de
 * mesurer « par où passe le marketing » : chaque marque est un canal
 * observable, pas une variante de la même marque.
 *
 * ## Ce que ce registre n'est PAS
 *
 * Ce n'est **pas** le registre des vitrines (`registry.ts`) : celui-ci décrit
 * ce qu'une verticale sert, celui-ci décrit **comment une marque est
 * distribuée et mesurée**. Une marque spécialisée référence une verticale ; la
 * marque tout-en-un n'en a aucune (elle les couvre toutes).
 *
 * Ce n'est pas non plus une marque de tenant (BC-41 `Brand`) : celle-ci est
 * connue à la compilation, celle-là vient de la base.
 *
 * ## Invariants (vérifiés par `assertBrandLine`)
 *
 * - `attributionId` est **unique** : deux marques ne peuvent pas partager la
 *   même source de mesure, sinon l'attribution devient fausse.
 * - `domain` est unique, non vide, sans schéma ni slash.
 * - une marque `specialised` référence **exactement une** verticale ; une
 *   marque `all-in-one` n'en référence **aucune**.
 */

import { SURFACE_VERTICALS, type SurfaceVertical } from './surface-identity';

/** Rôle d'une marque dans la gamme. */
export type BrandLineRole = 'specialised' | 'all-in-one';

/** Public visé par la marque. */
export type BrandLineAudience = 'consumer' | 'business';

/**
 * Identifiant d'attribution canonique.
 *
 * Stable, minuscule, sans espace : il est posé en `utm_source` sur les liens
 * de la marque et sert de clé de lecture dans l'analytique. Il ne doit JAMAIS
 * changer après publication — le changer efface l'historique de mesure de la
 * marque.
 */
export interface BrandLineAttribution {
  /** `utm_source` canonique de la marque (ex. `leopardo-restaurants`). */
  readonly source: string;
  /** `utm_medium` par défaut pour un lien sortant de la marque. */
  readonly medium: string;
  /** `utm_campaign` de rattachement par défaut. */
  readonly campaign: string;
}

/** Une marque distribuée de la gamme grand public. */
export interface BrandLine {
  /** Clé technique stable de la marque. */
  readonly key: string;
  /** Nom public de la marque (ex. « Leopardo Restaurants »). */
  readonly displayName: string;
  /** Domaine canonique de distribution, sans schéma. */
  readonly domain: string;
  /** Rôle : marque spécialisée ou marque tout-en-un. */
  readonly role: BrandLineRole;
  /** Public visé. */
  readonly audience: BrandLineAudience;
  /**
   * Verticale servie par une marque spécialisée.
   *
   * `null` pour la marque tout-en-un, qui couvre plusieurs verticales et ne
   * peut donc pas en déclarer une seule.
   */
  readonly vertical: SurfaceVertical | null;
  /** Problème défini que la marque résout, en une phrase. */
  readonly problem: string;
  /** Attribution de mesure. */
  readonly attribution: BrandLineAttribution;
  /** Statut de distribution. */
  readonly status: 'live' | 'target';
}

/**
 * Attributions canoniques.
 *
 * Chaque marque porte son propre `source` : c'est ce qui rend le marketing
 * mesurable. Une marque qui réutiliserait le `source` d'une autre rendrait les
 * deux indiscernables dans l'analytique — l'invariant l'interdit.
 */
export const BRAND_LINE_ATTRIBUTION: Readonly<Record<string, BrandLineAttribution>> = {
  restaurants: { source: 'leopardo-restaurants', medium: 'referral', campaign: 'gamme-grand-public' },
  retail: { source: 'leopardo-marche', medium: 'referral', campaign: 'gamme-grand-public' },
  hospitality: { source: 'leopardo-sejours', medium: 'referral', campaign: 'gamme-grand-public' },
  trade: { source: 'leopardo-entreprises', medium: 'referral', campaign: 'gamme-grand-public' },
  travel: { source: 'leopardo-billets', medium: 'referral', campaign: 'gamme-grand-public' },
  pharmacy: { source: 'leopardo-pharmacies', medium: 'referral', campaign: 'gamme-grand-public' },
  vtc: { source: 'leopardo-mobilite', medium: 'referral', campaign: 'gamme-grand-public' },
  careers: { source: 'leopardo-emploi', medium: 'referral', campaign: 'gamme-grand-public' },
  // La marque tout-en-un porte un `source` PROPRE : c'est ce qui permet de
  // comparer « le portail tout-en-un » aux marques spécialisées, plutôt que de
  // noyer la mesure dans un agrégat.
  hub: { source: 'leopardo-decouvrir', medium: 'portal', campaign: 'gamme-grand-public' },
};

/**
 * La gamme grand public.
 *
 * Ordre : la marque tout-en-un d'abord (c'est l'étalon), puis les 8 marques
 * spécialisées dans l'ordre du registre des verticales.
 */
export const BRAND_LINE: readonly BrandLine[] = [
  {
    key: 'hub',
    displayName: 'Leopardo Découvrir',
    domain: 'decouvrir.leopardo.app',
    role: 'all-in-one',
    audience: 'consumer',
    vertical: null,
    problem: 'Trouver un professionnel, un service ou une offre sans savoir à quelle verticale il appartient.',
    attribution: BRAND_LINE_ATTRIBUTION.hub,
    status: 'target',
  },
  {
    key: 'restaurants',
    displayName: 'Leopardo Restaurants',
    domain: 'restaurants.leopardo.app',
    role: 'specialised',
    audience: 'consumer',
    vertical: 'restaurant',
    problem: 'Trouver une table, consulter la carte et réserver en deux gestes.',
    attribution: BRAND_LINE_ATTRIBUTION.restaurants,
    status: 'target',
  },
  {
    key: 'retail',
    displayName: 'Leopardo Marché',
    domain: 'marche.leopardo.app',
    role: 'specialised',
    audience: 'consumer',
    vertical: 'retail',
    problem: 'Voir le catalogue des boutiques près de chez soi et commander.',
    attribution: BRAND_LINE_ATTRIBUTION.retail,
    status: 'target',
  },
  {
    key: 'hospitality',
    displayName: 'Leopardo Séjours',
    domain: 'sejours.leopardo.app',
    role: 'specialised',
    audience: 'consumer',
    vertical: 'hospitality',
    problem: 'Trouver une disponibilité et réserver un hébergement en direct.',
    attribution: BRAND_LINE_ATTRIBUTION.hospitality,
    status: 'target',
  },
  {
    key: 'trade',
    displayName: 'Leopardo Entreprises',
    domain: 'entreprises.leopardo.app',
    role: 'specialised',
    audience: 'business',
    vertical: 'trade',
    problem: 'Identifier des fournisseurs et négociants vérifiés et demander un devis.',
    attribution: BRAND_LINE_ATTRIBUTION.trade,
    status: 'target',
  },
  {
    key: 'travel',
    displayName: 'Leopardo Billets',
    domain: 'billets.leopardo.app',
    role: 'specialised',
    audience: 'consumer',
    vertical: 'travel',
    problem: 'Comparer des trajets datés et réserver une place.',
    attribution: BRAND_LINE_ATTRIBUTION.travel,
    status: 'target',
  },
  {
    key: 'pharmacy',
    displayName: 'Leopardo Pharmacies',
    domain: 'pharmacies.leopardo.app',
    role: 'specialised',
    audience: 'consumer',
    vertical: 'pharmacy',
    problem: 'Trouver une officine, ses horaires et sa garde.',
    attribution: BRAND_LINE_ATTRIBUTION.pharmacy,
    status: 'target',
  },
  {
    key: 'vtc',
    displayName: 'Leopardo Mobilité',
    domain: 'mobilite.leopardo.app',
    role: 'specialised',
    audience: 'consumer',
    vertical: 'vtc',
    problem: 'Comparer des opérateurs et obtenir un chauffeur maintenant.',
    attribution: BRAND_LINE_ATTRIBUTION.vtc,
    status: 'target',
  },
  {
    key: 'careers',
    displayName: 'Leopardo Emploi',
    domain: 'emploi.leopardo.app',
    role: 'specialised',
    audience: 'consumer',
    vertical: 'careers',
    problem: 'Trouver les offres des entreprises qui recrutent et postuler.',
    attribution: BRAND_LINE_ATTRIBUTION.careers,
    status: 'target',
  },
] as const;

/**
 * Vérifie les invariants d'une marque.
 *
 * Lève plutôt que de rendre un booléen : une marque invalide est une erreur de
 * configuration qui doit être vue au chargement du module (même doctrine que
 * `assertSurfaceIdentity`), pas un cas à gérer à l'exécution.
 */
export function assertBrandLine(brand: BrandLine): void {
  if (!brand.key) {
    throw new Error('brand-line: `key` vide');
  }
  if (!brand.displayName) {
    throw new Error(`[${brand.key}] brand-line: \`displayName\` vide`);
  }
  if (!brand.domain || brand.domain.includes('/') || brand.domain.includes('://')) {
    throw new Error(`[${brand.key}] brand-line: \`domain\` invalide : ${String(brand.domain)}`);
  }
  if (!brand.attribution.source) {
    throw new Error(`[${brand.key}] brand-line: \`attribution.source\` vide`);
  }
  if (brand.role === 'specialised') {
    if (brand.vertical === null) {
      throw new Error(`[${brand.key}] brand-line: une marque spécialisée doit déclarer une verticale`);
    }
    if (!SURFACE_VERTICALS.includes(brand.vertical)) {
      throw new Error(`[${brand.key}] brand-line: verticale hors registre : ${String(brand.vertical)}`);
    }
  } else if (brand.vertical !== null) {
    throw new Error(
      `[${brand.key}] brand-line: une marque tout-en-un ne déclare aucune verticale (reçu ${String(brand.vertical)})`,
    );
  }
}

/**
 * Construit le registre de gamme et vérifie l'ensemble de ses invariants.
 *
 * Ce qui est vérifié **au niveau de la gamme** (et pas seulement marque par
 * marque) :
 *
 * - chaque marque passe `assertBrandLine` ;
 * - deux marques ne partagent ni `key`, ni `domain`, ni `attribution.source` ;
 * - chaque verticale du registre est couverte par **au moins une** marque
 *   spécialisée, et chaque marque spécialisée pointe une verticale distincte.
 */
export function createBrandLineRegistry(brands: readonly BrandLine[]): readonly BrandLine[] {
  const keys = new Set<string>();
  const domains = new Set<string>();
  const sources = new Set<string>();
  const verticals = new Set<string>();

  for (const brand of brands) {
    assertBrandLine(brand);

    if (keys.has(brand.key)) {
      throw new Error(`brand-line: clé dupliquée : ${brand.key}`);
    }
    if (domains.has(brand.domain)) {
      throw new Error(`brand-line: domaine dupliqué : ${brand.domain}`);
    }
    if (sources.has(brand.attribution.source)) {
      throw new Error(
        `brand-line: attribution dupliquée (${brand.attribution.source}) — deux marques indiscernables dans l'analytique`,
      );
    }
    if (brand.vertical !== null) {
      if (verticals.has(brand.vertical)) {
        throw new Error(`brand-line: deux marques spécialisées sur la verticale ${brand.vertical}`);
      }
      verticals.add(brand.vertical);
    }

    keys.add(brand.key);
    domains.add(brand.domain);
    sources.add(brand.attribution.source);
  }

  for (const vertical of SURFACE_VERTICALS) {
    if (!verticals.has(vertical)) {
      throw new Error(`brand-line: la verticale ${vertical} n'a aucune marque distribuée`);
    }
  }

  return brands;
}

/** Registre de gamme validé — importé par les surfaces et la garde. */
export const brandLineRegistry: readonly BrandLine[] = createBrandLineRegistry(BRAND_LINE);

/** Marque d'une verticale, ou `null` si la verticale n'est pas distribuée. */
export function brandLineForVertical(vertical: string): BrandLine | null {
  return brandLineRegistry.find((brand) => brand.vertical === vertical) ?? null;
}

/** La marque tout-en-un (étalon de mesure du marketing). */
export function allInOneBrand(): BrandLine | null {
  return brandLineRegistry.find((brand) => brand.role === 'all-in-one') ?? null;
}
