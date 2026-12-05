'use client';

/**
 * TravelManager (BC-24, #7633 / #10248) — COCKPIT du responsable d'agence.
 *
 * L'ancien hub n'affichait que 6 compteurs et 5 tuiles : le responsable
 * voyait son activité mais ne pouvait RIEN traiter. Ce cockpit répond à la
 * question qu'il se pose en ouvrant son espace — « qu'est-ce qui m'attend
 * aujourd'hui ? » — en remontant les alertes actionnables calculées serveur
 * (`GET /travel/manager/overview`), chacune liée à la surface qui la traite.
 *
 * Aucun montant n'est recalculé ici : le backend sert des minor units, on ne
 * fait que les formater.
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import {
  AlertTriangle,
  Bus,
  CalendarClock,
  ChartColumn,
  CheckCircle2,
  ExternalLink,
  LayoutGrid,
  Map,
  Settings,
  Ticket,
  UsersRound,
  Wallet,
} from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { formatMinor } from '@/lib/commerce-format';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';
import {
  fetchTravelOverview,
  occupancyPercent,
  sortAlerts,
  type TravelAlert,
  type TravelOverview,
} from '@/lib/travel-manager-api';

const CURRENCY = 'XAF';

function severityClasses(severity: string): string {
  switch (severity) {
    case 'critical':
      return 'border-red-200 bg-red-50 text-red-800';
    case 'warning':
      return 'border-amber-200 bg-amber-50 text-amber-900';
    default:
      return 'border-slate-200 bg-slate-50 text-slate-700';
  }
}

export default function TravelHomePage() {
  const locale = getPreferredLocale();
  const [overview, setOverview] = useState<TravelOverview | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setOverview(await fetchTravelOverview(1));
    } catch {
      setError(t(locale, 'travel.error.loadFailed', 'Impossible de charger les données.'));
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    void load();
  }, [load]);

  const kpis = useMemo(() => {
    if (!overview) return [];

    const k = overview.kpis;

    return [
      {
        label: t(locale, 'travel.reports.sales', 'Ventes'),
        value: k.sales_today.toLocaleString(locale),
      },
      {
        label: t(locale, 'travel.bookings.passengers', 'Passagers'),
        value: k.passengers.toLocaleString(locale),
      },
      {
        label: t(locale, 'travel.home.kpiRevenue', 'Recette nette'),
        value: formatMinor(locale, k.revenue_minor, CURRENCY),
      },
      {
        label: t(locale, 'travel.reports.occupancy', 'Occupation'),
        value: `${occupancyPercent(k.occupancy_rate)}%`,
      },
      {
        label: t(locale, 'travel.reports.cancellations', 'Annulations'),
        value: k.cancellations.toLocaleString(locale),
      },
      {
        label: t(locale, 'travel.home.kpiTrips', 'Trajets du jour'),
        value: k.trips_count.toLocaleString(locale),
      },
    ];
  }, [overview, locale]);

  const alerts: TravelAlert[] = useMemo(
    () => (overview ? sortAlerts(overview.alerts) : []),
    [overview],
  );

  const tiles = [
    {
      href: '/travel/network',
      icon: Map,
      title: t(locale, 'travel.home.network', 'Réseau'),
      description: t(locale, 'travel.home.networkDesc', 'Gares, bureaux, lignes et arrêts ordonnés.'),
      accent: 'from-emerald-500 to-teal-600',
    },
    {
      href: '/travel/trips',
      icon: CalendarClock,
      title: t(locale, 'travel.home.trips', 'Voyages'),
      description: t(locale, 'travel.home.tripsDesc', 'Programmation, tarifs par classe, publication et manifeste.'),
      accent: 'from-cyan-500 to-blue-600',
    },
    {
      href: '/travel/bookings',
      icon: Ticket,
      title: t(locale, 'travel.bookings.title', 'Réservations'),
      description: t(locale, 'travel.home.bookingsDesc', 'Ventes au guichet, confirmation, annulation, remboursement et billets.'),
      accent: 'from-amber-500 to-orange-600',
    },
    {
      href: '/travel/customers',
      icon: Wallet,
      title: t(locale, 'travel.customers.title', 'Clients'),
      description: t(locale, 'travel.home.customersDesc', 'Voyageurs, consentements, comptes entreprises et fidélité.'),
      accent: 'from-sky-500 to-indigo-600',
    },
    {
      href: '/travel/team',
      icon: UsersRound,
      title: t(locale, 'travel.team.title', 'Collaborateurs'),
      description: t(locale, 'travel.home.teamDesc', 'Ventes, encaissements et activité par agent.'),
      accent: 'from-violet-500 to-purple-600',
    },
    {
      href: '/travel/staff',
      icon: UsersRound,
      title: t(locale, 'travel.staff.title', 'Équipe'),
      description: t(locale, 'travel.home.staffDesc', 'Affectations chauffeur, guichetier, contrôleur et chef de bureau.'),
      accent: 'from-fuchsia-500 to-pink-600',
    },
    {
      href: '/travel/reports',
      icon: ChartColumn,
      title: t(locale, 'travel.tab.reports', 'Rapports'),
      description: t(locale, 'travel.home.reportsDesc', 'Ventes, occupation, recettes, annulations et exports CSV.'),
      accent: 'from-rose-500 to-pink-600',
    },
    {
      href: '/travel/settings',
      icon: Settings,
      title: t(locale, 'travel.settings.title', 'Réglages'),
      description: t(locale, 'travel.home.settingsDesc', 'Bureaux, politiques d’annulation, boutique publique et devises.'),
      accent: 'from-slate-500 to-slate-700',
    },
  ];

  return (
    <ModulePageShell
      icon={Bus}
      title={t(locale, 'travel.section.title', 'Agence de voyage')}
      description={t(
        locale,
        'travel.section.subtitle',
        'Gestion de la verticale TravelAgency : référentiel, réseau, ventes, billetterie et rapports.',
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

      {/* ── Alertes actionnables ─────────────────────────────────────────── */}
      <section aria-label={t(locale, 'travel.home.alerts', 'À traiter')}>
        <h2 className="text-sm font-bold uppercase tracking-wide text-slate-500">
          {t(locale, 'travel.home.alerts', 'À traiter')}
        </h2>

        {loading ? (
          <p className="mt-3 rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.loading', 'Chargement…')}
          </p>
        ) : alerts.length === 0 ? (
          <p className="mt-3 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm font-semibold text-emerald-800">
            <CheckCircle2 className="h-5 w-5 shrink-0" />
            {t(locale, 'travel.home.noAlerts', 'Aucune alerte : rien ne requiert votre attention.')}
          </p>
        ) : (
          <ul className="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
            {alerts.map((alert) => (
              <li key={alert.code}>
                <Link
                  href={alert.href}
                  className={`flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 transition hover:shadow-sm ${severityClasses(alert.severity)}`}
                >
                  <span className="flex items-center gap-3">
                    <AlertTriangle className="h-5 w-5 shrink-0" />
                    <span className="text-sm font-semibold">{alert.label}</span>
                  </span>
                  <span className="flex items-center gap-2">
                    <span className="rounded-full bg-white/70 px-2.5 py-0.5 text-sm font-black">
                      {alert.count.toLocaleString(locale)}
                    </span>
                    <LayoutGrid className="h-4 w-4 opacity-60" />
                  </span>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </section>

      {/* ── KPI du jour ──────────────────────────────────────────────────── */}
      <section aria-label={t(locale, 'travel.home.kpisToday', 'Activité du jour')}>
        <h2 className="text-sm font-bold uppercase tracking-wide text-slate-500">
          {t(locale, 'travel.home.kpisToday', 'Activité du jour')}
        </h2>
        {loading ? (
          <p className="mt-3 rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.loading', 'Chargement…')}
          </p>
        ) : overview ? (
          <div className="mt-3 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
            {kpis.map((kpi) => (
              <div key={kpi.label} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p className="text-sm text-slate-500">{kpi.label}</p>
                <p className="mt-1 text-2xl font-black text-slate-900">{kpi.value}</p>
              </div>
            ))}
          </div>
        ) : !error ? (
          <p className="mt-3 rounded-2xl border border-slate-200 bg-white px-4 py-6 text-center text-sm text-slate-500">
            {t(locale, 'travel.reports.empty', 'Aucune donnée sur la période.')}
          </p>
        ) : null}
      </section>

      {/* ── Ventilation par bureau ───────────────────────────────────────── */}
      {overview && overview.offices.length > 0 ? (
        <section aria-label={t(locale, 'travel.home.byOffice', 'Par bureau de vente')}>
          <h2 className="text-sm font-bold uppercase tracking-wide text-slate-500">
            {t(locale, 'travel.home.byOffice', 'Par bureau de vente')}
          </h2>
          <div className="mt-3 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table className="min-w-full text-sm">
              <thead className="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3">{t(locale, 'travel.home.office', 'Bureau')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.reports.sales', 'Ventes')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.bookings.passengers', 'Passagers')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.home.kpiRevenue', 'Recette nette')}</th>
                  <th className="px-4 py-3 text-right">{t(locale, 'travel.reports.cancellations', 'Annulations')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {overview.offices.map((row) => (
                  <tr key={row.office_id ?? 'unassigned'}>
                    <td className="px-4 py-3 font-semibold text-slate-800">
                      {row.name}
                      {row.city ? <span className="ml-2 text-xs font-normal text-slate-500">{row.city}</span> : null}
                    </td>
                    <td className="px-4 py-3 text-right">{row.bookings_count.toLocaleString(locale)}</td>
                    <td className="px-4 py-3 text-right">{row.passengers_count.toLocaleString(locale)}</td>
                    <td className="px-4 py-3 text-right">{formatMinor(locale, row.revenue_minor, CURRENCY)}</td>
                    <td className="px-4 py-3 text-right">{row.cancellations_count.toLocaleString(locale)}</td>
                  </tr>
                ))}
              </tbody>
              <tfoot className="bg-slate-50 font-bold text-slate-900">
                <tr>
                  <td className="px-4 py-3">{t(locale, 'travel.home.total', 'Total')}</td>
                  <td className="px-4 py-3 text-right">{overview.offices_totals.bookings_count.toLocaleString(locale)}</td>
                  <td className="px-4 py-3 text-right">{overview.offices_totals.passengers_count.toLocaleString(locale)}</td>
                  <td className="px-4 py-3 text-right">
                    {formatMinor(locale, overview.offices_totals.revenue_minor, CURRENCY)}
                  </td>
                  <td className="px-4 py-3 text-right">
                    {overview.offices_totals.cancellations_count.toLocaleString(locale)}
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>
        </section>
      ) : null}

      {/* ── Navigation ───────────────────────────────────────────────────── */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {tiles.map((tile) => (
          <Link
            key={tile.href}
            href={tile.href}
            className={`group rounded-2xl bg-gradient-to-br ${tile.accent} p-5 text-white shadow-sm transition hover:shadow-md`}
          >
            <tile.icon className="h-8 w-8" />
            <h3 className="mt-3 text-lg font-bold">{tile.title}</h3>
            <p className="mt-1 text-sm text-white/85">{tile.description}</p>
            <p className="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-white/90 group-hover:underline">
              <LayoutGrid className="h-4 w-4" /> {t(locale, 'travel.home.open', 'Ouvrir')}
            </p>
          </Link>
        ))}
      </div>

      <Link
        href="/travel/portal"
        className="group flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md"
      >
        <div>
          <h3 className="font-bold text-slate-900">{t(locale, 'travel.home.portal', 'Portail voyageur')}</h3>
          <p className="mt-1 text-sm text-slate-600">
            {t(locale, 'travel.home.portalDesc', 'Recherche de trajets et réservation côté client.')}
          </p>
        </div>
        <ExternalLink className="h-5 w-5 shrink-0 text-slate-500 transition group-hover:text-slate-700" />
      </Link>
    </ModulePageShell>
  );
}
