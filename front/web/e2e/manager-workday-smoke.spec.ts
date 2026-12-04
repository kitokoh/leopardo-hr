import { expect, test } from './fixtures/authenticated';
import type { Page } from '@playwright/test';

async function mockManagerSession(page: Page) {
  await page.route('**/api/v1/dashboard/summary', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: {
          employees_total: 42,
          employees_active: 39,
          departments: 5,
          today_attendance: 31,
          pending_absences: 4,
        },
      }),
    });
  });

  await page.route('**/api/v1/dashboard/recent-activity**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: [
          {
            id: 1,
            action: 'absence.requested',
            auditable_type: 'App\\Models\\Absence',
            // La timeline récente a des onglets « Aujourd'hui / Cette semaine » :
            // la donnée mockée doit être datée d'aujourd'hui pour apparaître.
            created_at: new Date().toISOString(),
          },
        ],
      }),
    });
  });

  await page.route('**/api/v1/launch-readiness', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: {
          score: 82,
          status: 'ready',
          blockers: [],
          next_actions: [],
        },
      }),
    });
  });

  await page.route('**/api/v1/announcements**', async (route) => {
    // #3027 : le dashboard lit /announcements?per_page=1 — 401 réel → redirect
    // login → mock requis pour tous les tests dashboard.
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [], meta: { total: 0 } }),
    });
  });

  // #7494 : la carte « Prochaines étapes » du dashboard lit
  // /onboarding-setup/checklist — même règle que #3027 : un 401 réel
  // déconnecte la session mockée (apiFetch → clearAuthSession → /auth/login).
  // Tenant prêt (go_live_ready) : la carte reste muette, le smoke est inchangé.
  await page.route('**/api/v1/onboarding-setup/checklist', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: { completed_steps: 0, total_steps: 0, go_live_ready: true, steps: [] },
      }),
    });
  });

  await page.route('**/api/v1/client-events', async (route) => {
    await route.fulfill({
      status: 202,
      contentType: 'application/json',
      body: JSON.stringify({ accepted: true }),
    });
  });

  await page.route('**/api/v1/notifications**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [], meta: { total: 0 } }),
    });
  });


  await page.route('**/api/v1/employees?per_page=12', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: [
          {
            id: 501,
            first_name: 'Nadia',
            last_name: 'Kaci',
            email: 'nadia.kaci@techcorp-algerie.example.com',
            role: 'employee',
            status: 'active',
            matricule: 'EMP-501',
          },
          {
            id: 502,
            first_name: 'Karim',
            last_name: 'Aouad',
            email: 'karim.aouad@techcorp-algerie.example.com',
            role: 'manager',
            status: 'active',
            matricule: 'EMP-502',
          },
        ],
        meta: {
          total: 42,
        },
      }),
    });
  });

  // #7321 : mock des départements (chargés par /employees).
  await page.route('**/api/v1/departments**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [], meta: { total: 0 } }),
    });
  });

  await page.route('**/api/v1/attendance/today', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: {
          mode: 'collection',
          items: [
            {
              employee_id: 501,
              name: 'Nadia Kaci',
              matricule: 'EMP-501',
              checked_in: true,
              check_in_time: '08:01',
              check_out_time: null,
              status: 'present',
              hours_worked: 6.5,
            },
            {
              employee_id: 502,
              name: 'Karim Aouad',
              matricule: 'EMP-502',
              checked_in: false,
              check_in_time: null,
              check_out_time: null,
              status: 'late',
              hours_worked: 0,
            },
          ],
        },
      }),
    });
  });

  await page.route('**/api/v1/absences', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: [
          {
            id: 9001,
            start_date: '2026-05-25',
            end_date: '2026-05-27',
            status: 'pending',
            reason: 'Conges familiaux',
            days_count: 3,
            absence_type: {
              name: 'Conges payes',
            },
          },
        ],
      }),
    });
  });

  // #5693 : la page /absences charge les soldes pour alimenter le formulaire
  // de demande (types d'absence disponibles). Mock requis pour garder le
  // smoke déterministe.
  await page.route('**/api/v1/me/leave-balances', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: [
          {
            id: 5011,
            employee_id: 501,
            absence_type_id: 1,
            balance: 18,
            used: 4,
            pending: 2,
            year: 2026,
            absence_type: {
              id: 1,
              name: 'Conges payes',
              code: 'CP',
            },
          },
        ],
      }),
    });
  });
}

/**
 * #7328/#7908 — les modules RH sont repliés dans l'accordéon « RH » de la
 * sidebar unifiée (`data-testid="dashboard-hr-menu"`). Le panneau n'est monté
 * que lorsqu'il est ouvert : un clic direct sur
 * `a[href="/employees"]` ne trouve donc **rien** tant que l'accordéon est
 * fermé (régression constatée sur `main` après #7332). On l'ouvre comme le
 * ferait un utilisateur. Si un seul module RH est activé, `buildDashboardNav`
 * rend un lien direct — il n'y a alors rien à ouvrir. Le groupe actif est
 * auto-ouvert selon le pathname (#7908) : l'helper tolère un accordéon déjà
 * ouvert.
 */
async function openHrSubmenu(page: Page) {
  const trigger = page.getByTestId('dashboard-hr-menu');
  if (!(await trigger.isVisible().catch(() => false))) {
    return;
  }
  if ((await trigger.getAttribute('aria-expanded')) !== 'true') {
    await trigger.click();
  }
  await expect(trigger).toHaveAttribute('aria-expanded', 'true');
}

test.describe('Client web manager workday smoke', () => {
  test('HR manager can move through dashboard, team, attendance and absences then logout', async ({ authenticatedPage: page }) => {
    await mockManagerSession(page);

    await page.goto('/dashboard', { waitUntil: 'domcontentloaded' });
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.locator('body')).toContainText('Tableau de bord');
    await expect(page.locator('body')).toContainText('TechCorp Algerie SARL');
    await expect(page.locator('body')).toContainText('absence.requested');

    // #7225/#7908 — les modules transverses vivent dans la section
    // « Entreprise » de la sidebar unifiée (`dashboard-sidebar`), les modules
    // RH y étant repliés dans un accordéon : on l'ouvre avant chaque cible
    // (le panneau n'existe pas fermé).
    const sidebar = page.getByTestId('dashboard-sidebar');
    await openHrSubmenu(page);
    await sidebar.locator('a[href="/employees"]').first().click();
    await expect(page).toHaveURL(/\/employees$/);
    await expect(page.locator('body')).toContainText('Total équipe');
    await expect(page.locator('body')).toContainText('42');
    await expect(page.locator('body')).toContainText('Nadia Kaci');
    await expect(page.locator('body')).toContainText('EMP-501');

    await openHrSubmenu(page);
    await sidebar.locator('a[href="/attendance"]').first().click();
    await expect(page).toHaveURL(/\/attendance$/);
    await expect(page.locator('body')).toContainText('Manager');
    await expect(page.locator('body')).toContainText('Nadia Kaci');
    await expect(page.locator('body')).toContainText(/Présents|present/i);

    await openHrSubmenu(page);
    await sidebar.locator('a[href="/absences"]').first().click();
    await expect(page).toHaveURL(/\/absences$/);
    await expect(page.locator('body')).toContainText('Absences');
    await expect(page.locator('body')).toContainText('Conges payes');
    await expect(page.locator('body')).toContainText('En attente');

    // #7350/#7908 — la déconnexion vit dans le menu du compte, au pied de la
    // sidebar unifiée (un seul bouton). On ouvre le menu comme le ferait
    // l'utilisateur avant de cliquer.
    await page.locator('[data-testid="user-menu-toggle"]').click();
    await expect(page.locator('[data-testid="user-menu"]')).toBeVisible();
    await page.locator('[data-testid="user-menu-logout"]').click();
    await expect(page).toHaveURL(/\/auth\/login$/, { timeout: 10000 });
  });
});
