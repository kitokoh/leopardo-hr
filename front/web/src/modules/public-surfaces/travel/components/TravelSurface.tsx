import Link from 'next/link';
import { getSurfaceDiscoveryCopy, SURFACE_LISTINGS_ID } from '../../copy/discovery-copy';
import { surfaceLocaleHref } from '../../kernel/domain/surface-locale-href';
import {
  SurfaceBadge,
  SurfaceDiscoveryHero,
  SurfaceNotice,
  SurfacePagination,
  SurfaceShell,
  SurfaceTenantInvitation,
  type SurfaceIdentity,
} from '../../kernel';
import { getSurfaceCopy } from '../../copy/surfaces-copy';
import type { TravelSurfaceResult } from '../application/load-travel-surface';
import { TravelCitySearch } from './TravelCitySearch';
import { hasRoute, tripRoute } from '../domain/trip';
import styles from './TravelSurface.module.css';

/**
 * Public Gvoyage trip search. The shared public layout owns navigation and
 * legal/footer chrome; this component owns only the travel discovery content.
 */
export function TravelSurface({
  identity,
  result,
  locale,
}: {
  identity: SurfaceIdentity;
  result: TravelSurfaceResult;
  locale?: string;
}) {
  const copy = getSurfaceCopy(locale);
  const shared = copy.shared;
  const { cards, failed, invalidSelection, pagination } = result;
  const discovery = getSurfaceDiscoveryCopy('travel', locale);
  const cityCopy = copy.travelCity;
  const originName = result.cities.find((city) => city.id === result.originCityId)?.name;
  const destinationName = result.cities.find((city) => city.id === result.destinationCityId)?.name;
  const selectedRoute = [
    originName ? `${discovery.origin}: ${originName}` : null,
    destinationName ? `${discovery.destination}: ${destinationName}` : null,
  ].filter(Boolean).join(' · ');

  return (
    <SurfaceShell identity={identity}>
      <SurfaceDiscoveryHero identity={identity} locale={locale} />

      <main
        className={styles.content}
        id={SURFACE_LISTINGS_ID}
        tabIndex={-1}
        aria-labelledby="travel-results-title"
      >
        <TravelCitySearch identity={identity} locale={locale} result={result} />

        <div className={styles.results}>
          <h2 className={styles.resultsHeading} id="travel-results-title">{cityCopy.results}</h2>
          {selectedRoute ? <p className={styles.routeSummary} dir="auto">{selectedRoute}</p> : null}

          {invalidSelection ? (
            <SurfaceNotice identity={identity} alert>{cityCopy.invalid}</SurfaceNotice>
          ) : null}
          {failed ? (
            <SurfaceNotice identity={identity} alert>{shared.unavailable}</SurfaceNotice>
          ) : null}

          {!failed && !invalidSelection && cards.length === 0 ? (
            <SurfaceNotice identity={identity}>{discovery.empty}</SurfaceNotice>
          ) : null}

          {!failed && !invalidSelection && cards.length > 0 ? (
            <ul className={styles.tripList}>
              {cards.map(({ trip, priceLabel, seats, bookable }) => (
                <li className={styles.tripCard} key={trip.reference}>
                  <div className={styles.tripMain}>
                    <strong
                      className={styles.route}
                      aria-label={hasRoute(trip) ? tripRoute(trip) : shared.trip}
                    >
                      <span dir="auto">{trip.origin || shared.trip}</span>
                      {hasRoute(trip) ? <span className={styles.routeArrow} aria-hidden="true">→</span> : null}
                      {hasRoute(trip) ? <span dir="auto">{trip.destination}</span> : null}
                    </strong>
                    <p className={styles.schedule}>
                      {trip.departureAt ? <time dateTime={trip.departureAt.replace(' ', 'T')}>{trip.departureAt}</time> : shared.scheduleTbc}
                      {trip.arrivalAt ? <> · <time dateTime={trip.arrivalAt.replace(' ', 'T')}>{trip.arrivalAt}</time></> : null}
                      {seats ? <> · {seats}</> : null}
                    </p>
                  </div>

                  <div className={styles.tripAside}>
                    <strong className={styles.price}>{priceLabel ?? cityCopy.noPrice}</strong>
                    {trip.seatsAvailable !== null ? (
                      <SurfaceBadge identity={identity} tone={bookable ? 'accent' : 'neutral'}>
                        {bookable ? shared.bookable : shared.soldOut}
                      </SurfaceBadge>
                    ) : null}
                    <Link
                      className={styles.tripLink}
                      href={surfaceLocaleHref(`${identity.basePath}/${encodeURIComponent(trip.reference)}`, locale)}
                    >
                      {cityCopy.viewTrip}
                    </Link>
                  </div>
                </li>
              ))}
            </ul>
          ) : null}

          {!failed && !invalidSelection && pagination ? (
            <SurfacePagination
              identity={identity}
              basePath={identity.basePath}
              page={pagination.currentPage}
              lastPage={pagination.lastPage}
              locale={locale}
              searchParams={{
                origin_city_id: result.originCityId === undefined ? undefined : String(result.originCityId),
                destination_city_id: result.destinationCityId === undefined ? undefined : String(result.destinationCityId),
              }}
              labels={{ previous: shared.previousPage, next: shared.nextPage, pageOf: shared.pageOf }}
            />
          ) : null}
        </div>

        <SurfaceTenantInvitation identity={identity} locale={locale} />
      </main>
    </SurfaceShell>
  );
}
