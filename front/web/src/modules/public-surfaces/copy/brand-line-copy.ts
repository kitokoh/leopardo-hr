/**
 * Catalogue de copie de la gamme de marques grand public — 4 locales.
 *
 * ## Pourquoi ici et pas dans `kernel/domain/brand-line.ts`
 *
 * `brand-line.ts` porte la **structure** de la gamme (clé, domaine, rôle,
 * verticale, attribution) — des données de configuration qui ne se traduisent
 * pas. Ce fichier porte ce qu'un visiteur **lit** : le nom officiel des
 * marques verticales (stable dans les quatre locales; le portail reste
 * localisé) et le problème qu'elles résolvent (localisé).
 *
 * Les deux sont séparés parce qu'ils n'ont pas le même cycle de vie : un
 * domaine ou une attribution ne change jamais (le changer efface l'historique
 * de mesure), une accroche change à chaque campagne. Les mélanger obligerait à
 * toucher au registre mesuré pour corriger une phrase.
 *
 * ## Convention
 *
 * C'est la convention des surfaces publiques du dépôt (`copy/`, `data/`) : le
 * catalogue EST le mécanisme de localisation du module, plutôt que le catalogue
 * applicatif `shared/i18n` qui décrit l'espace de travail connecté. Une marque
 * grand public doit rester lisible sans dépendre du catalogue du back-office.
 *
 * ## Contrat
 *
 * - **Toute** chaîne visible par un visiteur vit ici, jamais dans un composant.
 * - Les 4 locales sont obligatoires : `BrandLineCopy` est un type fermé, donc
 *   une locale manquante casse la compilation, pas le rendu.
 * - `getBrandLineCopy` retombe sur le français : une locale inconnue n'affiche
 *   jamais une clé brute.
 */

import { BRAND_LINE, type BrandLine } from '../kernel/domain/brand-line';

/** Locales servies par la gamme. */
export const BRAND_LINE_COPY_LOCALES = ['fr', 'en', 'tr', 'ar'] as const;

export type BrandLineCopyLocale = (typeof BRAND_LINE_COPY_LOCALES)[number];

/** Copie éditoriale d'une marque. */
export interface BrandLineCopy {
  /** Nom public de la marque. */
  readonly displayName: string;
  /** Problème défini que la marque résout, en une phrase. */
  readonly problem: string;
}

/** Copie d'une locale : une entrée par clé de marque. */
export type BrandLineCopyCatalog = Readonly<Record<string, BrandLineCopy>>;

const FR: BrandLineCopyCatalog = {
  hub: {
    displayName: 'Leopardo Découvrir',
    problem:
      'Trouver un professionnel, un service ou une offre sans savoir à quelle verticale il appartient.',
  },
  restaurants: {
    displayName: 'Leopardo Restaurants',
    problem: 'Trouver une table, consulter la carte et réserver en deux gestes.',
  },
  retail: {
    displayName: 'Leopardo Marché',
    problem: 'Voir le catalogue des boutiques près de chez soi et commander.',
  },
  hospitality: {
    displayName: 'Leopardo Séjours',
    problem: 'Trouver une disponibilité et réserver un hébergement en direct.',
  },
  trade: {
    displayName: 'Leopardo Entreprises',
    problem: 'Identifier des fournisseurs et négociants vérifiés et demander un devis.',
  },
  travel: {
    displayName: 'Leopardo Voyages',
    problem: 'Comparer des trajets datés et réserver une place.',
  },
  pharmacy: {
    displayName: 'Pharmax',
    problem: 'Trouver une officine, ses horaires et sa garde.',
  },
  vtc: {
    displayName: 'Leopardo Mobilité',
    problem: 'Comparer des opérateurs et obtenir un chauffeur maintenant.',
  },
  careers: {
    displayName: 'Leopardo Carrières',
    problem: 'Trouver les offres des entreprises qui recrutent et postuler.',
  },
};

const EN: BrandLineCopyCatalog = {
  hub: {
    displayName: 'Leopardo Discover',
    problem:
      'Find a professional, a service or an offer without knowing which vertical it belongs to.',
  },
  restaurants: {
    displayName: 'Leopardo Restaurants',
    problem: 'Find a table, browse the menu and book in two taps.',
  },
  retail: {
    displayName: 'Leopardo Marché',
    problem: 'Browse nearby shops and order from their catalogue.',
  },
  hospitality: {
    displayName: 'Leopardo Séjours',
    problem: 'Check availability and book accommodation direct.',
  },
  trade: {
    displayName: 'Leopardo Entreprises',
    problem: 'Find verified suppliers and request a quote.',
  },
  travel: {
    displayName: 'Leopardo Voyages',
    problem: 'Compare dated journeys and book a seat.',
  },
  pharmacy: {
    displayName: 'Pharmax',
    problem: 'Find a pharmacy, its opening hours and on-call duty.',
  },
  vtc: {
    displayName: 'Leopardo Mobilité',
    problem: 'Compare operators and get a driver now.',
  },
  careers: {
    displayName: 'Leopardo Carrières',
    problem: 'Find openings from hiring companies and apply.',
  },
};

const TR: BrandLineCopyCatalog = {
  hub: {
    displayName: 'Leopardo Keşfet',
    problem:
      'Hangi sektöre ait olduğunu bilmeden bir uzman, hizmet veya teklif bulun.',
  },
  restaurants: {
    displayName: 'Leopardo Restaurants',
    problem: 'Masa bulun, menüye bakın ve iki dokunuşla rezervasyon yapın.',
  },
  retail: {
    displayName: 'Leopardo Marché',
    problem: 'Yakındaki mağazaların kataloğunu görün ve sipariş verin.',
  },
  hospitality: {
    displayName: 'Leopardo Séjours',
    problem: 'Müsaitliği görün ve konaklamayı doğrudan rezerve edin.',
  },
  trade: {
    displayName: 'Leopardo Entreprises',
    problem: 'Doğrulanmış tedarikçileri bulun ve teklif isteyin.',
  },
  travel: {
    displayName: 'Leopardo Voyages',
    problem: 'Tarihli yolculukları karşılaştırın ve yer ayırtın.',
  },
  pharmacy: {
    displayName: 'Pharmax',
    problem: 'Bir eczane, çalışma saatleri ve nöbet bilgisini bulun.',
  },
  vtc: {
    displayName: 'Leopardo Mobilité',
    problem: 'Operatörleri karşılaştırın ve hemen bir sürücü bulun.',
  },
  careers: {
    displayName: 'Leopardo Carrières',
    problem: 'İşe alan şirketlerin ilanlarını bulun ve başvurun.',
  },
};

const AR: BrandLineCopyCatalog = {
  hub: {
    displayName: 'ليوباردو اكتشف',
    problem: 'اعثر على مهني أو خدمة أو عرض دون معرفة القطاع الذي ينتمي إليه.',
  },
  restaurants: {
    displayName: 'Leopardo Restaurants',
    problem: 'اعثر على طاولة واطّلع على القائمة واحجز بلمستين.',
  },
  retail: {
    displayName: 'Leopardo Marché',
    problem: 'اطّلع على كتالوج المتاجر القريبة واطلب منها.',
  },
  hospitality: {
    displayName: 'Leopardo Séjours',
    problem: 'تحقّق من التوفّر واحجز الإقامة مباشرة.',
  },
  trade: {
    displayName: 'Leopardo Entreprises',
    problem: 'اعثر على موردين موثّقين واطلب عرض سعر.',
  },
  travel: {
    displayName: 'Leopardo Voyages',
    problem: 'قارن الرحلات المؤرّخة واحجز مقعدك.',
  },
  pharmacy: {
    displayName: 'Pharmax',
    problem: 'اعثر على صيدلية وساعات عملها ومناوبتها.',
  },
  vtc: {
    displayName: 'Leopardo Mobilité',
    problem: 'قارن المشغّلين واحصل على سائق الآن.',
  },
  careers: {
    displayName: 'Leopardo Carrières',
    problem: 'اعثر على عروض الشركات التي توظّف وتقدّم للوظيفة.',
  },
};

/** Catalogues par locale. */
export const BRAND_LINE_COPY: Readonly<Record<BrandLineCopyLocale, BrandLineCopyCatalog>> = {
  fr: FR,
  en: EN,
  tr: TR,
  ar: AR,
};

/**
 * Copie d'une marque dans une locale, avec repli sur le français.
 *
 * Une clé absente du catalogue d'une locale retombe sur le français plutôt que
 * de rendre `undefined` : une marque ajoutée au registre sans sa traduction
 * s'affiche en français, elle ne casse pas la page.
 */
export function getBrandLineCopy(
  key: string,
  locale: string | null | undefined,
): BrandLineCopy | null {
  const resolved = (BRAND_LINE_COPY_LOCALES as readonly string[]).includes(locale ?? '')
    ? (locale as BrandLineCopyLocale)
    : 'fr';
  return BRAND_LINE_COPY[resolved][key] ?? BRAND_LINE_COPY.fr[key] ?? null;
}

/**
 * Vérifie que chaque marque du registre a sa copie dans les 4 locales.
 *
 * Lève plutôt que de rendre un booléen : une marque sans copie est une erreur
 * de configuration qui doit être vue au chargement du module, pas un cas à
 * gérer à l'exécution (même doctrine que `assertBrandLine`).
 */
export function assertBrandLineCopyComplete(brands: readonly BrandLine[] = BRAND_LINE): void {
  for (const brand of brands) {
    for (const locale of BRAND_LINE_COPY_LOCALES) {
      const copy = BRAND_LINE_COPY[locale][brand.key];
      if (!copy) {
        throw new Error(`brand-line-copy: [${brand.key}] copie manquante en ${locale}`);
      }
      if (!copy.displayName || !copy.problem) {
        throw new Error(`brand-line-copy: [${brand.key}] copie incomplète en ${locale}`);
      }
    }
  }
}
