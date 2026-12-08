'use client';

/**
 * Vitrine publique d'un salon (#10243).
 *
 * Route : `/coiffure/[slug]`.
 *
 * Note d'architecture : la spécification nomme la vitrine `/`. Dans une
 * plateforme multi-tenant, `/` est le portail de la plateforme ; la vitrine
 * d'un tenant vit donc sous `/coiffure/{slug}` (même convention que
 * `/stay/{slug}` pour l'hôtellerie). L'espace salon reste `/salon/*`.
 */

import { useEffect, useState } from 'react';
import { useParams } from 'next/navigation';
import Link from 'next/link';
import { fetchSalonPublic, formatPrice, minutesToLabel, WEEKDAYS, type SalonHour, type SalonPublic, type SalonService, type SalonStaff } from '@/lib/salon-api';
import { SalonPublicShell } from '@/modules/public-surfaces/salon/components/SalonPublicShell';
import { EmptyState, ErrorNote, SalonButton, SalonCard, Spinner } from '@/modules/public-surfaces/salon/components/ui';

type Payload = { salon: SalonPublic; services: SalonService[]; staff: SalonStaff[]; hours: SalonHour[] };

export default function SalonVitrinePage() {
  const params = useParams<{ slug: string }>();
  const slug = params?.slug ?? '';
  const [data, setData] = useState<Payload | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (!slug) return;
    let alive = true;
    fetchSalonPublic(slug)
      .then((payload) => alive && setData(payload))
      .catch(() => alive && setError('Ce salon est introuvable ou n’est pas encore ouvert à la réservation.'));
    return () => {
      alive = false;
    };
  }, [slug]);

  if (error) {
    return (
      <div className="mx-auto max-w-2xl px-4 py-24">
        <ErrorNote>{error}</ErrorNote>
      </div>
    );
  }

  if (!data) {
    return (
      <div className="mx-auto max-w-2xl px-4 py-24">
        <Spinner label="Ouverture du salon…" />
      </div>
    );
  }

  const { salon, services, staff, hours } = data;

  return (
    <SalonPublicShell slug={slug} name={salon.name}>
      {/* Hero */}
      <section className="relative overflow-hidden border-b border-[#E4D9C8]">
        <div className="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[1.15fr_0.85fr] lg:py-20">
          <div>
            <p className="mb-4 inline-flex items-center gap-2 rounded-full border border-[#D8C9B4] bg-white/60 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.2em] text-[#8A6A45]">
              <span className="h-1.5 w-1.5 rounded-full bg-[#B87333]" />
              Salon de coiffure
            </p>
            <h1 className="font-serif text-4xl leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">
              {salon.name}
            </h1>
            <p className="mt-5 max-w-xl text-base leading-relaxed text-[#5C4F41]">
              {salon.description ??
                'Coupe, couleur, soin : prenez rendez-vous en ligne en moins d’une minute, choisissez votre coiffeur et votre créneau.'}
            </p>

            <div className="mt-8 flex flex-wrap items-center gap-3">
              <SalonButton href={`/coiffure/${slug}/reserver`}>Réserver un créneau</SalonButton>
              <SalonButton href="/mes-rendez-vous" variant="outline">
                Mes rendez-vous
              </SalonButton>
            </div>

            <dl className="mt-10 grid gap-4 text-sm sm:grid-cols-2">
              {salon.address ? (
                <div>
                  <dt className="text-[11px] uppercase tracking-[0.16em] text-[#8A7A66]">Adresse</dt>
                  <dd className="mt-1 text-[#14110F]">{salon.address}</dd>
                </div>
              ) : null}
              {salon.phone ? (
                <div>
                  <dt className="text-[11px] uppercase tracking-[0.16em] text-[#8A7A66]">Téléphone</dt>
                  <dd className="mt-1 text-[#14110F]">
                    <a href={`tel:${salon.phone}`} className="hover:text-[#B87333]">
                      {salon.phone}
                    </a>
                  </dd>
                </div>
              ) : null}
            </dl>
          </div>

          <SalonCard className="self-start">
            <h2 className="font-serif text-xl">Horaires d’ouverture</h2>
            <ul className="mt-4 divide-y divide-[#EFE5D6] text-sm">
              {hours.length === 0 ? (
                <li className="py-3 text-[#8A7A66]">Horaires non renseignés.</li>
              ) : (
                hours.map((hour) => (
                  <li key={hour.weekday} className="flex items-center justify-between py-2.5">
                    <span className="text-[#5C4F41]">{WEEKDAYS[hour.weekday - 1]}</span>
                    <span className={hour.closed ? 'text-[#A99A87]' : 'font-medium text-[#14110F]'}>
                      {hour.closed
                        ? 'Fermé'
                        : `${minutesToLabel(hour.open_min)} – ${minutesToLabel(hour.close_min)}`}
                    </span>
                  </li>
                ))
              )}
            </ul>
          </SalonCard>
        </div>
      </section>

      {/* Prestations */}
      <section id="prestations" className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <div className="mb-6 flex items-end justify-between gap-4">
          <h2 className="font-serif text-3xl tracking-tight">Prestations</h2>
          <span className="text-xs uppercase tracking-[0.18em] text-[#8A7A66]">Tarifs TTC</span>
        </div>

        {services.length === 0 ? (
          <EmptyState
            title="Le catalogue arrive"
            description="Le salon n’a pas encore publié ses prestations. Appelez-le pour connaître les tarifs."
          />
        ) : (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {services.map((service) => (
              <SalonCard key={service.id} className="flex flex-col justify-between">
                <div>
                  <h3 className="font-serif text-lg">{service.name}</h3>
                  {service.description ? (
                    <p className="mt-1.5 text-sm leading-relaxed text-[#6B5D4D]">{service.description}</p>
                  ) : null}
                </div>
                <div className="mt-5 flex items-center justify-between border-t border-[#EFE5D6] pt-4">
                  <span className="text-xs uppercase tracking-[0.14em] text-[#8A7A66]">
                    {service.duration_min} min
                  </span>
                  <span className="font-serif text-lg text-[#B87333]">
                    {formatPrice(service.price_cents, salon.currency)}
                  </span>
                </div>
              </SalonCard>
            ))}
          </div>
        )}
      </section>

      {/* Équipe */}
      <section id="equipe" className="border-y border-[#E4D9C8] bg-[#FBF7F0]">
        <div className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
          <h2 className="mb-6 font-serif text-3xl tracking-tight">L’équipe</h2>
          {staff.length === 0 ? (
            <EmptyState title="L’équipe se présente bientôt" description="Les coiffeurs du salon seront affichés ici." />
          ) : (
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              {staff.map((member) => (
                <SalonCard key={member.id} className="text-center">
                  <div
                    className="mx-auto flex h-16 w-16 items-center justify-center rounded-full font-serif text-xl text-white"
                    style={{ backgroundColor: member.color || '#B87333' }}
                  >
                    {member.name.slice(0, 1).toUpperCase()}
                  </div>
                  <h3 className="mt-3 font-serif text-lg">{member.name}</h3>
                  {member.title ? <p className="text-xs uppercase tracking-[0.14em] text-[#8A7A66]">{member.title}</p> : null}
                  {member.bio ? <p className="mt-2 text-sm leading-relaxed text-[#6B5D4D]">{member.bio}</p> : null}
                </SalonCard>
              ))}
            </div>
          )}
        </div>
      </section>

      {/* CTA final */}
      <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        <div className="rounded-3xl bg-[#14110F] px-6 py-12 text-center text-[#F7F1E8] sm:px-12">
          <h2 className="font-serif text-3xl tracking-tight sm:text-4xl">Votre prochain rendez-vous</h2>
          <p className="mx-auto mt-3 max-w-lg text-sm text-[#C9BBA8]">
            Choisissez votre prestation, votre coiffeur et votre créneau. Vous recevez la confirmation à l’écran et
            retrouvez tout dans votre espace.
          </p>
          <div className="mt-7 flex flex-wrap justify-center gap-3">
            <Link
              href={`/coiffure/${slug}/reserver`}
              className="inline-flex min-h-[44px] items-center rounded-full bg-[#B87333] px-6 text-sm font-semibold text-white hover:bg-[#A2652C]"
            >
              Réserver maintenant
            </Link>
            <Link
              href={`/coiffure/${slug}/connexion`}
              className="inline-flex min-h-[44px] items-center rounded-full border border-[#F7F1E8]/25 px-6 text-sm font-semibold text-[#F7F1E8] hover:border-[#B87333]"
            >
              J’ai déjà un compte
            </Link>
          </div>
        </div>
      </section>
    </SalonPublicShell>
  );
}
