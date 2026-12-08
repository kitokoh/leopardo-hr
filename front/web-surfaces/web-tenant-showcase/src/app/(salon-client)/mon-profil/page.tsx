'use client';

/**
 * Espace client — mon profil (#10244).
 *
 * Route : `/mon-profil`
 */

import { useEffect, useState } from 'react';
import { fetchMySalonProfile, updateMySalonProfile } from '@/lib/salon-api';
import { ClientShell } from '@/modules/salon/components/ClientShell';
import { useCurrentSalon } from '@/modules/salon/components/useCurrentSalon';
import { EmptyState, ErrorNote, Field, SalonButton, SalonCard, Spinner, inputClass } from '@/modules/salon/components/ui';

export default function MyProfilePage() {
  const { salon, loading: salonLoading } = useCurrentSalon();
  const [form, setForm] = useState({ full_name: '', phone: '', email: '' });
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [saved, setSaved] = useState(false);

  useEffect(() => {
    if (!salon) return;
    let alive = true;
    fetchMySalonProfile(salon.slug)
      .then((profile) => {
        if (!alive) return;
        setForm({ full_name: profile.full_name, phone: profile.phone ?? '', email: profile.email });
      })
      .catch(() => alive && setError('Impossible de charger votre profil.'))
      .finally(() => alive && setLoading(false));
    return () => {
      alive = false;
    };
  }, [salon]);

  async function save() {
    if (!salon) return;
    setSaving(true);
    setError(null);
    setSaved(false);
    try {
      await updateMySalonProfile(salon.slug, {
        full_name: form.full_name.trim(),
        phone: form.phone.trim() || null,
      });
      setSaved(true);
    } catch {
      setError('L’enregistrement a échoué.');
    } finally {
      setSaving(false);
    }
  }

  if (salonLoading || loading) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <Spinner label="Chargement du profil…" />
      </div>
    );
  }

  if (!salon) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <EmptyState title="Aucun salon rattaché" description="Connectez-vous depuis la page d’un salon pour le rejoindre." />
      </div>
    );
  }

  return (
    <ClientShell salonName={salon.name}>
      <h1 className="font-serif text-3xl tracking-tight">Mon profil</h1>
      <p className="mt-1 text-sm text-[#6B5D4D]">Ces informations servent au salon pour vous accueillir.</p>

      <SalonCard className="mt-5">
        <div className="grid gap-4">
          <Field label="Nom complet">
            <input
              className={inputClass}
              value={form.full_name}
              onChange={(e) => setForm({ ...form, full_name: e.target.value })}
              autoComplete="name"
            />
          </Field>
          <Field label="Téléphone">
            <input
              className={inputClass}
              value={form.phone}
              onChange={(e) => setForm({ ...form, phone: e.target.value })}
              inputMode="tel"
              autoComplete="tel"
            />
          </Field>
          <Field label="E-mail" hint="L’adresse de connexion ne peut pas être modifiée ici.">
            <input className={`${inputClass} bg-[#F7F1E8]`} value={form.email} readOnly />
          </Field>

          {error ? <ErrorNote>{error}</ErrorNote> : null}
          {saved ? (
            <p className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
              Profil enregistré.
            </p>
          ) : null}

          <SalonButton onClick={save} disabled={saving || form.full_name.trim().length < 2} className="w-full">
            {saving ? 'Enregistrement…' : 'Enregistrer'}
          </SalonButton>
        </div>
      </SalonCard>

      <p className="mt-6 text-center text-xs text-[#8A7A66]">
        Aucun e-mail n’est envoyé par le salon : les confirmations s’affichent à l’écran.
      </p>
    </ClientShell>
  );
}
