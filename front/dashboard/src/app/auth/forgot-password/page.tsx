import Link from 'next/link';
import { ArrowLeft, CheckCircle2, LockKeyhole, Mail } from 'lucide-react';

import { ForgotPasswordForm } from './ForgotPasswordForm';

export default async function ForgotPasswordPage({
  searchParams,
}: {
  searchParams: Promise<{ vertical?: string; profil?: string; lang?: string }>;
}) {
  const params = await searchParams;
  const backQuery = new URLSearchParams();
  if (params.vertical) backQuery.set('vertical', params.vertical);
  if (params.profil) backQuery.set('profil', params.profil);
  if (params.lang) backQuery.set('lang', params.lang);
  const backQueryString = backQuery.toString();
  const backHref = backQueryString ? `/auth/login?${backQueryString}` : '/auth/login';

  return (
    <main className="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
      <section className="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl">
        <header className="bg-gradient-to-br from-emerald-700 to-teal-600 p-8 text-white">
          <div className="mb-4 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wide">
            <LockKeyhole className="h-4 w-4" aria-hidden="true" /> Leopardo
          </div>
          <h1 className="text-2xl font-black">Mot de passe oublié</h1>
          <p className="mt-2 text-sm text-emerald-50">
            Saisissez l’adresse e-mail de votre compte. Si elle correspond à un compte, nous enverrons un lien de réinitialisation.
          </p>
        </header>

        <div className="p-8">
          <ForgotPasswordForm />
          <Link
            href={backHref}
            className="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 transition hover:text-slate-950"
          >
            <ArrowLeft className="h-4 w-4" aria-hidden="true" /> Retour à la connexion
          </Link>
        </div>
      </section>
    </main>
  );
}
