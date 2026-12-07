'use client';

/**
 * FUEL-MGR-03 (#10170) — Alertes d'exploitation de la station-service.
 *
 * Constat : le serveur génère des alertes (cuve basse, écart de caisse,
 * anomalie compteur) via `FuelAlertController` (`index`, `acknowledge`,
 * `resolve`) et le portail n'en affichait AUCUNE. Une alerte que personne ne
 * voit ne protège personne.
 *
 * Endpoints branchés :
 *   GET  /fuel-station/alerts?status=&event_type=&station_id=
 *   POST /fuel-station/alerts/{id}/acknowledge
 *   POST /fuel-station/alerts/{id}/resolve
 *   GET  /fuel-station/notifications/preferences
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import { BellRing } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';
import {
  ActionButton,
  Badge,
  EmptyState,
  ErrorBanner,
  Field,
  Modal,
  Pagination,
  PaginationControls,
  Section,
  SelectInput,
  Toolbar,
  type BadgeTone,
} from '../_components/fuel-ui';
import {
  EMPTY_PAGINATION,
  formatDateTime,
  readApiError,
  readCollection,
  readCollectionPage,
  type FuelAlert,
  type FuelNotificationPreference,
  type FuelStationOption,
  type PaginationMeta,
} from '../_lib/fuel-api';

const ALERT_STATUSES = ['open', 'acknowledged', 'resolved'] as const;

/** Taille de page des listes de travail (le serveur plafonne a 100). */
const PAGE_SIZE = 25;

/**
 * Matrice des préférences — miroir de `FuelNotificationPreference`.
 *
 * `EVENT_TYPES` et `CHANNELS` sont les constantes du domaine : le serveur
 * rejette (422) toute valeur hors de ces listes, on ne propose donc que celles-là.
 */
const PREF_EVENT_TYPES = [
  'reading_anomaly',
  'stock_variance',
  'missing_close',
  'maintenance_due',
  'incident',
] as const;
const PREF_CHANNELS = ['in_app', 'email', 'push'] as const;

/** Clé stable d'une case de la matrice. */
function prefKey(eventType: string, channel: string): string {
  return `${eventType}|${channel}`;
}

function severityTone(severity: string): BadgeTone {
  switch (severity) {
    case 'critical':
      return 'danger';
    case 'high':
      return 'warning';
    case 'warning':
      return 'info';
    default:
      return 'neutral';
  }
}

function statusTone(status: string): BadgeTone {
  switch (status) {
    case 'resolved':
      return 'success';
    case 'acknowledged':
      return 'info';
    default:
      return 'danger';
  }
}

/** Résumé lisible du payload d'alerte (le serveur y met les valeurs métier). */
function payloadSummary(payload: Record<string, unknown> | null): string {
  if (!payload) {
    return '';
  }
  const parts: string[] = [];
  for (const [key, value] of Object.entries(payload)) {
    if (value === null || value === undefined || typeof value === 'object') {
      continue;
    }
    parts.push(`${key}: ${String(value)}`);
    if (parts.length >= 3) {
      break;
    }
  }
  return parts.join(' · ');
}

export default function FuelAlertsPage() {
  const locale = getPreferredLocale();

  const [stations, setStations] = useState<FuelStationOption[]>([]);
  const [alerts, setAlerts] = useState<FuelAlert[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [working, setWorking] = useState(false);

  const [filterStatus, setFilterStatus] = useState('open');
  const [filterStation, setFilterStation] = useState('');
  const [filterType, setFilterType] = useState('');

  // FUEL-MGR-08 (#10254) — pagination serveur des alertes.
  const [page, setPage] = useState(1);
  const [meta, setMeta] = useState<PaginationMeta>(EMPTY_PAGINATION);

  // FUEL-MGR-07 (#10253) — préférences éditables.
  const [prefDraft, setPrefDraft] = useState<Record<string, boolean>>({});
  const [prefSaving, setPrefSaving] = useState(false);
  const [prefMessage, setPrefMessage] = useState('');
  const [prefError, setPrefError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams({ per_page: String(PAGE_SIZE), page: String(page) });
      if (filterStatus !== '') params.set('status', filterStatus);
      if (filterStation !== '') params.set('station_id', filterStation);
      if (filterType !== '') params.set('event_type', filterType);

      const [stationRows, alertPage, prefs] = await Promise.all([
        readCollection<FuelStationOption>('/fuel-station/stations?per_page=100'),
        readCollectionPage<FuelAlert>(`/fuel-station/alerts?${params.toString()}`),
        readCollection<FuelNotificationPreference>('/fuel-station/notifications/preferences'),
      ]);

      setStations(stationRows);
      setAlerts(alertPage.data);
      setMeta(alertPage.meta ?? EMPTY_PAGINATION);

      // La matrice est initialisée depuis le serveur : une case absente est
      // désactivée (le serveur ne notifie pas), jamais « activée par défaut ».
      const draft: Record<string, boolean> = {};
      for (const eventType of PREF_EVENT_TYPES) {
        for (const channel of PREF_CHANNELS) {
          draft[prefKey(eventType, channel)] = false;
        }
      }
      for (const preference of prefs) {
        const key = prefKey(preference.event_type, preference.channel);
        if (key in draft) {
          draft[key] = preference.enabled;
        }
      }
      setPrefDraft(draft);
    } catch {
      setError(t(locale, 'fuel.alerts.loadError', 'Impossible de charger les alertes.'));
    } finally {
      setLoading(false);
    }
  }, [filterStation, filterStatus, filterType, locale, page]);

  useEffect(() => {
    void load();
  }, [load]);

  const stationName = useMemo(
    () => (id: number | null): string => {
      if (id === null) return '—';
      return stations.find((station) => station.id === id)?.name ?? `#${id}`;
    },
    [stations],
  );

  const eventTypes = useMemo(() => {
    const unique = new Set(alerts.map((alert) => alert.event_type).filter(Boolean));
    return [...unique].sort();
  }, [alerts]);

  const transition = async (alert: FuelAlert, action: 'acknowledge' | 'resolve') => {
    setError('');
    setWorking(true);
    try {
      const res = await apiFetch(`/fuel-station/alerts/${alert.id}/${action}`, { method: 'POST' });
      if (!res.ok) {
        setError(
          await readApiError(
            res,
            t(locale, 'fuel.alerts.transitionFailed', "L'action sur l'alerte a échoué."),
          ),
        );
        return;
      }
      await load();
    } catch {
      setError(t(locale, 'fuel.alerts.transitionFailed', "L'action sur l'alerte a échoué."));
    } finally {
      setWorking(false);
    }
  };

  const openCount = alerts.filter((alert) => alert.status === 'open').length;

  /**
   * Enregistre la matrice de préférences.
   *
   * `PUT /fuel-station/notifications/preferences` attend
   * `{ preferences: [{ event_type, channel, enabled, station_id? }] }`
   * (bulk upsert, 1 à 50 entrées). On envoie la matrice complète : c'est
   * idempotent côté serveur (`updateOrCreate`) et cela évite de deviner quelles
   * cases ont changé.
   */
  const savePreferences = async () => {
    setPrefError('');
    setPrefMessage('');
    setPrefSaving(true);
    try {
      const payload = {
        preferences: PREF_EVENT_TYPES.flatMap((eventType) =>
          PREF_CHANNELS.map((channel) => ({
            event_type: eventType,
            channel,
            enabled: prefDraft[prefKey(eventType, channel)] === true,
          })),
        ),
      };
      const res = await apiFetch('/fuel-station/notifications/preferences', {
        method: 'PUT',
        body: JSON.stringify(payload),
      });
      if (!res.ok) {
        setPrefError(
          await readApiError(
            res,
            t(locale, 'fuel.alerts.preferencesSaveFailed', "L'enregistrement des préférences a échoué."),
          ),
        );
        return;
      }
      setPrefMessage(t(locale, 'fuel.alerts.preferencesSaved', 'Préférences enregistrées.'));
      await load();
    } catch {
      setPrefError(t(locale, 'fuel.alerts.preferencesSaveFailed', "L'enregistrement des préférences a échoué."));
    } finally {
      setPrefSaving(false);
    }
  };

  return (
    <ModulePageShell
      icon={BellRing}
      title={t(locale, 'fuel.alerts.title', 'Alertes')}
      description={t(locale, 'fuel.alerts.subtitle', 'Cuves basses, écarts de caisse et anomalies compteurs remontés par le serveur.')}
    >
      <ErrorBanner message={error} />

      <Section title={t(locale, 'fuel.alerts.filtersTitle', 'Filtres')} testId="alert-filters">
        <Toolbar>
          <Field label={t(locale, 'fuel.alerts.status', 'Statut')}>
            <SelectInput
              value={filterStatus}
              onChange={(e) => {
                setFilterStatus(e.target.value);
                setPage(1);
              }}
              data-testid="alert-filter-status"
            >
              <option value="">{t(locale, 'fuel.incidents.all', 'Tous')}</option>
              {ALERT_STATUSES.map((status) => (
                <option key={status} value={status}>
                  {t(locale, `fuel.alerts.status_${status}`, status)}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.alerts.eventType', "Type d'événement")}>
            <SelectInput
              value={filterType}
              onChange={(e) => {
                setFilterType(e.target.value);
                setPage(1);
              }}
              data-testid="alert-filter-type"
            >
              <option value="">{t(locale, 'fuel.incidents.all', 'Tous')}</option>
              {eventTypes.map((type) => (
                <option key={type} value={type}>
                  {type}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.incidents.station', 'Station')}>
            <SelectInput
              value={filterStation}
              onChange={(e) => {
                setFilterStation(e.target.value);
                setPage(1);
              }}
              data-testid="alert-filter-station"
            >
              <option value="">{t(locale, 'fuel.incidents.allStations', 'Toutes')}</option>
              {stations.map((station) => (
                <option key={station.id} value={station.id}>
                  {station.name}
                </option>
              ))}
            </SelectInput>
          </Field>
          <div className="flex items-end">
            <p className="text-sm text-slate-600" data-testid="alert-open-count">
              {t(locale, 'fuel.alerts.openCount', 'Alertes ouvertes')} : <strong>{openCount}</strong>
            </p>
          </div>
        </Toolbar>
      </Section>

      <Section title={t(locale, 'fuel.alerts.listTitle', 'Alertes')} testId="alert-list">
        {loading ? (
          <p className="text-sm text-slate-500">{t(locale, 'fuel.common.loading', 'Chargement…')}</p>
        ) : alerts.length === 0 ? (
          <EmptyState
            message={t(locale, 'fuel.alerts.empty', 'Aucune alerte sur ce filtre — rien à traiter.')}
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs font-bold uppercase tracking-wide text-slate-500">
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.alerts.eventType', "Type d'événement")}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.station', 'Station')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.severity', 'Gravité')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.alerts.status', 'Statut')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.alerts.createdAt', 'Reçue le')}</th>
                  <th scope="col" className="px-3 py-2" />
                </tr>
              </thead>
              <tbody>
                {alerts.map((alert) => (
                  <tr key={alert.id} className="border-b border-slate-100 align-top" data-testid={`alert-row-${alert.id}`}>
                    <td className="px-3 py-3">
                      <p className="font-semibold text-slate-800">{alert.event_type}</p>
                      {payloadSummary(alert.payload) ? (
                        <p className="mt-0.5 text-xs text-slate-500">{payloadSummary(alert.payload)}</p>
                      ) : null}
                    </td>
                    <td className="px-3 py-3 text-slate-600">{stationName(alert.station_id)}</td>
                    <td className="px-3 py-3">
                      <Badge tone={severityTone(alert.severity)}>
                        {t(locale, `fuel.alerts.severity_${alert.severity}`, alert.severity)}
                      </Badge>
                    </td>
                    <td className="px-3 py-3">
                      <Badge tone={statusTone(alert.status)}>
                        {t(locale, `fuel.alerts.status_${alert.status}`, alert.status)}
                      </Badge>
                    </td>
                    <td className="px-3 py-3 text-slate-600">{formatDateTime(alert.created_at)}</td>
                    <td className="px-3 py-3">
                      <div className="flex flex-wrap justify-end gap-2">
                        {alert.status === 'open' ? (
                          <ActionButton
                            disabled={working}
                            onClick={() => void transition(alert, 'acknowledge')}
                            testId={`alert-${alert.id}-acknowledge`}
                          >
                            {t(locale, 'fuel.alerts.acknowledge', 'Acquitter')}
                          </ActionButton>
                        ) : null}
                        {alert.status !== 'resolved' ? (
                          <ActionButton
                            disabled={working}
                            tone="primary"
                            onClick={() => void transition(alert, 'resolve')}
                            testId={`alert-${alert.id}-resolve`}
                          >
                            {t(locale, 'fuel.alerts.resolve', 'Résoudre')}
                          </ActionButton>
                        ) : null}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
            <PaginationControls
              meta={meta}
              onPageChange={setPage}
              testId="alert-pagination"
              labels={{
                previous: t(locale, 'fuel.common.paginationPrevious', 'Précédent'),
                next: t(locale, 'fuel.common.paginationNext', 'Suivant'),
                page: t(locale, 'fuel.common.paginationPage', 'Page'),
                of: t(locale, 'fuel.common.paginationOf', 'sur'),
                total: t(locale, 'fuel.common.paginationTotal', 'au total'),
              }}
            />
          </div>
        )}
        <Pagination
          page={alertMeta.current_page}
          lastPage={alertMeta.last_page}
          total={alertMeta.total}
          onPageChange={setAlertPage}
          disabled={loading}
          testId="alert-pagination"
          labels={{
            previous: t(locale, 'fuel.common.previous', 'Précédent'),
            next: t(locale, 'fuel.common.next', 'Suivant'),
            pageOf: (page, lastPage) => t(locale, 'fuel.common.pageOf', 'Page {page} sur {lastPage}')
              .replace('{page}', String(page))
              .replace('{lastPage}', String(lastPage)),
            total: (total) => t(locale, 'fuel.common.total', '{total} au total').replace('{total}', String(total)),
          }}
        />
      </Section>

      <Section
        title={t(locale, 'fuel.alerts.preferencesTitle', 'Préférences de notification')}
        description={t(locale, 'fuel.alerts.preferencesEditHint', 'Cochez les canaux sur lesquels vous voulez être notifié.')}
        testId="alert-preferences"
        actions={
          <button
            type="button"
            onClick={() => void savePreferences()}
            disabled={prefSaving}
            data-testid="preferences-save"
            className="rounded-xl bg-amber-600 px-4 py-2 text-sm font-black text-white transition hover:bg-amber-700 disabled:opacity-50"
          >
            {prefSaving
              ? t(locale, 'fuel.stations.saving', 'Enregistrement…')
              : t(locale, 'fuel.alerts.preferencesSave', 'Enregistrer les préférences')}
          </button>
        }
      >
        {prefError ? (
          <p role="alert" className="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm font-semibold text-red-700">
            {prefError}
          </p>
        ) : null}
        {prefMessage ? (
          <p role="status" className="mb-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700">
            {prefMessage}
          </p>
        ) : null}
        <div className="overflow-x-auto">
          <table className="w-full text-left text-sm">
            <thead>
              <tr className="border-b border-slate-200 text-xs font-bold uppercase tracking-wide text-slate-500">
                <th scope="col" className="px-3 py-2">{t(locale, 'fuel.alerts.eventType', "Type d'événement")}</th>
                {PREF_CHANNELS.map((channel) => (
                  <th key={channel} scope="col" className="px-3 py-2 text-center">
                    {t(locale, `fuel.alerts.channel_${channel}`, channel)}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {PREF_EVENT_TYPES.map((eventType) => (
                <tr key={eventType} className="border-b border-slate-100" data-testid={`preference-row-${eventType}`}>
                  <td className="px-3 py-2 font-semibold text-slate-800">
                    {t(locale, `fuel.alerts.eventType_${eventType}`, eventType)}
                  </td>
                  {PREF_CHANNELS.map((channel) => {
                    const key = prefKey(eventType, channel);
                    return (
                      <td key={channel} className="px-3 py-2 text-center">
                        <input
                          type="checkbox"
                          checked={prefDraft[key] === true}
                          onChange={(e) =>
                            setPrefDraft((current) => ({ ...current, [key]: e.target.checked }))
                          }
                          aria-label={`${t(locale, `fuel.alerts.eventType_${eventType}`, eventType)} — ${t(
                            locale,
                            `fuel.alerts.channel_${channel}`,
                            channel,
                          )}`}
                          data-testid={`pref-${eventType}-${channel}`}
                          className="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-400"
                        />
                      </td>
                    );
                  })}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <p className="mt-3 text-xs text-slate-400">
          {t(locale, 'fuel.alerts.preferencesSubtitle')}
        </p>
      </Section>
    </ModulePageShell>
  );
}
