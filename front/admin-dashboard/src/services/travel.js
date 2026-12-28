import api from '@/services/api'

/**
 * Client API de la verticale TravelAgency (BC-24 TRAVEL).
 *
 * Tous les appels passent par l'instance axios partagée (`/api/v1`),
 * endpoints réels `/travel/*` — aucun mock (convention TRAVEL-041).
 * L'enveloppe Laravel `{data, meta}` est normalisée par les helpers
 * `travelList` / `travelItem`.
 */

/** Extrait la liste paginée Laravel (data.items ou data). */
export function travelList(response) {
  const payload = response?.data ?? response ?? {}
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload.data)) return payload.data
  if (payload.data && Array.isArray(payload.data.data)) return payload.data.data
  if (payload.data && Array.isArray(payload.data.items)) return payload.data.items
  return []
}

/** Extrait la méta de pagination Laravel, si présente. */
export function travelMeta(response) {
  const payload = response?.data ?? response ?? {}
  if (Array.isArray(payload)) return response?.meta ?? {}
  const inner = payload.data && !Array.isArray(payload.data) ? payload.data : payload
  return inner?.meta ?? inner?.pagination ?? payload?.meta ?? response?.meta ?? {}
}

/**
 * Charge toutes les pages Laravel d'une liste dont chaque réponse est bornée.
 * Le dashboard conserve un tableau complet pour ses filtres et tableaux locaux.
 */
async function collectAllTravelPages(fetchPage, resource) {
  const rows = []
  let page = 1
  let lastPage = 1

  while (page <= lastPage) {
    const response = await fetchPage(page)
    rows.push(...travelList(response))

    const reportedLastPage = travelMeta(response).last_page
    if (reportedLastPage !== undefined) {
      const parsedLastPage = Number(reportedLastPage)
      if (!Number.isInteger(parsedLastPage) || parsedLastPage < page) {
        throw new Error(`La pagination de ${resource} a renvoyé une dernière page invalide.`)
      }
      lastPage = parsedLastPage
    }

    page += 1
  }

  return rows
}

export function listAllTravelPages(resource, params = {}) {
  return collectAllTravelPages(
    (page) => listTravel(resource, { ...params, page, per_page: 100 }),
    resource,
  )
}

/** Load every bounded page of a Travel subresource. */
export function listAllTravelSubPages(resource, id, sub, params = {}) {
  return collectAllTravelPages(
    (page) => listTravelSub(resource, id, sub, { ...params, page, per_page: 100 }),
    `${resource}/${id}/${sub}`,
  )
}

/** Extrait un objet unique (enveloppe {data: {...}}). */
export function travelItem(response) {
  const payload = response?.data ?? response ?? {}
  return payload.data ?? payload
}

/** GET /travel/{resource} — liste (pagination + filtres). */
export function listTravel(resource, params = {}) {
  return api.get(`/travel/${resource}`, { params })
}

/** GET /travel/{resource}/{id}. */
export function getTravel(resource, id) {
  return api.get(`/travel/${resource}/${id}`)
}

/** POST /travel/{resource}. */
export function createTravel(resource, payload) {
  return api.post(`/travel/${resource}`, payload)
}

/** PUT /travel/{resource}/{id}. */
export function updateTravel(resource, id, payload) {
  return api.put(`/travel/${resource}/${id}`, payload)
}

/** DELETE /travel/{resource}/{id}. */
export function deleteTravel(resource, id) {
  return api.delete(`/travel/${resource}/${id}`)
}

/** POST /travel/{resource}/{id}/{action} (publish, cancel, confirm, ...). */
export function travelAction(resource, id, action, payload = {}) {
  return api.post(`/travel/${resource}/${id}/${action}`, payload)
}

/** GET /travel/{resource}/{id}/{action} (ex. billet PDF → URL signée). */
export function travelGetAction(resource, id, action, params = {}) {
  return api.get(`/travel/${resource}/${id}/${action}`, { params })
}

/** POST sous-ressource : /travel/{resource}/{id}/{sub}. */
export function createTravelSub(resource, id, sub, payload = {}) {
  return api.post(`/travel/${resource}/${id}/${sub}`, payload)
}

/** GET sous-ressource : /travel/{resource}/{id}/{sub}. */
export function listTravelSub(resource, id, sub, params = {}) {
  return api.get(`/travel/${resource}/${id}/${sub}`, { params })
}

/** PUT sous-ressource : /travel/{resource}/{id}/{sub}/{subId}. */
export function updateTravelSub(resource, id, sub, subId, payload) {
  return api.put(`/travel/${resource}/${id}/${sub}/${subId}`, payload)
}

/** DELETE sous-ressource : /travel/{resource}/{id}/{sub}/{subId}. */
export function deleteTravelSub(resource, id, sub, subId) {
  return api.delete(`/travel/${resource}/${id}/${sub}/${subId}`)
}

// Allowlist API : App\Support\SupportedCurrencies, dérivée de CountryDefaults.
// Exposants API : App\Support\Money::exponentFor (2 par défaut, sauf XAF/XOF/TND).
const TRAVEL_CURRENCY_EXPONENTS = {
  AED: 2,
  CAD: 2,
  DZD: 2,
  EUR: 2,
  GBP: 2,
  GHS: 2,
  KES: 2,
  MAD: 2,
  NGN: 2,
  SAR: 2,
  TND: 3,
  TRY: 2,
  USD: 2,
  XAF: 0,
  XOF: 0,
}

const TRAVEL_LOCALE_TAGS = {
  ar: 'ar',
  en: 'en-GB',
  fr: 'fr-FR',
  tr: 'tr-TR',
}

/** Formate les unités mineures sans échelle par défaut pour une devise inconnue. */
export function formatMinor(amount, currency, locale = 'fr') {
  if (amount === null || amount === undefined) return null

  const minor = typeof amount === 'number'
    ? amount
    : typeof amount === 'string' && amount.trim() !== ''
      ? Number(amount)
      : Number.NaN
  const code = typeof currency === 'string' ? currency.trim().toUpperCase() : ''
  const exponent = TRAVEL_CURRENCY_EXPONENTS[code]
  if (!Number.isSafeInteger(minor) || !Object.hasOwn(TRAVEL_CURRENCY_EXPONENTS, code)) return null

  const localeKey = String(locale).toLowerCase().split('-')[0]
  const localeTag = TRAVEL_LOCALE_TAGS[localeKey] || TRAVEL_LOCALE_TAGS.fr
  const value = minor / 10 ** exponent

  try {
    return `${new Intl.NumberFormat(localeTag, {
      minimumFractionDigits: exponent,
      maximumFractionDigits: exponent,
    }).format(value)} ${code}`
  } catch {
    return `${value.toFixed(exponent)} ${code}`
  }
}

// ── Contenu & monétisation (TRAVEL-911/#6416) ──────────────────────────────
// Quiz, annonces payantes (référentiels + cycle de vie), sites touristiques.
// Les endpoints existent côté backend (TRAVEL-904..909) — aucun mock.

/** POST /travel/quizzes/{id}/questions — ajout d'une question. */
export function createQuizQuestion(quizId, payload) {
  return api.post(`/travel/quizzes/${quizId}/questions`, payload)
}

/** PUT /travel/quizzes/{quizId}/questions/{questionId}. */
export function updateQuizQuestion(quizId, questionId, payload) {
  return api.put(`/travel/quizzes/${quizId}/questions/${questionId}`, payload)
}

/** DELETE /travel/quizzes/{quizId}/questions/{questionId}. */
export function deleteQuizQuestion(quizId, questionId) {
  return api.delete(`/travel/quizzes/${quizId}/questions/${questionId}`)
}

/** POST /travel/quizzes/{id}/participate — participation (score serveur). */
export function participateQuiz(quizId, answers) {
  return api.post(`/travel/quizzes/${quizId}/participate`, { answers })
}

/** GET /travel/quizzes/{id}/participations — résultats (travel.manage). */
export function quizParticipations(quizId) {
  return api.get(`/travel/quizzes/${quizId}/participations`)
}

/** POST /travel/adverts/{id}/pay — paiement d'une annonce. */
export function payAdvert(id, payload) {
  return api.post(`/travel/adverts/${id}/pay`, payload)
}

/** POST /travel/adverts/{id}/validate — validation/rejet (travel.manage). */
export function validateAdvert(id, payload) {
  return api.post(`/travel/adverts/${id}/validate`, payload)
}

/** POST /travel/adverts/{id}/renew — renouvellement payé. */
export function renewAdvert(id, payload) {
  return api.post(`/travel/adverts/${id}/renew`, payload)
}

/**
 * GET /travel/advert-types|advert-positions|advert-prices.
 * Suit chaque curseur pour conserver le catalogue complet côté dashboard tout
 * en gardant chaque réponse API bornée.
 */
export async function listAdvertCatalog(resource) {
  const rows = []
  const seenCursors = new Set()
  let cursor = null

  while (true) {
    const response = await api.get(`/travel/${resource}`, { params: cursor ? { cursor } : {} })
    rows.push(...travelList(response))

    const meta = travelMeta(response)
    const nextCursor = meta.next_cursor || null
    if (!nextCursor) {
      if (meta.has_more === true) {
        throw new Error(`Le catalogue ${resource} annonce une page suivante sans curseur.`)
      }
      break
    }
    if (seenCursors.has(nextCursor)) {
      throw new Error(`Le catalogue ${resource} a renvoyé un curseur répété.`)
    }

    seenCursors.add(nextCursor)
    cursor = nextCursor
  }

  return { data: { data: rows } }
}

/** POST /travel/advert-types|advert-positions (création). */
export function createAdvertCatalog(resource, payload) {
  return api.post(`/travel/${resource}`, payload)
}

/** PUT /travel/advert-types/{id} (mise à jour catalogue). */
export function updateAdvertCatalog(resource, id, payload) {
  return api.put(`/travel/${resource}/${id}`, payload)
}

/** DELETE /travel/advert-types/{id}. */
export function deleteAdvertCatalog(resource, id) {
  return api.delete(`/travel/${resource}/${id}`)
}

/** GET /travel/tourist-sites (filtres city_id/search/status). */
export function listTouristSites(params = {}) {
  return api.get('/travel/tourist-sites', { params })
}

/** POST /travel/contacts/{id}/notify — notification manuelle (TRAVEL-912). */
export function notifyTravelContact(id, payload) {
  return api.post(`/travel/contacts/${id}/notify`, payload)
}
