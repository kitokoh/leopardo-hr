'use client';

/**
 * FARM-UI-06 — page intrants et stocks.
 *
 * Adossée aux routes livrées `GET /farm/inputs`, `GET /farm/inputs/alerts`.
 *
 * Exigences d'honnêteté reprises du backend
 * (`FarmInputStockController::inputPayload` / `alerts`) :
 *  - la quantité disponible est la somme des lots, sans conversion d'unité ;
 *  - `is_below_threshold` vaut `null` quand aucun seuil n'existe — jamais
 *    `false`, qui laisserait croire qu'un seuil existe et n'est pas atteint ;
 *  - une rupture (zéro disponible) n'est pas un simple stock bas.
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { PackageSearch } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { farmCopy } from '@/lib/i18n/farm';
import { Badge, DataTable, ErrorBanner, LoadingState, Section, StatCard } from '../_components/farm-ui';
import { formatQuantity } from '../_lib/farm-api';
import {
  fetchFarmInputAlerts,
  fetchFarmInputs,
  type FarmInput,
  type FarmInputAlert,
} from '../_lib/farm-api-extra';

export default function FarmInputsPage() {
  const c = farmCopy(getPreferredLocale());
  const [inputs, setInputs] = useState<FarmInput[]>([]);
  const [alerts, setAlerts] = useState<FarmInputAlert[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [inputList, alertList] = await Promise.all([fetchFarmInputs(), fetchFarmInputAlerts()]);
      setInputs(inputList);
      setAlerts(alertList);
      if (inputList.length === 0 && alertList.length === 0) {
        setError(c.inputsErrorLoad);
      }
    } catch {
      setError(c.inputsErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  const belowThreshold = inputs.filter((input) => input.is_below_threshold === true).length;
  const outOfStock = alerts.filter((alert) => alert.is_out_of_stock).length;
  const regulated = inputs.filter((input) => input.is_regulated).length;

  return (
    <ModulePageShell
      title={c.inputsPageTitle}
      subtitle={c.inputsPageSubtitle}
      icon={PackageSearch}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          {c.back}
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.inputsLoading} />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard label={c.inputsStatCount} value={inputs.length} hint={c.inputsStatCountHint} tone="info" testId="farm-inputs-count" />
              <StatCard
                label={c.inputsStatAlerts}
                value={belowThreshold}
                hint={c.inputsStatAlertsHint}
                tone={belowThreshold > 0 ? 'warning' : 'neutral'}
                testId="farm-inputs-alerts"
              />
              <StatCard
                label={c.inputsStatOut}
                value={outOfStock}
                hint={c.inputsStatOutHint}
                tone={outOfStock > 0 ? 'danger' : 'neutral'}
                testId="farm-inputs-out"
              />
              <StatCard label={c.inputsStatRegulated} value={regulated} hint={c.inputsStatRegulatedHint} testId="farm-inputs-regulated" />
            </div>

            <Section title={c.inputListTitle} description={c.inputListDesc} testId="farm-input-list">
              <DataTable
                columns={[
                  { key: 'name', label: c.colInput },
                  { key: 'category', label: c.colCategory },
                  { key: 'available', label: c.colAvailable, align: 'right' },
                  { key: 'threshold', label: c.colThreshold, align: 'right' },
                  { key: 'below', label: c.colBelowThreshold },
                ]}
                rows={inputs.map((input) => ({
                  key: String(input.id),
                  cells: {
                    name: input.name,
                    category: input.category ?? '—',
                    available: formatQuantity(input.available_quantity, input.unit),
                    threshold: input.alert_threshold !== null ? formatQuantity(input.alert_threshold, input.unit) : c.thresholdNone,
                    // `null` = aucun seuil défini : on ne prétend pas « non ».
                    below:
                      input.is_below_threshold === null ? (
                        <span className="text-slate-400">—</span>
                      ) : input.is_below_threshold ? (
                        <Badge tone="warning">{c.yes}</Badge>
                      ) : (
                        <Badge tone="success">{c.no}</Badge>
                      ),
                  },
                }))}
                emptyMessage={c.emptyInputs}
                testId="farm-input-table"
              />
            </Section>

            <Section title={c.alertsTitle} description={c.alertsDesc} testId="farm-input-alerts-list">
              <DataTable
                columns={[
                  { key: 'name', label: c.colAlertInput },
                  { key: 'available', label: c.colAlertAvailable, align: 'right' },
                  { key: 'threshold', label: c.colAlertThreshold, align: 'right' },
                  { key: 'state', label: c.colAlertState },
                ]}
                rows={alerts.map((alert) => ({
                  key: String(alert.farm_input_id),
                  cells: {
                    name: alert.name,
                    available: formatQuantity(alert.available, alert.unit),
                    threshold: formatQuantity(alert.alert_threshold, alert.unit),
                    state: alert.is_out_of_stock ? (
                      <Badge tone="danger">{c.alertOutOfStock}</Badge>
                    ) : (
                      <Badge tone="warning">{c.alertLow}</Badge>
                    ),
                  },
                }))}
                emptyMessage={c.emptyAlerts}
                testId="farm-input-alerts-table"
              />
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
