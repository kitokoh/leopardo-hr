'use client';

import { useCallback, useEffect, useState, useSyncExternalStore } from 'react';
import { motion } from 'framer-motion';
import { ApiError, apiFetch } from '@/lib/api-client';
import { ModulePageShell } from '@/components/module-page-shell';
import { getCopy, getPreferredLocale, toIntlLocale, type AppLocale } from '@/lib/i18n';
import { t as catalogT, interpolate } from '@/lib/i18n/locale-catalog';
import { CreditCard, Download, ExternalLink, FileText, Loader2, ShieldCheck, Sparkles, XCircle } from 'lucide-react';

const emptySubscribe = () => () => {};

type Subscription = {
  id: number | string;
  plan: string;
  status: string;
  payment_method?: string | null;
  current_period_start?: string | null;
  current_period_end?: string | null;
  cancelled_at?: string | null;
};

type Invoice = {
  id: number;
  number?: string | null;
  amount: number;
  currency: string;
  total: number;
  status: string;
  due_date?: string | null;
  paid_at?: string | null;
};

// #7764 — crédits IA achetables (spec MISSION_ESPACE_CLIENT §3.4). Section
// strictement FACULTATIVE : aucun blocage d'abonnement si jamais achetée.
type AiCreditPack = {
  code: string;
  tokens: number;
  price_eur_cents: number;
};

type AiCreditEntry = {
  id: number;
  delta: number;
  reason: string;
  reference?: string | null;
  created_at?: string | null;
};

type AiCredits = {
  balance: number;
  packs: AiCreditPack[];
  history: AiCreditEntry[];
};

// Codes canoniques PlanCode (free|pilot|operations|enterprise, #2977/#3919).
// Les codes legacy starter/business (pré-rename) sont mappés vers pilot/operations
// comme sur la vitrine (#4209) — le backend les rejette en 422 (Rule::in).
// ADR-0014 : noms canoniques Free/Pilot/Operations/Enterprise
// Includes legacy aliases for backward compatibility with old tenants
const PLAN_LABELS: Record<string, string> = {
  free: 'Free',
  pilot: 'Pilot',
  operations: 'Operations',
  enterprise: 'Enterprise',
  // Legacy aliases (anciens tenants créés avant ADR-0014)
  starter: 'Pilot',
  business: 'Operations',
};

function checkoutPlanFor(plan: string): 'pilot' | 'operations' | 'enterprise' | null {
  switch (plan) {
    case 'pilot':
    case 'starter':
      return 'pilot';
    case 'operations':
    case 'business':
      return 'operations';
    case 'enterprise':
      return 'enterprise';
    default:
      return null;
  }
}

function statusLabel(key: string, copy: ReturnType<typeof getCopy>): string {
  const labels: Record<string, string> = {
    active: copy.billing.statusActive,
    cancelled: copy.billing.statusCancelled,
    past_due: copy.billing.statusPastDue,
    paid: copy.billing.statusPaid,
    pending: copy.billing.statusPending,
  };
  return labels[key] ?? key;
}
function formatMessage(template: string, values: Record<string, string | number>): string {
  return template.replace(/\{(\w+)\}/g, (match, name: string) =>
    name in values ? String(values[name]) : match
  );
}


const STATUS_LABELS: Record<string, { label: string; className: string }> = {
  active: { label: '', className: 'bg-emerald-50 text-emerald-700' },
  cancelled: { label: '', className: 'bg-red-50 text-red-700' },
  past_due: { label: '', className: 'bg-amber-50 text-amber-700' },
  paid: { label: '', className: 'bg-emerald-50 text-emerald-700' },
  pending: { label: '', className: 'bg-amber-50 text-amber-700' },
};

export default function BillingPage() {
  const locale = useSyncExternalStore<AppLocale>(emptySubscribe, getPreferredLocale, () => 'fr');
  const copy = getCopy(locale);
  const [subscription, setSubscription] = useState<Subscription | null>(null);
  const [invoices, setInvoices] = useState<Invoice[]>([]);
  const [aiCredits, setAiCredits] = useState<AiCredits | null>(null);
  const [aiCreditsError, setAiCreditsError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [actionLoading, setActionLoading] = useState<string | null>(null);

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const [subRes, invRes] = await Promise.all([
        apiFetch('/billing/subscription').catch((err) => {
          if (err instanceof ApiError && err.status === 404) return null;
          throw err;
        }),
        apiFetch('/billing/invoices'),
      ]);

      if (subRes) {
        const subData = await subRes.json() as { data?: Subscription | null };
        setSubscription(subData.data ?? null);
      } else {
        setSubscription(null);
      }

      const invData = await invRes.json() as { data?: Invoice[] };
      setInvoices(Array.isArray(invData.data) ? invData.data : []);

      // Crédits IA (#7764) — chargement séparé et NON bloquant : un échec ici
      // n'empêche jamais l'affichage de l'abonnement et des factures.
      try {
        const aiRes = await apiFetch('/billing/ai-credits');
        const aiData = await aiRes.json() as { data?: AiCredits };
        setAiCredits(aiData.data ?? null);
        setAiCreditsError(null);
      } catch (aiErr) {
        setAiCredits(null);
        setAiCreditsError(
          aiErr instanceof ApiError ? aiErr.message : catalogT(locale, 'billing.ai_credits.load_error'),
        );
      }
    } catch (err) {
      setError(err instanceof ApiError ? err.message : copy.billing.loadError);
    } finally {
      setLoading(false);
    }
  // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  useEffect(() => { void load(); }, [load]);

  const formatCurrency = (val: number, currency = 'EUR') =>
    new Intl.NumberFormat(toIntlLocale(locale), { style: 'currency', currency }).format(val || 0);

  const formatTokens = (val: number) =>
    new Intl.NumberFormat(toIntlLocale(locale)).format(val || 0);

  const renewalPlan = subscription ? checkoutPlanFor(subscription.plan) : null;

  const aiCreditReasonLabel = (reason: string, loc: AppLocale): string => {
    const known = ['purchase', 'consumption', 'adjustment'];
    return known.includes(reason) ? catalogT(loc, `billing.ai_credits.reason_${reason}`, reason) : reason;
  };

  const handlePortal = async () => {
    setActionLoading('portal');
    setError(null);
    try {
      const origin = window.location.origin;
      const res = await apiFetch('/billing/portal', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ return_url: `${origin}/billing` }),
      });
      const data = await res.json() as { data?: { portal_url?: string } };
      if (data.data?.portal_url) {
        window.location.href = data.data.portal_url;
      } else {
        setError(copy.billing.noPaymentAccount);
      }
    } catch (err) {
      setError(err instanceof ApiError ? err.message : copy.billing.noPaymentAccount);
    } finally {
      setActionLoading(null);
    }
  };

  const handleCancel = async () => {
    if (subscription?.payment_method === 'stripe') {
      await handlePortal();
      return;
    }

    if (!confirm(copy.billing.cancelConfirm)) return;
    setActionLoading('cancel');
    setError(null);
    try {
      await apiFetch('/billing/subscription/cancel', {
        method: 'POST',
        body: JSON.stringify({}),
      });
      await load();
    } catch (err) {
      setError(err instanceof ApiError ? err.message : copy.billing.cancelError);
    } finally {
      setActionLoading(null);
    }
  };

  const handleCheckout = async (plan: 'pilot' | 'operations' | 'enterprise') => {
    setActionLoading(`checkout-${plan}`);
    setError(null);
    try {
      const origin = window.location.origin;
      const res = await apiFetch('/billing/checkout', {
        method: 'POST',
        body: JSON.stringify({
          plan,
          success_url: `${origin}/billing?checkout=success`,
          cancel_url: `${origin}/billing?checkout=cancelled`,
        }),
      });
      const data = await res.json() as { data?: { checkout_url?: string } };
      if (data.data?.checkout_url) {
        window.location.href = data.data.checkout_url;
      }
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Le paiement en ligne n\'est pas encore configuré pour ce compte.');
    } finally {
      setActionLoading(null);
    }
  };

  const handleBuyAiPack = async (pack: string) => {
    setActionLoading(`ai-pack-${pack}`);
    setAiCreditsError(null);
    try {
      const origin = window.location.origin;
      const res = await apiFetch('/billing/ai-credits/checkout', {
        method: 'POST',
        body: JSON.stringify({
          pack,
          success_url: `${origin}/billing?ai_credits=success`,
          cancel_url: `${origin}/billing?ai_credits=cancelled`,
        }),
      });
      const data = await res.json() as { data?: { checkout_url?: string } };
      if (data.data?.checkout_url) {
        window.location.href = data.data.checkout_url;
      }
    } catch (err) {
      setAiCreditsError(
        err instanceof ApiError ? err.message : catalogT(locale, 'billing.ai_credits.checkout_error'),
      );
    } finally {
      setActionLoading(null);
    }
  };

  const downloadInvoicePdf = async (id: number) => {
    try {
      const res = await apiFetch(`/billing/invoices/${id}/pdf`);
      const blob = await res.blob();
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `facture-${id}.pdf`;
      a.click();
      URL.revokeObjectURL(url);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : copy.billing.downloadError);
    }
  };

  return (
    <ModulePageShell
      title={copy.billing.title}
      subtitle={copy.billing.subtitle}
      accentClassName="bg-gradient-to-br from-emerald-500/10 via-white to-white"
    >
      {error ? (
        <div className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>
      ) : null}

      {loading ? (
        <div className="py-16 text-center text-slate-400">Chargement...</div>
      ) : (
        <>
          <div className="rounded-2xl border border-app-border bg-white p-6 shadow-sm">
            <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
              <div>
                <p className="text-xs font-bold uppercase tracking-widest text-slate-500">Abonnement actuel</p>
                {subscription ? (
                  <>
                    <h2 className="mt-2 text-2xl font-black text-slate-950">
                      {PLAN_LABELS[subscription.plan] ?? subscription.plan}
                    </h2>
                    <p className="mt-1 text-sm text-slate-500">
                      {subscription.current_period_start && subscription.current_period_end
                        ? formatMessage(copy.billing.periodRange, {
                            start: new Date(subscription.current_period_start).toLocaleDateString(toIntlLocale(locale)),
                            end: new Date(subscription.current_period_end).toLocaleDateString(toIntlLocale(locale)),
                          })
                        : copy.billing.noActivePeriod}
                    </p>
                  </>
                ) : (
                  <h2 className="mt-2 text-xl font-bold text-slate-500">Aucun abonnement actif</h2>
                )}
              </div>
              {subscription ? (
                <span className={`inline-flex h-fit items-center gap-1 rounded-full px-3 py-1.5 text-xs font-bold uppercase ${STATUS_LABELS[subscription.status]?.className ?? 'bg-slate-100 text-slate-600'}`}>
                  <ShieldCheck className="h-3.5 w-3.5" />
                  {STATUS_LABELS[subscription.status] ? statusLabel(subscription.status, copy) : subscription.status}
                </span>
              ) : null}
            </div>

            <div className="mt-5 flex flex-wrap gap-3">
              {/* #3380 : plus d'upgrade self-service en payment_method manual
                  (changement de plan sans paiement). Le seul parcours d'upgrade
                  est « Payer en ligne » ci-dessous (checkout Stripe). */}
              {subscription?.status === 'active' ? (
                <button
                  onClick={handleCancel}
                  disabled={actionLoading === 'cancel' || actionLoading === 'portal'}
                  className="inline-flex items-center gap-2 rounded-xl border border-red-200 px-4 py-2 text-sm font-bold text-red-600 hover:bg-red-50 disabled:opacity-40"
                >
                  {subscription.payment_method === 'stripe'
                    ? <ExternalLink className="h-4 w-4" />
                    : <XCircle className="h-4 w-4" />}
                  {subscription.payment_method === 'stripe' ? copy.billing.manageStripeBilling : copy.billing.cancelLabel}
                </button>
              ) : subscription?.status === 'cancelled' && renewalPlan ? (
                <button
                  onClick={() => void handleCheckout(renewalPlan)}
                  disabled={actionLoading === `checkout-${renewalPlan}`}
                  className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700 disabled:opacity-40"
                >
                  <CreditCard className="h-4 w-4" /> {copy.billing.renewLabel}
                </button>
              ) : null}
            </div>

            <div className="mt-4 flex flex-wrap gap-3 border-t border-app-border pt-4">
              {(['pilot', 'operations', 'enterprise'] as const).map((plan) => (
                <button
                  key={`checkout-${plan}`}
                  onClick={() => handleCheckout(plan)}
                  disabled={actionLoading === `checkout-${plan}`}
                  className="inline-flex items-center gap-2 rounded-xl bg-slate-950 px-4 py-2 text-sm font-bold text-white hover:bg-slate-800 disabled:opacity-40"
                >
                  <CreditCard className="h-4 w-4" /> Payer en ligne — {PLAN_LABELS[plan]}
                </button>
              ))}
              <button
                onClick={handlePortal}
                disabled={actionLoading === 'portal'}
                className="inline-flex items-center gap-2 rounded-xl border border-app-border px-4 py-2 text-sm font-bold text-slate-700 hover:bg-transparent disabled:opacity-40"
              >
                <ExternalLink className="h-4 w-4" /> Portail de paiement
              </button>
            </div>
          </div>

          <section
            data-testid="ai-credits-section"
            className="rounded-2xl border border-app-border bg-white p-6 shadow-sm"
          >
            <div className="flex flex-col gap-1">
              <h2 className="flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-slate-800">
                <Sparkles className="h-4 w-4 text-emerald-600" />
                {catalogT(locale, 'billing.ai_credits.title')}
              </h2>
              <p className="text-sm text-slate-500">{catalogT(locale, 'billing.ai_credits.subtitle')}</p>
              <p className="text-xs text-slate-400">{catalogT(locale, 'billing.ai_credits.optional_note')}</p>
            </div>

            {aiCreditsError ? (
              <div className="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                {aiCreditsError}
              </div>
            ) : null}

            {aiCredits ? (
              <>
                <div className="mt-5">
                  <p className="text-xs font-bold uppercase tracking-widest text-slate-500">
                    {catalogT(locale, 'billing.ai_credits.balance_label')}
                  </p>
                  <p className="mt-1 text-3xl font-black tabular-nums text-slate-950" data-testid="ai-credits-balance">
                    {formatTokens(aiCredits.balance)}{' '}
                    <span className="text-sm font-bold text-slate-500">
                      {catalogT(locale, 'billing.ai_credits.tokens_unit')}
                    </span>
                  </p>
                </div>

                <div className="mt-4 flex flex-wrap gap-3 border-t border-app-border pt-4">
                  {aiCredits.packs.map((pack) => (
                    <button
                      key={`ai-pack-${pack.code}`}
                      onClick={() => handleBuyAiPack(pack.code)}
                      disabled={actionLoading === `ai-pack-${pack.code}`}
                      className="inline-flex items-center gap-2 rounded-xl bg-slate-950 px-4 py-2 text-sm font-bold text-white hover:bg-slate-800 disabled:opacity-40"
                    >
                      {actionLoading === `ai-pack-${pack.code}` ? (
                        <Loader2 className="h-4 w-4 animate-spin" />
                      ) : (
                        <CreditCard className="h-4 w-4" />
                      )}
                      {interpolate(catalogT(locale, 'billing.ai_credits.pack_label'), { code: pack.code.toUpperCase() })}
                      {' — '}
                      {formatTokens(pack.tokens)} {catalogT(locale, 'billing.ai_credits.tokens_unit')}
                      {' · '}
                      {formatCurrency(pack.price_eur_cents / 100)}
                    </button>
                  ))}
                </div>

                <div className="mt-5 border-t border-app-border pt-4">
                  <h3 className="text-xs font-bold uppercase tracking-wider text-slate-500">
                    {catalogT(locale, 'billing.ai_credits.history_title')}
                  </h3>
                  {aiCredits.history.length === 0 ? (
                    <p className="mt-2 text-sm text-slate-500">{catalogT(locale, 'billing.ai_credits.history_empty')}</p>
                  ) : (
                    <ul className="mt-2 divide-y divide-app-border">
                      {aiCredits.history.map((entry) => (
                        <li key={`ai-entry-${entry.id}`} className="flex items-center justify-between py-2 text-sm">
                          <span className="text-slate-600">
                            {aiCreditReasonLabel(entry.reason, locale)}
                            {entry.created_at
                              ? ` · ${new Date(entry.created_at).toLocaleDateString(toIntlLocale(locale))}`
                              : ''}
                          </span>
                          <span
                            className={`font-bold tabular-nums ${entry.delta >= 0 ? 'text-emerald-700' : 'text-slate-900'}`}
                          >
                            {entry.delta >= 0 ? '+' : ''}{formatTokens(entry.delta)}
                          </span>
                        </li>
                      ))}
                    </ul>
                  )}
                </div>
              </>
            ) : null}
          </section>

          <section className="overflow-hidden rounded-3xl border border-app-border bg-white shadow-sm">
            <div className="border-b border-app-border px-6 py-4">
              <h2 className="text-sm font-bold uppercase tracking-wider text-slate-800">Factures</h2>
            </div>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b border-app-border bg-transparent/50">
                    <th scope="col" className="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Numero</th>
                    <th scope="col" className="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Montant</th>
                    <th scope="col" className="px-4 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-500">Statut</th>
                    <th scope="col" className="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Echeance</th>
                    <th scope="col" className="px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-app-border">
                  {invoices.length === 0 ? (
                    <tr><td colSpan={5} className="px-6 py-10 text-center text-sm text-slate-500">Aucune facture pour le moment.</td></tr>
                  ) : invoices.map((invoice) => (
                    <tr key={invoice.id} className="transition-colors hover:bg-transparent/60">
                      <td className="px-6 py-4 font-bold text-slate-950">
                        <span className="flex items-center gap-2"><FileText className="h-4 w-4 text-slate-400" />{invoice.number ?? `#${invoice.id}`}</span>
                      </td>
                      <td className="px-4 py-4 text-right tabular-nums text-slate-900">{formatCurrency(invoice.total ?? invoice.amount, invoice.currency)}</td>
                      <td className="px-4 py-4 text-center">
                        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider ${STATUS_LABELS[invoice.status]?.className ?? 'bg-slate-100 text-slate-600'}`}>
                          {STATUS_LABELS[invoice.status] ? statusLabel(invoice.status, copy) : invoice.status}
                        </span>
                      </td>
                      <td className="px-4 py-4 text-slate-600">
                        {invoice.due_date ? new Date(invoice.due_date).toLocaleDateString(toIntlLocale(locale)) : '—'}
                      </td>
                      <td className="px-6 py-4 text-right">
                        <button onClick={() => downloadInvoicePdf(invoice.id)} className="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-emerald-700" title="Telecharger PDF">
                          <Download className="h-4 w-4" />
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </section>
        </>
      )}
    </ModulePageShell>
  );
}

// ADR-0014 : noms canoniques Free/Pilot/Operations/Enterprise — includes legacy
// aliases for backward compatibility with old tenants.
