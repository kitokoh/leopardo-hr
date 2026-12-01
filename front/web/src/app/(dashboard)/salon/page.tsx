'use client';

/**
 * SalonManager (SALON-001) — hub de la verticale coiffure / esthétique.
 *
 * Affiche les indicateurs du jour et du mois (`GET /salon-manager/dashboard`)
 * puis les tuiles de navigation vers les sous-espaces : agenda, clients,
 * prestations, équipe, horaires, vitrine publique.
 *
 * Un collaborateur non gestionnaire voit SES chiffres : le serveur restreint
 * déjà le périmètre (`SalonDashboardController`), la page n'a rien à filtrer.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { CalendarClock, Clock, Contact, Globe2, Scissors, Sparkles, Users } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getSalonDashboard, type SalonDashboard } from '@/lib/salon-api';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

function formatAmount(value: number | string | undefined, locale: string, currency = 'EUR'): string {
  if (value === undefined || value === null || value === '') return '—';
  const numeric = typeof value === 'string' ? Number(value) : value;
  if (Number.isNaN(numeric)) return String(value);
  return `${numeric.toLocaleString(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;
}

export default function SalonHomePage() {
  const locale = getPreferredLocale();
  const [dashboard, setDashboard] = useState<SalonDashboard | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setDashboard(await getSalonDashboard());
    } catch {
      setError(t(locale, 'salon.common.loadError', 'Impossible de charger les données du salon.'));
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    void load();
  }, [load]);

  const kpis = dashboard
    ? [
        {
          label: t(locale, 'salon.home.kpiToday', 'Rendez-vous du jour'),
          value: dashboard.today.appointments.toLocaleString(locale),
        },
        {
          label: t(locale, 'salon.home.kpiExpected', 'Recette attendue du jour'),
          value: formatAmount(dashboard.today.expected_revenue, locale),
        },
        {
          label: t(locale, 'salon.home.kpiMonthRevenue', 'Chiffre d’affaires du mois'),
          value: formatAmount(dashboard.month.revenue, locale),
        },
        {
          label: t(locale, 'salon.home.kpiClients', 'Clients actifs'),
          value: dashboard.catalogue.active_clients.toLocaleString(locale),
        },
      ]
    : [];

  const tiles = [
    {
      href: '/salon/appointments',
      icon: CalendarClock,
      title: t(locale, 'salon.appointments.title', 'Agenda'),
      description: t(locale, 'salon.home.appointmentsDesc', 'Rendez-vous du jour, prise de rendez-vous, arrivées et encaissement.'),
      accent: 'from-cyan-500 to-blue-600',
    },
    {
      href: '/salon/clients',
      icon: Users,
      title: t(locale, 'salon.clients.title', 'Clients'),
      description: t(locale, 'salon.home.clientsDesc', 'Fiches clients, coordonnées, préférences et historique de visites.'),
      accent: 'from-emerald-500 to-teal-600',
    },
    {
      href: '/salon/services',
      icon: Sparkles,
      title: t(locale, 'salon.services.title', 'Prestations & tarifs'),
      description: t(locale, 'salon.home.servicesDesc', 'Coupes, colorations, soins : durée, battement et prix.'),
      accent: 'from-violet-500 to-purple-600',
    },
    {
      href: '/salon/staff',
      icon: Contact,
      title: t(locale, 'salon.staff.title', 'Équipe'),
      description: t(locale, 'salon.home.staffDesc', 'Coiffeurs, esthéticiennes, accueil et rattachement aux comptes.'),
      accent: 'from-amber-500 to-orange-600',
    },
    {
      href: '/salon/hours',
      icon: Clock,
      title: t(locale, 'salon.hours.title', 'Horaires'),
      description: t(locale, 'salon.home.hoursDesc', 'Ouverture du salon et disponibilités par collaborateur.'),
      accent: 'from-rose-500 to-pink-600',
    },
    {
      href: '/salon/publication',
      icon: Globe2,
      title: t(locale, 'salon.publication.title', 'Vitrine & réservation'),
      description: t(locale, 'salon.home.publicationDesc', 'Publier le salon et ouvrir la réservation en ligne.'),
      accent: 'from-slate-600 to-slate-800',
    },
  ];

  return (
    <ModulePageShell
      icon={Scissors}
      title={t(locale, 'salon.section.title', 'SalonManager')}
      description={t(locale, 'salon.section.subtitle', 'Salon de coiffure & institut de beauté : prestations, agenda, clients, équipe.')}
    >
      <div className="space-y-6">
        {error ? (
          <div className="flex items-center justify-between gap-4 rounded-lg bg-red-50 px-4 py-3">
            <p className="text-sm font-semibold text-red-700">{error}</p>
            <button
              type="button"
              onClick={() => void load()}
              className="rounded-lg bg-red-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-700"
            >
              {t(locale, 'salon.common.retry', 'Réessayer')}
            </button>
          </div>
        ) : null}

        <section aria-label={t(locale, 'salon.home.kpisTitle', 'Indicateurs')}>
          <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
            {loading
              ? Array.from({ length: 4 }, (_, i) => (
                  <div key={i} className="h-24 animate-pulse rounded-2xl border border-slate-200/60 bg-white/60" />
                ))
              : kpis.map((kpi) => (
                  <div key={kpi.label} className="rounded-2xl border border-slate-200/60 bg-white/80 p-4 shadow-sm backdrop-blur-xl">
                    <p className="text-xs font-black uppercase tracking-widest text-slate-500">{kpi.label}</p>
                    <p className="mt-2 text-2xl font-black tracking-tight text-slate-950">{kpi.value}</p>
                  </div>
                ))}
          </div>
        </section>

        <section aria-label={t(locale, 'salon.home.tilesTitle', 'Espaces de gestion')}>
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {tiles.map((tile) => (
              <Link
                key={tile.href}
                href={tile.href}
                className="group relative overflow-hidden rounded-2xl border border-slate-200/60 bg-white/80 p-5 shadow-sm backdrop-blur-xl transition hover:-translate-y-0.5 hover:shadow-md"
              >
                <span className={`inline-flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br ${tile.accent} text-white shadow`}>
                  <tile.icon className="h-5 w-5" aria-hidden="true" />
                </span>
                <h2 className="mt-3 text-base font-black tracking-tight text-slate-950">{tile.title}</h2>
                <p className="mt-1 text-sm leading-relaxed text-slate-600">{tile.description}</p>
              </Link>
            ))}
          </div>
        </section>

        <section aria-label={t(locale, 'salon.home.monthTitle', 'Activité du mois')}>
          <h2 className="mb-3 text-lg font-black tracking-tight text-slate-950">
            {t(locale, 'salon.home.monthTitle', 'Activité du mois')}
          </h2>
          {loading ? (
            <div className="h-24 animate-pulse rounded-2xl border border-slate-200/60 bg-white/60" />
          ) : (
            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
              <div className="rounded-2xl border border-slate-200/60 bg-white/80 p-5 shadow-sm backdrop-blur-xl">
                <h3 className="text-sm font-black uppercase tracking-widest text-slate-500">
                  {t(locale, 'salon.home.byService', 'Par prestation')}
                </h3>
                {(dashboard?.month.revenue_by_service.length ?? 0) === 0 ? (
                  <p className="mt-3 text-sm text-slate-500">
                    {t(locale, 'salon.home.noData', 'Aucun rendez-vous terminé ce mois-ci.')}
                  </p>
                ) : (
                  <ul className="mt-3 space-y-2 text-sm">
                    {dashboard?.month.revenue_by_service.map((row) => (
                      <li key={row.service_id} className="flex items-center justify-between gap-3">
                        <span className="text-slate-600">
                          {t(locale, 'salon.home.service', 'Prestation')} #{row.service_id} · {row.count}
                        </span>
                        <span className="font-bold text-slate-900">{formatAmount(row.revenue, locale)}</span>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
              <div className="rounded-2xl border border-slate-200/60 bg-white/80 p-5 shadow-sm backdrop-blur-xl">
                <h3 className="text-sm font-black uppercase tracking-widest text-slate-500">
                  {t(locale, 'salon.home.byStaff', 'Par collaborateur')}
                </h3>
                {(dashboard?.month.revenue_by_staff.length ?? 0) === 0 ? (
                  <p className="mt-3 text-sm text-slate-500">
                    {t(locale, 'salon.home.noData', 'Aucun rendez-vous terminé ce mois-ci.')}
                  </p>
                ) : (
                  <ul className="mt-3 space-y-2 text-sm">
                    {dashboard?.month.revenue_by_staff.map((row) => (
                      <li key={row.staff_id} className="flex items-center justify-between gap-3">
                        <span className="text-slate-600">
                          {t(locale, 'salon.home.staff', 'Collaborateur')} #{row.staff_id} · {row.count}
                        </span>
                        <span className="font-bold text-slate-900">{formatAmount(row.revenue, locale)}</span>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
            </div>
          )}
        </section>
      </div>
    </ModulePageShell>
  );
}
