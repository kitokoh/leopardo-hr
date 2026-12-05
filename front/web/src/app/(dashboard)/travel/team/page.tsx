'use client';

/**
 * TravelManager (BC-24, #10249) — espace COLLABORATEURS.
 *
 * `/travel/staff` dit QUI travaille ici (affectations). Cette page dit ce que
 * chacun PRODUIT : ventes, passagers, encaissement, taux d'annulation et
 * dernière activité, sur une période et un bureau filtrables.
 *
 * Un collaborateur affecté sans vente apparaît avec des zéros — le
 * responsable doit voir un agent inactif, pas un trou dans le tableau.
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import { UsersRound } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { formatMinor } from '@/lib/commerce-format';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';
import { fetchTravelTeam, type TravelTeam } from '@/lib/travel-manager-api';

const CURRENCY = 'XAF';

function isoDate(date: Date): string {
  return date.toISOString().slice(0, 10);
}

function firstDayOfMonth(): string {
  const now = new Date();
  return isoDate(new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), 1)));
}

function today(): string {
  return isoDate(new Date());
}

export default function TravelTeamPage() {
  const locale = getPreferredLocale();
  const [team, setTeam] = useState<TravelTeam | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [from, setFrom] = useState(firstDayOfMonth);
  const [to, setTo] = useState(today);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setTeam(await fetchTravelTeam({ from, to }));
    } catch {
      setError(t(locale, 'travel.error.loadFailed', 'Impossible de charger les données.'));
    } finally {
      setLoading(false);
    }
  }, [from, to, locale]);

  useEffect(() => {
    void load();
  }, [load]);

  const members = useMemo(() => team?.members ?? [], [team]);

  return (
    <ModulePageShell
      icon={UsersRound}
      title={t(locale, 'travel.team.title', 'Collaborateurs')}
      description={t(
        locale,
        'travel.team.subtitle',
        'Ce que produit chaque agent : ventes, encaissements et activité sur la période.',
      )}
      actions={
        <Link
          href="/travel/staff"
          className="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
        >
          {t(locale, 'travel.team.manageAssignments', 'Gérer les affectations')}
        </Link>
      }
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

      <section className="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <label className="flex flex-col gap-1 text-sm">
          <span className="font-semibold text-slate-600">{t(locale, 'travel.team.from', 'Du')}</span>
          <input
            type="date"
            value={from}
            onChange={(event) => setFrom(event.target.value)}
            className="rounded-lg border border-slate-300 px-3 py-1.5"
          />
        </label>
        <label className="flex flex-col gap-1 text-sm">
          <span className="font-semibold text-slate-600">{t(locale, 'travel.team.to', 'Au')}</span>
          <input
            type="date"
            value={to}
            onChange={(event) => setTo(event.target.value)}
            className="rounded-lg border border-slate-300 px-3 py-1.5"
          />
        </label>
        <button
          type="button"
          onClick={() => void load()}
          className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
        >
          {t(locale, 'travel.team.apply', 'Appliquer')}
        </button>
      </section>

      {team ? (
        <section className="grid grid-cols-2 gap-4 lg:grid-cols-4">
          {[
            {
              label: t(locale, 'travel.team.members', 'Collaborateurs'),
              value: team.totals.members_count.toLocaleString(locale),
            },
            {
              label: t(locale, 'travel.reports.sales', 'Ventes'),
              value: team.totals.bookings_count.toLocaleString(locale),
            },
            {
              label: t(locale, 'travel.bookings.passengers', 'Passagers'),
              value: team.totals.passengers_count.toLocaleString(locale),
            },
            {
              label: t(locale, 'travel.home.kpiRevenue', 'Recette nette'),
              value: formatMinor(locale, team.totals.revenue_minor, CURRENCY),
            },
          ].map((kpi) => (
            <div key={kpi.label} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
              <p className="text-sm text-slate-500">{kpi.label}</p>
              <p className="mt-1 text-2xl font-black text-slate-900">{kpi.value}</p>
            </div>
          ))}
        </section>
      ) : null}

      <section aria-label={t(locale, 'travel.team.title', 'Collaborateurs')}>
        {loading ? (
          <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.loading', 'Chargement…')}
          </p>
        ) : members.length === 0 ? (
          <p className="rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(
              locale,
              'travel.team.empty',
              'Aucun collaborateur affecté à la verticale. Affectez un rôle travel depuis « Équipe ».',
            )}
          </p>
        ) : (
          <div className="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table className="min-w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3">{t(locale, 'travel.team.member', 'Collaborateur')}</th>
                  <th className="px-4 py-3">{t(locale, 'travel.team.role', 'Rôle')}</th>
                  <th className="px-4 py-3">{t(locale, 'travel.home.office', 'Bureau')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.reports.sales', 'Ventes')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.bookings.passengers', 'Passagers')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.home.kpiRevenue', 'Recette nette')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.team.cancellationRate', 'Annulations')}</th>
                  <th className="px-4 py-3">{t(locale, 'travel.team.lastActivity', 'Dernière activité')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {members.map((member) => (
                  <tr key={member.employee_id}>
                    <td className="px-4 py-3">
                      <p className="font-semibold text-slate-800">{member.name}</p>
                      {member.email ? <p className="text-xs text-slate-500">{member.email}</p> : null}
                    </td>
                    <td className="px-4 py-3 text-slate-600">
                      {member.role_label ?? member.role ?? '—'}
                    </td>
                    <td className="px-4 py-3 text-slate-600">{member.office_name ?? '—'}</td>
                    <td className="px-4 py-3 text-right">{member.bookings_count.toLocaleString(locale)}</td>
                    <td className="px-4 py-3 text-right">{member.passengers_count.toLocaleString(locale)}</td>
                    <td className="px-4 py-3 text-right">{formatMinor(locale, member.revenue_minor, CURRENCY)}</td>
                    <td className="px-4 py-3 text-right">
                      {Math.round(member.cancellation_rate * 100)}%
                    </td>
                    <td className="px-4 py-3 text-slate-600">
                      {member.last_activity_at
                        ? new Date(member.last_activity_at).toLocaleDateString(locale)
                        : t(locale, 'travel.team.never', 'Aucune vente')}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </ModulePageShell>
  );
}
