'use client';

/**
 * Espace salon — prestations (#10244).
 *
 * Route : `/salon/prestations`
 *
 * CRUD du catalogue : nom, durée (pilote les créneaux), prix, activation.
 * La suppression est une désactivation (l'historique référence la prestation).
 */

import { useCallback, useEffect, useState } from 'react';
import {
  deleteSalonService,
  fetchSalonServices,
  formatPrice,
  saveSalonService,
  type SalonService,
} from '@/lib/salon-api';
import { SalonAccessGate } from '@/modules/salon/components/SalonAccessGate';
import { SalonShell } from '@/modules/salon/components/SalonShell';
import {
  EmptyState,
  ErrorNote,
  Field,
  SalonButton,
  SalonCard,
  Spinner,
  inputClass,
} from '@/modules/salon/components/ui';

type Draft = { id?: number; name: string; description: string; duration_min: string; price: string; active: boolean };

const EMPTY: Draft = { name: '', description: '', duration_min: '30', price: '35', active: true };

export default function SalonServicesPage() {
  return (
    <SalonAccessGate>
      {({ salonName, isOwner, dashboard }) => (
        <ServicesContent salonName={salonName} isOwner={isOwner} currency={dashboard.currency} />
      )}
    </SalonAccessGate>
  );
}

function ServicesContent({ salonName, isOwner, currency }: { salonName: string; isOwner: boolean; currency: string }) {
  const [services, setServices] = useState<SalonService[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [draft, setDraft] = useState<Draft | null>(null);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      setServices(await fetchSalonServices());
    } catch {
      setError('Impossible de charger les prestations.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  async function save() {
    if (!draft || draft.name.trim().length === 0) return;
    setSaving(true);
    setError(null);
    try {
      await saveSalonService(
        {
          name: draft.name.trim(),
          description: draft.description.trim() || null,
          duration_min: Number(draft.duration_min),
          price_cents: Math.round(Number(draft.price) * 100),
          active: draft.active,
        },
        draft.id,
      );
      setDraft(null);
      await load();
    } catch {
      setError('L’enregistrement a échoué.');
    } finally {
      setSaving(false);
    }
  }

  async function deactivate(service: SalonService) {
    try {
      await deleteSalonService(service.id);
      await load();
    } catch {
      setError('La désactivation a échoué.');
    }
  }

  return (
    <SalonShell salonName={salonName} isOwner={isOwner}>
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="font-serif text-3xl tracking-tight">Prestations</h1>
          <p className="mt-1 text-sm text-[#6B5D4D]">La durée détermine les créneaux proposés.</p>
        </div>
        <SalonButton onClick={() => setDraft({ ...EMPTY })}>Nouvelle prestation</SalonButton>
      </div>

      {error ? <div className="mt-4"><ErrorNote>{error}</ErrorNote></div> : null}

      {draft ? (
        <SalonCard className="mt-5">
          <h2 className="font-serif text-xl">{draft.id ? 'Modifier' : 'Nouvelle prestation'}</h2>
          <div className="mt-4 grid gap-4 sm:grid-cols-2">
            <Field label="Nom">
              <input
                className={inputClass}
                value={draft.name}
                onChange={(e) => setDraft({ ...draft, name: e.target.value })}
                placeholder="Coupe femme"
              />
            </Field>
            <Field label="Durée (minutes)">
              <input
                type="number"
                min={5}
                max={480}
                step={5}
                className={inputClass}
                value={draft.duration_min}
                onChange={(e) => setDraft({ ...draft, duration_min: e.target.value })}
              />
            </Field>
            <Field label={`Prix (${currency})`}>
              <input
                type="number"
                min={0}
                step={0.5}
                className={inputClass}
                value={draft.price}
                onChange={(e) => setDraft({ ...draft, price: e.target.value })}
              />
            </Field>
            <Field label="Description">
              <input
                className={inputClass}
                value={draft.description}
                onChange={(e) => setDraft({ ...draft, description: e.target.value })}
              />
            </Field>
          </div>
          <label className="mt-4 flex items-center gap-2 text-sm">
            <input
              type="checkbox"
              checked={draft.active}
              onChange={(e) => setDraft({ ...draft, active: e.target.checked })}
              className="h-4 w-4"
            />
            Visible à la réservation
          </label>
          <div className="mt-4 flex gap-2">
            <SalonButton onClick={save} disabled={saving}>
              {saving ? 'Enregistrement…' : 'Enregistrer'}
            </SalonButton>
            <SalonButton variant="ghost" onClick={() => setDraft(null)}>
              Annuler
            </SalonButton>
          </div>
        </SalonCard>
      ) : null}

      <div className="mt-6 grid gap-3">
        {loading ? (
          <Spinner />
        ) : services.length === 0 ? (
          <EmptyState
            title="Catalogue vide"
            description="Ajoutez vos prestations pour ouvrir la réservation en ligne."
            action={<SalonButton onClick={() => setDraft({ ...EMPTY })}>Ajouter une prestation</SalonButton>}
          />
        ) : (
          services.map((service) => (
            <SalonCard key={service.id} className={service.active === false ? 'opacity-60' : ''}>
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p className="font-serif text-lg">{service.name}</p>
                  <p className="text-xs text-[#8A7A66]">
                    {service.duration_min} min · {formatPrice(service.price_cents, currency)}
                    {service.active === false ? ' · masquée' : ''}
                  </p>
                  {service.description ? <p className="mt-1 text-sm text-[#6B5D4D]">{service.description}</p> : null}
                </div>
                <div className="flex gap-2">
                  <SalonButton
                    variant="outline"
                    onClick={() =>
                      setDraft({
                        id: service.id,
                        name: service.name,
                        description: service.description ?? '',
                        duration_min: String(service.duration_min),
                        price: (service.price_cents / 100).toFixed(2),
                        active: service.active !== false,
                      })
                    }
                  >
                    Modifier
                  </SalonButton>
                  {service.active !== false ? (
                    <SalonButton variant="danger" onClick={() => deactivate(service)}>
                      Masquer
                    </SalonButton>
                  ) : null}
                </div>
              </div>
            </SalonCard>
          ))
        )}
      </div>
    </SalonShell>
  );
}
