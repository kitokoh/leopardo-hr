'use client';

/**
 * FARM-UI-01 (#10256) — hub `/farm` : cockpit du responsable d'exploitation.
 *
 * Constat : le backend Farm OS (`/api/v1/farm/*`, gate `module.farm_os`) est
 * livré (élevage, parcelles, opérations, intrants, matériel, récoltes, finance,
 * catalogue d'outils) mais AUCUNE surface web n'existait — un éleveur qui
 * activait la solution arrivait sur un espace sans porte d'entrée.
 *
 * Ce hub reprend le modèle du cockpit station-service (FUEL-MGR) : chaque
 * indicateur est un LIEN vers la surface qui permet d'agir, et chaque section
 * n'apparaît que si la capacité correspondante est réellement activée côté
 * serveur. Aucune donnée n'est inventée : un endpoint en échec affiche un état
 * vide honnête.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import {
  AlertTriangle,
  Beef,
  CalendarClock,
  ClipboardList,
  MapPin,
  PackageSearch,
  Sprout,
  UsersRound,
  Wallet,
} from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { Badge, ErrorBanner, LoadingState, Section, StatCard } from './_components/farm-ui';
import {
  fetchFarmDashboard,
  formatAmount,
  formatQuantity,
  type FarmDashboard,
} from './_lib/farm-api';

export default function FarmHubPage() {
  const [dashboard, setDashboard] = useState<FarmDashboard | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const data = await fetchFarmDashboard();
      if (data === null) {
        setError('Le tableau de bord de l’exploitation est indisponible. Vérifiez que la solution Farm OS est activée pour votre entreprise.');
      }
      setDashboard(data);
    } catch {
      setError('Impossible de charger le tableau de bord de l’exploitation.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const sections = dashboard?.sections ?? {};
  const livestock = sections.livestock;
  const harvest = sections.harvest_stock;
  const finance = sections.finance;
  const todayOps = sections.today_operations;
  const lateOps = sections.late_operations;
  const parcels = sections.parcels;
  const inputs = sections.inputs_to_reorder;
  const equipment = sections.equipment_maintenance_due;
  const pendingSync = sections.pending_sync;

  return (
    <ModulePageShell
      title="Exploitation agricole"
      subtitle="Élevage, parcelles, travaux et résultats — en un seul endroit"
      icon={Sprout}
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label="Chargement de l’exploitation…" />
        ) : (
          <>
            {dashboard?.empty_state && dashboard.empty_state.code !== 'ready' ? (
              <div className="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <p className="font-bold">Votre exploitation n’est pas encore configurée.</p>
                <p className="mt-1">
                  {dashboard.empty_state.code === 'create_first_site'
                    ? 'Commencez par créer votre exploitation (site), puis vos parcelles et vos lots d’élevage.'
                    : 'Créez votre première parcelle pour planifier vos travaux.'}
                </p>
              </div>
            ) : null}

            {/* ── Compteurs actionnables ───────────────────────────────── */}
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard
                label="Effectif présent"
                value={livestock ? livestock.present_head : '—'}
                hint={livestock ? `${livestock.batches} lot(s) d’élevage` : 'Élevage non activé'}
                href="/farm/livestock"
                tone="success"
                testId="farm-stat-head"
              />
              <StatCard
                label="Travaux aujourd’hui"
                value={todayOps?.count ?? 0}
                hint="Interventions planifiées"
                href="/farm/operations"
                tone="info"
                testId="farm-stat-today"
              />
              <StatCard
                label="Travaux en retard"
                value={lateOps?.count ?? 0}
                hint="À replanifier ou clôturer"
                href="/farm/operations"
                tone={(lateOps?.count ?? 0) > 0 ? 'danger' : 'neutral'}
                testId="farm-stat-late"
              />
              <StatCard
                label="Alertes sanitaires"
                value={livestock ? livestock.health_reminders_due : '—'}
                hint="Échéances de soins dépassées"
                href="/farm/livestock"
                tone={(livestock?.health_reminders_due ?? 0) > 0 ? 'warning' : 'neutral'}
                testId="farm-stat-health"
              />
            </div>

            {/* ── Élevage ──────────────────────────────────────────────── */}
            {livestock ? (
              <Section
                title="Élevage"
                description="Effectif tenu par le journal d’événements — jamais saisi à la main."
                actions={
                  <Link href="/farm/livestock" className="text-sm font-bold text-emerald-700 hover:underline">
                    Ouvrir l’élevage →
                  </Link>
                }
                testId="farm-section-livestock"
              >
                {livestock.state === 'no_herd_recorded' ? (
                  <p className="text-sm text-slate-500">
                    Aucun cheptel enregistré. Créez un lot d’élevage pour suivre vos effectifs, naissances et soins.
                  </p>
                ) : (
                  <div className="space-y-3">
                    <div className="flex flex-wrap gap-2">
                      <Badge tone="success">{livestock.present_head} tête(s) présente(s)</Badge>
                      <Badge tone="info">{livestock.batches} lot(s)</Badge>
                      {livestock.health_reminders_due > 0 ? (
                        <Badge tone="warning">{livestock.health_reminders_due} soin(s) à faire</Badge>
                      ) : null}
                    </div>
                    {livestock.items.length > 0 ? (
                      <ul className="divide-y divide-slate-100 text-sm">
                        {livestock.items.map((item, index) => (
                          <li key={`${item.title}-${index}`} className="flex items-center justify-between gap-3 py-2">
                            <span className="flex items-center gap-2 text-slate-700">
                              <AlertTriangle className="h-4 w-4 text-amber-500" />
                              {item.title}
                            </span>
                            <span className="text-xs font-semibold text-slate-500">{item.event_type}</span>
                          </li>
                        ))}
                      </ul>
                    ) : null}
                  </div>
                )}
              </Section>
            ) : null}

            {/* ── Parcelles et travaux ─────────────────────────────────── */}
            <div className="grid gap-4 lg:grid-cols-2">
              <Section
                title="Parcelles"
                description="Superficies déclarées ou mesurées — la provenance est toujours affichée."
                actions={
                  <Link href="/farm/operations" className="text-sm font-bold text-emerald-700 hover:underline">
                    Voir les parcelles →
                  </Link>
                }
                testId="farm-section-parcels"
              >
                <div className="flex flex-wrap items-center gap-3">
                  <span className="inline-flex items-center gap-2 text-sm text-slate-700">
                    <MapPin className="h-4 w-4 text-emerald-600" />
                    {parcels?.total ?? 0} parcelle(s)
                  </span>
                  {parcels ? <Badge tone="success">{parcels.active} active(s)</Badge> : null}
                  {parcels && parcels.with_geometry > 0 ? (
                    <Badge tone="info">{parcels.with_geometry} avec carte</Badge>
                  ) : null}
                </div>
              </Section>

              <Section
                title="À réapprovisionner"
                description="Intrants sous leur seuil d’alerte."
                testId="farm-section-inputs"
              >
                {inputs && inputs.count > 0 ? (
                  <ul className="space-y-2 text-sm">
                    {(inputs.items ?? []).slice(0, 5).map((item, index) => (
                      <li key={`${item.name}-${index}`} className="flex items-center justify-between gap-3">
                        <span className="flex items-center gap-2 text-slate-700">
                          <PackageSearch className="h-4 w-4 text-amber-500" />
                          {item.name ?? 'Intrant'}
                        </span>
                        <span className="text-xs font-semibold text-slate-500">
                          {formatQuantity(item.quantity, item.unit)}
                        </span>
                      </li>
                    ))}
                  </ul>
                ) : (
                  <p className="text-sm text-slate-500">Aucun intrant sous seuil.</p>
                )}
              </Section>
            </div>

            {/* ── Récoltes et finance ──────────────────────────────────── */}
            <div className="grid gap-4 lg:grid-cols-2">
              <Section title="Récoltes en stock" testId="farm-section-harvest">
                {harvest && harvest.open_lots > 0 ? (
                  <ul className="space-y-2 text-sm">
                    {harvest.remaining_by_crop.map((row) => (
                      <li key={`${row.crop}-${row.unit}`} className="flex items-center justify-between gap-3">
                        <span className="text-slate-700">{row.crop}</span>
                        <span className="font-semibold tabular-nums text-slate-900">
                          {formatQuantity(row.remaining, row.unit)}
                        </span>
                      </li>
                    ))}
                  </ul>
                ) : (
                  <p className="text-sm text-slate-500">Aucune récolte en stock.</p>
                )}
              </Section>

              <Section
                title="Résultat économique"
                description="Une marge calculée sur des données incomplètes n’est jamais présentée comme certaine."
                testId="farm-section-finance"
              >
                {finance ? (
                  <div className="space-y-2 text-sm">
                    <div className="flex items-center justify-between">
                      <span className="text-slate-600">Chiffre d’affaires enregistré</span>
                      <span className="font-semibold tabular-nums">{formatAmount(finance.revenue_recorded)}</span>
                    </div>
                    <div className="flex items-center justify-between">
                      <span className="text-slate-600">Coûts connus</span>
                      <span className="font-semibold tabular-nums">{formatAmount(finance.costs_real)}</span>
                    </div>
                    <div className="flex items-center justify-between">
                      <span className="text-slate-600">Marge estimée</span>
                      <span className="font-semibold tabular-nums">{formatAmount(finance.margin_estimated)}</span>
                    </div>
                    <div className="pt-1">
                      {finance.is_reliable ? (
                        <Badge tone="success">Données complètes</Badge>
                      ) : (
                        <Badge tone="warning">
                          Données incomplètes{finance.missing_inputs.length > 0 ? ` : ${finance.missing_inputs.join(', ')}` : ''}
                        </Badge>
                      )}
                    </div>
                  </div>
                ) : (
                  <p className="text-sm text-slate-500">Aucune donnée financière enregistrée.</p>
                )}
              </Section>
            </div>

            {/* ── Accès rapides ────────────────────────────────────────── */}
            <Section title="Accès rapides" testId="farm-section-shortcuts">
              <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Link href="/farm/livestock" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <Beef className="h-4 w-4 text-emerald-600" /> Élevage
                </Link>
                <Link href="/farm/operations" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <ClipboardList className="h-4 w-4 text-emerald-600" /> Parcelles & travaux
                </Link>
                <Link href="/farm/team" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <UsersRound className="h-4 w-4 text-emerald-600" /> Équipe & outils
                </Link>
                <Link href="/farm/team#catalogue" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <Wallet className="h-4 w-4 text-emerald-600" /> Mes logiciels
                </Link>
              </div>
            </Section>

            {/* ── Synchronisation hors ligne ───────────────────────────── */}
            {pendingSync && (pendingSync.pending > 0 || pendingSync.unresolved_conflicts > 0) ? (
              <Section title="Synchronisation terrain" testId="farm-section-sync">
                <div className="flex flex-wrap gap-2">
                  <Badge tone="info">{pendingSync.pending} en attente</Badge>
                  {pendingSync.unresolved_conflicts > 0 ? (
                    <Badge tone="danger">{pendingSync.unresolved_conflicts} conflit(s)</Badge>
                  ) : null}
                  {pendingSync.failed > 0 ? <Badge tone="warning">{pendingSync.failed} échec(s)</Badge> : null}
                </div>
              </Section>
            ) : null}

            {equipment && equipment.count > 0 ? (
              <Section title="Matériel à entretenir" testId="farm-section-equipment">
                <p className="flex items-center gap-2 text-sm text-slate-700">
                  <CalendarClock className="h-4 w-4 text-amber-500" />
                  {equipment.count} entretien(s) à planifier
                </p>
              </Section>
            ) : null}
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
