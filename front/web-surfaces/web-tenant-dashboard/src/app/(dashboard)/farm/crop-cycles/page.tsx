'use client';

/**
 * Farm OS — cycles culturaux par parcelle.
 *
 * La liste des parcelles elle-même n'est PAS reprise ici : `operations/page.tsx`
 * (FARM-UI-03, #10258) l'affiche déjà avec sa surface et sa provenance
 * (`declared` / `measured`). Cette surface ne couvre que ce qui manquait
 * réellement au web : `GET /farm/crop-cycles`.
 *
 * Formes de réponse copiées de `CropCycleController::payload` — aucun champ
 * deviné. `is_closed` vient du serveur (`CropCycle::CLOSED_STATUSES`), le web
 * ne rejoue pas la règle.
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`
 * (garde CI PA2-I18N-014).
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import { Sprout } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { farmCopy } from '@/lib/i18n/farm';
import { Badge, DataTable, ErrorBanner, LoadingState, Section, StatCard } from '../_components/farm-ui';
import { formatDate, formatQuantity } from '../_lib/farm-api';
import { fetchFarmCropCycles, type FarmCropCycle } from '../_lib/farm-api-extra';

export default function FarmCropCyclesPage() {
  const c = farmCopy(getPreferredLocale());
  const [cycles, setCycles] = useState<FarmCropCycle[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setCycles(await fetchFarmCropCycles());
    } catch {
      setError(c.cyclesErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  const stats = useMemo(
    () => ({
      open: cycles.filter((cycle) => !cycle.is_closed).length,
      closed: cycles.filter((cycle) => cycle.is_closed).length,
    }),
    [cycles],
  );

  // On prefere la recolte reelle, puis la prevision : jamais l'une presentee
  // comme l'autre.
  const yieldLabel = (cycle: FarmCropCycle): string => {
    if (cycle.actual_yield !== null) {
      return formatQuantity(cycle.actual_yield.value, cycle.actual_yield.unit);
    }
    if (cycle.expected_yield !== null) {
      return formatQuantity(cycle.expected_yield.value, cycle.expected_yield.unit);
    }
    return '—';
  };

  return (
    <ModulePageShell
      title={c.cyclesTitle}
      subtitle={c.cyclesDesc}
      icon={Sprout}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          {c.back}
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.loading} />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2">
              <StatCard
                label={c.cyclesStatOpen}
                value={stats.open}
                hint={c.cyclesDesc}
                tone="info"
                testId="farm-cycles-open"
              />
              <StatCard
                label={c.cyclesStatClosed}
                value={stats.closed}
                hint={c.cyclesDesc}
                testId="farm-cycles-closed"
              />
            </div>

            <Section title={c.cyclesTitle} description={c.cyclesDesc} testId="farm-cycle-list">
              <DataTable
                columns={[
                  { key: 'crop', label: c.colCrop },
                  { key: 'variety', label: c.colVariety },
                  { key: 'planted', label: c.colPlanted },
                  { key: 'expected', label: c.colExpectedHarvest },
                  { key: 'yield', label: c.colYield, align: 'right' },
                  { key: 'status', label: c.colCycleStatus },
                ]}
                rows={cycles.map((cycle) => ({
                  key: String(cycle.id),
                  cells: {
                    crop: cycle.crop_code ?? '—',
                    variety: cycle.crop_variety ?? '—',
                    planted: formatDate(cycle.actual_sowing_on ?? cycle.planned_sowing_on),
                    expected: formatDate(cycle.actual_harvest_on ?? cycle.planned_harvest_on),
                    yield: yieldLabel(cycle),
                    status: cycle.is_closed ? (
                      <Badge tone="neutral">{cycle.status ?? '—'}</Badge>
                    ) : (
                      <Badge tone="success">{cycle.status ?? '—'}</Badge>
                    ),
                  },
                }))}
                emptyMessage={c.emptyCycles}
                testId="farm-cycle-table"
              />
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
