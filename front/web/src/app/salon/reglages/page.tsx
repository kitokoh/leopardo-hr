'use client';

/**
 * Espace salon — réglages (#10244, gérant uniquement).
 *
 * Route : `/salon/reglages`
 *
 * Identité du salon, horaires d'ouverture (7 jours) et congés. Les horaires
 * pilotent directement les créneaux proposés à la réservation.
 */

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { getPreferredLocale } from '@/lib/i18n';
import { getSalonCopy } from '@/lib/i18n/salon';
import {
  createSalonTimeOff,
  deleteSalonTimeOff,
  fetchSalonHours,
  fetchSalonSettings,
  fetchSalonStaff,
  fetchSalonTimeOff,
  formatDateShort,
  saveSalonHours,
  saveSalonSettings,
  WEEKDAYS,
  type SalonHour,
  type SalonPublic,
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

function minutesToTime(minutes: number): string {
  return `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`;
}

function timeToMinutes(value: string): number {
  const [h, m] = value.split(':').map(Number);
  return h * 60 + m;
}

const CURRENCIES = [
  ['EUR', 'currencyEur'],
  ['TRY', 'currencyTry'],
  ['USD', 'currencyUsd'],
  ['GBP', 'currencyGbp'],
  ['CHF', 'currencyChf'],
  ['CAD', 'currencyCad'],
  ['AUD', 'currencyAud'],
  ['MAD', 'currencyMad'],
] as const;

export default function SalonSettingsPage() {
  return (
    <SalonAccessGate>
      {({ salonName, isOwner, dashboard }) => (
        <SettingsContent salonName={salonName} isOwner={isOwner} timezone={dashboard.timezone} />
      )}
    </SalonAccessGate>
  );
}

function SettingsContent({ salonName, isOwner, timezone }: { salonName: string; isOwner: boolean; timezone: string }) {
  const copy = getSalonCopy(getPreferredLocale());
  const [settings, setSettings] = useState<SalonPublic | null>(null);
  const [hours, setHours] = useState<SalonHour[]>([]);
  const [timeOff, setTimeOff] = useState<
    { id: number; staff_id: number | null; start_at: string; end_at: string; reason: string | null }[]
  >([]);
  const [team, setTeam] = useState<SalonStaff[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [saved, setSaved] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [linkCopied, setLinkCopied] = useState(false);

  const [offForm, setOffForm] = useState({ staff_id: '', start_at: '', end_at: '', reason: '' });

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const [settingsData, hoursData, offData, staffData] = await Promise.all([
        fetchSalonSettings(),
        fetchSalonHours(),
        fetchSalonTimeOff(),
        fetchSalonStaff(),
      ]);
      setSettings(settingsData);
      setHours(hoursData);
      setTimeOff(offData);
      setTeam(staffData);
    } catch {
      setError('Impossible de charger les réglages.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  async function saveIdentity() {
    if (!settings) return;
    setSaving(true);
    setSaved(null);
    try {
      await saveSalonSettings({
        name: settings.name,
        address: settings.address,
        phone: settings.phone,
        email: settings.email,
        description: settings.description,
        timezone: settings.timezone,
        currency: settings.currency,
      });
      setSaved('Identité enregistrée.');
    } catch {
      setError('L’enregistrement a échoué.');
    } finally {
      setSaving(false);
    }
  }

  async function saveWeek() {
    setSaving(true);
    setSaved(null);
    try {
      await saveSalonHours(hours);
      setSaved('Horaires enregistrés.');
    } catch {
      setError('Les horaires n’ont pas pu être enregistrés.');
    } finally {
      setSaving(false);
    }
  }

  async function addTimeOff() {
    if (!offForm.start_at || !offForm.end_at) return;
    setSaving(true);
    try {
      await createSalonTimeOff({
        staff_id: offForm.staff_id ? Number(offForm.staff_id) : null,
        start_at: offForm.start_at,
        end_at: offForm.end_at,
        reason: offForm.reason.trim() || null,
      });
      setOffForm({ staff_id: '', start_at: '', end_at: '', reason: '' });
      await load();
    } catch {
      setError('Le congé n’a pas pu être enregistré.');
    } finally {
      setSaving(false);
    }
  }

  async function copyPublicLink() {
    if (!settings) return;
    const url = `${window.location.origin}/coiffure/${encodeURIComponent(settings.slug)}`;
    try {
      await navigator.clipboard.writeText(url);
      setLinkCopied(true);
      window.setTimeout(() => setLinkCopied(false), 2500);
    } catch {
      setError(copy.copyLinkFailed);
    }
  }

  if (!isOwner) {
    return (
      <SalonShell salonName={salonName} isOwner={false}>
        <EmptyState
          title="Réservé au gérant"
          description="Les réglages du salon (identité, horaires, congés) sont réservés au gérant."
        />
      </SalonShell>
    );
  }

  if (loading || !settings) {
    return (
      <SalonShell salonName={salonName} isOwner>
        <Spinner label="Chargement des réglages…" />
      </SalonShell>
    );
  }

  return (
    <SalonShell salonName={salonName} isOwner>
      <h1 className="font-serif text-3xl tracking-tight">Réglages</h1>
      <p className="mt-1 text-sm text-[#6B5D4D]">Identité, horaires et congés du salon.</p>

      {error ? <div className="mt-4"><ErrorNote>{error}</ErrorNote></div> : null}
      {saved ? (
        <div className="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
          {saved}
        </div>
      ) : null}

      <SalonCard className="mt-5">
        <h2 className="font-serif text-xl">Vitrine publique</h2>
        <p className="mt-1 text-sm text-[#6B5D4D]">
          Partagez ce lien avec vos clients pour présenter le salon et recevoir des demandes de rendez-vous.
        </p>
        <code className="mt-3 block break-all rounded-xl bg-white px-3 py-2 text-sm text-[#5C4F41]">
          {`/coiffure/${settings.slug}`}
        </code>
        <div className="mt-3 flex flex-wrap gap-2">
          <Link
            href={`/coiffure/${settings.slug}`}
            target="_blank"
            rel="noreferrer"
            className="inline-flex min-h-[44px] items-center rounded-full border border-[#14110F]/20 px-5 text-sm font-semibold hover:border-[#B87333] hover:text-[#B87333]"
          >
            Prévisualiser la vitrine
          </Link>
          <SalonButton variant="outline" onClick={copyPublicLink}>
            {linkCopied ? copy.linkCopied : copy.copyLink}
          </SalonButton>
        </div>
      </SalonCard>

      {/* Identité */}
      <SalonCard className="mt-5">
        <h2 className="font-serif text-xl">Identité</h2>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          <Field label="Nom du salon">
            <input
              className={inputClass}
              value={settings.name}
              onChange={(e) => setSettings({ ...settings, name: e.target.value })}
            />
          </Field>
          <Field label="Téléphone">
            <input
              className={inputClass}
              value={settings.phone ?? ''}
              onChange={(e) => setSettings({ ...settings, phone: e.target.value })}
              inputMode="tel"
            />
          </Field>
          <Field label="Adresse">
            <input
              className={inputClass}
              value={settings.address ?? ''}
              onChange={(e) => setSettings({ ...settings, address: e.target.value })}
            />
          </Field>
          <Field label="E-mail">
            <input
              className={inputClass}
              type="email"
              value={settings.email ?? ''}
              onChange={(e) => setSettings({ ...settings, email: e.target.value })}
            />
          </Field>
          <Field label="Présentation">
            <textarea
              className={`${inputClass} min-h-[80px]`}
              value={settings.description ?? ''}
              onChange={(e) => setSettings({ ...settings, description: e.target.value })}
            />
          </Field>
          <Field label="Fuseau horaire">
            <input
              className={inputClass}
              value={settings.timezone}
              placeholder="Europe/Paris"
              onChange={(e) => setSettings({ ...settings, timezone: e.target.value })}
            />
          </Field>
          <Field label={copy.priceCurrency}>
            <select
              className={inputClass}
              value={settings.currency}
              onChange={(e) => setSettings({ ...settings, currency: e.target.value })}
            >
              {!CURRENCIES.some(([code]) => code === settings.currency) ? (
                <option value={settings.currency}>{settings.currency} — devise actuelle</option>
              ) : null}
              {CURRENCIES.map(([code, key]) => (
                <option key={code} value={code}>{code} — {copy[key]}</option>
              ))}
            </select>
          </Field>
        </div>
        <div className="mt-4">
          <SalonButton onClick={saveIdentity} disabled={saving}>
            {saving ? 'Enregistrement…' : 'Enregistrer l’identité'}
          </SalonButton>
        </div>
      </SalonCard>

      {/* Horaires */}
      <SalonCard className="mt-5">
        <h2 className="font-serif text-xl">Horaires d’ouverture</h2>
        <p className="mt-1 text-xs text-[#8A7A66]">Ces horaires déterminent les créneaux proposés en ligne.</p>

        <div className="mt-4 grid gap-2">
          {hours.map((hour, index) => (
            <div key={hour.weekday} className="grid grid-cols-[1fr_auto_auto_auto] items-center gap-2">
              <span className="text-sm">{WEEKDAYS[hour.weekday - 1]}</span>
              <input
                type="time"
                className={`${inputClass} max-w-[120px]`}
                value={minutesToTime(hour.open_min)}
                disabled={hour.closed}
                onChange={(e) => {
                  const next = [...hours];
                  next[index] = { ...hour, open_min: timeToMinutes(e.target.value) };
                  setHours(next);
                }}
              />
              <input
                type="time"
                className={`${inputClass} max-w-[120px]`}
                value={minutesToTime(hour.close_min)}
                disabled={hour.closed}
                onChange={(e) => {
                  const next = [...hours];
                  next[index] = { ...hour, close_min: timeToMinutes(e.target.value) };
                  setHours(next);
                }}
              />
              <label className="flex items-center gap-1.5 text-xs text-[#6B5D4D]">
                <input
                  type="checkbox"
                  checked={hour.closed}
                  onChange={(e) => {
                    const next = [...hours];
                    next[index] = { ...hour, closed: e.target.checked };
                    setHours(next);
                  }}
                  className="h-4 w-4"
                />
                Fermé
              </label>
            </div>
          ))}
        </div>

        <div className="mt-4">
          <SalonButton onClick={saveWeek} disabled={saving}>
            {saving ? 'Enregistrement…' : 'Enregistrer les horaires'}
          </SalonButton>
        </div>
      </SalonCard>

      {/* Congés */}
      <SalonCard className="mt-5">
        <h2 className="font-serif text-xl">Congés & fermetures</h2>
        <p className="mt-1 text-xs text-[#8A7A66]">
          Sans coiffeur sélectionné, le congé ferme tout le salon. Les créneaux couverts ne sont plus proposés.
        </p>

        <div className="mt-4 grid gap-3 sm:grid-cols-2">
          <Field label="Coiffeur (facultatif)">
            <select
              className={inputClass}
              value={offForm.staff_id}
              onChange={(e) => setOffForm({ ...offForm, staff_id: e.target.value })}
            >
              <option value="">Tout le salon</option>
              {team.map((member) => (
                <option key={member.id} value={member.id}>
                  {member.name}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Motif">
            <input
              className={inputClass}
              value={offForm.reason}
              onChange={(e) => setOffForm({ ...offForm, reason: e.target.value })}
              placeholder="Formation, jour férié…"
            />
          </Field>
          <Field label="Début">
            <input
              type="datetime-local"
              className={inputClass}
              value={offForm.start_at}
              onChange={(e) => setOffForm({ ...offForm, start_at: e.target.value })}
            />
          </Field>
          <Field label="Fin">
            <input
              type="datetime-local"
              className={inputClass}
              value={offForm.end_at}
              onChange={(e) => setOffForm({ ...offForm, end_at: e.target.value })}
            />
          </Field>
        </div>

        <div className="mt-3">
          <SalonButton onClick={addTimeOff} disabled={saving || !offForm.start_at || !offForm.end_at}>
            Ajouter le congé
          </SalonButton>
        </div>

        <ul className="mt-4 divide-y divide-[#EFE5D6]">
          {timeOff.length === 0 ? (
            <li className="py-3 text-sm text-[#8A7A66]">Aucun congé à venir.</li>
          ) : (
            timeOff.map((item) => (
              <li key={item.id} className="flex items-center justify-between gap-3 py-2.5">
                <div>
                  <p className="text-sm">
                    {formatDateShort(item.start_at, timezone)} → {formatDateShort(item.end_at, timezone)}
                  </p>
                  <p className="text-xs text-[#8A7A66]">
                    {item.staff_id
                      ? team.find((member) => member.id === item.staff_id)?.name ?? 'Coiffeur'
                      : 'Tout le salon'}
                    {item.reason ? ` · ${item.reason}` : ''}
                  </p>
                </div>
                <button
                  type="button"
                  onClick={async () => {
                    await deleteSalonTimeOff(item.id);
                    await load();
                  }}
                  className="min-h-[44px] rounded-full px-3 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                >
                  Retirer
                </button>
              </li>
            ))
          )}
        </ul>
      </SalonCard>
    </SalonShell>
  );
}
