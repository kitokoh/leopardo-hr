<?php

declare(strict_types=1);

namespace App\Core\Tenant\Domain\Enums;

/**
 * Issue #7553 — permissions internes de la plateforme.
 *
 * La console plateforme ne connaissait qu'un seul niveau d'accès (être
 * super admin ou ne pas l'être) : impossible de confier le support, la
 * facturation ou l'observabilité à un collaborateur interne sans lui donner
 * les pleins pouvoirs (provisioning, impersonation, kill switches).
 *
 * Ces permissions sont volontairement peu nombreuses et lisibles : elles
 * décrivent des familles d'écrans, pas des boutons. Elles sont portées par
 * `PlatformRole` (matrice ci-dessous) et vérifiées à l'exécution par
 * `EnsurePlatformPermissionMiddleware` (`platform.permission:<perm>`).
 *
 * @see PlatformRole::permissions()
 * @see \App\Http\Middleware\EnsurePlatformPermissionMiddleware
 */
enum PlatformPermission: string
{
    case CompaniesView = 'companies.view';
    case CompaniesManage = 'companies.manage';
    case CompaniesProvision = 'companies.provision';

    case BillingView = 'billing.view';
    case BillingManage = 'billing.manage';
    case PlansView = 'plans.view';
    case PlansManage = 'plans.manage';

    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case Impersonate = 'impersonate';

    /**
     * #9815 — bannir un compte (couper TOUS ses jetons, immédiatement).
     *
     * Volontairement DISTINCTE de `users.manage` : suspendre un utilisateur
     * (`status = suspended`) est un geste de gestion de compte, réversible par
     * le même écran ; bannir est un geste de SÉCURITÉ qui coupe l'accès d'un
     * compte compromis sans toucher à ses données. Les confondre obligerait à
     * donner le droit de couper un accès à quiconque doit seulement activer ou
     * suspendre un compte — exactement le défaut corrigé sur les offres
     * (#7973) et sur les Pages (#8729).
     *
     * Portée par : `super_admin` et `admin` (par la matrice `allExcept`),
     * `support` (il traite les signalements d'abus) et `ops` (exploitation).
     * Ni `finance` ni `marketing` : ils n'ont aucune raison de couper un accès.
     */
    case AccountsBan = 'accounts.ban';

    case KillSwitchManage = 'killswitch.manage';
    case ObservabilityView = 'observability.view';
    case MetricsView = 'metrics.view';

    case SupportManage = 'support.manage';
    case AnnouncementsManage = 'announcements.manage';
    case CrmView = 'crm.view';
    case ShowcaseManage = 'showcase.manage';
    case EdgeManage = 'edge.manage';

    /**
     * BC-38 PAIEMENTS (#8741) — permissions dédiées au socle de paiement :
     * lecture du journal des transactions et des instances, et mutation
     * (CRUD des instances, réconciliations, webhooks). Réservées à finance,
     * admin et super_admin (le support et marketing en sont exclus).
     */
    case PaymentsView = 'payments.view';
    case PaymentsManage = 'payments.manage';

    /**
     * BC-14 INTEGRATION (#9847) — onglet « Connecteurs » côté plateforme.
     *
     * `connectors.view` ouvre le catalogue et la liste des connexions de
     * l'éditeur (banques, PSP) ; `connectors.manage` autorise la création,
     * l'édition, la révocation et le test d'une connexion.
     *
     * La séparation suit la règle du dépôt : lire une configuration n'est pas
     * la modifier. Un compte `ops` diagnostique une banque en erreur sans
     * pouvoir changer l'IBAN qui reçoit l'argent des clients.
     */
    case ConnectorsView = 'connectors.view';
    case ConnectorsManage = 'connectors.manage';

    /**
     * #8673 (épic #8670) — pilotage de l'INFRASTRUCTURE de déploiement :
     * lecture de l'état des stacks (dev/prod) et bascule d'un tier vers une
     * autre stack. C'est un bouton qui peut couper la plateforme : il reste
     * réservé aux rôles `super_admin` et `ops` (qui portent déjà les kill
     * switches et l'observabilité), jamais à support/finance/marketing.
     */
    case InfraManage = 'infra.manage';

    /**
     * Marketing OS (audit `docs/specifications/MARKETING_OS_AUDIT.md`) —
     * pilotage marketing depuis le Super Admin : campagnes, idées/briefs de
     * production, médiathèque et publications par plateforme.
     *
     * La LECTURE est ouverte au rôle plateforme `marketing` : il administre
     * déjà la vitrine (`showcase.manage`) et le CRM (`crm.view`), et doit
     * pouvoir consulter la stratégie, les contenus et les résultats. L'ÉCRITURE
     * — et donc la confirmation d'une mise en ligne — reste à `admin` /
     * `super_admin` : c'est l'action qui engage publiquement la marque.
     */
    case MarketingOsView = 'marketing_os.view';
    case MarketingOsManage = 'marketing_os.manage';

    /**
     * #7973 — administration des webhooks sortants de la plateforme : un
     * endpoint pointant vers une URL arbitraire est un canal d'exfiltration
     * des événements plateforme → réservé à admin + ops.
     */
    case WebhooksManage = 'webhooks.manage';

    /**
     * #7973 — réglages plateforme sensibles : templates d'e-mails officiels
     * (phishing via mails légitimes), réglages IA (clés chiffrées), barèmes
     * fiscaux / cotisations sociales (intégrité de la paie nationale),
     * fériés nationaux, validation des taux, oauth-config marketing.
     * Réservé au rôle `admin` (+ super_admin).
     */
    case SettingsManage = 'settings.manage';

    /**
     * #7973 — audit des calculs de paie CROSS-TENANT (traces salariales) :
     * finance (litiges de facturation/paie) + ops (débogage calculs).
     * Le support en est volontairement exclu (données de rémunération).
     */
    case PayrollView = 'payroll.view';

    /**
     * Délégation des rôles internes — réservée au rôle `super_admin`
     * (le propriétaire du SaaS reste le seul à distribuer les rôles).
     */
    case TeamManage = 'team.manage';

    /**
     * GSI-1 (#8512) — module « Growth & Search Intelligence » : SEO, SEA,
     * AEO, GEO, contenu marketing et veille concurrentielle.
     *
     * Ces deux permissions sont volontairement SÉPARÉES de `marketing_os.*` :
     * la recherche organique et payante engage des budgets publicitaires réels
     * et publie des contenus publics, alors que le Marketing OS pilote la
     * vitrine et la médiathèque. Un accès distinct permet de confier la
     * recherche à un prestataire SEO sans lui ouvrir la vitrine, et
     * inversement.
     *
     * Portées par : `marketing` (les deux — c'est son métier), `admin` et
     * `super_admin` (les deux, par la matrice `allExcept`), `ops`/`finance`/
     * `support` : lecture seule pour finance (les dépenses SEA la concernent)
     * … voir `PlatformRole::permissions()` pour la matrice exacte.
     */
    case SearchIntelView = 'search_intel.view';
    case SearchIntelManage = 'search_intel.manage';

    /**
     * BC PAGES (#8729) — modération des Pages d'établissement depuis la
     * console plateforme : recherche cross-tenant, fiche, décisions de
     * vérification, suspension et levée.
     *
     * Deux permissions distinctes, et non une seule :
     *
     * - `pages.view` — lire une fiche, les métadonnées d'une pièce et son URL
     *   signée. C'est le travail d'instruction d'un litige : le support doit
     *   pouvoir le faire.
     * - `pages.manage` — suspendre une Page, lever une suspension, trancher une
     *   vérification. Ce sont des gestes qui changent la visibilité publique
     *   d'un tiers : réservés à admin/super_admin.
     *
     * Les confondre obligerait à donner le droit de suspendre à quiconque doit
     * seulement lire — exactement le défaut corrigé sur les offres (#7973).
     */
    case PagesView = 'pages.view';
    case PagesManage = 'pages.manage';

    /**
     * BC-10 RECRUITMENT (#9100) — portail public d'offres d'emploi.
     *
     * Deux permissions distinctes, et non une seule :
     *
     * - `recruitment.view` — lire les offres de tous les tenants et l'état des
     *   connecteurs d'agrégateurs. C'est un travail d'inventaire : marketing
     *   (qui pilote la vitrine publique) et finance (qui engage les budgets
     *   d'acquisition) doivent pouvoir le faire.
     * - `recruitment.manage` — publier une offre au nom d'un client, configurer
     *   ou révoquer un connecteur (donc manipuler des secrets d'API). Ce sont
     *   des gestes qui engagent publiquement la marque et exposent des
     *   identifiants : réservés à admin/super_admin.
     *
     * Les confondre obligerait à donner le droit de publier à quiconque doit
     * seulement lire — exactement le défaut corrigé sur les offres (#7973).
     */
    case RecruitmentView = 'recruitment.view';
    case RecruitmentManage = 'recruitment.manage';

    /** Verinox customer-account directory; management remains a separate grant. */
    case VerinoxAccountsView = 'verinox.accounts.view';
    case VerinoxAccountsManage = 'verinox.accounts.manage';
    case VerinoxSupportManage = 'verinox.support.manage';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $permission): string => $permission->value,
            self::cases(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::CompaniesView => 'Consulter les entreprises clientes',
            self::CompaniesManage => 'Paramétrer une entreprise cliente',
            self::CompaniesProvision => 'Provisionner une entreprise (essai, demandes)',
            self::BillingView => 'Consulter la facturation et les abonnements',
            self::BillingManage => 'Modifier la facturation et les abonnements',
            self::PlansView => 'Consulter les offres',
            self::PlansManage => 'Modifier les offres (prix, features, archivage)',
            self::UsersView => 'Consulter les utilisateurs des entreprises',
            self::UsersManage => 'Activer/suspendre un utilisateur d’entreprise',
            self::Impersonate => 'Ouvrir une session d’impersonation',
            self::AccountsBan => 'Bannir un compte (couper tous ses accès immédiatement)',
            self::KillSwitchManage => 'Activer un kill switch de module',
            self::ObservabilityView => 'Consulter l’observabilité (files, notifications)',
            self::MetricsView => 'Consulter les métriques et alertes plateforme',
            self::SupportManage => 'Traiter les tickets de support des pilotes',
            self::AnnouncementsManage => 'Publier des annonces plateforme',
            self::CrmView => 'Consulter le pipeline CRM',
            self::ShowcaseManage => 'Administrer la vitrine publique',
            self::PaymentsView => 'Consulter les paiements et le journal des transactions',
            self::PaymentsManage => 'Administrer les instances et réconciliations de paiement',
            self::ConnectorsView => 'Consulter les connecteurs (banques, paiement, services externes)',
            self::ConnectorsManage => 'Connecter, modifier et tester un connecteur',
            self::MarketingOsView => 'Consulter le Marketing OS (stratégie, contenus, médiathèque, publications)',
            self::MarketingOsManage => 'Administrer le Marketing OS (campagnes, briefs, médiathèque, publications)',
            self::EdgeManage => 'Administrer les nœuds edge',
            self::InfraManage => 'Piloter l’infrastructure de déploiement (stacks dev/prod, bascule)',
            self::WebhooksManage => 'Administrer les webhooks sortants plateforme',
            self::SettingsManage => 'Administrer les réglages plateforme (e-mails, IA, barèmes, fériés)',
            self::PayrollView => 'Consulter l’audit des calculs de paie (cross-tenant)',
            self::TeamManage => 'Gérer l’équipe plateforme et distribuer les rôles',
            self::SearchIntelView => 'Consulter le pilotage Growth & Search Intelligence (SEO, SEA, AEO, GEO)',
            self::SearchIntelManage => 'Administrer le pilotage Growth & Search Intelligence (campagnes, contenus, intégrations)',
            self::PagesView => 'Consulter les Pages d’établissement (fiche, pièces, domaines)',
            self::PagesManage => 'Modérer les Pages (suspension, vérification)',
            self::RecruitmentView => 'Consulter le portail public d’offres d’emploi (offres, connecteurs)',
            self::RecruitmentManage => 'Publier des offres et administrer les connecteurs d’agrégateurs',
            self::VerinoxAccountsView => 'Consulter les comptes clients Verinox',
            self::VerinoxAccountsManage => 'Gérer les comptes clients Verinox',
            self::VerinoxSupportManage => 'Traiter les demandes de support Verinox',
        };
    }
}
