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
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { AlertTriangle, ClipboardList, MapPin, Ruler } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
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

/** Libellé lisible d'un type d'intervention. */
function operationTypeLabel(type: string | null): string {
  const labels: Record<string, string> = {
    soil_preparation: 'Préparation du sol',
    sowing: 'Semis',
    planting: 'Plantation',
    irrigation: 'Irrigation',
    fertilization: 'Fertilisation',
    treatment: 'Traitement',
    weeding: 'Désherbage',
    harvest: 'Récolte',
    maintenance: 'Entretien',
    other: 'Autre',
  };
  return type ? labels[type] ?? type : '—';
}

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
        setError('Les parcelles et travaux sont indisponibles. Vérifiez que les outils « Parcelles & cultures » et « Planning des travaux » sont activés.');
      }
    } catch {
      setError('Impossible de charger les parcelles et les travaux.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const measuredCount = parcels.filter((parcel) => parcel.area?.source === 'measured').length;
  const declaredCount = parcels.filter((parcel) => parcel.area?.source === 'declared').length;

  return (
    <ModulePageShell
      title="Parcelles & travaux"
      subtitle="Foncier, calendrier des interventions et retards"
      icon={MapPin}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          ← Tableau de bord
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label="Chargement des parcelles…" />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard label="Parcelles" value={parcels.length} hint="Foncier suivi" tone="info" testId="farm-ops-parcels" />
              <StatCard label="Travaux aujourd’hui" value={today.length} hint="Interventions planifiées" testId="farm-ops-today" />
              <StatCard
                label="En retard"
                value={late.length}
                hint="À replanifier ou clôturer"
                tone={late.length > 0 ? 'danger' : 'neutral'}
                testId="farm-ops-late"
              />
              <StatCard label="Interventions" value={operations.length} hint="Toutes périodes" testId="farm-ops-total" />
            </div>

            <Section
              title="Parcelles"
              description="La provenance de chaque superficie est affichée : « déclarée » n’est pas « mesurée »."
              testId="farm-ops-parcel-list"
            >
              <div className="mb-3 flex flex-wrap gap-2">
                <Badge tone="neutral">{declaredCount} superficie(s) déclarée(s)</Badge>
                <Badge tone="success">{measuredCount} superficie(s) mesurée(s)</Badge>
              </div>
              <DataTable
                columns={[
                  { key: 'name', label: 'Parcelle' },
                  { key: 'status', label: 'Statut' },
                  { key: 'soil', label: 'Sol' },
                  { key: 'irrigation', label: 'Irrigation' },
                  { key: 'area', label: 'Superficie', align: 'right' },
                  { key: 'source', label: 'Provenance' },
                  { key: 'map', label: 'Carte' },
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
                        <Badge tone="success">Mesurée</Badge>
                      ) : parcel.area?.source === 'declared' ? (
                        <Badge tone="warning">Déclarée</Badge>
                      ) : (
                        '—'
                      ),
                    map: parcel.geometry_available ? <Badge tone="info">Disponible</Badge> : <span className="text-xs text-slate-400">Non tracée</span>,
                  },
                }))}
                emptyMessage="Aucune parcelle enregistrée. Créez votre exploitation puis vos parcelles pour planifier vos travaux."
                testId="farm-ops-parcels-table"
              />
            </Section>

            <Section
              title="Travaux en retard"
              description="Interventions dont la date planifiée est dépassée et qui ne sont pas clôturées."
              testId="farm-ops-late-list"
            >
              {late.length === 0 ? (
                <p className="flex items-center gap-2 text-sm text-slate-500">
                  <ClipboardList className="h-4 w-4 text-emerald-600" />
                  Aucun travail en retard.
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
                        {operationTypeLabel(operation.op_type)} · prévu le {formatDate(operation.planned_start_at)}
                      </span>
                    </li>
                  ))}
                </ul>
              )}
            </Section>

            <Section
              title="Toutes les interventions"
              description="Statuts issus de la machine à états fermée du serveur."
              testId="farm-ops-list"
            >
              <DataTable
                columns={[
                  { key: 'title', label: 'Intervention' },
                  { key: 'type', label: 'Type' },
                  { key: 'status', label: 'Statut' },
                  { key: 'priority', label: 'Priorité' },
                  { key: 'planned', label: 'Planifiée' },
                ]}
                rows={operations.map((operation) => ({
                  key: String(operation.id),
                  cells: {
                    title: <span className="font-semibold text-slate-900">{operation.title}</span>,
                    type: operationTypeLabel(operation.op_type),
                    status: operation.status ? <Badge tone={statusTone(operation.status)}>{operation.status}</Badge> : '—',
                    priority: operation.priority ?? '—',
                    planned: formatDate(operation.planned_start_at),
                  },
                }))}
                emptyMessage="Aucune intervention planifiée."
                testId="farm-ops-table"
              />
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
