<?php

declare(strict_types=1);

/**
 * MAT-010 (#5868) — Registre versionné des feature flags et kill switches (BC-01 PLATFORM).
 *
 * Source de vérité des flags connus : clé → portée (module/solution), défaut,
 * version d'introduction et possibilité de kill switch. Politique par défaut
 * FAIL-CLOSED : un flag inconnu est désactivé, un kill switch coupe un flag
 * pour TOUS les tenants (sans suppression de données — l'activation reste
 * stockée, seule la résolution est figée à false).
 *
 * Surcharge d'exploitation : chaque kill switch est overridable par env
 * `FEATURE_FLAG_KILL_<CLE_MAJUSCULE>=1|0` (ex. FEATURE_FLAG_KILL_LEO_AI=1).
 *
 * BOS-011 (#8198, ADR-0026) : cette liste est la source LEGACY du dual-read.
 * La source déclarative unique est `App\Core\Feature\Domain\ModuleRegistry`
 * (parité gardée en CI — tests/Unit/Core/Feature) ; la bascule se fait par
 * `MODULE_REGISTRY_MODE` (config/module-registry.php), jamais en big-bang.
 */
return [
    'version' => '1.0.0',

    // fail_closed : flag inconnu ou kill-switché ⇒ désactivé.
    'default_policy' => 'fail_closed',

    // Kill switches globaux (déployés par config/env). true = coupé partout.
    'kill_switches' => [
        // 'leo_ai' => true,
    ],

    'flags' => [
        // A6 (#6853) — envoi des prompts vers un driver LLM cloud (groq/openai/
        // claude) : activé par tenant uniquement. Défaut OFF (fail-closed).
        'ai_cloud_allowed' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.24.0',
            'killable' => true,
            'description' => 'Assistant IA (BC-23) : autorise l\'envoi vers les fournisseurs LLM cloud (RGPD — minimisation + audit requis).',
        ],
        'rh' => [
            'scope' => 'module',
            'default' => true,
            'since' => '4.0.0',
            'killable' => false,
            'description' => 'Module RH — socle de l\'application (non killable).',
        ],
        'finance' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.10.0',
            'killable' => true,
            'description' => 'Module Finance (paie, comptabilité, dépenses).',
        ],
        'cameras' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.16.0',
            'killable' => true,
            'description' => 'Caméras & vidéosurveillance (BC-19 DEVICE).',
        ],
        'muhasebe' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.16.0',
            'killable' => true,
            'description' => 'Module comptabilité Turquie (muhasebe).',
        ],
        'leo_ai' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.16.0',
            'killable' => true,
            'description' => 'Assistant IA Leopardo (BC-23 AI).',
        ],
        // #7432 — Formation (outil HORIZONTAL, BC-04 HR) : le flag tenant est
        // piloté par l'admin plateforme (`PATCH /platform/companies/{id}/features`)
        // et par la dotation du tenant. Il est déclaré ici pour être exposé par
        // `FeatureFlag::for()` (donc par `/auth/me`) — sans quoi la clé
        // `training` restait invisible du client, même activée.
        'training' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.25.0',
            'killable' => true,
            'description' => 'Module Formation — outil horizontal (BC-04 HR) : catalogue, sessions, inscriptions.',
        ],
        'fuel_station' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.24.0',
            'killable' => true,
            'description' => 'Solution FuelStation — pilote terrain (BC-15 FUEL).',
        ],
        // #7235 — Comptabilité : module HORIZONTAL de premier ordre (toute
        // entreprise, y compris un indépendant, peut en avoir besoin). Le
        // module existait (app/Modules/Accounting) mais était absent du
        // registre ET de `Company::KNOWN_MODULES` : il n'était donc jamais
        // exposé par /auth/me et le front l'affichait verrouillé alors que
        // l'API répondait (audit #7235).
        'accounting' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.25.0',
            'killable' => true,
            'description' => 'Comptabilité (journaux, grand livre, balance, FEC, lettrage).',
        ],
        // #7235 — Ces trois solutions étaient activables (elles sont dans
        // `Company::KNOWN_MODULES` et dans le catalogue de solutions) mais
        // absentes du registre : `FeatureFlag::for()` les ignorait donc, et
        // /auth/me ne les remontait jamais → la verticale choisie par le
        // client restait invisible côté web. Même correctif de cohérence pour
        // `crm` (module opt-in #5742), également absent du registre.
        'crm' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.25.0',
            'killable' => true,
            'description' => 'CRM client (comptes, contacts, opportunités, pipeline) — espace tenant.',
        ],
        'restaurant' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.25.0',
            'killable' => true,
            'description' => 'Solution Restaurant (POS, cuisine, réservations, stock).',
        ],
        // #7976 — même leçon que #7220/#7235 (voir ci-dessus) : le flag
        // opérationnel de la verticale Restaurant est `restaurantmanager`
        // (posé par `ActivateRestaurantManagerAction`, gate des 210 routes
        // du middleware `module.restaurantmanager`), mais il était absent de
        // ce registre → toute la verticale répondait 403 après une activation
        // standard. Fail-closed conservé (défaut false).
        'restaurantmanager' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.34.0',
            'killable' => true,
            'description' => 'Verticale RestaurantManager (POS & caisse, commandes, réservations, stock/COGS, livraison, fidélité).',
        ],
        'edumanager' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.25.0',
            'killable' => true,
            'description' => 'Solution EduManager (établissements scolaires, classes, notes).',
        ],
        'healthmanager' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.34.0',
            'killable' => true,
            'description' => 'Solution HealthManager (hôpitaux et cliniques privées : patients, rendez-vous, hospitalisations, facturation des soins).',
        ],
        // SALON-001 (#10238) — verticale salon de coiffure. Fail-closed :
        // désactivée par défaut, activable par tenant (`company.features`)
        // ou par kill switch global.
        'salon' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.35.0',
            'killable' => true,
            'description' => 'Solution Salon (salle de coiffure : prestations, équipe, horaires, agenda, fiches clients et espace client).',
        ],
        'travelagency' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.25.0',
            'killable' => true,
            'description' => 'Solution Agence de voyage (ventes, réservations, check-in).',
        ],
        'pharmacy' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.26.0',
            'killable' => true,
            'description' => 'Solution PharmaManager (référentiel produits, stock par lots, achats, ventes comptoir, ordonnancier).',
        ],
        // BC-27 SHOWCASE — module HORIZONTAL « Site vitrine » (site public de
        // l'entreprise créé en 1 clic par le responsable du tenant). Le module
        // serveur existait (`app/Modules/Showcase`, routes `/api/v1/showcase/*`,
        // gate `module.showcase`) et le drapeau tenant était bien lu par
        // `Company::hasFeature('company_showcase')` — mais il était ABSENT de ce
        // registre et de `Company::KNOWN_MODULES` : `FeatureFlag::for()`
        // l'ignorait donc et /auth/me ne remontait jamais la clé (même classe de
        // défaut que #7235 pour accounting/crm/travel). Déclaré ici, le module
        // devient activable par l'admin plateforme et visible côté client.
        // FUNDRAISING — verticale « Cagnottes solidaires » (lien public de
        // collecte, contributions carte + mobile money, reversements au
        // bénéficiaire, spec docs/specifications/SOLUTION_FUNDRAISING.md).
        // Déclarée ici ET dans `Company::KNOWN_MODULES` dès la création
        // (leçon #7220/#7235/company_showcase : catalogue + feature-flags +
        // KNOWN_MODULES = les 3 points d'enregistrement obligatoires).
        // Fail-closed : défaut false, gate serveur `module.fundraising` sur
        // /api/v1/fundraising/* + garde 404 sur la surface publique.
        'fundraising' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.35.0',
            'killable' => true,
            'description' => 'Verticale Cagnottes solidaires : liens publics de collecte, contributions carte et mobile money, reversements au bénéficiaire.',
        ],
        'company_showcase' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.32.0',
            'killable' => true,
            'description' => 'Site vitrine public de l\'entreprise (création 1-clic, sections, thème, publication).',
        ],
        // BC-17 RETAIL (#7672) — module vendeur générique : gestion des
        // produits & catégories (fondations backend). Défaut OFF (fail-closed),
        // activation par tenant via l'admin plateforme.
        'retail' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.33.0',
            'killable' => true,
            'description' => 'Module Retail — vendeur générique (BC-17) : produits, catégories, publication.',
        ],
        // BC-29 COMMUNICATION (R0, #7685) — module transversal « Communication »
        // (boîte mail connectée Gmail + IA, spec
        // docs/specifications/MODULE_COMMUNICATION_EMAIL_IA.md). Déclaré ici ET
        // dans `Company::KNOWN_MODULES` (leçon company_showcase ci-dessus :
        // sans l'entrée de ce registre, `FeatureFlag::for()` ignore la clé et
        // /auth/me ne la remonte jamais) pour que l'admin plateforme puisse
        // l'activer (PATCH /platform/companies/{company}/features).
        // Fail-closed : désactivé par défaut, gate serveur `module.communication`
        // sur les routes /api/v1/communication/*.
        'communication' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.33.0',
            'killable' => true,
            'description' => 'Communication (boîte mail connectée + IA) : intégrations Gmail, classification, relances et réponses assistées.',
        ],
        // BC-32 HOSPITALITY (HOSP-001, #7943) — verticale HospitalityManager
        // (chaînes d'hôtels, résidences, gestion locative multi-sites,
        // [FREEZE-EXCEPTION] fondateur 2026-09-20, EPIC #7951, spec
        // docs/specifications/SOLUTION_HOSPITALITY.md). Déclaré ici ET dans
        // `Company::KNOWN_MODULES` dès la création (leçon #7220/#7235 :
        // catalogue + feature-flags + KNOWN_MODULES = les 3 points
        // d'enregistrement obligatoires). Fail-closed : défaut false,
        // gate `assertSolutionActive()` sur les routes /api/v1/hospitality/*.
        'hospitality' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.34.0',
            'killable' => true,
            'description' => 'Solution HospitalityManager (hôtels, résidences, locations : établissements, inventaire, réservations, baux et loyers).',
        ],
        // #8198 (BOS-011) — désync vivante corrigée : `fleet` était dans
        // `Company::KNOWN_MODULES` (gate `module.fleet`, manifests
        // Delivery/FuelStation) mais ABSENT de ce registre → pas de défaut
        // versionné, invisible de `FeatureFlag::for()`. Ajout additif en fin
        // de liste (ordre préservé — contrat /auth/me : la clé apparaît en
        // dernier, résolue false par défaut comme tout module opt-in).
        'fleet' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.34.0',
            'killable' => true,
            'description' => 'Module Fleet — flotte & suivi des véhicules (outil horizontal BC-24/#7400 ; gate module.fleet).',
        ],
        // BC-34 GEO (GEO-02/#8351) — core géospatial transverse (PostGIS) :
        // distance / plus-proches / dans-un-rayon pour toutes les verticales
        // (VTC en premier, BC-35). Enregistré ici ET dans
        // `Company::KNOWN_MODULES` + `ModuleRegistry` dès la création (leçon
        // #7220/#7235 : catalogue + feature-flags + KNOWN_MODULES = les 3
        // points d'enregistrement obligatoires). Fail-closed : défaut false,
        // gate serveur `module.geo` sur les routes /api/v1/geo/*.
        'geo' => [
            'scope' => 'module',
            'default' => false,
            'since' => '4.35.0',
            'killable' => true,
            'description' => 'Core géospatial transverse (BC-34, GEO-02/#8351 ; gate `module.geo`) : calculs de positionnement PostGIS — distance, plus-proches, dans-un-rayon — réutilisables par toutes les verticales (VTC en premier, BC-35).',
        ],
        // BC-35 VTC (VTC-01/#8357) — verticale VTC/taxi : réservation de
        // courses, dispatch au chauffeur disponible le plus proche (via le
        // core `geo`), tarification, cycle complet. Code du VtcManifest ;
        // activation refusée si `geo` inactif (SolutionActivator fail-closed).
        // Enregistré ici ET dans `Company::KNOWN_MODULES` + `ModuleRegistry`
        // dès la création (leçon #7220/#7235). Fail-closed : défaut false,
        // gate serveur `module.vtc` sur les routes /api/v1/vtc/*.
        'vtc' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.35.0',
            'killable' => true,
            'description' => 'Solution VTC/taxi (BC-35, VTC-01/#8357 ; gate `module.vtc`) : réservation de courses, dispatch au plus proche chauffeur via le core géospatial `geo` (requis), tarification et suivi.',
        ],
        // BC-37 FARM OS — verticale agricole (mission Farm OS) : exploitations et
        // parcelles, calendrier des travaux, intrants et stock, materiel, cheptel,
        // recoltes, achats/ventes, couts. Module requis : `rh` (employes, roles,
        // permissions) — Farm OS ne cree AUCUN systeme de roles propre. Les 13
        // outils agricoles sont des CAPACITES internes (farm_capabilities), pas
        // des flags : voir ADR-FARM-0001. Fail-closed : defaut false, gate
        // serveur `module.farm_os` sur les routes /api/v1/farm/*.
        'farm_os' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.36.0',
            'killable' => true,
            // Projection octet-identique de l'entree `farm_os` du ModuleRegistry
            // (FR-2 / ModuleRegistryTest::test_flags_projection_is_byte_identical).
            // Ne jamais editer ce libelle seul : modifier la source declarative
            // app/Core/Feature/Domain/ModuleRegistry.php et re-projeter.
            'description' => 'Solution agricole Farm OS (BC-37, mission Farm OS ; gate `module.farm_os`) : exploitations et parcelles, cycles culturaux et calendrier des travaux, intrants et stock, materiel, cheptel, recoltes et tracabilite, achats et ventes, couts et rentabilite. Modularite interne par CAPACITES (table farm_capabilities), pas par 13 flags.',
        ],
        // BC-36 TRADE (TRADE-001/#8476) — verticale International Trade OS :
        // commerce international (import/export) et B2B domestique (grossiste)
        // — sourcing, RFQ multi-fournisseurs, offres, commandes, cotations
        // transport, coût rendu, aide documentaire. Code du TradeManifest.
        // Enregistré ici ET dans `Company::KNOWN_MODULES` + `ModuleRegistry`
        // dès la création (leçon #7220/#7235). Fail-closed : défaut false,
        // gate serveur `module.trade` sur les routes /api/v1/trade/*.
        'trade' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.36.0',
            'killable' => true,
            'description' => 'Solution International Trade OS (BC-36, TRADE-001/#8476 ; gate `module.trade`) : commerce international & B2B domestique — sourcing, RFQ, offres, commandes, transport, coûts rendus, documents.',
        ],
        // BC-42 PRODUCTION (#10051) — verticale « Production sur commande » :
        // commande grand public ou saisie collaborateur, ordre de production
        // et tâches affectées, approvisionnement fournisseur, contrôle qualité
        // bloquant, puis relais vers la livraison (BC-26).
        // Déclarée ici ET dans `Company::KNOWN_MODULES` dès la création
        // (leçon #7220/#7235 : catalogue + feature-flags + KNOWN_MODULES =
        // les 3 points d'enregistrement obligatoires).
        // Fail-closed : défaut false, gate serveur `module.production` sur
        // /api/v1/production/* + garde 404 sur la surface publique.
        // Ordre : en DERNIER, comme dans ModuleRegistry (`known_order` 26) —
        // le contrat /auth/me dépend de l'ordre (ModuleRegistryTest).
        'production' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.37.0',
            'killable' => true,
            'description' => 'Verticale Production sur commande (BC-42, #10051 ; gate `module.production`) : commandes sur mesure (grand public ou collaborateur), ordres de production et tâches affectées, approvisionnement matière, contrôle qualité bloquant, relais livraison.',
        ],
        // EVENTS (#10284) — verticale organisation d'événements : espace
        // organisateur (/api/v1/events/*, gate `module.events`), billetterie
        // avec QR signé et contrôle d'entrée, budget/prestataires/checklist,
        // invités & RSVP, page publique par événement + vitrine /evenements.
        // Ordre : en DERNIER, comme dans ModuleRegistry (`known_order` 27) —
        // le contrat /auth/me dépend de l'ordre (ModuleRegistryTest).
        'events' => [
            'scope' => 'solution',
            'default' => false,
            'since' => '4.38.0',
            'killable' => true,
            // La description est reprise MOT POUR MOT de
            // `ModuleRegistry::ENTRIES['events']` : `ModuleRegistryTest::
            // test_flags_projection_is_byte_identical_to_legacy_config` compare
            // les deux tableaux avec `assertSame`, donc une seule virgule de
            // difference fait echouer la parite registre <-> legacy.
            'description' => 'Verticale Événements (BC-43, #10284 ; gate `module.events`) : création et pilotage d\'événements (mariages, cérémonies, concerts), billetterie avec QR signé et contrôle d\'accès à l\'entrée, budget, prestataires et checklist de production, liste d\'invités et RSVP, page publique par événement publiable et supprimable en fin d\'événement, vitrine grand public.',
        ],
    ],
];
