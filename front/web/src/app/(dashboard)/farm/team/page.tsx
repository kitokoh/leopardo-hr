'use client';

/**
 * FARM-UI-04 (#10259) — page équipe, collaborateurs et catalogue d'outils.
 *
 * Adossée à `GET /farm/apps/catalogue` et
 * `GET /farm/apps/roles/{role}/tools`.
 *
 * Exigences d'honnêteté :
 *  - un outil non activé n'est jamais listé comme disponible ;
 *  - aucun faux lien de téléchargement mobile : `mobile_available: false` est
 *    respecté et expliqué, jamais remplacé par un bouton mort ;
 *  - les rôles affichés sont ceux du registre serveur.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { CheckCircle2, Smartphone, UsersRound, Wrench } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { Badge, ErrorBanner, LoadingState, Section } from '../_components/farm-ui';
import {
  fetchFarmCatalogue,
  fetchFarmToolsForRole,
  roleLabel,
  toolLabel,
  type FarmCatalogue,
} from '../_lib/farm-api';

export default function FarmTeamPage() {
  const [catalogue, setCatalogue] = useState<FarmCatalogue | null>(null);
  const [roleTools, setRoleTools] = useState<Record<string, string[]>>({});
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const data = await fetchFarmCatalogue();
      setCatalogue(data);
      if (data === null) {
        setError('Le catalogue des outils est indisponible. Vérifiez que la solution Farm OS est activée.');
        return;
      }
      const roles = Object.keys(data.roles ?? {});
      const entries = await Promise.all(
        roles.map(async (role) => [role, await fetchFarmToolsForRole(role)] as const),
      );
      setRoleTools(Object.fromEntries(entries));
    } catch {
      setError('Impossible de charger l’équipe et les outils.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const tools = catalogue?.tools ?? [];
  const roles = Object.keys(catalogue?.roles ?? {});
  const mobileApp = catalogue?.mobile_app;

  return (
    <ModulePageShell
      title="Équipe & outils"
      subtitle="Qui travaille sur l’exploitation, et avec quels outils réellement activés"
      icon={UsersRound}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          ← Tableau de bord
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label="Chargement de l’équipe…" />
        ) : (
          <>
            <Section
              title="Outils activés"
              description="Seuls les outils réellement activés pour votre exploitation apparaissent ici."
              testId="farm-team-tools"
            >
              {tools.length === 0 ? (
                <p className="text-sm text-slate-500">Aucun outil activé pour le moment.</p>
              ) : (
                <ul className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                  {tools.map((tool) => (
                    <li
                      key={tool.code}
                      className="flex items-center justify-between gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm"
                    >
                      <span className="flex items-center gap-2 font-semibold text-slate-800">
                        <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                        {toolLabel(tool.code)}
                      </span>
                      <Badge tone="success">Actif</Badge>
                    </li>
                  ))}
                </ul>
              )}
            </Section>

            <Section
              title="Accès par rôle"
              description="Chaque collaborateur ne reçoit que les outils dont son rôle a l’usage — un ouvrier n’a pas accès aux outils financiers."
              testId="farm-team-roles"
            >
              {roles.length === 0 ? (
                <p className="text-sm text-slate-500">Aucun rôle déclaré.</p>
              ) : (
                <div className="space-y-4">
                  {roles.map((role) => {
                    const roleToolCodes = roleTools[role] ?? [];
                    return (
                      <div key={role} className="rounded-xl border border-slate-200 p-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                          <span className="flex items-center gap-2 text-sm font-bold text-slate-900">
                            <Wrench className="h-4 w-4 text-emerald-600" />
                            {roleLabel(role)}
                          </span>
                          <Badge tone="info">{roleToolCodes.length} outil(s)</Badge>
                        </div>
                        {roleToolCodes.length === 0 ? (
                          <p className="mt-2 text-xs text-slate-500">
                            Aucun outil activé pour ce rôle sur votre exploitation.
                          </p>
                        ) : (
                          <div className="mt-2 flex flex-wrap gap-1.5">
                            {roleToolCodes.map((code) => (
                              <span
                                key={code}
                                className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700"
                              >
                                {toolLabel(code)}
                              </span>
                            ))}
                          </div>
                        )}
                      </div>
                    );
                  })}
                </div>
              )}
            </Section>

            <Section
              title="Application mobile"
              description="Aucun lien de téléchargement n’est affiché s’il n’existe pas réellement."
              testId="farm-team-mobile"
            >
              {mobileApp?.available ? (
                <p className="flex items-center gap-2 text-sm text-emerald-700">
                  <Smartphone className="h-4 w-4" />
                  Application mobile disponible.
                </p>
              ) : (
                <div className="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-4 text-sm text-slate-600">
                  <p className="flex items-center gap-2 font-semibold text-slate-700">
                    <Smartphone className="h-4 w-4 text-slate-400" />
                    Application mobile dédiée : pas encore publiée
                  </p>
                  <p className="mt-1 text-xs text-slate-500">
                    L’espace professionnel web reste le moyen d’accès réel. Aucun lien de téléchargement n’est proposé
                    tant qu’une application n’est pas publiée et testée.
                  </p>
                </div>
              )}
            </Section>

            <Section
              title="Mes logiciels"
              description="Le centre d’accès aux outils de votre exploitation."
              testId="farm-team-catalogue"
            >
              <p className="text-sm text-slate-600">
                {tools.length} outil(s) actif(s) sur {roles.length} rôle(s) configuré(s). Les outils s’activent depuis les
                réglages de l’exploitation ; un outil désactivé disparaît de cet espace et de l’API.
              </p>
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
