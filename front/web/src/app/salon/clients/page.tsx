'use client';

/**
 * Espace salon — clients (#10244).
 *
 * Route : `/salon/clients`
 *
 * Recherche, fiche client (historique, CA) et notes internes. Les notes ne
 * sont JAMAIS renvoyées à l'espace client : l'API les garde côté salon.
 */

import { useCallback, useEffect, useState } from 'react';
import {
  addSalonClientNote,
  fetchSalonClientDetail,
  fetchSalonClients,
  formatDateShort,
  formatPrice,
  type SalonClientDetail,
  type SalonClientSummary,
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
  StatusBadge,
  inputClass,
} from '@/modules/salon/components/ui';

export default function SalonClientsPage() {
  return (
    <SalonAccessGate>
      {({ salonName, isOwner, dashboard }) => (
        <ClientsContent
          salonName={salonName}
          isOwner={isOwner}
          currency={dashboard.currency}
          timezone={dashboard.timezone}
        />
      )}
    </SalonAccessGate>
  );
}

function ClientsContent({ salonName, isOwner, currency, timezone }: { salonName: string; isOwner: boolean; currency: string; timezone: string }) {
  const [query, setQuery] = useState('');
  const [clients, setClients] = useState<SalonClientSummary[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const [selected, setSelected] = useState<SalonClientDetail | null>(null);
  const [detailLoading, setDetailLoading] = useState(false);
  const [note, setNote] = useState('');
  const [savingNote, setSavingNote] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      setClients(await fetchSalonClients(query.trim() || undefined));
    } catch {
      setError('Impossible de charger les clients.');
    } finally {
      setLoading(false);
    }
  }, [query]);

  useEffect(() => {
    const timer = setTimeout(() => void load(), 250);
    return () => clearTimeout(timer);
  }, [load]);

  async function openClient(userId: number) {
    setDetailLoading(true);
    try {
      setSelected(await fetchSalonClientDetail(userId));
    } catch {
      setError('Impossible d’ouvrir la fiche client.');
    } finally {
      setDetailLoading(false);
    }
  }

  async function saveNote() {
    if (!selected || note.trim().length === 0) return;
    setSavingNote(true);
    try {
      await addSalonClientNote(selected.user_id, note.trim());
      setNote('');
      await openClient(selected.user_id);
    } catch {
      setError('La note n’a pas pu être enregistrée.');
    } finally {
      setSavingNote(false);
    }
  }

  return (
    <SalonShell salonName={salonName} isOwner={isOwner}>
      <h1 className="font-serif text-3xl tracking-tight">Clients</h1>
      <p className="mt-1 text-sm text-[#6B5D4D]">Fiches, historique et notes internes.</p>

      <div className="mt-5">
        <input
          className={inputClass}
          placeholder="Rechercher un nom ou un téléphone…"
          value={query}
          onChange={(e) => setQuery(e.target.value)}
        />
      </div>

      {error ? <div className="mt-4"><ErrorNote>{error}</ErrorNote></div> : null}

      <div className="mt-5 grid gap-3">
        {loading ? (
          <Spinner />
        ) : clients.length === 0 ? (
          <EmptyState
            title="Aucun client"
            description="Les clients apparaissent dès leur première réservation en ligne ou dès qu’un rendez-vous leur est créé."
          />
        ) : (
          clients.map((client) => (
            <button
              key={client.user_id}
              type="button"
              onClick={() => openClient(client.user_id)}
              className="flex min-h-[64px] items-center justify-between gap-3 rounded-2xl border border-[#E4D9C8] bg-white px-4 py-3 text-left transition hover:border-[#B87333]"
            >
              <div className="min-w-0">
                <p className="truncate font-medium">{client.full_name}</p>
                <p className="truncate text-xs text-[#8A7A66]">
                  {client.phone ?? 'Sans téléphone'} · {client.visits} visite{client.visits > 1 ? 's' : ''}
                  {client.last_visit ? ` · dernier ${formatDateShort(client.last_visit, timezone)}` : ''}
                </p>
              </div>
              <span className="shrink-0 font-serif text-[#B87333]">{formatPrice(client.revenue_cents, currency)}</span>
            </button>
          ))
        )}
      </div>

      {/* Fiche client */}
      {selected || detailLoading ? (
        <div className="fixed inset-0 z-50 flex items-end justify-center bg-[#14110F]/40 sm:items-center sm:p-4">
          <div className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-t-3xl bg-[#F7F1E8] p-5 sm:rounded-3xl">
            {detailLoading || !selected ? (
              <Spinner label="Ouverture de la fiche…" />
            ) : (
              <>
                <div className="flex items-start justify-between gap-3">
                  <div>
                    <h2 className="font-serif text-2xl">{selected.full_name}</h2>
                    <p className="text-sm text-[#6B5D4D]">
                      {selected.phone ?? 'Sans téléphone'} · {selected.visits} visite
                      {selected.visits > 1 ? 's' : ''} · {formatPrice(selected.revenue_cents, currency)}
                    </p>
                  </div>
                  <button
                    type="button"
                    onClick={() => setSelected(null)}
                    className="min-h-[44px] min-w-[44px] rounded-full text-[#6B5D4D] hover:bg-[#EFE5D6]"
                    aria-label="Fermer"
                  >
                    ✕
                  </button>
                </div>

                <h3 className="mt-6 text-xs font-semibold uppercase tracking-[0.16em] text-[#8A7A66]">
                  Notes internes
                </h3>
                <p className="mt-1 text-xs text-[#8A7A66]">Visibles uniquement par l’équipe du salon.</p>

                <div className="mt-3 grid gap-2">
                  {selected.notes.length === 0 ? (
                    <p className="rounded-xl border border-dashed border-[#D8C9B4] px-3 py-4 text-sm text-[#8A7A66]">
                      Aucune note pour ce client.
                    </p>
                  ) : (
                    selected.notes.map((item) => (
                      <div key={item.id} className="rounded-xl bg-white px-3 py-2.5 text-sm">
                        <p>{item.body}</p>
                        <p className="mt-1 text-[11px] text-[#A99A87]">
                          {item.created_at ? formatDateShort(item.created_at, timezone) : ''}
                        </p>
                      </div>
                    ))
                  )}
                </div>

                <div className="mt-3 grid gap-2">
                  <Field label="Nouvelle note">
                    <textarea
                      className={`${inputClass} min-h-[80px]`}
                      value={note}
                      onChange={(e) => setNote(e.target.value)}
                      placeholder="Formule de couleur, préférences, conversation…"
                    />
                  </Field>
                  <SalonButton onClick={saveNote} disabled={savingNote || note.trim().length === 0}>
                    {savingNote ? 'Enregistrement…' : 'Ajouter la note'}
                  </SalonButton>
                </div>

                <h3 className="mt-6 text-xs font-semibold uppercase tracking-[0.16em] text-[#8A7A66]">Historique</h3>
                <ul className="mt-2 divide-y divide-[#EFE5D6]">
                  {selected.appointments.length === 0 ? (
                    <li className="py-3 text-sm text-[#8A7A66]">Aucun rendez-vous.</li>
                  ) : (
                    selected.appointments.map((appointment) => (
                      <li key={appointment.id} className="flex items-center justify-between gap-3 py-2.5">
                        <div>
                          <p className="text-sm">
                            {formatDateShort(appointment.start_at, timezone)} · {appointment.service?.name}
                          </p>
                          <p className="text-xs text-[#8A7A66]">{appointment.staff?.name}</p>
                        </div>
                        <StatusBadge status={appointment.status} />
                      </li>
                    ))
                  )}
                </ul>
              </>
            )}
          </div>
        </div>
      ) : null}
    </SalonShell>
  );
}
