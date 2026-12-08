'use client';

/**
 * #10166 — Section « Pourboires » de l'écran rapports restaurant.
 *
 * Affiche le récapitulatif des pourboires par collaborateur
 * (`GET /restaurant/tips/summary`) : total, part attribuée / non attribuée,
 * et un tableau par employé. Agrégation faite côté serveur.
 */
import { useCallback, useEffect, useState } from 'react';
import { HandCoins } from 'lucide-react';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

interface TipRow {
  employee_id: number | null;
  name: string;
  orders_count: number;
  tip_minor: number;
  avg_tip_minor: number;
}

interface TipSummary {
  period: { from: string; to: string };
  currency: string;
  total_tip_minor: number;
  orders_with_tip: number;
  attributed_tip_minor: number;
  unassigned_tip_minor: number;
  by_employee: TipRow[];
}

function formatMinor(minor: number, currency: string): string {
  return `${(minor / 100).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;
}

export default function RestaurantTipsSection({ from, to }: { from: string; to: string }) {
  const locale = getPreferredLocale();
  const [summary, setSummary] = useState<TipSummary | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams();
      if (from) params.set('from', from);
      if (to) params.set('to', to);
      const qs = params.toString();
      const res = await apiFetch(`/restaurant/tips/summary${qs ? `?${qs}` : ''}`);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const payload = (await res.json()) as { data?: TipSummary };
      setSummary(payload.data ?? null);
    } catch {
      setError(t(locale, 'restaurant.tips.loadError', 'Impossible de charger les pourboires.'));
    } finally {
      setLoading(false);
    }
  }, [from, to, locale]);

  useEffect(() => {
    void load();
  }, [load]);

  return (
    <div data-testid="restaurant-tips-section" className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <h3 className="flex items-center gap-2 text-base font-bold text-slate-900">
        <HandCoins className="h-5 w-5 text-amber-600" aria-hidden="true" />
        {t(locale, 'restaurant.tips.title', 'Pourboires par collaborateur')}
      </h3>

      {error ? <p className="mt-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</p> : null}

      {loading ? (
        <p className="py-8 text-center text-slate-500">{t(locale, 'restaurant.tips.loading', 'Chargement...')}</p>
      ) : summary ? (
        <>
          <dl className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div className="rounded-xl bg-slate-50 p-4">
              <dt className="text-sm text-slate-500">{t(locale, 'restaurant.tips.total', 'Total encaissé')}</dt>
              <dd className="mt-1 text-xl font-bold text-slate-900">
                {formatMinor(summary.total_tip_minor, summary.currency)}
              </dd>
            </div>
            <div className="rounded-xl bg-slate-50 p-4">
              <dt className="text-sm text-slate-500">{t(locale, 'restaurant.tips.attributed', 'Attribué')}</dt>
              <dd className="mt-1 text-xl font-bold text-emerald-700">
                {formatMinor(summary.attributed_tip_minor, summary.currency)}
              </dd>
            </div>
            <div className="rounded-xl bg-slate-50 p-4">
              <dt className="text-sm text-slate-500">{t(locale, 'restaurant.tips.unassigned', 'Non attribué')}</dt>
              <dd className="mt-1 text-xl font-bold text-slate-500">
                {formatMinor(summary.unassigned_tip_minor, summary.currency)}
              </dd>
            </div>
          </dl>

          {summary.by_employee.length === 0 ? (
            <p className="py-6 text-center text-slate-500">
              {t(locale, 'restaurant.tips.empty', 'Aucun pourboire sur cette période.')}
            </p>
          ) : (
            <table className="mt-4 w-full text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-slate-500">
                  <th className="py-2">{t(locale, 'restaurant.tips.employee', 'Collaborateur')}</th>
                  <th className="py-2 text-right">{t(locale, 'restaurant.tips.orders', 'Commandes')}</th>
                  <th className="py-2 text-right">{t(locale, 'restaurant.tips.amount', 'Pourboires')}</th>
                  <th className="py-2 text-right">{t(locale, 'restaurant.tips.avg', 'Moyenne')}</th>
                </tr>
              </thead>
              <tbody>
                {summary.by_employee.map((row) => (
                  <tr key={row.employee_id ?? 'unassigned'} className="border-b border-slate-100">
                    <td className="py-2 font-medium text-slate-800">{row.name}</td>
                    <td className="py-2 text-right text-slate-600">{row.orders_count}</td>
                    <td className="py-2 text-right font-semibold text-slate-900">
                      {formatMinor(row.tip_minor, summary.currency)}
                    </td>
                    <td className="py-2 text-right text-slate-600">{formatMinor(row.avg_tip_minor, summary.currency)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </>
      ) : null}
    </div>
  );
}
