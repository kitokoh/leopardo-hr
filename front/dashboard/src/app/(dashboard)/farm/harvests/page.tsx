'use client';

/**
 * FARM-UI-08 — page récoltes et stockage.
 *
 * Adossée aux routes livrées `GET /farm/harvests/lots`,
 * `GET /farm/harvests/locations` et `GET /farm/harvests/summary`.
 *
 * Exigences d'honnêteté reprises du backend
 * (`FarmHarvestController::lotPayload` / `locationPayload` / `summary`) :
 *  - la quantité récoltée est FIGÉE (référence de traçabilité) ; seule la
 *    quantité restante évolue ;
 *  - une capacité de stockage inconnue reste `null`, jamais estimée ;
 *  - les pertes sont lues du journal, pas recalculées ici.
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { Warehouse } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { farmCopy } from '@/lib/i18n/farm';
import { Badge, DataTable, ErrorBanner, LoadingState, Section, StatCard } from '../_components/farm-ui';
import { formatDate, formatQuantity } from '../_lib/farm-api';
import {
  fetchFarmHarvestLots,
  fetchFarmHarvestSummary,
  fetchFarmStorageLocations,
  type FarmHarvestLot,
  type FarmHarvestSummary,
  type FarmStorageLocation,
} from '../_lib/farm-api-extra';

export default function FarmHarvestPage() {
  const c = farmCopy(getPreferredLocale());
  const [lots, setLots] = useState<FarmHarvestLot[]>([]);
  const [locations, setLocations] = useState<FarmStorageLocation[]>([]);
  const [summary, setSummary] = useState<FarmHarvestSummary | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [lotList, locationList, summaryData] = await Promise.all([
        fetchFarmHarvestLots(),
        fetchFarmStorageLocations(),
        fetchFarmHarvestSummary(),
      ]);
      setLots(lotList);
      setLocations(locationList);
      setSummary(summaryData);
      if (lotList.length === 0 && locationList.length === 0 && summaryData === null) {
        setError(c.harvestErrorLoad);
      }
    } catch {
      setError(c.harvestErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  // Somme des quantités restantes, par unité : aucune conversion implicite.
  const remainingByUnit = new Map<string, number>();
  for (const lot of lots) {
    const unit = lot.unit ?? '—';
    remainingByUnit.set(unit, (remainingByUnit.get(unit) ?? 0) + (Number(lot.quantity_remaining) || 0));
  }
  const remainingLabel =
    remainingByUnit.size === 0
      ? '—'
      : Array.from(remainingByUnit.entries())
          .map(([unit, value]) => formatQuantity(value, unit))
          .join(' · ');

  const losses = summary?.losses ?? [];

  return (
    <ModulePageShell
      title={c.harvestPageTitle}
      subtitle={c.harvestPageSubtitle}
      icon={Warehouse}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          {c.back}
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.harvestLoading} />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard label={c.harvestStatLots} value={lots.length} hint={c.harvestStatLotsHint} tone="info" testId="farm-harvest-lots" />
              <StatCard label={c.harvestStatRemaining} value={remainingLabel} hint={c.harvestStatRemainingHint} tone="success" testId="farm-harvest-remaining" />
              <StatCard label={c.harvestStatLocations} value={locations.length} hint={c.harvestStatLocationsHint} testId="farm-harvest-locations" />
              <StatCard
                label={c.harvestStatLosses}
                value={losses.length}
                hint={c.harvestStatLossesHint}
                tone={losses.length > 0 ? 'warning' : 'neutral'}
                testId="farm-harvest-losses"
              />
            </div>

            <Section title={c.harvestLotsTitle} description={c.harvestLotsDesc} testId="farm-harvest-lot-list">
              <DataTable
                columns={[
                  { key: 'code', label: c.colLotCode },
                  { key: 'crop', label: c.colHarvestCrop },
                  { key: 'harvested', label: c.colHarvested, align: 'right' },
                  { key: 'remaining', label: c.colRemaining, align: 'right' },
                  { key: 'quality', label: c.colQuality },
                  { key: 'status', label: c.colHarvestStatus },
                ]}
                rows={lots.map((lot) => ({
                  key: String(lot.id),
                  cells: {
                    code: lot.lot_code,
                    crop: lot.crop_name ?? '—',
                    harvested: formatQuantity(lot.quantity_harvested, lot.unit),
                    remaining: formatQuantity(lot.quantity_remaining, lot.unit),
                    quality: lot.quality_grade ?? '—',
                    status: lot.status ?? '—',
                  },
                }))}
                emptyMessage={c.emptyHarvestLots}
                testId="farm-harvest-lot-table"
              />
            </Section>

            <Section title={c.storageTitle} description={c.storageDesc} testId="farm-storage-list">
              <DataTable
                columns={[
                  { key: 'name', label: c.colLocation },
                  { key: 'type', label: c.colLocationType },
                  { key: 'capacity', label: c.colCapacity, align: 'right' },
                ]}
                rows={locations.map((location) => ({
                  key: String(location.id),
                  cells: {
                    name: location.name,
                    type: location.location_type ?? '—',
                    // Capacité inconnue : on l'écrit, on n'estime pas.
                    capacity:
                      location.capacity !== null
                        ? formatQuantity(location.capacity, location.capacity_unit)
                        : c.capacityUnknown,
                  },
                }))}
                emptyMessage={c.emptyStorage}
                testId="farm-storage-table"
              />
            </Section>

            {summary && summary.remaining_by_crop.length > 0 ? (
              <Section title={c.harvestStatRemaining} testId="farm-harvest-summary">
                <ul className="space-y-2 text-sm">
                  {summary.remaining_by_crop.map((row) => (
                    <li key={`${row.crop}-${row.unit}`} className="flex items-center justify-between gap-3">
                      <span className="text-slate-700">{row.crop}</span>
                      <span className="font-semibold tabular-nums text-slate-900">
                        {formatQuantity(row.remaining, row.unit)}
                      </span>
                    </li>
                  ))}
                </ul>
              </Section>
            ) : null}

            {losses.length > 0 ? (
              <Section title={c.harvestStatLosses} testId="farm-harvest-loss-list">
                <ul className="space-y-2 text-sm">
                  {losses.map((loss, index) => (
                    <li key={`${loss.crop ?? 'loss'}-${index}`} className="flex items-center justify-between gap-3">
                      <span className="text-slate-700">{loss.crop ?? '—'}</span>
                      <span className="flex items-center gap-2">
                        <Badge tone="warning">{loss.reason ?? '—'}</Badge>
                        <span className="font-semibold tabular-nums text-slate-900">
                          {formatQuantity(loss.quantity ?? null, loss.unit ?? null)}
                        </span>
                      </span>
                    </li>
                  ))}
                </ul>
              </Section>
            ) : null}

            <p className="text-xs text-slate-400">{formatDate(lots[0]?.harvested_at ?? null)}</p>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
