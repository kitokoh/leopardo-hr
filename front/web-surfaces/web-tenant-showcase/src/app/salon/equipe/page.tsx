'use client';

/**
 * Espace salon — équipe (#10244, gérant uniquement).
 *
 * Route : `/salon/equipe`
 *
 * Coiffeurs (fiches agenda) et invitations. Aucun e-mail n'est envoyé :
 * l'invitation est un enregistrement ; la personne devient coiffeuse en
 * s'inscrivant avec cette adresse.
 */

import { useCallback, useEffect, useState } from 'react';
import {
  createSalonInvite,
  deleteSalonInvite,
  deleteSalonStaff,
  fetchSalonInvites,
  fetchSalonStaff,
  saveSalonStaff,
  type SalonStaff,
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

type StaffDraft = { id?: number; name: string; title: string; bio: string; color: string };

const EMPTY_STAFF: StaffDraft = { name: '', title: 'Coiffeur', bio: '', color: '#B87333' };

export default function SalonTeamPage() {
  return (
    <SalonAccessGate>
      {({ salonName, isOwner }) => <TeamContent salonName={salonName} isOwner={isOwner} />}
    </SalonAccessGate>
  );
}

function TeamContent({ salonName, isOwner }: { salonName: string; isOwner: boolean }) {
  const [team, setTeam] = useState<SalonStaff[]>([]);
  const [invites, setInvites] = useState<
    { id: number; email: string; name: string; role: string; accepted_at: string | null }[]
  >([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [draft, setDraft] = useState<StaffDraft | null>(null);
  const [saving, setSaving] = useState(false);
  const [invite, setInvite] = useState({ email: '', name: '' });

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const [staffList, inviteList] = await Promise.all([fetchSalonStaff(), fetchSalonInvites()]);
      setTeam(staffList);
      setInvites(inviteList);
    } catch {
      setError('Impossible de charger l’équipe.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  async function saveStaff() {
    if (!draft || draft.name.trim().length === 0) return;
    setSaving(true);
    try {
      await saveSalonStaff(
        {
          name: draft.name.trim(),
          title: draft.title.trim() || null,
          bio: draft.bio.trim() || null,
          color: draft.color,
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

  async function removeStaff(member: SalonStaff) {
    try {
      await deleteSalonStaff(member.id);
      await load();
    } catch {
      setError('La désactivation a échoué.');
    }
  }

  async function sendInvite() {
    if (!invite.email.trim() || !invite.name.trim()) return;
    setSaving(true);
    setNotice(null);
    try {
      const result = await createSalonInvite({ email: invite.email.trim(), name: invite.name.trim() });
      setNotice(result.notice ?? 'Invitation enregistrée.');
      setInvite({ email: '', name: '' });
      await load();
    } catch {
      setError('L’invitation a échoué.');
    } finally {
      setSaving(false);
    }
  }

  if (!isOwner) {
    return (
      <SalonShell salonName={salonName} isOwner={false}>
        <EmptyState
          title="Réservé au gérant"
          description="La gestion de l’équipe et des invitations est réservée au gérant du salon."
        />
      </SalonShell>
    );
  }

  return (
    <SalonShell salonName={salonName} isOwner>
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="font-serif text-3xl tracking-tight">Équipe</h1>
          <p className="mt-1 text-sm text-[#6B5D4D]">Coiffeurs de l’agenda et invitations.</p>
        </div>
        <SalonButton onClick={() => setDraft({ ...EMPTY_STAFF })}>Ajouter un coiffeur</SalonButton>
      </div>

      {error ? <div className="mt-4"><ErrorNote>{error}</ErrorNote></div> : null}
      {notice ? (
        <div className="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
          {notice}
        </div>
      ) : null}

      {draft ? (
        <SalonCard className="mt-5">
          <h2 className="font-serif text-xl">{draft.id ? 'Modifier le coiffeur' : 'Nouveau coiffeur'}</h2>
          <div className="mt-4 grid gap-4 sm:grid-cols-2">
            <Field label="Nom">
              <input className={inputClass} value={draft.name} onChange={(e) => setDraft({ ...draft, name: e.target.value })} />
            </Field>
            <Field label="Intitulé">
              <input className={inputClass} value={draft.title} onChange={(e) => setDraft({ ...draft, title: e.target.value })} />
            </Field>
            <Field label="Présentation">
              <input className={inputClass} value={draft.bio} onChange={(e) => setDraft({ ...draft, bio: e.target.value })} />
            </Field>
            <Field label="Couleur d’agenda">
              <input
                type="color"
                className={`${inputClass} h-11 p-1`}
                value={draft.color}
                onChange={(e) => setDraft({ ...draft, color: e.target.value })}
              />
            </Field>
          </div>
          <div className="mt-4 flex gap-2">
            <SalonButton onClick={saveStaff} disabled={saving}>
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
        ) : team.length === 0 ? (
          <EmptyState title="Aucun coiffeur" description="Ajoutez les coiffeurs pour ouvrir l’agenda et la réservation." />
        ) : (
          team.map((member) => (
            <SalonCard key={member.id} className={member.active === false ? 'opacity-60' : ''}>
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                  <span
                    className="flex h-10 w-10 items-center justify-center rounded-full font-serif text-white"
                    style={{ backgroundColor: member.color }}
                  >
                    {member.name.slice(0, 1).toUpperCase()}
                  </span>
                  <div>
                    <p className="font-medium">{member.name}</p>
                    <p className="text-xs text-[#8A7A66]">
                      {member.title ?? 'Coiffeur'}
                      {member.user_id ? ' · compte lié' : ' · sans compte'}
                      {member.active === false ? ' · inactif' : ''}
                    </p>
                  </div>
                </div>
                <div className="flex gap-2">
                  <SalonButton
                    variant="outline"
                    onClick={() =>
                      setDraft({
                        id: member.id,
                        name: member.name,
                        title: member.title ?? '',
                        bio: member.bio ?? '',
                        color: member.color,
                      })
                    }
                  >
                    Modifier
                  </SalonButton>
                  {member.active !== false ? (
                    <SalonButton variant="danger" onClick={() => removeStaff(member)}>
                      Désactiver
                    </SalonButton>
                  ) : null}
                </div>
              </div>
            </SalonCard>
          ))
        )}
      </div>

      {/* Invitations */}
      <section className="mt-10">
        <h2 className="font-serif text-2xl tracking-tight">Invitations</h2>
        <p className="mt-1 text-sm text-[#6B5D4D]">
          Aucun e-mail n’est envoyé : la personne devient coiffeuse en s’inscrivant avec cette adresse.
        </p>

        <SalonCard className="mt-4">
          <div className="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <Field label="Nom">
              <input className={inputClass} value={invite.name} onChange={(e) => setInvite({ ...invite, name: e.target.value })} />
            </Field>
            <Field label="E-mail">
              <input
                className={inputClass}
                type="email"
                value={invite.email}
                onChange={(e) => setInvite({ ...invite, email: e.target.value })}
                inputMode="email"
              />
            </Field>
            <SalonButton onClick={sendInvite} disabled={saving || !invite.email.trim() || !invite.name.trim()}>
              Inviter
            </SalonButton>
          </div>
        </SalonCard>

        <div className="mt-3 grid gap-2">
          {invites.length === 0 ? (
            <p className="rounded-xl border border-dashed border-[#D8C9B4] px-4 py-5 text-sm text-[#8A7A66]">
              Aucune invitation en attente.
            </p>
          ) : (
            invites.map((item) => (
              <div
                key={item.id}
                className="flex items-center justify-between gap-3 rounded-xl border border-[#E4D9C8] bg-white px-4 py-3"
              >
                <div>
                  <p className="text-sm font-medium">{item.name}</p>
                  <p className="text-xs text-[#8A7A66]">
                    {item.email} · {item.accepted_at ? 'acceptée' : 'en attente'}
                  </p>
                </div>
                <button
                  type="button"
                  onClick={async () => {
                    await deleteSalonInvite(item.id);
                    await load();
                  }}
                  className="min-h-[44px] rounded-full px-3 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                >
                  Retirer
                </button>
              </div>
            ))
          )}
        </div>
      </section>
    </SalonShell>
  );
}
