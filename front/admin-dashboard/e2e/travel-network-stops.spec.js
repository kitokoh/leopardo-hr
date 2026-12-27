import { expect, test } from '@playwright/test'

const AUTH_ME = {
  data: { id: 1, name: 'Super Admin', email: 'admin@leopardo-rh.com', role: 'super_admin' },
}

test('charge toutes les pages des étapes de route', async ({ page }) => {
  await page.addInitScript(() => {
    sessionStorage.setItem('admin_token', 'e2e-fake-token')
  })

  await page.route('**/api/v1/**', (route) => {
    const url = new URL(route.request().url())
    const pathname = url.pathname

    if (pathname.endsWith('/platform/auth/me')) {
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(AUTH_ME) })
    }
    if (pathname.endsWith('/travel/ping')) {
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({}) })
    }
    if (pathname.endsWith('/travel/routes/1/stops')) {
      const pageNumber = Number(url.searchParams.get('page') || 1)
      const firstRank = pageNumber === 1 ? 1 : 101
      const count = pageNumber === 1 ? 100 : 1
      const data = Array.from({ length: count }, (_, index) => ({
        id: firstRank + index,
        rank: firstRank + index,
        city_id: firstRank + index,
        is_stopover: true,
        min_duration_min: null,
      }))

      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          data,
          meta: { current_page: pageNumber, last_page: 2, per_page: 100, total: 101 },
        }),
      })
    }
    if (pathname.endsWith('/travel/routes')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          data: [{ id: 1, code: 'DLA-YDE', origin_city_id: 1, destination_city_id: 2, status: 'active' }],
          meta: { current_page: 1, last_page: 1, per_page: 1000, total: 1 },
        }),
      })
    }

    return route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } }),
    })
  })

  await page.goto('/travel/network')
  await expect(page.getByText('DLA-YDE')).toBeVisible()

  const secondPage = page.waitForResponse((response) => {
    const url = new URL(response.url())
    return url.pathname.endsWith('/travel/routes/1/stops') && url.searchParams.get('page') === '2'
  })
  await page.getByRole('button', { name: 'Étapes', exact: true }).click()
  await secondPage
  await expect(page.getByText('Étapes de la route')).toBeVisible()
})
