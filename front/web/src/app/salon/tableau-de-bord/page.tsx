'use client';

/**
 * Espace salon — tableau de bord (#10244).
 *
 * Route : `/salon/tableau-de-bord`
 *
 * RDV du jour, CA prévisionnel (jour / semaine), taux de remplissage,
 * nouveaux clients sur 30 jours, prochains rendez-vous.
 */

import Link from 'next/link';
import { formatPrice, formatTime, type SalonAppointment } from '@/lib/salon-api';
import { SalonAccessGate } from '@/modules/salon/components/SalonAccessGate';
import { SalonShell } from '@/modules/salon/components/SalonShell';
import { EmptyState, SalonCard, SalonSectionTitle, StatusBadge } from '@/modules/salon/components/ui';

function AppointmentRow({ appointment, currency, timezone }: { appointment: SalonAppointment; currency: string; timezone: string }) {
  return (
    <li className="flex items-center justify-between gap-3 border-b border-[#EFE5D6] py-3 last:border-0">
      <div className="min-w-0">
        <p className="truncate text-sm font-medium">
          {formatTime(appointment.start_at, timezone)} · {appointment.client_name ?? 'Client'}
        </p>
        <p className="truncate text-xs text-[#8A7A66]">
          {appointment.service?.name ?? 'Prestation'} · {appointment.staff?.name ?? '—'}
        </p>
      </div>
      <div className="flex shrink-0 items-center gap-2">
        <span className="text-xs text-[#6B5D4D]">{formatPrice(appointment.price_cents, currency)}</span>
        <StatusBadge status={appointment.status} />
      </div>
    </li>
  );
}

export default function SalonDashboardPage() {
  return (
    <SalonAccessGate>
      {({ salonName, isOwner, dashboard }) => (
        <SalonShell salonName={salonName} isOwner={isOwner}>
          <div className="flex flex-wrap items-end justify-between gap-3">
            <div>
              <h1 className="font-serif text-3xl tracking-tight">Tableau de bord</h1>
              <p className="mt-1 text-sm text-[#6B5D4D]">
                {new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }).format(
                  new Date(`${dashboard.today.date}T12:00:00`),
                )}
              </p>
            </div>
            <Link
              href="/salon/agenda"
              className="inline-flex min-h-[44px] items-center rounded-full bg-[#14110F] px-5 text-sm font-semibold text-[#F7F1E8]"
            >
              Ouvrir l’agenda
            </Link>
          </div>

          {/* KPI */}
          <div className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <SalonCard>
              <p className="text-[11px] uppercase tracking-[0.16em] text-[#8A7A66]">Rendez-vous du jour</p>
              <p className="mt-2 font-serif text-3xl">{dashboard.today.appointments_count}</p>
            </SalonCard>
            <SalonCard>
              <p className="text-[11px] uppercase tracking-[0.16em] text-[#8A7A66]">CA prévisionnel (jour)</p>
              <p className="mt-2 font-serif text-3xl text-[#B87333]">{formatPrice(dashboard.today.revenue_cents, dashboard.currency)}</p>
            </SalonCard>
            <SalonCard>
              <p className="text-[11px] uppercase tracking-[0.16em] text-[#8A7A66]">CA prévisionnel (7 j)</p>
              <p className="mt-2 font-serif text-3xl">{formatPrice(dashboard.week.revenue_cents, dashboard.currency)}</p>
            </SalonCard>
            <SalonCard>
              <p className="text-[11px] uppercase tracking-[0.16em] text-[#8A7A66]">Remplissage</p>
              <p className="mt-2 font-serif text-3xl">{Math.round(dashboard.today.fill_rate * 100)}%</p>
              <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-[#EFE5D6]">
                <div
                  className="h-full rounded-full bg-[#B87333]"
                  style={{ width: `${Math.min(100, Math.round(dashboard.today.fill_rate * 100))}%` }}
                />
              </div>
            </SalonCard>
          </div>

          <div className="mt-8 grid gap-6 lg:grid-cols-2">
            <section>
              <SalonSectionTitle hint={`${dashboard.today.appointments_count} RDV`}>Aujourd’hui</SalonSectionTitle>
              {dashboard.today_appointments.length === 0 ? (
                <EmptyState
                  title="Journée libre"
                  description="Aucun rendez-vous aujourd’hui. L’agenda est ouvert aux réservations en ligne."
                />
              ) : (
                <SalonCard>
                  <ul>
                    {dashboard.today_appointments.map((appointment) => (
                      <AppointmentRow key={appointment.id} appointment={appointment} currency={dashboard.currency} timezone={dashboard.timezone} />
                    ))}
                  </ul>
                </SalonCard>
              )}
            </section>

            <section>
              <SalonSectionTitle hint={`${dashboard.new_clients_30d} nouveaux / 30 j`}>À venir</SalonSectionTitle>
              {dashboard.upcoming.length === 0 ? (
                <EmptyState title="Rien de prévu" description="Les prochains rendez-vous confirmés apparaîtront ici." />
              ) : (
                <SalonCard>
                  <ul>
                    {dashboard.upcoming.map((appointment) => (
                      <AppointmentRow key={appointment.id} appointment={appointment} currency={dashboard.currency} timezone={dashboard.timezone} />
                    ))}
                  </ul>
                </SalonCard>
              )}
            </section>
          </div>
        </SalonShell>
      )}
    </SalonAccessGate>
  );
}
