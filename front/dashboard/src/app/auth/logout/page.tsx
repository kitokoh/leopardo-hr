'use client';

/**
 * Déconnexion du back-office : révoque la session côté API, efface la session
 * locale puis renvoie sur la page de connexion.
 */
import { useEffect, useState } from 'react';
import Link from 'next/link';
import { Loader2, LogOut } from 'lucide-react';
import { clearAuthSession } from '@/lib/auth-session';
import { clearTenantBrandingCache } from '@/lib/tenant-branding';

export default function LogoutPage() {
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    let cancelled = false;

    void (async () => {
      try {
        await fetch('/api/v1/auth/logout', {
          method: 'POST',
          headers: { Accept: 'application/json' },
        });
      } catch {
        // Le cookie local est effacé dans tous les cas ci-dessous.
      } finally {
        clearTenantBrandingCache();
        clearAuthSession();
        if (!cancelled) {
          window.location.replace('/auth/login');
        }
      }
    })();

    return () => {
      cancelled = true;
    };
  }, []);

  return (
    <div className="flex min-h-screen items-center justify-center bg-slate-50 px-4">
      <div className="w-full max-w-sm rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-premium">
        <span className="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-950 text-white">
          <LogOut className="h-5 w-5" aria-hidden="true" />
        </span>
        <h1 className="mt-4 text-xl font-black text-slate-950">
          {failed ? 'Déconnexion terminée' : 'Déconnexion en cours…'}
        </h1>
        <p className="mt-2 inline-flex items-center gap-2 text-sm text-slate-600">
          {!failed ? <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" /> : null}
          Vous allez être redirigé vers la page de connexion.
        </p>
        <Link
          href="/auth/login"
          className="mt-5 inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-700"
        >
          Retour à la connexion
        </Link>
      </div>
    </div>
  );
}
