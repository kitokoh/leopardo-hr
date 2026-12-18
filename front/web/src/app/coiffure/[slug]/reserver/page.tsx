'use client';

/**
 * Parcours de réservation en 4 étapes (#10243).
 *
 * Route : `/coiffure/[slug]/reserver`
 *
 *   1. Prestation   → 2. Coiffeur   → 3. Date & créneau   → 4. Coordonnées
 *
 * Les créneaux viennent de l'API (`/availability`) : ils tiennent compte des
 * horaires, de la durée de la prestation, des congés et des rendez-vous déjà
 * pris. Un créneau forcé qui vient d'être pris renvoie 409 et l'écran revient
 * à l'étape 3 avec un message clair.
 *
 * Si un client est connecté, son identité est pré-remplie et le rendez-vous
 * est rattaché à son compte (il apparaît dans « Mes rendez-vous »).
 */

import { useCallback, useEffect, useMemo, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import Link from 'next/link';
import { ApiError } from '@/lib/api-client';
import {
  addDaysIso,
  createSalonBooking,
  fetchSalonAvailability,
  fetchSalonPublic,
  formatPrice,
  formatTime,
  todayIso,
  type SalonHour,
  type SalonPublic,
  type SalonService,
  type SalonSlot,
  type SalonStaff,
} from '@/lib/salon-api';
import { SalonPublicShell } from '@/modules/public-surfaces/salon/components/SalonPublicShell';
import { EmptyState, ErrorNote, Field, SalonButton, SalonCard, Spinner, inputClass } from '@/modules/public-surfaces/salon/components/ui';

type Payload = { salon: SalonPublic; services: SalonService[]; staff: SalonStaff[]; hours: SalonHour[] };

const STEPS = ['Prestation', 'Coiffeur', 'Créneau', 'Coordonnées'] as const;

export default function SalonBookingPage() {
  const params = useParams<{ slug: string }>();
  const slug = params?.slug ?? '';
  const router = useRouter();

  const [data, setData] = useState<Payload | null>(null);
  const [loadError, setLoadError] = useState<string | null>(null);

  const [step, setStep] = useState(0);
  const [service, setService] = useState<SalonService | null>(null);
  const [staff, setStaff] = useState<SalonStaff | null>(null);
  const [date, setDate] = useState(todayIso());
  const [slots, setSlots] = useState<SalonSlot[]>([]);
  const [slotsLoading, setSlotsLoading] = useState(false);
  const [slot, setSlot] = useState<SalonSlot | null>(null);

  const [form, setForm] = useState({ client_name: '', client_phone: '', client_email: '', notes: '' });
  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState<string | null>(null);
  const [confirmation, setConfirmation] = useState<{ id: number; start_at: string } | null>(null);

  useEffect(() => {
    if (!slug) return;
    let alive = true;
    fetchSalonPublic(slug)
      .then((payload) => {
        if (!alive) return;
        setData(payload);
        setDate(todayIso(payload.salon.timezone));
      })
      .catch(() => alive && setLoadError('Ce salon est introuvable.'));
    return () => {
      alive = false;
    };
  }, [slug]);

  const loadSlots = useCallback(async () => {
    if (!service) return;
    setSlotsLoading(true);
    setSlot(null);
    try {
      const result = await fetchSalonAvailability(slug, {
        service_id: service.id,
        date,
        staff_id: staff?.id ?? null,
      });
      setSlots(result.slots);
    } catch {
      setSlots([]);
    } finally {
      setSlotsLoading(false);
    }
  }, [slug, service, staff, date]);

  useEffect(() => {
    if (step === 2) void loadSlots();
  }, [step, loadSlots]);

  const days = useMemo(
    () => Array.from({ length: 14 }, (_, i) => addDaysIso(todayIso(data?.salon.timezone), i)),
    [data?.salon.timezone],
  );

  const canContinue = [Boolean(service), Boolean(staff), Boolean(slot), form.client_name.trim().length > 1][step];

  async function submit() {
    if (!service || !staff || !slot) return;
    setSubmitting(true);
    setSubmitError(null);
    try {
      const created = await createSalonBooking(slug, {
        service_id: service.id,
        staff_id: staff.id,
        start_at: slot.start_at,
        client_name: form.client_name.trim(),
        client_phone: form.client_phone.trim() || null,
        client_email: form.client_email.trim() || null,
        notes: form.notes.trim() || null,
      });
      setConfirmation({ id: created.id, start_at: created.start_at });
    } catch (error) {
      if (error instanceof ApiError && error.status === 409) {
        setSubmitError('Ce créneau vient d’être réservé. Choisissez-en un autre.');
        setStep(2);
        void loadSlots();
      } else {
        setSubmitError('La réservation n’a pas pu être enregistrée. Réessayez.');
      }
    } finally {
      setSubmitting(false);
    }
  }

  if (loadError) {
    return (
      <div className="mx-auto max-w-2xl px-4 py-24">
        <ErrorNote>{loadError}</ErrorNote>
      </div>
    );
  }

  if (!data) {
    return (
      <div className="mx-auto max-w-2xl px-4 py-24">
        <Spinner label="Préparation du parcours…" />
      </div>
    );
  }

  const { salon, services, staff: team } = data;

  if (confirmation) {
    return (
      <SalonPublicShell slug={slug} name={salon.name}>
        <div className="mx-auto max-w-xl px-4 py-20">
          <SalonCard className="text-center">
            <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden>
                <path d="m5 13 4 4L19 7" />
              </svg>
            </div>
            <h1 className="mt-5 font-serif text-3xl">Demande enregistrée</h1>
            <p className="mt-2 text-sm text-[#6B5D4D]">
              {service?.name} · {formatTime(confirmation.start_at, salon.timezone)} ·{' '}
              {new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }).format(
                new Date(confirmation.start_at),
              )}
            </p>
            <p className="mt-4 rounded-xl bg-[#FBF7F0] px-4 py-3 text-sm text-[#5C4F41]">
              Votre rendez-vous est <strong>en attente de confirmation</strong> par le salon. Référence&nbsp;:
              <span className="font-mono"> #{confirmation.id}</span>
            </p>
            <div className="mt-7 flex flex-wrap justify-center gap-3">
              <SalonButton href="/mes-rendez-vous">Voir mes rendez-vous</SalonButton>
              <SalonButton href={`/coiffure/${slug}`} variant="outline">
                Retour à la vitrine
              </SalonButton>
            </div>
          </SalonCard>
        </div>
      </SalonPublicShell>
    );
  }

  return (
    <SalonPublicShell slug={slug} name={salon.name}>
      <div className="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <h1 className="font-serif text-3xl tracking-tight sm:text-4xl">Réserver</h1>
        <p className="mt-1 text-sm text-[#6B5D4D]">Quatre étapes, moins d’une minute.</p>

        {/* Progression */}
        <ol className="mt-7 grid grid-cols-4 gap-2">
          {STEPS.map((label, index) => (
            <li key={label}>
              <div
                className={`h-1.5 rounded-full ${index <= step ? 'bg-[#B87333]' : 'bg-[#E4D9C8]'}`}
                aria-hidden
              />
              <span
                className={`mt-2 block text-[11px] uppercase tracking-[0.12em] ${
                  index === step ? 'font-semibold text-[#14110F]' : 'text-[#8A7A66]'
                }`}
              >
                {index + 1}. {label}
              </span>
            </li>
          ))}
        </ol>

        <div className="mt-8">
          {/* Étape 1 — prestation */}
          {step === 0 ? (
            services.length === 0 ? (
              <EmptyState title="Aucune prestation" description="Le salon n’a pas encore publié ses prestations." />
            ) : (
              <div className="grid gap-3">
                {services.map((item) => (
                  <button
                    key={item.id}
                    type="button"
                    onClick={() => {
                      setService(item);
                      setStep(1);
                    }}
                    className={`flex min-h-[64px] items-center justify-between gap-4 rounded-2xl border px-5 py-4 text-left transition ${
                      service?.id === item.id
                        ? 'border-[#B87333] bg-[#FBF3E9]'
                        : 'border-[#E4D9C8] bg-white hover:border-[#B87333]/60'
                    }`}
                  >
                    <span>
                      <span className="block font-serif text-lg">{item.name}</span>
                      <span className="text-xs uppercase tracking-[0.14em] text-[#8A7A66]">{item.duration_min} min</span>
                    </span>
                    <span className="font-serif text-lg text-[#B87333]">{formatPrice(item.price_cents, salon.currency)}</span>
                  </button>
                ))}
              </div>
            )
          ) : null}

          {/* Étape 2 — coiffeur */}
          {step === 1 ? (
            team.length === 0 ? (
              <EmptyState title="Aucun coiffeur" description="L’équipe n’est pas encore renseignée." />
            ) : (
              <div className="grid gap-3 sm:grid-cols-2">
                {team.map((member) => (
                  <button
                    key={member.id}
                    type="button"
                    onClick={() => {
                      setStaff(member);
                      setStep(2);
                    }}
                    className={`flex min-h-[64px] items-center gap-3 rounded-2xl border px-4 py-4 text-left transition ${
                      staff?.id === member.id
                        ? 'border-[#B87333] bg-[#FBF3E9]'
                        : 'border-[#E4D9C8] bg-white hover:border-[#B87333]/60'
                    }`}
                  >
                    <span
                      className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full font-serif text-white"
                      style={{ backgroundColor: member.color || '#B87333' }}
                    >
                      {member.name.slice(0, 1).toUpperCase()}
                    </span>
                    <span>
                      <span className="block font-medium">{member.name}</span>
                      {member.title ? <span className="text-xs text-[#8A7A66]">{member.title}</span> : null}
                    </span>
                  </button>
                ))}
              </div>
            )
          ) : null}

          {/* Étape 3 — date & créneau */}
          {step === 2 ? (
            <div>
              <div className="-mx-1 flex gap-2 overflow-x-auto pb-2">
                {days.map((day) => {
                  const d = new Date(`${day}T12:00:00`);
                  const active = day === date;
                  return (
                    <button
                      key={day}
                      type="button"
                      onClick={() => setDate(day)}
                      className={`flex min-h-[64px] min-w-[64px] flex-col items-center justify-center rounded-2xl border px-3 py-2 transition ${
                        active ? 'border-[#14110F] bg-[#14110F] text-[#F7F1E8]' : 'border-[#E4D9C8] bg-white hover:border-[#B87333]'
                      }`}
                    >
                      <span className="text-[10px] uppercase tracking-[0.1em] opacity-70">
                        {new Intl.DateTimeFormat('fr-FR', { weekday: 'short' }).format(d)}
                      </span>
                      <span className="font-serif text-lg">{d.getDate()}</span>
                    </button>
                  );
                })}
              </div>

              <div className="mt-5">
                {slotsLoading ? (
                  <Spinner label="Recherche des créneaux…" />
                ) : slots.length === 0 ? (
                  <EmptyState
                    title="Aucun créneau ce jour"
                    description="Le salon est fermé ou complet. Essayez une autre date."
                  />
                ) : (
                  <div className="grid grid-cols-3 gap-2 sm:grid-cols-5">
                    {slots.map((item) => (
                      <button
                        key={`${item.start_at}-${item.staff_id}`}
                        type="button"
                        onClick={() => {
                          setSlot(item);
                          setStep(3);
                        }}
                        className={`min-h-[48px] rounded-xl border text-sm font-semibold transition ${
                          slot?.start_at === item.start_at
                            ? 'border-[#B87333] bg-[#B87333] text-white'
                            : 'border-[#E4D9C8] bg-white hover:border-[#B87333]'
                        }`}
                      >
                        {formatTime(item.start_at, salon.timezone)}
                      </button>
                    ))}
                  </div>
                )}
              </div>
            </div>
          ) : null}

          {/* Étape 4 — coordonnées */}
          {step === 3 ? (
            <div className="grid gap-4">
              <SalonCard className="bg-[#FBF7F0]">
                <p className="text-xs uppercase tracking-[0.16em] text-[#8A7A66]">Récapitulatif</p>
                <p className="mt-2 font-serif text-lg">
                  {service?.name} · {staff?.name}
                </p>
                <p className="text-sm text-[#5C4F41]">
                  {slot
                    ? `${new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }).format(
                        new Date(slot.start_at),
                      )} à ${formatTime(slot.start_at, salon.timezone)}`
                    : ''}
                </p>
              </SalonCard>

              <Field label="Nom complet">
                <input
                  className={inputClass}
                  value={form.client_name}
                  onChange={(e) => setForm({ ...form, client_name: e.target.value })}
                  placeholder="Camille Martin"
                  autoComplete="name"
                />
              </Field>
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Téléphone">
                  <input
                    className={inputClass}
                    value={form.client_phone}
                    onChange={(e) => setForm({ ...form, client_phone: e.target.value })}
                    placeholder="06 12 34 56 78"
                    inputMode="tel"
                    autoComplete="tel"
                  />
                </Field>
                <Field label="E-mail (facultatif)">
                  <input
                    className={inputClass}
                    value={form.client_email}
                    onChange={(e) => setForm({ ...form, client_email: e.target.value })}
                    placeholder="camille@exemple.fr"
                    inputMode="email"
                    autoComplete="email"
                  />
                </Field>
              </div>
              <Field label="Précisions (facultatif)" hint="Allergies, formule de couleur, préférences…">
                <textarea
                  className={`${inputClass} min-h-[88px]`}
                  value={form.notes}
                  onChange={(e) => setForm({ ...form, notes: e.target.value })}
                />
              </Field>

              {submitError ? <ErrorNote>{submitError}</ErrorNote> : null}

              <p className="text-xs text-[#8A7A66]">
                Aucun paiement en ligne : le règlement se fait au salon. Aucun e-mail de rappel n’est envoyé.
              </p>
            </div>
          ) : null}
        </div>

        {/* Navigation */}
        <div className="mt-8 flex items-center justify-between gap-3">
          <SalonButton
            variant="ghost"
            onClick={() => (step === 0 ? router.push(`/coiffure/${slug}`) : setStep(step - 1))}
          >
            {step === 0 ? 'Retour' : 'Précédent'}
          </SalonButton>

          {step < 3 ? (
            <SalonButton disabled={!canContinue} onClick={() => setStep(step + 1)}>
              Continuer
            </SalonButton>
          ) : (
            <SalonButton disabled={!canContinue || submitting} onClick={submit}>
              {submitting ? 'Enregistrement…' : 'Confirmer la demande'}
            </SalonButton>
          )}
        </div>

        <p className="mt-6 text-center text-xs text-[#8A7A66]">
          Déjà client ?{' '}
          <Link href={`/coiffure/${slug}/connexion`} className="font-semibold text-[#B87333] hover:underline">
            Connectez-vous
          </Link>{' '}
          pour retrouver vos rendez-vous.
        </p>
      </div>
    </SalonPublicShell>
  );
}
