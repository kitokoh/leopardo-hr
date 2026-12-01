import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { MapPin, Phone, Scissors } from 'lucide-react';

import { getPublicSalon } from '@/lib/salons-public-api';
import { SalonBookingWidget } from './booking-widget';

/**
 * Fiche publique d'un salon de coiffure / institut de beauté (SALON-001).
 *
 * Server Component : la fiche est lue côté serveur (SEO, premier rendu sans
 * JS). Le backend applique le périmètre de publication — un salon non publié
 * ou incomplet répond 404, et cette page rend `notFound()` : jamais une fiche
 * vide ni un message qui révélerait l'existence d'un salon non publié.
 *
 * Le parcours de réservation est un composant CLIENT (`SalonBookingWidget`) :
 * il interroge les créneaux réels et envoie la demande.
 */

const WEEKDAY_LABELS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

const CATEGORY_LABELS: Record<string, string> = {
  hair: 'Coiffure',
  beauty: 'Beauté',
  care: 'Soin',
  other: 'Autre',
};

interface PageProps {
  params: Promise<{ slug: string }>;
}

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const salon = await getPublicSalon(slug);

  if (!salon) {
    return { title: 'Salon introuvable' };
  }

  return {
    title: `${salon.name}${salon.city ? ` — ${salon.city}` : ''}`,
    description:
      salon.description ??
      `Prestations et réservation en ligne de ${salon.name}${salon.city ? ` à ${salon.city}` : ''}.`,
  };
}

export default async function SalonPublicPage({ params }: PageProps) {
  const { slug } = await params;
  const salon = await getPublicSalon(slug);

  if (!salon) {
    notFound();
  }

  const grouped = salon.services.reduce<Record<string, typeof salon.services>>((acc, service) => {
    const key = service.category;
    acc[key] = acc[key] ? [...acc[key], service] : [service];
    return acc;
  }, {});

  return (
    <main className="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
      <header className="rounded-3xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-6 shadow-sm sm:p-8">
        <p className="inline-flex items-center gap-2 rounded-full bg-slate-900 px-3 py-1 text-xs font-bold uppercase tracking-wide text-white">
          <Scissors className="h-3.5 w-3.5" aria-hidden="true" />
          Salon de coiffure & beauté
        </p>
        <h1 className="mt-4 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">{salon.name}</h1>
        {salon.description ? <p className="mt-3 max-w-2xl text-slate-600">{salon.description}</p> : null}

        <div className="mt-4 flex flex-wrap gap-4 text-sm text-slate-600">
          {salon.address || salon.city ? (
            <span className="inline-flex items-center gap-1.5">
              <MapPin className="h-4 w-4" aria-hidden="true" />
              {[salon.address, salon.city].filter(Boolean).join(', ')}
            </span>
          ) : null}
          {salon.phone ? (
            <a href={`tel:${salon.phone}`} className="inline-flex items-center gap-1.5 font-semibold text-slate-900">
              <Phone className="h-4 w-4" aria-hidden="true" />
              {salon.phone}
            </a>
          ) : null}
        </div>
      </header>

      <div className="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[1.4fr_1fr]">
        <div className="space-y-8">
          <section aria-labelledby="prestations">
            <h2 id="prestations" className="text-xl font-black text-slate-950">
              Prestations
            </h2>

            {salon.services.length === 0 ? (
              <p className="mt-3 rounded-2xl border border-dashed border-slate-300 p-5 text-sm text-slate-500">
                Les prestations seront publiées prochainement.
              </p>
            ) : (
              <div className="mt-4 space-y-6">
                {Object.entries(grouped).map(([category, services]) => (
                  <div key={category}>
                    <h3 className="text-sm font-bold uppercase tracking-wide text-slate-500">
                      {CATEGORY_LABELS[category] ?? category}
                    </h3>
                    <ul className="mt-2 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
                      {services.map((service) => (
                        <li key={service.id} className="flex items-start justify-between gap-4 p-4">
                          <div>
                            <p className="font-bold text-slate-900">{service.name}</p>
                            {service.description ? (
                              <p className="mt-0.5 text-sm text-slate-600">{service.description}</p>
                            ) : null}
                            <p className="mt-1 text-xs font-semibold text-slate-500">{service.duration_minutes} min</p>
                          </div>
                          <p className="whitespace-nowrap font-black text-slate-950">
                            {Number(service.price).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} {service.currency}
                          </p>
                        </li>
                      ))}
                    </ul>
                  </div>
                ))}
              </div>
            )}
          </section>

          <section aria-labelledby="horaires">
            <h2 id="horaires" className="text-xl font-black text-slate-950">
              Horaires
            </h2>
            {salon.opening_hours.length === 0 ? (
              <p className="mt-3 text-sm text-slate-500">Horaires non communiqués.</p>
            ) : (
              <ul className="mt-3 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white text-sm">
                {salon.opening_hours.map((hour) => (
                  <li key={hour.weekday} className="flex items-center justify-between px-4 py-2.5">
                    <span className="font-semibold text-slate-700">{WEEKDAY_LABELS[hour.weekday] ?? hour.weekday}</span>
                    <span className={hour.is_closed ? 'text-slate-400' : 'font-mono text-slate-900'}>
                      {hour.is_closed ? 'Fermé' : `${hour.opens_at?.slice(0, 5)} – ${hour.closes_at?.slice(0, 5)}`}
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </section>
        </div>

        <aside id="reserver" className="lg:sticky lg:top-6 lg:self-start">
          {salon.booking_enabled ? (
            <SalonBookingWidget salon={salon} />
          ) : (
            <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
              <h2 className="text-lg font-black text-slate-950">Prendre rendez-vous</h2>
              <p className="mt-2 text-sm text-slate-600">
                La réservation en ligne n’est pas ouverte pour ce salon. Appelez-nous pour convenir d’un créneau.
              </p>
              {salon.phone ? (
                <a
                  href={`tel:${salon.phone}`}
                  className="mt-4 inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white hover:bg-slate-800"
                >
                  <Phone className="h-4 w-4" aria-hidden="true" />
                  {salon.phone}
                </a>
              ) : null}
            </div>
          )}

          <p className="mt-4 text-center text-xs text-slate-500">
            <Link href="/salons" className="underline">
              Voir tous les salons
            </Link>
          </p>
        </aside>
      </div>
    </main>
  );
}
