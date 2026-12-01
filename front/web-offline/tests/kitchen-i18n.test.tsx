// @vitest-environment jsdom
import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { render, screen } from '@testing-library/react';
import KitchenPage from '../src/app/kitchen/page';
import { fetchKitchenTickets } from '../src/lib/kds-sync';

vi.mock('../src/lib/kds-sync', async (importOriginal) => {
  const actual = await importOriginal<typeof import('../src/lib/kds-sync')>();

  return {
    ...actual,
    fetchKitchenTickets: vi.fn(),
    drainQueue: vi.fn(async () => ({ retry: [] })),
  };
});

const mockedFetch = vi.mocked(fetchKitchenTickets);

/**
 * Issue #10098 — la page /kitchen (KDS) était entièrement en français codé en
 * dur alors que la page d'accueil de la même PWA est localisée depuis #4806.
 * Ces tests figent la locale via navigator.language et vérifient que les
 * libellés suivent réellement le catalogue `ui-copy.ts`.
 */

function setLanguage(value: string) {
  Object.defineProperty(window.navigator, 'language', {
    configurable: true,
    value,
  });
}

beforeEach(() => {
  mockedFetch.mockReset();
  mockedFetch.mockResolvedValue([]);
  window.localStorage.clear();
  window.history.replaceState({}, '', '/kitchen?branch_id=7');
});

afterEach(() => {
  vi.restoreAllMocks();
});

describe('KitchenPage (KDS) — i18n', () => {
  it('renders the French copy by default', async () => {
    setLanguage('fr-FR');

    render(<KitchenPage />);

    expect(await screen.findByText('Cuisine')).toBeInTheDocument();
    expect(screen.getByText('· branche 7')).toBeInTheDocument();
    expect(screen.getByText('Reçu (0)')).toBeInTheDocument();
    expect(screen.getByText('En préparation (0)')).toBeInTheDocument();
    expect(screen.getByText('Prêt (0)')).toBeInTheDocument();
    expect(screen.getAllByText('Aucun ticket.').length).toBe(3);
  });

  it('renders the Turkish copy when navigator.language is tr-TR', async () => {
    setLanguage('tr-TR');

    render(<KitchenPage />);

    expect(await screen.findByText('Mutfak')).toBeInTheDocument();
    expect(screen.getByText('· şube 7')).toBeInTheDocument();
    expect(screen.getByText('Alındı (0)')).toBeInTheDocument();
    expect(screen.getByText('Hazırlanıyor (0)')).toBeInTheDocument();
    expect(screen.getAllByText('Fiş yok.').length).toBe(3);
  });

  it('renders the Arabic copy when navigator.language is ar-MA', async () => {
    setLanguage('ar-MA');

    render(<KitchenPage />);

    expect(await screen.findByText('المطبخ')).toBeInTheDocument();
    expect(screen.getByText('مستلم (0)')).toBeInTheDocument();
    expect(screen.getAllByText('لا توجد تذاكر.').length).toBe(3);
  });

  it('renders the English copy when navigator.language is en-US', async () => {
    setLanguage('en-US');

    render(<KitchenPage />);

    expect(await screen.findByText('Kitchen')).toBeInTheDocument();
    expect(screen.getByText('· branch 7')).toBeInTheDocument();
    expect(screen.getByText('Received (0)')).toBeInTheDocument();
    expect(screen.getAllByText('No tickets.').length).toBe(3);
  });

  it('localizes the missing-branch hint', async () => {
    setLanguage('tr-TR');
    window.history.replaceState({}, '', '/kitchen');

    render(<KitchenPage />);

    expect(await screen.findByText('Mutfak — Leopardo Edge')).toBeInTheDocument();
    expect(
      screen.getByText(/Şubeyi seçmek için bu ekranı \?branch_id=<id> ile açın\./),
    ).toBeInTheDocument();
  });
});
