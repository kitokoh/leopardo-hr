import type { Metadata } from 'next';
import Link from 'next/link';
import { MapPin, Scissors } from 'lucide-react';

import { resolveBackendBaseUrl } from '@/lib/backend-url';

/**
 * Annuaire public des salons de coiffure & instituts de beauté (SALON-001).
 *
 * Server Component : lit la passerelle de découverte cross-verticale
 * (`/public/discover?type=salon`), qui agrège les providers tagués
 * `public.discoverable`. Le provider `SalonDiscoverableProvider` ne renvoie
 * QUE les salons opt-in et complets — un salon non publié n'apparaît jamais.
 *
 * Aucune donnée interne n'est exposée : nom, ville, description, lien.
 */

export const metadata: Metadata = {
  title: 'Salons de coiffure & instituts de beauté',
  description:
    'Trouvez un salon de coiffure ou un institut de beauté près de chez vous et réservez votre rendez-vous en ligne.',
};

interface DiscoveryItem {
  type: string;
  slug: string;
  name: string;
  city: string | null;
  description: string | null;
  url: string;
}

async function fetchSalons(): Promise<DiscoveryItem[]> {
  try {
    const response = await fetch(`${resolveBackendBaseUrl()}/public/discover?type=salon&per_page=50`, {
      headers: { Accept: 'application/json' },
      next: { revalidate: 60 },
      // #10156 — borne le rendu SSR : sans signal, un backend injoignable
      // bloque jusqu'au timeout TCP du runtime et le build statique échoue
      // (`Failed to build /salons/page ... took more than 60 seconds`).
      // Même garde-fou que `collectVerticalProfilePages` (#9357).
      signal: AbortSignal.timeout(8_000),
    });

    if (!response.ok) {
      return [];
    }

    const payload = (await response.json()) as { data?: DiscoveryItem[] };
    return Array.isArray(payload.data) ? payload.data : [];
  } catch {
    return [];
  }
}

export default async function SalonsIndexPage() {
  const salons = await fetchSalons();

  return (
    <main className="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
      <header>
        <p className="inline-flex items-center gap-2 rounded-full bg-slate-900 px-3 py-1 text-xs font-bold uppercase tracking-wide text-white">
          <Scissors className="h-3.5 w-3.5" aria-hidden="true" />
          Coiffure & beauté
        </p>
        <h1 className="mt-4 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">
          Salons de coiffure & instituts de beauté
        </h1>
        <p className="mt-2 max-w-2xl text-slate-600">
          Consultez les prestations et prenez rendez-vous en ligne, sans créer de compte.
        </p>
      </header>

      {salons.length === 0 ? (
        <p className="mt-8 rounded-2xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">
          Aucun salon publié pour le moment.
        </p>
      ) : (
        <ul className="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2">
          {salons.map((salon) => (
            <li key={`${salon.type}-${salon.slug}`}>
              <Link
                href={salon.url}
                className="block h-full rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow-md"
              >
                <h2 className="text-lg font-black text-slate-950">{salon.name}</h2>
                {salon.city ? (
                  <p className="mt-1 inline-flex items-center gap-1.5 text-sm text-slate-600">
                    <MapPin className="h-4 w-4" aria-hidden="true" />
                    {salon.city}
                  </p>
                ) : null}
                {salon.description ? (
                  <p className="mt-2 line-clamp-3 text-sm text-slate-600">{salon.description}</p>
                ) : null}
                <p className="mt-3 text-sm font-bold text-slate-900">Voir les prestations →</p>
              </Link>
            </li>
          ))}
        </ul>
      )}
    </main>
  );
}
