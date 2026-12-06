'use client';

/**
 * FARM-UI-02 (#10257) — page élevage : cheptel, lots, santé, productions.
 *
 * Adossée aux routes livrées `GET /farm/livestock/batches`,
 * `GET /farm/livestock/animals` et `GET /farm/livestock/summary`.
 *
 * Exigences d'honnêteté reprises du backend :
 *  - l'effectif présent découle du journal d'événements, jamais d'une saisie
 *    directe ni d'une estimation ;
 *  - aucun calcul de gestation, de dosage ni de délai d'attente n'est fait ici ;
 *  - les coûts sont séparés en connus / manquants.
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`
 * (garde CI PA2-I18N-014) : aucun littéral utilisateur dans ce fichier.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { Beef, HeartPulse, Milk, Users } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { farmCopy } from '@/lib/i18n/farm';
import { Badge, DataTable, ErrorBanner, LoadingState, Section, StatCard } from '../_components/farm-ui';
import {
  fetchFarmAnimals,
  fetchFarmLivestockBatches,
  fetchFarmLivestockSummary,
  formatAmount,
  formatDate,
  formatQuantity,
  type FarmAnimal,
  type FarmLivestockBatch,
  type FarmLivestockSummary,
} from '../_lib/farm-api';

/** `present_head_count_by_species` est une map espece → effectif. */
function speciesRows(summary: FarmLivestockSummary | null): Array<{ species: string; headCount: number }> {
  const raw = summary?.present_head_count_by_species;
  if (!raw) {
    return [];
  }
  return Object.entries(raw).map(([species, count]) => ({ species, headCount: Number(count) || 0 }));
}

export default function FarmLivestockPage() {
  const c = farmCopy(getPreferredLocale());
  const [batches, setBatches] = useState<FarmLivestockBatch[]>([]);
  const [animals, setAnimals] = useState<FarmAnimal[]>([]);
  const [summary, setSummary] = useState<FarmLivestockSummary | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [batchList, animalList, summaryData] = await Promise.all([
        fetchFarmLivestockBatches(),
        fetchFarmAnimals(),
        fetchFarmLivestockSummary(),
      ]);
      setBatches(batchList);
      setAnimals(animalList);
      setSummary(summaryData);
      if (batchList.length === 0 && summaryData === null) {
        setError(c.livestockErrorUnavailable);
      }
    } catch {
      setError(c.livestockErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  const totalHead = batches.reduce((sum, batch) => sum + (Number(batch.head_count) || 0), 0);
  const alerts = summary?.alerts ?? [];
  const bySpecies = speciesRows(summary);
  const costs = summary?.costs ?? null;

  return (
    <ModulePageShell
      title={c.livestockPageTitle}
      subtitle={c.livestockPageSubtitle}
      icon={Beef}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          {c.back}
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.livestockLoading} />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard label={c.livestockStatHead} value={totalHead} hint={c.livestockStatHeadHint} tone="success" testId="farm-livestock-head" />
              <StatCard label={c.livestockStatBatches} value={batches.length} hint={c.livestockStatBatchesHint} tone="info" testId="farm-livestock-batches" />
              <StatCard label={c.livestockStatAnimals} value={animals.length} hint={c.livestockStatAnimalsHint} testId="farm-livestock-animals" />
              <StatCard
                label={c.livestockStatAlerts}
                value={alerts.length}
                hint={c.livestockStatAlertsHint}
                tone={alerts.length > 0 ? 'warning' : 'neutral'}
                testId="farm-livestock-alerts"
              />
            </div>

            <Section title={c.batchesTitle} description={c.batchesDesc} testId="farm-livestock-batch-list">
              <DataTable
                columns={[
                  { key: 'name', label: c.colLot },
                  { key: 'species', label: c.colSpecies },
                  { key: 'breed', label: c.colBreed },
                  { key: 'head', label: c.colHead, align: 'right' },
                  { key: 'status', label: c.colStatus },
                  { key: 'started', label: c.colStart },
                ]}
                rows={batches.map((batch) => ({
                  key: String(batch.id),
                  cells: {
                    name: (
                      <span className="font-semibold text-slate-900">
                        {batch.name}
                        {batch.reference ? <span className="ml-2 text-xs text-slate-400">{batch.reference}</span> : null}
                      </span>
                    ),
                    species: batch.species ?? '—',
                    breed: batch.breed ?? '—',
                    head: <span className="font-bold tabular-nums">{batch.head_count}</span>,
                    status: batch.status ? <Badge tone={batch.status === 'active' ? 'success' : 'neutral'}>{batch.status}</Badge> : '—',
                    started: formatDate(batch.started_on),
                  },
                }))}
                emptyMessage={c.emptyBatches}
                testId="farm-livestock-batches-table"
              />
            </Section>

            <div className="grid gap-4 lg:grid-cols-2">
              <Section title={c.bySpeciesTitle} testId="farm-livestock-by-species">
                {bySpecies.length === 0 ? (
                  <p className="text-sm text-slate-500">{c.noHead}</p>
                ) : (
                  <ul className="space-y-2 text-sm">
                    {bySpecies.map((row) => (
                      <li key={row.species} className="flex items-center justify-between gap-3">
                        <span className="flex items-center gap-2 text-slate-700">
                          <Users className="h-4 w-4 text-emerald-600" />
                          {row.species}
                        </span>
                        <span className="font-bold tabular-nums text-slate-900">{row.headCount}</span>
                      </li>
                    ))}
                  </ul>
                )}
              </Section>

              <Section title={c.costsTitle} description={c.costsDesc} testId="farm-livestock-costs">
                <div className="space-y-2 text-sm">
                  <div className="flex items-center justify-between">
                    <span className="text-slate-600">{c.costFeed}</span>
                    <span className="font-semibold tabular-nums">{formatAmount(costs?.feed_known)}</span>
                  </div>
                  <div className="flex items-center justify-between">
                    <span className="text-slate-600">{c.costHealth}</span>
                    <span className="font-semibold tabular-nums">{formatAmount(costs?.health_known)}</span>
                  </div>
                  <div className="flex items-center justify-between border-t border-slate-100 pt-2">
                    <span className="font-bold text-slate-700">{c.costTotal}</span>
                    <span className="font-bold tabular-nums">{formatAmount(costs?.total_known)}</span>
                  </div>
                  <div className="pt-1">
                    {costs?.is_complete ? (
                      <Badge tone="success">{c.costsComplete}</Badge>
                    ) : (
                      <Badge tone="warning">
                        {c.costsMissing((costs?.feed_unknown_count ?? 0) + (costs?.health_unknown_count ?? 0))}
                      </Badge>
                    )}
                  </div>
                </div>
              </Section>
            </div>

            <Section title={c.healthTitle} description={c.healthDesc} testId="farm-livestock-health">
              {alerts.length === 0 ? (
                <p className="flex items-center gap-2 text-sm text-slate-500">
                  <HeartPulse className="h-4 w-4 text-emerald-600" />
                  {c.noHealth}
                </p>
              ) : (
                <ul className="divide-y divide-slate-100 text-sm">
                  {alerts.map((alert, index) => (
                    <li key={`${alert.title ?? 'alert'}-${index}`} className="flex items-center justify-between gap-3 py-2">
                      <span className="text-slate-700">{alert.title ?? c.careFallback}</span>
                      <span className="text-xs font-semibold text-slate-500">
                        {alert.kind} {alert.due_at ? `· ${formatDate(alert.due_at)}` : ''}
                      </span>
                    </li>
                  ))}
                </ul>
              )}
            </Section>

            <Section title={c.animalsTitle} description={c.animalsDesc} testId="farm-livestock-animal-list">
              <DataTable
                columns={[
                  { key: 'tag', label: c.colTag },
                  { key: 'name', label: c.colName },
                  { key: 'species', label: c.colSpecies },
                  { key: 'sex', label: c.colSex },
                  { key: 'status', label: c.colStatus },
                  { key: 'birth', label: c.colBirth },
                ]}
                rows={animals.map((animal) => ({
                  key: String(animal.id),
                  cells: {
                    tag: animal.tag_number ?? '—',
                    name: animal.name ?? '—',
                    species: animal.species ?? '—',
                    sex: animal.sex ?? '—',
                    status: animal.status ?? '—',
                    birth: formatDate(animal.birth_date),
                  },
                }))}
                emptyMessage={c.emptyAnimals}
                testId="farm-livestock-animals-table"
              />
            </Section>

            <Section title={c.productionTitle} testId="farm-livestock-production">
              {summary?.production && summary.production.length > 0 ? (
                <ul className="space-y-2 text-sm">
                  {summary.production.map((row) => (
                    <li key={`${row.production_type}-${row.unit}`} className="flex items-center justify-between gap-3">
                      <span className="flex items-center gap-2 text-slate-700">
                        <Milk className="h-4 w-4 text-emerald-600" />
                        {row.production_type}
                      </span>
                      <span className="font-semibold tabular-nums text-slate-900">
                        {formatQuantity(row.quantity, row.unit)}
                        <span className="ml-2 text-xs font-normal text-slate-400">{c.records(row.records)}</span>
                      </span>
                    </li>
                  ))}
                </ul>
              ) : (
                <p className="text-sm text-slate-500">{c.noProduction}</p>
              )}
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
