'use client';

/**
 * Espace client — mes rendez-vous (#10244).
 *
 * Route : `/mes-rendez-vous`
 *
 * Mobile d'abord : cartes empilées, gros boutons, onglets À venir / Passés.
 * Le client peut annuler et déplacer un rendez-vous futur ; un rendez-vous
 * passé est en lecture seule. Aucune donnée d'un autre client n'est jamais
 * demandée : l'API filtre sur `client_user_id`.
 */

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { ApiError } from '@/lib/api-client';
import { getPreferredLocale } from '@/lib/i18n';
import { getSalonCopy } from '@/lib/i18n/salon';
import {
  addDaysIso,
  cancelMyAppointment,
  fetchMyAppointments,
  fetchRescheduleSlots,
  formatDate,
  formatPrice,
  formatTime,
  rescheduleMyAppointment,
  todayIso,
  type SalonAppointment,
  type SalonSlot,
} from '@/lib/salon-api';
import { ClientShell } from '@/modules/salon/components/ClientShell';
import { useCurrentSalon } from '@/modules/salon/components/useCurrentSalon';
import {
  EmptyState,
  ErrorNote,
  SalonButton,
  SalonCard,
  Spinner,
  StatusBadge,
} from '@/modules/salon/components/ui';

type Tab = 'upcoming' | 'past';

export default function MyAppointmentsPage() {
  const copy = getSalonCopy(getPreferredLocale());
  const { salon, loading: salonLoading, error: salonError } = useCurrentSalon();
  const [tab, setTab] = useState<Tab>('upcoming');
  const [items, setItems] = useState<SalonAppointment[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [busyId, setBusyId] = useState<number | null>(null);

  // Déplacement
  const [moving, setMoving] = useState<SalonAppointment | null>(null);
  const [moveDate, setMoveDate] = useState('');
  const [moveSlots, setMoveSlots] = useState<SalonSlot[]>([]);
  const [moveLoading, setMoveLoading] = useState(false);
  const [moveError, setMoveError] = useState<string | null>(null);

  const load = useCallback(async () => {
    if (!salon) return;
    setLoading(true);
    setError(null);
    try {
      setItems(await fetchMyAppointments(salon.slug, tab));
    } catch {
      setError('Impossible de charger vos rendez-vous.');
    } finally {
      setLoading(false);
    }
  }, [salon, tab]);

  useEffect(() => {
    void load();
  }, [load]);

  const loadMoveSlots = useCallback(
    async (appointment: SalonAppointment, date: string) => {
      if (!salon) return;
      setMoveLoading(true);
      setMoveError(null);
      try {
        const result = await fetchRescheduleSlots(salon.slug, appointment.id, date);
        setMoveSlots(result.slots);
      } catch {
        setMoveSlots([]);
      } finally {
        setMoveLoading(false);
      }
    },
    [salon],
  );

  async function cancel(appointment: SalonAppointment) {
    if (!salon) return;
    setBusyId(appointment.id);
    try {
      await cancelMyAppointment(salon.slug, appointment.id);
      await load();
    } catch (err) {
      setError(
        err instanceof ApiError && err.status === 422
          ? 'Ce rendez-vous ne peut plus être annulé.'
          : 'L’annulation a échoué.',
      );
    } finally {
      setBusyId(null);
    }
  }

  async function confirmMove(slot: SalonSlot) {
    if (!salon || !moving) return;
    setBusyId(moving.id);
    try {
      await rescheduleMyAppointment(salon.slug, moving.id, slot.start_at);
      setMoving(null);
      await load();
    } catch (err) {
      setMoveError(
        err instanceof ApiError && err.status === 409
          ? 'Ce créneau vient d’être pris. Choisissez-en un autre.'
          : err instanceof ApiError && err.status === 422
            ? copy.unavailableSlot
          : 'Le déplacement a échoué.',
      );
    } finally {
      setBusyId(null);
    }
  }

  if (salonLoading) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <Spinner label="Ouverture de votre espace…" />
      </div>
    );
  }

  if (salonError) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <ErrorNote>{salonError}</ErrorNote>
      </div>
    );
  }

  if (!salon) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <EmptyState
          title="Aucun salon rattaché"
          description="Votre compte n’est encore lié à aucun salon. Ouvrez la page du salon et connectez-vous pour le rejoindre."
          action={<SalonButton href="/">Découvrir les salons</SalonButton>}
        />
      </div>
    );
  }

  return (
    <ClientShell
      salonName={salon.name}
      headerRight={
        <Link
          href={`/coiffure/${salon.slug}`}
          className="rounded-full border border-[#D8C9B4] px-3 py-2 text-xs font-semibold text-[#5C4F41] hover:border-[#B87333]"
        >
          Le salon
        </Link>
      }
    >
      <h1 className="font-serif text-3xl tracking-tight">Mes rendez-vous</h1>
      <p className="mt-1 text-sm text-[#6B5D4D]">Annulez ou déplacez en un geste.</p>

      <div className="mt-5 flex rounded-full bg-[#F1E6D6] p-1">
        {(['upcoming', 'past'] as Tab[]).map((item) => (
          <button
            key={item}
            type="button"
            onClick={() => setTab(item)}
            className={`min-h-[40px] flex-1 rounded-full text-sm font-semibold transition ${
              tab === item ? 'bg-white text-[#14110F] shadow-sm' : 'text-[#6B5D4D]'
            }`}
          >
            {item === 'upcoming' ? 'À venir' : 'Passés'}
          </button>
        ))}
      </div>

      {error ? <div className="mt-4"><ErrorNote>{error}</ErrorNote></div> : null}

      <div className="mt-5 grid gap-3">
        {loading ? (
          <Spinner />
        ) : items.length === 0 ? (
          <EmptyState
            title={tab === 'upcoming' ? 'Aucun rendez-vous à venir' : 'Aucun rendez-vous passé'}
            description={
              tab === 'upcoming'
                ? 'Réservez votre prochain créneau : prestation, coiffeur, heure — en moins d’une minute.'
                : 'Vos rendez-vous terminés apparaîtront ici.'
            }
            action={
              tab === 'upcoming' ? (
                <SalonButton href={`/coiffure/${salon.slug}/reserver`}>Réserver</SalonButton>
              ) : undefined
            }
          />
        ) : (
          items.map((appointment) => {
            const isFuture = new Date(appointment.start_at).getTime() > Date.now();
            const canAct = isFuture && ['pending', 'confirmed'].includes(appointment.status);

            return (
              <SalonCard key={appointment.id}>
                <div className="flex items-start justify-between gap-3">
                  <div>
                    <p className="font-serif text-lg leading-tight">{appointment.service?.name ?? 'Prestation'}</p>
                    <p className="mt-0.5 text-sm text-[#6B5D4D]">
                      {formatDate(appointment.start_at, salon.timezone)} · {formatTime(appointment.start_at, salon.timezone)}
                    </p>
                    <p className="mt-0.5 text-xs text-[#8A7A66]">
                      avec {appointment.staff?.name ?? 'le salon'}
                      {appointment.price_cents ? ` · ${formatPrice(appointment.price_cents, salon.currency)}` : ''}
                    </p>
                  </div>
                  <StatusBadge status={appointment.status} />
                </div>

                {canAct ? (
                  <div className="mt-4 flex flex-wrap gap-2">
                    <SalonButton
                      variant="outline"
                      onClick={() => {
                        setMoving(appointment);
                        const today = todayIso(salon.timezone);
                        setMoveDate(today);
                        void loadMoveSlots(appointment, today);
                      }}
                    >
                      Déplacer
                    </SalonButton>
                    <SalonButton
                      variant="danger"
                      disabled={busyId === appointment.id}
                      onClick={() => cancel(appointment)}
                    >
                      {busyId === appointment.id ? 'Annulation…' : 'Annuler'}
                    </SalonButton>
                  </div>
                ) : null}
              </SalonCard>
            );
          })
        )}
      </div>

      {/* Panneau de déplacement */}
      {moving ? (
        <div className="fixed inset-0 z-50 flex items-end justify-center bg-[#14110F]/40 p-0 sm:items-center sm:p-4">
          <div className="max-h-[88vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-[#F7F1E8] p-5 sm:rounded-3xl">
            <div className="flex items-start justify-between gap-3">
              <div>
                <h2 className="font-serif text-xl">Déplacer le rendez-vous</h2>
                <p className="text-sm text-[#6B5D4D]">{moving.service?.name}</p>
              </div>
              <button
                type="button"
                onClick={() => setMoving(null)}
                className="min-h-[44px] min-w-[44px] rounded-full text-[#6B5D4D] hover:bg-[#EFE5D6]"
                aria-label="Fermer"
              >
                ✕
              </button>
            </div>

            <div className="mt-4 -mx-1 flex gap-2 overflow-x-auto pb-2">
              {Array.from({ length: 14 }, (_, i) => addDaysIso(todayIso(salon.timezone), i)).map((day) => {
                const d = new Date(`${day}T12:00:00`);
                const active = day === moveDate;
                return (
                  <button
                    key={day}
                    type="button"
                    onClick={() => {
                      setMoveDate(day);
                      void loadMoveSlots(moving, day);
                    }}
                    className={`flex min-h-[60px] min-w-[60px] flex-col items-center justify-center rounded-2xl border px-2 ${
                      active ? 'border-[#14110F] bg-[#14110F] text-[#F7F1E8]' : 'border-[#E4D9C8] bg-white'
                    }`}
                  >
                    <span className="text-[10px] uppercase opacity-70">
                      {new Intl.DateTimeFormat('fr-FR', { weekday: 'short' }).format(d)}
                    </span>
                    <span className="font-serif text-lg">{d.getDate()}</span>
                  </button>
                );
              })}
            </div>

            {moveError ? <div className="mt-3"><ErrorNote>{moveError}</ErrorNote></div> : null}

            <div className="mt-4">
              {moveLoading ? (
                <Spinner label="Créneaux…" />
              ) : moveSlots.length === 0 ? (
                <p className="py-6 text-center text-sm text-[#8A7A66]">Aucun créneau libre ce jour.</p>
              ) : (
                <div className="grid grid-cols-3 gap-2 sm:grid-cols-4">
                  {moveSlots.map((slot) => (
                    <button
                      key={`${slot.start_at}-${slot.staff_id}`}
                      type="button"
                      disabled={busyId === moving.id}
                      onClick={() => confirmMove(slot)}
                      className="min-h-[48px] rounded-xl border border-[#E4D9C8] bg-white text-sm font-semibold hover:border-[#B87333] disabled:opacity-50"
                    >
                      {formatTime(slot.start_at, salon.timezone)}
                    </button>
                  ))}
                </div>
              )}
            </div>
          </div>
        </div>
      ) : null}
    </ClientShell>
  );
}
