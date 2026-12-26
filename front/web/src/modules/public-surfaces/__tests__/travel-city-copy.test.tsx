import { renderToStaticMarkup } from 'react-dom/server';
import { getSurfaceCopy } from '../copy/surfaces-copy';
import { TravelCitySearch } from '../travel/components/TravelCitySearch';
import { TRAVEL_SURFACE } from '../travel/identity/travel-identity';
import type { TravelSurfaceResult } from '../travel/application/load-travel-surface';

const expected = {
  fr: ['Tarif non indiqué', 'Toutes les villes desservies', 'Aucune ville proposée pour le moment.', 'La ville demandée ne figure pas dans la liste. Sélectionnez une ville proposée.', 'Voir le trajet'],
  en: ['Price not listed', 'All served cities', 'No cities are currently listed.', 'The requested city is not listed. Select a city from the list.', 'View trip'],
  tr: ['Fiyat belirtilmemiş', 'Hizmet verilen tüm şehirler', 'Şu anda listelenen şehir yok.', 'İstenen şehir listede yok. Listeden bir şehir seçin.', 'Seferi görüntüle'],
  ar: ['السعر غير مذكور', 'جميع المدن المتاحة', 'لا توجد مدن مدرجة حاليًا.', 'المدينة المطلوبة غير مدرجة. اختر مدينة من القائمة.', 'عرض الرحلة'],
};
const result: TravelSurfaceResult = {
  cards: [], failed: false, invalidSelection: false, originCityId: 10,
  cities: [{ id: 10, name: 'Fixture', country_iso2: 'FR', region: null }], pagination: null,
};

test.each(Object.entries(expected))('Voyage catalogue %s contains all four messages and renders locale-safe GET', (locale, words) => {
  const copy = getSurfaceCopy(locale).travelCity;
  expect([copy.noPrice, copy.all, copy.none, copy.invalid]).toEqual(words);
  const html = renderToStaticMarkup(<TravelCitySearch identity={TRAVEL_SURFACE} locale={locale} result={result} />);
  expect(html).toContain(copy.all);
  expect(html).toContain('method="get"');
  expect(html).toContain(`name="lang" value="${locale}"`);
  expect(html).toContain('name="origin_city_id"');
  expect(html).toContain('name="destination_city_id"');
  expect(html).toContain(`href="/billets?lang=${locale}"`);
  const empty = renderToStaticMarkup(<TravelCitySearch identity={TRAVEL_SURFACE} locale={locale} result={{ ...result, cities: [] }} />);
  expect(empty).toContain(copy.none);
});

test('unknown Voyage locale uses the same French catalogue fallback', () => {
  expect(getSurfaceCopy('unknown').travelCity).toEqual(getSurfaceCopy('fr').travelCity);
});
