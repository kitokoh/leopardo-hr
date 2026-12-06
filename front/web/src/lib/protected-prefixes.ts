/**
 * Source de vérité unique des préfixes de routes session-protégées (issue #3377).
 *
 * Consommateurs :
 * - `src/proxy.ts` — matcher (ex-`middleware`, #7305) (redirection login si cookie absent/invalide).
 *   ⚠️ Next.js exige des littéraux statiquement analysables dans `config.matcher` :
 *   le middleware garde sa liste littérale, le test `protected-prefixes.test.ts`
 *   garantit qu'elle ne dérive pas de cette source.
 * - `src/app/robots.ts` — disallow pour tous les bots (y compris Googlebot/Bingbot,
 *   dont le groupe dédié ÉCRASE le groupe `*` dans la spec robots.txt).
 *
 * Toute nouvelle zone protégée ajoutée au middleware DOIT être ajoutée ici —
 * le test de régression casse sinon.
 */
export const PROTECTED_PREFIXES = [
  '/dashboard',
  '/absences',
  '/attendance',
  // Sous-route géo du pointage (issue #5407) : données GPS fraîches —
  // exclue du pré-cache sw.js (protégée comme /attendance/* par le middleware).
  '/attendance/geo',
  '/billing',
  '/contracts',
  '/recruitment',
  '/employees',
  '/partner',
  '/payroll',
  '/reports',
  '/training',
  '/settings',
  '/social',
  '/social-marketing',
  // BC-25 Restaurant — portail client (/restaurant + sous-routes kitchen/pos/
  // stock/…). La vitrine « Je suis restaurateur » vit sur /restaurateur (la
  // collision de routes est traitée dans proxy.ts : visiteurs anonymes de
  // /restaurant redirigés vers la vitrine, session valide → hub applicatif).
  '/restaurant',
  // BC-27 SHOWCASE — gestion du site vitrine du tenant (création 1-clic,
  // sections, thème, publication). Le site PUBLIC rendu vit sous
  // `/vitrine/{slug}` (hors de cette liste : il est public par nature).
  '/showcase',
  // BC-40 LIBRARY (#9241) — administration de la bibliothèque du tenant
  // (création, métadonnées, upload, workflow éditorial). Le CATALOGUE public
  // rendu vit sous `/library` (hors de cette liste : il est public par nature).
  '/library-admin',
  // FUND-090 : gestion des cagnottes (espace tenant connecté).
  '/fundraising',
  // EVENTS (#10284) : espace organisateur (création, billetterie, invités,
  // budget, check-in). La vitrine publique et la page publique d'un événement
  // vivent sous `/agenda` (hors de cette liste : publiques par nature) — même
  // partage que `/library` (public) vs `/library-admin` (gestion).
  '/evenements',
  // BC-19 DEVICE (#7425) — mur de caméras (`/cameras`) et détail caméra
  // (`/cameras/{id}`) : données de vidéosurveillance, jamais servies sans
  // session. Le viewer tiers public vit hors de ce préfixe (`/view/cam`).
  '/cameras',
  // BC-17 RETAIL (#7675) — espace vendeur Commerce (produits, stock, caisse) :
  // données tenant, jamais servies sans session.
  '/commerce',
  // #7400 — flotte & véhicules de service (module horizontal).
  '/fleet',
  // #7663 — zones applicatives (dashboard) servies sans session et absentes
  // de robots.txt : CRM, comptabilité (la vitrine publique vit sur
  // /comptabilite), gestion scolaire et stations-service.
  '/crm',
  '/accounting',
  '/edu-manager',
  // BC-30 HEALTH (#7792) — verticale HealthManager (patients, rendez-vous,
  // hospitalisations, facturation des soins) : données de santé, jamais
  // servies sans session.
  '/health',
  // BC-32 HOSPITALITY (HOSP-001 #7943) — verticale HospitalityManager
  // (établissements, réservations, baux) : données tenant, jamais servies
  // sans session. La vitrine PUBLIQUE vit sous /stay/[slug] (hors liste).
  '/hospitality',
  '/fuel',
  // BC-37 FARM OS (#10256) — espace exploitation agricole (elevage, parcelles,
  // travaux, finance) : donnees tenant, jamais servies sans session.
  // Le PORTAIL CLIENT public vit hors de ce prefixe, sous
  // `/exploitation/contact/{slug}` : un client n'a pas de compte.
  '/farm',
  // #8447 — « Mon Logiciel » (hub d'installation des apps du tenant) :
  // filtré par les solutions activées du tenant, jamais servi sans session.
  '/mon-logiciel',
  // #7759 — tickets support côté client (zone dashboard) : conversations
  // support du tenant, jamais servies sans session.
  '/support',
  // BC-29 COMMUNICATION (#7691) — boîte mail connectée + IA (zone dashboard) :
  // fils Gmail, file de confirmations, réglages — jamais servis sans session.
  '/communication',
  // #7908 — page « Modules » (statut, auto-activation) : surface d'activation
  // du tenant, jamais servie sans session.
  '/modules',
  // BOS-035 (#8224) — panneau Assistant Leo IA (chat, confirmations
  // d'actions, historique) : conversations du tenant, jamais servies sans
  // session.
  '/assistant',
  // BC-35 VTC (épic #8349, VTC-07/#8363) — console dispatch (courses,
  // chauffeurs, positions) : données opérationnelles du tenant, jamais
  // servies sans session.
  '/vtc',
  // BC-36 TRADE (TRADE-009/#8484) — espace International Trade OS
  // (sourcing/demandes de prix, ventes/offres, coûts & douane, dossiers de
  // transaction) : données commerciales du tenant, jamais servies sans session.
  // Chemin `/trade-os` : `/trade` est le point d'entrée PUBLIC de la vitrine
  // (#8489) — deux routes ne peuvent pas résoudre le même chemin (Next.js).
  '/trade-os',
  // BC-33 PHARMACY (#9621) — visibilité publique de l'officine : coordonnées
  // et activation de l'annuaire public. Données de configuration du tenant,
  // jamais servies sans session.
  '/pharmacy',
  // BOS-CHAT (#8751) — messagerie horizontale : conversations privées, groupes,
  // pièces jointes du tenant. Jamais servie sans session (en cas d'absence de
  // session, la route redirige vers le login comme les autres zones).
  '/chat',
  // BOS-CHAT (#8760) — boîte de réception des demandes publiques : messages
  // envoyés par des CLIENTS depuis la passerelle Leopardo Public. Contenu
  // commercial et données personnelles de tiers : jamais servis sans session.
  '/demandes-publiques',
  // BC-40 LIBRARY (#9224) — back-office de la bibliothèque du tenant
  // (ressources, fichiers, cycle éditorial, droits) : données tenant, jamais
  // servies sans session. Le catalogue PUBLIC vit sous /library (hors liste).
  '/library-admin',
  // #9333 — piste d'audit du tenant (qui a consulté quoi) : données de
  // traçabilité nominatives, jamais servies sans session.
  '/audit-logs',
  // SALON-001 (#10244) — espace salon (agenda, clients, prestations, équipe,
  // réglages) : données tenant, jamais servies sans session. La vitrine
  // PUBLIQUE vit sous /coiffure/{slug} (hors liste).
  '/salon',
] as const;

/**
 * Préfixes vitrine dont le middleware normalise `?lang=` en en-tête
 * `x-vitrine-lang` pour les layouts (issue #4004). Source unique distincte de
 * PROTECTED_PREFIXES : ces routes sont PUBLIQUES (aucun gate de session, pas
 * de robots.txt disallow) — seuls les chemins dynamiques (sous-routes) ont
 * besoin du wildcard.
 */
export const VITRINE_LANG_PREFIXES = [
  // #9358 — la vitrine commerciale est servie sous `/business` : une seule
  // entrée couvre ses 36 pages (blog, guides, case-studies, checkout, pricing…).
  '/business',
  // Portail client des documents partagés (issue #5233) : route PUBLIQUE
  // (le token de partage est la credential, pattern CabinetShare #1817) —
  // le middleware normalise `?lang=` / Accept-Language pour un SSR localisé.
  '/documents',
] as const;
