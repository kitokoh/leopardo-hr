'use client';

/**
 * Page de connexion UNIQUE du back-office (front/dashboard).
 *
 * - `/auth/login` : une seule page, avec le sélecteur de type de profil
 *   (Direction, Gérant, Serveur, Livreur pour le restaurant ; un profil
 *   « Espace professionnel » pour les autres verticales).
 * - `?vertical=<slug>` : verticale pré-sélectionnée depuis la vitrine publique
 *   (ex. `?vertical=travel`).
 * - `?profil=<slug>` : profil pré-sélectionné (ex. `?profil=principal`).
 * - `/auth/login/<slug>` : ancienne URL par profil → redirige vers la page
 *   unique avec `?profil=<slug>` (ou `?vertical=<slug>`).
 *
 * Après connexion, la redirection suit le profil réel du compte : un compte
 * Direction qui s'est connecté depuis l'onglet Serveur arrive sur son espace
 * Direction, sans page d'erreur ni déconnexion.
 */
import { Suspense, useCallback, useEffect, useMemo, useState, type FormEvent } from 'react';
import Link from 'next/link';
import { useParams, useRouter, useSearchParams } from 'next/navigation';
import {
  ArrowRight,
  Bike,
  Briefcase,
  Building2,
  Car,
  CheckCircle,
  Eye,
  EyeOff,
  Loader2,
  LockKeyhole,
  Pill,
  Plane,
  ShieldCheck,
  ShoppingBag,
  Store,
  UtensilsCrossed,
  type LucideIcon,
} from 'lucide-react';

import { ApiError, apiFetch } from '@/lib/api-client';
import { storeAuthSession, type StoredAuthUser } from '@/lib/auth-session';
import {
  AUTH_VERTICALS,
  DEMO_PASSWORD,
  findAuthProfile,
  profileForUser,
  profilesForVertical,
  resolveVertical,
  type AuthProfile,
  type AuthProfileIcon,
  type AuthVerticalSlug,
} from '@/lib/auth-profiles';

const PROFILE_ICONS: Record<AuthProfileIcon, LucideIcon> = {
  shield: ShieldCheck,
  store: Store,
  utensils: UtensilsCrossed,
  bike: Bike,
  'shopping-bag': ShoppingBag,
  building: Building2,
  briefcase: Briefcase,
  plane: Plane,
  pill: Pill,
  car: Car,
};

function LoginPageInner() {
  const params = useParams<{ profil?: string[] }>();
  const searchParams = useSearchParams();
  const router = useRouter();

  const slugParam = (Array.isArray(params?.profil) ? params.profil[0] : undefined)?.toLowerCase();
  const verticalParam = searchParams.get('vertical')?.toLowerCase() ?? null;
  const profilParam = (searchParams.get('profil')?.toLowerCase() ?? slugParam) ?? null;
  const langParam = searchParams.get('lang');

  const vertical: AuthVerticalSlug = useMemo(() => {
    const fromQuery = resolveVertical(verticalParam);
    if (fromQuery) {
      return fromQuery;
    }
    if (profilParam) {
      const found = findAuthProfile(profilParam);
      if (found) {
        return resolveVertical(found.slug) ?? 'restaurant';
      }
    }
    return 'restaurant';
  }, [profilParam, verticalParam]);

  const profiles = useMemo(() => profilesForVertical(vertical), [vertical]);
  const verticalConfig = AUTH_VERTICALS[vertical];

  const [selectedSlug, setSelectedSlug] = useState<string>(() => {
    const match = profiles.find((item) => item.slug === profilParam);
    return (match ?? profiles[0]).slug;
  });

  // Resynchronise le profil quand la verticale change (lien depuis une autre vitrine).
  useEffect(() => {
    setSelectedSlug((current) => {
      const match = profiles.find((item) => item.slug === profilParam);
      if (match) {
        return match.slug;
      }
      if (profiles.some((item) => item.slug === current)) {
        return current;
      }
      return profiles[0].slug;
    });
  }, [profiles, profilParam]);

  const profile = profiles.find((item) => item.slug === selectedSlug) ?? profiles[0];
  const Icon = PROFILE_ICONS[profile.icon];

  const canonicalHref = useCallback(
    (slug: string) => {
      const qs = new URLSearchParams();
      qs.set('vertical', vertical);
      if (vertical === 'restaurant' && slug !== 'principal') {
        qs.set('profil', slug);
      }
      if (langParam) {
        qs.set('lang', langParam);
      }
      return `/auth/login?${qs.toString()}`;
    },
    [langParam, vertical],
  );
  const forgotPasswordHref = useMemo(
    () => canonicalHref(profile.slug).replace('/auth/login', '/auth/forgot-password'),
    [canonicalHref, profile.slug],
  );

  // Ancienne URL `/auth/login/<slug>` → page unique avec `?profil=` / `?vertical=`.
  useEffect(() => {
    if (!slugParam) {
      return;
    }
    const target = findAuthProfile(slugParam);
    if (!target) {
      router.replace('/auth/login');
      return;
    }
    const targetVertical = resolveVertical(target.slug);
    const qs = new URLSearchParams();
    if (targetVertical && targetVertical !== 'restaurant') {
      qs.set('vertical', targetVertical);
    } else {
      qs.set('vertical', 'restaurant');
      if (target.slug !== 'principal') {
        qs.set('profil', target.slug);
      }
    }
    if (langParam) {
      qs.set('lang', langParam);
    }
    router.replace(`/auth/login?${qs.toString()}`);
  }, [langParam, router, slugParam]);

  useEffect(() => {
    document.title = `Connexion ${profile.title} — Leopardo`;
  }, [profile.title]);

  const selectProfile = (slug: string) => {
    setSelectedSlug(slug);
    if (typeof window !== 'undefined') {
      window.history.replaceState(null, '', canonicalHref(slug));
    }
  };

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [isLocal, setIsLocal] = useState(false);

  useEffect(() => {
    const host = window.location.hostname;
    setIsLocal(host === 'localhost' || host === '127.0.0.1');
  }, []);

  const fillDemoAccount = useCallback(() => {
    setEmail(profile.demoEmail);
    setPassword(DEMO_PASSWORD);
    setError('');
  }, [profile.demoEmail]);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setError('');

    try {
      const response = await apiFetch('/auth/login', {
        method: 'POST',
        body: JSON.stringify({ email: email.trim(), password }),
      });
      const payload = (await response.json()) as {
        data?: StoredAuthUser;
        mfa_challenge?: boolean;
      };

      if (payload.mfa_challenge) {
        setError('Ce compte demande une double authentification, non prise en charge sur cette page.');
        return;
      }

      const user = payload.data;
      if (!user) {
        setError('Réponse de connexion inattendue. Réessayez.');
        return;
      }

      const accepted = profile.accepts(user);
      const fallback = accepted ? null : profileForUser(user, vertical);

      if (!accepted && !fallback) {
        // Le jeton vient d'être posé dans le cookie httpOnly : on ferme la
        // session pour ne pas laisser un compte client connecté au back-office.
        try {
          await fetch('/api/v1/auth/logout', {
            method: 'POST',
            headers: { Accept: 'application/json' },
          });
        } catch {
          // cookie local effacé par la route logout côté serveur ; sinon ignoré
        }
        setError(
          "Ce compte n'est pas un compte professionnel. Utilisez la connexion du portail pour un compte client.",
        );
        setPassword('');
        return;
      }

      storeAuthSession(null, user);
      window.location.assign((fallback ?? profile).landing);
    } catch (err) {
      if (err instanceof ApiError) {
        const code = (err.code ?? '').toUpperCase();
        if (err.status === 401 || err.status === 422 || code === 'INVALID_CREDENTIALS') {
          setError('E-mail ou mot de passe incorrect.');
        } else if (err.status === 429) {
          setError('Trop de tentatives. Patientez une minute avant de réessayer.');
        } else {
          setError(err.message || 'Connexion impossible. Réessayez.');
        }
      } else {
        setError('Connexion impossible. Vérifiez votre réseau et réessayez.');
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div
      lang="fr"
      className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-slate-50 px-4 py-10"
    >
      <div className="login-grid-pattern pointer-events-none absolute inset-0 opacity-40" aria-hidden="true" />
      <div className="relative w-full max-w-5xl">
        <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
          <span className="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-700">
            <ShieldCheck className="h-4 w-4" aria-hidden="true" />
            Back-office Leopardo
          </span>
          <span className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-bold text-slate-600">
            {verticalConfig.title}
          </span>
        </div>

        {profiles.length > 1 ? (
          <div
            className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
            role="tablist"
            aria-label="Type de profil"
          >
            {profiles.map((item) => {
              const ItemIcon = PROFILE_ICONS[item.icon];
              const active = item.slug === profile.slug;
              return (
                <button
                  key={item.slug}
                  type="button"
                  role="tab"
                  aria-selected={active}
                  onClick={() => selectProfile(item.slug)}
                  className={`flex items-center gap-3 rounded-2xl border p-3 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40 ${
                    active
                      ? 'border-slate-900 bg-white shadow-md'
                      : 'border-slate-200 bg-white/70 hover:border-slate-300 hover:bg-white'
                  }`}
                >
                  <span
                    className={`inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br ${item.accent.gradient} text-white shadow-sm`}
                  >
                    <ItemIcon className="h-5 w-5" aria-hidden="true" />
                  </span>
                  <span className="min-w-0">
                    <span className="block text-[11px] font-bold uppercase tracking-wide text-slate-500">
                      {item.badge}
                    </span>
                    <span className="block truncate text-sm font-black text-slate-950">
                      {item.title}
                    </span>
                  </span>
                </button>
              );
            })}
          </div>
        ) : null}

        <div className="grid overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-premium md:grid-cols-[1fr_1.1fr]">
          {/* Panneau identité du profil sélectionné */}
          <aside
            className={`relative flex flex-col justify-between bg-gradient-to-br ${profile.accent.gradient} p-8 text-white`}
          >
            <div>
              <div className="flex items-center gap-3">
                <span className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 backdrop-blur">
                  <Icon className="h-6 w-6" aria-hidden="true" />
                </span>
                <span className="inline-flex rounded-full bg-white/15 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide backdrop-blur">
                  {profile.badge}
                </span>
              </div>
              <h1 className="mt-5 text-3xl font-black leading-tight tracking-tight">{profile.title}</h1>
              <p className="mt-2 text-sm font-semibold text-white/90">{profile.tagline}</p>
              <p className="mt-3 text-sm leading-6 text-white/80">{profile.description}</p>
            </div>
            <ul className="mt-8 space-y-2.5">
              {profile.abilities.map((ability) => (
                <li key={ability} className="flex items-start gap-2 text-sm leading-5 text-white/90">
                  <CheckCircle className="mt-0.5 h-4 w-4 shrink-0 text-white" aria-hidden="true" />
                  {ability}
                </li>
              ))}
            </ul>
          </aside>

          {/* Formulaire */}
          <section className="flex flex-col justify-center p-8 sm:p-10">
            <div className="flex items-center gap-2 text-slate-950">
              <LockKeyhole className="h-5 w-5 text-slate-500" aria-hidden="true" />
              <h2 className="text-xl font-black tracking-tight">Connexion {profile.badge}</h2>
            </div>
            <p className="mt-1.5 text-sm text-slate-600">
              Entrez vos identifiants. Vous serez dirigé vers votre espace.
            </p>

            <form className="mt-6 space-y-4" onSubmit={handleSubmit} noValidate={false}>
              {error ? (
                <div
                  role="alert"
                  className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
                >
                  {error}
                </div>
              ) : null}

              <div className="space-y-1.5">
                <label htmlFor="login-email" className="block text-sm font-semibold text-slate-900">
                  Adresse e-mail
                </label>
                <input
                  id="login-email"
                  name="email"
                  type="email"
                  autoComplete="email"
                  required
                  disabled={submitting}
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                  placeholder="prenom@exemple.com"
                  className={`block h-12 w-full rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2 disabled:opacity-60 ${profile.accent.focus}`}
                />
              </div>

              <div className="space-y-1.5">
                <div className="flex items-center justify-between">
                  <label htmlFor="login-password" className="block text-sm font-semibold text-slate-900">
                    Mot de passe
                  </label>
                  <button
                    type="button"
                    onClick={() => setShowPassword((value) => !value)}
                    className="inline-flex items-center gap-1 text-xs font-bold text-slate-600 transition hover:text-slate-900"
                    aria-label={showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
                  >
                    {showPassword ? (
                      <EyeOff className="h-4 w-4" aria-hidden="true" />
                    ) : (
                      <Eye className="h-4 w-4" aria-hidden="true" />
                    )}
                    {showPassword ? 'Masquer' : 'Afficher'}
                  </button>
                </div>
                <input
                  id="login-password"
                  name="password"
                  type={showPassword ? 'text' : 'password'}
                  autoComplete="current-password"
                  required
                  disabled={submitting}
                  value={password}
                  onChange={(event) => setPassword(event.target.value)}
                  placeholder="Votre mot de passe"
                  className={`block h-12 w-full rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2 disabled:opacity-60 ${profile.accent.focus}`}
                />
              </div>

              <button
                type="submit"
                disabled={submitting}
                className={`inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl px-4 text-sm font-bold text-white shadow-lg transition focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:opacity-70 ${profile.accent.button}`}
              >
                {submitting ? (
                  <>
                    <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                    Connexion en cours…
                  </>
                ) : (
                  <>
                    Se connecter
                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                  </>
                )}
              </button>
            </form>

            <Link
              href={forgotPasswordHref}
              className="mt-4 inline-flex text-sm font-semibold text-slate-700 underline underline-offset-4 transition hover:text-slate-950"
            >
              Mot de passe oublié ?
            </Link>

            {isLocal && profile.demoEmail ? (
              <div className={`mt-6 rounded-2xl border border-slate-200 p-4 text-sm ${profile.accent.soft}`}>
                <p className="font-bold text-slate-900">Compte de recette ({profile.badge})</p>
                <p className="mt-1 text-slate-600">
                  {profile.demoEmail} — mot de passe : {DEMO_PASSWORD}
                </p>
                <button
                  type="button"
                  onClick={fillDemoAccount}
                  className="mt-2 inline-flex items-center gap-1.5 text-sm font-bold text-slate-900 underline underline-offset-2 transition hover:text-slate-700"
                >
                  Remplir le formulaire avec ce compte
                </button>
              </div>
            ) : null}
          </section>
        </div>
      </div>
    </div>
  );
}

export default function LoginPage() {
  return (
    <Suspense fallback={null}>
      <LoginPageInner />
    </Suspense>
  );
}
