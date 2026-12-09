<?php

declare(strict_types=1);

namespace App\Core\Tenant\Domain\Models;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Feature\Domain\ModuleMirror;
use App\Core\Feature\Infrastructure\Services\FeatureKillSwitchService;
use App\Core\Feature\Infrastructure\Services\ModuleRegistryGateway;
use App\Modules\Attendance\Domain\Models\AttendanceKiosk;
use App\Modules\Attendance\Domain\Models\BiometricEnrollmentRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string $sector
 * @property string $country
 * @property string $city
 * @property string|null $address
 * @property string $email
 * @property string|null $phone
 * @property int|null $plan_id
 * @property string $schema_name
 * @property string $tenancy_type Toujours 'shared' — le mode 'schema' est verrouillé à la création (ADR-0028)
 * @property string $status
 * @property Carbon|null $subscription_start
 * @property Carbon|null $subscription_end
 * @property string $language
 * @property string $timezone
 * @property string $currency
 * @property string|null $market_type Marché déclaré à l'onboarding (BOS-O-01) : international | domestic
 * @property string|null $trade_profile Profil dans ce marché (BOS-O-01) : importer | exporter | both | wholesaler | retailer
 * @property string|null $notes
 * @property int|null $referrer_partner_id
 * @property array<mixed> $features
 * @property array<mixed> $metadata
 * @property array<mixed>|null $onboarding_state État de reprise du parcours (BOS-O-06) : current_step + furthest_step
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class Company extends Model
{
    // Issue #7711 (exceptions BelongsToCompany) — PAS de trait : Company EST
    // la frontière tenant elle-même (registre public.companies, résolu
    // pré-tenant par TenantMiddleware et les surfaces plateforme).

    /** @use HasFactory<\Database\Factories\CompanyFactory> */
    use HasFactory;

    use HasUuids;

    public $incrementing = false;

    // Registre des sociétés = public.companies (tous les tenants, quel que
    // soit leur schema_name). Sans qualification explicite, la résolution
    // passait par le search_path (ex. shared_tenants) et tombait sur la
    // table shadow vide shared_tenants.companies → $employee->company null →
    // invitations/onboarding silencieusement sautés (constaté en prod).
    protected $table = 'public.companies';

    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'slug',
        'sector',
        'country',
        'city',
        'address',
        'email',
        'phone',
        'plan_id',
        'schema_name',
        'tenancy_type',
        'status',
        'subscription_start',
        'subscription_end',
        'language',
        'timezone',
        'currency',
        'market_type',
        'trade_profile',
        'notes',
        'features',
        'metadata',
        'onboarding_state',
    ];

    protected $casts = [
        'features' => 'array',
        'metadata' => 'array',
        // BOS-O-06 / #8627 — état de reprise : jsonb typé, distinct de
        // `metadata` pour ne pas mélanger un contrat structuré au fourre-tout.
        'onboarding_state' => 'array',
    ];

    protected $attributes = [
        'features' => '{}',
        'metadata' => '{}',
    ];

    /**
     * Liste des modules connus de la plateforme (APV L.08).
     * L ajout d un nouveau module passe par cette constante + une entree dans docs/REFERENTIEL_PRODUIT/ROADMAP.md (la ROADMAP racine aspirationnelle est archivee, issue #6698).
     */
    public const KNOWN_MODULES = [
        'rh',
        'finance',
        'cameras',
        'muhasebe',
        'leo_ai',
        // #5742 (CRM PRE) : module CRM client — opt-in plateforme, désactivé
        // par défaut (ADR-CRM-004). Activation = PATCH features plateforme ;
        // gate serveur `crm.enabled` sur les routes /api/v1/crm/*.
        'crm',
        'fuel_station',
        'edumanager',
        // #7785 (HC-001) : verticale HealthManager (hôpitaux & cliniques
        // privées). Enregistrée ici DÈS la création (leçon #7220/#7235 :
        // catalogue + feature-flags + KNOWN_MODULES = les 3 points
        // d'enregistrement obligatoires, sinon l'admin plateforme ne peut
        // jamais activer la verticale). Fail-closed (défaut false).
        'healthmanager',
        'restaurant',
        // SALON-001 (#10238) — verticale Salon (salle de coiffure : prestations,
        // équipe, horaires, agenda, fiches clients et espace client). Code du
        // SalonManifest, flag posé par SolutionActivator. Enregistrée ici DÈS la
        // création (leçon #7220/#7235 : sans cette entrée, l'admin plateforme
        // (`PATCH /platform/companies/{company}/features`) ne peut jamais
        // activer la verticale). Fail-closed conservé (défaut false) ; gate
        // serveur `module.salon` sur /api/v1/salon/*.
        'salon',
        // #7976 — le flag opérationnel de la verticale Restaurant est
        // `restaurantmanager` (posé par ActivateRestaurantManagerAction, gate
        // des routes `module.restaurantmanager`). Même leçon que #7220/#7235 :
        // absent de ce registre, l'admin plateforme ne pouvait jamais
        // l'activer → toute la verticale en 403. Fail-closed conservé
        // (défaut false, `rh` seul actif par défaut).
        'restaurantmanager',
        // NOTE (#10397) — `salon` NE doit PAS être répété ici : il est déjà
        // enregistré plus haut (position 11, juste après `restaurant`). Le
        // doublon ajouté par #10397 faisait dériver `KNOWN_MODULES` de la
        // projection du registre (`ModuleRegistry::knownModules()`), qui ne
        // peut pas produire deux fois la même clé : la parité testée par
        // `ModuleRegistryTest::test_known_modules_derivation_matches_legacy_const`
        // échouait, et la position de toutes les clés suivantes était décalée
        // de 1 (le contrat /auth/me dépend de l'ordre).
        // #7220 (audit 2026-09-10) : verticale Agence de voyage. `travelagency`
        // est le code du TravelAgencyManifest et le flag posé par
        // `ActivateTravelAgencyAction`, mais il était ABSENT de ce registre :
        // l'admin plateforme (PATCH /platform/companies/{company}/features)
        // reconstruit `features` à partir de KNOWN_MODULES et ne pouvait donc
        // jamais activer ni exposer la verticale Travel. Fail-closed conservé
        // (défaut false, `rh` seul actif par défaut).
        'travelagency',
        // PHARMA-001 (#7798) : verticale PharmaManager (officines de pharmacie).
        // Code du PharmacyManifest — flag posé par SolutionActivator ;
        // fail-closed conservé (défaut false, `rh` seul actif par défaut).
        'pharmacy',
        // #7235 (audit 2026-09-12) : la comptabilité est un module HORIZONTAL
        // (transverse à tous les secteurs) et le module serveur existe
        // (`app/Modules/Accounting`, routes `/api/v1/accounting/*`) — mais il
        // était absent de ce registre, donc jamais reconstruit par l'admin
        // plateforme (`PlatformCompanyFeatureController::update`) ni remonté
        // par `/auth/me`. Il est désormais de premier ordre, comme demandé.
        'accounting',
        // BC-27 SHOWCASE (#6862) — module HORIZONTAL « Site vitrine » : le flag
        // tenant est `company_showcase` (`ShowcaseFeatures::COMPANY_SHOWCASE`),
        // lu par le middleware `module.showcase`. Il doit figurer ici pour que
        // l'admin plateforme (`PlatformCompanyFeatureController::update`)
        // reconstruise et expose la clé, au même titre que `accounting`/#7235.
        'company_showcase',
        // FUNDRAISING — verticale « Cagnottes solidaires » (spec
        // docs/specifications/SOLUTION_FUNDRAISING.md) : enregistrée ici DÈS
        // la création (leçon #7220/#7235 : catalogue + feature-flags +
        // KNOWN_MODULES = les 3 points obligatoires, sinon l'admin
        // plateforme ne peut jamais activer la verticale). Fail-closed
        // (défaut false), gate `module.fundraising`.
        'fundraising',
        // #7432 — Formation : outil HORIZONTAL (toute entreprise forme, quel que
        // soit son secteur). Il était déjà dans `HORIZONTAL_TOOLS` et dans le
        // sous-menu RH de la barre client, mais ABSENT de ce registre : comme
        // pour `travelagency` (#7220) et `accounting` (#7235), l'interrupteur
        // « Centre de Formation » de la fiche entreprise était donc reconstruit
        // à partir de ce même registre… sans la clé — le switch admin
        // s'affichait et **jetait silencieusement** la valeur envoyée.
        // L'entrée manquante rend l'interrupteur réellement agissant.
        'training',
        // BC-24 TRAVEL / #7400 — module HORIZONTAL « Flotte & suivi des
        // véhicules » (outil transverse : toute PME de terrain a des
        // véhicules). Il doit figurer ici pour que l'admin plateforme
        // (`PlatformCompanyFeatureController::update`) reconstruise et expose
        // la clé, sans quoi le module ne serait ni activable ni mesurable.
        // Fail-closed conservé (défaut false) ; le gate serveur `module.fleet`
        // reste à trancher (voir #7400) — les routes Fleet sont aujourd'hui
        // sous `api.manager` et la surface client est ouverte par capacité
        // (`can_view_fleet`).
        'fleet',
        // BC-17 RETAIL (#7672) — module vendeur générique : produits &
        // catégories (fondations backend). Flag tenant `retail`
        // (`RetailFeatures::RETAIL`), lu par le middleware `module.retail`.
        // Fail-closed conservé (défaut false).
        'retail',
        // BC-29 COMMUNICATION / #7685 (R0) — module HORIZONTAL « Communication »
        // (boîte mail connectée + IA, spec MODULE_COMMUNICATION_EMAIL_IA.md,
        // exception freeze #7644). Transversal : activable pour n'importe quel
        // profil de tenant. Présent ici pour que l'admin plateforme
        // (`PATCH /platform/companies/{company}/features`) reconstruise et
        // expose la clé (même leçon que `travelagency` #7220 / `accounting`
        // #7235). Fail-closed conservé (défaut false) ; gate serveur
        // `module.communication` sur les routes /api/v1/communication/*.
        'communication',
        // BC-32 HOSPITALITY (HOSP-001, #7943) — verticale HospitalityManager
        // (hôtels, résidences, gestion locative multi-sites). Code du
        // HospitalityManagerManifest — enregistrée ici DÈS la création
        // (leçon #7220/#7235 : sans cette entrée, l'admin plateforme ne peut
        // jamais activer la verticale). Fail-closed conservé (défaut false).
        'hospitality',
        // BC-34 GEO (GEO-02/#8351) — core géospatial transverse (PostGIS,
        // distance / plus-proches / dans-un-rayon), consommé par la verticale
        // VTC et toute verticale ayant besoin de positionnement. Enregistré
        // ici DÈS la création (leçon #7220/#7235 : sans cette entrée, l'admin
        // plateforme ne peut jamais activer le module). Fail-closed conservé
        // (défaut false) ; gate serveur `module.geo` sur /api/v1/geo/*.
        'geo',
        // BC-35 VTC (VTC-01/#8357) — verticale VTC/taxi (code du VtcManifest,
        // flag posé par SolutionActivator ; module requis : geo). Enregistrée
        // ici DÈS la création (leçon #7220/#7235 : sans cette entrée, l'admin
        // plateforme ne peut jamais activer la verticale). Fail-closed
        // conservé (défaut false) ; gate serveur `module.vtc` sur
        // /api/v1/vtc/*.
        'vtc',
        // BC-37 FARM OS (mission Farm OS) — verticale agricole (code du
        // FarmOsManifest, flag pose par SolutionActivator). Enregistree ici DES
        // la creation (lecon #7220/#7235 : sans cette entree, l'admin plateforme
        // (`PATCH /platform/companies/{company}/features`) ne peut jamais
        // activer la verticale). Fail-closed conserve (defaut false) ; gate
        // serveur `module.farm_os` sur /api/v1/farm/*.
        'farm_os',
        // BC-36 TRADE (TRADE-001/#8476) — verticale International Trade OS
        // (code du TradeManifest, flag posé par SolutionActivator ; aucun
        // module requis). Enregistrée ici DÈS la création (leçon #7220/#7235 :
        // sans cette entrée, l'admin plateforme ne peut jamais activer la
        // verticale). Fail-closed conservé (défaut false) ; gate serveur
        // `module.trade` sur /api/v1/trade/*.
        'trade',
        // BC-42 PRODUCTION (#10051) — verticale fabrication sur commande
        // (code du ProductionManifest, flag pose par SolutionActivator).
        // Enregistree ici DES la creation (lecon #7220/#7235 : sans cette
        // entree, l'admin plateforme ne peut jamais activer la verticale).
        // Fail-closed conserve (defaut false) ; gate serveur
        // `module.production` sur /api/v1/production/*.
        'production',
        // EVENTS (#10284) — verticale « Événements » (organisation de mariages,
        // cérémonies, concerts) : enregistrée ici DÈS la création (leçon
        // #7220/#7235 : catalogue + feature-flags + KNOWN_MODULES = les 3 points
        // obligatoires, sinon l'admin plateforme ne peut jamais activer la
        // verticale). Fail-closed (défaut false), gate `module.events`.
        'events',
    ];

    /**
     * BOS-O-01 / #8625 — marché déclaré à l'onboarding.
     *
     * Deux dimensions séparées : le MARCHÉ (`market_type`) puis le PROFIL dans
     * ce marché (`trade_profile`). La vitrine connaissait déjà ces valeurs,
     * mais elles mouraient dans le `sessionStorage` du navigateur.
     *
     * Allowlist de RÉFÉRENCE : le front en a un miroir
     * (`front/web-surfaces/web-tenant-showcase/src/modules/vitrine/lib/trade-intent.ts`) et le test de
     * parité échoue si les deux divergent. Aucune valeur hors de ces listes ne
     * peut être persistée (validation API + CHECK en base).
     */
    public const MARKET_INTERNATIONAL = 'international';

    public const MARKET_DOMESTIC = 'domestic';

    /** @var list<string> */
    public const MARKET_TYPES = [self::MARKET_INTERNATIONAL, self::MARKET_DOMESTIC];

    /** @var list<string> */
    public const TRADE_PROFILES = ['importer', 'exporter', 'both', 'wholesaler', 'retailer'];

    /**
     * Profils autorisés PAR marché — une intention incohérente (importateur sur
     * un marché domestique) est refusée plutôt que stockée telle quelle.
     *
     * @var array<string, list<string>>
     */
    public const TRADE_PROFILES_BY_MARKET = [
        self::MARKET_INTERNATIONAL => ['importer', 'exporter', 'both'],
        self::MARKET_DOMESTIC => ['wholesaler', 'retailer'],
    ];

    /**
     * Le profil est-il cohérent avec le marché ? (fail-closed : toute valeur
     * inconnue ou tout couple incohérent renvoie `false`).
     */
    public static function isValidMarketIntent(?string $market, ?string $profile): bool
    {
        if ($market === null) {
            // Aucune intention déclarée (inscription hors parcours Trade) :
            // valide, mais alors AUCUN profil ne doit être présent.
            return $profile === null;
        }

        if (! in_array($market, self::MARKET_TYPES, true)) {
            return false;
        }

        if ($profile === null) {
            return true;
        }

        return in_array($profile, self::TRADE_PROFILES_BY_MARKET[$market], true);
    }

    /**
     * #7235 — Type d'activité déclaré à l'inscription.
     *
     * `company` : entreprise traditionnelle (équipe, pointage, RH…).
     * `solo`    : indépendant / solo — pas d'outils d'équipe (pointage,
     *             gestion des employés) dans l'interface.
     */
    public const TYPE_COMPANY = 'company';

    public const TYPE_SOLO = 'solo';

    /**
     * #10204 — Audience commerciale déclarée à l'inscription (B2C / B2B).
     *
     * `b2c` : l'entreprise vend à des particuliers (clients, patients, élèves…).
     * `b2b` : l'entreprise vend à des entreprises (sociétés, grossistes,
     *         revendeurs…).
     *
     * Allowlist de RÉFÉRENCE : le front en a un miroir
     * (`front/web-surfaces/web-tenant-showcase/src/modules/vitrine/domain/audience.ts`) et le test de
     * parité échoue si les deux divergent. Toute valeur hors de cette liste
     * est ramenée au défaut `b2c` (fail-closed, jamais de 422 bloquant).
     */
    public const AUDIENCE_B2C = 'b2c';

    public const AUDIENCE_B2B = 'b2b';

    /** @var list<string> */
    public const AUDIENCES = [self::AUDIENCE_B2C, self::AUDIENCE_B2B];

    /** Audience par défaut quand aucune n'est déclarée (comportement historique). */
    public const AUDIENCE_DEFAULT = self::AUDIENCE_B2C;

    /**
     * Normalise une audience déclarée : toute valeur inconnue (ou absente)
     * retombe sur `AUDIENCE_DEFAULT`. Fail-closed, jamais d'exception.
     */
    public static function normalizeAudience(?string $audience): string
    {
        if ($audience === null) {
            return self::AUDIENCE_DEFAULT;
        }

        $normalized = strtolower(trim($audience));

        return in_array($normalized, self::AUDIENCES, true)
            ? $normalized
            : self::AUDIENCE_DEFAULT;
    }

    /**
     * #7235 — Outils HORIZONTAUX (transverses, utiles quel que soit le
     * secteur) proposés à l'inscription et pilotables par le client. Les
     * clés sont celles du catalogue client (`front/web-surfaces/web-tenant-showcase/src/lib/client-features.ts`)
     * pour que la sélection soit directement résolvable côté interface.
     *
     * Les VERTICALES (restaurant, fuel_station, edumanager, travelagency…)
     * ne sont pas ici : elles passent par le catalogue de solutions
     * (`SolutionCatalogue`) et `solutions[]`.
     */
    public const HORIZONTAL_TOOLS = [
        'employees',
        'attendance',
        'absences',
        'contracts',
        'payroll',
        'training',
        'reports',
        'accounting',
        'crm',
        'marketing',
        // BC-27 SHOWCASE (#6862) — le site vitrine est un outil transverse à
        // tous les secteurs (commerce, service, industrie). La clé catalogue
        // est `showcase` (front `client-features.ts`) ; le feature flag tenant
        // correspondant est `company_showcase` (cf. `mirroredFeatures`).
        'showcase',
        // BC-19 DEVICE (#7476) — « chaque entrepreneur aura besoin d'avoir des
        // caméras » (retour propriétaire) : le module Caméras devient un outil
        // horizontal auto-activable par le client. La surface web
        // (`client-features.ts`, #7425) et le flag plateforme `cameras`
        // (`config/feature-flags.php`) existaient déjà : seule l'activation par
        // le client manquait (elle était réservée à la console plateforme).
        'cameras',
    ];

    /**
     * Correspondance outil horizontal (`metadata.modules`, catalogue client) =>
     * feature flag plateforme (`config/feature-flags.php`). Les clés ABSENTES
     * de cette table ne sont pas des flags plateforme : leur activation vit
     * uniquement dans `metadata.modules`, que le client web consomme
     * directement (`explicitToolValue` de `client-features.ts`).
     *
     * Source unique partagée par le provisioning (`ProvisionGuidedTrial`) et
     * l'auto-activation côté tenant (`CompanyModuleController`) — sans import
     * cross-BC : la correspondance est littérale (#7235, BC-27 #6862, #7322).
     *
     * @var array<string, string>
     */
    public const HORIZONTAL_TOOL_FEATURES = [
        'accounting' => 'accounting',
        'crm' => 'crm',
        'showcase' => 'company_showcase',
        // #7432 — la Formation est horizontale ET possède un flag plateforme
        // du même nom (`config/feature-flags.php`) : l'auto-activation par le
        // client (`POST /company/modules/training/activate`) doit donc écrire
        // les deux sources de vérité (`metadata.modules.training` ET
        // `companies.features.training`), comme `showcase`.
        'training' => 'training',
        // #7476 — le flag plateforme `cameras` existe : l'auto-activation côté
        // client doit donc écrire LES DEUX sources de vérité
        // (`metadata.modules.cameras` ET `companies.features.cameras`), comme
        // `showcase` et `training`. La console plateforme garde le kill switch.
        'cameras' => 'cameras',
    ];

    /**
     * #7322 — active un outil horizontal pour CE tenant : écrit la sélection
     * client (`metadata.modules[key] = true`) ET le flag plateforme miroir
     * lorsqu'il existe (`HORIZONTAL_TOOL_FEATURES`).
     *
     * ⚠️ N'appelle PAS `save()` : l'appelant persiste (le contrôleur tenant le
     * fait par une requête qualifiée `public.companies` pour éviter le piège
     * search_path). Retourne `true` si l'outil vient d'être activé, `false`
     * s'il l'était déjà (idempotence).
     *
     * @throws \InvalidArgumentException clé hors `HORIZONTAL_TOOLS` (fail-closed)
     */
    public function activateHorizontalTool(string $key): bool
    {
        // BOS-011 (#8198) — allowlist et miroir de flag lus via la passerelle
        // du registre (dual-read) au lieu des constantes locales.
        $gateway = app(ModuleRegistryGateway::class);

        if (! in_array($key, $gateway->horizontalTools(), true)) {
            throw new \InvalidArgumentException("Outil horizontal inconnu : {$key}");
        }

        $metadata = $this->metadata ?? [];
        $modules = is_array($metadata['modules'] ?? null) ? $metadata['modules'] : [];

        $alreadyActive = ($modules[$key] ?? null) === true;

        $modules[$key] = true;
        $metadata['modules'] = $modules;
        $this->metadata = $metadata;

        $mirrors = $gateway->horizontalMirrors();

        if (isset($mirrors[$key])) {
            $this->setFeature($mirrors[$key], true);
        }

        return ! $alreadyActive;
    }

    /**
     * BOS-012 (#8199) — **écrivain unifié** : aligne la vue dérivée
     * `metadata.modules` sur les flags plateforme (`features`).
     *
     * Contexte : `features` et `metadata.modules` étaient écrits par des chemins
     * distincts, d'où des désynchronisations historiques (#7235, #7432). Le
     * désaccord est **visible par le client** : `client-features.ts` lit
     * `metadata.modules` (`explicitToolValue`) **avant** `features`, donc un
     * kill switch posé par la console plateforme — qui n'écrivait que
     * `features` — n'atteignait jamais l'interface, restée sur la sélection
     * client périmée. C'est ce que cette méthode supprime : tout écrivain de
     * `features` aligne désormais la vue dérivée.
     *
     * ⚠️ **Elle n'écrit JAMAIS `features`.** C'est la garantie structurelle du
     * critère d'acceptation 2 de #8199 (« `hasFeature` avant/après identique ») :
     * `hasFeature()` ne lit que `features` (+ kill switch + défaut du registre),
     * donc une écriture qui ne touche pas `features` ne peut pas changer le
     * verdict serveur — la parité est structurelle, pas constatée.
     *
     * Les clés **non-miroir** (`employees`, `attendance`…) sont recopiées telles
     * quelles : elles ne vivent que dans `metadata.modules` et ne sont pas des
     * dérivations (cf. {@see ModuleMirror::derived()}).
     *
     * ⚠️ N'appelle PAS `save()` : contrat partagé avec
     * {@see activateHorizontalTool()} — l'appelant persiste, et il est le seul à
     * savoir par quelle requête qualifiée (`public.companies` vs piège
     * search_path).
     *
     * @return bool `true` si la vue dérivée a été modifiée (donc à persister)
     */
    public function syncHorizontalToolMirror(): bool
    {
        $gateway = app(ModuleRegistryGateway::class);

        // `?? []` — et non `is_array(...) ? ... : []` : le cast `array` rend
        // `null` sur une colonne `NULL` (jamais un scalaire), et le docblock du
        // modèle type déjà les deux propriétés en `array<mixed>`. La garde
        // `is_array` serait donc une branche morte que PHPStan Strict signale
        // (`function.alreadyNarrowedType`) — c'est le patron déjà employé par
        // `activateHorizontalTool()` et `hasFeature()` dans ce fichier.
        $metadata = $this->metadata ?? [];
        $modules = is_array($metadata['modules'] ?? null) ? $metadata['modules'] : [];
        $features = $this->features ?? [];

        $derived = ModuleMirror::derived(
            $modules,
            $features,
            $gateway->horizontalMirrors(),
            fn (string $key): bool => $gateway->defaultFor($key, $this),
        );

        if (ModuleMirror::isConverged($modules, $derived)) {
            return false;
        }

        $metadata['modules'] = $derived;
        $this->metadata = $metadata;

        return true;
    }

    /**
     * #7235 — Outils HORIZONTAUX d'ÉQUIPE. Un profil `solo` (indépendant)
     * n'en a aucun usage : ils sont explicitement désactivés à l'inscription
     * pour ne pas encombrer son interface (demande produit : « le solo n'a pas
     * besoin des outils de pointage ou de gestion d'employés »).
     */
    public const TEAM_TOOLS = [
        'employees',
        'attendance',
        'absences',
        'contracts',
        'payroll',
        'training',
    ];

    /**
     * #7423 — PLANCHER D'ACCÈS garanti : le socle RH qu'un indépendant
     * (`solo`) garde **quel que soit son profil et sa sélection**.
     *
     * Demande du propriétaire (2026-09-14) : « j'aimerais qu'il ait quand même
     * accès au minimum […] au moins accès au module RH ». Un solo n'a pas
     * d'équipe à piloter, mais il travaille : il se pointe, pose ses congés et
     * reçoit ses bulletins. `TEAM_TOOLS` (pilotage d'ÉQUIPE) reste donc
     * désactivé pour lui — mais le sous-ensemble ci-dessous est forcé à `true`,
     * y compris si la sélection d'inscription ne le coche pas (le plancher est
     * un MINIMUM, pas un défaut).
     *
     * Source de vérité : cette constante est appliquée côté serveur
     * (`HorizontalToolSelection::resolve`, `CompanyModuleController::activate`)
     * — un client ne se garde pas lui-même ; `front/web-surfaces/web-tenant-showcase/src/lib/client-features.ts`
     * ne fait que la refléter pour l'affichage.
     */
    public const SOLO_FLOOR_TOOLS = [
        'attendance',
        'absences',
        'payroll',
    ];

    /**
     * #7423 — un outil d'équipe est-il au plancher garanti du profil `solo` ?
     */
    public static function isSoloFloorTool(string $key): bool
    {
        return in_array(strtolower(trim($key)), self::SOLO_FLOOR_TOOLS, true);
    }

    /**
     * #7235 — Profil d'activité du tenant (`company` par défaut, fail-safe :
     * une valeur inconnue retombe sur le profil complet, jamais sur le profil
     * réduit).
     */
    public function companyType(): string
    {
        $type = $this->metadata['company_type'] ?? null;

        return $type === self::TYPE_SOLO ? self::TYPE_SOLO : self::TYPE_COMPANY;
    }

    public function isSolo(): bool
    {
        return $this->companyType() === self::TYPE_SOLO;
    }

    /**
     * #7235 — Sélection explicite des outils horizontaux faite à l'inscription
     * (`metadata.modules`). `null` = aucune sélection déclarée (tenants
     * historiques / inscription rapide) → l'interface garde son comportement
     * antérieur, aucun client existant n'est verrouillé par surprise.
     *
     * @return array<string, bool>|null
     */
    public function moduleSelection(): ?array
    {
        $modules = $this->metadata['modules'] ?? null;

        if (! is_array($modules)) {
            return null;
        }

        $selection = [];

        foreach ($modules as $key => $enabled) {
            if (is_string($key) && is_bool($enabled)) {
                $selection[$key] = $enabled;
            }
        }

        return $selection === [] ? null : $selection;
    }

    /**
     * Indique si un module (ou une sous-feature) est actif pour cette company.
     * Le module RH est actif par defaut (base de l app).
     *
     * MAT-010 (#5868) : kill switch global consulté en premier — un
     * interrupteur actif coupe la feature pour TOUTE la plateforme
     * (fail-closed), sans suppression de données. Point d'intégration unique :
     * tous les gates (middleware module, FeatureFlag, resources) héritent du
     * kill switch via cette méthode.
     */
    public function hasFeature(string $key): bool
    {
        if (app(FeatureKillSwitchService::class)->isKilled($key)) {
            return false;
        }

        $features = $this->features ?? [];

        // #7400 — le défaut d'un module est déclaré UNE SEULE FOIS, dans le
        // registre (`config/feature-flags.php`), qui est la source de vérité
        // revendiquée par son propre docblock. L'ancien `if ($key === 'rh')`
        // recodait ce défaut en dur : tout flag déclaré `default => true` dans
        // le registre était donc silencieusement remis à `false` dès que la
        // company portait une carte `features`, et le registre mentait.
        //
        // Sans effet observable aujourd'hui : `rh` est le seul flag en
        // `default => true`, et le cas particulier lui rendait déjà `true`.
        // C'est le piège posé au prochain flag activé par défaut qui est retiré.
        //
        // BOS-011 (#8198) — le défaut n'est plus lu en direct dans la config :
        // il passe par la passerelle du registre (mode `legacy` | `dual` |
        // `registry`), ce qui branche `hasFeature` sur la source unique et
        // journalise toute divergence en mode dual-read. En mode `legacy`
        // (défaut livré), la valeur servie est strictement identique.
        $default = app(ModuleRegistryGateway::class)->defaultFor($key, $this);

        return (bool) ($features[$key] ?? $default);
    }

    /**
     * Toggle explicite d une feature (reserve super-admin / commande console).
     */
    public function setFeature(string $key, bool $enabled): void
    {
        $features = $this->features ?? [];
        $features[$key] = $enabled;
        $this->features = $features;
    }

    /**
     * Retourne une chaine search_path securisee pour PostgreSQL.
     *
     * Tout tenant cree depuis le verrouillage partage `shared_tenants` ; un
     * `schema_name` dedie ne peut plus appartenir qu'a d'eventuels tenants
     * historiques (ADR-0028, BOS-005/#8203).
     *
     * **Fail-closed (#8055).** L'ancienne version *supprimait* les caracteres
     * non conformes puis retombait silencieusement sur `shared_tenants` : un
     * `schema_name` corrompu (`tenant-42`, `tenant 42`, `tenant;DROP`) faisait
     * pointer la session sur le schema PARTAGE sans que rien ne le signale —
     * un fail-open qui pouvait faire lire/ecrire les donnees d'un autre tenant
     * dans le mauvais schema. Desormais :
     *   - `schema_name` vide  -> `shared_tenants` (cas nominal, inchange) ;
     *   - `schema_name` non vide mais non conforme -> exception, jamais de
     *     repli silencieux ;
     *   - `tenancy_type = 'schema'` sans `schema_name` -> exception (etat
     *     incoherent : le mode est mort, mais un vestige ne doit pas passer).
     *
     * @throws \RuntimeException si le schema declare est inexploitable.
     */
    public function getSafeSearchPath(): string
    {
        $declared = (string) ($this->schema_name ?? '');

        if ($declared === '') {
            if ((string) $this->tenancy_type === 'schema') {
                throw new \RuntimeException(sprintf(
                    'Tenant #%s declare tenancy_type=schema sans schema_name : etat incoherent, '
                    .'refus de basculer le search_path (ADR-0028, #8055).',
                    (string) ($this->getKey() ?? '?'),
                ));
            }

            return '"shared_tenants",public';
        }

        // Whitelist stricte : identifiant PostgreSQL non quote, minuscules,
        // chiffres et underscore, commencant par une lettre ou un underscore.
        // #10137 — validation centralisée dans App\Support\SchemaName.
        if (! \App\Support\SchemaName::isValid($declared)) {
            throw new \RuntimeException(sprintf(
                'schema_name invalide pour le tenant #%s : %s. Refus de basculer le search_path '
                .'plutot que de retomber silencieusement sur le schema partage (ADR-0028, #8055).',
                (string) ($this->getKey() ?? '?'),
                $declared,
            ));
        }

        return '"'.$declared.'",public';
    }

    protected static function booted(): void
    {
        // Garde historique du mode « schema-per-tenant » mort (ADR-0028,
        // BOS-005/#8203) : toute création en schéma dédié est refusée.
        // Conservée tant que la colonne companies.tenancy_type existe — son
        // retrait suivra la migration additive de nettoyage, après audit prod.
        static::creating(function (self $company): void {
            if ($company->tenancy_type === 'schema') {
                abort(422, __('errors.COMPANY_SCHEMA_MODE_LOCKED'));
            }
        });

        static::saved(function (self $company): void {
            if (! $company->wasChanged('status')) {
                return;
            }

            if (! in_array($company->status, ['suspended', 'expired'], true)) {
                return;
            }

            // Les employes vivent dans le schema partagé 'shared_tenants' (ADR-0028),
            // alors que l update d une company via le super-admin web s execute
            // avec search_path=public. On etend le search_path temporairement
            // pour que la revocation des tokens (Sanctum) voie les relations.
            if (DB::getDriverName() === 'pgsql') {
                $previous = DB::selectOne('SHOW search_path')->search_path ?? 'public';
                DB::statement('SET search_path TO '.$company->getSafeSearchPath());
                try {
                    Employee::withoutGlobalScopes()
                        ->where('company_id', $company->id)
                        ->get()
                        ->each(fn (Employee $employee) => $employee->tokens()->delete());
                } finally {
                    DB::statement("SET search_path TO {$previous}");
                }
            } else {
                Employee::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->get()
                    ->each(fn (Employee $employee) => $employee->tokens()->delete());
            }
        });
    }

    /** @return HasMany<Employee, $this> */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'company_id');
    }

    /** @return HasMany<BiometricEnrollmentRequest, $this> */
    public function biometricRequests(): HasMany
    {
        return $this->hasMany(BiometricEnrollmentRequest::class, 'company_id');
    }

    /** @return HasMany<AttendanceKiosk, $this> */
    public function attendanceKiosks(): HasMany
    {
        return $this->hasMany(AttendanceKiosk::class, 'company_id');
    }
}
