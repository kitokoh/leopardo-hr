<?php

declare(strict_types=1);

namespace App\Core\Tenant\Domain\Enums;

/**
 * Issue #7553 — rôles internes de la plateforme.
 *
 * `super_admins.platform_role` (colonne publique, défaut `super_admin`)
 * porte ce rôle. Le défaut garantit la rétrocompatibilité : tous les comptes
 * créés avant cette évolution conservent les pleins pouvoirs.
 *
 * Matrice (issue #7553) :
 *
 * | rôle        | objet                                                          |
 * |-------------|----------------------------------------------------------------|
 * | super_admin | propriétaire du SaaS — tous les droits, y compris la délégation |
 * | admin       | administration complète, SAUF la distribution des rôles         |
 * | support     | tickets, comptes des entreprises, impersonation encadrée        |
 * | finance     | abonnements, facturation, offres, métriques                     |
 * | ops         | observabilité, kill switches, nœuds edge, métriques             |
 * | marketing   | CRM, annonces, vitrine, Marketing OS (lecture)                  |
 */
enum PlatformRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Support = 'support';
    case Finance = 'finance';
    case Ops = 'ops';
    case Marketing = 'marketing';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::cases(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrateur',
            self::Admin => 'Administrateur plateforme',
            self::Support => 'Support',
            self::Finance => 'Finance',
            self::Ops => 'Opérations',
            self::Marketing => 'Marketing',
        };
    }

    /**
     * @return list<PlatformPermission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => PlatformPermission::cases(),
            self::Admin => self::allExcept([PlatformPermission::TeamManage]),
            self::Support => [
                PlatformPermission::CompaniesView,
                PlatformPermission::UsersView,
                PlatformPermission::UsersManage,
                PlatformPermission::SupportManage,
                PlatformPermission::VerinoxSupportManage,
                PlatformPermission::Impersonate,
                // #9815 — le support traite les signalements d'abus : il peut
                // couper l'accès d'un compte compromis. C'est un geste de
                // sécurité, distinct de la suspension de compte.
                PlatformPermission::AccountsBan,
                PlatformPermission::ObservabilityView,
                PlatformPermission::MetricsView,
                // BC PAGES (#8729) — le support instruit les litiges de
                // propriété : il LIT la fiche et les pièces, il ne suspend pas.
                PlatformPermission::PagesView,
                // BC-10 (#9100) — le support lit les offres pour répondre aux
                // questions des clients ; il ne publie pas en leur nom.
                PlatformPermission::RecruitmentView,
                // BC-14 (#9847) — le support diagnostique une connexion en
                // erreur (banque, PSP, site) pour répondre à un client ; il ne
                // modifie pas les coordonnées qui reçoivent l'argent.
                PlatformPermission::ConnectorsView,
            ],
            self::Finance => [
                PlatformPermission::CompaniesView,
                PlatformPermission::BillingView,
                PlatformPermission::BillingManage,
                PlatformPermission::PlansView,
                // #7973 — la matrice « offres » de #7553 donne la gestion des
                // offres à finance ; l'audit paie cross-tenant (traces
                // salariales) sert aux litiges de facturation/paie.
                PlatformPermission::PlansManage,
                PlatformPermission::PayrollView,
                PlatformPermission::MetricsView,
                // BC-38 PAIEMENTS (#8741) — registre des instances de paiement,
                // journal des transactions et réconciliations.
                PlatformPermission::PaymentsView,
                PlatformPermission::PaymentsManage,
                // GSI (#8512) — LECTURE seule : les dépenses SEA sont des
                // dépenses réelles qui concernent finance ; la création de
                // campagnes reste à marketing/admin.
                PlatformPermission::SearchIntelView,
                // BC-10 (#9100) — LECTURE seule : finance engage les budgets
                // d'acquisition, donc suit les offres ; publier au nom d'un
                // client reste à admin.
                PlatformPermission::RecruitmentView,
                // BC-14 (#9847) — les comptes bancaires de la plateforme SONT
                // le métier de finance : il connecte, corrige et teste une
                // banque ou un PSP sans passer par un administrateur.
                PlatformPermission::ConnectorsView,
                PlatformPermission::ConnectorsManage,
            ],
            self::Ops => [
                PlatformPermission::CompaniesView,
                PlatformPermission::ObservabilityView,
                PlatformPermission::MetricsView,
                PlatformPermission::KillSwitchManage,
                PlatformPermission::EdgeManage,
                // #9815 — l'exploitation coupe un accès compromis (incident,
                // fuite de jeton) sans attendre un administrateur.
                PlatformPermission::AccountsBan,
                // #7973 — webhooks sortants (admin + ops) et audit paie
                // cross-tenant (débogage des calculs).
                PlatformPermission::WebhooksManage,
                PlatformPermission::PayrollView,
                // #8673 — la bascule de stack est une opération d'exploitation :
                // ops la porte avec les kill switches et l'observabilité.
                PlatformPermission::InfraManage,
                // GSI (#8512) — LECTURE seule : ops diagnostique un scanner SEO
                // bloqué ou une intégration en erreur, sans toucher aux
                // campagnes ni aux contenus.
                PlatformPermission::SearchIntelView,
                // BC PAGES (#8729) — ops diagnostique une Page cassée ou un
                // domaine en échec : lecture seule, comme pour GSI.
                PlatformPermission::PagesView,
                // BC-10 (#9100) — ops diagnostique un connecteur d'agrégateur
                // en erreur : lecture seule, comme pour GSI et Pages.
                PlatformPermission::RecruitmentView,
                // BC-14 (#9847) — ops diagnostique une banque ou un PSP
                // injoignable : lecture seule, l'écriture reste à finance/admin.
                PlatformPermission::ConnectorsView,
            ],
            self::Marketing => [
                PlatformPermission::CompaniesView,
                PlatformPermission::CrmView,
                PlatformPermission::AnnouncementsManage,
                PlatformPermission::ShowcaseManage,
                // Marketing OS : le rôle marketing plateforme LIT le pilotage
                // (stratégie, contenus, médiathèque, publications) ; l'écriture
                // reste à admin/super_admin.
                PlatformPermission::MarketingOsView,
                // GSI (#8512) — le pilotage SEO/SEA/AEO/GEO est le métier du
                // rôle marketing : il le porte en lecture ET en écriture
                // (campagnes SEA, contenus, veille). C'est la seule exception
                // à la règle « marketing lit, admin écrit » : ici l'écriture
                // n'engage pas la marque publiquement de la même façon qu'une
                // mise en ligne de vitrine, et un prestataire SEO doit pouvoir
                // travailler sans compte admin.
                PlatformPermission::SearchIntelView,
                PlatformPermission::SearchIntelManage,
                // BC-10 (#9100) — le rôle marketing pilote la vitrine publique
                // et les campagnes de recrutement : il LIT les offres et les
                // connecteurs. Publier au nom d'un client engage la marque
                // publiquement — cela reste à admin/super_admin, comme pour
                // Marketing OS.
                PlatformPermission::RecruitmentView,
                // BC-14 (#9847) — marketing suit les connecteurs de diffusion
                // (Meta, TikTok, Merchant Center) en lecture seule.
                PlatformPermission::ConnectorsView,
            ],
        };
    }

    /**
     * @return list<string>
     */
    public function permissionValues(): array
    {
        $values = [];

        // Boucle explicite (et non `array_map`) : le résultat doit rester une
        // LISTE JSON, jamais un objet à clés trouées, même si une évolution de
        // `permissions()` filtre un élément du milieu de l'énumération.
        foreach ($this->permissions() as $permission) {
            $values[] = $permission->value;
        }

        return $values;
    }

    /**
     * @param  list<PlatformPermission>  $excluded
     * @return list<PlatformPermission>
     */
    private static function allExcept(array $excluded): array
    {
        $kept = [];

        foreach (PlatformPermission::cases() as $permission) {
            if (in_array($permission, $excluded, true)) {
                continue;
            }

            $kept[] = $permission;
        }

        return $kept;
    }

    public function hasPermission(PlatformPermission|string $permission): bool
    {
        $value = $permission instanceof PlatformPermission ? $permission->value : $permission;

        return in_array($value, $this->permissionValues(), true);
    }

    public function isSuperAdmin(): bool
    {
        return $this === self::SuperAdmin;
    }

    /**
     * Seul le rôle `super_admin` distribue les rôles internes : un
     * administrateur plateforme gère la plateforme, pas l'équipe.
     */
    public function canManageTeam(): bool
    {
        return $this->hasPermission(PlatformPermission::TeamManage);
    }

    /**
     * Matrice rôle → permissions, sérialisable (documentation, recette).
     *
     * @return array<string, list<string>>
     */
    public static function matrix(): array
    {
        $matrix = [];
        foreach (self::cases() as $role) {
            $matrix[$role->value] = $role->permissionValues();
        }

        return $matrix;
    }
}
