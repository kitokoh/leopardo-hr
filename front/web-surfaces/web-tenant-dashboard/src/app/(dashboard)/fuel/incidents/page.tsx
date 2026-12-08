'use client';

/**
 * FUEL-MGR-02 (#10169) — Incidents & maintenance d'une station-service.
 *
 * Constat : `FuelIncidentController` expose tout le cycle de vie d'un incident
 * (signalement, assignation, résolution, clôture, transition) et des tâches de
 * maintenance, mais le portail n'avait AUCUNE page. Un responsable ne pouvait
 * donc pas traiter une pompe en panne depuis l'outil.
 *
 * Cette page branche l'UI sur l'API réelle :
 *   GET/POST  /fuel-station/incidents
 *   POST      /fuel-station/incidents/{id}/assign | /resolve | /close | /transition
 *   GET/POST  /fuel-station/maintenance-tasks
 *   POST      /fuel-station/maintenance-tasks/{id}/transition
 *
 * Le graphe de statuts est celui du domaine (`FuelIncident::TRANSITIONS`) :
 * reported → assigned → in_progress → resolved → closed, plus `suspended`.
 * On n'invente aucune transition : les boutons proposés sont exactement les
 * cibles légales de l'état courant.
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import { AlertTriangle, Wrench } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';
import {
  ActionButton,
  Badge,
  EmptyState,
  ErrorBanner,
  Field,
  Modal,
  Pagination,
  PaginationControls,
  Section,
  SelectInput,
  TextArea,
  TextInput,
  Toolbar,
  type BadgeTone,
} from '../_components/fuel-ui';
import {
  EMPTY_PAGINATION,
  formatDateTime,
  idempotencyKey,
  readApiError,
  readCollection,
  readCollectionPage,
  todayIso,
  type CollectionMeta,
  type FuelIncident,
  type FuelMaintenanceTask,
  type FuelStationOption,
  type PaginationMeta,
} from '../_lib/fuel-api';

/** Taille de page des listes de travail (le serveur plafonne a 100). */
const PAGE_SIZE = 25;

/** Option du référentiel employés (même source que `/fuel/team`). */
type EmployeeOption = { id: number; label: string };

/** Graphe de transitions du domaine — miroir de `FuelIncident::TRANSITIONS`. */
const INCIDENT_TRANSITIONS: Record<string, string[]> = {
  reported: ['assigned', 'in_progress', 'suspended'],
  assigned: ['in_progress', 'resolved', 'suspended'],
  in_progress: ['resolved', 'suspended'],
  resolved: ['closed'],
  suspended: ['reported', 'closed'],
  closed: [],
};

const TASK_TRANSITIONS: Record<string, string[]> = {
  todo: ['in_progress', 'cancelled'],
  in_progress: ['done', 'cancelled'],
  done: [],
  cancelled: [],
};

const SEVERITIES = ['low', 'medium', 'high', 'critical'] as const;
const CATEGORIES = ['equipment', 'safety', 'environment', 'other'] as const;
const EQUIPMENT_TYPES = ['pump', 'tank', 'meter', 'other'] as const;

function severityTone(severity: string): BadgeTone {
  switch (severity) {
    case 'critical':
      return 'danger';
    case 'high':
      return 'warning';
    case 'medium':
      return 'info';
    default:
      return 'neutral';
  }
}

function statusTone(status: string): BadgeTone {
  switch (status) {
    case 'closed':
    case 'done':
      return 'success';
    case 'resolved':
      return 'info';
    case 'in_progress':
      return 'warning';
    case 'suspended':
    case 'cancelled':
      return 'neutral';
    default:
      return 'danger';
  }
}

export default function FuelIncidentsPage() {
  const locale = getPreferredLocale();

  const [stations, setStations] = useState<FuelStationOption[]>([]);
  const [employees, setEmployees] = useState<EmployeeOption[]>([]);
  const [incidents, setIncidents] = useState<FuelIncident[]>([]);
  const [tasks, setTasks] = useState<FuelMaintenanceTask[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [working, setWorking] = useState(false);
  /** Employé choisi par incident, avant assignation (`assigned_to`). */
  const [assigneeDraft, setAssigneeDraft] = useState<Record<number, string>>({});

  // FUEL-MGR-08 (#10254) — pagination serveur des incidents.
  const [page, setPage] = useState(1);
  const [meta, setMeta] = useState<PaginationMeta>(EMPTY_PAGINATION);

  // Filtres
  const [filterStatus, setFilterStatus] = useState('');
  const [filterSeverity, setFilterSeverity] = useState('');
  const [filterStation, setFilterStation] = useState('');

  // FUEL-MGR-06 (#10252) — assignation d'un incident à un employé.
  const [assignTarget, setAssignTarget] = useState<FuelIncident | null>(null);
  const [assignEmployee, setAssignEmployee] = useState('');
  const [assignError, setAssignError] = useState('');

  // Formulaire de signalement
  const [formOpen, setFormOpen] = useState(false);
  const [formStation, setFormStation] = useState('');
  const [formEquipment, setFormEquipment] = useState('');
  const [formSeverity, setFormSeverity] = useState('medium');
  const [formCategory, setFormCategory] = useState('equipment');
  const [formTitle, setFormTitle] = useState('');
  const [formDescription, setFormDescription] = useState('');
  const [formError, setFormError] = useState('');

  // Formulaire de tâche de maintenance
  const [taskOpen, setTaskOpen] = useState(false);
  const [taskStation, setTaskStation] = useState('');
  const [taskTitle, setTaskTitle] = useState('');
  const [taskType, setTaskType] = useState('corrective');
  const [taskPriority, setTaskPriority] = useState('medium');
  const [taskDue, setTaskDue] = useState('');
  const [taskError, setTaskError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = new URLSearchParams({ per_page: String(PAGE_SIZE), page: String(page) });
      if (filterStatus !== '') params.set('status', filterStatus);
      if (filterSeverity !== '') params.set('severity', filterSeverity);
      if (filterStation !== '') params.set('station_id', filterStation);

      const taskParams = new URLSearchParams({ per_page: String(PAGE_SIZE), page: String(page) });
      if (filterStation !== '') taskParams.set('station_id', filterStation);

      const [stationRows, incidentPage, taskPage] = await Promise.all([
        readCollection<FuelStationOption>('/fuel-station/stations?per_page=100'),
        readCollectionPage<FuelIncident>(`/fuel-station/incidents?${params.toString()}`),
        readCollectionPage<FuelMaintenanceTask>(`/fuel-station/maintenance-tasks?${taskParams.toString()}`),
      ]);

      setStations(stationRows);
      setIncidents(incidentPage.data);
      setMeta(incidentPage.meta ?? EMPTY_PAGINATION);
      setTasks(taskPage.data);
    } catch {
      setError(t(locale, 'fuel.incidents.loadError', 'Impossible de charger les incidents.'));
    } finally {
      setLoading(false);
    }
  }, [filterSeverity, filterStation, filterStatus, locale, page]);

  useEffect(() => {
    void load();
  }, [load]);

  /**
   * Référentiel employés — même endpoint que `/fuel/team`.
   *
   * FUEL-MGR-06 (#10252) : sans ce référentiel, le bouton « Assigner » du
   * graphe de transitions ne pouvait pas aboutir (le serveur exige un
   * `assigned_to` > 0). Un échec laisse la liste vide et l'UI le dit.
   */
  useEffect(() => {
    let cancelled = false;
    void (async () => {
      try {
        const res = await apiFetch('/employees?per_page=100');
        if (!res.ok) return;
        const payload = (await res.json()) as {
          data?: { id: number; first_name?: string | null; last_name?: string | null; name?: string | null }[];
        };
        if (cancelled) return;
        setEmployees(
          (Array.isArray(payload.data) ? payload.data : []).map((employee) => ({
            id: employee.id,
            label:
              [employee.first_name, employee.last_name].filter(Boolean).join(' ') ||
              employee.name ||
              String(employee.id),
          })),
        );
      } catch {
        // Référentiel optionnel : l'assignation reste indisponible, sans casser la page.
      }
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  const employeeName = useCallback(
    (id: number | null): string => {
      if (id === null) return t(locale, 'fuel.incidents.unassigned', 'Non assigné');
      return employees.find((employee) => employee.id === id)?.label ?? `#${id}`;
    },
    [employees, locale],
  );

  /**
   * Assigne l'incident à l'employé choisi.
   *
   * `POST /fuel-station/incidents/{id}/assign` exige `assigned_to` > 0 : on
   * refuse côté client avant l'appel plutôt que de laisser l'API répondre 422.
   */
  const submitAssign = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setAssignError('');
    if (assignTarget === null) {
      return;
    }
    if (assignEmployee === '') {
      setAssignError(t(locale, 'fuel.incidents.assignRequired', 'Sélectionnez un employé.'));
      return;
    }
    setWorking(true);
    try {
      const res = await apiFetch(`/fuel-station/incidents/${assignTarget.id}/assign`, {
        method: 'POST',
        body: JSON.stringify({ assigned_to: Number(assignEmployee) }),
      });
      if (!res.ok) {
        setAssignError(await readApiError(res, t(locale, 'fuel.incidents.assignFailed', "L'assignation a échoué.")));
        return;
      }
      setAssignTarget(null);
      setAssignEmployee('');
      await load();
    } catch {
      setAssignError(t(locale, 'fuel.incidents.assignFailed', "L'assignation a échoué."));
    } finally {
      setWorking(false);
    }
  };

  const stationName = useMemo(
    () => (id: number | null): string => {
      if (id === null) return '—';
      return stations.find((station) => station.id === id)?.name ?? `#${id}`;
    },
    [stations],
  );

  const submitIncident = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setFormError('');
    if (formTitle.trim() === '') {
      setFormError(t(locale, 'fuel.incidents.titleRequired', "Renseignez un titre d'incident."));
      return;
    }
    setWorking(true);
    try {
      const res = await apiFetch('/fuel-station/incidents', {
        method: 'POST',
        body: JSON.stringify({
          station_id: formStation === '' ? null : Number(formStation),
          equipment_type: formEquipment === '' ? null : formEquipment,
          severity: formSeverity,
          category: formCategory,
          title: formTitle.trim(),
          description: formDescription.trim() || null,
          occurred_at: new Date().toISOString(),
          idempotency_key: idempotencyKey('fuel-incident'),
        }),
      });
      if (!res.ok) {
        setFormError(await readApiError(res, t(locale, 'fuel.incidents.saveFailed', "Le signalement a échoué.")));
        return;
      }
      setFormTitle('');
      setFormDescription('');
      setFormEquipment('');
      setFormOpen(false);
      await load();
    } catch {
      setFormError(t(locale, 'fuel.incidents.saveFailed', "Le signalement a échoué."));
    } finally {
      setWorking(false);
    }
  };

  const submitTask = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setTaskError('');
    if (taskTitle.trim() === '') {
      setTaskError(t(locale, 'fuel.incidents.taskTitleRequired', 'Renseignez un titre de tâche.'));
      return;
    }
    setWorking(true);
    try {
      const res = await apiFetch('/fuel-station/maintenance-tasks', {
        method: 'POST',
        body: JSON.stringify({
          station_id: taskStation === '' ? null : Number(taskStation),
          title: taskTitle.trim(),
          task_type: taskType,
          priority: taskPriority,
          scheduled_for: taskDue === '' ? null : taskDue,
        }),
      });
      if (!res.ok) {
        setTaskError(await readApiError(res, t(locale, 'fuel.incidents.taskSaveFailed', "La création de la tâche a échoué.")));
        return;
      }
      setTaskTitle('');
      setTaskDue('');
      setTaskOpen(false);
      await load();
    } catch {
      setTaskError(t(locale, 'fuel.incidents.taskSaveFailed', "La création de la tâche a échoué."));
    } finally {
      setWorking(false);
    }
  };

  /**
   * Assigne un incident à un employé (FUEL-MGR-06 #10252).
   *
   * Le serveur exige `assigned_to` > 0 : on refuse une sélection vide côté
   * client plutôt que d'envoyer `0` et de récolter un 422 `ASSIGNEE_REQUIRED`.
   * La transition `reported → assigned` passe par ce même endpoint, parce que
   * le serveur n'accepte pas `assigned` sans assigné.
   */
  const assignIncident = async (incident: FuelIncident, rawAssignee: string) => {
    setError('');
    const assigneeId = Number(rawAssignee);
    if (!Number.isInteger(assigneeId) || assigneeId <= 0) {
      setError(t(locale, 'fuel.incidents.assigneeRequired', 'Choisissez un employé avant d’assigner l’incident.'));
      return;
    }
    setWorking(true);
    try {
      const res = await apiFetch(`/fuel-station/incidents/${incident.id}/assign`, {
        method: 'POST',
        body: JSON.stringify({ assigned_to: assigneeId }),
      });
      if (!res.ok) {
        setError(await readApiError(res, t(locale, 'fuel.incidents.assignFailed', "L'assignation a échoué.")));
        return;
      }
      setAssigneeDraft((draft) => {
        const next = { ...draft };
        delete next[incident.id];
        return next;
      });
      await load();
    } catch {
      setError(t(locale, 'fuel.incidents.assignFailed', "L'assignation a échoué."));
    } finally {
      setWorking(false);
    }
  };

  /**
   * Transition d'un incident.
   *
   * `resolved` exige des notes côté serveur : on les demande avant l'appel
   * plutôt que de laisser l'API répondre 422 après coup.
   */
  const transitionIncident = async (incident: FuelIncident, target: string) => {
    setError('');
    // `assigned` n'est pas une transition libre : le serveur exige un assigné.
    if (target === 'assigned') {
      await assignIncident(incident, assigneeDraft[incident.id] ?? '');
      return;
    }
    let notes: string | null = null;
    if (target === 'resolved') {
      notes = window.prompt(
        t(locale, 'fuel.incidents.resolutionPrompt', "Décrivez la résolution (obligatoire pour clôturer l'incident) :"),
        '',
      );
      if (notes === null) {
        return;
      }
      if (notes.trim() === '') {
        setError(t(locale, 'fuel.incidents.resolutionRequired', 'Une résolution exige un compte rendu.'));
        return;
      }
    }
    setWorking(true);
    try {
      const res = await apiFetch(`/fuel-station/incidents/${incident.id}/transition`, {
        method: 'POST',
        body: JSON.stringify({ status: target, resolution_notes: notes }),
      });
      if (!res.ok) {
        setError(await readApiError(res, t(locale, 'fuel.incidents.transitionFailed', 'La transition a échoué.')));
        return;
      }
      await load();
    } catch {
      setError(t(locale, 'fuel.incidents.transitionFailed', 'La transition a échoué.'));
    } finally {
      setWorking(false);
    }
  };

  const transitionTask = async (task: FuelMaintenanceTask, target: string) => {
    setError('');
    setWorking(true);
    try {
      const res = await apiFetch(`/fuel-station/maintenance-tasks/${task.id}/transition`, {
        method: 'POST',
        body: JSON.stringify({ status: target }),
      });
      if (!res.ok) {
        setError(await readApiError(res, t(locale, 'fuel.incidents.taskTransitionFailed', 'La transition de la tâche a échoué.')));
        return;
      }
      await load();
    } catch {
      setError(t(locale, 'fuel.incidents.taskTransitionFailed', 'La transition de la tâche a échoué.'));
    } finally {
      setWorking(false);
    }
  };

  const openIncidents = incidents.filter(
    (incident) => incident.status !== 'closed' && incident.status !== 'resolved',
  ).length;

  return (
    <ModulePageShell
      icon={AlertTriangle}
      title={t(locale, 'fuel.incidents.title', 'Incidents & maintenance')}
      description={t(locale, 'fuel.incidents.subtitle', 'Signalez, assignez et clôturez les incidents ; planifiez la maintenance des équipements.')}
    >
      <ErrorBanner message={error} />
      {employeesError ? <ErrorBanner message={employeesError} /> : null}

      <Section
        title={t(locale, 'fuel.incidents.filtersTitle', 'Filtres')}
        testId="incident-filters"
        actions={
          <>
            <ActionButton tone="primary" onClick={() => setFormOpen(true)} testId="incident-open-form">
              {t(locale, 'fuel.incidents.report', 'Signaler un incident')}
            </ActionButton>
            <ActionButton onClick={() => setTaskOpen(true)} testId="task-open-form">
              {t(locale, 'fuel.incidents.newTask', 'Nouvelle tâche')}
            </ActionButton>
          </>
        }
      >
        <Toolbar>
          <Field label={t(locale, 'fuel.incidents.status', 'Statut')}>
            <SelectInput
              value={filterStatus}
              onChange={(e) => {
                setFilterStatus(e.target.value);
                setPage(1);
              }}
              data-testid="filter-status"
            >
              <option value="">{t(locale, 'fuel.incidents.all', 'Tous')}</option>
              {Object.keys(INCIDENT_TRANSITIONS).map((status) => (
                <option key={status} value={status}>
                  {t(locale, `fuel.incidents.status_${status}`, status)}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.incidents.severity', 'Gravité')}>
            <SelectInput
              value={filterSeverity}
              onChange={(e) => {
                setFilterSeverity(e.target.value);
                setPage(1);
              }}
              data-testid="filter-severity"
            >
              <option value="">{t(locale, 'fuel.incidents.all', 'Tous')}</option>
              {SEVERITIES.map((severity) => (
                <option key={severity} value={severity}>
                  {t(locale, `fuel.incidents.severity_${severity}`, severity)}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.incidents.station', 'Station')}>
            <SelectInput
              value={filterStation}
              onChange={(e) => {
                setFilterStation(e.target.value);
                setPage(1);
              }}
              data-testid="filter-station"
            >
              <option value="">{t(locale, 'fuel.incidents.allStations', 'Toutes')}</option>
              {stations.map((station) => (
                <option key={station.id} value={station.id}>
                  {station.name}
                </option>
              ))}
            </SelectInput>
          </Field>
          <div className="flex items-end">
            <p className="text-sm text-slate-600" data-testid="incident-open-count">
              {t(locale, 'fuel.incidents.openCount', 'Incidents ouverts')} : <strong>{openIncidents}</strong>
            </p>
          </div>
        </Toolbar>
      </Section>

      <Section title={t(locale, 'fuel.incidents.listTitle', 'Incidents')} testId="incident-list">
        {loading ? (
          <p className="text-sm text-slate-500">{t(locale, 'fuel.common.loading', 'Chargement…')}</p>
        ) : incidents.length === 0 ? (
          <EmptyState
            message={t(locale, 'fuel.incidents.empty', 'Aucun incident sur ce filtre.')}
            action={
              <ActionButton tone="primary" onClick={() => setFormOpen(true)}>
                {t(locale, 'fuel.incidents.report', 'Signaler un incident')}
              </ActionButton>
            }
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs font-bold uppercase tracking-wide text-slate-500">
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.colTitle', 'Incident')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.station', 'Station')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.severity', 'Gravité')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.status', 'Statut')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.assignedToLabel', 'Assigné à')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.occurredAt', 'Survenu le')}</th>
                  <th scope="col" className="px-3 py-2" />
                </tr>
              </thead>
              <tbody>
                {incidents.map((incident) => (
                  <tr key={incident.id} className="border-b border-slate-100 align-top" data-testid={`incident-row-${incident.id}`}>
                    <td className="px-3 py-3">
                      <p className="font-semibold text-slate-800">{incident.title}</p>
                      <p className="mt-0.5 text-xs text-slate-500">
                        {t(locale, `fuel.incidents.category_${incident.category}`, incident.category)}
                        {incident.equipment_type
                          ? ` · ${t(locale, `fuel.incidents.equipment_${incident.equipment_type}`, incident.equipment_type)}`
                          : ''}
                      </p>
                      {incident.description ? (
                        <p className="mt-1 max-w-md text-xs text-slate-500">{incident.description}</p>
                      ) : null}
                    </td>
                    <td className="px-3 py-3 text-slate-600">{stationName(incident.station_id)}</td>
                    <td className="px-3 py-3">
                      <Badge tone={severityTone(incident.severity)}>
                        {t(locale, `fuel.incidents.severity_${incident.severity}`, incident.severity)}
                      </Badge>
                    </td>
                    <td className="px-3 py-3">
                      <Badge tone={statusTone(incident.status)}>
                        {t(locale, `fuel.incidents.status_${incident.status}`, incident.status)}
                      </Badge>
                    </td>
                    <td className="px-3 py-3 text-slate-600" data-testid={`incident-${incident.id}-assignee`}>
                      {employeeName(incident.assigned_to)}
                    </td>
                    <td className="px-3 py-3 text-slate-600">{formatDateTime(incident.occurred_at)}</td>
                    <td className="px-3 py-3">
                      <div className="flex flex-wrap justify-end gap-2">
                        {(INCIDENT_TRANSITIONS[incident.status] ?? []).map((target) =>
                          target === 'assigned' ? (
                            <ActionButton
                              key={target}
                              disabled={working}
                              onClick={() => {
                                setAssignTarget(incident);
                                setAssignEmployee(incident.assigned_to === null ? '' : String(incident.assigned_to));
                                setAssignError('');
                              }}
                              testId={`incident-${incident.id}-to-assigned`}
                            >
                              {t(locale, 'fuel.incidents.assign', 'Assigner')}
                            </ActionButton>
                          ) : (
                            <ActionButton
                              key={target}
                              disabled={working}
                              tone={target === 'closed' ? 'primary' : 'neutral'}
                              onClick={() => void transitionIncident(incident, target)}
                              testId={`incident-${incident.id}-to-${target}`}
                            >
                              {t(locale, `fuel.incidents.action_${target}`, target)}
                            </ActionButton>
                          ),
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
            <PaginationControls
              meta={meta}
              onPageChange={setPage}
              testId="incident-pagination"
              labels={{
                previous: t(locale, 'fuel.common.paginationPrevious', 'Précédent'),
                next: t(locale, 'fuel.common.paginationNext', 'Suivant'),
                page: t(locale, 'fuel.common.paginationPage', 'Page'),
                of: t(locale, 'fuel.common.paginationOf', 'sur'),
                total: t(locale, 'fuel.common.paginationTotal', 'au total'),
              }}
            />
          </div>
        )}
        <Pagination
          page={incidentMeta.current_page}
          lastPage={incidentMeta.last_page}
          total={incidentMeta.total}
          onPageChange={setIncidentPage}
          disabled={loading}
          testId="incident-pagination"
          labels={{
            previous: t(locale, 'fuel.common.previous', 'Précédent'),
            next: t(locale, 'fuel.common.next', 'Suivant'),
            pageOf: (page, lastPage) => t(locale, 'fuel.common.pageOf', 'Page {page} sur {lastPage}')
              .replace('{page}', String(page))
              .replace('{lastPage}', String(lastPage)),
            total: (total) => t(locale, 'fuel.common.total', '{total} au total').replace('{total}', String(total)),
          }}
        />
      </Section>

      <Section
        title={t(locale, 'fuel.incidents.tasksTitle', 'Tâches de maintenance')}
        description={t(locale, 'fuel.incidents.tasksSubtitle', 'Interventions préventives et correctives sur les équipements.')}
        testId="task-list"
        actions={
          <ActionButton onClick={() => setTaskOpen(true)} testId="task-open-form-2">
            {t(locale, 'fuel.incidents.newTask', 'Nouvelle tâche')}
          </ActionButton>
        }
      >
        {loading ? (
          <p className="text-sm text-slate-500">{t(locale, 'fuel.common.loading', 'Chargement…')}</p>
        ) : tasks.length === 0 ? (
          <EmptyState message={t(locale, 'fuel.incidents.tasksEmpty', 'Aucune tâche de maintenance planifiée.')} />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs font-bold uppercase tracking-wide text-slate-500">
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.colTask', 'Tâche')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.station', 'Station')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.priority', 'Priorité')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.status', 'Statut')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.dueAt', 'Échéance')}</th>
                  <th scope="col" className="px-3 py-2" />
                </tr>
              </thead>
              <tbody>
                {tasks.map((task) => (
                  <tr key={task.id} className="border-b border-slate-100" data-testid={`task-row-${task.id}`}>
                    <td className="px-3 py-3">
                      <p className="font-semibold text-slate-800">{task.title}</p>
                      <p className="text-xs text-slate-500">
                        {t(locale, `fuel.incidents.taskType_${task.task_type ?? 'corrective'}`, task.task_type ?? '—')}
                        {task.assigned_to
                          ? ` · ${t(locale, 'fuel.incidents.assignedTo', 'Assigné à')} #${task.assigned_to}`
                          : ''}
                      </p>
                    </td>
                    <td className="px-3 py-3 text-slate-600">{stationName(task.station_id)}</td>
                    <td className="px-3 py-3">
                      <Badge tone={severityTone(task.priority ?? 'medium')}>
                        {t(locale, `fuel.incidents.priority_${task.priority ?? 'medium'}`, task.priority ?? '—')}
                      </Badge>
                    </td>
                    <td className="px-3 py-3">
                      <Badge tone={statusTone(task.status)}>
                        {t(locale, `fuel.incidents.taskStatus_${task.status}`, task.status)}
                      </Badge>
                    </td>
                    <td className="px-3 py-3 text-slate-600">
                      {formatDateTime(task.scheduled_for ?? task.due_at)}
                    </td>
                    <td className="px-3 py-3">
                      <div className="flex flex-wrap justify-end gap-2">
                        {(TASK_TRANSITIONS[task.status] ?? []).map((target) => (
                          <ActionButton
                            key={target}
                            disabled={working}
                            onClick={() => void transitionTask(task, target)}
                            testId={`task-${task.id}-to-${target}`}
                          >
                            {t(locale, `fuel.incidents.taskAction_${target}`, target)}
                          </ActionButton>
                        ))}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        <Pagination
          page={taskMeta.current_page}
          lastPage={taskMeta.last_page}
          total={taskMeta.total}
          onPageChange={setTaskPage}
          disabled={loading}
          testId="task-pagination"
          labels={{
            previous: t(locale, 'fuel.common.previous', 'Précédent'),
            next: t(locale, 'fuel.common.next', 'Suivant'),
            pageOf: (page, lastPage) => t(locale, 'fuel.common.pageOf', 'Page {page} sur {lastPage}')
              .replace('{page}', String(page))
              .replace('{lastPage}', String(lastPage)),
            total: (total) => t(locale, 'fuel.common.total', '{total} au total').replace('{total}', String(total)),
          }}
        />
      </Section>

      <Modal
        open={assignTarget !== null}
        title={t(locale, 'fuel.incidents.assignTitle', "Assigner l'incident")}
        onClose={() => setAssignTarget(null)}
        closeLabel={t(locale, 'fuel.common.close', 'Fermer')}
      >
        <form onSubmit={submitAssign} className="space-y-3">
          <p className="text-sm text-slate-600">
            {t(locale, 'fuel.incidents.assignHint', "Choisissez l'employé qui traitera l'incident.")}
          </p>
          {employees.length === 0 ? (
            <p className="rounded-lg bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800" data-testid="assign-no-employees">
              {t(locale, 'fuel.incidents.noEmployees', 'Aucun employé disponible dans le référentiel.')}
            </p>
          ) : (
            <Field label={t(locale, 'fuel.incidents.assignedToLabel', 'Assigné à')}>
              <SelectInput
                value={assignEmployee}
                onChange={(e) => setAssignEmployee(e.target.value)}
                data-testid="assign-employee"
              >
                <option value="">{t(locale, 'fuel.team.selectPlaceholder', 'Sélectionner…')}</option>
                {employees.map((employee) => (
                  <option key={employee.id} value={employee.id}>
                    {employee.label}
                  </option>
                ))}
              </SelectInput>
            </Field>
          )}
          {assignError ? <p role="alert" className="text-sm font-semibold text-red-600">{assignError}</p> : null}
          <div className="flex justify-end gap-2 pt-2">
            <ActionButton onClick={() => setAssignTarget(null)}>{t(locale, 'fuel.stations.cancel', 'Annuler')}</ActionButton>
            <button
              type="submit"
              disabled={working || employees.length === 0}
              data-testid="assign-submit"
              className="rounded-xl bg-amber-600 px-4 py-2 text-sm font-black text-white transition hover:bg-amber-700 disabled:opacity-50"
            >
              {working
                ? t(locale, 'fuel.stations.saving', 'Enregistrement…')
                : t(locale, 'fuel.incidents.assign', 'Assigner')}
            </button>
          </div>
        </form>
      </Modal>

      <Modal
        open={formOpen}
        title={t(locale, 'fuel.incidents.report', 'Signaler un incident')}
        onClose={() => setFormOpen(false)}
        closeLabel={t(locale, 'fuel.common.close', 'Fermer')}
      >
        <form onSubmit={submitIncident} className="space-y-3">
          <Field label={t(locale, 'fuel.incidents.station', 'Station')}>
            <SelectInput value={formStation} onChange={(e) => setFormStation(e.target.value)} data-testid="incident-station">
              <option value="">{t(locale, 'fuel.incidents.noStation', 'Non précisée')}</option>
              {stations.map((station) => (
                <option key={station.id} value={station.id}>
                  {station.name}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.incidents.equipment', 'Équipement')}>
            <SelectInput value={formEquipment} onChange={(e) => setFormEquipment(e.target.value)}>
              <option value="">{t(locale, 'fuel.incidents.equipment_none', 'Non précisé')}</option>
              {EQUIPMENT_TYPES.map((type) => (
                <option key={type} value={type}>
                  {t(locale, `fuel.incidents.equipment_${type}`, type)}
                </option>
              ))}
            </SelectInput>
          </Field>
          <div className="grid gap-3 sm:grid-cols-2">
            <Field label={t(locale, 'fuel.incidents.severity', 'Gravité')}>
              <SelectInput value={formSeverity} onChange={(e) => setFormSeverity(e.target.value)} data-testid="incident-severity">
                {SEVERITIES.map((severity) => (
                  <option key={severity} value={severity}>
                    {t(locale, `fuel.incidents.severity_${severity}`, severity)}
                  </option>
                ))}
              </SelectInput>
            </Field>
            <Field label={t(locale, 'fuel.incidents.category', 'Catégorie')}>
              <SelectInput value={formCategory} onChange={(e) => setFormCategory(e.target.value)}>
                {CATEGORIES.map((category) => (
                  <option key={category} value={category}>
                    {t(locale, `fuel.incidents.category_${category}`, category)}
                  </option>
                ))}
              </SelectInput>
            </Field>
          </div>
          <Field label={t(locale, 'fuel.incidents.colTitle', 'Incident')}>
            <TextInput
              value={formTitle}
              onChange={(e) => setFormTitle(e.target.value)}
              maxLength={200}
              data-testid="incident-title"
              placeholder={t(locale, 'fuel.incidents.titlePlaceholder', 'Ex. Pompe 3 ne délivre plus')}
            />
          </Field>
          <Field label={t(locale, 'fuel.incidents.description', 'Description')}>
            <TextArea
              value={formDescription}
              onChange={(e) => setFormDescription(e.target.value)}
              rows={3}
              maxLength={2000}
              data-testid="incident-description"
            />
          </Field>
          {formError ? <p role="alert" className="text-sm font-semibold text-red-600">{formError}</p> : null}
          <div className="flex justify-end gap-2 pt-2">
            <ActionButton onClick={() => setFormOpen(false)}>{t(locale, 'fuel.stations.cancel', 'Annuler')}</ActionButton>
            <button
              type="submit"
              disabled={working}
              data-testid="incident-submit"
              className="rounded-xl bg-amber-600 px-4 py-2 text-sm font-black text-white transition hover:bg-amber-700 disabled:opacity-50"
            >
              {working
                ? t(locale, 'fuel.stations.saving', 'Enregistrement…')
                : t(locale, 'fuel.incidents.report', 'Signaler un incident')}
            </button>
          </div>
        </form>
      </Modal>

      <Modal
        open={taskOpen}
        title={t(locale, 'fuel.incidents.newTask', 'Nouvelle tâche')}
        onClose={() => setTaskOpen(false)}
        closeLabel={t(locale, 'fuel.common.close', 'Fermer')}
      >
        <form onSubmit={submitTask} className="space-y-3">
          <Field label={t(locale, 'fuel.incidents.station', 'Station')}>
            <SelectInput value={taskStation} onChange={(e) => setTaskStation(e.target.value)}>
              <option value="">{t(locale, 'fuel.incidents.noStation', 'Non précisée')}</option>
              {stations.map((station) => (
                <option key={station.id} value={station.id}>
                  {station.name}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.incidents.colTask', 'Tâche')}>
            <TextInput
              value={taskTitle}
              onChange={(e) => setTaskTitle(e.target.value)}
              maxLength={200}
              data-testid="task-title"
              placeholder={t(locale, 'fuel.incidents.taskPlaceholder', 'Ex. Contrôle annuel des cuves')}
            />
          </Field>
          <div className="grid gap-3 sm:grid-cols-2">
            <Field label={t(locale, 'fuel.incidents.taskType', 'Type')}>
              <SelectInput value={taskType} onChange={(e) => setTaskType(e.target.value)}>
                <option value="preventive">{t(locale, 'fuel.incidents.taskType_preventive', 'Préventive')}</option>
                <option value="corrective">{t(locale, 'fuel.incidents.taskType_corrective', 'Corrective')}</option>
              </SelectInput>
            </Field>
            <Field label={t(locale, 'fuel.incidents.priority', 'Priorité')}>
              <SelectInput value={taskPriority} onChange={(e) => setTaskPriority(e.target.value)}>
                <option value="low">{t(locale, 'fuel.incidents.priority_low', 'Basse')}</option>
                <option value="medium">{t(locale, 'fuel.incidents.priority_medium', 'Moyenne')}</option>
                <option value="high">{t(locale, 'fuel.incidents.priority_high', 'Haute')}</option>
              </SelectInput>
            </Field>
          </div>
          <Field label={t(locale, 'fuel.incidents.dueAt', 'Échéance')}>
            <TextInput type="date" value={taskDue} min={todayIso()} onChange={(e) => setTaskDue(e.target.value)} />
          </Field>
          {taskError ? <p role="alert" className="text-sm font-semibold text-red-600">{taskError}</p> : null}
          <div className="flex justify-end gap-2 pt-2">
            <ActionButton onClick={() => setTaskOpen(false)}>{t(locale, 'fuel.stations.cancel', 'Annuler')}</ActionButton>
            <button
              type="submit"
              disabled={working}
              data-testid="task-submit"
              className="rounded-xl bg-amber-600 px-4 py-2 text-sm font-black text-white transition hover:bg-amber-700 disabled:opacity-50"
            >
              {working
                ? t(locale, 'fuel.stations.saving', 'Enregistrement…')
                : t(locale, 'fuel.incidents.newTask', 'Nouvelle tâche')}
            </button>
          </div>
        </form>
      </Modal>

      <p className="flex items-center gap-2 text-xs text-slate-400">
        <Wrench className="h-3.5 w-3.5" aria-hidden="true" />
        {t(locale, 'fuel.incidents.workflowHint', 'Le cycle de vie suit le graphe du domaine : signalé → assigné → en cours → résolu → clôturé.')}
      </p>
    </ModulePageShell>
  );
}