'use client';

import { Suspense, useCallback, useEffect, useMemo, useState, useSyncExternalStore } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import {
  ArrowRight,
  CheckCircle,
  Eye,
  EyeOff,
  Globe2,
  Loader2,
  LockKeyhole,
  ShieldCheck,
  Sparkles,
  X,
} from 'lucide-react';
import { ApiError, apiFetch } from '@/lib/api-client';
import { t as i18nT } from '@/lib/i18n/locale-catalog';
import { GoogleGlyph } from '@/components/GoogleGlyph';
import { SignupArtwork } from '@/modules/vitrine/components/SignupArtwork';
import { Button } from '@/components/ui/Button';
import { trackClientEvent } from '@/lib/client-analytics';
import {
  applyDocumentLocale,
  getCopy,
  getPreferredLocale,
  getStoredUser,
  normalizeLocale,
  storeAuthSession,
  storePreferredLocale,
  type AppLocale,
  type CopyTree,
  type StoredAuthUser,
} from '@/lib/i18n';

const emptySubscribe = () => () => {};

const ADMIN_FALLBACK_PATH = '/dashboard';

function safeInternalPath(path: string | null): string | null {
  if (!path || !path.startsWith('/') || path.startsWith('//') || path.includes('\\')) {
    return null;
  }
  return path;
}

function signupHref(requestedNext: string | null): string {
  const next = safeInternalPath(requestedNext);
  if (!next) return '/signup';
  const params = new URLSearchParams({ next });
  return `/signup?${params.toString()}`;
}

type DemoPersona = {
  email: string;
  name: string;
  role: string;
  managerRole: string | null;
  password: string;
};

type DemoCompany = {
  name: string;
  slug: string;
  country: string;
  users: DemoPersona[];
};

type DemoUsersPayload = {
  data?: {
    companies?: Array<{
      name?: string;
      slug?: string;
      country?: string;
      users?: Array<{
        email?: string;
        name?: string;
        role?: string;
        manager_role?: string | null;
        managerRole?: string | null;
        password?: string;
      }>;
    }>;
  };
};

function resolvePostLoginTarget(user: StoredAuthUser, requestedNext: string | null = null): string {
  if (user.role === 'super_admin') {
    return process.env.NEXT_PUBLIC_ADMIN_URL || ADMIN_FALLBACK_PATH;
  }

  // A checkout entry point may send a signed-in tenant back to its selected
  // plan after authentication. Accept internal paths only to prevent open redirects.
  const safeNext = safeInternalPath(requestedNext);
  if (safeNext) return safeNext;

  // ADR-0039 — l'espace client vit sur une origine dédiée. `/dashboard` est
  // servi par le proxy Next qui répond 307 vers cette origine : une navigation
  // CLIENT (`router.push`) ne peut pas suivre une redirection cross-origin et
  // retombait sur l'écran `/offline`. On renvoie donc l'URL absolue pour que
  // `goToPostLoginTarget` fasse une navigation PLEINE PAGE (window.location),
  // que le navigateur redirige correctement.
  const dashboardOrigin = process.env.NEXT_PUBLIC_DASHBOARD_APP_URL;
  if (dashboardOrigin) {
    return `${dashboardOrigin.replace(/\/$/, '')}/dashboard`;
  }

  return '/dashboard';
}

function goToPostLoginTarget(target: string, router: ReturnType<typeof useRouter>): void {
  if (/^https?:\/\//.test(target)) {
    window.location.assign(target);
    return;
  }

  router.push(target);
}


function normalizeDemoCompanies(payload: DemoUsersPayload): DemoCompany[] {
  return (payload.data?.companies ?? [])
    .map((company) => ({
      name: company.name ?? 'Demo company',
      slug: company.slug ?? company.name ?? 'demo-company',
      country: company.country ?? 'GLOBAL',
      users: (company.users ?? [])
        .filter((user) => typeof user.email === 'string' && typeof user.password === 'string')
        .map((user) => ({
          email: user.email as string,
          name: user.name ?? (user.email as string),
          role: user.role ?? 'employee',
          managerRole: user.manager_role ?? user.managerRole ?? null,
          password: user.password as string,
        })),
    }))
    .filter((company) => company.users.length > 0);
}

function googleAuthHref(requestedNext: string | null): string {
  // QA #2277 : passer par le proxy Next.js (même origine) pour que le
  // cookie de session soit posé sur le domaine vitrine, pas sur l'API.
  const params = new URLSearchParams();
  const safeNext = safeInternalPath(requestedNext);
  if (safeNext) params.set('next', safeNext);
  const query = params.toString();
  return `/api/v1/auth/google${query ? `?${query}` : ''}`;
}

/**
 * Issue #5173 — les échecs Google sont propagés par le callback vitrine via
 * `/auth/login?error=<code>` (voir `src/app/api/v1/auth/google/callback/route.ts`).
 * Mappe le code vers un message localisé ; retourne null pour tout code
 * inconnu (on ne masque pas une erreur réelle par un faux message).
 */
function resolveGoogleError(code: string, labels: CopyTree): string | null {
  switch (code) {
    case 'google_network':
      return labels.login.errors.googleNetwork;
    case 'google_auth_failed':
      return labels.login.errors.googleAuthFailed;
    case 'google_no_account':
      return labels.login.errors.googleNoAccount;
    // Audit onboarding 2026-09-14 : OAuth Google pas encore configuré côté API
    // (503 GOOGLE_OAUTH_NOT_CONFIGURED). Sans ce cas, l'utilisateur voyait le
    // JSON brut de l'API — on affiche désormais un message actionnable.
    case 'google_unavailable':
      return labels.login.errors.googleUnavailable;
    case 'google':
      return labels.login.errors.google;
    default:
      return null;
  }
}

function LoginInner() {
  const router = useRouter();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [mounted, setMounted] = useState(false);
  const [searchString, setSearchString] = useState('');
  const searchParams = useMemo(() => new URLSearchParams(searchString), [searchString]);
  const storedLocale = useSyncExternalStore<AppLocale>(emptySubscribe, getPreferredLocale, () => 'fr');
  const [localeOverride, setLocaleOverride] = useState<AppLocale | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  // #7490 — connexion par code à usage unique (comptes sans mot de passe défini).
  const [loginMode, setLoginMode] = useState<'password' | 'code'>('password');
  const [codeEmailSent, setCodeEmailSent] = useState(false);
  const [loginCode, setLoginCode] = useState('');
  const [showDemoModal, setShowDemoModal] = useState(false);
  const [demoCompanies, setDemoCompanies] = useState<DemoCompany[]>([]);
  // Vrai uniquement si l'API ne répond pas (5xx/réseau) — PAS si elle répond
  // 404 (mode démo désactivé, donc toujours en production) : dans ce cas on
  // reste silencieux (issues #2730/#4511).
  const [demoUnavailable, setDemoUnavailable] = useState(false);
  const locale: AppLocale = localeOverride ?? storedLocale;
  const labels = useMemo(() => getCopy(locale), [locale]);

  useEffect(() => {
    setMounted(true);
    // Keep the initial server render deterministic, then read the real URL
    // after hydration. Calling useSearchParams here kept this page behind the
    // null Suspense fallback in an isolated cross-origin browser navigation.
    const syncSearch = () => setSearchString(window.location.search);
    syncSearch();
    window.addEventListener('popstate', syncSearch);
    return () => window.removeEventListener('popstate', syncSearch);
  }, []);

  /**
   * #7473 — Un utilisateur DÉJÀ connecté ne doit pas pouvoir se reconnecter
   * depuis le même navigateur (empiler une seconde session). L'écran de
   * connexion était servi sans condition, y compris avec un cookie de session
   * valide.
   *
   * La redirection est conditionnée à une confirmation SERVEUR (`GET /auth/me`)
   * et non à la seule présence d'une session locale : un `localStorage` périmé
   * ne doit pas renvoyer l'utilisateur vers un tableau de bord qui le
   * rejetterait aussitôt. En cas de 401, `apiFetch` purge la session et
   * recharge cet écran — la garde ne se rejoue alors plus (plus d'utilisateur
   * stocké), donc **aucune boucle de redirection**.
   *
   * ⚠️ Volontairement PAS dans `src/proxy.ts` : #7350 documente que
   * `/auth/login` doit rester non gardé au niveau proxy (« boucle dès que le
   * cookie est périmé », cf. #3522).
   */
  useEffect(() => {
    if (!mounted || getStoredUser() === null) {
      return;
    }

    let cancelled = false;

    void (async () => {
      try {
        const response = await apiFetch('/auth/me');
        if (cancelled || !response.ok) {
          return;
        }

        const payload = await response.json() as { data?: StoredAuthUser };
        const current = payload.data;
        if (!current) {
          return;
        }

        // Session confirmée : on réaligne la session locale sur la réponse
        // serveur (identité incluse) avant de quitter l'écran de connexion.
        storeAuthSession(null, current);
        applyDocumentLocale(normalizeLocale(current.language), current.is_rtl);
        goToPostLoginTarget(resolvePostLoginTarget(current, searchParams.get('next')), router);
      } catch {
        // Session non confirmée (API injoignable) : on laisse le formulaire.
      }
    })();

    return () => {
      cancelled = true;
    };
  }, [mounted, router, searchParams]);

  useEffect(() => {
    applyDocumentLocale(locale);
  }, [locale]);

  useEffect(() => {
    let active = true;

    apiFetch('/demo-users', { method: 'GET' }, { maxRetries: 1 })
      .then((response) => {
        // 404 = mode démo volontairement désactivé (production) → silence total.
        if (response.status === 404) return null;
        if (!response.ok) throw new Error(`demo-users HTTP ${response.status}`);
        return response.json() as Promise<DemoUsersPayload>;
      })
      .then((payload) => {
        if (!active || payload === null) return;
        setDemoCompanies(normalizeDemoCompanies(payload));
      })
      .catch(() => {
        // Issue #2730 — pas de repli sur des comptes codés en dur
        // (password123) : si /demo-users ne répond pas, on ne propose aucun
        // compte. Mais on le DIT (au lieu du silence) : l'absence du bouton
        // démo en dev était indiscernable d'une panne d'API.
        if (active) {
          setDemoCompanies([]);
          setDemoUnavailable(true);
        }
      });

    return () => {
      active = false;
    };
  }, []);

  const handleLocaleChange = (value: string) => {
    const nextLocale = normalizeLocale(value);
    setLocaleOverride(nextLocale);
    storePreferredLocale(nextLocale);
    applyDocumentLocale(nextLocale);
  };

  const [coldStartHint, setColdStartHint] = useState(false);
  const [retryAttempt, setRetryAttempt] = useState(0);
  // Issue #7479 — la session EST créée (cookie httpOnly posé par /auth/login) mais
  // /auth/me a échoué : on ne parle JAMAIS d'identifiants dans ce cas, on propose
  // de recharger le profil. Un 500 intermittent de l'API est un incident de
  // service, pas un échec d'authentification.
  const [sessionUnavailable, setSessionUnavailable] = useState(false);

  const performLogin = useCallback(async (loginEmail: string, loginPassword: string, deviceName = 'Web App') => {
    setSubmitting(true);
    setError(null);
    setUrlError(null);
    setShowGoogleSignupCta(false);
    setSessionUnavailable(false);
    setRetryAttempt(0);
    const startedAt = performance.now();

    const coldStartTimer = setTimeout(() => setColdStartHint(true), 5000);

    try {
      const loginResponse = await apiFetch('/auth/login', {
        method: 'POST',
        body: JSON.stringify({
          email: loginEmail,
          password: loginPassword,
          device_name: deviceName,
        }),
      }, {
        maxRetries: 3,
        onRetry: (attempt) => {
          setColdStartHint(true);
          setRetryAttempt(attempt);
          setError(
            locale === 'fr'
              ? `Le serveur demarre, tentative ${attempt + 1}/4...`
              : locale === 'tr'
                ? `Sunucu baslatiliyor, deneme ${attempt + 1}/4...`
                : locale === 'ar'
                  ? `...${attempt + 1}/4 الخادم يستيقظ، المحاولة`
                  : `Server is waking up, attempt ${attempt + 1}/4...`,
          );
        },
      });

      const loginPayload = await loginResponse.json() as {
        data?: StoredAuthUser | { token?: string };
        token?: string;
        // Issue #5612 — 2FA challenge (backend #5436)
        mfa_challenge?: boolean;
        mfa_challenge_token?: string;
      };

      // Issue #5612 : si le backend exige un challenge TOTP, rediriger vers
      // la page /auth/2fa/challenge avant d'appeler /auth/me (pas de session
      // encore — le cookie n'est posé qu'après la vérification du code).
      if (loginPayload.mfa_challenge === true && loginPayload.mfa_challenge_token) {
        router.push(
          `/auth/2fa/challenge?token=${encodeURIComponent(loginPayload.mfa_challenge_token)}`,
        );
        return;
      }

      // Audit #1699 : le token vit dans le cookie httpOnly `leopardo_token`
      // posé par le route handler /api/v1/auth/login — il n'est jamais
      // renvoyé au navigateur et ne doit pas être stocké en localStorage.
      void loginPayload;

      // Issue #7479 — le POST /auth/login a RÉUSSI : la session est créée et le
      // cookie httpOnly est posé. Un échec de `/auth/me` juste après (observé en
      // production : login 200 puis /auth/me 500, de façon intermittente) est un
      // incident de SERVICE, pas un échec d'identifiants — le présenter comme tel
      // était un blocage d'accès trompeur.
      //
      // Deux mesures, cumulées volontairement : (1) dire la vérité au client
      // (message + mesure dédiés, #7513) et (2) lui donner une REPRISE. Sans la
      // reprise, l'utilisateur reste sur l'écran de connexion avec une session
      // valide, et une reconnexion est refusée dès qu'une session est active
      // (#7485) : le parcours deviendrait un cul-de-sac.
      let mePayload: { data?: StoredAuthUser };
      try {
        const meResponse = await apiFetch('/auth/me');
        mePayload = await meResponse.json() as { data?: StoredAuthUser };
      } catch (profileErr) {
        const status = profileErr instanceof ApiError ? profileErr.status : null;
        const code = profileErr instanceof ApiError ? (profileErr.code ?? null) : 'network';
        setError(labels.login.errors.serviceUnavailable);
        trackClientEvent('login_profile_unavailable', {
          duration_ms: Math.round(performance.now() - startedAt),
          status,
          code,
        });
        setSessionUnavailable(true);
        return;
      }
      const user = mePayload.data;

      if (!user) {
        throw new Error(labels.login.errors.missingUser);
      }

      storeAuthSession(null, user);
      applyDocumentLocale(normalizeLocale(user.language), user.is_rtl);
      const target = resolvePostLoginTarget(user, searchParams.get('next'));
      trackClientEvent('login_success', {
        duration_ms: Math.round(performance.now() - startedAt),
        role: user.role,
        manager_role: user.manager_role ?? null,
        locale: normalizeLocale(user.language),
        target,
        company_id: user.company?.id ?? null,
      });
      goToPostLoginTarget(target, router);
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
        trackClientEvent('login_failed', {
          duration_ms: Math.round(performance.now() - startedAt),
          status: err.status,
          code: err.code ?? null,
        });
      } else if (err instanceof Error) {
        setError(err.message);
        trackClientEvent('login_failed', {
          duration_ms: Math.round(performance.now() - startedAt),
          status: null,
          code: err.name,
        });
      } else {
        setError(labels.login.errors.generic);
        trackClientEvent('login_failed', {
          duration_ms: Math.round(performance.now() - startedAt),
          status: null,
          code: 'unknown',
        });
      }
    } finally {
      clearTimeout(coldStartTimer);
      setColdStartHint(false);
      setRetryAttempt(0);
      setSubmitting(false);
    }
  }, [labels.login.errors.generic, labels.login.errors.missingUser, labels.login.errors.serviceUnavailable, locale, router, searchParams]);

  /**
   * Issue #7479 — reprise après un /auth/me indisponible : on recharge le PROFIL
   * (jamais les identifiants, la session existe déjà).
   */
  const retrySessionLoad = useCallback(async () => {
    setSessionUnavailable(false);
    setSubmitting(true);
    try {
      const meResponse = await apiFetch('/auth/me');
      const mePayload = await meResponse.json() as { data?: StoredAuthUser };
      const user = mePayload.data;
      if (!user) {
        throw new Error(labels.login.errors.missingUser);
      }
      storeAuthSession(null, user);
      applyDocumentLocale(normalizeLocale(user.language), user.is_rtl);
      goToPostLoginTarget(resolvePostLoginTarget(user, searchParams.get('next')), router);
    } catch {
      setSessionUnavailable(true);
    } finally {
      setSubmitting(false);
    }
  }, [labels.login.errors.missingUser, router, searchParams]);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    await performLogin(email, password);
  };

  /**
   * #7490 — « Recevoir un code de connexion » : filet de sécurité pour les
   * comptes qui n'ont JAMAIS défini de mot de passe (onboarding self-service).
   * La demande répond toujours génériquement (anti-énumération) ; la
   * vérification passe par le route handler dédié qui pose le cookie httpOnly
   * exactement comme /auth/login, puis on charge le profil via /auth/me.
   */
  const requestLoginCode = useCallback(async () => {
    setSubmitting(true);
    setError(null);
    setUrlError(null);
    try {
      await apiFetch('/auth/login-code/request', {
        method: 'POST',
        body: JSON.stringify({ email }),
      });
      setCodeEmailSent(true);
      trackClientEvent('login_code_requested', {
        email_domain: email.split('@')[1] ?? null,
      });
    } catch (err) {
      // La réponse serveur est générique : une erreur ici est un incident
      // réseau/service, jamais une fuite d'existence de compte.
      setError(err instanceof ApiError ? err.message : i18nT(locale, 'loginCode.errorGeneric'));
    } finally {
      setSubmitting(false);
    }
  }, [email, locale]);

  const verifyLoginCode = useCallback(async () => {
    setSubmitting(true);
    setError(null);
    const startedAt = performance.now();
    try {
      await apiFetch('/auth/login-code/verify', {
        method: 'POST',
        body: JSON.stringify({ email, code: loginCode }),
      });

      // Session créée (cookie httpOnly posé par le route handler) : même
      // épilogue que performLogin — profil, session locale, redirection.
      const meResponse = await apiFetch('/auth/me');
      const mePayload = await meResponse.json() as { data?: StoredAuthUser };
      const user = mePayload.data;
      if (!user) {
        throw new Error(labels.login.errors.missingUser);
      }
      storeAuthSession(null, user);
      applyDocumentLocale(normalizeLocale(user.language), user.is_rtl);
      const target = resolvePostLoginTarget(user, searchParams.get('next'));
      trackClientEvent('login_code_success', {
        duration_ms: Math.round(performance.now() - startedAt),
        role: user.role,
        target,
      });
      goToPostLoginTarget(target, router);
    } catch (err) {
      const code = err instanceof ApiError ? (err.code ?? null) : null;
      if (code === 'LOGIN_CODE_INVALID') {
        setError(i18nT(locale, 'loginCode.errorInvalid'));
      } else if (code === 'LOGIN_CODE_TOO_MANY_ATTEMPTS') {
        setError(i18nT(locale, 'loginCode.errorTooMany'));
      } else if (code === 'LOGIN_CODE_PASSWORD_REQUIRED') {
        setError(i18nT(locale, 'loginCode.errorPasswordRequired'));
      } else if (err instanceof ApiError) {
        setError(err.message);
      } else {
        setError(i18nT(locale, 'loginCode.errorGeneric'));
      }
      trackClientEvent('login_code_failed', {
        duration_ms: Math.round(performance.now() - startedAt),
        code,
      });
    } finally {
      setSubmitting(false);
    }
  }, [email, loginCode, labels.login.errors.missingUser, locale, router, searchParams]);

  const handleCodeSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!codeEmailSent) {
      await requestLoginCode();
    } else {
      await verifyLoginCode();
    }
  };

  const selectDemoUser = useCallback((demoEmail: string, demoPassword: string, role?: string | null, country?: string | null) => {
    setEmail(demoEmail);
    setPassword(demoPassword);
    setError(null);
    setShowDemoModal(false);
    trackClientEvent('demo_user_selected', {
      role: role ?? null,
      country: country ?? null,
      email_domain: demoEmail.split('@')[1] ?? null,
    });
    void performLogin(demoEmail, demoPassword, 'Web Demo');
  }, [performLogin]);

  const registered = searchParams.get('registered') === 'true';
  const registeredPlan = searchParams.get('plan');
  const googleErrorCode = searchParams.get('error');

  // Issue #5173 — un échec Google (réseau, refus OAuth, compte inconnu)
  // arrivait sur le formulaire SANS explication : l'utilisateur croit à une
  // panne au lieu d'une action possible (ex. demander une invitation).
  const [urlError, setUrlError] = useState<string | null>(null);
  // Issue #5617 (Option A) : le 401 UNKNOWN_ACCOUNT doit proposer un chemin
  // d'action — lien vers /signup (demande d'essai) en complément du message.
  const [showGoogleSignupCta, setShowGoogleSignupCta] = useState(false);

  useEffect(() => {
    if (!googleErrorCode) {
      return;
    }
    const message = resolveGoogleError(googleErrorCode, labels);
    if (message) {
      setUrlError(message);
      setShowGoogleSignupCta(googleErrorCode === 'google_no_account');
    }
  }, [googleErrorCode, labels]);

  if (!mounted) return null;

  return (
    <main className="min-h-screen bg-transparent dark:bg-slate-950 px-4 py-6 text-slate-950 dark:text-white sm:px-6 lg:px-8 relative overflow-hidden">
      {/* Animated Background */}
      <div className="absolute inset-0 z-0">
        <div className="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] bg-emerald-500/10 rounded-full blur-[120px] animate-pulse-slow"></div>
        <div className="absolute bottom-[-10%] right-[-10%] w-[50%] h-[50%] bg-emerald-500/10 rounded-full blur-[120px] animate-pulse-slow" style={{ animationDelay: '1.5s' }}></div>
      </div>

      {/* Grid Pattern overlay — classe dédiée (globals.css), plus de style inline. */}
      <div className="absolute inset-0 z-0 opacity-10 login-grid-pattern"></div>

      <div className="mx-auto grid min-h-[calc(100vh-3rem)] w-full max-w-6xl overflow-hidden rounded-[28px] border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/50 backdrop-blur-xl shadow-2xl shadow-slate-200/70 dark:shadow-black/50 lg:grid-cols-[0.95fr_1.05fr] relative z-10 animate-fade-in">
        {/* #8419 — panneau gauche en fond BLANC comme /signup (la référence) :
            fini le panneau ardoise sombre qui jurait avec le formulaire clair.
            Le mode sombre conserve la version ardoise via les variants dark:. */}
        <section className="relative hidden flex-col justify-between bg-white p-10 text-slate-950 lg:flex overflow-hidden dark:bg-slate-950 dark:text-white">
          <div className="absolute inset-0 opacity-70 [background:radial-gradient(circle_at_18%_12%,rgba(16,185,129,0.14),transparent_32%),radial-gradient(circle_at_84%_20%,rgba(56,189,248,0.12),transparent_30%)] dark:[background:radial-gradient(circle_at_18%_12%,rgba(16,185,129,0.20),transparent_32%),radial-gradient(circle_at_84%_20%,rgba(56,189,248,0.18),transparent_30%)]" />

          {/* Internal section decoration */}
          <div className="absolute -right-20 -bottom-20 w-64 h-64 bg-emerald-500/15 rounded-full blur-3xl dark:bg-emerald-500/20"></div>

          <div className="relative">
            <Link href="/" className="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-slate-900 dark:text-slate-200 dark:hover:text-white">
              <ArrowRight className="h-4 w-4 rotate-180" aria-hidden="true" />
              {labels.login.back}
            </Link>
            <div className="mt-16 space-y-5">
              <span className="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:border-emerald-300/30 dark:bg-emerald-300/10 dark:text-emerald-100">
                <ShieldCheck className="h-4 w-4" aria-hidden="true" />
                {labels.login.secureBadge}
              </span>
              <h1 className="max-w-md text-4xl font-bold leading-tight tracking-normal text-slate-950 dark:text-white">
                {labels.login.heroTitle}
              </h1>
            </div>
          </div>

          {/* #8385 — même idée que /signup (le formulaire de référence) : le
              visuel 3D isométrique occupe la colonne de gauche. CSS 3D natif,
              aucun texte (rien à traduire), lisible sur ce panneau sombre. */}
          <div className="relative mt-8 flex flex-1 items-center justify-center">
            <SignupArtwork className="max-w-[380px]" />
          </div>
        </section>

        <section className="flex items-center justify-center px-5 py-8 sm:px-10 lg:px-14">
          <div className="w-full max-w-md">
            <div className="mb-8 flex items-center justify-between gap-4">
              <Link href="/" className="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 transition hover:text-slate-950 lg:hidden">
                <ArrowRight className="h-4 w-4 rotate-180" aria-hidden="true" />
                {labels.login.back}
              </Link>
              <label className="ml-auto inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm">
                <Globe2 className="h-4 w-4 text-slate-500" aria-hidden="true" />
                <span className="sr-only">{labels.dashboard.language}</span>
                <select
                  aria-label={labels.dashboard.language}
                  className="bg-transparent text-sm font-semibold outline-none"
                  value={locale}
                  onChange={(e) => handleLocaleChange(e.target.value)}
                >
                  <option value="fr">Français</option>
                  <option value="ar">Arabic</option>
                  <option value="tr">Türkçe</option>
                  <option value="en">English</option>
                </select>
              </label>
            </div>

            <div className="space-y-3">
              <p className="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">{labels.login.clientSpace}</p>
              <h2 className="text-3xl font-black tracking-tight text-slate-950 dark:text-white">
                {labels.login.title.split(' ')[0]} <span className="text-emerald-600 dark:text-emerald-400">{labels.login.title.split(' ').slice(1).join(' ')}</span>
              </h2>
              <p className="text-sm leading-6 text-slate-600 dark:text-slate-400">{labels.login.subtitle}</p>
            </div>

            {loginMode === 'code' ? (
              <form className="mt-8 space-y-6" onSubmit={handleCodeSubmit} data-testid="login-code-form">
                <div className="space-y-1">
                  <h3 className="text-lg font-black text-slate-950 dark:text-white">
                    {i18nT(locale, 'loginCode.title')}
                  </h3>
                  <p className="text-sm text-slate-500 dark:text-slate-400">{i18nT(locale, 'loginCode.hint')}</p>
                </div>

                {error ? (
                  <div role="alert" className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200">
                    {error}
                  </div>
                ) : null}

                <div className="space-y-2">
                  <label htmlFor="login-code-email" className="block text-sm font-semibold text-slate-900 dark:text-white">
                    {i18nT(locale, 'loginCode.emailLabel')}
                  </label>
                  <input
                    id="login-code-email"
                    name="email"
                    type="email"
                    autoComplete="email"
                    required
                    disabled={codeEmailSent}
                    className="block h-12 w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 text-sm font-medium text-slate-950 dark:text-white shadow-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 disabled:opacity-60"
                    placeholder={i18nT(locale, 'loginCode.emailPlaceholder')}
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                  />
                </div>

                {codeEmailSent ? (
                  <>
                    <p role="status" className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                      {i18nT(locale, 'loginCode.sentInfo')}
                    </p>
                    <div className="space-y-2">
                      <label htmlFor="login-code" className="block text-sm font-semibold text-slate-900 dark:text-white">
                        {i18nT(locale, 'loginCode.codeLabel')}
                      </label>
                      <input
                        id="login-code"
                        name="code"
                        type="text"
                        inputMode="numeric"
                        autoComplete="one-time-code"
                        pattern="[0-9]{6}"
                        maxLength={6}
                        required
                        className="block h-12 w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 text-center text-lg font-black tracking-[0.4em] text-slate-950 dark:text-white shadow-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                        value={loginCode}
                        onChange={(e) => setLoginCode(e.target.value.replace(/[^0-9]/g, ''))}
                      />
                    </div>
                  </>
                ) : null}

                <Button
                  type="submit"
                  loading={submitting}
                  fullWidth
                  className="h-12 rounded-xl bg-gradient-to-r from-emerald-700 to-emerald-800 px-4 text-sm font-bold text-white shadow-lg shadow-emerald-500/20 hover:from-emerald-800 hover:to-emerald-900 focus:ring-emerald-500 focus:ring-offset-2"
                >
                  {codeEmailSent
                    ? (submitting ? i18nT(locale, 'loginCode.verifying') : i18nT(locale, 'loginCode.verifyCta'))
                    : (submitting ? i18nT(locale, 'loginCode.sending') : i18nT(locale, 'loginCode.sendCta'))}
                </Button>

                <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
                  {codeEmailSent ? (
                    <button
                      type="button"
                      onClick={() => { setCodeEmailSent(false); setLoginCode(''); setError(null); }}
                      className="font-semibold text-emerald-700 transition hover:text-emerald-900"
                    >
                      {i18nT(locale, 'loginCode.resend')}
                    </button>
                  ) : <span />}
                  <button
                    type="button"
                    onClick={() => { setLoginMode('password'); setCodeEmailSent(false); setLoginCode(''); setError(null); }}
                    className="font-semibold text-slate-600 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                  >
                    {i18nT(locale, 'loginCode.backToPassword')}
                  </button>
                </div>
              </form>
            ) : (
            <form className="mt-8 space-y-6" onSubmit={handleSubmit}>
              {registered && (
                <div className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-center gap-2 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                  <CheckCircle className="w-4 h-4 text-emerald-600 flex-shrink-0" />
                  {registeredPlan === 'free'
                    ? labels.login.accountCreatedFree
                    : labels.login.accountCreatedPaid}
                </div>
              )}
              {sessionUnavailable ? (
                <div
                  // `role="status"` (et non `alert`) : c'est un ÉTAT avec une
                  // action de reprise, pas une annonce d'erreur — et l'alerte
                  // d'erreur de connexion (#7513) doit rester la seule de la
                  // page pour être annoncée une seule fois.
                  role="status"
                  aria-live="polite"
                  data-testid="session-unavailable"
                  className="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                >
                  <p className="font-semibold">{labels.login.errors.sessionUnavailable}</p>
                  <p className="mt-1">{labels.login.errors.sessionUnavailableHint}</p>
                  <button
                    type="button"
                    data-testid="session-retry"
                    onClick={retrySessionLoad}
                    className="mt-3 rounded-xl border border-amber-300 bg-white px-4 py-2 text-sm font-semibold text-amber-900 transition hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-900/40 dark:text-amber-200 dark:hover:bg-amber-900/60"
                  >
                    {labels.login.errors.retrySession}
                  </button>
                </div>
              ) : null}
              {(error ?? urlError) ? (
                <div
                  role="alert"
                  className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200"
                >
                  <p>{error ?? urlError}</p>
                  {showGoogleSignupCta && !error ? (
                    <p className="mt-2">
                      <Link
                        href={signupHref(searchParams.get('next'))}
                        className="font-black text-emerald-700 underline underline-offset-2 transition hover:text-emerald-900"
                      >
                        {labels.login.errors.googleNoAccountCta} <span aria-hidden="true">→</span>
                        <span className="sr-only">/signup</span>
                      </Link>
                    </p>
                  ) : null}
                </div>
              ) : null}

              <div className="space-y-2">
                <label htmlFor="email-address" className="block text-sm font-semibold text-slate-900 dark:text-white">
                  {labels.login.email}
                </label>
                <input
                  id="email-address"
                  name="email"
                  type="email"
                  autoComplete="email"
                  required
                  className="block h-12 w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 text-sm font-medium text-slate-950 dark:text-white shadow-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                  placeholder="manager@company.com"
                  value={email}
                  onChange={(e) => { setEmail(e.target.value); setUrlError(null); setShowGoogleSignupCta(false); }}
                />
              </div>

              <div className="space-y-2">
                <label htmlFor="password" className="block text-sm font-semibold text-slate-900 dark:text-white">
                  {labels.login.password}
                </label>
                <div className="relative">
                  <input
                    id="password"
                    name="password"
                    type={showPassword ? 'text' : 'password'}
                    autoComplete="current-password"
                    required
                    className="block h-12 w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 pr-12 text-sm font-medium text-slate-950 dark:text-white shadow-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                    placeholder={labels.login.password}
                    value={password}
                    onChange={(e) => { setPassword(e.target.value); setUrlError(null); setShowGoogleSignupCta(false); }}
                  />
                  <button
                    type="button"
                    aria-label={showPassword ? labels.login.hidePassword : labels.login.showPassword}
                    className="absolute inset-y-0 right-2 my-auto flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                    onClick={() => setShowPassword((value) => !value)}
                  >
                    {showPassword ? <EyeOff className="h-5 w-5" aria-hidden="true" /> : <Eye className="h-5 w-5" aria-hidden="true" />}
                  </button>
                </div>
              </div>

              <div className="flex flex-wrap items-center justify-between gap-3">
                <label className="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                  <input
                    id="remember-me"
                    name="remember-me"
                    type="checkbox"
                    className="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                  />
                  {labels.login.remember}
                </label>

                <Link href="/auth/forgot-password" className="text-sm font-semibold text-emerald-700 transition hover:text-emerald-900">
                  {labels.login.forgot}
                </Link>
              </div>

              {/* #7490 — comptes sans mot de passe défini : connexion par code. */}
              <p className="text-center">
                <button
                  type="button"
                  data-testid="login-code-toggle"
                  onClick={() => { setLoginMode('code'); setError(null); setUrlError(null); }}
                  className="text-sm font-semibold text-emerald-700 underline-offset-4 transition hover:text-emerald-900 hover:underline"
                >
                  {i18nT(locale, 'loginCode.linkLabel')}
                </button>
              </p>

              <Button
                type="submit"
                loading={submitting}
                fullWidth
                className="h-12 rounded-xl bg-gradient-to-r from-emerald-700 to-emerald-800 px-4 text-sm font-bold text-white shadow-lg shadow-emerald-500/20 hover:from-emerald-800 hover:to-emerald-900 focus:ring-emerald-500 focus:ring-offset-2"
              >
                {submitting ? labels.login.loading : labels.login.submit}
              </Button>

              <a
                href={googleAuthHref(searchParams.get('next'))}
                className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-bold text-slate-800 shadow-sm transition hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800"
              >
                <GoogleGlyph />
                {i18nT(locale, 'auth.continue_with_google')}
              </a>

              {/* Entrée permanente vers la création de compte : elle n’existait
                  qu’en cas d’erreur Google (« aucun compte ») — impossible de
                  démarrer un essai depuis l’écran de connexion (#7231). */}
              <p className="text-center text-sm text-slate-600 dark:text-slate-400">
                <Link
                  href={signupHref(searchParams.get('next'))}
                  className="font-black text-emerald-700 underline-offset-4 transition hover:text-emerald-900 hover:underline"
                >
                  {i18nT(locale, 'user_auth.no_account')}
                </Link>
              </p>

              {coldStartHint && submitting ? (
                <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 space-y-2 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                  <p className="font-medium">
                    {locale === 'fr'
                      ? 'Le serveur de demo se reveille, cela peut prendre jusqu\'a 60 secondes...'
                      : locale === 'tr'
                        ? 'Demo sunucusu uyaniyor, 60 saniye kadar surebilir...'
                        : locale === 'ar'
                          ? '...خادم العرض يستيقظ، قد يستغرق حتى 60 ثانية'
                          : 'Demo server is waking up, this may take up to 60 seconds...'}
                  </p>
                  {retryAttempt > 0 && (
                    <div className="flex items-center gap-2">
                      <div className="flex-1 h-1.5 bg-amber-200 rounded-full overflow-hidden">
                        <div
                          className="h-full bg-amber-500 rounded-full transition-all duration-500"
                          style={{ width: `${Math.min((retryAttempt / 3) * 100, 100)}%` }}
                        />
                      </div>
                      <span className="text-xs font-mono text-amber-600">{retryAttempt}/3</span>
                    </div>
                  )}
                </div>
              ) : null}

              {demoCompanies.length > 0 ? (
                <button
                  type="button"
                  onClick={() => setShowDemoModal(true)}
                  className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-2xl border border-emerald-500/20 bg-emerald-500/5 px-4 text-xs font-black uppercase tracking-widest text-emerald-600 transition hover:bg-emerald-500/10 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                >
                  <Sparkles className="h-4 w-4" aria-hidden="true" />
                  {labels.login.demoAccess}
                </button>
              ) : null}

              {demoUnavailable ? (
                <p role="status" className="text-center text-xs font-semibold text-amber-600">
                  {labels.login.demoUnavailable}
                </p>
              ) : null}

              <p className="text-center text-xs leading-5 text-slate-500 dark:text-slate-400">
                {labels.login.supportCopy}{' '}
                <Link href="/contact" className="font-semibold text-slate-800 underline-offset-4 hover:underline dark:text-slate-200">
                  {labels.login.supportLink}
                </Link>
              </p>
            </form>
            )}

            {showDemoModal ? (
              <div
                className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
                onClick={(e) => { if (e.target === e.currentTarget) setShowDemoModal(false); }}
              >
                <div className="max-h-[84vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                  <div className="sticky top-0 flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-5 dark:border-slate-800 dark:bg-slate-900">
                    <div>
                      <h3 className="text-lg font-bold text-slate-950 dark:text-white">{labels.login.demoTitle}</h3>
                      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{labels.login.demoSubtitle}</p>
                    </div>
                    <button
                      type="button"
                      aria-label={labels.login.close}
                      className="flex h-10 w-10 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                      onClick={() => setShowDemoModal(false)}
                    >
                      <X className="h-5 w-5" aria-hidden="true" />
                    </button>
                  </div>
                  <div className="space-y-5 p-6">
                    {demoCompanies.map((company) => (
                      <div key={company.slug}>
                        <h4 className="mb-2 text-xs font-bold uppercase tracking-[0.16em] text-slate-500 dark:text-slate-400">
                          {company.name} ({company.country})
                        </h4>
                        <div className="grid gap-2">
                          {company.users.map((user) => (
                            <button
                              key={user.email}
                              type="button"
                              className="w-full rounded-xl border border-slate-200 p-4 text-left transition hover:border-emerald-300 hover:bg-emerald-50/60 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-slate-700 dark:hover:border-emerald-700 dark:hover:bg-emerald-950/40"
                              onClick={() => selectDemoUser(user.email, user.password, user.managerRole ?? user.role, company.country)}
                            >
                              <div className="flex items-center justify-between gap-3">
                                <span className="font-semibold text-slate-950 dark:text-white">{user.name}</span>
                                <span className="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                  {user.managerRole ?? user.role}
                                </span>
                              </div>
                              <span className="mt-1 block text-sm text-slate-500 dark:text-slate-400">{user.email}</span>
                            </button>
                          ))}
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            ) : null}
          </div>
        </section>
      </div>
    </main>
  );
}

export default function LoginPage() {
  return (
    <Suspense fallback={null}>
      <LoginInner />
    </Suspense>
  );
}

