import { expect, test } from '@playwright/test'

const AUTH_ME = {
  data: { id: 1, name: 'Super Admin', email: 'admin@leopardo-rh.com', role: 'super_admin' },
}

test('charge toutes les pages de chambres d’un hôtel', async ({ page }) => {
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
    if (pathname.endsWith('/travel/hotels/1/rooms')) {
      const pageNumber = Number(url.searchParams.get('page') || 1)
      const firstNumber = pageNumber === 1 ? 1 : 101
      const count = pageNumber === 1 ? 100 : 1
      const data = Array.from({ length: count }, (_, index) => ({
        id: firstNumber + index,
        hotel_id: 1,
        room_number: `R-${String(firstNumber + index).padStart(3, '0')}`,
        capacity: 2,
        room_type: 'double',
        price_per_night_minor: 15000,
        currency: 'XAF',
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
    if (pathname.endsWith('/travel/hotels')) {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          data: [{ id: 1, name: 'Hôtel Test', city_id: 1, classification: 3, status: 'active' }],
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

  await page.goto('/travel/catalog')
  await page.getByRole('button', { name: 'Hôtels' }).click()
  await expect(page.getByText('Hôtel Test')).toBeVisible()

  const secondPage = page.waitForResponse((response) => {
    const url = new URL(response.url())
    return url.pathname.endsWith('/travel/hotels/1/rooms') && url.searchParams.get('page') === '2'
  })
  await page.getByRole('button', { name: 'Chambres' }).click()
  await secondPage
  await expect(page.getByText('Chambres de l’hôtel')).toBeVisible()
})
