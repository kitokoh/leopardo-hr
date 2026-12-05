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
  Pagination,
  Section,
  SelectInput,
  Toolbar,
  type BadgeTone,
} from '../_components/fuel-ui';
import {
  formatDateTime,
  readApiError,
  readCollection,
  readCollectionPage,
  type CollectionMeta,
  type FuelAlert,
  type FuelNotificationPreference,
  type FuelStationOption,
} from '../_lib/fuel-api';

const ALERT_STATUSES = ['open', 'acknowledged', 'resolved'] as const;

/**
 * Référentiels du domaine (miroir de `FuelNotificationPreference`).
 *
 * `EVENT_TYPES` et `CHANNELS` sont les valeurs acceptées par
 * `UpdateFuelNotificationPreferencesRequest` : proposer autre chose ferait
 * répondre 422 au PUT.
 */
const PREFERENCE_EVENT_TYPES = [
  'reading_anomaly',
  'stock_variance',
  'missing_cash_session_close',
  'maintenance_due',
  'incident',
] as const;

const PREFERENCE_CHANNELS = ['in_app', 'email', 'push'] as const;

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
  const [preferences, setPreferences] = useState<FuelNotificationPreference[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [working, setWorking] = useState(false);

  const [filterStatus, setFilterStatus] = useState('open');
  const [filterStation, setFilterStation] = useState('');
  const [filterType, setFilterType] = useState('');

  // FUEL-MGR-08 (#10254) — pagination serveur de la liste d'alertes.
  const [alertPage, setAlertPage] = useState(1);
  const [alertMeta, setAlertMeta] = useState<CollectionMeta>({ current_page: 1, last_page: 1, per_page: 0, total: 0 });

  // FUEL-MGR-07 (#10253) — édition des préférences de notification.
  const [prefError, setPrefError] = useState('');
  const [prefWorking, setPrefWorking] = useState(false);
  const [newPrefEvent, setNewPrefEvent] = useState<string>(PREFERENCE_EVENT_TYPES[0]);
  const [newPrefChannel, setNewPrefChannel] = useState<string>(PREFERENCE_CHANNELS[0]);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams({ per_page: '100', page: String(alertPage) });
      if (filterStatus !== '') params.set('status', filterStatus);
      if (filterStation !== '') params.set('station_id', filterStation);
      if (filterType !== '') params.set('event_type', filterType);

      const [stationRows, alertResult, prefs] = await Promise.all([
        readCollection<FuelStationOption>('/fuel-station/stations?per_page=200'),
        readCollectionPage<FuelAlert>(`/fuel-station/alerts?${params.toString()}`),
        readCollection<FuelNotificationPreference>('/fuel-station/notifications/preferences'),
      ]);

      setStations(stationRows);
      setAlerts(alertResult.data);
      setAlertMeta(alertResult.meta);
      setPreferences(prefs);
    } catch {
      setError(t(locale, 'fuel.alerts.loadError', 'Impossible de charger les alertes.'));
    } finally {
      setLoading(false);
    }
  }, [alertPage, filterStation, filterStatus, filterType, locale]);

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
   * Enregistre une préférence (FUEL-MGR-07 #10253).
   *
   * `PUT /fuel-station/notifications/preferences` fait un bulk upsert par
   * `(event_type, channel, station_id)` : on envoie le tableau complet de la
   * ligne modifiée. On recharge après succès — jamais un badge optimiste qui
   * pourrait mentir sur l'état serveur.
   */
  const savePreference = async (preference: {
    event_type: string;
    channel: string;
    enabled: boolean;
    station_id: number | null;
  }) => {
    setPrefError('');
    setPrefWorking(true);
    try {
      const res = await apiFetch('/fuel-station/notifications/preferences', {
        method: 'PUT',
        body: JSON.stringify({
          preferences: [
            {
              event_type: preference.event_type,
              channel: preference.channel,
              enabled: preference.enabled,
              station_id: preference.station_id,
            },
          ],
        }),
      });
      if (!res.ok) {
        setPrefError(
          await readApiError(
            res,
            t(locale, 'fuel.alerts.preferenceSaveFailed', "L'enregistrement de la préférence a échoué."),
          ),
        );
        return;
      }
      await load();
    } catch {
      setPrefError(t(locale, 'fuel.alerts.preferenceSaveFailed', "L'enregistrement de la préférence a échoué."));
    } finally {
      setPrefWorking(false);
    }
  };

  /** Crée une préférence absente (matrice event_type × channel) sans quitter la page. */
  const createPreference = async () => {
    await savePreference({
      event_type: newPrefEvent,
      channel: newPrefChannel,
      enabled: true,
      station_id: filterStation === '' ? null : Number(filterStation),
    });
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
            <SelectInput value={filterStatus} onChange={(e) => { setFilterStatus(e.target.value); setAlertPage(1); }} data-testid="alert-filter-status">
              <option value="">{t(locale, 'fuel.incidents.all', 'Tous')}</option>
              {ALERT_STATUSES.map((status) => (
                <option key={status} value={status}>
                  {t(locale, `fuel.alerts.status_${status}`, status)}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.alerts.eventType', "Type d'événement")}>
            <SelectInput value={filterType} onChange={(e) => { setFilterType(e.target.value); setAlertPage(1); }} data-testid="alert-filter-type">
              <option value="">{t(locale, 'fuel.incidents.all', 'Tous')}</option>
              {eventTypes.map((type) => (
                <option key={type} value={type}>
                  {type}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.incidents.station', 'Station')}>
            <SelectInput value={filterStation} onChange={(e) => { setFilterStation(e.target.value); setAlertPage(1); }} data-testid="alert-filter-station">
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
        description={t(locale, 'fuel.alerts.preferencesSubtitle', 'Canaux sur lesquels le serveur vous notifie pour cette station.')}
        testId="alert-preferences"
      >
        {prefError ? <ErrorBanner message={prefError} /> : null}
        {preferences.length === 0 ? (
          <EmptyState message={t(locale, 'fuel.alerts.preferencesEmpty', 'Aucune préférence enregistrée.')} />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs font-bold uppercase tracking-wide text-slate-500">
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.alerts.eventType', "Type d'événement")}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.alerts.channel', 'Canal')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.alerts.enabled', 'Activé')}</th>
                  <th scope="col" className="px-3 py-2" />
                </tr>
              </thead>
              <tbody>
                {preferences.map((preference) => (
                  <tr key={preference.id} className="border-b border-slate-100" data-testid={`preference-row-${preference.id}`}>
                    <td className="px-3 py-2 font-semibold text-slate-800">{preference.event_type}</td>
                    <td className="px-3 py-2 text-slate-600">{preference.channel}</td>
                    <td className="px-3 py-2">
                      <Badge tone={preference.enabled ? 'success' : 'neutral'}>
                        {preference.enabled
                          ? t(locale, 'fuel.alerts.enabledYes', 'Oui')
                          : t(locale, 'fuel.alerts.enabledNo', 'Non')}
                      </Badge>
                    </td>
                    <td className="px-3 py-2">
                      <div className="flex justify-end">
                        <ActionButton
                          disabled={prefWorking}
                          tone={preference.enabled ? 'neutral' : 'primary'}
                          onClick={() =>
                            void savePreference({
                              event_type: preference.event_type,
                              channel: preference.channel,
                              enabled: !preference.enabled,
                              station_id: preference.station_id,
                            })
                          }
                          testId={`preference-${preference.id}-toggle`}
                        >
                          {preference.enabled
                            ? t(locale, 'fuel.alerts.disable', 'Désactiver')
                            : t(locale, 'fuel.alerts.enable', 'Activer')}
                        </ActionButton>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        {/* Création d'une préférence absente (matrice event_type × channel). */}
        <div className="mt-4 flex flex-wrap items-end gap-3" data-testid="preference-create">
          <Field label={t(locale, 'fuel.alerts.eventType', "Type d'événement")}>
            <SelectInput
              value={newPrefEvent}
              onChange={(e) => setNewPrefEvent(e.target.value)}
              data-testid="preference-new-event"
            >
              {PREFERENCE_EVENT_TYPES.map((type) => (
                <option key={type} value={type}>
                  {t(locale, `fuel.alerts.event_${type}`, type)}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.alerts.channel', 'Canal')}>
            <SelectInput
              value={newPrefChannel}
              onChange={(e) => setNewPrefChannel(e.target.value)}
              data-testid="preference-new-channel"
            >
              {PREFERENCE_CHANNELS.map((channel) => (
                <option key={channel} value={channel}>
                  {t(locale, `fuel.alerts.channel_${channel}`, channel)}
                </option>
              ))}
            </SelectInput>
          </Field>
          <ActionButton
            disabled={prefWorking}
            tone="primary"
            onClick={() => void createPreference()}
            testId="preference-create-submit"
          >
            {t(locale, 'fuel.alerts.addPreference', 'Ajouter la préférence')}
          </ActionButton>
        </div>
      </Section>
    </ModulePageShell>
  );
}
