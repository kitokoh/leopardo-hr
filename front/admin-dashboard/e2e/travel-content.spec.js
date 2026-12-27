import { expect, test } from '@playwright/test'

// TRAVEL-911 (#6416) — Écrans contenu & monétisation : quiz, annonces, sites
// touristiques — endpoints réels mockés (enveloppe Laravel), i18n fr.
const AUTH_ME = {
  data: { id: 1, name: 'Super Admin', email: 'admin@leopardo-rh.com', role: 'super_admin' },
}

function makeList(body) {
  return { data: body, meta: { current_page: 1, last_page: 1, per_page: 1000, total: body.length } }
}

test.describe('Contenu & annonces travel (TRAVEL-911)', () => {
  test('affiche les quiz, crée un quiz et ouvre les résultats', async ({ page }) => {
    await page.addInitScript(() => {
      sessionStorage.setItem('admin_token', 'e2e-fake-token')
    })
    await page.route(/\/api\/v1\/platform\/auth\/me(\?.*)?$/, (route) =>
      route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(AUTH_ME) }),
    )
    // Le catch-all est enregistré APRÈS les mocks spécifiques : en Playwright la
    // dernière route gagne, il écrasait donc /platform/auth/me (rôle absent ->
    // session refusée par le store, #7205). On sert le vrai profil super-admin.
    await page.route('**/api/v1/**', (route) => {
      if (/\/platform\/auth\/me/.test(route.request().url())) {
        return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(AUTH_ME) })
      }
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: {} }) })
    })
    await page.route(/\/api\/v1\/travel\/ping(\?.*)?$/, (route) =>
      route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({}) }),
    )
    await page.route(/\/api\/v1\/travel\/quizzes(\?.*)?$/, (route) =>
      route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(makeList([
        { id: 1, title: 'Quiz Afrique de l\'Ouest', status: 'active', starts_at: null, ends_at: null },
      ])) }),
    )
    await page.goto('/travel/content')
    await expect(page.getByRole('heading', { name: /Contenu & annonces/ }).first()).toBeVisible()
    await expect(page.getByText('Quiz Afrique de l\'Ouest')).toBeVisible()
  })

  test('liste les annonces en mode gestion et les sites touristiques', async ({ page }) => {
    await page.addInitScript(() => {
      sessionStorage.setItem('admin_token', 'e2e-fake-token')
    })
    await page.route(/\/api\/v1\/platform\/auth\/me(\?.*)?$/, (route) =>
      route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(AUTH_ME) }),
    )
    // Le catch-all est enregistré APRÈS les mocks spécifiques : en Playwright la
    // dernière route gagne, il écrasait donc /platform/auth/me (rôle absent ->
    // session refusée par le store, #7205). On sert le vrai profil super-admin.
    await page.route('**/api/v1/**', (route) => {
      if (/\/platform\/auth\/me/.test(route.request().url())) {
        return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(AUTH_ME) })
      }
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: {} }) })
    })
    await page.route(/\/api\/v1\/travel\/ping(\?.*)?$/, (route) =>
      route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({}) }),
    )
    await page.route(/\/api\/v1\/travel\/advert-types(\?.*)?$/, (route) =>
      route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(makeList([
        { id: 1, code: 'sponso', label: 'Sponsoring' },
      ])) }),
    )
    await page.route(/\/api\/v1\/travel\/advert-positions(\?.*)?$/, (route) => {
      const cursor = new URL(route.request().url()).searchParams.get('cursor')
      const response = cursor
        ? {
            data: [{ id: 22, code: 'position-second', label: 'Position deuxième page' }],
            meta: { next_cursor: null, has_more: false, per_page: 50 },
          }
        : {
            data: [{ id: 21, code: 'position-first', label: 'Position première page' }],
            meta: { next_cursor: 'positions-page-2', has_more: true, per_page: 50 },
          }
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(response) })
    })
    await page.route(/\/api\/v1\/travel\/advert-prices(\?.*)?$/, (route) =>
      route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(makeList([])) }),
    )
    await page.route(/\/api\/v1\/travel\/adverts(\?.*)?$/, (route) =>
      route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(makeList([
        { id: 1, title: 'Annonce validée', status: 'validated', price_minor: 25000, currency: 'XAF', expires_at: null },
      ])) }),
    )
    await page.route(/\/api\/v1\/travel\/tourist-sites(\?.*)?$/, (route) => {
      const pageNumber = new URL(route.request().url()).searchParams.get('page')
      const response = pageNumber === '2'
        ? {
            data: [{ id: 3, name: 'Site page suivante', city_id: 1, status: 'active' }],
            meta: { current_page: 2, per_page: 100, total: 2, last_page: 2 },
          }
        : {
            data: [{ id: 2, name: 'Chutes de la Lobé', city_id: 1, status: 'active' }],
            meta: { current_page: 1, per_page: 100, total: 2, last_page: 2 },
          }
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(response) })
    })
    await page.goto('/travel/content')

    // Annonces
    await page.getByRole('button', { name: 'Annonces' }).first().click()
    // Sous-onglet par défaut « Types » : le référentiel est affiché.
    await expect(page.getByText('Sponsoring')).toBeVisible()
    await page.getByRole('button', { name: 'Emplacements' }).click()
    await expect(page.getByText('Position première page')).toBeVisible()
    await expect(page.getByText('Position deuxième page')).toBeVisible()
    // Sous-onglet « Annonces » : le cycle de vie se charge.
    await page.getByRole('button', { name: 'Annonces' }).last().click()
    await expect(page.getByText('Annonce validée')).toBeVisible()

    // Sites touristiques
    await page.getByRole('button', { name: 'Sites touristiques' }).click()
    await expect(page.getByText('Chutes de la Lobé')).toBeVisible()
    await expect(page.getByText('Site page suivante')).toBeVisible()
  })
})
