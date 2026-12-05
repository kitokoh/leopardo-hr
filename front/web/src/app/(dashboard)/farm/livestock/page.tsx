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
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { Beef, HeartPulse, Milk, Users } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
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
        setError('L’élevage est indisponible. Vérifiez que l’outil « Élevage » est activé pour votre exploitation.');
      }
    } catch {
      setError('Impossible de charger les données d’élevage.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const totalHead = batches.reduce((sum, batch) => sum + (Number(batch.head_count) || 0), 0);
  const alerts = summary?.alerts ?? [];
  const bySpecies = speciesRows(summary);
  const costs = summary?.costs ?? null;

  return (
    <ModulePageShell
      title="Élevage"
      subtitle="Cheptel, santé animale et productions déclarées"
      icon={Beef}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          ← Tableau de bord
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label="Chargement du cheptel…" />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard label="Effectif présent" value={totalHead} hint="Toutes espèces confondues" tone="success" testId="farm-livestock-head" />
              <StatCard label="Lots d’élevage" value={batches.length} hint="Regroupements suivis" tone="info" testId="farm-livestock-batches" />
              <StatCard label="Animaux identifiés" value={animals.length} hint="Boucles / identifiants" testId="farm-livestock-animals" />
              <StatCard
                label="Soins à faire"
                value={alerts.length}
                hint="Échéances sanitaires déclarées"
                tone={alerts.length > 0 ? 'warning' : 'neutral'}
                testId="farm-livestock-alerts"
              />
            </div>

            <Section
              title="Lots d’élevage"
              description="L’effectif présent est tenu par le journal d’événements (naissance, achat, sortie) — il n’est jamais saisi à la main."
              testId="farm-livestock-batch-list"
            >
              <DataTable
                columns={[
                  { key: 'name', label: 'Lot' },
                  { key: 'species', label: 'Espèce' },
                  { key: 'breed', label: 'Race' },
                  { key: 'head', label: 'Effectif', align: 'right' },
                  { key: 'status', label: 'Statut' },
                  { key: 'started', label: 'Début' },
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
                emptyMessage="Aucun lot d’élevage enregistré. Créez un lot pour commencer à suivre votre cheptel."
                testId="farm-livestock-batches-table"
              />
            </Section>

            <div className="grid gap-4 lg:grid-cols-2">
              <Section title="Effectif par espèce" testId="farm-livestock-by-species">
                {bySpecies.length === 0 ? (
                  <p className="text-sm text-slate-500">Aucun effectif déclaré.</p>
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

              <Section
                title="Coûts d’élevage"
                description="Coûts connus et coûts manquants sont séparés : une marge incomplète n’est jamais présentée comme certaine."
                testId="farm-livestock-costs"
              >
                <div className="space-y-2 text-sm">
                  <div className="flex items-center justify-between">
                    <span className="text-slate-600">Alimentation (coût connu)</span>
                    <span className="font-semibold tabular-nums">{formatAmount(costs?.feed_known)}</span>
                  </div>
                  <div className="flex items-center justify-between">
                    <span className="text-slate-600">Santé (coût connu)</span>
                    <span className="font-semibold tabular-nums">{formatAmount(costs?.health_known)}</span>
                  </div>
                  <div className="flex items-center justify-between border-t border-slate-100 pt-2">
                    <span className="font-bold text-slate-700">Total connu</span>
                    <span className="font-bold tabular-nums">{formatAmount(costs?.total_known)}</span>
                  </div>
                  <div className="pt-1">
                    {costs?.is_complete ? (
                      <Badge tone="success">Tous les coûts sont renseignés</Badge>
                    ) : (
                      <Badge tone="warning">
                        {`${(costs?.feed_unknown_count ?? 0) + (costs?.health_unknown_count ?? 0)} ligne(s) sans coût`}
                      </Badge>
                    )}
                  </div>
                </div>
              </Section>
            </div>

            <Section
              title="Échéances sanitaires"
              description="Ce que l’exploitant a déclaré — Farm OS ne remplace pas un vétérinaire et ne calcule aucun délai d’attente."
              testId="farm-livestock-health"
            >
              {alerts.length === 0 ? (
                <p className="flex items-center gap-2 text-sm text-slate-500">
                  <HeartPulse className="h-4 w-4 text-emerald-600" />
                  Aucune échéance sanitaire déclarée.
                </p>
              ) : (
                <ul className="divide-y divide-slate-100 text-sm">
                  {alerts.map((alert, index) => (
                    <li key={`${alert.title ?? 'alert'}-${index}`} className="flex items-center justify-between gap-3 py-2">
                      <span className="text-slate-700">{alert.title ?? 'Soin'}</span>
                      <span className="text-xs font-semibold text-slate-500">
                        {alert.kind} {alert.due_at ? `· ${formatDate(alert.due_at)}` : ''}
                      </span>
                    </li>
                  ))}
                </ul>
              )}
            </Section>

            <Section
              title="Animaux identifiés"
              description="Suivi individuel (boucle, nom, statut)."
              testId="farm-livestock-animal-list"
            >
              <DataTable
                columns={[
                  { key: 'tag', label: 'Boucle' },
                  { key: 'name', label: 'Nom' },
                  { key: 'species', label: 'Espèce' },
                  { key: 'sex', label: 'Sexe' },
                  { key: 'status', label: 'Statut' },
                  { key: 'birth', label: 'Naissance' },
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
                emptyMessage="Aucun animal identifié individuellement. Le suivi par lot reste disponible."
                testId="farm-livestock-animals-table"
              />
            </Section>

            <Section title="Productions déclarées" testId="farm-livestock-production">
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
                        <span className="ml-2 text-xs font-normal text-slate-400">{row.records} relevé(s)</span>
                      </span>
                    </li>
                  ))}
                </ul>
              ) : (
                <p className="text-sm text-slate-500">Aucune production déclarée (lait, œufs, laine, miel…).</p>
              )}
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
