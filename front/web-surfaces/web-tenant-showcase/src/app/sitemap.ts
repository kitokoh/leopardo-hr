import type { MetadataRoute } from 'next';
import { headers } from 'next/headers';
import { getBlogPosts, type BlogPost } from '@/modules/vitrine/data/blog';
import { getAllPublicRestaurantSlugs } from '@/lib/restaurants-public-api';
import { getAllPublicEventSlugs } from '@/lib/events-public-api';
import { collectVerticalProfilePages } from '@/lib/public-discovery-api';
import { getPublicCareersDirectory } from '@/lib/careers-directory-api';
import { getPublicJobPostings, isExternalOffer, type PublicJobPosting } from '@/lib/careers-api';
import { getEnvConfig } from '@/modules/vitrine/lib/env';
import { getSiteUrl } from '@/lib/site';
import { getAllCaseStudySlugs } from '@/modules/vitrine/lib/case-studies';
import { getAlternativePages } from '@/modules/vitrine/data/alternatives';
import { getAllToolSlugs } from '@/modules/toolbox/lib/registry';
import { getAllResourceSlugs } from '@/modules/library/lib/registry';
import {
  buildVerticalSitemap,
  resolveVerticalByHost,
  surfaceRegistry,
  surfaceUrl,
} from '@/modules/public-surfaces';

const siteUrl = getSiteUrl();
const locales = ['fr', 'en', 'tr', 'ar'] as const;

function localizedAlternates(path: string) {
  const cleanPath = path === '/' ? '' : path;
  const defaultUrl = `${siteUrl}${cleanPath || '/'}`;

  return {
    languages: {
      ...Object.fromEntries(
        locales.map((locale) => [
          locale,
          locale === 'fr' ? defaultUrl : `${defaultUrl}?lang=${locale}`,
        ])
      ),
      // AI-SEO : variante de repli pour les langues non couvertes (aligné sur
      // seo.ts generateMetadata et les alternates du layout racine).
      'x-default': defaultUrl,
    },
  };
}

function page(
  path: string,
  changeFrequency: MetadataRoute.Sitemap[number]['changeFrequency'],
  priority: number,
  withAlternates = true,
): MetadataRoute.Sitemap[number] {
  return {
    url: `${siteUrl}${path === '/' ? '/' : path}`,
    changeFrequency,
    priority,
    // #4401 : /privacy et /terms sont 100 % FR (aucune localisation,
    // middleware sans x-vitrine-lang) — des variantes ?lang= fantômes
    // serviraient du HTML FR sous des URLs censées être en/tr/ar.
    ...(withAlternates ? { alternates: localizedAlternates(path) } : {}),
  };
}

// RESTO-903 (#7748) : le sitemap interroge l'annuaire public des restaurants
// (slugs dynamiques) — revalidation horaire raisonnable, les publications de
// profils sont rares et le fetch sous-jacent est déjà caché 60 s.
export const revalidate = 3600;

async function resolveRequestedSurface() {
  try {
    const headerList = await headers();
    const vertical = headerList.get('x-surface-vertical');
    if (vertical) {
      const byHeader = surfaceRegistry.get(vertical);
      if (byHeader) return byHeader;
    }
    return resolveVerticalByHost(headerList.get('host'), surfaceRegistry);
  } catch {
    return null;
  }
}

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const requestedSurface = await resolveRequestedSurface();
  // #3807 : lastModified stable — la génération par requête (new Date()) faisait
  // churner les lastmod chaque jour sans changement de contenu. Les pages
  // statiques n'émettent plus de lastmod ; seuls les posts blog gardent une
  // date réelle (date de publication).
  const { enableBlog } = getEnvConfig();

  const staticPages: MetadataRoute.Sitemap = [
    page('/', 'weekly', 1.0),
    page('/business/employes', 'weekly', 0.9),
    page('/business/documents', 'weekly', 0.9),
    page('/business/comptabilite', 'weekly', 0.9),
    page('/business/marketing', 'weekly', 0.9),
    page('/business/pricing', 'monthly', 0.8),
    page('/business/demo', 'monthly', 0.8),
    page('/business/integrations', 'monthly', 0.75),
    page('/business/about', 'monthly', 0.7),
    page('/business/changelog', 'weekly', 0.65),
    page('/business/docs', 'monthly', 0.7),
    page('/business/download', 'monthly', 0.75),
    page('/business/contact', 'monthly', 0.6),
    page('/business/faq', 'monthly', 0.6),
    page('/business/testimonials', 'monthly', 0.6),
    page('/business/case-studies', 'monthly', 0.6),
    page('/business/videos', 'monthly', 0.55),
    page('/business/branding', 'monthly', 0.5),
    page('/business/careers', 'monthly', 0.5),
    page('/business/mobile', 'monthly', 0.6),
    // BC-25 : vitrine « Je suis restaurateur » — page publique indexable, elle
    // avait une route mais ni métadonnées dédiées ni entrée sitemap.
    page('/business/restaurateur', 'monthly', 0.6),
    page('/business/packs', 'monthly', 0.7),
    // #8489 (I-02) — point d'entree « Trade » : page publique indexable,
    // priorite haute (porte d'entree unique du Business OS).
    page('/business/trade', 'monthly', 0.8),
    // Pages « Pack offert » par métier (station-service, école, agence de
    // voyage) — même promesse d'entrée grand public que /restaurateur.
    page('/business/packs/station-service', 'monthly', 0.6),
    page('/business/packs/ecole', 'monthly', 0.6),
    page('/business/packs/agence-de-voyage', 'monthly', 0.6),
    // RESTO-903 (#7748) : annuaire public des restaurants (page SSR indexable).
    page('/restaurants', 'daily', 0.8),
    // PORTAIL PUBLIC — les annuaires des autres verticales n'existaient pas
    // (seules leurs fiches `/{verticale}/{slug}` étaient servies) : les fiches
    // étaient donc orphelines pour le crawl et la verticale n'était pas
    // parcourable. Chaque annuaire est une page SSR indexable alimentée par
    // `GET /api/v1/public/discover?type=…`.
    page('/decouvrir', 'daily', 0.9),
    page('/boutiques', 'daily', 0.7),
    page('/operateurs', 'daily', 0.7),
    page('/entreprises', 'daily', 0.7),
    page('/stay', 'daily', 0.7),
    // #9657 — trois verticales livrées après ce bloc n'y avaient jamais été
    // ajoutées : `/billets` (#9593), `/pharmacies` (#9592) et `/emploi`
    // (#9629) sont des annuaires SSR indexables, mais aucun crawler ne les
    // découvrait autrement que par un lien entrant. Leurs fiches étaient
    // déclarées, leurs annuaires non — l'inverse du problème résolu ci-dessus.
    page('/billets', 'daily', 0.7),
    page('/pharmacies', 'daily', 0.7),
    page('/emploi', 'daily', 0.7),
    // EVT-08 (#10291) — annuaire public des événements (SSR indexable).
    page('/evenements', 'daily', 0.8),
    page('/privacy', 'yearly', 0.4, false),
    page('/terms', 'yearly', 0.4, false),
    // #7593 — mentions légales (page FR, comme privacy/terms).
    page('/mentions-legales', 'yearly', 0.3, false),
    // #7869 : hub SEO d'interception « Alternatives & comparatifs ».
    page('/business/alternatives', 'weekly', 0.8),
    page('/business/guides/rh-startup', 'monthly', 0.7),
    page('/business/guides/checklist-paie', 'monthly', 0.7),
    page('/business/guides/planning-employes', 'monthly', 0.7),
    // Audit expert 2026-08-15 (issue #2608) : pages manquantes ajoutées.
    // #4467 : /blog rejoint le bloc `if (enableBlog)` — la route répond 404
    // quand le flag est off (blog/layout.tsx → notFound()), le sitemap ne
    // doit pas publier d'URL qui 404 (régression #2647/#2904 : les posts
    // étaient gated, l'entrée statique oubliée).
  ];

  // #3807 : /signup et /checkout sont noindex (pageMetadata.signup/checkout.robots
  // = "noindex, follow") — les publier dans le sitemap envoie des signaux
  // contradictoires aux crawlers. Retirées du sitemap.
  //
  // #3807 : les études de cas individuelles (pages indexables) étaient absentes
  // du sitemap malgré getAllCaseStudySlugs() — crawl 404 évité, URLs exposées.
  const caseStudyPages: MetadataRoute.Sitemap = getAllCaseStudySlugs().map((slug) => ({
    url: `${siteUrl}/business/case-studies/${slug}`,
    changeFrequency: 'monthly' as const,
    priority: 0.55,
    alternates: localizedAlternates(`/business/case-studies/${slug}`),
  }));

  // RESTO-903 (#7748) : profils publics /restaurants/{slug} (SSR indexables,
  // GET /public/restaurants paginé). Best-effort : une API indisponible ne
  // casse JAMAIS le sitemap (liste vide) — les pages statiques restent servies.
  // Pas de variantes ?lang= : le contenu du profil (menu, description) vient
  // du restaurateur et n'est pas localisé par le catalogue.
  // #9357 — BUDGET GLOBAL DE GÉNÉRATION.
  //
  // Next abandonne une route statique qui dépasse 60 s (`Failed to build
  // /sitemap.xml/route ... took more than 60 seconds`) et fait échouer TOUT le
  // build. Or le sitemap agrège quatre sources réseau indépendantes
  // (restaurants, verticales, annuaire carrières, offres par tenant) : en les
  // attendant en série, la latence s'additionne et le budget explose dès que
  // l'API publique est lente.
  //
  // Deux règles, appliquées ici :
  //   1. les sources sont interrogées EN PARALLÈLE (latence = max, pas somme) ;
  //   2. chacune est bornée par `budget()` : au-delà, on publie un repli vide
  //      plutôt que de bloquer. Un sitemap amputé reste infiniment plus utile
  //      qu'un build rouge — c'est la garantie « best-effort » du contrat.
  const budget = <T,>(promise: Promise<T>, fallback: T, ms = 15_000): Promise<T> =>
    Promise.race([
      promise,
      new Promise<T>((resolve) => {
        // `unref` : ne retient pas la boucle d'événements du worker de build.
        const timer = setTimeout(() => resolve(fallback), ms);
        if (typeof timer === 'object' && 'unref' in timer) timer.unref();
      }),
    ]);

  const [restaurantSlugs, eventSlugs, verticalPages, careersDirectory] = await Promise.all([
    budget(getAllPublicRestaurantSlugs(), [] as string[]),
    // EVT-08 (#10291) — fiches publiques /evenements/{slug}. Best-effort et
    // sous budget, comme les restaurants : une API indisponible ne casse
    // jamais le sitemap.
    budget(getAllPublicEventSlugs(), [] as string[]),
    budget<MetadataRoute.Sitemap>(collectVerticalProfilePages(siteUrl), []),
    budget(
      getPublicCareersDirectory(),
      [] as Awaited<ReturnType<typeof getPublicCareersDirectory>>,
    ),
  ]);

  const restaurantPages: MetadataRoute.Sitemap = restaurantSlugs.map((slug) => ({
    url: `${siteUrl}/restaurants/${slug}`,
    changeFrequency: 'daily' as const,
    priority: 0.7,
  }));

  // EVT-08 (#10291) — fiches publiques d'événements. Pas de variantes ?lang= :
  // le contenu (titre, description, programme) vient de l'organisateur et
  // n'est pas localisé par le catalogue.
  const eventPages: MetadataRoute.Sitemap = eventSlugs.map((slug) => ({
    url: `${siteUrl}/evenements/${slug}`,
    changeFrequency: 'daily' as const,
    priority: 0.7,
  }));

  // PORTAIL PUBLIC — fiches des autres verticales. Elles étaient servies mais
  // JAMAIS déclarées : `/boutiques/{slug}`, `/operateurs/{slug}`,
  // `/entreprises/{slug}` et `/stay/{slug}` n'apparaissaient dans aucun
  // sitemap, donc n'étaient découvertes que par lien externe. On les collecte
  // via le même contrat public que les annuaires, page par page, en
  // best-effort (une verticale indisponible ne casse pas le sitemap).
  // #9357 : collecté plus haut, en parallèle et sous budget.

  // #7869 : pages comparatives /alternatives/[slug] (statiques, indexables).
  const alternativePages: MetadataRoute.Sitemap = getAlternativePages('fr').map((p) => ({
    url: `${siteUrl}/business/alternatives/${p.slug}`,
    lastModified: p.reviewedAt ? new Date(p.reviewedAt) : undefined,
    changeFrequency: 'monthly' as const,
    priority: 0.7,
    alternates: localizedAlternates(`/business/alternatives/${p.slug}`),
  }));

  // LEOPARDO TOOLBOX — catégorie autonome publique (`/toolbox`), indexable et
  // accessible sans authentification. Les slugs viennent du registre du module
  // (`getAllToolSlugs`) : ajouter un outil l'expose automatiquement au sitemap,
  // et un outil désactivé (`enabled: false`) en sort (décision #9157).
  const toolboxPages: MetadataRoute.Sitemap = [
    page('/toolbox', 'weekly', 0.7),
    ...getAllToolSlugs().map((slug) => page(`/toolbox/${slug}`, 'monthly', 0.6)),
  ];

  // BC-10 (#9220) — portails carrières par tenant. Seules les entreprises
  // ayant AU MOINS une offre publiée sont déclarées : publier une page
  // carrières vide enverrait les robots vers une page sans contenu, ce que
  // Google pénalise. `lastmod` = date de la dernière offre publiée, jamais
  // `now()` — un lastmod qui bouge à chaque requête fait churner le crawl sans
  // qu'aucun contenu n'ait changé.
  const careersPages: MetadataRoute.Sitemap = careersDirectory.map((entry) => ({
    url: `${siteUrl}/${entry.slug}/careers`,
    ...(entry.last_published_at ? { lastModified: new Date(entry.last_published_at) } : {}),
    changeFrequency: 'daily' as const,
    priority: 0.6,
  }));

  // BC-10 (#9245) — pages de DÉTAIL d'offre.
  //
  // Le sitemap déclarait les portails carrières mais pas les offres
  // elles-mêmes : or c'est la page de détail qui porte le JSON-LD
  // `JobPosting` (titre, lieu, salaire, `datePosted`, `validThrough`) que
  // Google Jobs lit pour indexer une annonce. Sans elle au sitemap, les
  // annonces restaient hors du crawl — le portail était visible, les offres
  // non. C'est exactement l'inverse de l'objectif d'un portail d'emploi.
  //
  // Seules les offres du TENANT sont déclarées : une offre agrégée n'a pas de
  // page chez nous (elle renvoie chez le partenaire), donc l'inscrire
  // enverrait les robots vers une URL inexistante.
  // #9357 — BORNÉ ET SOUS BUDGET.
  //
  // Cette boucle fait un appel réseau PAR TENANT : sans borne, un annuaire de
  // 200 entreprises = 200 requêtes, et le sitemap dépasse les 60 s de Next.
  // On plafonne à `MAX_CAREERS_TENANTS` (les portails les plus récents sont
  // ceux qui intéressent le crawl) et chaque appel est borné par `budget()`.
  const MAX_CAREERS_TENANTS = 25;
  const careersJobPages: MetadataRoute.Sitemap = (
    await Promise.all(
      careersDirectory.slice(0, MAX_CAREERS_TENANTS).map(async (entry) => {
        const jobs = await budget(getPublicJobPostings(entry.slug), null, 8_000);

        if (jobs === null) {
          return [];
        }

        return jobs
          .filter((job): job is PublicJobPosting => !isExternalOffer(job))
          .map((job) => ({
            url: `${siteUrl}/${entry.slug}/careers/jobs/${job.id}`,
            ...(job.created_at ? { lastModified: new Date(job.created_at) } : {}),
            changeFrequency: 'weekly' as const,
            priority: 0.7,
          }));
      })
    )
  ).flat();

  if (requestedSurface) {
    const origin = surfaceUrl(requestedSurface);
    const [surfaceRestaurants, surfaceProfiles, surfaceCareers] = await Promise.all([
      requestedSurface.vertical === 'restaurant'
        ? budget(getAllPublicRestaurantSlugs(), [] as string[])
        : Promise.resolve([] as string[]),
      ['retail', 'hospitality', 'trade', 'pharmacy', 'vtc'].includes(requestedSurface.vertical)
        ? budget<MetadataRoute.Sitemap>(collectVerticalProfilePages(origin), [])
        : Promise.resolve([] as MetadataRoute.Sitemap),
      requestedSurface.vertical === 'careers'
        ? budget(
            getPublicCareersDirectory(),
            [] as Awaited<ReturnType<typeof getPublicCareersDirectory>>,
          )
        : Promise.resolve([] as Awaited<ReturnType<typeof getPublicCareersDirectory>>),
    ]);

    const surfaceCareersJobs =
      requestedSurface.vertical === 'careers'
        ? (
            await Promise.all(
              surfaceCareers.slice(0, MAX_CAREERS_TENANTS).map(async (entry) => {
                const jobs = await budget(getPublicJobPostings(entry.slug), null, 8_000);
                if (jobs === null) return [];
                return jobs
                  .filter((job): job is PublicJobPosting => !isExternalOffer(job))
                  .map((job) => ({
                    path: `/emploi/${entry.slug}/offres/${job.id}`,
                    created_at: job.created_at,
                  }));
              }),
            )
          ).flat()
        : [];

    return buildVerticalSitemap(requestedSurface, {
      restaurantSlugs: surfaceRestaurants,
      verticalProfileUrls: surfaceProfiles,
      careersDirectory: surfaceCareers,
      careersJobPaths: surfaceCareersJobs,
    });
  }

  // LEOPARDO LIBRARY — bibliothèque numérique publique (`/library`), indexable
  // et accessible sans authentification. Les slugs viennent du catalogue du
  // module (`getAllResourceSlugs`) : ajouter une ressource publiée l'expose
  // automatiquement au sitemap.
  const libraryPages: MetadataRoute.Sitemap = [
    page('/library', 'weekly', 0.7),
    ...getAllResourceSlugs().map((slug) => page(`/library/${slug}`, 'monthly', 0.6)),
  ];

  const allStatic = [
    ...staticPages,
    ...caseStudyPages,
    ...restaurantPages,
    ...eventPages,
    ...verticalPages,
    ...alternativePages,
    ...toolboxPages,
    ...careersPages,
    ...careersJobPages,
    ...libraryPages,
  ];

  // Blog posts: source réelle = src/modules/vitrine/data/blog (getBlogPosts).
  // Déduplication des slugs toutes locales confondues : un seul entry par slug,
  // le post de la locale par défaut 'fr' gagne (itérée en premier).
  //
  // #2276 / #2904 (régression merge hybride #2469) : le blog est gated par
  // NEXT_PUBLIC_ENABLE_BLOG (blog/layout.tsx → notFound() si off → 404 live).
  // Le sitemap ne doit JAMAIS publier d'URLs /blog/* quand le flag est off,
  // sinon crawl 404 massif. `enableBlog` était relu mais inutilisé.
  // #4467 : l'entrée statique `/blog` (liste) rejoint aussi ce gate — elle
  // répondait 404 quand le flag est off alors que le sitemap la publiait.
  if (enableBlog) {
    const blogIndexPage: MetadataRoute.Sitemap = [page('/business/blog', 'weekly', 0.7)];
    const postsBySlug = new Map<string, BlogPost>();
    for (const locale of locales) {
      for (const post of getBlogPosts(locale)) {
        if (!postsBySlug.has(post.slug)) {
          postsBySlug.set(post.slug, post);
        }
      }
    }

    const blogPages: MetadataRoute.Sitemap = [...postsBySlug.values()].map((post) => ({
      url: `${siteUrl}/business/blog/${post.slug}`,
      lastModified: post.date ? new Date(post.date) : undefined,
      changeFrequency: 'monthly' as const,
      priority: 0.6,
      alternates: localizedAlternates(`/business/blog/${post.slug}`),
    }));

    return [...allStatic, ...blogIndexPage, ...blogPages];
  }

  return allStatic;
}
