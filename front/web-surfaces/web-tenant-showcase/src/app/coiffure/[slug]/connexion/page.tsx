'use client';

/**
 * Connexion / inscription de la clientèle du salon (#10243).
 *
 * Route : `/coiffure/[slug]/connexion`
 *
 * Utilise les comptes publics de la plateforme (`/user/login`,
 * `/user/register`, guard `user_api`) puis rattache le compte au salon
 * (`/public/salon/{slug}/join`) : le premier compte devient gérant, une
 * adresse invitée devient coiffeuse, les autres sont clients.
 *
 * Aucun e-mail n'est envoyé : l'inscription est immédiate.
 */

import { useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import Link from 'next/link';
import { ApiError, apiFetch } from '@/lib/api-client';
import { storeAuthSession, type StoredAuthUser } from '@/lib/i18n';
import { joinSalon } from '@/lib/salon-api';
import { SalonPublicShell } from '@/modules/public-surfaces/salon/components/SalonPublicShell';
import { ErrorNote, Field, SalonButton, SalonCard, inputClass } from '@/modules/public-surfaces/salon/components/ui';

type Mode = 'login' | 'register';

export default function SalonAuthPage() {
  const params = useParams<{ slug: string }>();
  const slug = params?.slug ?? '';
  const router = useRouter();

  const [mode, setMode] = useState<Mode>('login');
  const [form, setForm] = useState({ first_name: '', last_name: '', email: '', password: '', phone: '' });
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function submit() {
    setSubmitting(true);
    setError(null);
    try {
      const endpoint = mode === 'login' ? '/user/login' : '/user/register';
      const body =
        mode === 'login'
          ? { email: form.email.trim(), password: form.password }
          : {
              first_name: form.first_name.trim(),
              last_name: form.last_name.trim(),
              email: form.email.trim(),
              password: form.password,
              phone: form.phone.trim() || null,
            };

      const response = await apiFetch(endpoint, { method: 'POST', body: JSON.stringify(body) });
      const payload = (await response.json()) as { data?: StoredAuthUser };

      if (!payload.data) {
        throw new Error('missing_user');
      }

      storeAuthSession(null, payload.data);

      // Rattachement au salon : rôle owner / staff / client selon les règles.
      const joined = await joinSalon(slug, {
        full_name: `${form.first_name} ${form.last_name}`.trim() || undefined,
        phone: form.phone.trim() || undefined,
      });

      router.push(joined.role === 'client' ? '/mes-rendez-vous' : '/salon/tableau-de-bord');
    } catch (err) {
      if (err instanceof ApiError) {
        setError(
          err.status === 401 || err.status === 422
            ? 'Identifiants incorrects ou informations incomplètes.'
            : 'La connexion a échoué. Réessayez.',
        );
      } else {
        setError('La connexion a échoué. Réessayez.');
      }
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <SalonPublicShell slug={slug} name="Votre salon">
      <div className="mx-auto max-w-md px-4 py-14">
        <SalonCard>
          <div className="mb-6 flex rounded-full bg-[#F1E6D6] p-1">
            {(['login', 'register'] as Mode[]).map((item) => (
              <button
                key={item}
                type="button"
                onClick={() => {
                  setMode(item);
                  setError(null);
                }}
                className={`min-h-[40px] flex-1 rounded-full text-sm font-semibold transition ${
                  mode === item ? 'bg-white text-[#14110F] shadow-sm' : 'text-[#6B5D4D]'
                }`}
              >
                {item === 'login' ? 'Connexion' : 'Créer un compte'}
              </button>
            ))}
          </div>

          <h1 className="font-serif text-2xl">
            {mode === 'login' ? 'Bon retour' : 'Bienvenue'}
          </h1>
          <p className="mt-1 text-sm text-[#6B5D4D]">
            {mode === 'login'
              ? 'Retrouvez vos rendez-vous et gérez-les en un geste.'
              : 'Un compte suffit pour réserver et suivre vos rendez-vous.'}
          </p>

          <div className="mt-6 grid gap-4">
            {mode === 'register' ? (
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Prénom">
                  <input
                    className={inputClass}
                    value={form.first_name}
                    onChange={(e) => setForm({ ...form, first_name: e.target.value })}
                    autoComplete="given-name"
                  />
                </Field>
                <Field label="Nom">
                  <input
                    className={inputClass}
                    value={form.last_name}
                    onChange={(e) => setForm({ ...form, last_name: e.target.value })}
                    autoComplete="family-name"
                  />
                </Field>
              </div>
            ) : null}

            <Field label="E-mail">
              <input
                className={inputClass}
                type="email"
                value={form.email}
                onChange={(e) => setForm({ ...form, email: e.target.value })}
                autoComplete="email"
                inputMode="email"
              />
            </Field>

            <Field label="Mot de passe" hint={mode === 'register' ? '8 caractères minimum.' : undefined}>
              <input
                className={inputClass}
                type="password"
                value={form.password}
                onChange={(e) => setForm({ ...form, password: e.target.value })}
                autoComplete={mode === 'login' ? 'current-password' : 'new-password'}
              />
            </Field>

            {mode === 'register' ? (
              <Field label="Téléphone (facultatif)">
                <input
                  className={inputClass}
                  value={form.phone}
                  onChange={(e) => setForm({ ...form, phone: e.target.value })}
                  inputMode="tel"
                  autoComplete="tel"
                />
              </Field>
            ) : null}

            {error ? <ErrorNote>{error}</ErrorNote> : null}

            <SalonButton
              onClick={submit}
              disabled={submitting || !form.email.trim() || form.password.length < 8}
              className="w-full"
            >
              {submitting ? 'Un instant…' : mode === 'login' ? 'Se connecter' : 'Créer mon compte'}
            </SalonButton>
          </div>

          <p className="mt-5 text-center text-xs text-[#8A7A66]">
            Pas encore décidé ?{' '}
            <Link href={`/coiffure/${slug}/reserver`} className="font-semibold text-[#B87333] hover:underline">
              Réserver sans compte
            </Link>
          </p>
        </SalonCard>
      </div>
    </SalonPublicShell>
  );
}
