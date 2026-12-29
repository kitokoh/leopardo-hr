import type { Metadata } from 'next';
import Link from 'next/link';
import {
  ArrowRight,
  ArrowUpRight,
  Building2,
  Car,
  Check,
  Hotel,
  Search,
  Store,
  UtensilsCrossed,
} from 'lucide-react';
import { normalizeLocale } from '@/lib/i18n';
import { SITE_URL } from '@/lib/site-url';
import { getPublicPortalCopy } from '@/modules/public-surfaces/portal/data/copy';
import { getPublicHomeCopy } from '@/modules/public-surfaces/portal/data/home-copy';
import {
  getPublicDiscoveryCategories,
  selectDisplayableCategories,
} from '@/modules/public-surfaces/portal/data/discovery-categories';
import { HomeSearch } from '@/modules/public-surfaces/portal/components/HomeSearch';
import { PublicResumeSearch } from '@/modules/public-surfaces/portal/components/PublicResumeSearch';
import { PublicNearbyDiscover } from '@/modules/public-surfaces/portal/components/PublicNearbyDiscover';
import { PublicBottomNav } from '@/modules/public-surfaces/portal/components/PublicBottomNav';

/**
 * Page d'accueil du PORTAIL GRAND PUBLIC (#9357).
 *
 * ## Ce que cette page remplace
 *
 * Jusqu'ici `/` servait la vitrine commerciale : un visiteur grand public
 * tombait sur un discours B2B (« Business OS », pricing, démo commerciale) et
 * le portail de découverte n'était atteignable qu'en connaissant `/decouvrir`.
 * La vitrine a été déplacée sous `/business` (#9358) ; `/` est désormais la
 * porte d'entrée du grand public.
 *
 * ## Pourquoi elle est rendue côté serveur
 *
 * La copie i18n et les liens sont statiques ; les CATÉGORIES viennent de
 * `GET /public/discovery/categories` (Couloir 16), en best-effort : si l'API
 * est indisponible, la page reste servie sans la rangée de catégories plutôt
 * que de renvoyer une erreur. La recherche pousse vers `/decouvrir`, qui
 * interroge l'API de son côté.
 *
 * ## Règle de vérité
 *
 * Aucune catégorie n'est codée en dur : la liste affichée est exactement
 * `selectDisplayableCategories()` — `visible === true` ET au moins une Page
 * publiée. Une catégorie vide n'apparaît jamais.
 *
 * ## Design
 *
 * - Thème clair/sombre (le portail est la seule surface bi-thème du produit).
 * - Animations d'apparition en CSS pur, désactivées sous
 *   `prefers-reduced-motion: reduce` (voir `globals.css`).
 * - Aucun `<main>` : le layout racine en fournit un.
 */

interface HomePageProps {
  searchParams: Promise<{ lang?: string }>;
}

export async function generateMetadata({ searchParams }: HomePageProps): Promise<Metadata> {
  const { lang } = await searchParams;
  const locale = normalizeLocale(lang ?? '');
  const copy = getPublicHomeCopy(locale);

  return {
    title: copy.meta.title,
    description: copy.meta.description,
    alternates: {
      canonical: SITE_URL,
      languages: {
        fr: SITE_URL,
        en: `${SITE_URL}/?lang=en`,
        tr: `${SITE_URL}/?lang=tr`,
        ar: `${SITE_URL}/?lang=ar`,
        'x-default': SITE_URL,
      },
    },
    robots: { index: true, follow: true },
    openGraph: {
      title: copy.meta.title,
      description: copy.meta.description,
      type: 'website',
      url: SITE_URL,
    },
  };
}

/** Accès direct par verticale — miroir exact des annuaires réellement servis. */
const VERTICALS = [
  { href: '/restaurants', icon: UtensilsCrossed, key: 'restaurants' },
  { href: '/boutiques', icon: Store, key: 'shops' },
  { href: '/operateurs', icon: Car, key: 'operators' },
  { href: '/entreprises', icon: Building2, key: 'companies' },
  { href: '/stay', icon: Hotel, key: 'stays' },
] as const;

export default async function PublicHomePage({ searchParams }: HomePageProps) {
  const { lang } = await searchParams;
  const locale = normalizeLocale(lang ?? '');
  const copy = getPublicHomeCopy(locale);
  const chrome = getPublicPortalCopy(locale).chrome;

  // Best-effort : `null` = API indisponible, `[]` = aucune catégorie visible.
  // Les deux rendent la même chose ici (pas de rangée), mais la distinction
  // reste utile si l'on veut plus tard afficher un état dégradé explicite.
  const categoriesPayload = await getPublicDiscoveryCategories();
  const categories = selectDisplayableCategories(categoriesPayload?.categories ?? []);

  return (
    <div className="relative overflow-hidden">
      {/* Halo décoratif — purement visuel, masqué aux lecteurs d'écran. */}
      <div
        aria-hidden
        className="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[520px] bg-[radial-gradient(60%_60%_at_50%_0%,rgba(16,185,129,0.16),transparent_70%)] dark:bg-[radial-gradient(60%_60%_at_50%_0%,rgba(16,185,129,0.22),transparent_70%)]"
      />

      {/* ─────────────── HERO ─────────────── */}
      <section className="mx-auto max-w-6xl px-4 pb-16 pt-12 sm:px-6 sm:pt-16 lg:pb-20 lg:pt-20">
        <div className="grid gap-10 lg:grid-cols-[minmax(0,1.15fr)_minmax(19rem,0.85fr)] lg:items-center lg:gap-12">
          <div>
            <p className="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
              <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden />
              {copy.hero.eyebrow}
            </p>

            <h1 className="mt-5 max-w-3xl text-4xl font-black leading-[1.05] tracking-tight text-slate-950 sm:text-5xl lg:text-6xl dark:text-white">
              {copy.hero.title}{' '}
              <span className="bg-gradient-to-r from-emerald-600 to-teal-500 bg-clip-text text-transparent dark:from-emerald-400 dark:to-teal-300">
                {copy.hero.titleAccent}
              </span>
            </h1>

            <p className="mt-5 max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg dark:text-slate-300">
              {copy.hero.subtitle}
            </p>

            <HomeSearch
              copy={copy.hero}
              filtersCopy={copy.filters}
              categories={categories}
              // Aucun provider n'expose aujourd'hui d'horaires publics dans le
              // contrat de découverte : le filtre « Ouvert maintenant » reste donc
              // masqué. Le jour où `opening_hours` entre dans le DTO, il suffit de
              // dériver ce booléen des items — aucun autre changement d'UI.
              hasOpeningHours={false}
            />

            <div className="mt-5 flex flex-wrap items-center gap-x-3 gap-y-2">
              <Link
                href="/decouvrir"
                className="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-800 transition-colors hover:border-slate-400 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-white/15 dark:bg-white/5 dark:text-white dark:hover:bg-white/10"
              >
                <Search className="h-4 w-4" aria-hidden />
                {copy.hero.exploreCta}
              </Link>

              <span className="text-sm text-slate-500 dark:text-slate-400">
                {copy.hero.businessHint}
              </span>
              <Link
                href="/business"
                className="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-emerald-700 underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:text-emerald-400"
              >
                {copy.hero.businessCta}
                <ArrowUpRight className="h-3.5 w-3.5" aria-hidden />
              </Link>
            </div>
          </div>

          <nav
            aria-labelledby="home-verticals"
            className="relative overflow-hidden rounded-3xl border border-slate-200 bg-white/90 p-5 shadow-[0_24px_70px_-44px_rgba(15,23,42,0.32)] backdrop-blur sm:p-6 dark:border-white/10 dark:bg-slate-900/80"
          >
            <div
              aria-hidden
              className="pointer-events-none absolute -right-16 -top-20 h-48 w-48 rounded-full bg-emerald-400/10 blur-3xl"
            />
            <div className="relative">
              <h2
                id="home-verticals"
                className="text-lg font-black tracking-tight text-slate-950 dark:text-white"
              >
                {copy.verticals.title}
              </h2>
              <p className="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                {copy.verticals.subtitle}
              </p>

              <ul className="mt-5 grid grid-cols-2 gap-3">
                {VERTICALS.map(({ href, icon: Icon, key }) => (
                  <li key={href}>
                    <Link
                      href={href}
                      className="group flex min-h-28 flex-col items-start justify-between rounded-2xl border border-slate-200 bg-slate-50/80 p-3.5 transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-emerald-50/70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-white/10 dark:bg-white/[0.035] dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/[0.08]"
                    >
                      <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                        <Icon className="h-4 w-4" aria-hidden />
                      </span>
                      <span className="mt-3 text-sm font-bold text-slate-900 dark:text-white">
                        {chrome[key]}
                      </span>
                      <span className="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                        {copy.verticals.cta}
                        <ArrowUpRight
                          className="h-3 w-3 transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5"
                          aria-hidden
                        />
                      </span>
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          </nav>
        </div>
      </section>

      {/* REPRENDRE OÙ VOUS ÉTIEZ (point F) — rendu uniquement si un
          historique local réel existe : le composant lit `readLastSearch()`
          après montage et rend `null` sinon. */}
      <PublicResumeSearch copy={copy.resume} />

      {/* GARANTIES */}
      <section aria-labelledby="home-trust" className="border-y border-slate-200 bg-white dark:border-white/10 dark:bg-white/[0.02]">
        <div className="mx-auto max-w-6xl px-4 py-12 sm:px-6">
          <h2 id="home-trust" className="sr-only">
            {copy.trust.title}
          </h2>
          <ul className="grid gap-6 sm:grid-cols-3">
            {copy.trust.items.map((item) => (
              <li key={item.title} className="flex gap-3">
                <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                  <Check className="h-3.5 w-3.5" aria-hidden />
                </span>
                <div>
                  <p className="text-sm font-bold text-slate-900 dark:text-white">{item.title}</p>
                  <p className="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                    {item.body}
                  </p>
                </div>
              </li>
            ))}
          </ul>
        </div>
      </section>

      {/* À DÉCOUVRIR PRÈS DE VOUS (point G) — source `GET /public/discover`.
          Aucune fiche ⇒ section absente. Actions issues de `supportedActions()`. */}
      <PublicNearbyDiscover copy={copy.nearby} />

      {/* COMMENT ÇA MARCHE */}
      <section aria-labelledby="home-how" className="border-t border-slate-200 bg-white dark:border-white/10 dark:bg-white/[0.02]">
        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
          <h2 id="home-how" className="text-2xl font-black tracking-tight text-slate-950 sm:text-3xl dark:text-white">
            {copy.how.title}
          </h2>
          <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">{copy.how.subtitle}</p>

          <ol className="mt-8 grid gap-5 sm:grid-cols-3">
            {copy.how.steps.map((step, index) => (
              <li
                key={step.title}
                className="rounded-2xl border border-slate-200 bg-slate-50/60 p-5 dark:border-white/10 dark:bg-white/[0.03]"
              >
                <span className="inline-flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-xs font-black text-white dark:bg-white dark:text-slate-900">
                  {index + 1}
                </span>
                <h3 className="mt-3 text-sm font-bold text-slate-900 dark:text-white">{step.title}</h3>
                <p className="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                  {step.body}
                </p>
              </li>
            ))}
          </ol>
        </div>
      </section>

      {/* CTA BUSINESS */}
      <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        <div className="relative overflow-hidden rounded-3xl bg-slate-950 px-6 py-10 text-white sm:px-10 sm:py-12">
          <div
            aria-hidden
            className="pointer-events-none absolute -right-24 -top-24 h-64 w-64 rounded-full bg-emerald-500/20 blur-3xl"
          />
          <h2 className="max-w-xl text-2xl font-black tracking-tight sm:text-3xl">
            {copy.business.title}
          </h2>
          <p className="mt-3 max-w-2xl text-sm leading-relaxed text-slate-300">
            {copy.business.body}
          </p>
          <div className="mt-6 flex flex-wrap items-center gap-3">
            <Link
              href="/business"
              className="inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-5 py-2.5 text-sm font-bold text-slate-950 transition-colors hover:bg-emerald-400"
            >
              {copy.business.cta}
              <ArrowRight className="h-4 w-4" aria-hidden />
            </Link>
            <Link
              href="/business/pricing"
              className="inline-flex items-center gap-2 rounded-xl border border-white/20 px-5 py-2.5 text-sm font-bold text-white transition-colors hover:bg-white/10"
            >
              {copy.business.secondaryCta}
            </Link>
          </div>
        </div>
      </section>

      {/* NAVIGATION BASSE MOBILE (point I) — quatre onglets, uniquement des
          routes réellement servies. Compteur de non-lus à 0 : la home est
          publique et anonyme, elle n'interroge pas `/public/conversations`
          (qui exige `auth:user_api`). Le compteur réel vit dans l'espace
          connecté. */}
      <PublicBottomNav copy={copy.tabs} unreadCount={0} />

      {/* Réserve la hauteur de la barre basse sur mobile. */}
      <div aria-hidden className="h-16 md:hidden" />
    </div>
  );
}
