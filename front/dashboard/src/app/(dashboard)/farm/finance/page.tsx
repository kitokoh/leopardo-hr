'use client';

/**
 * FARM-UI-09 — page résultat économique.
 *
 * Adossée aux routes livrées `GET /farm/finance/campaigns`,
 * `GET /farm/finance/expenses`, `GET /farm/finance/sale-links` et
 * `GET /farm/finance/profitability-by-campaign`.
 *
 * Exigences d'honnêteté reprises du backend
 * (`FarmProfitabilityService::profitability`) :
 *  - ce qui MANQUE est listé explicitement (`missing_inputs`) — jamais
 *    remplacé par zéro en le faisant passer pour un résultat ;
 *  - une marge n'est fiable que si RIEN ne manque (`is_reliable`) ;
 *  - une dépense estimée est signalée comme telle (`data_quality`).
 *
 * Aucun document commercial n'est créé ici : les ventes sont des RÉFÉRENCES
 * vers le service de ventes existant.
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { Wallet } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale } from '@/lib/i18n';
import { farmCopy } from '@/lib/i18n/farm';
import { Badge, DataTable, ErrorBanner, LoadingState, Section, StatCard } from '../_components/farm-ui';
import { formatAmount, formatDate, formatQuantity } from '../_lib/farm-api';
import {
  fetchFarmCampaigns,
  fetchFarmExpenses,
  fetchFarmProfitabilityByCampaign,
  fetchFarmSaleLinks,
  type FarmCampaign,
  type FarmCampaignProfitability,
  type FarmExpense,
  type FarmSaleLink,
} from '../_lib/farm-api-extra';

export default function FarmFinancePage() {
  const c = farmCopy(getPreferredLocale());
  const [campaigns, setCampaigns] = useState<FarmCampaign[]>([]);
  const [expenses, setExpenses] = useState<FarmExpense[]>([]);
  const [saleLinks, setSaleLinks] = useState<FarmSaleLink[]>([]);
  const [profitability, setProfitability] = useState<FarmCampaignProfitability[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [campaignList, expenseList, linkList, profitList] = await Promise.all([
        fetchFarmCampaigns(),
        fetchFarmExpenses(),
        fetchFarmSaleLinks(),
        fetchFarmProfitabilityByCampaign(),
      ]);
      setCampaigns(campaignList);
      setExpenses(expenseList);
      setSaleLinks(linkList);
      setProfitability(profitList);
      if (campaignList.length === 0 && expenseList.length === 0 && linkList.length === 0) {
        setError(c.financeErrorLoad);
      }
    } catch {
      setError(c.financeErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  // Totaux calculés sur les lignes RÉELLEMENT reçues, jamais extrapolés.
  const revenue = saleLinks.reduce((sum, link) => sum + (Number(link.amount) || 0), 0);
  const costs = expenses.reduce((sum, expense) => sum + (Number(expense.amount) || 0), 0);
  const currency = saleLinks[0]?.currency ?? expenses[0]?.currency ?? 'EUR';
  const margin = revenue - costs;

  // Une marge globale n'est fiable que si AUCUNE campagne n'est incomplète.
  const unreliable = profitability.filter((row) => !row.is_reliable);
  const missingLabels = new Set<string>();
  for (const row of unreliable) {
    for (const key of row.missing_inputs) {
      missingLabels.add(key);
    }
  }
  const missingText = Array.from(missingLabels)
    .map((key) => {
      if (key === 'expenses') return c.missingExpenses;
      if (key === 'revenue') return c.missingRevenue;
      if (key === 'estimated_costs') return c.missingEstimatedCosts;
      return key;
    })
    .join(', ');

  const qualityLabel = (quality: string): string => {
    if (quality === 'estimated') {
      return c.qualityEstimated;
    }
    if (quality === 'real') {
      return c.qualityReal;
    }
    return quality;
  };

  return (
    <ModulePageShell
      title={c.financePageTitle}
      subtitle={c.financePageSubtitle}
      icon={Wallet}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          {c.back}
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.financeLoading} />
        ) : (
          <>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <StatCard label={c.financeStatRevenue} value={formatAmount(revenue, currency)} hint={c.financeStatRevenueHint} tone="success" testId="farm-finance-revenue" />
              <StatCard label={c.financeStatCosts} value={formatAmount(costs, currency)} hint={c.financeStatCostsHint} tone="warning" testId="farm-finance-costs" />
              <StatCard
                label={c.financeStatMargin}
                value={formatAmount(margin, currency)}
                hint={c.financeStatMarginHint}
                tone={margin >= 0 ? 'success' : 'danger'}
                testId="farm-finance-margin"
              />
              <StatCard label={c.financeStatCampaigns} value={campaigns.length} hint={c.financeStatCampaignsHint} tone="info" testId="farm-finance-campaigns" />
            </div>

            <Section title={c.financeReliabilityTitle} testId="farm-finance-reliability">
              {unreliable.length === 0 ? (
                <Badge tone="success">{c.financeReliable}</Badge>
              ) : (
                <div className="space-y-2">
                  <Badge tone="warning">{c.financeUnreliable}</Badge>
                  {missingText !== '' ? <p className="text-sm text-slate-600">{c.financeMissing(missingText)}</p> : null}
                </div>
              )}
            </Section>

            <Section title={c.campaignsTitle} description={c.campaignsDesc} testId="farm-campaign-list">
              <DataTable
                columns={[
                  { key: 'name', label: c.colCampaign },
                  { key: 'year', label: c.colStartYear },
                  { key: 'starts', label: c.colStartsOn },
                  { key: 'ends', label: c.colEndsOn },
                  { key: 'status', label: c.colCampaignStatus },
                ]}
                rows={campaigns.map((campaign) => ({
                  key: String(campaign.id),
                  cells: {
                    name: campaign.name,
                    year: campaign.start_year ?? '—',
                    starts: formatDate(campaign.starts_on),
                    ends: formatDate(campaign.ends_on),
                    status: campaign.status ?? '—',
                  },
                }))}
                emptyMessage={c.emptyCampaigns}
                testId="farm-campaign-table"
              />
            </Section>

            <Section title={c.expensesTitle} description={c.expensesDesc} testId="farm-expense-list">
              <DataTable
                columns={[
                  { key: 'label', label: c.colExpense },
                  { key: 'category', label: c.colExpenseCategory },
                  { key: 'amount', label: c.colAmount, align: 'right' },
                  { key: 'spent', label: c.colSpentOn },
                  { key: 'quality', label: c.colDataQuality },
                ]}
                rows={expenses.map((expense) => ({
                  key: String(expense.id),
                  cells: {
                    label: expense.label,
                    category: expense.category,
                    amount: formatAmount(expense.amount, expense.currency ?? currency),
                    spent: formatDate(expense.spent_on),
                    quality: expense.is_estimated ? (
                      <Badge tone="warning">{qualityLabel(expense.data_quality)}</Badge>
                    ) : (
                      <Badge tone="success">{qualityLabel(expense.data_quality)}</Badge>
                    ),
                  },
                }))}
                emptyMessage={c.emptyExpenses}
                testId="farm-expense-table"
              />
            </Section>

            <Section title={c.saleLinksTitle} description={c.saleLinksDesc} testId="farm-sale-link-list">
              <DataTable
                columns={[
                  { key: 'document', label: c.colSaleDocument },
                  { key: 'quantity', label: c.colSaleQuantity, align: 'right' },
                  { key: 'amount', label: c.colSaleAmount, align: 'right' },
                  { key: 'sold', label: c.colSoldOn },
                ]}
                rows={saleLinks.map((link) => ({
                  key: String(link.id),
                  cells: {
                    document: link.sale_document_id !== null ? `#${link.sale_document_id}` : '—',
                    quantity: formatQuantity(link.quantity, link.unit),
                    amount: formatAmount(link.amount, link.currency ?? currency),
                    sold: formatDate(link.sold_on),
                  },
                }))}
                emptyMessage={c.emptySaleLinks}
                testId="farm-sale-link-table"
              />
            </Section>

            <Section title={c.campaignProfitabilityTitle} description={c.campaignProfitabilityDesc} testId="farm-campaign-profitability-list">
              <DataTable
                columns={[
                  { key: 'campaign', label: c.colCampaign },
                  { key: 'revenue', label: c.financeStatRevenue, align: 'right' },
                  { key: 'costs', label: c.financeStatCosts, align: 'right' },
                  { key: 'margin', label: c.colMargin, align: 'right' },
                  { key: 'reliable', label: c.colReliable },
                ]}
                rows={profitability.map((row) => ({
                  key: `${row.axis_id ?? 'none'}-${row.campaign_name}`,
                  cells: {
                    campaign: row.campaign_name,
                    revenue: formatAmount(row.revenue_recorded, row.currency ?? currency),
                    costs: formatAmount(row.costs_total, row.currency ?? currency),
                    margin: formatAmount(row.margin_estimated, row.currency ?? currency),
                    reliable: row.is_reliable ? (
                      <Badge tone="success">{c.yes}</Badge>
                    ) : (
                      <Badge tone="warning">{c.no}</Badge>
                    ),
                  },
                }))}
                emptyMessage={c.emptyCampaignProfitability}
                testId="farm-campaign-profitability-table"
              />
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
