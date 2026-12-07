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
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`.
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
  Settings2,
  Sprout,
  Tractor,
  UsersRound,
  Wallet,
  Warehouse,
} from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { farmCopy } from '@/lib/i18n/farm';
import { Badge, ErrorBanner, LoadingState, Section, StatCard } from './_components/farm-ui';
import {
  fetchFarmDashboard,
  formatAmount,
  formatQuantity,
  type FarmDashboard,
} from './_lib/farm-api';

export default function FarmHubPage() {
  const c = farmCopy(getPreferredLocale());
  const [dashboard, setDashboard] = useState<FarmDashboard | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const data = await fetchFarmDashboard();
      if (data === null) {
        setError(c.hubErrorUnavailable);
      }
      setDashboard(data);
    } catch {
      setError(c.hubErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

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
    <ModulePageShell title={c.hubTitle} subtitle={c.hubSubtitle} icon={Sprout}>
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.hubLoading} />
        ) : (
          <>
            {dashboard?.empty_state && dashboard.empty_state.code !== 'ready' ? (
              <div className="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <p className="font-bold">{c.notConfiguredTitle}</p>
                <p className="mt-1">
                  {dashboard.empty_state.code === 'create_first_site'
                    ? c.notConfiguredCreateSite
                    : c.notConfiguredCreateParcel}
                </p>
              </div>
            ) : null}

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard
                label={c.statHead}
                value={livestock ? livestock.present_head : '—'}
                hint={livestock ? c.statHeadHint(livestock.batches) : c.statHeadHintOff}
                href="/farm/livestock"
                tone="success"
                testId="farm-stat-head"
              />
              <StatCard
                label={c.statToday}
                value={todayOps?.count ?? 0}
                hint={c.statTodayHint}
                href="/farm/operations"
                tone="info"
                testId="farm-stat-today"
              />
              <StatCard
                label={c.statLate}
                value={lateOps?.count ?? 0}
                hint={c.statLateHint}
                href="/farm/operations"
                tone={(lateOps?.count ?? 0) > 0 ? 'danger' : 'neutral'}
                testId="farm-stat-late"
              />
              <StatCard
                label={c.statHealth}
                value={livestock ? livestock.health_reminders_due : '—'}
                hint={c.statHealthHint}
                href="/farm/livestock"
                tone={(livestock?.health_reminders_due ?? 0) > 0 ? 'warning' : 'neutral'}
                testId="farm-stat-health"
              />
            </div>

            {livestock ? (
              <Section
                title={c.livestockTitle}
                description={c.livestockDesc}
                actions={
                  <Link href="/farm/livestock" className="text-sm font-bold text-emerald-700 hover:underline">
                    {c.openLivestock}
                  </Link>
                }
                testId="farm-section-livestock"
              >
                {livestock.state === 'no_herd_recorded' ? (
                  <p className="text-sm text-slate-500">{c.noHerd}</p>
                ) : (
                  <div className="space-y-3">
                    <div className="flex flex-wrap gap-2">
                      <Badge tone="success">{c.headPresent(livestock.present_head)}</Badge>
                      <Badge tone="info">{c.batchCount(livestock.batches)}</Badge>
                      {livestock.health_reminders_due > 0 ? (
                        <Badge tone="warning">{c.careDue(livestock.health_reminders_due)}</Badge>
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

            <div className="grid gap-4 lg:grid-cols-2">
              <Section
                title={c.parcelsTitle}
                description={c.parcelsDesc}
                actions={
                  <Link href="/farm/operations" className="text-sm font-bold text-emerald-700 hover:underline">
                    {c.seeParcels}
                  </Link>
                }
                testId="farm-section-parcels"
              >
                <div className="flex flex-wrap items-center gap-3">
                  <span className="inline-flex items-center gap-2 text-sm text-slate-700">
                    <MapPin className="h-4 w-4 text-emerald-600" />
                    {c.parcelCount(parcels?.total ?? 0)}
                  </span>
                  {parcels ? <Badge tone="success">{c.activeCount(parcels.active)}</Badge> : null}
                  {parcels && parcels.with_geometry > 0 ? (
                    <Badge tone="info">{c.withMap(parcels.with_geometry)}</Badge>
                  ) : null}
                </div>
              </Section>

              <Section title={c.inputsTitle} description={c.inputsDesc} testId="farm-section-inputs">
                {inputs && inputs.count > 0 ? (
                  <ul className="space-y-2 text-sm">
                    {(inputs.items ?? []).slice(0, 5).map((item, index) => (
                      <li key={`${item.name}-${index}`} className="flex items-center justify-between gap-3">
                        <span className="flex items-center gap-2 text-slate-700">
                          <PackageSearch className="h-4 w-4 text-amber-500" />
                          {item.name ?? c.inputFallback}
                        </span>
                        <span className="text-xs font-semibold text-slate-500">
                          {formatQuantity(item.quantity, item.unit)}
                        </span>
                      </li>
                    ))}
                  </ul>
                ) : (
                  <p className="text-sm text-slate-500">{c.noInputs}</p>
                )}
              </Section>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
              <Section title={c.harvestTitle} testId="farm-section-harvest">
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
                  <p className="text-sm text-slate-500">{c.noHarvest}</p>
                )}
              </Section>

              <Section title={c.financeTitle} description={c.financeDesc} testId="farm-section-finance">
                {finance ? (
                  <div className="space-y-2 text-sm">
                    <div className="flex items-center justify-between">
                      <span className="text-slate-600">{c.revenue}</span>
                      <span className="font-semibold tabular-nums">{formatAmount(finance.revenue_recorded)}</span>
                    </div>
                    <div className="flex items-center justify-between">
                      <span className="text-slate-600">{c.costsKnown}</span>
                      <span className="font-semibold tabular-nums">{formatAmount(finance.costs_real)}</span>
                    </div>
                    <div className="flex items-center justify-between">
                      <span className="text-slate-600">{c.marginEstimated}</span>
                      <span className="font-semibold tabular-nums">{formatAmount(finance.margin_estimated)}</span>
                    </div>
                    <div className="pt-1">
                      {finance.is_reliable ? (
                        <Badge tone="success">{c.dataComplete}</Badge>
                      ) : finance.missing_inputs.length > 0 ? (
                        <Badge tone="warning">{c.dataIncompleteList(finance.missing_inputs.join(', '))}</Badge>
                      ) : (
                        <Badge tone="warning">{c.dataIncomplete}</Badge>
                      )}
                    </div>
                  </div>
                ) : (
                  <p className="text-sm text-slate-500">{c.noFinance}</p>
                )}
              </Section>
            </div>

            <Section title={c.shortcutsTitle} testId="farm-section-shortcuts">
              <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Link href="/farm/livestock" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <Beef className="h-4 w-4 text-emerald-600" /> {c.shortcutLivestock}
                </Link>
                <Link href="/farm/operations" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <ClipboardList className="h-4 w-4 text-emerald-600" /> {c.shortcutOps}
                </Link>
                <Link href="/farm/team" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <UsersRound className="h-4 w-4 text-emerald-600" /> {c.shortcutTeam}
                </Link>
                <Link href="/farm/team#catalogue" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <Wallet className="h-4 w-4 text-emerald-600" /> {c.shortcutSoftware}
                </Link>
                <Link href="/farm/parcels" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <MapPin className="h-4 w-4 text-emerald-600" /> {c.parcelsPageTitle}
                </Link>
                <Link href="/farm/inputs" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <PackageSearch className="h-4 w-4 text-emerald-600" /> {c.inputsPageTitle}
                </Link>
                <Link href="/farm/equipment" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <Tractor className="h-4 w-4 text-emerald-600" /> {c.equipmentPageTitle}
                </Link>
                <Link href="/farm/harvests" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <Warehouse className="h-4 w-4 text-emerald-600" /> {c.harvestPageTitle}
                </Link>
                <Link href="/farm/finance" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <Wallet className="h-4 w-4 text-emerald-600" /> {c.financePageTitle}
                </Link>
                <Link href="/farm/settings" className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40">
                  <Settings2 className="h-4 w-4 text-emerald-600" /> {c.settingsPageTitle}
                </Link>
              </div>
            </Section>

            {pendingSync && (pendingSync.pending > 0 || pendingSync.unresolved_conflicts > 0) ? (
              <Section title={c.syncTitle} testId="farm-section-sync">
                <div className="flex flex-wrap gap-2">
                  <Badge tone="info">{c.syncPending(pendingSync.pending)}</Badge>
                  {pendingSync.unresolved_conflicts > 0 ? (
                    <Badge tone="danger">{c.syncConflicts(pendingSync.unresolved_conflicts)}</Badge>
                  ) : null}
                  {pendingSync.failed > 0 ? <Badge tone="warning">{c.syncFailed(pendingSync.failed)}</Badge> : null}
                </div>
              </Section>
            ) : null}

            {equipment && equipment.count > 0 ? (
              <Section title={c.equipmentTitle} testId="farm-section-equipment">
                <p className="flex items-center gap-2 text-sm text-slate-700">
                  <CalendarClock className="h-4 w-4 text-amber-500" />
                  {c.equipmentCount(equipment.count)}
                </p>
              </Section>
            ) : null}
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
