/**
 * Leopardo Edge — copie d'interface localisée (issue #4806).
 *
 * L'app web-offline est une petite PWA sans infra i18n : on garde une carte
 * locale minimale (fr/en/tr/ar) dans ce module, avec détection depuis
 * `navigator.language` et repli sur le français (locale historique du produit).
 *
 * Les chaînes techniques (marques, URL, libellés API) restent volontairement
 * non traduites : "Node ID", "Leopardo Edge", "Statut", "https://leopardo.local".
 */

export type UiLocale = 'fr' | 'en' | 'tr' | 'ar';

export type UiCopy = {
  statusCheck: string;
  statusOnline: string;
  statusOffline: string;
  statusError: string;
  statusCardTitle: string;
  lastSync: string;
  pendingSync: string;
  pendingCount: (count: number) => string;
  connecting: string;
  unreachable: string;
  refresh: string;
  syncTitle: string;
  syncButton: string;
  offlineNotice: string;
  footer: (url: string) => string;
  /** #7653 : affiché quand l'API est jointe en same-origin (proxy TLS). */
  sameOrigin: string;

  // ── Kitchen Display System (#8448, i18n #10098) ──────────────────────────
  // La page /kitchen était entièrement en français codé en dur alors que la
  // page d'accueil de la même app est localisée depuis #4806.
  kdsTitle: string;
  /** Libellé court de l'en-tête (sans le suffixe produit). */
  kdsHeaderLabel: string;
  kdsMissingBranchTitle: string;
  kdsMissingBranchHint: (param: string) => string;
  kdsBranch: (branchId: number) => string;
  kdsPendingGestures: (count: number) => string;
  kdsOnline: string;
  kdsOffline: string;
  kdsOfflineNotice: string;
  kdsEmptyColumn: string;
  kdsStatusReceived: string;
  kdsStatusInPreparation: string;
  kdsStatusReady: string;
  kdsStatusServed: string;
  kdsActionStart: string;
  kdsActionReady: string;
  kdsActionServe: string;
  kdsStaleAction: string;
};

export const UI_LOCALES: UiLocale[] = ['fr', 'en', 'tr', 'ar'];

export const uiCopy: Record<UiLocale, UiCopy> = {
  fr: {
    statusCheck: 'Vérification…',
    statusOnline: 'Edge en ligne',
    statusOffline: 'Hors ligne',
    statusError: 'Erreur de connexion',
    statusCardTitle: 'Statut du node Edge',
    lastSync: 'Dernière synchronisation',
    pendingSync: 'En attente de sync',
    pendingCount: (count) => `${count} enregistrement(s)`,
    connecting: 'Connexion à https://leopardo.local…',
    unreachable: 'Node Edge non joignable. Les pointages seront enregistrés localement.',
    refresh: 'Actualiser',
    syncTitle: 'La synchronisation nécessite un nodeId et un jeton Edge authentifié.',
    syncButton: 'Synchronisation disponible depuis le node Edge authentifié',
    offlineNotice:
      "⚠️ Le node Edge local n'est pas joignable. Assurez-vous d'être connecté au réseau local ou que le service Edge est démarré sur le serveur.",
    footer: (url) => `Leopardo RH — Interface Edge locale · ${url}`,
    sameOrigin: 'même origine',
    kdsTitle: 'Cuisine — Leopardo Edge',
    kdsHeaderLabel: 'Cuisine',
    kdsMissingBranchTitle: 'Cuisine — Leopardo Edge',
    kdsMissingBranchHint: (param) =>
      `Ouvrez cet écran avec ${param} pour choisir la succursale.`,
    kdsBranch: (branchId) => `· branche ${branchId}`,
    kdsPendingGestures: (count) => `${count} geste${count > 1 ? 's' : ''} en attente`,
    kdsOnline: 'En ligne',
    kdsOffline: 'Hors ligne',
    kdsOfflineNotice:
      'Réseau indisponible — la cuisine continue, les gestes seront synchronisés au retour.',
    kdsEmptyColumn: 'Aucun ticket.',
    kdsStatusReceived: 'Reçu',
    kdsStatusInPreparation: 'En préparation',
    kdsStatusReady: 'Prêt',
    kdsStatusServed: 'Servi',
    kdsActionStart: 'Commencer',
    kdsActionReady: 'Prêt',
    kdsActionServe: 'Servi',
    kdsStaleAction: 'Ce ticket a déjà avancé — action ignorée.',
  },
  en: {
    statusCheck: 'Checking…',
    statusOnline: 'Edge online',
    statusOffline: 'Offline',
    statusError: 'Connection error',
    statusCardTitle: 'Edge node status',
    lastSync: 'Last synchronization',
    pendingSync: 'Pending sync',
    pendingCount: (count) => `${count} record(s)`,
    connecting: 'Connecting to https://leopardo.local…',
    unreachable: 'Edge node unreachable. Punches will be recorded locally.',
    refresh: 'Refresh',
    syncTitle: 'Synchronization requires a nodeId and an authenticated Edge token.',
    syncButton: 'Synchronization available from the authenticated Edge node',
    offlineNotice:
      '⚠️ The local Edge node is unreachable. Make sure you are connected to the local network or that the Edge service is running on the server.',
    footer: (url) => `Leopardo RH — Local Edge interface · ${url}`,
    sameOrigin: 'same origin',
    kdsTitle: 'Kitchen — Leopardo Edge',
    kdsHeaderLabel: 'Kitchen',
    kdsMissingBranchTitle: 'Kitchen — Leopardo Edge',
    kdsMissingBranchHint: (param) =>
      `Open this screen with ${param} to choose the branch.`,
    kdsBranch: (branchId) => `· branch ${branchId}`,
    kdsPendingGestures: (count) => `${count} pending action${count > 1 ? 's' : ''}`,
    kdsOnline: 'Online',
    kdsOffline: 'Offline',
    kdsOfflineNotice:
      'Network unavailable — the kitchen keeps running, actions will sync when it returns.',
    kdsEmptyColumn: 'No tickets.',
    kdsStatusReceived: 'Received',
    kdsStatusInPreparation: 'In preparation',
    kdsStatusReady: 'Ready',
    kdsStatusServed: 'Served',
    kdsActionStart: 'Start',
    kdsActionReady: 'Ready',
    kdsActionServe: 'Served',
    kdsStaleAction: 'This ticket has already moved on — action ignored.',
  },
  tr: {
    statusCheck: 'Kontrol ediliyor…',
    statusOnline: 'Edge çevrimiçi',
    statusOffline: 'Çevrimdışı',
    statusError: 'Bağlantı hatası',
    statusCardTitle: 'Edge düğüm durumu',
    lastSync: 'Son senkronizasyon',
    pendingSync: 'Bekleyen senkronizasyon',
    pendingCount: (count) => `${count} kayıt`,
    connecting: 'https://leopardo.local bağlanılıyor…',
    unreachable: 'Edge düğümüne ulaşılamıyor. Yoklamalar yerel olarak kaydedilecek.',
    refresh: 'Yenile',
    syncTitle: 'Senkronizasyon bir nodeId ve kimliği doğrulanmış Edge jetonu gerektirir.',
    syncButton: 'Kimliği doğrulanmış Edge düğümünden senkronizasyon mevcut',
    offlineNotice:
      '⚠️ Yerel Edge düğümüne ulaşılamıyor. Yerel ağa bağlı olduğunuzdan veya Edge hizmetinin sunucuda çalıştığından emin olun.',
    footer: (url) => `Leopardo RH — Yerel Edge Arayüzü · ${url}`,
    sameOrigin: 'aynı kaynak',
    kdsTitle: 'Mutfak — Leopardo Edge',
    kdsHeaderLabel: 'Mutfak',
    kdsMissingBranchTitle: 'Mutfak — Leopardo Edge',
    kdsMissingBranchHint: (param) =>
      `Şubeyi seçmek için bu ekranı ${param} ile açın.`,
    kdsBranch: (branchId) => `· şube ${branchId}`,
    kdsPendingGestures: (count) => `${count} bekleyen işlem`,
    kdsOnline: 'Çevrimiçi',
    kdsOffline: 'Çevrimdışı',
    kdsOfflineNotice:
      'Ağ kullanılamıyor — mutfak çalışmaya devam eder, işlemler ağ dönünce eşitlenir.',
    kdsEmptyColumn: 'Fiş yok.',
    kdsStatusReceived: 'Alındı',
    kdsStatusInPreparation: 'Hazırlanıyor',
    kdsStatusReady: 'Hazır',
    kdsStatusServed: 'Servis edildi',
    kdsActionStart: 'Başlat',
    kdsActionReady: 'Hazır',
    kdsActionServe: 'Servis edildi',
    kdsStaleAction: 'Bu fiş zaten ilerledi — işlem yok sayıldı.',
  },
  ar: {
    statusCheck: 'جارٍ التحقق…',
    statusOnline: 'Edge متصل',
    statusOffline: 'غير متصل',
    statusError: 'خطأ في الاتصال',
    statusCardTitle: 'حالة عقدة Edge',
    lastSync: 'آخر مزامنة',
    pendingSync: 'مزامنة معلقة',
    pendingCount: (count) => `${count} تسجيل(ات)`,
    connecting: 'جارٍ الاتصال بـ https://leopardo.local…',
    unreachable: 'عقدة Edge غير قابلة للوصول. سيتم تسجيل الحضور محلياً.',
    refresh: 'تحديث',
    syncTitle: 'تتطلب المزامنة nodeId ورمز Edge موثقاً.',
    syncButton: 'المزامنة متاحة من عقدة Edge الموثقة',
    offlineNotice:
      '⚠️ عقدة Edge المحلية غير قابلة للوصول. تأكد من اتصالك بالشبكة المحلية أو من أن خدمة Edge تعمل على الخادم.',
    footer: (url) => `ليوباردو RH — واجهة Edge المحلية · ${url}`,
    sameOrigin: 'نفس الأصل',
    kdsTitle: 'المطبخ — Leopardo Edge',
    kdsHeaderLabel: 'المطبخ',
    kdsMissingBranchTitle: 'المطبخ — Leopardo Edge',
    kdsMissingBranchHint: (param) => `افتح هذه الشاشة باستخدام ${param} لاختيار الفرع.`,
    kdsBranch: (branchId) => `· الفرع ${branchId}`,
    kdsPendingGestures: (count) => `${count} إجراء في الانتظار`,
    kdsOnline: 'متصل',
    kdsOffline: 'غير متصل',
    kdsOfflineNotice:
      'الشبكة غير متاحة — يستمر المطبخ في العمل، وستتم مزامنة الإجراءات عند عودتها.',
    kdsEmptyColumn: 'لا توجد تذاكر.',
    kdsStatusReceived: 'مستلم',
    kdsStatusInPreparation: 'قيد التحضير',
    kdsStatusReady: 'جاهز',
    kdsStatusServed: 'تم التقديم',
    kdsActionStart: 'ابدأ',
    kdsActionReady: 'جاهز',
    kdsActionServe: 'تم التقديم',
    kdsStaleAction: 'تجاوزت هذه التذكرة مرحلتها — تم تجاهل الإجراء.',
  },
};

/**
 * Résout la locale d'interface à partir de `navigator.language` (préfixe),
 * avec repli sur le français. `tr-TR` → tr, `ar-MA` → ar, `en-US` → en,
 * tout autre préfixe (ou environnement sans navigator, ex. SSR) → fr.
 */
export function detectUiLocale(): UiLocale {
  if (typeof navigator === 'undefined') {
    return 'fr';
  }
  const lang = navigator.language.toLowerCase();
  if (lang.startsWith('tr')) return 'tr';
  if (lang.startsWith('ar')) return 'ar';
  if (lang.startsWith('en')) return 'en';
  return 'fr';
}

export function getUiCopy(locale: UiLocale = detectUiLocale()): UiCopy {
  return uiCopy[locale] ?? uiCopy.fr;
}
