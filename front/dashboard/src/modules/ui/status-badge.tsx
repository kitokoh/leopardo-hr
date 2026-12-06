/**
 * StatusBadge — badge d'etat partage entre l'espace authentifie et les
 * surfaces publiques.
 *
 * #10273 (constat 2026-12-06) : ce composant vivait dans
 * `app/(dashboard)/edu-manager/_components/edu-ui.tsx`. Or
 * `app/guardian-portal/page.tsx` — une route PUBLIQUE (lien tokenise a usage
 * unique, hors auth employe) — l'importait par chemin relatif
 * `../(dashboard)/edu-manager/_components/edu-ui`. C'etait une fuite de
 * frontiere : une surface anonyme dependait d'un fichier de l'espace
 * authentifie, donc du build et du bundle prives.
 *
 * Le composant est PUR (aucun etat, aucun appel API, aucune dependance) : sa
 * place est dans un module horizontal, pas dans une route. `modules/ui` est
 * explicitement autorise par `check-surface-boundary.py` (liste des modules
 * horizontaux), donc les deux mondes peuvent l'importer sans se coupler.
 *
 * `edu-ui.tsx` le re-exporte : les 13 ecrans EduManager n'ont pas eu a
 * changer d'import, et il n'existe qu'une seule implementation.
 */

export function StatusBadge({ status, label }: { status: string; label?: string }) {
  // #9790 — les statuts de frais (`partial`, `paid`, `waived`, `cancelled`)
  // tombaient tous dans le ton par defaut et s'affichaient BRUTS en majuscules
  // (« PARTIAL ») : un directeur lisait un code technique, pas un etat. Le
  // libelle est desormais fourni par l'appelant (catalogue i18n) et les tons
  // distinguent l'encaisse (vert) du partiel (ambre) du terminal (gris).
  const tone =
    status === 'active' ||
    status === 'published' ||
    status === 'validated' ||
    status === 'paid'
      ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
      : status === 'draft' || status === 'pending' || status === 'partial'
        ? 'border-amber-200 bg-amber-50 text-amber-700'
        : status === 'inactive' ||
            status === 'archived' ||
            status === 'rejected' ||
            status === 'waived' ||
            status === 'cancelled'
          ? 'border-slate-200 bg-slate-100 text-slate-500'
          : 'border-cyan-200 bg-cyan-50 text-cyan-700';

  return (
    <span className={`inline-block rounded-lg border px-2 py-0.5 text-xs font-black uppercase tracking-widest ${tone}`}>
      {label ?? status}
    </span>
  );
}
