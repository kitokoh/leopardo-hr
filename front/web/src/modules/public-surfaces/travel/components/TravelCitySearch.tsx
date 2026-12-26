import { getSurfaceDiscoveryCopy } from '../../copy/discovery-copy';
import { getSurfaceCopy } from '../../copy/surfaces-copy';
import type { SurfaceIdentity } from '../../kernel/domain/surface-identity';
import styles from './TravelSurface.module.css';
import type { TravelSurfaceResult } from '../application/load-travel-surface';

export function TravelCitySearch({ identity, locale, result }: {
  identity: SurfaceIdentity;
  locale?: string;
  result: TravelSurfaceResult;
}) {
  const { cities, originCityId, destinationCityId, failed } = result;
  const { shared, travelCity: filters } = getSurfaceCopy(locale);
  const labels = getSurfaceDiscoveryCopy('travel', locale);
  const cityFields = [
    { name: 'origin_city_id', label: labels.origin, value: originCityId },
    { name: 'destination_city_id', label: labels.destination, value: destinationCityId },
  ];

  if (cities.length === 0) {
    return failed ? null : <p className={styles.emptyCityList}>{filters.none}</p>;
  }

  return (
    <section className={styles.searchPanel} aria-labelledby="travel-search-title">
      <h2 className={styles.searchTitle} id="travel-search-title">{labels.action}</h2>
      <form
        role="search"
        action={identity.basePath}
        method="get"
        data-surface-search=""
        className={styles.searchForm}
      >
        {locale ? <input type="hidden" name="lang" value={locale} /> : null}
        {cityFields.map(({ name, label, value }) => (
          <label className={styles.field} key={name}>
            <span className={styles.fieldLabel}>{label}</span>
            <select className={styles.select} name={name} defaultValue={value ?? ''}>
              <option value="">{filters.all}</option>
              {cities.map((city) => (
                <option key={city.id} value={city.id}>
                  {[city.name, city.region, city.country_iso2].filter(Boolean).join(' · ')}
                </option>
              ))}
            </select>
          </label>
        ))}
        <button className={styles.submit} type="submit">{shared.searchSubmit}</button>
        {originCityId || destinationCityId || result.invalidSelection ? (
          <a
            className={styles.reset}
            href={locale ? `${identity.basePath}?lang=${encodeURIComponent(locale)}` : identity.basePath}
          >
            {shared.searchReset}
          </a>
        ) : null}
      </form>
    </section>
  );
}
