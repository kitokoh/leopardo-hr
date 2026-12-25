import type { CSSProperties } from 'react';
import { getSurfaceDiscoveryCopy } from '../../copy/discovery-copy';
import { getSurfaceCopy } from '../../copy/surfaces-copy';
import type { SurfaceIdentity } from '../../kernel/domain/surface-identity';
import type { TravelSurfaceResult } from '../application/load-travel-surface';

export function TravelCitySearch({ identity, locale, result }: {
  identity: SurfaceIdentity;
  locale?: string;
  result: TravelSurfaceResult;
}) {
  const { cities, originCityId, destinationCityId, failed } = result;
  const { shared, travelCity: filters } = getSurfaceCopy(locale);
  const labels = getSurfaceDiscoveryCopy('travel', locale);
  const { palette } = identity;
  const field: CSSProperties = { minWidth: 0, minHeight: '44px', padding: '0.6rem', borderRadius: '0.65rem', border: `1px solid ${palette.muted}66`, color: palette.onSurface, background: palette.surface };
  const cityFields = [
    { name: 'origin_city_id', label: labels.origin, value: originCityId },
    { name: 'destination_city_id', label: labels.destination, value: destinationCityId },
  ];
  if (cities.length === 0) return failed ? null : <p style={{ marginBottom: '1rem' }}>{filters.none}</p>;

  return (
    <form role="search" action={identity.basePath} method="get" data-surface-search=""
      style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'flex-end', gap: '0.75rem', marginBottom: '1.5rem' }}>
      {locale ? <input type="hidden" name="lang" value={locale} /> : null}
      {cityFields.map(({ name, label, value }) => (
        <label key={name} style={{ display: 'grid', gap: '0.35rem', flex: '1 1 14rem', minWidth: 0 }}>
          <span style={{ fontWeight: 700 }}>{label}</span>
          <select name={name} defaultValue={value ?? ''} style={field}>
            <option value="">{filters.all}</option>
            {cities.map((city) => (
              <option key={city.id} value={city.id}>
                {[city.name, city.region, city.country_iso2].filter(Boolean).join(' · ')}
              </option>
            ))}
          </select>
        </label>
      ))}
      <button type="submit" style={{ ...field, background: palette.primary, color: palette.onPrimary, fontWeight: 700, paddingInline: '1.15rem' }}>
        {shared.searchSubmit}
      </button>
      {originCityId || destinationCityId || result.invalidSelection ? (
        <a href={locale ? `${identity.basePath}?lang=${encodeURIComponent(locale)}` : identity.basePath}>
          {shared.searchReset}
        </a>
      ) : null}
    </form>
  );
}
