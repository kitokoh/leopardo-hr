import { getSurfaceTenantOrigins } from '@/lib/dashboard-app-url';
import { getTenantInvitationCopy } from '../../copy/surfaces-copy';
import { tenantLoginHref } from '../domain/tenant-invitation';
import type { SurfaceIdentity } from '../domain/surface-identity';

/**
 * Lien « Vous gérez cet établissement ? Se connecter » d'une fiche publique.
 *
 * La fiche d'un établissement est la page où le professionnel tombe quand il
 * cherche son propre espace sur le site public. Le lien ouvre directement la
 * page de connexion unique du back-office (`/auth/login`) avec la verticale
 * pré-sélectionnée — pas de chemin long, pas de page de connexion par profil.
 *
 * Fail-closed : une verticale sans invitation professionnelle (Emploi) ne
 * produit aucun lien, comme le bandeau `SurfaceTenantInvitation`.
 */
export function SurfaceManagerLoginHint({
  identity,
  locale,
}: {
  identity: SurfaceIdentity;
  locale?: string | null;
}) {
  const copy = getTenantInvitationCopy(locale);
  const href = tenantLoginHref(identity.vertical, locale, getSurfaceTenantOrigins(identity.vertical).dashboardOrigin);

  if (href === null) {
    return null;
  }

  const { palette } = identity;

  return (
    <p
      data-surface-tenant-login={identity.vertical}
      style={{
        margin: '1rem 0 0',
        paddingTop: '0.75rem',
        borderTop: `1px solid ${palette.muted}25`,
        fontSize: '0.85rem',
        color: palette.muted,
      }}
    >
      {copy.loginPrompt}{' '}
      <a
        href={href}
        style={{
          color: palette.primary,
          fontWeight: 700,
          textDecoration: 'underline',
          textUnderlineOffset: '2px',
        }}
      >
        {copy.loginCta}
      </a>
    </p>
  );
}
