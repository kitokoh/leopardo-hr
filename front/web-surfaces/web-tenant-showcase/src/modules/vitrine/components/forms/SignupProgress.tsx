'use client';

import { Check } from 'lucide-react';

/**
 * #10206 — indicateur d'étapes du tunnel d'inscription.
 *
 * Le tunnel a 5 états internes (`form`, `otp`, `pending`, `tracking`,
 * `success`) mais l'utilisateur n'en voyait aucun : il ne savait ni où il en
 * était ni combien d'étapes restaient. Ce composant les ramène à TROIS jalons
 * lisibles, affichés sur les 5 états :
 *
 *   1. Compte        → `form`
 *   2. Vérification  → `otp`, `pending`
 *   3. Espace prêt   → `tracking` (en cours), `success` (fait)
 *
 * Purement présentationnel : aucune logique métier, aucun appel réseau.
 * Le jalon « Espace prêt » reste « en cours » tant que le provisioning n'a
 * pas abouti — jamais de faux succès.
 */

export type SignupStep = 'form' | 'otp' | 'pending' | 'tracking' | 'success';

type Milestone = {
  key: 'account' | 'verify' | 'ready';
};

const MILESTONES: Milestone[] = [{ key: 'account' }, { key: 'verify' }, { key: 'ready' }];

/** État de chaque jalon pour un état du tunnel. */
export function milestoneState(
  step: SignupStep,
  milestone: Milestone['key'],
): 'done' | 'current' | 'upcoming' {
  const order: Record<Milestone['key'], number> = { account: 0, verify: 1, ready: 2 };
  const currentIndex: Record<SignupStep, number> = {
    form: 0,
    otp: 1,
    pending: 1,
    tracking: 2,
    success: 2,
  };

  const index = order[milestone];
  const current = currentIndex[step];

  if (index < current) return 'done';
  if (index === current) return 'current';
  return 'upcoming';
}

export function SignupProgress({
  step,
  labels,
  ariaLabel,
  className = '',
}: {
  step: SignupStep;
  /** Libellés localisés (`signup.progress.*`) — obligatoires : aucun texte
   *  utilisateur en dur dans ce composant (garde i18n). */
  labels: Record<Milestone['key'], string>;
  /** Libellé accessible de la liste (`signup.progressAria`). */
  ariaLabel: string;
  className?: string;
}) {
  return (
    <ol
      role="list"
      aria-label={ariaLabel}
      data-testid="signup-progress"
      className={`mb-6 flex items-center gap-2 ${className}`}
    >
      {MILESTONES.map((milestone, i) => {
        const state = milestoneState(step, milestone.key);
        const label = labels[milestone.key];

        return (
          <li
            key={milestone.key}
            aria-current={state === 'current' ? 'step' : undefined}
            data-state={state}
            className="flex flex-1 items-center gap-2"
          >
            <span
              aria-hidden="true"
              className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-[11px] font-bold ${
                state === 'done'
                  ? 'border-emerald-600 bg-emerald-600 text-white'
                  : state === 'current'
                    ? 'border-emerald-600 bg-white text-emerald-700 dark:bg-slate-900 dark:text-emerald-300'
                    : 'border-slate-300 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-500'
              }`}
            >
              {state === 'done' ? <Check className="h-3.5 w-3.5" /> : i + 1}
            </span>
            <span
              className={`truncate text-xs font-semibold ${
                state === 'upcoming'
                  ? 'text-slate-400 dark:text-slate-500'
                  : 'text-slate-700 dark:text-slate-200'
              }`}
            >
              {label}
            </span>
            {i < MILESTONES.length - 1 && (
              <span
                aria-hidden="true"
                className={`ml-1 hidden h-px flex-1 sm:block ${
                  state === 'done' ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700'
                }`}
              />
            )}
          </li>
        );
      })}
    </ol>
  );
}
