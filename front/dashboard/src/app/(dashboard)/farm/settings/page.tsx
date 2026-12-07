'use client';

/**
 * FARM-UI-10 — page réglages de l'exploitation.
 *
 * Adossée à la route livrée `GET /farm/settings`.
 *
 * Exigences d'honnêteté reprises du backend (`FarmSettingsController::show`) :
 *  - les activités déclarées sont lues telles quelles, avec leur date ;
 *  - un outil non activé est affiché DÉSACTIVÉ — il disparaît de l'espace et
 *    de l'API, donc on ne le présente jamais comme disponible ;
 *  - les référentiels sont des registres fermés, affichés en lecture seule.
 *
 * Cette page est en LECTURE SEULE : les écritures (`PUT /farm/activities`,
 * `PUT /farm/capabilities`, `POST /farm/provision`) sont réservées au
 * principal par `api.manager` et ne sont pas exposées ici.
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { Settings2 } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { farmCopy, farmToolLabel } from '@/lib/i18n/farm';
import { Badge, DataTable, ErrorBanner, LoadingState, Section } from '../_components/farm-ui';
import { formatDate } from '../_lib/farm-api';
import { fetchFarmSettings, type FarmSettings } from '../_lib/farm-api-extra';

export default function FarmSettingsPage() {
  const locale = getPreferredLocale();
  const c = farmCopy(locale);
  const [settings, setSettings] = useState<FarmSettings | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const data = await fetchFarmSettings();
      setSettings(data);
      if (data === null) {
        setError(c.settingsErrorLoad);
      }
    } catch {
      setError(c.settingsErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  const activities = settings?.activities ?? [];
  const available = settings?.capabilities.available ?? [];
  const enabled = new Set(settings?.capabilities.enabled ?? []);
  const reference = settings?.reference;

  return (
    <ModulePageShell
      title={c.settingsPageTitle}
      subtitle={c.settingsPageSubtitle}
      icon={Settings2}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          {c.back}
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.settingsLoading} />
        ) : (
          <>
            <Section title={c.settingsActivitiesTitle} description={c.settingsActivitiesDesc} testId="farm-settings-activities">
              <DataTable
                columns={[
                  { key: 'activity', label: c.colActivity },
                  { key: 'primary', label: c.colPrimary },
                  { key: 'declared', label: c.colDeclaredAt },
                ]}
                rows={activities.map((record, index) => ({
                  key: `${record.activity}-${index}`,
                  cells: {
                    activity: record.activity,
                    primary: record.is_primary ? <Badge tone="success">{c.yes}</Badge> : <Badge tone="neutral">{c.no}</Badge>,
                    declared: formatDate(record.declared_at),
                  },
                }))}
                emptyMessage={c.emptyActivities}
                testId="farm-settings-activities-table"
              />
            </Section>

            <Section title={c.settingsCapabilitiesTitle} description={c.settingsCapabilitiesDesc} testId="farm-settings-capabilities">
              {available.length === 0 ? (
                <p className="text-sm text-slate-500">{c.emptyCapabilities}</p>
              ) : (
                <ul className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                  {available.map((code) => {
                    const isEnabled = enabled.has(code);
                    return (
                      <li
                        key={code}
                        className="flex items-center justify-between gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm"
                      >
                        <span className="text-slate-700">{farmToolLabel(locale, code)}</span>
                        {isEnabled ? (
                          <Badge tone="success">{c.capabilityEnabled}</Badge>
                        ) : (
                          <Badge tone="neutral">{c.capabilityDisabled}</Badge>
                        )}
                      </li>
                    );
                  })}
                </ul>
              )}
            </Section>

            {reference ? (
              <Section title={c.settingsReferenceTitle} description={c.settingsReferenceDesc} testId="farm-settings-reference">
                <div className="grid gap-4 sm:grid-cols-3">
                  <div>
                    <p className="text-xs font-bold uppercase tracking-wide text-slate-500">{c.referenceOperationTypes}</p>
                    <p className="mt-1 text-sm text-slate-700">{reference.operation_types.join(', ') || '—'}</p>
                  </div>
                  <div>
                    <p className="text-xs font-bold uppercase tracking-wide text-slate-500">{c.referenceOperationStatuses}</p>
                    <p className="mt-1 text-sm text-slate-700">{reference.operation_statuses.join(', ') || '—'}</p>
                  </div>
                  <div>
                    <p className="text-xs font-bold uppercase tracking-wide text-slate-500">{c.referenceAreaUnits}</p>
                    <p className="mt-1 text-sm text-slate-700">{reference.area_units.join(', ') || '—'}</p>
                  </div>
                </div>
              </Section>
            ) : null}
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
