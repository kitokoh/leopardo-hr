'use client';

/**
 * FARM-UI-03 (#10258) — page parcelles et opérations agricoles.
 *
 * Adossée à `GET /farm/parcels`, `GET /farm/operations`,
 * `GET /farm/operations/today` et `GET /farm/operations/late`.
 *
 * Exigences d'honnêteté :
 *  - une superficie `declared` n'est JAMAIS présentée comme mesurée ;
 *  - la carte n'est proposée que si une géométrie existe réellement ;
 *  - page en LECTURE SEULE assumée : aucune écriture n'est faite ici.
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { AlertTriangle, ClipboardList, MapPin, Ruler } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale, type AppLocale } from '@/lib/i18n';
import { farmCopy, farmOperationTypeLabel } from '@/lib/i18n/farm';
import { Badge, DataTable, ErrorBanner, LoadingState, Section, StatCard } from '../_components/farm-ui';
import {
  fetchFarmOperations,
  fetchFarmOperationsLate,
  fetchFarmOperationsToday,
  fetchFarmParcels,
  formatDate,
  formatQuantity,
  type FarmOperation,
  type FarmParcel,
} from '../_lib/farm-api';

/** Ton du badge selon le statut de l'opération (machine à états fermée). */
function statusTone(status: string | null): 'neutral' | 'info' | 'success' | 'warning' | 'danger' {
  switch (status) {
    case 'done':
      return 'success';
    case 'in_progress':
      return 'info';
    case 'planned':
      return 'neutral';
    case 'skipped':
      return 'warning';
    case 'cancelled':
      return 'danger';
    default:
      return 'neutral';
  }
}

export default function FarmOperationsPage() {
  const locale: AppLocale = getPreferredLocale();
  const c = farmCopy(locale);
  const [parcels, setParcels] = useState<FarmParcel[]>([]);
  const [operations, setOperations] = useState<FarmOperation[]>([]);
  const [today, setToday] = useState<FarmOperation[]>([]);
  const [late, setLate] = useState<FarmOperation[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [parcelList, operationList, todayList, lateList] = await Promise.all([
        fetchFarmParcels(),
        fetchFarmOperations(),
        fetchFarmOperationsToday(),
        fetchFarmOperationsLate(),
      ]);
      setParcels(parcelList);
      setOperations(operationList);
      setToday(todayList);
      setLate(lateList);
      if (parcelList.length === 0 && operationList.length === 0) {
        setError(c.opsErrorUnavailable);
      }
    } catch {
      setError(c.opsErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  const measuredCount = parcels.filter((parcel) => parcel.area?.source === 'measured').length;
  const declaredCount = parcels.filter((parcel) => parcel.area?.source === 'declared').length;

  return (
    <ModulePageShell
      title={c.opsPageTitle}
      subtitle={c.opsPageSubtitle}
      icon={MapPin}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          {c.back}
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.opsLoading} />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard label={c.opsStatParcels} value={parcels.length} hint={c.opsStatParcelsHint} tone="info" testId="farm-ops-parcels" />
              <StatCard label={c.opsStatToday} value={today.length} hint={c.opsStatTodayHint} testId="farm-ops-today" />
              <StatCard
                label={c.opsStatLate}
                value={late.length}
                hint={c.opsStatLateHint}
                tone={late.length > 0 ? 'danger' : 'neutral'}
                testId="farm-ops-late"
              />
              <StatCard label={c.opsStatTotal} value={operations.length} hint={c.opsStatTotalHint} testId="farm-ops-total" />
            </div>

            <Section title={c.opsParcelsTitle} description={c.opsParcelsDesc} testId="farm-ops-parcel-list">
              <div className="mb-3 flex flex-wrap gap-2">
                <Badge tone="neutral">{c.declaredCount(declaredCount)}</Badge>
                <Badge tone="success">{c.measuredCount(measuredCount)}</Badge>
              </div>
              <DataTable
                columns={[
                  { key: 'name', label: c.colParcel },
                  { key: 'status', label: c.colStatus },
                  { key: 'soil', label: c.colSoil },
                  { key: 'irrigation', label: c.colIrrigation },
                  { key: 'area', label: c.colArea, align: 'right' },
                  { key: 'source', label: c.colSource },
                  { key: 'map', label: c.colMap },
                ]}
                rows={parcels.map((parcel) => ({
                  key: String(parcel.id),
                  cells: {
                    name: (
                      <span className="font-semibold text-slate-900">
                        {parcel.name}
                        {parcel.reference ? <span className="ml-2 text-xs text-slate-400">{parcel.reference}</span> : null}
                      </span>
                    ),
                    status: parcel.status ?? '—',
                    soil: parcel.soil_type ?? '—',
                    irrigation: parcel.irrigation_type ?? '—',
                    area: parcel.area ? (
                      <span className="inline-flex items-center gap-1 font-semibold tabular-nums">
                        <Ruler className="h-3.5 w-3.5 text-slate-400" />
                        {formatQuantity(parcel.area.value, parcel.area.unit)}
                      </span>
                    ) : (
                      '—'
                    ),
                    source:
                      parcel.area?.source === 'measured' ? (
                        <Badge tone="success">{c.sourceMeasured}</Badge>
                      ) : parcel.area?.source === 'declared' ? (
                        <Badge tone="warning">{c.sourceDeclared}</Badge>
                      ) : (
                        '—'
                      ),
                    map: parcel.geometry_available ? (
                      <Badge tone="info">{c.mapAvailable}</Badge>
                    ) : (
                      <span className="text-xs text-slate-400">{c.mapMissing}</span>
                    ),
                  },
                }))}
                emptyMessage={c.emptyParcels}
                testId="farm-ops-parcels-table"
              />
            </Section>

            <Section title={c.lateTitle} description={c.lateDesc} testId="farm-ops-late-list">
              {late.length === 0 ? (
                <p className="flex items-center gap-2 text-sm text-slate-500">
                  <ClipboardList className="h-4 w-4 text-emerald-600" />
                  {c.noLate}
                </p>
              ) : (
                <ul className="divide-y divide-slate-100 text-sm">
                  {late.map((operation) => (
                    <li key={String(operation.id)} className="flex flex-wrap items-center justify-between gap-2 py-2">
                      <span className="flex items-center gap-2 font-semibold text-rose-700">
                        <AlertTriangle className="h-4 w-4" />
                        {operation.title}
                      </span>
                      <span className="text-xs text-slate-500">
                        {farmOperationTypeLabel(locale, operation.op_type)} ·{' '}
                        {c.latePlanned(formatDate(operation.planned_start_at))}
                      </span>
                    </li>
                  ))}
                </ul>
              )}
            </Section>

            <Section title={c.allOpsTitle} description={c.allOpsDesc} testId="farm-ops-list">
              <DataTable
                columns={[
                  { key: 'title', label: c.colIntervention },
                  { key: 'type', label: c.colType },
                  { key: 'status', label: c.colStatus },
                  { key: 'priority', label: c.colPriority },
                  { key: 'planned', label: c.colPlanned },
                ]}
                rows={operations.map((operation) => ({
                  key: String(operation.id),
                  cells: {
                    title: <span className="font-semibold text-slate-900">{operation.title}</span>,
                    type: farmOperationTypeLabel(locale, operation.op_type),
                    status: operation.status ? (
                      <Badge tone={statusTone(operation.status)}>{operation.status}</Badge>
                    ) : (
                      '—'
                    ),
                    priority: operation.priority ?? '—',
                    planned: formatDate(operation.planned_start_at),
                  },
                }))}
                emptyMessage={c.emptyOps}
                testId="farm-ops-table"
              />
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
