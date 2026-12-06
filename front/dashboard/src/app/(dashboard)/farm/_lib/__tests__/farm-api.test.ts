import { formatAmount, formatDate, formatQuantity, readCollection, readObject } from '../farm-api';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-01..04 (#10256..#10259) — helpers de données de l'espace Farm OS web.
 *
 * Contrat verrouillé ici (exigence d'honnêteté du module) :
 *  - une collection inaccessible renvoie `[]`, jamais une exception ;
 *  - un objet inaccessible renvoie `null` ;
 *  - un montant / une quantité / une date absente s'affiche `—`, JAMAIS `0`
 *    ni une date inventée.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return {
    ok,
    json: async () => body,
  } as unknown as Response;
}

describe('readCollection / readObject — dégradation honnête', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('renvoie les éléments de `data`', async () => {
    mockedApiFetch.mockResolvedValueOnce(jsonResponse({ data: [{ id: 1 }, { id: 2 }] }));
    await expect(readCollection<{ id: number }>('/farm/parcels')).resolves.toEqual([
      { id: 1 },
      { id: 2 },
    ]);
  });

  it('renvoie [] sur une réponse non-ok', async () => {
    mockedApiFetch.mockResolvedValueOnce(jsonResponse({}, false));
    await expect(readCollection('/farm/parcels')).resolves.toEqual([]);
  });

  it('renvoie [] si `data` n’est pas un tableau', async () => {
    mockedApiFetch.mockResolvedValueOnce(jsonResponse({ data: { id: 1 } }));
    await expect(readCollection('/farm/parcels')).resolves.toEqual([]);
  });

  it('renvoie [] sur une exception réseau', async () => {
    mockedApiFetch.mockRejectedValueOnce(new Error('offline'));
    await expect(readCollection('/farm/parcels')).resolves.toEqual([]);
  });

  it('renvoie l’objet de `data`', async () => {
    mockedApiFetch.mockResolvedValueOnce(jsonResponse({ data: { total: 3 } }));
    await expect(readObject<{ total: number }>('/farm/dashboard')).resolves.toEqual({ total: 3 });
  });

  it('renvoie null sur une réponse non-ok', async () => {
    mockedApiFetch.mockResolvedValueOnce(jsonResponse({}, false));
    await expect(readObject('/farm/dashboard')).resolves.toBeNull();
  });

  it('renvoie null sur une exception réseau', async () => {
    mockedApiFetch.mockRejectedValueOnce(new Error('offline'));
    await expect(readObject('/farm/dashboard')).resolves.toBeNull();
  });
});

describe('formatAmount / formatQuantity / formatDate — jamais de valeur inventée', () => {
  it('affiche — pour un montant absent ou invalide', () => {
    expect(formatAmount(null)).toBe('—');
    expect(formatAmount(undefined)).toBe('—');
    expect(formatAmount('')).toBe('—');
    expect(formatAmount('not-a-number')).toBe('—');
  });

  it('formate un montant numérique', () => {
    expect(formatAmount(1234.5)).toContain('1');
    expect(formatAmount('1234.5')).toContain('1');
  });

  it('affiche — pour une quantité absente ou invalide', () => {
    expect(formatQuantity(null)).toBe('—');
    expect(formatQuantity('')).toBe('—');
    expect(formatQuantity('abc')).toBe('—');
  });

  it('ajoute l’unité quand elle est fournie', () => {
    expect(formatQuantity(12, 'kg')).toContain('kg');
    expect(formatQuantity('12.5', 'ha')).toContain('ha');
  });

  it('affiche — pour une date absente ou invalide', () => {
    expect(formatDate(null)).toBe('—');
    expect(formatDate(undefined)).toBe('—');
    expect(formatDate('not-a-date')).toBe('—');
  });

  it('formate une date ISO valide', () => {
    expect(formatDate('2026-03-15T00:00:00Z')).not.toBe('—');
  });
});
