'use client';

/**
 * BC-15 Fuel (#7225, FUEL-019) — hub de l'espace station-service du portail
 * client.
 *
 * Constat (audit 2026-10-13) : la verticale FuelStation n'exposait, côté
 * portail web, qu'un écran pompiste (`/fuel/pump`) puis un simple `redirect`
 * sur `/fuel` — un responsable de station-service n'avait donc AUCUNE surface
 * pour créer ses stations, gérer son équipe, ses rotations, son stock ou sa
 * caisse, alors que l'API (`/fuel-station/*`, 127 routes, module
 * `App\Modules\FuelStation`) était complète. Ce hub reprend le modèle du hub
 * restaurant (BC-25) : KPIs d'accueil + tuiles de navigation vers chaque
 * outil, chacune pointant vers une page réellement fonctionnelle.
 *
 * FUEL-MGR-01 (#10168) — le hub devient un **cockpit « journée
 * d'exploitation »** : les trois compteurs d'origine (stations, shifts,
 * incidents) ne disaient rien de ce qui demande une action aujourd'hui. On y
 * ajoute le chiffre du jour, les caisses à approuver, les alertes ouvertes et
 * les cuves sous seuil, et CHAQUE indicateur est un lien vers la surface qui
 * permet d'agir — un chiffre mort n'aide personne à 7 h du matin.
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import {
  AlertTriangle,
  BarChart3,
  BellRing,
  Building2,
  CalendarClock,
  Fuel,
  Gauge,
  PackageSearch,
  UsersRound,
  Wallet,
} from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';
import { Badge, ErrorBanner, StatCard } from './_components/fuel-ui';
import {
  formatAmount,
  formatQuantity,
  readCollection,
  readCollectionPage,
  readObject,
  todayIso,
  type FuelAlert,
  type FuelCashSession,
  type FuelDailySales,
  type FuelIncident,
  type FuelStationOption,
  type FuelTankLevel,
} from './_lib/fuel-api';

/** Seuil d'alerte visuel sur le remplissage d'une cuve. */
const LOW_TANK_RATIO = 0.25;

/**
 * Statuts d'incident qui comptent comme « ouverts ».
 *
 * Miroir de `FuelIncident::TRANSITIONS` : tout sauf `resolved` et `closed`.
 * On interroge le serveur par statut pour obtenir des TOTAUX exacts plutôt
 * que de compter les lignes d'une page plafonnée à 100.
 */
const OPEN_INCIDENT_STATUSES = ['reported', 'assigned', 'in_progress', 'suspended'] as const;

type Cockpit = {
  stations: number;
  shifts: number;
  incidents: number;
  openIncidents: number;
  criticalIncidents: number;
  openAlerts: number;
  pendingCashSessions: number;
  lowTanks: number;
  dailySales: FuelDailySales | null;
};

const EMPTY_COCKPIT: Cockpit = {
  stations: 0,
  shifts: 0,
  incidents: 0,
  openIncidents: 0,
  criticalIncidents: 0,
  openAlerts: 0,
  pendingCashSessions: 0,
  lowTanks: 0,
  dailySales: null,
};

export default function FuelHomePage() {
  const locale = getPreferredLocale();
  const [cockpit, setCockpit] = useState<Cockpit | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [stations, shifts, incidents, alerts, sessions, tanks, dailySales, ...openByStatus] = await Promise.all([
        readCollectionPage<FuelStationOption>('/fuel-station/stations?per_page=100'),
        readCollectionPage<{ id: number }>('/fuel-station/shifts?per_page=100'),
        readCollectionPage<FuelIncident>('/fuel-station/incidents?per_page=100'),
        readCollectionPage<FuelAlert>('/fuel-station/alerts?status=open&per_page=100'),
        readCollectionPage<FuelCashSession>('/fuel-station/cash-sessions?per_page=100'),
        readCollection<FuelTankLevel>('/fuel-station/stocks'),
        readObject<FuelDailySales>(`/fuel-station/reports/daily-sales?date=${todayIso()}`),
        // FUEL-MGR-08 (#10254) — les compteurs « ouverts » sont des TOTAUX
        // serveur, pas la taille d'une page : au-delà de 100 incidents, un
        // compteur calculé sur la page 1 aurait menti par sous-estimation.
        ...OPEN_INCIDENT_STATUSES.map((status) =>
          readCollectionPage<FuelIncident>(`/fuel-station/incidents?status=${status}&per_page=100`),
        ),
      ]);

      const openIncidents = openByStatus.reduce((sum, page) => sum + (page.meta?.total ?? page.data.length), 0);
      const criticalIncidents = openByStatus.reduce(
        (sum, page) => sum + page.data.filter((incident) => incident.severity === 'critical').length,
        0,
      );

      setCockpit({
        stations: stations.meta?.total ?? stations.data.length,
        shifts: shifts.meta?.total ?? shifts.data.length,
        incidents: incidents.meta?.total ?? incidents.data.length,
        openIncidents,
        criticalIncidents,
        openAlerts: alerts.meta?.total ?? alerts.data.length,
        // Une caisse « à approuver » est une caisse clôturée mais pas encore
        // approuvée : c'est le geste de contrôle du responsable.
        pendingCashSessions: sessions.data.filter((session) => session.status === 'closed').length,
        lowTanks: tanks.filter((tank) => tank.status === 'active' && tank.fill_ratio < LOW_TANK_RATIO).length,
        dailySales,
      });
    } catch {
      setError(t(locale, 'fuel.home.loadError', 'Impossible de charger le tableau de bord station-service.'));
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    void load();
  }, [load]);

  const tiles = [
    {
      href: '/fuel/stations',
      icon: Building2,
      title: t(locale, 'fuel.home.stations', 'Stations'),
      description: t(locale, 'fuel.home.stationsDesc', 'Créez et gérez vos stations-service'),
      accent: 'from-amber-500 to-orange-600',
    },
    {
      href: '/fuel/team',
      icon: UsersRound,
      title: t(locale, 'fuel.home.team', 'Équipe & shifts'),
      description: t(locale, 'fuel.home.teamDesc', 'Employés, affectations et présence'),
      accent: 'from-fuchsia-500 to-purple-600',
    },
    {
      href: '/fuel/rotations',
      icon: CalendarClock,
      title: t(locale, 'fuel.home.rotations', 'Rotations & plannings'),
      description: t(locale, 'fuel.home.rotationsDesc', 'Définissez les shifts (horaires, pause)'),
      accent: 'from-sky-500 to-blue-600',
    },
    {
      href: '/fuel/stock',
      icon: PackageSearch,
      title: t(locale, 'fuel.home.stock', 'Stock & carburants'),
      description: t(locale, 'fuel.home.stockDesc', 'Niveaux de cuve, entrées et mouvements'),
      accent: 'from-emerald-500 to-teal-600',
    },
    {
      href: '/fuel/sales',
      icon: Wallet,
      title: t(locale, 'fuel.home.sales', 'Ventes & caisse'),
      description: t(locale, 'fuel.home.salesDesc', 'Sessions de caisse et ventes'),
      accent: 'from-lime-500 to-emerald-600',
    },
    {
      href: '/fuel/incidents',
      icon: AlertTriangle,
      title: t(locale, 'fuel.home.incidents', 'Incidents & maintenance'),
      description: t(locale, 'fuel.home.incidentsDesc', 'Pannes, interventions et tâches'),
      accent: 'from-rose-500 to-red-600',
    },
    {
      href: '/fuel/alerts',
      icon: BellRing,
      title: t(locale, 'fuel.home.alerts', 'Alertes'),
      description: t(locale, 'fuel.home.alertsDesc', 'Cuves basses, écarts et anomalies'),
      accent: 'from-orange-500 to-amber-600',
    },
    {
      href: '/fuel/reports',
      icon: BarChart3,
      title: t(locale, 'fuel.home.reports', 'Rapports'),
      description: t(locale, 'fuel.home.reportsDesc', 'Chiffre du jour, shifts et comparaison'),
      accent: 'from-indigo-500 to-violet-600',
    },
    {
      href: '/fuel/pump',
      icon: Gauge,
      title: t(locale, 'fuel.home.pump', 'Poste pompiste'),
      description: t(locale, 'fuel.home.pumpDesc', 'Saisie des relevés compteurs et anomalies'),
      accent: 'from-cyan-500 to-indigo-600',
    },
  ];

  /**
   * Actions les plus urgentes du jour, dans l'ordre où un responsable les
   * traite : sécurité d'abord, puis argent, puis exploitation.
   */
  const urgentActions = useMemo(() => {
    if (cockpit === null) {
      return [];
    }
    const actions: Array<{ key: string; label: string; href: string; tone: 'danger' | 'warning' | 'info' }> = [];
    if (cockpit.criticalIncidents > 0) {
      actions.push({
        key: 'critical-incidents',
        label: t(locale, 'fuel.home.actCritical', 'Incidents critiques à traiter'),
        href: '/fuel/incidents',
        tone: 'danger',
      });
    }
    if (cockpit.openAlerts > 0) {
      actions.push({
        key: 'open-alerts',
        label: t(locale, 'fuel.home.actAlerts', 'Alertes non acquittées'),
        href: '/fuel/alerts',
        tone: 'warning',
      });
    }
    if (cockpit.pendingCashSessions > 0) {
      actions.push({
        key: 'pending-cash',
        label: t(locale, 'fuel.home.actCash', 'Caisses à approuver'),
        href: '/fuel/sales',
        tone: 'info',
      });
    }
    if (cockpit.lowTanks > 0) {
      actions.push({
        key: 'low-tanks',
        label: t(locale, 'fuel.home.actTanks', 'Cuves sous le seuil bas'),
        href: '/fuel/stock',
        tone: 'warning',
      });
    }
    if (cockpit.openIncidents > 0 && cockpit.criticalIncidents === 0) {
      actions.push({
        key: 'open-incidents',
        label: t(locale, 'fuel.home.actIncidents', 'Incidents ouverts'),
        href: '/fuel/incidents',
        tone: 'info',
      });
    }
    return actions;
  }, [cockpit, locale]);

  const salesAmount = cockpit?.dailySales
    ? formatAmount(cockpit.dailySales.total_amount)
    : '—';
  const salesHint = cockpit?.dailySales
    ? `${cockpit.dailySales.sales_count} ${t(locale, 'fuel.home.salesUnit', 'ventes')} · ${formatQuantity(
        cockpit.dailySales.total_quantity,
      )} L`
    : undefined;

  return (
    <ModulePageShell
      icon={Fuel}
      title={t(locale, 'fuel.home.title', 'Station-service')}
      description={t(locale, 'fuel.home.subtitle', 'Pilotage de vos stations : équipe, rotations, stock et caisse.')}
    >
      <ErrorBanner message={error} />

      <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" data-testid="fuel-cockpit">
        <StatCard
          label={t(locale, 'fuel.home.kpiSalesToday', "Chiffre d'affaires du jour")}
          value={loading ? '—' : salesAmount}
          hint={loading ? undefined : salesHint}
          href="/fuel/reports"
          tone="success"
          testId="fuel-kpi-sales"
        />
        <StatCard
          label={t(locale, 'fuel.home.kpiOpenIncidents', 'Incidents ouverts')}
          value={loading ? '—' : cockpit?.openIncidents ?? 0}
          hint={
            loading
              ? undefined
              : `${cockpit?.criticalIncidents ?? 0} ${t(locale, 'fuel.home.critical', 'critiques')}`
          }
          href="/fuel/incidents"
          tone={(cockpit?.criticalIncidents ?? 0) > 0 ? 'danger' : 'neutral'}
          testId="fuel-kpi-incidents"
        />
        <StatCard
          label={t(locale, 'fuel.home.kpiOpenAlerts', 'Alertes ouvertes')}
          value={loading ? '—' : cockpit?.openAlerts ?? 0}
          href="/fuel/alerts"
          tone={(cockpit?.openAlerts ?? 0) > 0 ? 'warning' : 'neutral'}
          testId="fuel-kpi-alerts"
        />
        <StatCard
          label={t(locale, 'fuel.home.kpiPendingCash', 'Caisses à approuver')}
          value={loading ? '—' : cockpit?.pendingCashSessions ?? 0}
          href="/fuel/sales"
          tone={(cockpit?.pendingCashSessions ?? 0) > 0 ? 'info' : 'neutral'}
          testId="fuel-kpi-cash"
        />
      </section>

      <section className="grid gap-3 sm:grid-cols-3">
        <StatCard
          label={t(locale, 'fuel.home.kpiStations', 'Stations')}
          value={loading ? '—' : cockpit?.stations ?? 0}
          href="/fuel/stations"
          testId="fuel-kpi-stations"
        />
        <StatCard
          label={t(locale, 'fuel.home.kpiShifts', 'Shifts')}
          value={loading ? '—' : cockpit?.shifts ?? 0}
          href="/fuel/rotations"
          testId="fuel-kpi-shifts"
        />
        <StatCard
          label={t(locale, 'fuel.home.kpiLowTanks', 'Cuves sous seuil')}
          value={loading ? '—' : cockpit?.lowTanks ?? 0}
          href="/fuel/stock"
          tone={(cockpit?.lowTanks ?? 0) > 0 ? 'warning' : 'neutral'}
          testId="fuel-kpi-low-tanks"
        />
      </section>

      {!loading && urgentActions.length > 0 ? (
        <section
          className="rounded-2xl border border-amber-200 bg-amber-50/70 p-5"
          data-testid="fuel-urgent-actions"
        >
          <h2 className="text-sm font-bold uppercase tracking-wide text-amber-900">
            {t(locale, 'fuel.home.urgentTitle', "À traiter aujourd'hui")}
          </h2>
          <ul className="mt-3 flex flex-wrap gap-2">
            {urgentActions.map((action) => (
              <li key={action.key}>
                <Link
                  href={action.href}
                  className="inline-flex items-center gap-2 rounded-xl border border-amber-200 bg-white px-3 py-2 text-sm font-bold text-amber-900 transition hover:border-amber-300 hover:bg-amber-100"
                  data-testid={`fuel-urgent-${action.key}`}
                >
                  <Badge tone={action.tone}>!</Badge>
                  {action.label}
                </Link>
              </li>
            ))}
          </ul>
        </section>
      ) : null}

      {!loading && cockpit !== null && cockpit.stations === 0 ? (
        <section className="rounded-2xl border border-amber-200 bg-amber-50 p-6" data-testid="fuel-empty-state">
          <h2 className="text-lg font-black tracking-tight text-amber-900">
            {t(locale, 'fuel.home.emptyTitle', 'Créez votre première station')}
          </h2>
          <p className="mt-1 text-sm text-amber-800">
            {t(locale, 'fuel.home.emptyBody', 'Commencez par déclarer une station, puis ajoutez vos employés, vos shifts et votre stock.')}
          </p>
          <Link
            href="/fuel/stations"
            className="mt-4 inline-flex rounded-xl bg-amber-600 px-4 py-2 text-sm font-black text-white transition hover:bg-amber-700"
          >
            {t(locale, 'fuel.home.setupStation', 'Créer une station')}
          </Link>
        </section>
      ) : null}

      <section className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {tiles.map((tile) => (
          <Link
            key={tile.href}
            href={tile.href}
            className={`group rounded-2xl bg-gradient-to-br ${tile.accent} p-5 text-white shadow-sm transition hover:shadow-md`}
          >
            <tile.icon className="h-8 w-8" aria-hidden="true" />
            <h3 className="mt-3 text-lg font-bold">{tile.title}</h3>
            <p className="mt-1 text-sm text-white/85">{tile.description}</p>
          </Link>
        ))}
      </section>
    </ModulePageShell>
  );
}
