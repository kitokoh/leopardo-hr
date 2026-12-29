import { surfaceLocaleHref } from '../../kernel/domain/surface-locale-href';
import { getSurfaceDiscoveryCopy, SURFACE_LISTINGS_ID } from '../../copy/discovery-copy';
import Link from 'next/link';

import {
  SurfaceBadge,
  SurfaceCard,
  SurfaceGrid,
  SurfaceDiscoveryHero,
  SurfaceMeta,
  SurfaceNotice,
  SurfacePagination,
  SurfaceSearchBar,
  SurfaceShell,
  SurfaceTenantInvitation,
  type SurfaceIdentity,
} from '../../kernel';
import { getSurfaceCopy } from '../../copy/surfaces-copy';
import type { PharmacySurfaceResult } from '../application/load-pharmacy-surface';

/**
 * Rendu de la vitrine Pharmacie (#9594).
 *
 * ## Composition propre à la verticale
 *
 * La pharmacie est un usage **de proximité et d'urgence** : on ne parcourt pas
 * un catalogue, on cherche l'officine la plus proche et celle qui est de garde.
 * D'où trois choix qui la distinguent des cinq autres vitrines :
 *
 *  1. **La garde est le premier signal**, pas une métadonnée : badge accent en
 *     tête de carte, avant le nom. C'est l'information qui fait choisir.
 *  2. **Grille large** (`min 20rem`) : peu d'officines par écran, lisibilité
 *     maximale — l'inverse du retail dense.
 *  3. **Aucun CTA « Commander »** : la vente en ligne de médicaments est
 *     réglementée. Le provider n'expose que l'action `contact`, et la vitrine
 *     ne promet donc rien de plus.
 *
 * Composant pur : aucun fetch, aucun état. Les trois états (`ready`, `empty`,
 * `unavailable`) sont rendus différemment — une verticale pas encore alimentée
 * ne doit jamais ressembler à une recherche sans résultat.
 */
export function PharmacySurface({
  identity,
  result,
  locale,
  searchParams,
}: {
  identity: SurfaceIdentity;
  result: PharmacySurfaceResult;
  locale?: string;
  /** Filtres actifs, relus depuis l'URL pour pré-remplir la barre de recherche. */
  searchParams?: { q?: string; city?: string };
}) {
  const copy = getSurfaceCopy(locale);
  const shared = copy.shared;

  return (
    <SurfaceShell identity={identity}>
      <SurfaceDiscoveryHero identity={identity} locale={locale} />

      <main id={SURFACE_LISTINGS_ID} tabIndex={-1} style={{ maxWidth: '72rem', margin: '0 auto', padding: '2rem 1.25rem 4rem' }}>
        {/* #9697 — la recherche est le geste premier d'une pharmacie de
            proximité : on cherche une ville, pas un catalogue. */}
        <SurfaceSearchBar
          locale={locale}
          identity={identity}
          basePath={identity.basePath}
          defaultQuery={searchParams?.q}
          defaultCity={searchParams?.city}
          labels={{
            searchLabel: shared.searchLabel,
            searchPlaceholder: shared.searchPlaceholder,
            cityLabel: shared.cityLabel,
            cityPlaceholder: shared.cityPlaceholder,
            searchSubmit: shared.searchSubmit,
            searchReset: shared.searchReset,
          }}
        />

        {result.state === 'unavailable' ? (
          <SurfaceNotice identity={identity} alert>
            {shared.unavailable}
          </SurfaceNotice>
        ) : null}

        {result.state === 'empty' ? (
          <SurfaceNotice identity={identity}>{getSurfaceDiscoveryCopy("pharmacy", locale).empty}</SurfaceNotice>
        ) : null}

        {result.state === 'ready' ? (
          <SurfaceGrid min="20rem">
            {result.cards.map(({ pharmacy, duty }) => (
              <SurfaceCard key={pharmacy.slug} as="li" interactive identity={identity}>
                <Link
                  href={surfaceLocaleHref(`${identity.basePath}/${pharmacy.slug}`, locale)}
                  data-surface-card-link=""
                >
                  {/* La garde passe AVANT le nom : c'est le critère de choix. */}
                  {pharmacy.onDuty ? (
                    <div style={{ marginBottom: '0.4rem' }}>
                      <SurfaceBadge identity={identity} tone="accent">
                        {duty ?? shared.onDuty}
                      </SurfaceBadge>
                    </div>
                  ) : null}

                  <strong
                    style={{
                      fontSize: '1.08rem',
                      lineHeight: 1.25,
                      letterSpacing: '-0.01em',
                      fontWeight: 700,
                      display: 'block',
                    }}
                  >
                    {pharmacy.name}
                  </strong>

                  <SurfaceMeta identity={identity}>
                    {[pharmacy.city, pharmacy.onDuty ? null : duty].filter(Boolean).join(' · ') ||
                      shared.pharmacy}
                  </SurfaceMeta>

                  {pharmacy.description ? (
                    <p
                      style={{
                        margin: '0.35rem 0 0',
                        fontSize: '0.875rem',
                        lineHeight: 1.5,
                        color: identity.palette.muted,
                        display: '-webkit-box',
                        WebkitLineClamp: 2,
                        WebkitBoxOrient: 'vertical',
                        overflow: 'hidden',
                      }}
                    >
                      {pharmacy.description}
                    </p>
                  ) : null}
                </Link>
              </SurfaceCard>
            ))}
          </SurfaceGrid>
        ) : null}

        {result.state === 'ready' ? (
          <SurfacePagination
            locale={locale}
            identity={identity}
            basePath={identity.basePath}
            page={result.page}
            lastPage={result.lastPage}
            searchParams={searchParams}
            labels={{
              previous: shared.previousPage,
              next: shared.nextPage,
              pageOf: shared.pageOf,
            }}
          />
        ) : null}

        <SurfaceTenantInvitation identity={identity} locale={locale} />
      </main>
    </SurfaceShell>
  );
}
