import Link from 'next/link';
import { CalendarX2 } from 'lucide-react';

/**
 * 404 de l'agenda — un slug inconnu, un événement dépublié ou archivé (fin
 * d'événement) n'affecte que l'agenda : la vitrine et les autres verticales
 * continuent de fonctionner normalement.
 */
export default function AgendaNotFound() {
  return (
    <div className="flex min-h-screen items-center justify-center bg-slate-50 px-4 dark:bg-slate-950">
      <div className="mx-auto max-w-xl text-center">
        <CalendarX2 className="mx-auto h-12 w-12 text-slate-300" />
        <h1 className="mt-4 text-2xl font-bold text-slate-900 dark:text-white">
          Cet événement n&apos;est plus disponible
        </h1>
        <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
          Le lien est peut-être erroné, ou l&apos;événement est terminé et sa page a été retirée par
          l&apos;organisateur.
        </p>
        <Link
          href="/agenda"
          className="mt-6 inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:from-indigo-700 hover:to-violet-700"
        >
          Voir tous les événements
        </Link>
      </div>
    </div>
  );
}
