'use client';

/**
 * Vitrine publique & réservation en ligne (SALON-001).
 *
 * Deux interrupteurs DISTINCTS, tous deux désactivés par défaut :
 *   - `enabled`         : le salon apparaît dans l'annuaire public ;
 *   - `booking_enabled` : la réservation en ligne est ouverte.
 *
 * Un salon peut être visible sans accepter de réservation en ligne. Le lien
 * public n'est affiché que lorsque le profil est réellement publiable
 * (`publicly_visible`, calculé par le serveur : slug + nom non vides).
 */
import { useCallback, useEffect, useState } from 'react';
import { Globe2 } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPublicProfile, updatePublicProfile, type SalonPublicProfile } from '@/lib/salon-api';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

export default function SalonPublicationPage() {
  const locale = getPreferredLocale();
  const [profile, setProfile] = useState<SalonPublicProfile | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [saved, setSaved] = useState(false);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setProfile(await getPublicProfile());
    } catch {
      setError(t(locale, 'salon.common.loadError', 'Impossible de charger les données du salon.'));
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    void load();
  }, [load]);

  async function save() {
    if (!profile) return;
    setSaving(true);
    setError('');
    setSaved(false);
    try {
      setProfile(
        await updatePublicProfile({
          enabled: profile.enabled,
          booking_enabled: profile.booking_enabled,
          public_slug: profile.public_slug || null,
          public_name: profile.public_name || null,
          public_city: profile.public_city || null,
          public_address: profile.public_address || null,
          public_phone: profile.public_phone || null,
          public_description: profile.public_description || null,
          lead_time_minutes: profile.lead_time_minutes,
          max_days_ahead: profile.max_days_ahead,
        }),
      );
      setSaved(true);
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    } finally {
      setSaving(false);
    }
  }

  return (
    <ModulePageShell
      icon={Globe2}
      title={t(locale, 'salon.publication.title', 'Vitrine & réservation')}
      description={t(locale, 'salon.publication.subtitle', 'Publier le salon et ouvrir la réservation en ligne.')}
    >
      <div className="max-w-2xl space-y-5">
        {error ? <p className="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{error}</p> : null}
        {saved ? (
          <p className="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
            {t(locale, 'salon.common.saved', 'Enregistré.')}
          </p>
        ) : null}

        {loading || !profile ? (
          <div className="h-64 animate-pulse rounded-2xl border border-slate-200/60 bg-white/60" />
        ) : (
          <div className="space-y-4 rounded-2xl border border-slate-200/60 bg-white/80 p-5 shadow-sm backdrop-blur-xl">
            <label className="flex items-start gap-3">
              <input
                type="checkbox"
                checked={profile.enabled}
                onChange={(e) => setProfile({ ...profile, enabled: e.target.checked })}
                className="mt-1 h-4 w-4"
              />
              <span className="text-sm">
                <span className="block font-bold text-slate-900">
                  {t(locale, 'salon.publication.enabled', 'Publier le salon dans l’annuaire')}
                </span>
                <span className="text-slate-600">
                  {t(locale, 'salon.publication.enabledHint', 'Le salon devient visible et trouvable par les clients.')}
                </span>
              </span>
            </label>

            <label className="flex items-start gap-3">
              <input
                type="checkbox"
                checked={profile.booking_enabled}
                onChange={(e) => setProfile({ ...profile, booking_enabled: e.target.checked })}
                className="mt-1 h-4 w-4"
              />
              <span className="text-sm">
                <span className="block font-bold text-slate-900">
                  {t(locale, 'salon.publication.booking', 'Ouvrir la réservation en ligne')}
                </span>
                <span className="text-slate-600">
                  {t(locale, 'salon.publication.bookingHint', 'Les clients réservent eux-mêmes un créneau disponible.')}
                </span>
              </span>
            </label>

            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <label className="text-sm">
                <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.publication.slug', 'Adresse publique (slug)')}</span>
                <input
                  value={profile.public_slug ?? ''}
                  onChange={(e) => setProfile({ ...profile, public_slug: e.target.value.toLowerCase() })}
                  placeholder="salon-marie-paris"
                  className="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"
                />
              </label>
              <label className="text-sm">
                <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.publication.name', 'Nom public')}</span>
                <input
                  value={profile.public_name ?? ''}
                  onChange={(e) => setProfile({ ...profile, public_name: e.target.value })}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2"
                />
              </label>
              <label className="text-sm">
                <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.publication.city', 'Ville')}</span>
                <input
                  value={profile.public_city ?? ''}
                  onChange={(e) => setProfile({ ...profile, public_city: e.target.value })}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2"
                />
              </label>
              <label className="text-sm">
                <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.publication.phone', 'Téléphone public')}</span>
                <input
                  value={profile.public_phone ?? ''}
                  onChange={(e) => setProfile({ ...profile, public_phone: e.target.value })}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2"
                />
              </label>
              <label className="text-sm sm:col-span-2">
                <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.publication.address', 'Adresse')}</span>
                <input
                  value={profile.public_address ?? ''}
                  onChange={(e) => setProfile({ ...profile, public_address: e.target.value })}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2"
                />
              </label>
              <label className="text-sm sm:col-span-2">
                <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.publication.description', 'Description')}</span>
                <textarea
                  value={profile.public_description ?? ''}
                  onChange={(e) => setProfile({ ...profile, public_description: e.target.value })}
                  rows={3}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2"
                />
              </label>
              <label className="text-sm">
                <span className="mb-1 block font-semibold text-slate-700">
                  {t(locale, 'salon.publication.leadTime', 'Préavis minimum (min)')}
                </span>
                <input
                  type="number"
                  min={0}
                  value={profile.lead_time_minutes}
                  onChange={(e) => setProfile({ ...profile, lead_time_minutes: Number(e.target.value) })}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2"
                />
              </label>
              <label className="text-sm">
                <span className="mb-1 block font-semibold text-slate-700">
                  {t(locale, 'salon.publication.maxDays', 'Réservation jusqu’à (jours)')}
                </span>
                <input
                  type="number"
                  min={1}
                  value={profile.max_days_ahead}
                  onChange={(e) => setProfile({ ...profile, max_days_ahead: Number(e.target.value) })}
                  className="w-full rounded-lg border border-slate-300 px-3 py-2"
                />
              </label>
            </div>

            <div className="flex flex-wrap items-center gap-3">
              <button
                type="button"
                disabled={saving}
                onClick={() => void save()}
                className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
              >
                {t(locale, 'salon.common.save', 'Enregistrer')}
              </button>
              {profile.publicly_visible && profile.public_url ? (
                <a
                  href={profile.public_url}
                  target="_blank"
                  rel="noreferrer"
                  className="text-sm font-semibold text-blue-700 underline"
                >
                  {t(locale, 'salon.publication.open', 'Voir la page publique')}
                </a>
              ) : (
                <span className="text-xs text-slate-500">
                  {t(locale, 'salon.publication.notVisible', 'Renseignez un slug et un nom public pour publier.')}
                </span>
              )}
            </div>
          </div>
        )}
      </div>
    </ModulePageShell>
  );
}
