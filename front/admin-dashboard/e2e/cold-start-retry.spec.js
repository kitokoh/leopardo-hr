import { expect, test } from '@playwright/test'

// A failed login POST may already have issued a session. The user decides
// when to submit another attempt after a transient interruption.
test('login requires a new submission after a transient 503', async ({ page }) => {
  let loginAttempts = 0

  await page.route('**/api/v1/platform/auth/login', async (route) => {
    loginAttempts += 1

    if (loginAttempts === 1) {
      await route.fulfill({
        status: 503,
        contentType: 'application/json',
        body: JSON.stringify({ message: 'Service Unavailable' }),
      })
      return
    }

    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: {
          id: 1,
          name: 'Super Administrateur',
          email: 'admin@leopardo-rh.com',
          role: 'super_admin',
          two_fa_enabled: false,
        },
        token: 'platform-admin-token',
        token_type: 'Bearer',
      }),
    })
  })

  await page.route(/\/api\/v1\/platform\/auth\/me(?:\?.*)?$/, async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: {
          id: 1,
          name: 'Super Administrateur',
          email: 'admin@leopardo-rh.com',
          role: 'super_admin',
          two_fa_enabled: false,
        },
      }),
    })
  })

  await page.goto('/login')
  await page.locator('#email').fill('admin@leopardo-rh.com')
  await page.locator('#password').fill('e2e-fixture-password')
  await page.getByRole('button', { name: /Se connecter/i }).click()

  await expect(page.locator('form').getByRole('alert')).toBeVisible()
  await expect(page).toHaveURL(/\/login$/)
  expect(loginAttempts).toBe(1)

  await page.getByRole('button', { name: /Se connecter/i }).click()
  await expect(page).not.toHaveURL(/\/login$/, { timeout: 15_000 })
  expect(loginAttempts).toBe(2)
})

test('a non-transient error (e.g. 401) is never retried', async ({ page }) => {
  let loginAttempts = 0

  await page.route('**/api/v1/platform/auth/login', async (route) => {
    loginAttempts += 1
    await route.fulfill({
      status: 401,
      contentType: 'application/json',
      body: JSON.stringify({ message: 'Identifiants invalides.' }),
    })
  })

  await page.goto('/login')
  await page.locator('#email').fill('admin@leopardo-rh.com')
  await page.locator('#password').fill('wrong-password')
  await page.getByRole('button', { name: /Se connecter/i }).click()

  await expect(page.locator('body')).toBeVisible()
  await page.waitForTimeout(500)

  expect(loginAttempts).toBe(1)
  await expect(page).toHaveURL(/\/login$/)
})
