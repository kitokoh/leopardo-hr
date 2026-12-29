'use client';

import React, { useReducer, useState, useRef, useCallback, useEffect } from 'react';
import Link from 'next/link';
import { useForm } from 'react-hook-form';
import { SignupProgress } from './SignupProgress';
import { useRouter } from 'next/navigation';
import { zodResolver } from '@hookform/resolvers/zod';
import { motion, AnimatePresence, MotionConfig } from 'framer-motion';
import {
  AlertCircle,
  ArrowLeft,
  ArrowRight,
  BarChart3,
  Building2,
  CalendarClock,
  Calculator,
  CheckCircle,
  Clock3,
  ClipboardCopy,
  Contact,
  Download,
  Fingerprint,
  Fuel,
  GraduationCap,
  Globe,
  KeyRound,
  LogIn,
  Mail,
  Megaphone,
  Phone,
  Rocket,
  ShieldCheck,
  Sparkles,
  Users,
  UtensilsCrossed,
  Wallet,
} from 'lucide-react';
import { GoogleAuthButton } from '@/modules/vitrine/components/GoogleAuthButton';
import { Input } from '@/modules/vitrine/components/common/Input';
import { Button } from '@/modules/vitrine/components/common/Button';
import { Card } from '@/modules/vitrine/components/common/Card';
import { signupFormSchema, SignupFormData } from '@/modules/vitrine/lib/validation';
import { submitSignupForm, submitVerifyForm, fetchTrialStatus, submitTrialPassword, createFormReducer, initialFormState, getLeadSource } from '@/modules/vitrine/lib/forms';
import { useAnalyticsForm } from '@/modules/vitrine/hooks/useAnalytics';
import { trackFunnelStep, FUNNEL_EVENTS } from '@/modules/vitrine/lib/funnel';
import { useVitrineLocale } from '@/modules/vitrine/lib/vitrine-locale';
import type { AppLocale } from '@/lib/i18n';
import type { SupportedCountryOption } from '@/modules/vitrine/domain/supported-countries';
import { fetchSupportedCountries } from '@/modules/vitrine/infrastructure/supported-countries-client';
import { isPackSignupSlug, packSolutionCode } from '@/modules/vitrine/domain/pack-signup';
import {
  normalizeTradeIntent,
  type TradeMode,
  type TradeProfile,
} from '@/modules/vitrine/domain/trade-intent';
import { packDisplayName } from '@/modules/vitrine/data/pack-pages';
import { t } from '@/lib/i18n/locale-catalog';
import { persistSignupSector, readSignupSectorFromUrl } from '@/lib/signup-sector';
import {
  applyDocumentLocale,
  normalizeLocale,
  storeAuthSession,
  type StoredAuthUser,
} from '@/lib/i18n';
import { apiFetch } from '@/lib/api-client';
import { PASSWORD_MIN_LENGTH, isPasswordAcceptable } from '@/lib/password-policy';

interface SignupFormProps {
  page?: string;
  onSuccess?: (data: SignupFormData) => void;
  onError?: (error: string) => void;
  className?: string;
}

// #7489 — parcours minimal demandé par le propriétaire : l'e-mail et le nom de
// l'espace, puis le code reçu par e-mail. Le choix du PROFIL (entreprise ou
// indépendant) et l'étape « outils + métier » ont été retirés du tunnel : le
// profil est désormais la PREMIÈRE question de l'entretien de préparation
// (#7493), posée à chaud dans l'espace — « êtes-vous seul(e) ou une équipe ? ».
// Aucun champ « rôle / taille / téléphone / profil » n'est affiché avant
// l'entrée dans l'espace.
type Step = 'form' | 'otp' | 'pending' | 'tracking' | 'success';

// #2469 : clé sessionStorage du token de provisioning (jamais dans l'URL).
const TRIAL_TOKEN_STORAGE_KEY = 'lp_trial_provisioning_token';
// Budget de polling : le job de provisioning peut légitimement épuiser ses
// 5 essais (backoff 30/60/120/300 → ~8 min) avant de basculer à `failed`.
// QA onboarding 2026-09-14 : avec un budget de 60 s (12 × 5 s), l'UI
// abandonnait AVANT que le backend ne tranche et affichait un message
// d'attente trompeur (« nous vous enverrons le lien par email ») alors que le
// statut réel était `failed` et qu'aucun email ne partait. On laisse au
// backend le temps d'écrire la vérité (5 min), avec un écran d'attente qui
// explique l'attente et permet d'actualiser.
const TRIAL_POLL_INTERVAL_MS = 5000;
const TRIAL_POLL_MAX_ATTEMPTS = 60;

// #7495 — renvoi du code OTP en 1 clic : délai avant de pouvoir renvoyer à
// nouveau (évite le spam du seau throttle:5,15 côté API).
const OTP_RESEND_COOLDOWN_S = 30;
// #7495 — jamais de spinner muet > 10 s : au-delà de ce délai, l'écran de
// préparation affiche un message de réassurance supplémentaire.
const PREPARING_LONG_WAIT_MS = 10_000;

function postSignupTarget(): string {
  const requestedNext = new URLSearchParams(window.location.search).get('next');
  if (
    requestedNext?.startsWith('/') &&
    !requestedNext.startsWith('//') &&
    !requestedNext.includes('\\')
  ) {
    return requestedNext;
  }
  return '/dashboard';
}

/**
 * #7235 — Outils HORIZONTAUX proposés à l'inscription. Les clés sont celles
 * du catalogue client (`@/lib/client-features`) et de l'allowlist serveur
 * (`Company::HORIZONTAL_TOOLS`) : elles sont revalidées côté API (fail-closed).
 * `TEAM_TOOL_KEYS` est masqué pour un profil Indépendant.
 */
/** Clés du catalogue i18n `signup.*` utilisées par les cartes du parcours. */
type SignupFormCopyKey = (typeof signupFormKeys)[number];

const selectClassName =
  'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-900 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-white';

type SignupFormCopy = Record<(typeof signupFormKeys)[number], string>;

// Clés du catalogue i18n partagé (shared/i18n/locales/*.json — source de
// vérité). Le record est construit via t() (garde PA2-I18N-014 : aucun
// littéral utilisateur ajouté dans le composant).
const signupFormKeys = ['badge', 'title', 'subtitle', 'progressAccount', 'progressVerify', 'progressReady', 'progressAria', 'audienceTitle', 'audienceSubtitle', 'audienceB2cTitle', 'audienceB2cDesc', 'audienceB2bTitle', 'audienceB2bDesc', 'profileTitle', 'profileSubtitle', 'profileCompanyTitle', 'profileCompanyDesc', 'profileCompanyBullet1', 'profileCompanyBullet2', 'profileCompanyBullet3', 'profileSoloTitle', 'profileSoloDesc', 'profileSoloBullet1', 'profileSoloBullet2', 'profileSoloBullet3', 'profileCompanyBadge', 'profileSoloBadge', 'toolsTitle', 'toolsSubtitle', 'toolsTeamGroup', 'toolsManagementGroup', 'toolsEmployees', 'toolsEmployeesDesc', 'toolsAttendance', 'toolsAttendanceDesc', 'toolsAbsences', 'toolsAbsencesDesc', 'toolsPayroll', 'toolsPayrollDesc', 'toolsAccounting', 'toolsAccountingDesc', 'toolsCrm', 'toolsCrmDesc', 'toolsReports', 'toolsReportsDesc', 'toolsMarketing', 'toolsMarketingDesc', 'toolsHint', 'verticalTitle', 'verticalSubtitle', 'verticalRestaurant', 'verticalRestaurantDesc', 'verticalFuel', 'verticalFuelDesc', 'verticalEdu', 'verticalEduDesc', 'verticalNone', 'verticalNoneDesc', 'continueLabel', 'stepProfileLabel', 'stepToolsLabel', 'stepIdentityLabel', 'soloNote', 'labelEmail', 'placeholderEmail', 'labelRole', 'rolePlaceholder', 'roleFounder', 'roleManager', 'roleHr', 'roleOperations', 'roleOther', 'labelTeamSize', 'teamPlaceholder', 'labelCountry', 'countryPlaceholder', 'labelPhone', 'placeholderPhone', 'operationsNote', 'agreePrefix', 'termsLink', 'privacyLink', 'agreeSuffix', 'submitLabel', 'submittingLabel', 'codeHint', 'haveAccount', 'loginCta', 'back', 'otpTitle', 'otpSentTo', 'otpInvalidLength', 'otpInvalidCode', 'otpVerifyError', 'verifyLabel', 'verifyingLabel', 'codeValidity', 'trackStatus', 'pendingTitle', 'pendingFallback', 'pendingNote', 'readyTitle', 'readySubtitle', 'accessCta', 'copyLink', 'linkCopied', 'linkEmailed', 'activateElsewhere', 'failedTitle', 'failedBody', 'timeoutTitle', 'timeoutBody', 'refreshStatus', 'preparingTitle', 'preparingBody', 'statusFor', 'statusEvery5s', 'successTitle', 'emailVerified', 'credsLabel', 'fieldEmail', 'fieldPassword', 'copyPasswordTitle', 'copied', 'credsSentByEmail', 'credsEmailed', 'trialNote', 'trialDaysUnit', 'trialNoteSuffix', 'downloadApp', 'changePasswordNote', 'setPasswordTitle', 'setPasswordSubtitle', 'setPasswordLabel', 'setPasswordConfirmLabel', 'setPasswordSubmit', 'setPasswordSubmitting', 'setPasswordSuccess', 'setPasswordTooWeak', 'setPasswordMismatch', 'setPasswordUnavailable', 'goToLogin', 'planSelected', 'planChange', 'packSelected', 'countryDetectionFailed', 'verifiedByGoogle', 'defaultError', 'otpResend', 'otpResending', 'otpResent', 'otpResendError', 'preparingLonger', 'supportCta'] as const;

function buildSignupFormCopy(locale: AppLocale): SignupFormCopy {
  const copy = {} as SignupFormCopy;
  for (const key of signupFormKeys) {
    copy[key] = t(locale, `signup.${key}`);
  }
  return copy;
}

export function SignupForm({
  page = '/business/signup',
  onSuccess,
  onError,
  className = '',
}: SignupFormProps) {
  const { locale } = useVitrineLocale();
  const c = buildSignupFormCopy(locale);

  const {
    register,
    handleSubmit,
    formState: { errors },
    reset,
    setValue,
    watch,
  } = useForm<SignupFormData>({
    resolver: zodResolver(signupFormSchema(locale)),
    mode: 'onBlur',
  });

  const [formState, dispatch] = useReducer(createFormReducer(), initialFormState);
  const { trackSignup } = useAnalyticsForm();
  const role = watch('role');
  const router = useRouter();

  // #10204 — audience commerciale (B2C/B2B) choisie au premier écran.
  // Optionnelle : sans réponse, le backend applique le défaut `b2c`. Le choix
  // est capturé par `setValue('audience', …)` pour partir avec le payload.
  const audience = watch('audience');

  // Repli pays : le pays n'est plus demandé (il est résolu côté serveur par
  // géolocalisation). Si le serveur ne peut PAS le détecter, il répond
  // `COUNTRY_REQUIRED` et on n'affiche le sélecteur QUE dans ce cas — le
  // formulaire reste minimal dans tous les autres.
  const [showCountryFallback, setShowCountryFallback] = useState(false);

  // Offre choisie sur /pricing (`?plan=<code>`), rappelée à l'utilisateur.
  // #7488 (décision #7487) : le paramètre est OPTIONNEL — `/business/signup` nu sert le
  // formulaire directement (fin du choix de plan à l'inscription) ; quand il
  // est présent (campagne ciblant une offre), le rappel reste affiché.
  const [selectedPlan, setSelectedPlan] = useState('');
  // Les contrôles restent inactifs dans le HTML serveur : l'URL (et donc le
  // pack à provisionner) n'est validée qu'au premier effet côté navigateur.
  // Cela évite une soumission native avant l'hydratation React.
  const [formReady, setFormReady] = useState(false);
  // #8462 (vague 4) — métier choisi sur la vitrine (`/business/signup?pack=<slug>`) :
  // l'espace est provisionné AVEC sa verticale (`solutions[]`, BC-25 #6693)
  // et l'entretien de préparation ne redemande pas le secteur. Slug inconnu
  // → ignoré silencieusement (fail-closed, parcours inchangé).
  const [selectedPack, setSelectedPack] = useState('');
  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    setSelectedPlan(params.get('plan') ?? '');
    const pack = params.get('pack');
    setSelectedPack(isPackSignupSlug(pack) ? pack : '');
    setFormReady(true);
  }, []);

  // #8454 — métier présélectionné : un visiteur venu d'une page métier
  // (`?sector=`) ne se verra PAS reposer la question « secteur » par
  // l'entretien de préparation. Capture en sessionStorage (le query param ne
  // survit pas au tunnel OTP/login ; valeur validée par allowlist, jamais de
  // réponse forgée). Confort uniquement : sans secteur valide, rien ne change.
  useEffect(() => {
    if (typeof window === 'undefined') return;
    const sector = readSignupSectorFromUrl(window.location.search);
    if (sector) {
      persistSignupSector(sector);
    }
  }, []);

  // BOS-O-02 / #8625 — intention du point d'entrée « Trade ».
  //
  // `/business/trade` envoie `?trade=international|domestic&profile=…`. Sans capture
  // ici, ces paramètres disparaissaient au premier rendu : le visiteur avait
  // bien été segmenté dans la vitrine, mais le tenant était provisionné sans
  // marché ni profil. `normalizeTradeIntent` applique l'allowlist (une valeur
  // forgée retombe sur le défaut) et écarte un profil incohérent avec le
  // marché — le serveur revalidera de toute façon.
  const [tradeIntent, setTradeIntent] = useState<{ mode?: TradeMode; profile?: TradeProfile }>({});
  useEffect(() => {
    if (typeof window === 'undefined') return;

    const params = new URLSearchParams(window.location.search);
    const requested = params.get('trade');

    if (!requested) return;

    const intent = normalizeTradeIntent({
      mode: requested,
      profile: params.get('profile'),
      action: 'create',
    });

    setTradeIntent({
      ...(intent.mode ? { mode: intent.mode } : {}),
      ...(intent.profile ? { profile: intent.profile } : {}),
    });
  }, []);

  // #4476 — pays supportés pour l'essai guidé (registre public #4217, fallback
  // statique si le backend est injoignable). Sans pays, l'API trial/signup
  // répond 422 et le tunnel se dégradait en capture de lead silencieuse.
  const [countries, setCountries] = useState<SupportedCountryOption[]>([]);
  useEffect(() => {
    let cancelled = false;
    fetchSupportedCountries().then((list) => {
      if (!cancelled) setCountries(list);
    });
    return () => {
      cancelled = true;
    };
  }, []);

  // QA onboarding 2026-09-14 — identité Google vérifiée (parcours « créer mon
  // compte avec Google ») : elle pré-remplit l'e-mail au lieu de le redemander.
  const [googleIdentity, setGoogleIdentity] = useState<{ email: string } | null>(null);

  // Multi-step state
  // #7489 — le tunnel s'ouvre directement sur les coordonnées (e-mail + nom de
  // l'espace) : plus d'écran de choix de profil avant la création du compte.
  const [currentStep, setCurrentStep] = useState<Step>('form');

  const [pendingEmail, setPendingEmail] = useState('');
  const [otpValues, setOtpValues] = useState<string[]>(['', '', '', '', '', '']);
  const [otpError, setOtpError] = useState('');
  const [isVerifying, setIsVerifying] = useState(false);
  const otpRefs = useRef<(HTMLInputElement | null)[]>([]);

  const [provisionedData, setProvisionedData] = useState<{
    manager?: { email: string };
    trial?: { days: number; ends_at: string };
    company?: { name: string };
  } | null>(null);
  const [pendingMessage, setPendingMessage] = useState('');

  // #2469 — suivi du provisioning du guided trial
  const [copied, setCopied] = useState(false);
  const [trialToken, setTrialToken] = useState<string | null>(() => {
    if (typeof window === 'undefined') return null;
    try {
      return sessionStorage.getItem(TRIAL_TOKEN_STORAGE_KEY);
    } catch {
      return null;
    }
  });
  const [trialStatus, setTrialStatus] = useState<'pending' | 'ready' | 'failed' | 'unknown'>('pending');
  const [trialLoginUrl, setTrialLoginUrl] = useState('');
  // Onboarding sans mailer : le prospect définit son mot de passe avec le
  // provisioning_token qu'il détient déjà (l'email d'accès est best-effort).
  const [passwordSet, setPasswordSet] = useState(false);
  // #7298 — vrai uniquement si le backend confirme l'envoi du lien d'accès par
  // e-mail (`access_sent`). Évite d'annoncer un e-mail jamais parti.
  const [accessSent, setAccessSent] = useState(false);
  // #9306 — quand l'e-mail d'accès n'est pas parti et qu'aucun mot de passe
  // n'est encore défini, l'API expose un lien d'activation : c'est le SEUL
  // chemin de connexion du manager. Sans lui, l'espace restait provisionné
  // mais inaccessible (constaté en live : password_set=false, access_sent=false).
  const [trialActivationUrl, setTrialActivationUrl] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [settingPassword, setSettingPassword] = useState(false);
  const [passwordError, setPasswordError] = useState('');
  const [trialTimedOut, setTrialTimedOut] = useState(false);
  // #7264 — nonce de relance du polling : l'écran de timeout proposait
  // « Actualiser le statut » mais le bouton ne faisait que remettre l'état à
  // zéro ; l'`useEffect` de polling ayant pour dépendances `[currentStep,
  // trialToken]`, il ne se relançait jamais et l'utilisateur restait bloqué.
  const [pollNonce, setPollNonce] = useState(0);
  const [isTracking, setIsTracking] = useState(false);

  // #7495 — renvoi du code OTP en 1 clic (code expiré ou jamais reçu).
  const lastSignupPayloadRef = useRef<SignupFormData | null>(null);
  const [resendState, setResendState] = useState<'idle' | 'sending' | 'sent' | 'error'>('idle');
  const [resendCooldown, setResendCooldown] = useState(0);
  useEffect(() => {
    if (resendCooldown <= 0) return;
    const id = setTimeout(() => setResendCooldown((value) => Math.max(0, value - 1)), 1000);
    return () => clearTimeout(id);
  }, [resendCooldown]);

  // #7495 — réassurance sur l'écran de préparation : au-delà de 10 s, un
  // message honnête explique que l'attente est normale (jamais de spinner muet).
  const [preparingLong, setPreparingLong] = useState(false);
  useEffect(() => {
    if (currentStep !== 'tracking' || trialStatus !== 'pending' || trialTimedOut) {
      setPreparingLong(false);
      return;
    }
    const id = setTimeout(() => setPreparingLong(true), PREPARING_LONG_WAIT_MS);
    return () => clearTimeout(id);
  }, [currentStep, trialStatus, trialTimedOut, pollNonce]);

  // #7495 — accessibilité : à chaque transition d'écran du tunnel, le focus se
  // déplace sur le titre de l'écran (annonce lecteur d'écran + navigation
  // clavier sans perte de contexte). Jamais au premier rendu (on ne vole pas
  // le focus du champ e-mail).
  const stepHeadingRef = useRef<HTMLHeadingElement | null>(null);
  const prevStepRef = useRef<Step>(currentStep);
  useEffect(() => {
    if (prevStepRef.current === currentStep) return;
    prevStepRef.current = currentStep;
    stepHeadingRef.current?.focus();
  }, [currentStep]);

  // #7542 — jalons du funnel. Les gardes sont des refs : elles survivent au
  // re-render (donc pas de doublon quand le formulaire se rafraîchit) mais pas à
  // un remontage (donc un nouveau parcours ré-émet bien ses étapes).
  const funnelViewRef = useRef(false);
  const funnelProvisionedRef = useRef(false);

  useEffect(() => {
    if (funnelViewRef.current) return;
    funnelViewRef.current = true;
    trackFunnelStep(FUNNEL_EVENTS.signupView, { page });
  }, [page]);

  const persistTrialToken = (token: string | null | undefined) => {
    if (!token) return;
    setTrialToken(token);
    try {
      sessionStorage.setItem(TRIAL_TOKEN_STORAGE_KEY, token);
    } catch {
      // sessionStorage indisponible (SSR/sandboxé) — le suivi restera en mémoire
    }
  };

  const forgetTrialToken = () => {
    setTrialToken(null);
    try {
      sessionStorage.removeItem(TRIAL_TOKEN_STORAGE_KEY);
    } catch {
      // idem : rien à nettoyer si sessionStorage est indisponible
    }
  };

  // Retour propriétaire 2026-10-11 (#8384) : une navigation fraîche sur
  // /signup doit TOUJOURS afficher le formulaire complet. Avant, tout token
  // résiduel en sessionStorage (essai commencé plus tôt dans l'onglet)
  // court-circuitait le tunnel au montage → l'utilisateur tombait sur l'écran
  // « mot de passe seul » au lieu du formulaire. La reprise du suivi reste
  // possible, mais uniquement via un paramètre d'URL explicite (?token=…,
  // ex. lien de suivi partagé) ; un token résiduel est simplement oublié.
  const mountHandledRef = useRef(false);
  useEffect(() => {
    if (mountHandledRef.current) return;
    mountHandledRef.current = true;
    if (typeof window === 'undefined') return;
    const urlToken = new URLSearchParams(window.location.search).get('token');
    if (!urlToken) {
      if (trialToken) forgetTrialToken();
      return;
    }
    persistTrialToken(urlToken);
    setIsTracking(true);
    setTrialStatus('pending');
    setTrialTimedOut(false);
    setCurrentStep('tracking');
  }, [trialToken]);

  // Inscription via Google : le callback OAuth a déposé l'identité vérifiée
  // dans un cookie httpOnly à usage unique (jamais dans l'URL), relu ici. On
  // ouvre directement l'étape « coordonnées » avec l'e-mail pré-rempli — le
  // compte Google prouve l'adresse, la redemander serait de la friction pure.
  useEffect(() => {
    if (typeof window === 'undefined') return;
    if (new URLSearchParams(window.location.search).get('google') !== '1') return;

    let cancelled = false;

    fetch('/api/forms/google-signup', { headers: { Accept: 'application/json' } })
      .then((res) => (res.ok ? res.json() : null))
      .then((payload: { success?: boolean; data?: { email?: unknown } } | null) => {
        if (cancelled || payload?.success !== true || typeof payload.data?.email !== 'string') return;
        const email = payload.data.email;
        setGoogleIdentity({ email });
        setCurrentStep('form');
        setValue('email', email, { shouldValidate: false });
      })
      .catch(() => undefined);

    return () => {
      cancelled = true;
    };
  }, [setValue]);

  // Repartir de zéro depuis un écran d'échec : on oublie le token (sinon il
  // serait repris au prochain montage) et on rend la main au formulaire.
  const restartSignup = () => {
    forgetTrialToken();
    setTrialStatus('pending');
    setTrialTimedOut(false);
    setPasswordSet(false);
    setAccessSent(false);
    setPasswordError('');
    setCurrentStep('form');
  };

  // #2469 — polling du statut (pending → ready/failed) tant que l'écran de
  // suivi est affiché ; repli honnête après ~60 s.
  useEffect(() => {
    if (currentStep !== 'tracking' || !trialToken) return;

    let cancelled = false;
    let attempts = 0;
    let intervalId: ReturnType<typeof setInterval> | null = null;

    const poll = async () => {
      if (cancelled) return;
      const res = await fetchTrialStatus(trialToken);
      if (cancelled) return;
      if (res.success && res.data?.status) {
        const status = res.data.status;
        if (status === 'ready') {
          setTrialStatus('ready');
          setTrialLoginUrl(res.data.login_url || '');
          setPasswordSet(res.data.password_set === true);
          setAccessSent(res.data.access_sent === true);
          // #9306 — lien d'activation de secours (jamais construit ici : on ne
          // relaie que ce que le backend a produit).
          setTrialActivationUrl(typeof res.data.activation_url === 'string' ? res.data.activation_url : '');
          // #7542 — jalon terminal du tunnel : l'espace est réellement prêt.
          // Garde anti-doublon : le polling peut repasser par `ready`.
          if (!funnelProvisionedRef.current) {
            funnelProvisionedRef.current = true;
            trackFunnelStep(FUNNEL_EVENTS.spaceProvisioned, { page });
          }
          if (intervalId) clearInterval(intervalId);
          return;
        }
        if (status === 'failed') {
          setTrialStatus('failed');
          if (intervalId) clearInterval(intervalId);
          return;
        }
      }
      attempts += 1;
      if (attempts >= TRIAL_POLL_MAX_ATTEMPTS) {
        setTrialTimedOut(true);
        if (intervalId) clearInterval(intervalId);
      }
    };

    void poll();
    intervalId = setInterval(() => void poll(), TRIAL_POLL_INTERVAL_MS);

    return () => {
      cancelled = true;
      if (intervalId) clearInterval(intervalId);
    };
  }, [currentStep, trialToken, pollNonce, page]);

  const handleSetPassword = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (!trialToken || settingPassword) return;

    setPasswordError('');

    // Politique partagée (front + API) : voir @/lib/password-policy.
    if (!isPasswordAcceptable(newPassword)) {
      setPasswordError(c.setPasswordTooWeak);
      return;
    }

    setSettingPassword(true);
    const res = await submitTrialPassword(trialToken, newPassword);
    setSettingPassword(false);

    if (res.success) {
      setPasswordSet(true);
      // Parcours terminé : on n'a plus besoin de reprendre ce suivi au
      // prochain montage (sinon /signup ré-afficherait un suivi obsolète).
      forgetTrialToken();
      const loginUrl = res.data?.login_url;
      if (typeof loginUrl === 'string' && loginUrl !== '') {
        setTrialLoginUrl(loginUrl);
      }
      return;
    }

    // Le mot de passe est déjà défini : ce n'est pas une erreur pour
    // l'utilisateur, on bascule simplement sur la connexion.
    if (res.error === 'TRIAL_PASSWORD_ALREADY_SET') {
      setPasswordSet(true);
      forgetTrialToken();
      return;
    }

    setPasswordError(c.setPasswordUnavailable);
  };

  const startTracking = () => {
    if (!trialToken) return;
    setTrialStatus('pending');
    setTrialTimedOut(false);
    setIsTracking(true);
    setCurrentStep('tracking');
  };

  // ── Step 1: Submit signup form ──
  const onSubmit = async (data: SignupFormData) => {
    // Défense supplémentaire pour les soumissions déclenchées avant que le
    // choix de pack de l'URL ait été capturé par l'effet d'hydratation.
    if (!formReady || formState.isSubmitting) return;
    dispatch({ type: 'SUBMIT_START' });

    try {
      // #7489 — le profil (entreprise/indépendant) n'est plus demandé à
      // l'inscription : il devient la première question de l'entretien de
      // préparation (#7493). `company_type` reste optionnel côté API
      // (nullable) — l'absence de valeur laisse le backend appliquer son
      // défaut, et la réponse de l'entretien fera autorité ensuite.
      // Le créateur du compte EST le fondateur : le rôle n'est pas demandé
      // dans le tunnel (il reste éditable ensuite depuis l'équipe).
      const payload: SignupFormData = {
        ...data,
        role: data.role ?? 'founder',
        // #8462 — la verticale déclarée sur la vitrine prime : provisionnée
        // avec l'espace, elle dispense la question secteur de l'entretien.
        ...(selectedPack ? { solutions: [packSolutionCode(selectedPack) as string] } : {}),
        // BOS-O-02 / #8625 — reprise de l'intention Trade depuis l'URL de
        // `/business/trade` (`?trade=…&profile=…`). La valeur est normalisée par
        // allowlist (`normalizeTradeIntent`) : une valeur forgée ne peut pas
        // produire un marché ou un profil inconnu, et un profil incohérent
        // avec le marché est écarté AVANT l'envoi.
        ...(tradeIntent.mode ? { market_type: tradeIntent.mode } : {}),
        ...(tradeIntent.profile ? { trade_profile: tradeIntent.profile } : {}),
      };
      lastSignupPayloadRef.current = payload;
      const response = await submitSignupForm(payload, page);

      if (response.success) {
        trackSignup(data.email, {
          source: getLeadSource(),
          page,
          role: data.role,
          employees: data.employees,
        });

        // #7542 — jalon « formulaire soumis ». On n'émet QUE des clés et l'attribution :
        // aucune valeur de formulaire ne part dans les événements.
        trackFunnelStep(FUNNEL_EVENTS.signupEmailSubmitted, { page });

        setPendingEmail(data.email);
        dispatch({ type: 'RESET' });

        // #2469 : on conserve le token de provisioning (quand le backend en
        // renvoie un) pour permettre le suivi du statut sans email.
        const provisioningToken = response.data?.provisioning_token;
        persistTrialToken(provisioningToken);

        // #6959 : le flux « guided trial » (requestedWorkflow=guided_trial)
        // est SANS OTP — le backend provisionne le sandbox en asynchrone et
        // renvoie `status=provisioning_sandbox` + un provisioning_token. On ne
        // doit donc jamais afficher l'écran de vérification « Verify your
        // email » pour ce flux : on bascule directement sur le suivi du
        // provisioning (poll /trial/status). L'écran OTP reste réservé au flux
        // legacy self-service (`pending_verification`, OTP réellement envoyé).
        const guidedTrial = response.data?.status === 'provisioning_sandbox';

        if (guidedTrial) {
          if (provisioningToken) {
            // Démarre immédiatement le suivi (mêmes transitions que
            // startTracking, sans dépendre du re-render pour le token).
            setTrialStatus('pending');
            setTrialTimedOut(false);
            setIsTracking(true);
            setCurrentStep('tracking');
          } else {
            // Sans token (rare), on reste honnête : pas d'écran OTP.
            setPendingMessage(response.message || c.pendingFallback);
            setCurrentStep('pending');
          }
        } else if (response.provisioned === false) {
          // Backend could not send an OTP right now (e.g. cold-start timeout).
          // The lead was still captured, so tell the user honestly instead of
          // showing a vérification screen for a code that was never sent.
          setPendingMessage(
            response.message || c.pendingFallback
          );
          setCurrentStep('pending');
        } else {
          // #7542 — le code vient d'être envoyé : c'est l'écran où le funnel perd
          // le plus de prospects, il doit être mesuré distinctement.
          trackFunnelStep(FUNNEL_EVENTS.signupOtpSent, { page });
          setCurrentStep('otp');
        }
      } else if (response.error === 'COUNTRY_REQUIRED') {
        // La géolocalisation n'a pas permis de déterminer le pays (dev local,
        // proxy, IP inconnue) : on ne demande le pays QUE dans ce cas précis,
        // au lieu de laisser l'utilisateur dans un cul-de-sac 422.
        setShowCountryFallback(true);
        dispatch({
          type: 'SUBMIT_ERROR',
          payload: { message: c.countryDetectionFailed },
        });
      } else {
        dispatch({
          type: 'SUBMIT_ERROR',
          payload: {
            message: response.error || response.message,
          },
        });
        onError?.(response.error || response.message);
      }
    } catch (error) {
      const errorMessage = error instanceof Error ? error.message : c.defaultError;
      dispatch({
        type: 'SUBMIT_ERROR',
        payload: { message: errorMessage },
      });
      onError?.(errorMessage);
    }
  };

  // ── OTP input handlers ──
  const handleOtpChange = useCallback((index: number, value: string) => {
    if (!/^\d*$/.test(value)) return;

    const newValues = [...otpValues];
    newValues[index] = value.slice(-1);
    setOtpValues(newValues);
    setOtpError('');

    // Auto-focus next input
    if (value && index < 5) {
      otpRefs.current[index + 1]?.focus();
    }
  }, [otpValues]);

  const handleOtpKeyDown = useCallback((index: number, e: React.KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'Backspace' && !otpValues[index] && index > 0) {
      otpRefs.current[index - 1]?.focus();
    }
  }, [otpValues]);

  const handleOtpPaste = useCallback((e: React.ClipboardEvent) => {
    e.preventDefault();
    const pasted = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
    if (pasted.length === 0) return;
    const newValues = [...otpValues];
    for (let i = 0; i < 6; i++) {
      newValues[i] = pasted[i] || '';
    }
    setOtpValues(newValues);
    const focusIdx = Math.min(pasted.length, 5);
    otpRefs.current[focusIdx]?.focus();
  }, [otpValues]);

  // ── Step 2: Verify OTP ──
  const handleVerify = async () => {
    const code = otpValues.join('');
    if (code.length !== 6) {
      setOtpError(c.otpInvalidLength);
      return;
    }

    setIsVerifying(true);
    setOtpError('');

    try {
      const response = await submitVerifyForm(pendingEmail, code);

      if (response.success) {
        // #7542 — jalon « code vérifié ».
        trackFunnelStep(FUNNEL_EVENTS.signupOtpVerified, { page });
        setProvisionedData(response.data);
        reset();
        onSuccess?.({} as SignupFormData);

        // Auto-connexion : /api/forms/verify a posé le cookie de session
        // (l'utilisateur n'a jamais choisi de mot de passe). On entre
        // directement dans l'espace au lieu d'afficher un écran « e-mail
        // vérifié » suivi d'un bouton de connexion sans identifiants.
        //
        // ⚠️ Le cookie httpOnly n'est PAS lu par le client : il faut hydrater
        // la session locale (`auth_user`) avant de naviguer, sinon la garde du
        // layout dashboard (`getStoredUser()` → null) renvoie aussitôt vers
        // /auth/login — le prospect perdait l'accès qu'on venait de lui
        // provisionner. On lit donc le profil via /auth/me (le cookie est
        // désormais posé) puis on persiste la session.
        if (response.data?.sessionEstablished === true) {
          try {
            const meResponse = await apiFetch('/auth/me');
            if (meResponse.ok) {
              const mePayload = (await meResponse.json()) as { data?: StoredAuthUser };
              if (mePayload.data) {
                storeAuthSession(null, mePayload.data);
                applyDocumentLocale(
                  normalizeLocale(mePayload.data.language),
                  mePayload.data.is_rtl,
                );
              }
            }
          } catch {
            // Silencieux : si /auth/me échoue, l'utilisateur retombe sur
            // l'écran de connexion (avec son mot de passe temporaire reçu par
            // e-mail) plutôt que sur une page blanche.
          }

          router.replace(postSignupTarget());
          return;
        }

        setCurrentStep('success');
      } else {
        setOtpError(response.message || c.otpInvalidCode);
      }
    } catch (error) {
      setOtpError(c.otpVerifyError);
    } finally {
      setIsVerifying(false);
    }
  };

  // #7495 — code expiré ou jamais reçu : renvoi en 1 clic. On rejoue la
  // soumission d'origine (même contrat API, même capture de lead côté
  // backend) sans redemander le formulaire à l'utilisateur.
  const handleResendCode = async () => {
    const payload = lastSignupPayloadRef.current;
    if (!payload || resendState === 'sending' || resendCooldown > 0) return;

    setResendState('sending');
    setOtpError('');

    try {
      const response = await submitSignupForm(payload, page);
      if (response.success) {
        setResendState('sent');
        setResendCooldown(OTP_RESEND_COOLDOWN_S);
        setOtpValues(['', '', '', '', '', '']);
        otpRefs.current[0]?.focus();
        // #7496 — le renvoi est un signal de friction à mesurer (jamais le code).
        trackFunnelStep(FUNNEL_EVENTS.signupOtpSent, { page, resend: true });
      } else {
        setResendState('error');
      }
    } catch {
      setResendState('error');
    }
  };

  // ── Render ──
  return (
    <Card className={`p-6 md:p-8 ${className}`}>
      {/* #7489 — plus d'indicateur d'étapes : le tunnel tient en deux écrans
          (coordonnées, puis code). Le premier écran doit tenir sans scroll
          sur mobile 360 px. */}

      {/* #10206 — indicateur d'étapes : 3 jalons lisibles sur les 5 états
          internes du tunnel. Purement présentationnel. */}
      <SignupProgress
        step={currentStep}
        ariaLabel={c.progressAria}
        labels={{
          account: c.progressAccount,
          verify: c.progressVerify,
          ready: c.progressReady,
        }}
      />

      {/* #7495 — respecter prefers-reduced-motion : les transitions du tunnel
          se coupent pour les utilisateurs qui le demandent. */}
      <MotionConfig reducedMotion="user">
      <AnimatePresence mode="wait">
        {/* ═══════════════════════════════════════ */}
        {/* STEP 0: Coordonnées (e-mail + espace)   */}
        {/* ═══════════════════════════════════════ */}
        {currentStep === 'form' && (
          <motion.div
            key="step-form"
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -20 }}
            transition={{ duration: 0.3 }}
          >
            {/* #7489 — le badge était porté par l'écran de profil ; il ouvre
                désormais le premier écran du tunnel (e-mail + nom d'espace). */}
            <div className="mb-5 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
              <Sparkles className="h-3.5 w-3.5" />
              {c.badge}
            </div>

            <h2 className="mb-2 text-2xl font-black tracking-tight text-slate-950 dark:text-white md:text-3xl">
              {c.title}
            </h2>
            <p className="mb-6 text-sm leading-6 text-slate-600 dark:text-slate-400">
              {c.subtitle}
            </p>

            {/* #10204 — Choix B2C/B2B : la SEULE question posée avant la
                création du compte. Elle segmente le parcours (entretien et
                préréglages d'outils) sans jamais bloquer l'inscription :
                sans réponse, le backend applique le défaut `b2c`. */}
            <fieldset className="mb-6" disabled={!formReady}>
              <legend className="mb-1 text-sm font-bold text-slate-900 dark:text-white">
                {c.audienceTitle}
              </legend>
              <p className="mb-3 text-xs leading-5 text-slate-500 dark:text-slate-400">
                {c.audienceSubtitle}
              </p>
              <div role="radiogroup" aria-label={c.audienceTitle} className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                {([
                  { value: 'b2c' as const, title: c.audienceB2cTitle, desc: c.audienceB2cDesc, icon: <Users className="h-4 w-4" /> },
                  { value: 'b2b' as const, title: c.audienceB2bTitle, desc: c.audienceB2bDesc, icon: <Building2 className="h-4 w-4" /> },
                ]).map((option) => {
                  const selected = audience === option.value;
                  return (
                    <button
                      key={option.value}
                      type="button"
                      role="radio"
                      aria-checked={selected}
                      onClick={() => setValue('audience', option.value, { shouldValidate: false })}
                      className={`flex flex-col items-start gap-1 rounded-xl border p-4 text-left transition ${
                        selected
                          ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20 dark:border-emerald-500 dark:bg-emerald-950/40'
                          : 'border-slate-200 bg-white hover:border-emerald-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-emerald-700'
                      }`}
                    >
                      <span className="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                        {option.icon}
                        {option.title}
                      </span>
                      <span className="text-xs leading-5 text-slate-500 dark:text-slate-400">
                        {option.desc}
                      </span>
                    </button>
                  );
                })}
              </div>
            </fieldset>

            {googleIdentity ? (
              <div className="mb-5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                <ShieldCheck className="h-3.5 w-3.5 flex-shrink-0" aria-hidden="true" />
                <span className="truncate">
                  {c.verifiedByGoogle} · {googleIdentity.email}
                </span>
              </div>
            ) : (
              <>
                {/* QA onboarding 2026-09-14 — création de compte en un clic :
                    le bouton Google est placé AVANT les champs (chemin le plus
                    court). Le parcours de provisioning est ensuite identique. */}
                <GoogleAuthButton intent="signup" plan={selectedPlan} disabled={!formReady} className="mb-4" />
                <div className="mb-6 flex items-center gap-3 text-xs font-semibold text-slate-400 dark:text-slate-500">
                  <span className="h-px flex-1 bg-slate-200 dark:bg-slate-700" aria-hidden="true" />
                  {t(locale, 'common.or', 'or')}
                  <span className="h-px flex-1 bg-slate-200 dark:bg-slate-700" aria-hidden="true" />
                </div>
              </>
            )}

            {formState.isError && (
              <motion.div
                initial={{ opacity: 0, y: -10 }}
                animate={{ opacity: 1, y: 0 }}
                role="alert"
                className="mb-6 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 dark:border-red-800 dark:bg-red-900/20"
              >
                <AlertCircle className="mt-0.5 h-5 w-5 flex-shrink-0 text-red-600 dark:text-red-400" />
                <div>
                  <p className="font-semibold text-red-900 dark:text-red-100">{formState.message}</p>
                </div>
              </motion.div>
            )}

            <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
              <Input
                label={c.labelEmail}
                type="email"
                placeholder={c.placeholderEmail}
                icon={<Mail className="h-4 w-4" />}
                error={errors.email?.message}
                required
                disabled={!formReady}
                {...register('email')}
              />

              {/* #7853 — le nom d'entreprise n'est plus demandé : l'inscription
                  se fait par e-mail seul. Le serveur dérive un nom provisoire
                  depuis l'e-mail, et le nom définitif est demandé dans
                  l'entretien de préparation (#7493, question `company_name`). */}

              {/* Le créateur du compte EST le fondateur — on ne lui demande
                  plus son rôle. La taille d'équipe, le pays (détecté) et le
                  téléphone (l'e-mail est vérifié) ne sont plus demandés non
                  plus : tout est éditable plus tard depuis les paramètres.
                  Objectif : réduire le tunnel au strict nécessaire. */}

              {selectedPlan !== '' && (
                <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm dark:border-emerald-900 dark:bg-emerald-950/30">
                  <span className="font-semibold text-emerald-800 dark:text-emerald-200">
                    {c.planSelected} : <span className="uppercase">{selectedPlan}</span>
                  </span>
                  <Link
                    href="/business/pricing"
                    className="font-semibold text-emerald-700 underline hover:text-emerald-800 dark:text-emerald-300"
                  >
                    {c.planChange}
                  </Link>
                </div>
              )}

              {/* #8462 — confirmation du pack métier pré-sélectionné : le
                  visiteur voit que son choix de la vitrine est bien suivi
                  (activation à la création de l'espace, sans re-question). */}
              {selectedPack !== '' && packDisplayName(selectedPack, locale) !== null && (
                <div className="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm dark:border-emerald-900 dark:bg-emerald-950/30">
                  <span className="font-semibold text-emerald-800 dark:text-emerald-200">
                    {c.packSelected} : {packDisplayName(selectedPack, locale)}
                  </span>
                </div>
              )}

              {/* Repli pays : rendu UNIQUEMENT si la géolocalisation serveur
                  n'a pas permis de déterminer le pays (sinon le champ reste
                  absent du formulaire minimal). */}
              {showCountryFallback && (
                <label className="block">
                  <span className="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-300">
                    <Globe className="h-4 w-4" />
                    {c.labelCountry}
                  </span>
                  <select
                    className={selectClassName}
                    disabled={!formReady}
                    aria-invalid={errors.country ? true : undefined}
                    {...register('country')}
                  >
                    <option value="">{c.countryPlaceholder}</option>
                    {countries.map((country) => (
                      <option key={country.code} value={country.code}>
                        {country.label}
                      </option>
                    ))}
                  </select>
                  {errors.country && (
                    <p role="alert" className="mt-1 text-sm text-red-600 dark:text-red-400">
                      {errors.country.message}
                    </p>
                  )}
                </label>
              )}

              <div className="flex items-start gap-3">
                <input
                  type="checkbox"
                  id="agreeToTerms"
                  disabled={!formReady}
                  className="mt-1 h-4 w-4 cursor-pointer rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                  aria-invalid={errors.agreeToTerms ? true : undefined}
                  aria-describedby={errors.agreeToTerms ? 'signup-agree-terms-error' : undefined}
                  {...register('agreeToTerms')}
                />
                <label htmlFor="agreeToTerms" className="text-sm text-slate-600 dark:text-slate-400">
                  {c.agreePrefix}{' '}
                  <Link href="/terms" className="font-semibold text-emerald-600 hover:text-emerald-700">
                    {c.termsLink}
                  </Link>{' '}
                  {c.agreeSuffix}{' '}
                  <Link href="/privacy" className="font-semibold text-emerald-600 hover:text-emerald-700">
                    {c.privacyLink}
                  </Link>
                </label>
              </div>
              {errors.agreeToTerms && (
                <p id="signup-agree-terms-error" role="alert" className="text-sm text-red-600 dark:text-red-400">
                  {errors.agreeToTerms.message}
                </p>
              )}

              <Button
                type="submit"
                variant="primary"
                size="lg"
                fullWidth
                loading={formState.isSubmitting}
                disabled={!formReady || formState.isSubmitting}
              >
                {formState.isSubmitting ? c.submittingLabel : c.submitLabel}
              </Button>

              <p className="rounded-xl bg-transparent px-4 py-3 text-center text-xs leading-5 text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                {c.codeHint}
              </p>

              <p className="text-center text-sm text-slate-600 dark:text-slate-400">
                {c.haveAccount}{' '}
                <Link href="/auth/login" className="font-semibold text-emerald-600 hover:text-emerald-700">
                  {c.loginCta}
                </Link>
              </p>
            </form>
          </motion.div>
        )}

        {/* ═══════════════════════════════════════ */}
        {/* STEP 2: OTP Vérification                */}
        {/* ═══════════════════════════════════════ */}
        {currentStep === 'otp' && (
          <motion.div
            key="step-otp"
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -20 }}
            transition={{ duration: 0.3 }}
            className="text-center"
          >
            <button
              type="button"
              onClick={() => {
                setCurrentStep('form');
                setOtpValues(['', '', '', '', '', '']);
                setOtpError('');
              }}
              className="mb-4 inline-flex items-center gap-1 text-sm font-medium text-slate-500 transition hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200"
            >
              <ArrowLeft className="h-4 w-4" />
              {c.back}
            </button>

            <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100 dark:bg-emerald-900/40">
              <ShieldCheck className="h-8 w-8 text-emerald-700 dark:text-emerald-400" />
            </div>

            <h2
              ref={stepHeadingRef}
              tabIndex={-1}
              className="mb-2 text-2xl font-black tracking-tight text-slate-950 outline-none dark:text-white"
            >
              {c.otpTitle}
            </h2>
            <p className="mb-1 text-sm leading-6 text-slate-600 dark:text-slate-400">
              {c.otpSentTo}
            </p>
            <p className="mb-6 text-sm font-bold text-emerald-700 dark:text-emerald-400">
              {pendingEmail}
            </p>

            {/* OTP Inputs */}
            <div
              role="group"
              aria-label={c.otpTitle}
              className="mb-4 flex justify-center gap-2"
              dir="ltr"
            >
              {otpValues.map((val, i) => (
                <input
                  key={i}
                  ref={(el) => { otpRefs.current[i] = el; }}
                  type="text"
                  inputMode="numeric"
                  autoComplete={i === 0 ? 'one-time-code' : 'off'}
                  maxLength={1}
                  value={val}
                  onChange={(e) => handleOtpChange(i, e.target.value)}
                  onKeyDown={(e) => handleOtpKeyDown(i, e)}
                  onPaste={i === 0 ? handleOtpPaste : undefined}
                  aria-label={`${c.otpTitle} ${i + 1}`}
                  className={`h-14 w-12 rounded-xl border-2 text-center text-2xl font-bold outline-none transition-all
                    ${otpError
                      ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-700 dark:bg-red-950/30 dark:text-red-200'
                      : 'border-slate-200 bg-white text-slate-900 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-white'
                    }`}
                  autoFocus={i === 0}
                />
              ))}
            </div>

            {otpError && (
              <motion.p
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                role="alert"
                className="mb-4 text-sm font-medium text-red-600 dark:text-red-400"
              >
                {otpError}
              </motion.p>
            )}

            <Button
              type="button"
              variant="primary"
              size="lg"
              fullWidth
              loading={isVerifying}
              disabled={isVerifying || otpValues.join('').length !== 6}
              onClick={handleVerify}
            >
              {isVerifying ? c.verifyingLabel : c.verifyLabel}
            </Button>

            <p className="mt-4 text-xs text-slate-400">
              {c.codeValidity}
            </p>

            {/* #7495 — renvoi du code en 1 clic, avec délai anti-spam et retour
                honnête (annoncé aux lecteurs d'écran via aria-live). */}
            <button
              type="button"
              onClick={handleResendCode}
              disabled={resendState === 'sending' || resendCooldown > 0}
              className="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-600 transition hover:text-emerald-700 disabled:cursor-not-allowed disabled:opacity-50 dark:text-emerald-400"
            >
              <Mail className="h-4 w-4" aria-hidden="true" />
              {resendState === 'sending' ? c.otpResending : c.otpResend}
              {resendCooldown > 0 ? ` (${resendCooldown})` : ''}
            </button>
            <p aria-live="polite" className="mt-2 min-h-[1rem] text-xs">
              {resendState === 'sent' ? (
                <span className="font-medium text-emerald-600 dark:text-emerald-400">{c.otpResent}</span>
              ) : resendState === 'error' ? (
                <span role="alert" className="font-medium text-red-600 dark:text-red-400">{c.otpResendError}</span>
              ) : null}
            </p>

            {trialToken && (
              <button
                type="button"
                onClick={startTracking}
                className="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-600 transition hover:text-emerald-700 dark:text-emerald-400"
              >
                <Rocket className="h-4 w-4" />
                {c.trackStatus}
              </button>
            )}
          </motion.div>
        )}

        {/* ═══════════════════════════════════════ */}
        {/* STEP 2b: Pending (cold-start fallback)   */}
        {/* ═══════════════════════════════════════ */}
        {currentStep === 'pending' && (
          <motion.div
            key="step-pending"
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -20 }}
            transition={{ duration: 0.3 }}
            className="text-center"
          >
            <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-100 dark:bg-amber-900/40">
              <Clock3 className="h-8 w-8 text-amber-600 dark:text-amber-400" />
            </div>

            <h2
              ref={stepHeadingRef}
              tabIndex={-1}
              className="mb-2 text-2xl font-black tracking-tight text-slate-950 outline-none dark:text-white"
            >
              {c.pendingTitle}
            </h2>
            <p className="mb-1 text-sm leading-6 text-slate-600 dark:text-slate-400">
              {pendingMessage}
            </p>
            <p className="mb-6 text-sm font-bold text-emerald-700 dark:text-emerald-400">
              {pendingEmail}
            </p>

            <div className="rounded-xl bg-transparent px-4 py-3 text-left text-xs leading-5 text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
              {c.pendingNote}
            </div>

            <p className="mt-4 text-center text-sm text-slate-600 dark:text-slate-400">
              {c.haveAccount}{' '}
              <Link href="/auth/login" className="font-semibold text-emerald-600 hover:text-emerald-700">
                {c.loginCta}
              </Link>
            </p>

            {trialToken && (
              <button
                type="button"
                onClick={startTracking}
                className="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-600 transition hover:text-emerald-700 dark:text-emerald-400"
              >
                <Rocket className="h-4 w-4" />
                {c.trackStatus}
              </button>
            )}
          </motion.div>
        )}

        {/* ═══════════════════════════════════════ */}
        {/* STEP 2c: Tracking (guided trial status) */}
        {/* ═══════════════════════════════════════ */}
        {currentStep === 'tracking' && (
          <motion.div
            key="step-tracking"
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -20 }}
            transition={{ duration: 0.3 }}
            className="text-center"
          >
            {/* #7495 — les changements d'état du suivi (préparation → prêt/échec)
                sont annoncés aux lecteurs d'écran sans reprise manuelle. */}
            <div aria-live="polite">
            {trialStatus === 'ready' ? (
              <>
                <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100 dark:bg-emerald-900/40">
                  <CheckCircle className="h-8 w-8 text-emerald-700 dark:text-emerald-400" />
                </div>
                <h2
                  ref={stepHeadingRef}
                  tabIndex={-1}
                  className="mb-2 text-2xl font-black tracking-tight text-slate-950 outline-none dark:text-white"
                >
                  {c.readyTitle}
                </h2>
                <p className="mb-6 text-sm leading-6 text-slate-600 dark:text-slate-400">
                  {c.readySubtitle}
                </p>
                {!passwordSet ? (
                  <form onSubmit={handleSetPassword} className="space-y-3 text-left">
                    <p className="text-sm leading-6 text-slate-600 dark:text-slate-400">
                      {c.setPasswordSubtitle}
                    </p>
                    <div>
                      <label
                        htmlFor="trial-new-password"
                        className="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500"
                      >
                        {c.setPasswordLabel}
                      </label>
                      <input
                        id="trial-new-password"
                        type="password"
                        autoComplete="new-password"
                        required
                        minLength={PASSWORD_MIN_LENGTH}
                        value={newPassword}
                        onChange={(e) => setNewPassword(e.target.value)}
                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                      />
                    </div>
                    {passwordError ? (
                      <p role="alert" className="text-xs font-semibold text-red-600 dark:text-red-400">
                        {passwordError}
                      </p>
                    ) : null}
                    <button
                      type="submit"
                      disabled={settingPassword}
                      className="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-800 disabled:opacity-50"
                    >
                      <KeyRound className="h-4 w-4" />
                      {settingPassword ? c.setPasswordSubmitting : c.setPasswordSubmit}
                    </button>
                  </form>
                ) : null}
                {/* #9306 — issue de secours : si la saisie inline échoue (token
                    perdu de l'état React, onglet rouvert…), la page dédiée
                    relit le token depuis le stockage local. Sans ce lien, un
                    espace `ready` sans e-mail d'accès n'offre AUCUNE issue. */}
                {!passwordSet && trialActivationUrl ? (
                  <p className="mt-3 text-center">
                    <a
                      href={trialActivationUrl}
                      className="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 underline decoration-emerald-700/30 underline-offset-2 transition hover:text-emerald-800 dark:text-emerald-400"
                    >
                      <KeyRound className="h-3.5 w-3.5" />
                      {c.activateElsewhere}
                    </a>
                  </p>
                ) : null}
                {passwordSet && trialLoginUrl ? (
                  <div className="space-y-3">
                    <a
                      href={trialLoginUrl}
                      className="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-800"
                    >
                      <LogIn className="h-4 w-4" />
                      {c.accessCta}
                    </a>
                    <button
                      type="button"
                      onClick={() => {
                        void navigator.clipboard
                          ?.writeText(trialLoginUrl)
                          .then(() => setCopied(true))
                          .catch(() => undefined);
                        setTimeout(() => setCopied(false), 2000);
                      }}
                      className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-700 dark:text-slate-400"
                    >
                      <ClipboardCopy className="h-3.5 w-3.5" />
                      {copied ? c.linkCopied : c.copyLink}
                    </button>
                  </div>
                ) : null}
                {/* #7298 — n'annoncer un envoi par e-mail que s'il a RÉELLEMENT
                    eu lieu (`access_sent`, relayé par /api/forms/trial-status).
                    Dans le parcours guidé (repli sans mailer), le message
                    s'affichait à tort pendant la saisie du mot de passe. */}
                {accessSent ? (
                  <p className="mt-3 text-sm text-slate-500 dark:text-slate-400">
                    {c.linkEmailed}
                  </p>
                ) : null}
              </>
            ) : trialStatus === 'failed' ? (
              <>
                <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-red-100 dark:bg-red-900/40">
                  <AlertCircle className="h-8 w-8 text-red-600 dark:text-red-400" />
                </div>
                <h2 className="mb-2 text-2xl font-black tracking-tight text-slate-950 outline-none dark:text-white">
                  {c.failedTitle}
                </h2>
                <p className="mb-6 text-sm leading-6 text-slate-600 dark:text-slate-400">
                  {c.failedBody}
                </p>
                {/*
                 * QA onboarding 2026-09-14 : l'écran d'échec était un cul-de-sac
                 * (aucune action). On rend la main : ré-interroger le statut, ou
                 * repartir du formulaire.
                 */}
                <div className="space-y-3">
                  <Button
                    type="button"
                    variant="secondary"
                    size="lg"
                    fullWidth
                    onClick={() => {
                      setTrialStatus('pending');
                      setPollNonce((value) => value + 1);
                    }}
                  >
                    {c.refreshStatus}
                  </Button>
                  <Button type="button" variant="ghost" size="lg" fullWidth onClick={restartSignup}>
                    {c.back}
                  </Button>
                  {/* #7495 — état d'erreur honnête : lien support actionnable. */}
                  <Link
                    href="/business/contact"
                    className="inline-flex items-center justify-center gap-1.5 text-sm font-semibold text-emerald-600 transition hover:text-emerald-700 dark:text-emerald-400"
                  >
                    {c.supportCta}
                  </Link>
                </div>
              </>
            ) : trialTimedOut ? (
              <>
                <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-100 dark:bg-amber-900/40">
                  <Clock3 className="h-8 w-8 text-amber-600 dark:text-amber-400" />
                </div>
                <h2 className="mb-2 text-2xl font-black tracking-tight text-slate-950 dark:text-white">
                  {c.timeoutTitle}
                </h2>
                <p className="mb-6 text-sm leading-6 text-slate-600 dark:text-slate-400">
                  {c.timeoutBody}
                </p>
                <Button
                  type="button"
                  variant="secondary"
                  size="lg"
                  fullWidth
                  onClick={() => {
                    setTrialTimedOut(false);
                    setTrialStatus('pending');
                    // #7264 — relance réellement un cycle de polling.
                    setPollNonce((value) => value + 1);
                  }}
                >
                  {c.refreshStatus}
                </Button>
                <Button
                  type="button"
                  variant="ghost"
                  size="lg"
                  fullWidth
                  className="mt-3"
                  onClick={restartSignup}
                >
                  {c.back}
                </Button>
              </>
            ) : (
              <>
                <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100 dark:bg-emerald-900/40">
                  <div aria-hidden="true" className="h-8 w-8 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent" />
                </div>
                <h2 className="mb-2 text-2xl font-black tracking-tight text-slate-950 outline-none dark:text-white">
                  {c.preparingTitle}
                </h2>
                <p className="mb-3 text-sm leading-6 text-slate-600 dark:text-slate-400">
                  {c.preparingBody}
                </p>
                {/* #7495 — jamais de spinner muet > 10 s : réassurance honnête. */}
                {preparingLong ? (
                  <p className="mb-3 text-sm font-medium leading-6 text-emerald-700 dark:text-emerald-400">
                    {c.preparingLonger}
                  </p>
                ) : null}
                <p className="text-xs text-slate-400">
                  {pendingEmail ? `${c.statusFor} ${pendingEmail}` : c.statusEvery5s}
                </p>
              </>
            )}
            </div>
          </motion.div>
        )}

        {/* ═══════════════════════════════════════ */}
        {/* STEP 3: Success                         */}
        {/* ═══════════════════════════════════════ */}
        {currentStep === 'success' && (
          <motion.div
            key="step-success"
            initial={{ opacity: 0, scale: 0.95 }}
            animate={{ opacity: 1, scale: 1 }}
            transition={{ duration: 0.4, ease: 'easeOut' }}
          >
            <div className="mb-6 overflow-hidden rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-emerald-50/60 dark:border-emerald-800 dark:from-emerald-950/40 dark:via-slate-900 dark:to-emerald-950/20">
              <div className="flex items-center gap-3 bg-emerald-500/10 px-5 py-3 dark:bg-emerald-500/5">
                <Rocket className="h-5 w-5 text-emerald-700 dark:text-emerald-400" />
                <h3 className="text-lg font-black text-emerald-900 dark:text-emerald-100">
                  {c.successTitle}
                </h3>
              </div>

              <div className="space-y-4 p-5">
                <div className="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-100 dark:bg-slate-800/60 dark:ring-slate-700">
                  <div className="flex items-center gap-2 text-center justify-center mb-3">
                    <CheckCircle className="h-4 w-4 text-emerald-700 dark:text-emerald-400" />
                    <p className="text-sm font-medium text-slate-700 dark:text-slate-300">
                      {c.emailVerified}
                    </p>
                  </div>
                  {provisionedData?.manager ? (
                    <>
                      <p className="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-400">
                        {c.credsLabel}
                      </p>
                      <div className="space-y-2">
                        <div className="flex items-center justify-between">
                          <span className="text-sm text-slate-600 dark:text-slate-300">{c.fieldEmail}</span>
                          <span className="font-mono text-sm font-bold text-slate-900 dark:text-white">
                            {provisionedData.manager.email}
                          </span>
                        </div>
                      </div>
                      {/* #2680 : le mot de passe temporaire ne transite plus
                          dans la réponse API — il est envoyé par email. */}
                      <p className="mt-3 text-xs text-slate-500 dark:text-slate-400">
                        {c.credsEmailed}
                      </p>
                    </>
                  ) : (
                    <p className="text-sm text-slate-600 dark:text-slate-400">
                      {c.credsEmailed}
                    </p>
                  )}
                </div>

                {provisionedData?.trial && (
                  <p className="text-center text-sm text-slate-500 dark:text-slate-400">
                    {c.trialNote}{' '}
                    <span className="font-bold text-emerald-600">
                      {provisionedData.trial.days} {c.trialDaysUnit}
                    </span>{' '}
                    — {c.trialNoteSuffix}
                  </p>
                )}

                <div className="flex flex-col gap-2 sm:flex-row">
                  <Link
                    href="/auth/login"
                    className="flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-500/25 transition hover:bg-emerald-800"
                  >
                    <LogIn className="h-4 w-4" />
                    {c.loginCta}
                  </Link>
                  <Link
                    href="/business/download"
                    className="flex flex-1 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-transparent dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                  >
                    <Download className="h-4 w-4" />
                    {c.downloadApp}
                  </Link>
                </div>

                <p className="text-center text-xs text-slate-400">
                  {c.changePasswordNote}
                </p>
              </div>
            </div>
          </motion.div>
        )}
      </AnimatePresence>
      </MotionConfig>
    </Card>
  );
}

