'use client';

/**
 * FARM-UI-07 — page matériel agricole.
 *
 * Adossée aux routes livrées `GET /farm/equipment` et
 * `GET /farm/equipment/maintenance-due`.
 *
 * Exigences d'honnêteté reprises du backend
 * (`FarmEquipmentController::equipmentPayload`, `FarmEquipmentService::maintenanceDue`) :
 *  - un matériel sans compteur renvoie `null`, jamais 0 ;
 *  - seules les échéances RÉELLEMENT dépassées apparaissent ;
 *  - un coût d'acquisition inconnu reste vide.
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { Tractor } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { farmCopy } from '@/lib/i18n/farm';
import { Badge, DataTable, ErrorBanner, LoadingState, Section, StatCard } from '../_components/farm-ui';
import { formatAmount, formatDate, formatQuantity } from '../_lib/farm-api';
import {
  fetchFarmEquipmentList,
  fetchFarmMaintenanceDue,
  type FarmEquipmentItem,
  type FarmMaintenanceDue,
} from '../_lib/farm-api-extra';

export default function FarmEquipmentPage() {
  const c = farmCopy(getPreferredLocale());
  const [equipment, setEquipment] = useState<FarmEquipmentItem[]>([]);
  const [due, setDue] = useState<FarmMaintenanceDue[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [list, dueList] = await Promise.all([fetchFarmEquipmentList(), fetchFarmMaintenanceDue()]);
      setEquipment(list);
      setDue(dueList);
      if (list.length === 0 && dueList.length === 0) {
        setError(c.equipmentErrorLoad);
      }
    } catch {
      setError(c.equipmentErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  const metered = equipment.filter((item) => item.tracks_meter).length;
  // Somme des coûts CONNUS uniquement : un coût absent n'est pas 0.
  const knownCosts = equipment.filter((item) => item.acquisition_cost !== null);
  const totalValue = knownCosts.reduce((sum, item) => sum + (Number(item.acquisition_cost) || 0), 0);
  const currency = knownCosts[0]?.currency ?? 'EUR';

  return (
    <ModulePageShell
      title={c.equipmentPageTitle}
      subtitle={c.equipmentPageSubtitle}
      icon={Tractor}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          {c.back}
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.equipmentLoading} />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard label={c.equipmentStatCount} value={equipment.length} hint={c.equipmentStatCountHint} tone="info" testId="farm-equipment-count" />
              <StatCard
                label={c.equipmentStatDue}
                value={due.length}
                hint={c.equipmentStatDueHint}
                tone={due.length > 0 ? 'warning' : 'neutral'}
                testId="farm-equipment-due"
              />
              <StatCard label={c.equipmentStatMetered} value={metered} hint={c.equipmentStatMeteredHint} testId="farm-equipment-metered" />
              <StatCard
                label={c.equipmentStatValue}
                value={knownCosts.length > 0 ? formatAmount(totalValue, currency) : '—'}
                hint={c.equipmentStatValueHint}
                tone="success"
                testId="farm-equipment-value"
              />
            </div>

            <Section title={c.equipmentListTitle} description={c.equipmentListDesc} testId="farm-equipment-list">
              <DataTable
                columns={[
                  { key: 'name', label: c.colEquipment },
                  { key: 'kind', label: c.colKind },
                  { key: 'brand', label: c.colBrand },
                  { key: 'meter', label: c.colMeter, align: 'right' },
                  { key: 'status', label: c.colEquipmentStatus },
                ]}
                rows={equipment.map((item) => ({
                  key: String(item.id),
                  cells: {
                    name: item.name,
                    kind: item.kind ?? '—',
                    brand: item.brand ?? '—',
                    // Compteur non suivi : on l'écrit, on n'affiche pas 0.
                    meter: item.tracks_meter ? formatQuantity(item.meter_value, item.meter_type) : c.meterNotTracked,
                    status: item.status ?? '—',
                  },
                }))}
                emptyMessage={c.emptyEquipment}
                testId="farm-equipment-table"
              />
            </Section>

            <Section title={c.maintenanceDueTitle} description={c.maintenanceDueDesc} testId="farm-maintenance-due-list">
              <DataTable
                columns={[
                  { key: 'title', label: c.colMaintenance },
                  { key: 'type', label: c.colMaintenanceType },
                  { key: 'planned', label: c.colPlannedAt },
                  { key: 'reason', label: c.colReason },
                ]}
                rows={due.map((row) => ({
                  key: String(row.maintenance_id),
                  cells: {
                    title: row.title,
                    type: row.maintenance_type ?? '—',
                    planned: formatDate(row.planned_at),
                    reason: <Badge tone="warning">{row.reason}</Badge>,
                  },
                }))}
                emptyMessage={c.emptyMaintenanceDue}
                testId="farm-maintenance-due-table"
              />
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
