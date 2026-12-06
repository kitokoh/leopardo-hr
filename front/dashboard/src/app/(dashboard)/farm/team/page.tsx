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
 *
 * Tout le texte visible vient du catalogue ×4 `@/lib/i18n/farm`.
 */
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { CheckCircle2, Smartphone, UsersRound, Wrench } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { getPreferredLocale, type AppLocale } from '@/lib/i18n';
import { farmCopy } from '@/lib/i18n/farm';
import { Badge, ErrorBanner, LoadingState, Section } from '../_components/farm-ui';
import {
  fetchFarmCatalogue,
  fetchFarmToolsForRole,
  roleLabel,
  toolLabel,
  type FarmCatalogue,
} from '../_lib/farm-api';

export default function FarmTeamPage() {
  const locale: AppLocale = getPreferredLocale();
  const c = farmCopy(locale);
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
        setError(c.teamErrorUnavailable);
        return;
      }
      const roles = Object.keys(data.roles ?? {});
      const entries = await Promise.all(
        roles.map(async (role) => [role, await fetchFarmToolsForRole(role)] as const),
      );
      setRoleTools(Object.fromEntries(entries));
    } catch {
      setError(c.teamErrorLoad);
    } finally {
      setLoading(false);
    }
  }, [c]);

  useEffect(() => {
    void load();
  }, [load]);

  const tools = catalogue?.tools ?? [];
  const roles = Object.keys(catalogue?.roles ?? {});
  const mobileApp = catalogue?.mobile_app;

  return (
    <ModulePageShell
      title={c.teamPageTitle}
      subtitle={c.teamPageSubtitle}
      icon={UsersRound}
      actions={
        <Link href="/farm" className="text-sm font-bold text-emerald-700 hover:underline">
          {c.back}
        </Link>
      }
    >
      <div className="space-y-5">
        <ErrorBanner message={error} />

        {loading ? (
          <LoadingState label={c.teamLoading} />
        ) : (
          <>
            <Section title={c.toolsTitle} description={c.toolsDesc} testId="farm-team-tools">
              {tools.length === 0 ? (
                <p className="text-sm text-slate-500">{c.noTools}</p>
              ) : (
                <ul className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                  {tools.map((tool) => (
                    <li
                      key={tool.code}
                      className="flex items-center justify-between gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm"
                    >
                      <span className="flex items-center gap-2 font-semibold text-slate-800">
                        <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                        {toolLabel(locale, tool.code)}
                      </span>
                      <Badge tone="success">{c.active}</Badge>
                    </li>
                  ))}
                </ul>
              )}
            </Section>

            <Section title={c.rolesTitle} description={c.rolesDesc} testId="farm-team-roles">
              {roles.length === 0 ? (
                <p className="text-sm text-slate-500">{c.noRoles}</p>
              ) : (
                <div className="space-y-4">
                  {roles.map((role) => {
                    const roleToolCodes = roleTools[role] ?? [];
                    return (
                      <div key={role} className="rounded-xl border border-slate-200 p-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                          <span className="flex items-center gap-2 text-sm font-bold text-slate-900">
                            <Wrench className="h-4 w-4 text-emerald-600" />
                            {roleLabel(locale, role)}
                          </span>
                          <Badge tone="info">{c.toolCount(roleToolCodes.length)}</Badge>
                        </div>
                        {roleToolCodes.length === 0 ? (
                          <p className="mt-2 text-xs text-slate-500">{c.noRoleTools}</p>
                        ) : (
                          <div className="mt-2 flex flex-wrap gap-1.5">
                            {roleToolCodes.map((code) => (
                              <span
                                key={code}
                                className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700"
                              >
                                {toolLabel(locale, code)}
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

            <Section title={c.mobileTitle} description={c.mobileDesc} testId="farm-team-mobile">
              {mobileApp?.available ? (
                <p className="flex items-center gap-2 text-sm text-emerald-700">
                  <Smartphone className="h-4 w-4" />
                  {c.mobileAvailable}
                </p>
              ) : (
                <div className="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-4 text-sm text-slate-600">
                  <p className="flex items-center gap-2 font-semibold text-slate-700">
                    <Smartphone className="h-4 w-4 text-slate-400" />
                    {c.mobileNotPublished}
                  </p>
                  <p className="mt-1 text-xs text-slate-500">{c.mobileNote}</p>
                </div>
              )}
            </Section>

            <Section title={c.softwareTitle} description={c.softwareDesc} testId="farm-team-catalogue">
              <p className="text-sm text-slate-600">{c.softwareSummary(tools.length, roles.length)}</p>
            </Section>
          </>
        )}
      </div>
    </ModulePageShell>
  );
}
