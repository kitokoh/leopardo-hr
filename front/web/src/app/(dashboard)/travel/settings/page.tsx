'use client';

/**
 * TravelManager (BC-24, #10251) — RÉGLAGES de l'agence.
 *
 * Le responsable pouvait configurer son agence uniquement par API. Cette page
 * regroupe les quatre réglages qui conditionnent réellement l'exploitation :
 *
 *  - bureaux de vente (CRUD `/travel/offices`) ;
 *  - politiques d'annulation (`/travel/cancellation-policies`) ;
 *  - accès boutique publique (`/travel/public-shop-token` + rotation) ;
 *  - taux de change (`/travel/currency-rates`).
 *
 * La rotation du jeton est DESTRUCTIVE (l'ancien lien public cesse de
 * fonctionner immédiatement) : elle est donc confirmée explicitement, et le
 * jeton en clair n'est affiché qu'une fois, juste après la rotation.
 */
import { useCallback, useEffect, useState } from 'react';
import { Settings } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

type Office = { id: number; name: string; address: string | null; contact_phone: string | null };
type CancellationPolicy = {
  id: number;
  hours_before_departure: number;
  penalty_percent: number;
  refundable: boolean;
};
type CurrencyRate = { id: number; from_currency: string; to_currency: string; rate_minor: number };
type ShopToken = {
  id: number;
  name: string;
  active: boolean;
  token_prefix: string;
  last_used_at: string | null;
} | null;

type Tab = 'offices' | 'policies' | 'shop' | 'currencies';

async function readList<T>(path: string): Promise<T[]> {
  const res = await apiFetch(path);
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  const payload = (await res.json()) as { data?: T[] };
  return payload.data ?? [];
}

export default function TravelSettingsPage() {
  const locale = getPreferredLocale();
  const [tab, setTab] = useState<Tab>('offices');
  const [error, setError] = useState('');

  const [offices, setOffices] = useState<Office[]>([]);
  const [policies, setPolicies] = useState<CancellationPolicy[]>([]);
  const [rates, setRates] = useState<CurrencyRate[]>([]);
  const [shopToken, setShopToken] = useState<ShopToken>(null);
  const [freshToken, setFreshToken] = useState('');
  const [loading, setLoading] = useState(true);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [officeList, policyList, rateList, tokenRes] = await Promise.all([
        readList<Office>('/travel/offices'),
        readList<CancellationPolicy>('/travel/cancellation-policies'),
        readList<CurrencyRate>('/travel/currency-rates'),
        apiFetch('/travel/public-shop-token'),
      ]);

      setOffices(officeList);
      setPolicies(policyList);
      setRates(rateList);

      if (tokenRes.ok) {
        const payload = (await tokenRes.json()) as { data?: ShopToken };
        setShopToken(payload.data ?? null);
      }
    } catch {
      setError(t(locale, 'travel.error.loadFailed', 'Impossible de charger les données.'));
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    void load();
  }, [load]);

  const rotateToken = useCallback(async () => {
    const confirmed = window.confirm(
      t(
        locale,
        'travel.settings.rotateConfirm',
        'Régénérer le jeton invalide immédiatement l’ancien lien de boutique publique. Continuer ?',
      ),
    );

    if (!confirmed) return;

    setError('');
    try {
      const res = await apiFetch('/travel/public-shop-token/rotate', { method: 'POST' });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const payload = (await res.json()) as { data?: { token?: string } };
      setFreshToken(payload.data?.token ?? '');
      await load();
    } catch {
      setError(t(locale, 'travel.settings.rotateFailed', 'La rotation du jeton a échoué.'));
    }
  }, [locale, load]);

  const tabs: { key: Tab; label: string }[] = [
    { key: 'offices', label: t(locale, 'travel.referentiel.offices', 'Bureaux de vente') },
    { key: 'policies', label: t(locale, 'travel.settings.policies', 'Politiques d’annulation') },
    { key: 'shop', label: t(locale, 'travel.settings.shop', 'Boutique publique') },
    { key: 'currencies', label: t(locale, 'travel.settings.currencies', 'Taux de change') },
  ];

  return (
    <ModulePageShell
      icon={Settings}
      title={t(locale, 'travel.settings.title', 'Réglages')}
      description={t(
        locale,
        'travel.settings.subtitle',
        'Bureaux, politiques d’annulation, accès boutique publique et devises de l’agence.',
      )}
    >
      {error ? (
        <div className="flex items-center justify-between gap-4 rounded-lg bg-red-50 px-4 py-3">
          <p className="text-sm font-semibold text-red-700">{error}</p>
          <button
            type="button"
            onClick={() => void load()}
            className="shrink-0 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-100"
          >
            {t(locale, 'travel.gate.retry', 'Réessayer')}
          </button>
        </div>
      ) : null}

      <div className="flex flex-wrap gap-2" role="tablist">
        {tabs.map((item) => (
          <button
            key={item.key}
            type="button"
            role="tab"
            aria-selected={tab === item.key}
            onClick={() => setTab(item.key)}
            className={`rounded-full px-4 py-1.5 text-sm font-semibold transition ${
              tab === item.key
                ? 'bg-slate-900 text-white'
                : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
            }`}
          >
            {item.label}
          </button>
        ))}
      </div>

      {loading ? (
        <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
          {t(locale, 'travel.loading', 'Chargement…')}
        </p>
      ) : null}

      {!loading && tab === 'offices' ? (
        offices.length > 0 ? (
          <ul className="grid grid-cols-1 gap-3 md:grid-cols-2">
            {offices.map((office) => (
              <li key={office.id} className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p className="font-bold text-slate-900">{office.name}</p>
                <p className="mt-1 text-sm text-slate-600">{office.address ?? '—'}</p>
                <p className="mt-1 text-sm text-slate-500">{office.contact_phone ?? '—'}</p>
              </li>
            ))}
          </ul>
        ) : (
          <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.settings.emptyOffices', 'Aucun bureau de vente configuré.')}
          </p>
        )
      ) : null}

      {!loading && tab === 'policies' ? (
        policies.length > 0 ? (
          <div className="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table className="min-w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3">{t(locale, 'travel.settings.hoursBefore', 'Heures avant départ')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.settings.penalty', 'Pénalité')}</th>
                  <th className="px-4 py-3">{t(locale, 'travel.settings.refundable', 'Remboursable')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {policies.map((policy) => (
                  <tr key={policy.id}>
                    <td className="px-4 py-3 font-semibold text-slate-800">{policy.hours_before_departure} h</td>
                    <td className="px-4 py-3 text-right">{policy.penalty_percent}%</td>
                    <td className="px-4 py-3">
                      {policy.refundable
                        ? t(locale, 'travel.settings.yes', 'Oui')
                        : t(locale, 'travel.settings.no', 'Non')}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.settings.emptyPolicies', 'Aucune politique d’annulation.')}
          </p>
        )
      ) : null}

      {!loading && tab === 'shop' ? (
        <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <h2 className="font-bold text-slate-900">{t(locale, 'travel.settings.shop', 'Boutique publique')}</h2>
          <p className="mt-1 text-sm text-slate-600">
            {t(
              locale,
              'travel.settings.shopDesc',
              'Le jeton autorise la boutique publique de l’agence. Sa rotation invalide immédiatement l’ancien lien.',
            )}
          </p>

          {shopToken ? (
            <dl className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
              <div>
                <dt className="text-xs uppercase text-slate-500">{t(locale, 'travel.common.status', 'Statut')}</dt>
                <dd className="font-semibold text-slate-800">
                  {shopToken.active
                    ? t(locale, 'travel.customers.active', 'Actif')
                    : t(locale, 'travel.customers.inactive', 'Inactif')}
                </dd>
              </div>
              <div>
                <dt className="text-xs uppercase text-slate-500">{t(locale, 'travel.settings.tokenPrefix', 'Jeton')}</dt>
                <dd className="font-mono text-sm text-slate-800">{shopToken.token_prefix}</dd>
              </div>
              <div>
                <dt className="text-xs uppercase text-slate-500">
                  {t(locale, 'travel.settings.lastUsed', 'Dernier usage')}
                </dt>
                <dd className="text-sm text-slate-800">
                  {shopToken.last_used_at
                    ? new Date(shopToken.last_used_at).toLocaleString(locale)
                    : t(locale, 'travel.settings.never', 'Jamais')}
                </dd>
              </div>
            </dl>
          ) : (
            <p className="mt-4 text-sm text-slate-500">
              {t(locale, 'travel.settings.noToken', 'Aucun jeton de boutique publique n’est encore généré.')}
            </p>
          )}

          <button
            type="button"
            onClick={() => void rotateToken()}
            className="mt-4 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
          >
            {t(locale, 'travel.settings.rotate', 'Régénérer le jeton')}
          </button>

          {freshToken ? (
            <div className="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
              <p className="text-sm font-semibold text-amber-900">
                {t(
                  locale,
                  'travel.settings.freshToken',
                  'Nouveau jeton — copiez-le maintenant, il ne sera plus affiché.',
                )}
              </p>
              <code className="mt-2 block break-all rounded bg-white px-3 py-2 font-mono text-xs text-slate-800">
                {freshToken}
              </code>
            </div>
          ) : null}
        </section>
      ) : null}

      {!loading && tab === 'currencies' ? (
        rates.length > 0 ? (
          <div className="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table className="min-w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3">{t(locale, 'travel.settings.pair', 'Paire')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.settings.rate', 'Taux (minor)')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {rates.map((rate) => (
                  <tr key={rate.id}>
                    <td className="px-4 py-3 font-semibold text-slate-800">
                      {rate.from_currency} → {rate.to_currency}
                    </td>
                    <td className="px-4 py-3 text-right">{rate.rate_minor.toLocaleString(locale)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.settings.emptyRates', 'Aucun taux de change configuré.')}
          </p>
        )
      ) : null}
    </ModulePageShell>
  );
}
