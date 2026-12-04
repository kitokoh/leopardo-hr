'use client';

/**
 * FUEL-MGR-04 (#10171) — Rapports d'exploitation de la station-service.
 *
 * Constat : `FuelReportController` expose quatre lectures d'exploitation
 * (`daily-sales`, `shift-summary`, `anomalies`, `station-comparison`) et le
 * portail n'en consommait aucune. Le responsable devait sortir de l'outil pour
 * connaître son chiffre du jour.
 *
 * Endpoints branchés :
 *   GET /fuel-station/reports/daily-sales?station_id=&date=
 *   GET /fuel-station/reports/shift-summary?shift_id=&date=
 *   GET /fuel-station/reports/anomalies?station_id=&date_from=&date_to=
 *   GET /fuel-station/reports/station-comparison?period_start=&period_end=
 *
 * Aucune valeur n'est inventée : un rapport vide affiche explicitement
 * « aucune donnée sur la période ».
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import { BarChart3 } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';
import { EmptyState, ErrorBanner, Field, Section, SelectInput, TextInput, Toolbar } from '../_components/fuel-ui';
import {
  formatAmount,
  formatDateTime,
  formatQuantity,
  formatTime,
  monthStartIso,
  readCollection,
  readObject,
  todayIso,
  type FuelDailySales,
  type FuelMeterAnomaly,
  type FuelShiftSummary,
  type FuelStationComparisonRow,
  type FuelStationOption,
} from '../_lib/fuel-api';

type ShiftOption = { id: number; name: string; start_time: string | null; end_time: string | null };

export default function FuelReportsPage() {
  const locale = getPreferredLocale();

  const [stations, setStations] = useState<FuelStationOption[]>([]);
  const [shifts, setShifts] = useState<ShiftOption[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const [stationId, setStationId] = useState('');
  const [date, setDate] = useState(todayIso());
  const [shiftId, setShiftId] = useState('');
  const [periodStart, setPeriodStart] = useState(monthStartIso());
  const [periodEnd, setPeriodEnd] = useState(todayIso());

  const [dailySales, setDailySales] = useState<FuelDailySales | null>(null);
  const [shiftSummary, setShiftSummary] = useState<FuelShiftSummary | null>(null);
  const [anomalies, setAnomalies] = useState<FuelMeterAnomaly[]>([]);
  const [comparison, setComparison] = useState<FuelStationComparisonRow[]>([]);

  useEffect(() => {
    let cancelled = false;
    void (async () => {
      const [stationRows, shiftRows] = await Promise.all([
        readCollection<FuelStationOption>('/fuel-station/stations?per_page=200'),
        readCollection<ShiftOption>('/fuel-station/shifts?per_page=200'),
      ]);
      if (cancelled) return;
      setStations(stationRows);
      setShifts(shiftRows);
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const stationParam = stationId === '' ? '' : `&station_id=${stationId}`;

      const [sales, summary, anomalyRows, comparisonRows] = await Promise.all([
        readObject<FuelDailySales>(`/fuel-station/reports/daily-sales?date=${date}${stationParam}`),
        shiftId === ''
          ? Promise.resolve(null)
          : readObject<FuelShiftSummary>(`/fuel-station/reports/shift-summary?shift_id=${shiftId}&date=${date}`),
        readCollection<FuelMeterAnomaly>(
          `/fuel-station/reports/anomalies?date_from=${periodStart}&date_to=${periodEnd}${stationParam}`,
        ),
        readCollection<FuelStationComparisonRow>(
          `/fuel-station/reports/station-comparison?period_start=${periodStart}&period_end=${periodEnd}${stationParam}`,
        ),
      ]);

      setDailySales(sales);
      setShiftSummary(summary);
      setAnomalies(anomalyRows);
      setComparison(comparisonRows);
    } catch {
      setError(t(locale, 'fuel.reports.loadError', 'Impossible de charger les rapports.'));
    } finally {
      setLoading(false);
    }
  }, [date, locale, periodEnd, periodStart, shiftId, stationId]);

  useEffect(() => {
    void load();
  }, [load]);

  /**
   * Devise affichée : celle de la station sélectionnée. On ne devine jamais une
   * devise par défaut — sans station choisie, le montant reste un nombre nu.
   */
  const currency = useMemo(() => {
    if (stationId === '') {
      return undefined;
    }
    return stations.find((station) => String(station.id) === stationId)?.currency ?? undefined;
  }, [stationId, stations]);

  const topProducts = useMemo(() => {
    if (!dailySales?.top_products) {
      return [];
    }
    return Object.entries(dailySales.top_products).sort((a, b) => b[1].amount - a[1].amount);
  }, [dailySales]);

  return (
    <ModulePageShell
      icon={BarChart3}
      title={t(locale, 'fuel.reports.title', 'Rapports')}
      description={t(
        locale,
        'fuel.reports.subtitle',
        "Chiffre du jour, performance par shift, anomalies de compteurs et comparaison entre stations.",
      )}
    >
      <ErrorBanner message={error} />

      <Section title={t(locale, 'fuel.reports.filtersTitle', 'Périmètre')} testId="report-filters">
        <Toolbar>
          <Field label={t(locale, 'fuel.incidents.station', 'Station')}>
            <SelectInput value={stationId} onChange={(e) => setStationId(e.target.value)} data-testid="report-station">
              <option value="">{t(locale, 'fuel.incidents.allStations', 'Toutes')}</option>
              {stations.map((station) => (
                <option key={station.id} value={station.id}>
                  {station.name}
                </option>
              ))}
            </SelectInput>
          </Field>
          <Field label={t(locale, 'fuel.reports.date', 'Journée')}>
            <TextInput type="date" value={date} onChange={(e) => setDate(e.target.value)} data-testid="report-date" />
          </Field>
          <Field label={t(locale, 'fuel.reports.shift', 'Shift (résumé)')}>
            <SelectInput value={shiftId} onChange={(e) => setShiftId(e.target.value)} data-testid="report-shift">
              <option value="">{t(locale, 'fuel.reports.noShift', 'Aucun')}</option>
              {shifts.map((shift) => (
                <option key={shift.id} value={shift.id}>
                  {shift.name} ({formatTime(shift.start_time)}–{formatTime(shift.end_time)})
                </option>
              ))}
            </SelectInput>
          </Field>
          <div className="grid grid-cols-2 gap-2">
            <Field label={t(locale, 'fuel.reports.periodStart', 'Du')}>
              <TextInput
                type="date"
                value={periodStart}
                onChange={(e) => setPeriodStart(e.target.value)}
                data-testid="report-period-start"
              />
            </Field>
            <Field label={t(locale, 'fuel.reports.periodEnd', 'Au')}>
              <TextInput
                type="date"
                value={periodEnd}
                onChange={(e) => setPeriodEnd(e.target.value)}
                data-testid="report-period-end"
              />
            </Field>
          </div>
        </Toolbar>
      </Section>

      <Section
        title={t(locale, 'fuel.reports.dailyTitle', 'Ventes du jour')}
        description={dailySales ? formatDateTime(dailySales.generated_at) : undefined}
        testId="report-daily"
      >
        {loading ? (
          <p className="text-sm text-slate-500">{t(locale, 'fuel.common.loading', 'Chargement…')}</p>
        ) : dailySales === null ? (
          <EmptyState message={t(locale, 'fuel.reports.noData', 'Aucune donnée sur la période.')} />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <div className="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                <p className="text-xs font-bold uppercase tracking-wide text-slate-500">
                  {t(locale, 'fuel.reports.totalAmount', 'Montant')}
                </p>
                <p className="text-xl font-black text-slate-900" data-testid="report-total-amount">
                  {formatAmount(dailySales.total_amount, currency)}
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                <p className="text-xs font-bold uppercase tracking-wide text-slate-500">
                  {t(locale, 'fuel.reports.salesCount', 'Ventes')}
                </p>
                <p className="text-xl font-black text-slate-900" data-testid="report-sales-count">
                  {dailySales.sales_count}
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                <p className="text-xs font-bold uppercase tracking-wide text-slate-500">
                  {t(locale, 'fuel.reports.totalQuantity', 'Volume (L)')}
                </p>
                <p className="text-xl font-black text-slate-900" data-testid="report-total-quantity">
                  {formatQuantity(dailySales.total_quantity)}
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                <p className="text-xs font-bold uppercase tracking-wide text-slate-500">
                  {t(locale, 'fuel.reports.averageBasket', 'Panier moyen')}
                </p>
                <p className="text-xl font-black text-slate-900" data-testid="report-average-basket">
                  {formatAmount(dailySales.average_basket, currency)}
                </p>
              </div>
            </div>

            <h3 className="mt-5 text-xs font-bold uppercase tracking-wide text-slate-500">
              {t(locale, 'fuel.reports.topProducts', 'Meilleurs produits')}
            </h3>
            {topProducts.length === 0 ? (
              <p className="mt-2 text-sm text-slate-500">{t(locale, 'fuel.reports.noData', 'Aucune donnée sur la période.')}</p>
            ) : (
              <table className="mt-2 w-full text-left text-sm">
                <thead>
                  <tr className="border-b border-slate-200 text-xs font-bold uppercase tracking-wide text-slate-500">
                    <th scope="col" className="px-3 py-2">{t(locale, 'fuel.stock.product', 'Produit')}</th>
                    <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.totalQuantity', 'Volume (L)')}</th>
                    <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.totalAmount', 'Montant')}</th>
                    <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.salesCount', 'Ventes')}</th>
                  </tr>
                </thead>
                <tbody>
                  {topProducts.map(([product, row]) => (
                    <tr key={product} className="border-b border-slate-100" data-testid={`report-product-${product}`}>
                      <td className="px-3 py-2 font-semibold text-slate-800">{product}</td>
                      <td className="px-3 py-2 text-slate-600">{formatQuantity(row.quantity)}</td>
                      <td className="px-3 py-2 text-slate-600">{formatAmount(row.amount, currency)}</td>
                      <td className="px-3 py-2 text-slate-600">{row.sales}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </>
        )}
      </Section>

      <Section title={t(locale, 'fuel.reports.shiftTitle', 'Résumé de shift')} testId="report-shift-summary">
        {shiftId === '' ? (
          <EmptyState message={t(locale, 'fuel.reports.selectShift', 'Sélectionnez un shift pour voir son résumé.')} />
        ) : loading ? (
          <p className="text-sm text-slate-500">{t(locale, 'fuel.common.loading', 'Chargement…')}</p>
        ) : shiftSummary === null ? (
          <EmptyState message={t(locale, 'fuel.reports.noData', 'Aucune donnée sur la période.')} />
        ) : (
          <dl className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <div className="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2">
              <dt className="text-xs font-bold uppercase tracking-wide text-slate-500">
                {t(locale, 'fuel.reports.assignments', 'Employés affectés')}
              </dt>
              <dd className="text-sm text-slate-800">{shiftSummary.assignments_count}</dd>
            </div>
            <div className="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2">
              <dt className="text-xs font-bold uppercase tracking-wide text-slate-500">
                {t(locale, 'fuel.reports.salesCount', 'Ventes')}
              </dt>
              <dd className="text-sm text-slate-800">{shiftSummary.sales_count}</dd>
            </div>
            <div className="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2">
              <dt className="text-xs font-bold uppercase tracking-wide text-slate-500">
                {t(locale, 'fuel.reports.totalAmount', 'Montant')}
              </dt>
              <dd className="text-sm text-slate-800">{formatAmount(shiftSummary.sales_amount, currency)}</dd>
            </div>
            <div className="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2">
              <dt className="text-xs font-bold uppercase tracking-wide text-slate-500">
                {t(locale, 'fuel.reports.cashSessions', 'Sessions de caisse')}
              </dt>
              <dd className="text-sm text-slate-800">{shiftSummary.cash_sessions_count}</dd>
            </div>
            <div className="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2">
              <dt className="text-xs font-bold uppercase tracking-wide text-slate-500">
                {t(locale, 'fuel.reports.cashClosed', 'Caisses clôturées')}
              </dt>
              <dd className="text-sm text-slate-800">{shiftSummary.cash_sessions_closed}</dd>
            </div>
            <div className="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2">
              <dt className="text-xs font-bold uppercase tracking-wide text-slate-500">
                {t(locale, 'fuel.reports.cashApproved', 'Caisses approuvées')}
              </dt>
              <dd className="text-sm text-slate-800">{shiftSummary.cash_sessions_approved}</dd>
            </div>
          </dl>
        )}
      </Section>

      <Section
        title={t(locale, 'fuel.reports.anomaliesTitle', 'Anomalies de compteurs')}
        description={`${periodStart} → ${periodEnd}`}
        testId="report-anomalies"
      >
        {loading ? (
          <p className="text-sm text-slate-500">{t(locale, 'fuel.common.loading', 'Chargement…')}</p>
        ) : anomalies.length === 0 ? (
          <EmptyState message={t(locale, 'fuel.reports.noAnomalies', 'Aucune anomalie détectée sur la période.')} />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs font-bold uppercase tracking-wide text-slate-500">
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.meter', 'Compteur')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.reason', 'Motif')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.delta', 'Écart')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.detectedAt', 'Détectée le')}</th>
                </tr>
              </thead>
              <tbody>
                {anomalies.map((anomaly) => (
                  <tr key={anomaly.id} className="border-b border-slate-100" data-testid={`anomaly-row-${anomaly.id}`}>
                    <td className="px-3 py-2 font-mono text-xs text-slate-600">{anomaly.meter_id}</td>
                    <td className="px-3 py-2 text-slate-700">{anomaly.calculation_status}</td>
                    <td className="px-3 py-2 text-slate-600">
                      {formatAmount(anomaly.delta_minor / 100, currency)}
                    </td>
                    <td className="px-3 py-2 text-slate-600">{formatDateTime(anomaly.calculated_at)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Section>

      <Section
        title={t(locale, 'fuel.reports.comparisonTitle', 'Comparaison inter-stations')}
        description={`${periodStart} → ${periodEnd}`}
        testId="report-comparison"
      >
        {loading ? (
          <p className="text-sm text-slate-500">{t(locale, 'fuel.common.loading', 'Chargement…')}</p>
        ) : comparison.length === 0 ? (
          <EmptyState message={t(locale, 'fuel.reports.noData', 'Aucune donnée sur la période.')} />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-xs font-bold uppercase tracking-wide text-slate-500">
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.incidents.station', 'Station')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.salesCount', 'Ventes')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.totalAmount', 'Montant')}</th>
                  <th scope="col" className="px-3 py-2">{t(locale, 'fuel.reports.totalQuantity', 'Volume (L)')}</th>
                </tr>
              </thead>
              <tbody>
                {comparison.map((row) => (
                  <tr key={row.station_id} className="border-b border-slate-100" data-testid={`comparison-row-${row.station_id}`}>
                    <td className="px-3 py-2 font-semibold text-slate-800">
                      {row.station_name ?? row.station_code ?? `#${row.station_id}`}
                    </td>
                    <td className="px-3 py-2 text-slate-600">{row.sale_count}</td>
                    <td className="px-3 py-2 text-slate-600">{formatAmount(row.amount_total, currency)}</td>
                    <td className="px-3 py-2 text-slate-600">{formatQuantity(row.quantity_total)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Section>
    </ModulePageShell>
  );
}
