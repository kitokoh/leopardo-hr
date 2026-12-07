'use client';

/**
 * FARM-UI-05 — page parcelles et cycles culturaux.
 *
 * Adossée aux routes livrées `GET /farm/parcels` et `GET /farm/crop-cycles`.
 *
 * Exigences d'honnêteté reprises du backend (`ParcelController::payload`) :
 *  - une surface porte TOUJOURS sa provenance (`declared` / `measured`) ;
 *  - une surface absente reste vide, jamais 0 ;
 *  - la carte n'est annoncée que si une géométrie existe réellement.
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`
 * (garde CI PA2-I18N-014).
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { MapPin, Sprout } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { farmCopy } from '@/lib/i18n/farm';
import { Badge, DataTable, ErrorBanner, LoadingState, Section, StatCard } from '../_components/farm-ui';
import { formatDate, formatQuantity } from '../_lib/farm-api';
import {
  fetchFarmCropCycles,
  fetchFarmParcelList,
  type FarmCropCycle,
  type FarmParcelDetail,
} from '../_lib/farm-api-extra';

export default function FarmParcelsPage() {
  const c = farmCopy(getPreferredLocale());
  const [parcels, setParcels] = useState<FarmParcelDetail[]>([]);
  const [cycles, setCycles] = useState<FarmCropCycle[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [parcelList, cycleList] = await Promise.all([fetchFarmParcelList(), fetchFarmCropCycles()]);
      setParcels(parcelList);
      setCycles(cycleList);
      if (parcelList.length === 0 && cycleList.length === 0) {
        setError(c.parcelsErrorLoad);
      }
    } catch {
      setError(c.parcelsErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  // Somme des surfaces CONNUES uniquement : une surface absente n'est pas 0.
  const knownAreas = parcels.filter((parcel) => parcel.area !== null);
  const totalArea = knownAreas.reduce((sum, parcel) => sum + (Number(parcel.area?.value) || 0), 0);
  const areaUnit = knownAreas[0]?.area?.unit ?? null;
  const openCycles = cycles.filter((cycle) => cycle.closed_on === null).length;
  const mapped = parcels.filter((parcel) => parcel.geometry_available).length;

  const areaSourceLabel = (source: string): string => {
    if (source === 'measured') {
      return c.areaSourceMeasured;
    }
    if (source === 'declared') {
      return c.areaSourceDeclared;
    }
    return source;
  };

  return (
    <ModulePageShell
      title={c.parcelsPageTitle}
      subtitle={c.parcelsPageSubtitle}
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
          <LoadingState label={c.parcelsLoading} />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard label={c.parcelsStatTotal} value={parcels.length} hint={c.parcelsStatTotalHint} tone="info" testId="farm-parcels-total" />
              <StatCard
                label={c.parcelsStatArea}
                value={knownAreas.length > 0 ? formatQuantity(totalArea, areaUnit) : '—'}
                hint={c.parcelsStatAreaHint}
                tone="success"
                testId="farm-parcels-area"
              />
              <StatCard label={c.parcelsStatCycles} value={openCycles} hint={c.parcelsStatCyclesHint} testId="farm-parcels-cycles" />
              <StatCard label={c.parcelsStatMapped} value={mapped} hint={c.parcelsStatMappedHint} testId="farm-parcels-mapped" />
            </div>

            <Section title={c.parcelListTitle} description={c.parcelListDesc} testId="farm-parcel-list">
              <DataTable
                columns={[
                  { key: 'name', label: c.colParcelName },
                  { key: 'area', label: c.colParcelArea, align: 'right' },
                  { key: 'source', label: c.colAreaSource },
                  { key: 'soil', label: c.colParcelSoil },
                  { key: 'irrigation', label: c.colParcelIrrigation },
                  { key: 'status', label: c.colParcelStatus },
                ]}
                rows={parcels.map((parcel) => ({
                  key: String(parcel.id),
                  cells: {
                    name: parcel.name,
                    area: parcel.area ? formatQuantity(parcel.area.value, parcel.area.unit) : c.areaUnknown,
                    source: parcel.area ? <Badge tone="info">{areaSourceLabel(parcel.area.source)}</Badge> : '—',
                    soil: parcel.soil_type ?? '—',
                    irrigation: parcel.irrigation_type ?? '—',
                    status: parcel.status ?? '—',
                  },
                }))}
                emptyMessage={c.emptyParcelList}
                testId="farm-parcel-table"
              />
            </Section>

            <Section title={c.cyclesTitle} description={c.cyclesDesc} testId="farm-cycle-list">
              <DataTable
                columns={[
                  { key: 'crop', label: c.colCrop },
                  { key: 'variety', label: c.colVariety },
                  { key: 'planted', label: c.colPlanted },
                  { key: 'expected', label: c.colExpectedHarvest },
                  { key: 'status', label: c.colCycleStatus },
                ]}
                rows={cycles.map((cycle) => ({
                  key: String(cycle.id),
                  cells: {
                    crop: cycle.crop_name ?? '—',
                    variety: cycle.variety ?? '—',
                    planted: formatDate(cycle.planted_on),
                    expected: formatDate(cycle.expected_harvest_on),
                    status: cycle.closed_on ? <Badge tone="neutral">{cycle.status ?? '—'}</Badge> : <Badge tone="success">{cycle.status ?? '—'}</Badge>,
                  },
                }))}
                emptyMessage={c.emptyCycles}
                testId="farm-cycle-table"
              />
            </Section>

            <p className="flex items-center gap-2 text-xs text-slate-400">
              <Sprout className="h-3.5 w-3.5" />
              {c.parcelsStatAreaHint}
            </p>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
