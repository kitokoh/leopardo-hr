// ============================================================
// Leopardo RH — Service Worker (PWA Offline)
// Provides offline support for the web dashboard
// ============================================================

const CACHE_NAME = 'leopardo-edge-v2';
const OFFLINE_URL = '/offline';

// Préfixes session-protégés — miroir de src/lib/protected-prefixes.ts (#3377).
// ⚠️ Source unique côté TS ; la garde Jest `protected-prefixes.test.ts` vérifie
// que cette liste ne dérive pas. Ne pas mettre en cache le HTML authentifié.
const PROTECTED_PREFIXES = [
  '/dashboard',
  '/absences',
  '/attendance',
  '/billing',
  '/contracts',
  '/employees',
  '/partner',
  '/payroll',
  '/reports',
  '/training',
  '/settings',
  '/attendance/geo',
  '/social',
  '/social-marketing',
  '/restaurant',
  '/showcase',
  // BC-40 LIBRARY (#9241) — administration de la bibliothèque (zone dashboard).
  '/library-admin',
  // #9333 — piste de tracabilite du tenant (zone dashboard).
  '/audit-logs',
  // FUND-090 — gestion des cagnottes, espace tenant (zone dashboard).
  '/fundraising',
  // BC-19 (#7425) — mur de caméras et détail caméra (zone dashboard).
  '/cameras',
  // #7400 — flotte & véhicules de service (zone dashboard).
  '/fleet',
  // #7663 — CRM, comptabilité, gestion scolaire, stations-service (zone dashboard).
  '/crm',
  '/accounting',
  '/edu-manager',
  // BC-30 HEALTH (#7792) — verticale HealthManager (zone dashboard).
  '/health',
  // BC-32 HOSPITALITY (#7943) — verticale HospitalityManager (zone dashboard).
  '/hospitality',
  // BC-33 PHARMACY (#9621) — visibilité publique de lofficine (zone dashboard).
  '/pharmacy',
  '/fuel',
  // BC-37 FARM OS (#10256) — espace exploitation agricole (zone dashboard) :
  // cheptel, parcelles, finance du tenant. Jamais pré-caché.
  '/farm',
  // #8447 — « Mon Logiciel » (hub des apps du tenant, zone dashboard).
  '/mon-logiciel',
  // ATS — pipeline recruteur (zone dashboard) : dossiers de candidature et CV
  // de tiers. Jamais pré-caché : ces données ne doivent pas rester dans le
  // cache du navigateur.
  '/recruitment',
  // BC-17 — espace vendeur (zone dashboard).
  '/commerce',

  // #7759 — tickets support côté client (zone dashboard).
  '/support',
  // BC-29 COMMUNICATION (#7691) — boîte connectée (zone dashboard).
  '/communication',
  // #7908 — page « Modules » (statut, auto-activation) : zone dashboard.
  '/modules',
  // BOS-035 (#8224) — panneau Assistant Leo IA (zone dashboard).
  '/assistant',
  // BC-35 VTC (#8349, VTC-07/#8363) — console dispatch (zone dashboard).
  '/vtc',
  // BC-36 TRADE (TRADE-009/#8484) — espace International Trade OS
  // (zone dashboard) : données commerciales du tenant. Chemin `/trade-os` :
  // `/trade` est la page PUBLIQUE de la vitrine (#8489), indexable.
  '/trade-os',
  // BOS-CHAT (#8751) — messagerie horizontale (zone dashboard) : conversations
  // privees, groupes, pieces jointes du tenant. Jamais mise en cache : les
  // messages du tenant ne doivent pas rester dans le cache du navigateur.
  '/chat',
  '/demandes-publiques',
  // BC-40 LIBRARY (#9224) — back-office bibliothèque du tenant : jamais
  // pré-caché (données tenant, contenu éditorial en cours).
  '/library-admin',
  // SALON-001 (#10244) — espace salon (zone dashboard) : agenda, clients,
  // notes internes. Jamais pré-caché.
  '/salon',
  // EVENTS (#10284) — espace organisateur (zone dashboard) : billetterie,
  // invités, budget. Jamais pré-caché.
  '/evenements',
];

function isProtectedPath(url) {
  const { pathname } = new URL(url);
  return PROTECTED_PREFIXES.some(
    (prefix) => pathname === prefix || pathname.startsWith(prefix + '/')
  );
}

// Assets to pre-cache on install
// Issue #2983 : les routes dashboard/attendance/absences/employees sont des
// routes AUTHENTIFIÉES — les précacher expose la page de login en cache et
// stocke du HTML privé côté client. On ne précache que les pages publiques.
const PRECACHE_ASSETS = [
  '/',
  '/offline',
  '/favicon.ico',
];

// ── Install ────────────────────────────────────────────────
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      console.log('[SW] Pre-caching assets');
      return cache.addAll(PRECACHE_ASSETS);
    })
  );
  self.skipWaiting();
});

// ── Activate ───────────────────────────────────────────────
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) =>
      Promise.all(
        cacheNames
          .filter((name) => name !== CACHE_NAME)
          .map((name) => caches.delete(name))
      )
    )
  );
  self.clients.claim();
});

// ── Fetch Strategy: Network first, Cache fallback ─────────
self.addEventListener('fetch', (event) => {
  // Skip non-GET and non-HTTP requests
  if (event.request.method !== 'GET') return;
  if (!event.request.url.startsWith('http')) return;

  // Navigations : laisser le navigateur gérer la requête.
  // Le proxy Next.js répond 307 vers l'app dashboard dédiée (origine
  // différente) ; un `fetch()` intercepté par le SW ne peut pas suivre une
  // redirection cross-origin et retombait dans le `.catch()` → `/offline`
  // (« Pas de connexion Internet ») alors que le réseau était disponible.
  if (event.request.mode === 'navigate') return;

  // API calls: network only (don't cache API responses in SW)
  if (event.request.url.includes('/api/')) {
    event.respondWith(
      fetch(event.request).catch(() =>
        new Response(
          JSON.stringify({ error: 'offline', message: 'No network connection' }),
          { headers: { 'Content-Type': 'application/json' }, status: 503 }
        )
      )
    );
    return;
  }

  // Pages/assets: network first, cache fallback. Issue #3729 (audit 360°) :
  // le HTML des routes AUTHENTIFIÉES ne doit jamais être mis en cache — même
  // transitoirement (décision #2983, symétrique du précache).
  if (isProtectedPath(event.request.url)) {
    event.respondWith(
      fetch(event.request).catch(() => caches.match(event.request).then((cached) => cached || caches.match(OFFLINE_URL)))
    );
    return;
  }

  event.respondWith(
    fetch(event.request)
      .then((response) => {
        if (response.ok) {
          const responseClone = response.clone();
          caches.open(CACHE_NAME).then((cache) =>
            cache.put(event.request, responseClone)
          );
        }
        return response;
      })
      .catch(async () => {
        const cached = await caches.match(event.request);
        return cached || caches.match(OFFLINE_URL);
      })
  );
});

// ── Background Sync (when back online) ────────────────────
// QA #3028 — tags réellement enregistrés par le client (PWAProvider :
// 'sync-forms' + 'sync-analytics') ; 'leopardo-sync' conservé par compat.
const SYNC_TAGS = new Set(['leopardo-sync', 'sync-forms', 'sync-analytics']);
self.addEventListener('sync', (event) => {
  if (SYNC_TAGS.has(event.tag)) {
    event.waitUntil(
      self.clients.matchAll().then((clients) => {
        clients.forEach((client) =>
          client.postMessage({ type: 'SYNC_REQUESTED' })
        );
      })
    );
  }
});
