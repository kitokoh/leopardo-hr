'use client';

import { Suspense, useEffect, useState } from 'react';
import { useSearchParams, useRouter } from 'next/navigation';
import Link from 'next/link';
import { motion, AnimatePresence } from 'framer-motion';
import {
  ArrowLeft,
  ArrowRight,
  Building2,
  Check,
  CreditCard,
  Lock,
  Rocket,
  Shield,
  ShieldCheck,
  Sparkles,
  Zap,
} from 'lucide-react';
import { Navbar, Footer } from '@/modules/vitrine';
import { useVitrineLocale } from '@/modules/vitrine/lib/vitrine-locale';
import { FREE_GUIDED_TRIAL_HREF, getCheckoutCopy, type CheckoutPlanKey } from '@/modules/vitrine/data/checkout';
import { Button } from '@/modules/vitrine/components/common';

/* ─────────────────────────────────────────────
   PLAN CONFIG
   Montants alignés sur PlanSeeder (api/database/seeders/PlanSeeder.php,
   schéma canonique #2977/#3919) :
   Free 0€/5 emp · Pilot 29€/mois (24,17€/mois en annuel = 290 €/an, 30 employés) ·
   Operations 79€/mois (65,83€/mois en annuel = 790 €/an, 200 employés) · Enterprise sur devis. (ADR-0014)
   Tarif annuel affiché au mois (24,17/65,83 €) — équivalent exact 290/790 €/an (PlanSeeder).
   La souscription payante est confirmée sur Stripe Checkout.
───────────────────────────────────────────── */
// #4791 : prix annuel exact (290/790 €/an ÷ 12) — affiché avec le séparateur
// décimal de la locale (24,17 € en fr/tr/ar, 24.17 en en).
function formatPrice(value: number | null, locale: string): string {
  if (value === null) return '';
  const isWhole = Number.isInteger(value);
  const intl = locale === 'en' ? 'en-US' : locale === 'tr' ? 'tr-TR' : locale === 'ar' ? 'ar-EG' : 'fr-FR';
  return value.toLocaleString(intl, {
    minimumFractionDigits: isWhole ? 0 : 2,
    maximumFractionDigits: isWhole ? 0 : 2,
  });
}

const PLAN_CONFIG = {
  pilot: {
    icon: Rocket,
    color: 'blue',
    gradient: 'from-blue-500 to-indigo-600',
    priceMonthly: 29,
    priceAnnual: 24.17,
    savings: 58,
  },
  operations: {
    icon: Zap,
    color: 'emerald',
    gradient: 'from-emerald-500 to-cyan-600',
    // ADR-0014 : 79 €/mois, 66 €/mois annuel (790 €/an)
    priceMonthly: 79,
    priceAnnual: 65.83,
    savings: 158,
  },
  enterprise: {
    icon: Building2,
    color: 'violet',
    gradient: 'from-violet-500 to-fuchsia-600',
    priceMonthly: null,
    priceAnnual: null,
    savings: 0,
  },
} as const;

type PlanKey = keyof typeof PLAN_CONFIG;

function checkoutLoginHref(plan: string, billing: string): string {
  const checkoutParams = new URLSearchParams({ plan, billing });
  const loginParams = new URLSearchParams({
    next: `/business/checkout?${checkoutParams.toString()}`,
  });
  return `/auth/login?${loginParams.toString()}`;
}

// Anciens slugs de plans (pré #2907) : redirigés vers les clés canoniques
// pilot/operations/enterprise (#2977/#3919) — compat d'URLs, pas une vérité
// produit. Le plan Free (0 €/mois, 5 employés) EXISTE au backend depuis la
// recréation #2977 (PlanSeeder is_active) et est vendu sur la vitrine (#3883) ;
// « free » ne doit JAMAIS atterrir silencieusement sur le paywall Pilot :
// `/business/checkout?plan=free` rend un état « essai guidé » explicite (voir
// CheckoutInner) menant à /signup — jamais un formulaire de paiement.
const PLAN_ALIASES: Record<string, PlanKey> = {
  starter: 'pilot',
  business: 'operations',
  scale: 'enterprise',
  // ADR-0014 : Free est public mais gratuit → pas de checkout, redirection vers signup
  // (la page /checkout?plan=free redirige vers /signup?plan=free via getPlanHref)
  free: 'pilot',
};

/* ─────────────────────────────────────────────
   SANDBOX TEST CARD
───────────────────────────────────────────── */


/* ─────────────────────────────────────────────
   GOOGLE AUTH HREF
───────────────────────────────────────────── */
function StepIndicator({
  step,
  total,
  stepLabels,
}: {
  step: number;
  total: number;
  stepLabels: string[];
}) {
  return (
    <div className="flex items-center justify-center gap-0 mb-10">
      {Array.from({ length: total }).map((_, i) => (
        <div key={i} className="flex items-center">
          <div
            className={`flex items-center justify-center w-9 h-9 rounded-full font-black text-sm transition-all duration-300 ${
              i < step
                ? 'bg-emerald-700 text-white shadow-lg shadow-emerald-500/30'
                : i === step
                ? 'bg-slate-900 dark:bg-white text-white dark:text-slate-900 shadow-md'
                : 'bg-slate-100 dark:bg-slate-800 text-slate-500'
            }`}
          >
            {i < step ? <Check className="w-4 h-4" /> : i + 1}
          </div>
          <span
            className={`hidden sm:block ml-2 text-sm font-semibold transition-colors ${
              i === step ? 'text-slate-900 dark:text-white' : 'text-slate-400'
            }`}
          >
            {stepLabels[i]}
          </span>
          {i < total - 1 && (
            <div
              className={`hidden sm:block mx-4 h-px w-16 transition-colors duration-500 ${
                i < step ? 'bg-emerald-400' : 'bg-slate-200 dark:bg-slate-700'
              }`}
            />
          )}
        </div>
      ))}
    </div>
  );
}

/* ─────────────────────────────────────────────
   PLAN SUMMARY CARD
───────────────────────────────────────────── */
function PlanSummaryCard({
  plan,
  billing,
  onChangeBilling,
}: {
  plan: PlanKey;
  billing: 'monthly' | 'annual';
  onChangeBilling: (b: 'monthly' | 'annual') => void;
}) {
  const cfg = PLAN_CONFIG[plan];
  const Icon = cfg.icon;
  const { locale } = useVitrineLocale();
  const copy = getCheckoutCopy(locale);
  const planCopy = copy.plans[plan];
  const price = billing === 'annual' ? cfg.priceAnnual : cfg.priceMonthly;
  const priceLabel = price === null ? copy.quote : formatPrice(price, locale);

  // #4380 : rabais annuel calculé depuis le tarif (Pilot 29→24,17 = 17 %, Operations
  // 79→65,83 = 17 %) — badge statique remplacé par le calcul exact (#4791).
  const annualDiscountPct =
    billing === 'annual' && cfg.priceMonthly && cfg.priceAnnual
      ? Math.round((1 - cfg.priceAnnual / cfg.priceMonthly) * 100)
      : null;

  return (
    <div className="rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-xl shadow-slate-100/50 dark:shadow-slate-950/50">
      {/* Header */}
      <div className={`bg-gradient-to-r ${cfg.gradient} p-6`}>
        <div className="flex items-center gap-3 mb-4">
          <div className="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center">
            <Icon className="w-5 h-5 text-white" />
          </div>
          <div>
            <p className="text-white/80 text-xs font-semibold uppercase tracking-wider">{copy.planChosen}</p>
            <h3 className="text-white font-black text-xl">{planCopy.label}</h3>
          </div>
        </div>
        <div>
          <div className="flex items-baseline gap-1">
            {price !== null && <span className="text-white/70 text-sm">{copy.currencyLabel}</span>}
            <span className="text-white font-black text-5xl">{priceLabel}</span>
            {price !== null && <span className="text-white/70 text-sm">{copy.perMonth}</span>}
          </div>
          {billing === 'annual' && price !== null && (
            <p className="text-white/70 text-xs mt-1">
              {copy.billedAnnually.replace('{savings}', String(cfg.savings))}
            </p>
          )}
        </div>
      </div>

      {/* Billing toggle */}
      <div className="p-4 bg-transparent dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700">
        <div className="flex rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700">
            <button
              onClick={() => onChangeBilling('monthly')}
              className={`flex-1 py-2.5 text-sm font-bold transition-all duration-200 ${
                billing === 'monthly'
                  ? 'bg-slate-900 dark:bg-white text-white dark:text-slate-900'
                  : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'
              }`}
            >
              {copy.monthly}
            </button>
            <button
              onClick={() => onChangeBilling('annual')}
              className={`flex-1 py-2.5 text-sm font-bold transition-all duration-200 ${
                billing === 'annual'
                  ? 'bg-emerald-700 text-white'
                  : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'
              }`}
            >
              {copy.annual}
              {annualDiscountPct !== null && (
                <span className="ml-1.5 text-xs font-black">-{annualDiscountPct}%</span>
              )}
            </button>
          </div>
      </div>

      {/* Features */}
      <ul className="p-5 space-y-2.5">
        {planCopy.features.map((f) => (
          <li key={f} className="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-300">
            <Check className="w-4 h-4 text-emerald-500 flex-shrink-0" />
            {f}
          </li>
        ))}
      </ul>

      {/* Badge */}
      <div className="px-5 pb-5">
        <div className="flex items-center gap-2 px-4 py-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50">
          <Sparkles className="w-4 h-4 text-emerald-700 dark:text-emerald-400 flex-shrink-0" />
          <p className="text-sm font-semibold text-emerald-800 dark:text-emerald-300">
            {copy.payment.secureNoticeBody}
          </p>
        </div>
      </div>
    </div>
  );
}

/* ─────────────────────────────────────────────
   TRUST BADGES
───────────────────────────────────────────── */
function TrustBadges() {
  const { locale } = useVitrineLocale();
  const copy = getCheckoutCopy(locale);
  return (
    <div className="mt-6 space-y-2">
      {[
        { icon: Lock, text: copy.trust.secure },
        { icon: ShieldCheck, text: copy.trust.rgpd },
        { icon: Shield, text: copy.trust.cancel },
      ].map(({ icon: Icon, text }) => (
        <div key={text} className="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
          <Icon className="w-3.5 h-3.5 text-emerald-500 flex-shrink-0" />
          {text}
        </div>
      ))}
    </div>
  );
}

/* ─────────────────────────────────────────────
   GOOGLE OAUTH BUTTON (reusable)
───────────────────────────────────────────── */
function StepRecap({
  plan,
  billing,
  onChangeBilling,
  onNext,
}: {
  plan: PlanKey;
  billing: 'monthly' | 'annual';
  onChangeBilling: (b: 'monthly' | 'annual') => void;
  onNext: () => void;
}) {
  const cfg = PLAN_CONFIG[plan];
  const price = billing === 'annual' ? cfg.priceAnnual : cfg.priceMonthly;
  const { locale } = useVitrineLocale();
  const copy = getCheckoutCopy(locale);
  const priceLabel = price === null ? copy.quote : formatPrice(price, locale);

  return (
    <motion.div
      initial={{ opacity: 0, x: 30 }}
      animate={{ opacity: 1, x: 0 }}
      exit={{ opacity: 0, x: -30 }}
      transition={{ duration: 0.3 }}
    >
      <h2 className="text-2xl font-black text-slate-900 dark:text-white mb-2">
        {copy.recap.title}
      </h2>
      <p className="text-slate-500 dark:text-slate-400 mb-8">
        {copy.recap.subtitle}
      </p>

      <PlanSummaryCard plan={plan} billing={billing} onChangeBilling={onChangeBilling} />

      <div className="mt-6 p-4 rounded-2xl border border-blue-200 bg-blue-50 text-sm text-blue-800 dark:border-blue-900/50 dark:bg-blue-950/30 dark:text-blue-300">
        {copy.payment.secureNoticeBody}
      </div>

      <div className="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
        <span>{copy.recap.wrongPlan} </span>
        <Link href="/business/pricing" className="font-semibold text-emerald-600 hover:text-emerald-700 underline underline-offset-2">
          {copy.recap.viewAllPlans}
        </Link>
      </div>

      <button
        onClick={onNext}
        className="mt-8 w-full flex items-center justify-center gap-2.5 py-4 bg-gradient-to-r from-emerald-700 to-emerald-800 text-white font-black rounded-2xl hover:from-emerald-800 hover:to-cyan-700 transition-all duration-300 shadow-lg shadow-emerald-500/25 hover:shadow-emerald-500/40 hover:scale-[1.01] active:scale-[0.99] text-base"
      >
        <>
          {price === null
            ? copy.quote
            : copy.recap.continueCta.replace('{price}', formatPrice(price, locale))}{' '}
          <ArrowRight className="w-5 h-5" />
        </>
      </button>
    </motion.div>
  );
}

function StepPayment({
  plan,
  billing,
  onBack,
}: {
  plan: PlanKey;
  billing: 'monthly' | 'annual';
  onBack: () => void;
}) {
  const router = useRouter();
  const cfg = PLAN_CONFIG[plan];
  const price = billing === 'annual' ? cfg.priceAnnual : cfg.priceMonthly;
  const { locale } = useVitrineLocale();
  const copy = getCheckoutCopy(locale);

  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [checkoutUnavailable, setCheckoutUnavailable] = useState(false);
  const [loginRequired, setLoginRequired] = useState(false);
  const annualTotal = cfg.priceMonthly === null ? null : cfg.priceMonthly * 12 - cfg.savings;
  const amountDue = billing === 'annual' ? annualTotal : cfg.priceMonthly;

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (plan === 'enterprise') {
      router.push('/business/contact?topic=enterprise');
      return;
    }

    setLoading(true);
    setError('');
    setLoginRequired(false);

    try {
      const origin = window.location.origin;
      const success = new URL('/business/checkout/success', origin);
      success.searchParams.set('lang', locale);
      success.searchParams.set('plan', plan);
      success.searchParams.set('billing', billing);
      const cancel = new URL('/business/checkout', origin);
      cancel.searchParams.set('plan', plan);
      cancel.searchParams.set('billing', billing);
      cancel.searchParams.set('lang', locale);

      const res = await fetch('/api/billing/checkout', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          plan,
          billing,
          success_url: success.toString(),
          cancel_url: cancel.toString(),
        }),
      });

      const data = await res.json();

      if (data.success && data.checkout_url) {
        window.location.assign(data.checkout_url);
      } else if (data.error === 'AUTHENTICATION_REQUIRED') {
        setLoginRequired(true);
        setError(data.message || copy.payment.loginRequired);
      } else if (data.error === 'CHECKOUT_UNAVAILABLE') {
        // #4952 : fail-closed voulu (#2628/#2665) mais tunnel mort — on
        // propose le parcours d'essai sans carte au lieu d'un cul-de-sac.
        setCheckoutUnavailable(true);
        setError(data.message || copy.payment.errors.generic);
      } else {
        setError(data.message || copy.payment.errors.generic);
      }
    } catch {
      setError(copy.payment.errors.network);
    } finally {
      setLoading(false);
    }
  }

  return (
    <motion.div
      initial={{ opacity: 0, x: 30 }}
      animate={{ opacity: 1, x: 0 }}
      exit={{ opacity: 0, x: -30 }}
      transition={{ duration: 0.3 }}
    >
      <button
        onClick={onBack}
        className="flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 mb-6 transition-colors"
      >
        <ArrowLeft className="w-4 h-4" /> {copy.back}
      </button>

      <h2 className="text-2xl font-black text-slate-900 dark:text-white mb-1">
        {copy.payment.title}
      </h2>

      <div className="mt-3 mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-800/50 dark:bg-emerald-950/30">
        <div className="flex items-start gap-3">
          <div className="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl bg-white/70 dark:bg-black/10">
            <CreditCard className="h-4 w-4 text-emerald-700 dark:text-emerald-400" />
          </div>
          <div>
            <p className="mb-1 text-sm font-bold text-slate-900 dark:text-white">
              {copy.payment.secureNoticeTitle}
            </p>
            <p className="text-xs text-slate-700 dark:text-slate-300">
              {copy.payment.secureNoticeBody}
            </p>
          </div>
        </div>
      </div>

      <form onSubmit={handleSubmit} className="space-y-4">
        {error && (
          <motion.p
            initial={{ opacity: 0, y: -8 }}
            animate={{ opacity: 1, y: 0 }}
            role="alert"
            aria-live="assertive"
            className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-600 dark:border-red-800/50 dark:bg-red-950/30 dark:text-red-400"
          >
            {error}
          </motion.p>
        )}

        {loginRequired && (
          <Link
            href={checkoutLoginHref(plan, billing)}
            className="inline-flex items-center gap-2 rounded-xl border border-emerald-300 bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 hover:bg-emerald-50 dark:bg-slate-900 dark:text-emerald-300"
          >
            {copy.payment.loginCta}
            <ArrowRight className="h-4 w-4" />
          </Link>
        )}

        {checkoutUnavailable && (
          <div className="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm dark:border-amber-800/60 dark:bg-amber-950/30">
            <p className="font-bold text-amber-800 dark:text-amber-300">{copy.checkoutUnavailableTitle}</p>
            <div className="mt-3 flex flex-wrap gap-2">
              <Link
                href="/business/demo"
                className="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800"
              >
                {copy.checkoutUnavailableCtaTrial}
              </Link>
              <Link
                href="/business/contact"
                className="rounded-xl border border-amber-300 bg-white px-4 py-2 text-xs font-bold text-amber-800 transition hover:bg-amber-100 dark:bg-slate-900 dark:text-amber-300"
              >
                {copy.checkoutUnavailableCtaContact}
              </Link>
            </div>
          </div>
        )}

        <div className="rounded-2xl border border-slate-200 p-4 dark:border-slate-700 dark:bg-slate-800/50">
          <div className="flex items-center justify-between text-sm">
            <span className="text-slate-600 dark:text-slate-400">
              {copy.payment.planRow.replace('{label}', copy.plans[plan].label)}
            </span>
            <span className="font-bold text-slate-900 dark:text-white">
              {price === null ? copy.quote : copy.currencyLabel + ' ' + formatPrice(price, locale) + copy.perMonth}
            </span>
          </div>
          {billing === 'annual' && annualTotal !== null && (
            <p className="mt-1 text-right text-xs text-slate-500 dark:text-slate-400">
              {copy.payment.annualCharge.replace('{amount}', copy.currencyLabel + ' ' + formatPrice(annualTotal, locale))}
            </p>
          )}
          <div className="mt-3 flex items-center justify-between border-t border-slate-200 pt-3 dark:border-slate-700">
            <span className="font-bold text-slate-900 dark:text-white">{copy.payment.dueToday}</span>
            <span className="text-lg font-black text-emerald-700 dark:text-emerald-400">
              {amountDue === null ? copy.quote : copy.currencyLabel + ' ' + formatPrice(amountDue, locale)}
            </span>
          </div>
        </div>

        <Button
          type="submit"
          size="lg"
          fullWidth
          loading={loading}
          icon={loading ? undefined : <Lock className="h-4 w-4" />}
          iconPosition="left"
          className="rounded-2xl"
        >
          {loading ? copy.payment.processing : copy.payment.submitCta}
        </Button>

        <p className="text-center text-xs text-slate-400">
          {copy.payment.legal.prefix}{' '}
          <Link href="/terms" className="underline underline-offset-2 hover:text-slate-600">
            {copy.payment.legal.terms}
          </Link>{' '}
          {copy.payment.legal.and}{' '}
          <Link href="/privacy" className="underline underline-offset-2 hover:text-slate-600">
            {copy.payment.legal.privacy}
          </Link>
          {copy.payment.legal.suffix}
        </p>
      </form>
    </motion.div>
  );
}

/* ─────────────────────────────────────────────
   CHECKOUT INNER (uses useSearchParams)
───────────────────────────────────────────── */
function CheckoutInner() {
  const searchParams = useSearchParams();
  const router = useRouter();
  // Clés canoniques pilot/operations/enterprise (Closes #3247, #3919) ; les
  // anciens slugs (starter/business/scale/free) sont des alias doux pour la
  // compat des URLs (voir PLAN_ALIASES).
  const rawPlan = (searchParams.get('plan') || 'pilot') as string;
  const resolvedPlan = PLAN_ALIASES[rawPlan] ?? rawPlan;
  // #3326 : plan inconnu → fallback sur la clé canonique 'pilot' (#4209) —
  // 'starter' n'est pas une clé de PLAN_CONFIG et provoquait un TypeError.
  const plan: PlanKey = (resolvedPlan in PLAN_CONFIG ? resolvedPlan : 'pilot') as PlanKey;
  const billingParam = searchParams.get('billing');
  const rawBilling = billingParam === 'monthly' || billingParam === 'annual' ? billingParam : null;
  const { direction } = useVitrineLocale();

  const totalSteps = 2;
  const { locale } = useVitrineLocale();
  const copy = getCheckoutCopy(locale);
  const stepLabels = [copy.steps.recap, copy.steps.payment];

  const [step, setStep] = useState(0);
  const [billing, setBilling] = useState<'monthly' | 'annual'>(rawBilling ?? 'annual');
  // Sync billing from URL
  useEffect(() => {
    if (rawBilling) setBilling(rawBilling);
  }, [rawBilling]);

  // #4195 : le plan Free existe au backend (#2977) et la vitrine le vend
  // (#3883) — une URL profonde ?plan=free ne doit pas présenter un paywall
  // Pilot silencieux. État « essai guidé » explicite vers /signup.
  if (rawPlan === 'free') {
    return (
      <div dir={direction} className={`min-h-screen bg-white `}>
        <Navbar />
        <main className="py-24 px-4 sm:px-6 lg:px-8">
          <div className="max-w-xl mx-auto text-center">
            <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-500/[0.08] border border-emerald-500/15 text-emerald-700 dark:text-emerald-400 text-sm font-semibold mb-6">
              {copy.free.badge}
            </div>
            <h1 className="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white mb-4">
              {copy.free.title}
            </h1>
            <p className="text-slate-500 dark:text-slate-400 mb-8">
              {copy.free.body}
            </p>
            <Link
              href={FREE_GUIDED_TRIAL_HREF}
              className="inline-flex items-center gap-3 px-8 py-4 bg-gradient-to-r from-emerald-700 to-emerald-800 text-white text-lg font-bold rounded-2xl hover:from-emerald-800 hover:to-emerald-900 transition-all shadow-xl shadow-emerald-500/20"
            >
              {copy.free.cta}
            </Link>
            <p className="mt-6 text-sm text-slate-500 dark:text-slate-400">
              <Link href="/business/pricing" className="text-emerald-700 dark:text-emerald-400 hover:underline">
                {copy.free.seePricing}
              </Link>
            </p>
          </div>
        </main>
        <Footer />
      </div>
    );
  }

  return (
    <div
      dir={direction}
      className={`min-h-screen bg-white `}
    >
      <Navbar />

      <main className="py-16 px-4 sm:px-6 lg:px-8">
        <div className="max-w-5xl mx-auto">
          {/* Back to pricing */}
          <Link
            href="/business/pricing"
            className="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 mb-8 transition-colors"
          >
            <ArrowLeft className="w-4 h-4" />
            {copy.backToPricing}
          </Link>

          <StepIndicator step={step} total={totalSteps} stepLabels={stepLabels} />

          <div className="grid grid-cols-1 lg:grid-cols-[1fr_400px] gap-10 items-start">
            {/* Left — Wizard */}
            <div className="bg-white dark:bg-slate-900 rounded-3xl p-8 shadow-xl shadow-slate-100/50 dark:shadow-slate-950/50 border border-slate-200 dark:border-slate-800">
              <AnimatePresence mode="wait">
                {step === 0 && (
                  <StepRecap
                    key="recap"
                    plan={plan}
                    billing={billing}
                    onChangeBilling={setBilling}
                    onNext={() =>
                      plan === 'enterprise'
                        ? router.push('/business/contact?topic=enterprise')
                        : setStep(1)
                    }
                  />
                )}
                {step === 1 && (
                  <StepPayment
                    key="payment"
                    plan={plan}
                    billing={billing}
                    onBack={() => setStep(0)}
                  />
                )}
              </AnimatePresence>
            </div>

            {/* Right — Summary (desktop) */}
            <div className="hidden lg:block sticky top-24">
              <PlanSummaryCard plan={plan} billing={billing} onChangeBilling={setBilling} />
              <TrustBadges />
            </div>
          </div>
        </div>
      </main>

      <Footer />
    </div>
  );
}

/* ─────────────────────────────────────────────
   PAGE EXPORT
───────────────────────────────────────────── */
export default function CheckoutPage() {
  return (
    <Suspense
      fallback={
        <div className="min-h-screen flex items-center justify-center bg-transparent">
          <motion.div
            animate={{ rotate: 360 }}
            transition={{ duration: 1, repeat: Infinity, ease: 'linear' }}
            className="w-10 h-10 border-4 border-emerald-500/20 border-t-emerald-500 rounded-full"
          />
        </div>
      }
    >
      <CheckoutInner />
    </Suspense>
  );
}

