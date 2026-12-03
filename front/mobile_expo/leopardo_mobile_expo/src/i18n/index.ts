import React, { createContext, useCallback, useContext, useMemo, useState } from 'react';

export type ExpoLocale = 'fr' | 'en' | 'tr' | 'ar';

export const EXPO_LOCALES: readonly ExpoLocale[] = ['fr', 'en', 'tr', 'ar'];

const INTL_TAGS: Readonly<Record<ExpoLocale, string>> = {
  fr: 'fr-FR',
  en: 'en-US',
  tr: 'tr-TR',
  ar: 'ar-DZ',
};

export function normalizeExpoLocale(raw: string | null | undefined): ExpoLocale {
  const code = (raw ?? '').trim().toLowerCase().slice(0, 2);
  if (code === 'en' || code === 'tr' || code === 'ar' || code === 'fr') {
    return code;
  }
  return 'fr';
}

export function detectDeviceLocale(): ExpoLocale {
  try {
    const navLang = (globalThis as { navigator?: { language?: string } }).navigator?.language;
    if (navLang) return normalizeExpoLocale(navLang);
    const intlLocale = Intl.DateTimeFormat().resolvedOptions().locale;
    if (intlLocale) return normalizeExpoLocale(intlLocale);
  } catch {
    // Repli sur fr hors environnement Intl complet
  }
  return 'fr';
}

export function intlTagForLocale(locale: ExpoLocale): string {
  return INTL_TAGS[locale] ?? 'fr-FR';
}

export function isRtlLocale(locale: ExpoLocale): boolean {
  return locale === 'ar';
}

let activeLocaleState: ExpoLocale = detectDeviceLocale();

export function getActiveMobileLocale(): ExpoLocale {
  return activeLocaleState;
}

export function setActiveMobileLocale(locale: ExpoLocale): void {
  activeLocaleState = locale;
}

export type MobileExpoCopy = {
  common: {
    brand: string;
    loading: string;
    retry: string;
    loadError: string;
    sending: string;
    cancel: string;
    confirm: string;
    validate: string;
    ok: string;
    back: string;
    unknown: string;
    action: string;
    module: string;
    hoursShort: (h: number, m: number) => string;
    errorTimeout: string;
    errorUnreachable: (url: string) => string;
    errorHttp: (status: number) => string;
    errorUnexpected: string;
    justNow: string;
    minutesAgo: (m: number) => string;
    hoursAgo: (h: number) => string;
    daysAgo: (d: number) => string;
    activityFallback: string;
    absenceTypeFallback: (id: number) => string;
  };
  tabs: {
    home: string;
    verticals: string;
    attendance: string;
    absences: string;
    payroll: string;
    profile: string;
  };
  auth: {
    loginSubtitle: string;
    emailLabel: string;
    emailPlaceholder: string;
    passwordLabel: string;
    signIn: string;
    loginHint: string;
    twoFactorTitle: string;
    twoFactorSubtitle: string;
    twoFactorCodeLabel: string;
    backToLogin: string;
  };
  home: {
    greeting: (name: string) => string;
    defaultRole: string;
    offline: string;
    today: string;
    overtime: string;
    estimate: string;
    quickActions: string;
    punchTitle: string;
    punchHint: string;
    absenceTitle: string;
    absenceHint: string;
    payrollTitle: string;
    payrollHint: string;
    tasksTitle: string;
    tasksOpenCount: (count: number) => string;
    teamOverview: string;
    activeEmployees: string;
    totalHint: (count: number) => string;
    todayPunches: string;
    pendingAbsences: string;
    departments: string;
    seeTeam: string;
    todayTasks: string;
    noOpenTasks: string;
    assignedTasksHint: string;
    recentActivity: string;
    noRecentActivity: string;
  };
  attendance: {
    title: string;
    punchFailedTitle: string;
    statusLabel: string;
    checkedIn: string;
    notCheckedIn: string;
    sessionHint: (sessionNumber: number) => string;
    noPunchToday: string;
    punchOut: string;
    punchIn: string;
    todayHours: string;
    overtime: string;
    estimate: string;
    todaySessions: string;
    noSessionsTitle: string;
    noSessionsMessage: string;
    lateMinutes: (minutes: number) => string;
  };
  absences: {
    title: string;
    subtitle: string;
    declareA11y: string;
    leaveBalances: string;
    leaveFallback: string;
    entitledHint: (days: number) => string;
    myRequests: string;
    emptyTitle: string;
    emptyMessage: string;
    daysCount: (count: number) => string;
    rejectionReason: (reason: string) => string;
    modalTitle: string;
    typeIdLabel: string;
    startDateLabel: string;
    endDateLabel: string;
    reasonLabel: string;
    reasonPlaceholder: string;
    invalidTypeError: string;
    invalidDateFormat: string;
    endBeforeStartError: string;
    submitRequest: string;
    statuses: Record<string, string>;
  };
  payroll: {
    title: string;
    subtitle: string;
    lastNetPaid: string;
    grossPrefix: (formatted: string) => string;
    noSlipAvailable: string;
    pendingAdvances: string;
    nextPayment: string;
    payslipsSection: string;
    emptyTitle: string;
    emptyMessage: string;
    grossLine: (formatted: string) => string;
  };
  advances: {
    title: string;
    subtitle: string;
    requestButton: string;
    emptyTitle: string;
    emptyMessage: string;
    requestedOn: (date: string) => string;
    remainingPrefix: (formatted: string) => string;
    monthlyPrefix: (formatted: string) => string;
    modalTitle: string;
    amountLabel: string;
    reasonLabel: string;
    reasonPlaceholder: string;
    invalidAmount: string;
    submitRequest: string;
    statuses: Record<string, string>;
  };
  tasks: {
    title: string;
    subtitle: (open: number, done: number) => string;
    emptyTitle: string;
    emptyMessage: string;
    completeErrorTitle: string;
    completeA11y: (title: string) => string;
  };
  schedules: {
    title: string;
    subtitle: string;
    emptyTitle: string;
    emptyMessage: string;
    breakMinutes: (min: number) => string;
    noBreak: string;
    lateTolerance: (min: number) => string;
  };
  team: {
    title: string;
    subtitle: (count: number) => string;
    searchPlaceholder: string;
    emptyTitle: string;
    emptySearchMessage: string;
    emptyTeamMessage: string;
    matriculePrefix: (id: string) => string;
  };
  notifications: {
    title: string;
    unreadCount: (count: number) => string;
    allCaughtUp: string;
    markAllRead: string;
    emptyTitle: string;
    emptyMessage: string;
    fallbackTitle: string;
    unreadSuffix: string;
  };
  profile: {
    title: string;
    subtitle: string;
    signOutTitle: string;
    signOutConfirm: string;
    signOutButton: string;
    matricule: string;
    email: string;
    phone: string;
    role: string;
    department: string;
    site: string;
    hireDate: string;
    schedule: string;
    shortcuts: string;
    mySchedules: string;
    myAdvances: string;
    notifications: string;
    modulesPlan: string;
    appSection: string;
    version: string;
    apiLabel: string;
  };
  modules: {
    myBusinessTitle: string;
    activeVerticalsCount: (count: number) => string;
    noActiveVertical: string;
    noActiveVerticalMessage: string;
    coreSection: string;
    platformSection: string;
    trialBadge: string;
    planTitle: string;
    planSubtitle: (enabled: number, locked: number) => string;
    verticalsLabel: string;
    activeModulesLabel: string;
    lockedLabel: string;
    activeModulesSection: string;
    lockedModulesSection: string;
    lockedHint: string;
    reasonRoleLocked: string;
    reasonFeatureLocked: string;
    reasonTrial: string;
    reasonActive: string;
    preparingTitle: string;
    preparingText: (label: string) => string;
    defaultModuleLabel: string;
    actionsTitle: string;
    kpiErrorPrefix: (err: string) => string;
    emptyListDefault: string;
    targetItemSection: string;
    emptyTargets: string;
    requiredFieldPrefix: (label: string) => string;
    loadingOptions: string;
    noOptionsAvailable: string;
    successTitle: string;
    confirmIrreversibleTitle: string;
    confirmIrreversibleBody: string;
  };
  production: {
    title: string;
    subtitle: string;
    declareFailed: string;
    taskFailed: string;
    notProducerTitle: string;
    notProducerBody: string;
    becomeProducer: string;
    emptyTitle: string;
    emptyMessage: string;
    progressLabel: (percent: number, done: number, total: number) => string;
    materialsMissing: string;
    myTasksTitle: string;
    requiredTag: string;
    completeButton: string;
    noTaskOnOrder: string;
  };
  // SALON-001 (#10139) — ecran et actions du salon de coiffure.
  salon: {
    title: string;
    subtitle: string;
    note: string;
    kpiTodayAppointments: string;
    kpiExpectedRevenue: string;
    kpiMonthRevenue: string;
    kpiActiveClients: string;
    listAgenda: string;
    listServices: string;
    listStaff: string;
    listClients: string;
    emptyAgenda: string;
    emptyServices: string;
    emptyStaff: string;
    emptyClients: string;
    actionAppointment: string;
    actionAppointmentDesc: string;
    actionClient: string;
    actionClientDesc: string;
    actionService: string;
    actionServiceDesc: string;
    actionStaff: string;
    actionStaffDesc: string;
    rowActionTransition: string;
    rowActionTransitionDesc: string;
    fieldClient: string;
    fieldService: string;
    fieldStaff: string;
    fieldStartsAt: string;
    fieldStartsAtHint: string;
    fieldNotes: string;
    fieldFullName: string;
    fieldPhone: string;
    fieldEmail: string;
    fieldCode: string;
    fieldName: string;
    fieldCategory: string;
    fieldDuration: string;
    fieldBuffer: string;
    fieldPrice: string;
    fieldRole: string;
    fieldDisplayName: string;
    fieldStatus: string;
    fieldCancellationReason: string;
    categoryHair: string;
    categoryBeauty: string;
    categoryCare: string;
    categoryOther: string;
    roleManager: string;
    roleStylist: string;
    roleEsthetician: string;
    roleAssistant: string;
    statusConfirmed: string;
    statusCheckedIn: string;
    statusCompleted: string;
    statusCancelled: string;
    statusNoShow: string;
    createdAppointment: string;
    createdClient: string;
    createdService: string;
    createdStaff: string;
    transitionedAppointment: string;
  };
};

const FR_COPY: MobileExpoCopy = {
  common: {
    brand: 'Leopardo',
    loading: 'Chargement…',
    retry: 'Réessayer',
    loadError: 'Impossible de charger les données',
    sending: 'Envoi…',
    cancel: 'Annuler',
    confirm: 'Confirmer',
    validate: 'Valider',
    ok: 'OK',
    back: 'Retour',
    unknown: 'inconnu',
    action: 'Action',
    module: 'Module',
    hoursShort: (h, m) => (m > 0 ? `${h} h ${m}` : `${h} h`),
    errorTimeout: 'Le serveur met trop de temps à répondre. Vérifiez votre connexion.',
    errorUnreachable: (url) => `Impossible de joindre le serveur (${url}).`,
    errorHttp: (status) => `Erreur ${status}.`,
    errorUnexpected: 'Une erreur inattendue est survenue.',
    justNow: "à l'instant",
    minutesAgo: (m) => `il y a ${m} min`,
    hoursAgo: (h) => `il y a ${h} h`,
    daysAgo: (d) => `il y a ${d} j`,
    activityFallback: 'Activité',
    absenceTypeFallback: (id) => `Type #${id}`,
  },
  tabs: {
    home: 'Accueil',
    verticals: 'Métier',
    attendance: 'Pointage',
    absences: 'Absences',
    payroll: 'Paie',
    profile: 'Compte',
  },
  auth: {
    loginSubtitle: 'Espace RH — connexion employé',
    emailLabel: 'Adresse e-mail',
    emailPlaceholder: 'prenom.nom@entreprise.com',
    passwordLabel: 'Mot de passe',
    signIn: 'Se connecter',
    loginHint:
      "Utilisez vos identifiants Leopardo. Si votre compte est protégé par la double authentification, un code vous sera demandé à l'étape suivante.",
    twoFactorTitle: 'Vérification en deux étapes',
    twoFactorSubtitle:
      "Saisissez le code à 6 chiffres généré par votre application d'authentification.",
    twoFactorCodeLabel: 'Code de vérification',
    backToLogin: 'Revenir à la connexion',
  },
  home: {
    greeting: (name) => `Bonjour, ${name}`,
    defaultRole: 'Employé',
    offline: 'Hors ligne',
    today: "Aujourd'hui",
    overtime: 'Heures sup.',
    estimate: 'Estimation',
    quickActions: 'Actions rapides',
    punchTitle: 'Pointer',
    punchHint: 'Entrée / sortie',
    absenceTitle: 'Absence',
    absenceHint: 'Déclarer / consulter',
    payrollTitle: 'Paie',
    payrollHint: 'Bulletins & avances',
    tasksTitle: 'Tâches',
    tasksOpenCount: (count) => `${count} en cours`,
    teamOverview: 'Vue équipe',
    activeEmployees: 'Employés actifs',
    totalHint: (count) => `${count} au total`,
    todayPunches: 'Pointages du jour',
    pendingAbsences: 'Absences en attente',
    departments: 'Départements',
    seeTeam: 'Voir mon équipe →',
    todayTasks: 'Tâches du jour',
    noOpenTasks: 'Aucune tâche en cours',
    assignedTasksHint: 'Vos tâches assignées apparaîtront ici.',
    recentActivity: 'Activité récente',
    noRecentActivity: 'Aucune activité récente',
  },
  attendance: {
    title: 'Pointage',
    punchFailedTitle: 'Pointage impossible',
    statusLabel: 'Statut',
    checkedIn: 'En service',
    notCheckedIn: 'Non pointé',
    sessionHint: (n) => `Entrée enregistrée · session ${n}`,
    noPunchToday: "Aucune entrée enregistrée aujourd'hui",
    punchOut: 'Pointer la sortie',
    punchIn: "Pointer l'entrée",
    todayHours: 'Heures du jour',
    overtime: 'Heures sup.',
    estimate: 'Estimation',
    todaySessions: 'Sessions du jour',
    noSessionsTitle: 'Aucune session',
    noSessionsMessage: 'Pointez votre entrée pour démarrer la journée.',
    lateMinutes: (m) => ` · ${m} min de retard`,
  },
  absences: {
    title: 'Absences',
    subtitle: 'Congés et justificatifs',
    declareA11y: 'Déclarer une absence',
    leaveBalances: 'Soldes de congés',
    leaveFallback: 'Congé',
    entitledHint: (days) => `sur ${days} j`,
    myRequests: 'Mes demandes',
    emptyTitle: 'Aucune absence déclarée',
    emptyMessage: 'Appuyez sur + pour déclarer une absence.',
    daysCount: (count) => `${count} jour(s)`,
    rejectionReason: (reason) => `Motif du refus : ${reason}`,
    modalTitle: 'Déclarer une absence',
    typeIdLabel: "Type d'absence (ID)",
    startDateLabel: 'Date de début',
    endDateLabel: 'Date de fin',
    reasonLabel: 'Motif (optionnel)',
    reasonPlaceholder: 'Précisez le motif',
    invalidTypeError: "L'identifiant du type d'absence doit être un nombre.",
    invalidDateFormat: 'Les dates doivent être au format AAAA-MM-JJ.',
    endBeforeStartError: 'La date de fin doit suivre la date de début.',
    submitRequest: 'Envoyer la demande',
    statuses: {
      pending: 'En attente',
      approved: 'Approuvée',
      rejected: 'Refusée',
    },
  },
  payroll: {
    title: 'Paie',
    subtitle: 'Bulletins et synthèse',
    lastNetPaid: 'Dernier net versé',
    grossPrefix: (formatted) => `brut ${formatted}`,
    noSlipAvailable: 'Aucun bulletin disponible',
    pendingAdvances: 'Avances en cours',
    nextPayment: 'Prochain versement',
    payslipsSection: 'Bulletins de paie',
    emptyTitle: 'Aucun bulletin',
    emptyMessage: 'Vos bulletins apparaîtront ici dès leur publication.',
    grossLine: (formatted) => `Brut ${formatted}`,
  },
  advances: {
    title: 'Avances',
    subtitle: 'Avances sur salaire',
    requestButton: 'Demander',
    emptyTitle: 'Aucune avance',
    emptyMessage: "Vous n'avez pas encore demandé d'avance sur salaire.",
    requestedOn: (date) => `Demande du ${date}`,
    remainingPrefix: (formatted) => `Reste à rembourser : ${formatted}`,
    monthlyPrefix: (formatted) => `Mensualité : ${formatted}`,
    modalTitle: 'Demander une avance',
    amountLabel: 'Montant',
    reasonLabel: 'Motif (optionnel)',
    reasonPlaceholder: 'Précisez le motif',
    invalidAmount: 'Saisissez un montant supérieur à zéro.',
    submitRequest: 'Envoyer la demande',
    statuses: {
      pending: 'En attente',
      manager_approved: 'Validée manager',
      approved: 'Approuvée',
      paid: 'Payée',
      rejected: 'Refusée',
      cancelled: 'Annulée',
    },
  },
  tasks: {
    title: 'Tâches',
    subtitle: (open, done) => `${open} en cours · ${done} terminée(s)`,
    emptyTitle: "Aucune tâche aujourd'hui",
    emptyMessage: 'Les tâches qui vous sont assignées apparaîtront ici.',
    completeErrorTitle: 'Impossible de terminer la tâche',
    completeA11y: (title) => `Terminer ${title}`,
  },
  schedules: {
    title: 'Plannings',
    subtitle: 'Horaires de travail',
    emptyTitle: 'Aucun planning',
    emptyMessage: 'Les horaires configurés par votre entreprise apparaîtront ici.',
    breakMinutes: (min) => `Pause ${min} min`,
    noBreak: 'Sans pause',
    lateTolerance: (min) => ` · Tolérance ${min} min`,
  },
  team: {
    title: 'Équipe',
    subtitle: (count) => `${count} collaborateur(s)`,
    searchPlaceholder: 'Rechercher un collaborateur',
    emptyTitle: 'Aucun collaborateur',
    emptySearchMessage: 'Aucun résultat pour cette recherche.',
    emptyTeamMessage: 'La liste de votre équipe est vide.',
    matriculePrefix: (id) => `Matricule ${id}`,
  },
  notifications: {
    title: 'Notifications',
    unreadCount: (count) => `${count} non lue(s)`,
    allCaughtUp: 'Tout est à jour',
    markAllRead: 'Tout lire',
    emptyTitle: 'Aucune notification',
    emptyMessage: 'Vos alertes et rappels apparaîtront ici.',
    fallbackTitle: 'Notification',
    unreadSuffix: ' — non lue',
  },
  profile: {
    title: 'Mon compte',
    subtitle: 'Profil et paramètres',
    signOutTitle: 'Se déconnecter',
    signOutConfirm: 'Voulez-vous vraiment vous déconnecter ?',
    signOutButton: 'Se déconnecter',
    matricule: 'Matricule',
    email: 'E-mail',
    phone: 'Téléphone',
    role: 'Poste',
    department: 'Département',
    site: 'Site',
    hireDate: 'Embauche',
    schedule: 'Planning',
    shortcuts: 'Raccourcis',
    mySchedules: 'Mes plannings',
    myAdvances: 'Mes avances',
    notifications: 'Notifications',
    modulesPlan: 'Modules & plan',
    appSection: 'Application',
    version: 'Version',
    apiLabel: 'API',
  },
  modules: {
    myBusinessTitle: 'Mon métier',
    activeVerticalsCount: (count) => `${count} verticale(s) active(s)`,
    noActiveVertical: 'Aucune verticale active',
    noActiveVerticalMessage:
      "Les modules métier apparaissent ici dès qu'une solution est activée sur votre espace.",
    coreSection: 'Socle',
    platformSection: 'Plateforme',
    trialBadge: 'essai',
    planTitle: 'Modules & plan',
    planSubtitle: (enabled, locked) => `${enabled} actifs · ${locked} verrouillés`,
    verticalsLabel: 'Verticales',
    activeModulesLabel: 'Modules actifs',
    lockedLabel: 'Verrouillés',
    activeModulesSection: 'Modules actifs',
    lockedModulesSection: 'Modules verrouillés',
    lockedHint:
      "Un module verrouillé n'est pas activé sur votre espace, ou votre rôle ne permet pas d'y accéder.",
    reasonRoleLocked: 'rôle insuffisant',
    reasonFeatureLocked: 'non activé',
    reasonTrial: 'essai',
    reasonActive: 'actif',
    preparingTitle: 'Module en préparation',
    preparingText: (label) =>
      `${label} n'a pas encore d'écran mobile dédié. Il reste accessible depuis l'application web.`,
    defaultModuleLabel: 'Ce module',
    actionsTitle: 'Actions',
    kpiErrorPrefix: (err) => `Indicateurs indisponibles : ${err}`,
    emptyListDefault: 'Aucun élément',
    targetItemSection: 'Élément concerné',
    emptyTargets: 'Aucun élément disponible pour cette action.',
    requiredFieldPrefix: (label) => `Champ requis : ${label}`,
    loadingOptions: 'Chargement des options…',
    noOptionsAvailable: 'Aucune option disponible.',
    successTitle: 'Succès',
    confirmIrreversibleTitle: 'Confirmer',
    confirmIrreversibleBody: 'Cette opération est irréversible. Voulez-vous continuer ?',
  },
  production: {
    title: 'Production',
    subtitle: "Mes ordres, mes tâches, l'avancement",
    declareFailed: 'Déclaration impossible',
    taskFailed: 'Tâche non terminée',
    notProducerTitle: "Vous n'êtes pas encore producteur",
    notProducerBody:
      'Déclarez-vous producteur pour recevoir les ordres de production de votre atelier et gérer vos tâches.',
    becomeProducer: 'Devenir producteur',
    emptyTitle: 'Aucun ordre de production',
    emptyMessage: 'Les ordres créés par un collaborateur habilité apparaîtront ici.',
    progressLabel: (p, d, t) => `${p}% · ${d}/${t} tâches obligatoires`,
    materialsMissing: 'Matière incomplète — la production ne peut pas démarrer.',
    myTasksTitle: 'Mes tâches à faire',
    requiredTag: ' · obligatoire',
    completeButton: 'Terminer',
    noTaskOnOrder: 'Aucune tâche à faire de votre part sur cet ordre.',
  },
  salon: {
    title: 'Salon de coiffure',
    subtitle: 'Agenda, prestations, equipe et clients du salon',
    note: 'Le salon doit avoir la solution SalonManager active ; sinon le serveur repond 403 et cet ecran l indique.',
    kpiTodayAppointments: 'Rendez-vous du jour',
    kpiExpectedRevenue: "CA attendu aujourd'hui",
    kpiMonthRevenue: 'CA du mois',
    kpiActiveClients: 'Clients actifs',
    listAgenda: 'Agenda',
    listServices: 'Prestations',
    listStaff: 'Equipe',
    listClients: 'Clients',
    emptyAgenda: 'Aucun rendez-vous a venir.',
    emptyServices: 'Aucune prestation au catalogue.',
    emptyStaff: 'Aucun collaborateur enregistre.',
    emptyClients: 'Aucun client enregistre.',
    actionAppointment: 'Nouveau rendez-vous',
    actionAppointmentDesc: 'Reserve un creneau pour un client existant.',
    actionClient: 'Nouveau client',
    actionClientDesc: 'Enregistre une fiche client (telephone ou email requis).',
    actionService: 'Nouvelle prestation',
    actionServiceDesc: 'Ajoute une prestation et son tarif au catalogue.',
    actionStaff: 'Nouveau collaborateur',
    actionStaffDesc: "Ajoute un membre de l'equipe du salon.",
    rowActionTransition: 'Faire avancer un rendez-vous',
    rowActionTransitionDesc: "Confirmer, pointer l'arrivee, terminer ou annuler.",
    fieldClient: 'Client',
    fieldService: 'Prestation',
    fieldStaff: 'Collaborateur',
    fieldStartsAt: 'Debut (AAAA-MM-JJ HH:MM)',
    fieldStartsAtHint: "Le creneau doit tomber dans les horaires d'ouverture du salon.",
    fieldNotes: 'Note',
    fieldFullName: 'Nom complet',
    fieldPhone: 'Telephone',
    fieldEmail: 'Email',
    fieldCode: 'Code',
    fieldName: 'Nom',
    fieldCategory: 'Categorie',
    fieldDuration: 'Duree (minutes)',
    fieldBuffer: 'Battement (minutes)',
    fieldPrice: 'Tarif',
    fieldRole: 'Role',
    fieldDisplayName: 'Nom affiche',
    fieldStatus: 'Nouveau statut',
    fieldCancellationReason: 'Motif (si annulation)',
    categoryHair: 'Coiffure',
    categoryBeauty: 'Beaute',
    categoryCare: 'Soin',
    categoryOther: 'Autre',
    roleManager: 'Direction',
    roleStylist: 'Coiffeur / coiffeuse',
    roleEsthetician: 'Estheticien(ne)',
    roleAssistant: 'Accueil / assistant',
    statusConfirmed: 'Confirme',
    statusCheckedIn: 'Arrive',
    statusCompleted: 'Termine',
    statusCancelled: 'Annule',
    statusNoShow: 'Absent (no-show)',
    createdAppointment: 'Rendez-vous cree.',
    createdClient: 'Client enregistre.',
    createdService: 'Prestation ajoutee.',
    createdStaff: 'Collaborateur ajoute.',
    transitionedAppointment: 'Rendez-vous mis a jour.',
  },
};

const EN_COPY: MobileExpoCopy = {
  common: {
    brand: 'Leopardo',
    loading: 'Loading…',
    retry: 'Retry',
    loadError: 'Unable to load data',
    sending: 'Sending…',
    cancel: 'Cancel',
    confirm: 'Confirm',
    validate: 'Submit',
    ok: 'OK',
    back: 'Back',
    unknown: 'unknown',
    action: 'Action',
    module: 'Module',
    hoursShort: (h, m) => (m > 0 ? `${h}h ${m}m` : `${h}h`),
    errorTimeout: 'The server took too long to respond. Check your connection.',
    errorUnreachable: (url) => `Unable to reach the server (${url}).`,
    errorHttp: (status) => `Error ${status}.`,
    errorUnexpected: 'An unexpected error occurred.',
    justNow: 'just now',
    minutesAgo: (m) => `${m} min ago`,
    hoursAgo: (h) => `${h} h ago`,
    daysAgo: (d) => `${d} d ago`,
    activityFallback: 'Activity',
    absenceTypeFallback: (id) => `Type #${id}`,
  },
  tabs: {
    home: 'Home',
    verticals: 'Business',
    attendance: 'Clock in',
    absences: 'Leaves',
    payroll: 'Payroll',
    profile: 'Account',
  },
  auth: {
    loginSubtitle: 'HR workspace — employee sign-in',
    emailLabel: 'Email address',
    emailPlaceholder: 'first.last@company.com',
    passwordLabel: 'Password',
    signIn: 'Sign in',
    loginHint:
      'Use your Leopardo credentials. If two-factor authentication is enabled on your account, you will be prompted for a code next.',
    twoFactorTitle: 'Two-step verification',
    twoFactorSubtitle: 'Enter the 6-digit code generated by your authenticator app.',
    twoFactorCodeLabel: 'Verification code',
    backToLogin: 'Back to sign in',
  },
  home: {
    greeting: (name) => `Hello, ${name}`,
    defaultRole: 'Employee',
    offline: 'Offline',
    today: 'Today',
    overtime: 'Overtime',
    estimate: 'Estimate',
    quickActions: 'Quick actions',
    punchTitle: 'Clock in',
    punchHint: 'Check in / out',
    absenceTitle: 'Leave',
    absenceHint: 'Request / view',
    payrollTitle: 'Payroll',
    payrollHint: 'Payslips & advances',
    tasksTitle: 'Tasks',
    tasksOpenCount: (count) => `${count} open`,
    teamOverview: 'Team overview',
    activeEmployees: 'Active employees',
    totalHint: (count) => `${count} total`,
    todayPunches: 'Today punches',
    pendingAbsences: 'Pending leaves',
    departments: 'Departments',
    seeTeam: 'View my team →',
    todayTasks: "Today's tasks",
    noOpenTasks: 'No open tasks',
    assignedTasksHint: 'Tasks assigned to you will appear here.',
    recentActivity: 'Recent activity',
    noRecentActivity: 'No recent activity',
  },
  attendance: {
    title: 'Attendance',
    punchFailedTitle: 'Punch failed',
    statusLabel: 'Status',
    checkedIn: 'Checked in',
    notCheckedIn: 'Not clocked in',
    sessionHint: (n) => `Check-in recorded · session ${n}`,
    noPunchToday: 'No check-in recorded today',
    punchOut: 'Clock out',
    punchIn: 'Clock in',
    todayHours: 'Today hours',
    overtime: 'Overtime',
    estimate: 'Estimate',
    todaySessions: "Today's sessions",
    noSessionsTitle: 'No sessions',
    noSessionsMessage: 'Clock in to start your workday.',
    lateMinutes: (m) => ` · ${m} min late`,
  },
  absences: {
    title: 'Leaves',
    subtitle: 'Time off and supporting docs',
    declareA11y: 'Request leave',
    leaveBalances: 'Leave balances',
    leaveFallback: 'Leave',
    entitledHint: (days) => `of ${days} d`,
    myRequests: 'My requests',
    emptyTitle: 'No leave requests',
    emptyMessage: 'Tap + to submit a leave request.',
    daysCount: (count) => `${count} day(s)`,
    rejectionReason: (reason) => `Rejection reason: ${reason}`,
    modalTitle: 'Request leave',
    typeIdLabel: 'Leave type (ID)',
    startDateLabel: 'Start date',
    endDateLabel: 'End date',
    reasonLabel: 'Reason (optional)',
    reasonPlaceholder: 'Specify reason',
    invalidTypeError: 'Leave type ID must be a valid number.',
    invalidDateFormat: 'Dates must use YYYY-MM-DD format.',
    endBeforeStartError: 'End date must be on or after start date.',
    submitRequest: 'Submit request',
    statuses: {
      pending: 'Pending',
      approved: 'Approved',
      rejected: 'Rejected',
    },
  },
  payroll: {
    title: 'Payroll',
    subtitle: 'Payslips & summary',
    lastNetPaid: 'Last net pay',
    grossPrefix: (formatted) => `gross ${formatted}`,
    noSlipAvailable: 'No payslip available',
    pendingAdvances: 'Pending advances',
    nextPayment: 'Next payout',
    payslipsSection: 'Payslips',
    emptyTitle: 'No payslips',
    emptyMessage: 'Your payslips will appear here once published.',
    grossLine: (formatted) => `Gross ${formatted}`,
  },
  advances: {
    title: 'Advances',
    subtitle: 'Salary advances',
    requestButton: 'Request',
    emptyTitle: 'No advances',
    emptyMessage: 'You have not requested a salary advance yet.',
    requestedOn: (date) => `Requested on ${date}`,
    remainingPrefix: (formatted) => `Remaining: ${formatted}`,
    monthlyPrefix: (formatted) => `Monthly deduction: ${formatted}`,
    modalTitle: 'Request an advance',
    amountLabel: 'Amount',
    reasonLabel: 'Reason (optional)',
    reasonPlaceholder: 'Specify reason',
    invalidAmount: 'Enter an amount greater than zero.',
    submitRequest: 'Submit request',
    statuses: {
      pending: 'Pending',
      manager_approved: 'Manager approved',
      approved: 'Approved',
      paid: 'Paid',
      rejected: 'Rejected',
      cancelled: 'Cancelled',
    },
  },
  tasks: {
    title: 'Tasks',
    subtitle: (open, done) => `${open} open · ${done} done`,
    emptyTitle: 'No tasks today',
    emptyMessage: 'Tasks assigned to you will appear here.',
    completeErrorTitle: 'Unable to complete task',
    completeA11y: (title) => `Complete ${title}`,
  },
  schedules: {
    title: 'Schedules',
    subtitle: 'Work hours',
    emptyTitle: 'No schedule',
    emptyMessage: 'Work schedules configured by your company will appear here.',
    breakMinutes: (min) => `Break ${min} min`,
    noBreak: 'No break',
    lateTolerance: (min) => ` · Grace ${min} min`,
  },
  team: {
    title: 'Team',
    subtitle: (count) => `${count} team member(s)`,
    searchPlaceholder: 'Search team member',
    emptyTitle: 'No team members',
    emptySearchMessage: 'No results match your search.',
    emptyTeamMessage: 'Your team directory is empty.',
    matriculePrefix: (id) => `ID ${id}`,
  },
  notifications: {
    title: 'Notifications',
    unreadCount: (count) => `${count} unread`,
    allCaughtUp: 'All caught up',
    markAllRead: 'Mark all read',
    emptyTitle: 'No notifications',
    emptyMessage: 'Your alerts and reminders will appear here.',
    fallbackTitle: 'Notification',
    unreadSuffix: ' — unread',
  },
  profile: {
    title: 'My account',
    subtitle: 'Profile and settings',
    signOutTitle: 'Sign out',
    signOutConfirm: 'Are you sure you want to sign out?',
    signOutButton: 'Sign out',
    matricule: 'Employee ID',
    email: 'Email',
    phone: 'Phone',
    role: 'Role',
    department: 'Department',
    site: 'Location',
    hireDate: 'Hire date',
    schedule: 'Schedule',
    shortcuts: 'Shortcuts',
    mySchedules: 'My schedules',
    myAdvances: 'My advances',
    notifications: 'Notifications',
    modulesPlan: 'Modules & plan',
    appSection: 'Application',
    version: 'Version',
    apiLabel: 'API',
  },
  modules: {
    myBusinessTitle: 'My business',
    activeVerticalsCount: (count) => `${count} active vertical(s)`,
    noActiveVertical: 'No active vertical',
    noActiveVerticalMessage:
      'Business modules appear here as soon as a solution is enabled on your workspace.',
    coreSection: 'Core',
    platformSection: 'Platform',
    trialBadge: 'trial',
    planTitle: 'Modules & plan',
    planSubtitle: (enabled, locked) => `${enabled} active · ${locked} locked`,
    verticalsLabel: 'Verticals',
    activeModulesLabel: 'Active modules',
    lockedLabel: 'Locked',
    activeModulesSection: 'Active modules',
    lockedModulesSection: 'Locked modules',
    lockedHint:
      'A locked module is either not enabled for your workspace or requires higher role permissions.',
    reasonRoleLocked: 'role restricted',
    reasonFeatureLocked: 'disabled',
    reasonTrial: 'trial',
    reasonActive: 'active',
    preparingTitle: 'Module in preparation',
    preparingText: (label) =>
      `${label} does not have a dedicated mobile screen yet. It remains available on the web app.`,
    defaultModuleLabel: 'This module',
    actionsTitle: 'Actions',
    kpiErrorPrefix: (err) => `KPIs unavailable: ${err}`,
    emptyListDefault: 'No items',
    targetItemSection: 'Target item',
    emptyTargets: 'No item available for this action.',
    requiredFieldPrefix: (label) => `Required field: ${label}`,
    loadingOptions: 'Loading options…',
    noOptionsAvailable: 'No options available.',
    successTitle: 'Success',
    confirmIrreversibleTitle: 'Confirm',
    confirmIrreversibleBody: 'This operation is irreversible. Do you want to continue?',
  },
  production: {
    title: 'Production',
    subtitle: 'My orders, tasks, and progress',
    declareFailed: 'Unable to declare producer role',
    taskFailed: 'Task not completed',
    notProducerTitle: 'You are not a producer yet',
    notProducerBody:
      'Register as a producer to receive workshop production orders and manage assigned tasks.',
    becomeProducer: 'Become a producer',
    emptyTitle: 'No production orders',
    emptyMessage: 'Orders created by an authorized teammate will appear here.',
    progressLabel: (p, d, t) => `${p}% · ${d}/${t} required tasks`,
    materialsMissing: 'Materials missing — production cannot start.',
    myTasksTitle: 'My pending tasks',
    requiredTag: ' · required',
    completeButton: 'Complete',
    noTaskOnOrder: 'No task assigned to you on this order.',
  },
  salon: {
    title: 'Hair salon',
    subtitle: 'Diary, treatments, team and clients',
    note: 'The salon needs the SalonManager solution enabled; otherwise the server answers 403 and this screen says so.',
    kpiTodayAppointments: "Today's appointments",
    kpiExpectedRevenue: "Expected revenue today",
    kpiMonthRevenue: 'Revenue this month',
    kpiActiveClients: 'Active clients',
    listAgenda: 'Diary',
    listServices: 'Treatments',
    listStaff: 'Team',
    listClients: 'Clients',
    emptyAgenda: 'No upcoming appointment.',
    emptyServices: 'No treatment in the catalogue.',
    emptyStaff: 'No team member recorded.',
    emptyClients: 'No client recorded.',
    actionAppointment: 'New appointment',
    actionAppointmentDesc: 'Books a slot for an existing client.',
    actionClient: 'New client',
    actionClientDesc: 'Records a client file (phone or email required).',
    actionService: 'New treatment',
    actionServiceDesc: 'Adds a treatment and its price to the catalogue.',
    actionStaff: 'New team member',
    actionStaffDesc: 'Adds a member to the salon team.',
    rowActionTransition: 'Move an appointment forward',
    rowActionTransitionDesc: 'Confirm, check in, complete or cancel.',
    fieldClient: 'Client',
    fieldService: 'Treatment',
    fieldStaff: 'Team member',
    fieldStartsAt: 'Start (YYYY-MM-DD HH:MM)',
    fieldStartsAtHint: 'The slot must fall inside the salon opening hours.',
    fieldNotes: 'Note',
    fieldFullName: 'Full name',
    fieldPhone: 'Phone',
    fieldEmail: 'Email',
    fieldCode: 'Code',
    fieldName: 'Name',
    fieldCategory: 'Category',
    fieldDuration: 'Duration (minutes)',
    fieldBuffer: 'Buffer (minutes)',
    fieldPrice: 'Price',
    fieldRole: 'Role',
    fieldDisplayName: 'Display name',
    fieldStatus: 'New status',
    fieldCancellationReason: 'Reason (if cancelled)',
    categoryHair: 'Hair',
    categoryBeauty: 'Beauty',
    categoryCare: 'Care',
    categoryOther: 'Other',
    roleManager: 'Management',
    roleStylist: 'Stylist',
    roleEsthetician: 'Beautician',
    roleAssistant: 'Front desk / assistant',
    statusConfirmed: 'Confirmed',
    statusCheckedIn: 'Checked in',
    statusCompleted: 'Completed',
    statusCancelled: 'Cancelled',
    statusNoShow: 'No-show',
    createdAppointment: 'Appointment booked.',
    createdClient: 'Client recorded.',
    createdService: 'Treatment added.',
    createdStaff: 'Team member added.',
    transitionedAppointment: 'Appointment updated.',
  },
};

const TR_COPY: MobileExpoCopy = {
  common: {
    brand: 'Leopardo',
    loading: 'Yükleniyor…',
    retry: 'Yeniden dene',
    loadError: 'Veriler yüklenemedi',
    sending: 'Gönderiliyor…',
    cancel: 'İptal',
    confirm: 'Onayla',
    validate: 'Gönder',
    ok: 'Tamam',
    back: 'Geri',
    unknown: 'bilinmiyor',
    action: 'İşlem',
    module: 'Modül',
    hoursShort: (h, m) => (m > 0 ? `${h} sa ${m} dk` : `${h} sa`),
    errorTimeout: 'Sunucu yanıt vermekte gecikti. Bağlantınızı kontrol edin.',
    errorUnreachable: (url) => `Sunucuya ulaşılamıyor (${url}).`,
    errorHttp: (status) => `Hata ${status}.`,
    errorUnexpected: 'Beklenmeyen bir hata oluştu.',
    justNow: 'az önce',
    minutesAgo: (m) => `${m} dk önce`,
    hoursAgo: (h) => `${h} sa önce`,
    daysAgo: (d) => `${d} g önce`,
    activityFallback: 'Etkinlik',
    absenceTypeFallback: (id) => `Tür #${id}`,
  },
  tabs: {
    home: 'Ana Sayfa',
    verticals: 'İşletme',
    attendance: 'Giriş/Çıkış',
    absences: 'İzinler',
    payroll: 'Bordro',
    profile: 'Hesap',
  },
  auth: {
    loginSubtitle: 'İK alanı — çalışan girişi',
    emailLabel: 'E-posta adresi',
    emailPlaceholder: 'ad.soyad@sirket.com',
    passwordLabel: 'Parola',
    signIn: 'Giriş yap',
    loginHint:
      'Leopardo bilgilerinizi kullanın. İki adımlı doğrulama aktifse bir sonraki adımda kod istenecektir.',
    twoFactorTitle: 'İki adımlı doğrulama',
    twoFactorSubtitle: 'Doğrulama uygulamanızın ürettiği 6 haneli kodu girin.',
    twoFactorCodeLabel: 'Doğrulama kodu',
    backToLogin: 'Girişe dön',
  },
  home: {
    greeting: (name) => `Merhaba, ${name}`,
    defaultRole: 'Çalışan',
    offline: 'Çevrimdışı',
    today: 'Bugün',
    overtime: 'Fazla mesai',
    estimate: 'Tahmin',
    quickActions: 'Hızlı işlemler',
    punchTitle: 'Giriş/Çıkış',
    punchHint: 'Giriş / çıkış kaydet',
    absenceTitle: 'İzin',
    absenceHint: 'Talep et / görüntüle',
    payrollTitle: 'Bordro',
    payrollHint: 'Bordrolar ve avanslar',
    tasksTitle: 'Görevler',
    tasksOpenCount: (count) => `${count} açık`,
    teamOverview: 'Ekip görünümü',
    activeEmployees: 'Aktif çalışanlar',
    totalHint: (count) => `Toplam ${count}`,
    todayPunches: 'Bugünkü kayıtlar',
    pendingAbsences: 'Bekleyen izinler',
    departments: 'Departmanlar',
    seeTeam: 'Ekibimi gör →',
    todayTasks: 'Bugünkü görevler',
    noOpenTasks: 'Açık görev yok',
    assignedTasksHint: 'Size atanan görevler burada görünecektir.',
    recentActivity: 'Son etkinlikler',
    noRecentActivity: 'Son etkinlik yok',
  },
  attendance: {
    title: 'Devam Takibi',
    punchFailedTitle: 'Kayıt başarısız',
    statusLabel: 'Durum',
    checkedIn: 'Mesai içinde',
    notCheckedIn: 'Kayıt yapılmadı',
    sessionHint: (n) => `Giriş kaydedildi · oturum ${n}`,
    noPunchToday: 'Bugün giriş kaydı yok',
    punchOut: 'Çıkış yap',
    punchIn: 'Giriş yap',
    todayHours: 'Bugünkü saat',
    overtime: 'Fazla mesai',
    estimate: 'Tahmin',
    todaySessions: 'Bugünkü oturumlar',
    noSessionsTitle: 'Oturum yok',
    noSessionsMessage: 'Güne başlamak için giriş kaydı yapın.',
    lateMinutes: (m) => ` · ${m} dk geç`,
  },
  absences: {
    title: 'İzinler',
    subtitle: 'İzinler ve belgeler',
    declareA11y: 'İzin bildir',
    leaveBalances: 'İzin bakiyeleri',
    leaveFallback: 'İzin',
    entitledHint: (days) => `/ ${days} gün`,
    myRequests: 'Taleplerim',
    emptyTitle: 'İzin talebi yok',
    emptyMessage: 'İzin bildirmek için + simgesine dokunun.',
    daysCount: (count) => `${count} gün`,
    rejectionReason: (reason) => `Ret gerekçesi: ${reason}`,
    modalTitle: 'İzin talebi oluştur',
    typeIdLabel: 'İzin türü (ID)',
    startDateLabel: 'Başlangıç tarihi',
    endDateLabel: 'Bitiş tarihi',
    reasonLabel: 'Gerekçe (isteğe bağlı)',
    reasonPlaceholder: 'Gerekçeyi belirtin',
    invalidTypeError: 'İzin türü kimliği geçerli bir sayı olmalıdır.',
    invalidDateFormat: 'Tarihler YYYY-AA-GG biçiminde olmalıdır.',
    endBeforeStartError: 'Bitiş tarihi başlangıç tarihinden sonra olmalıdır.',
    submitRequest: 'Talebi gönder',
    statuses: {
      pending: 'Beklemede',
      approved: 'Onaylandı',
      rejected: 'Reddedildi',
    },
  },
  payroll: {
    title: 'Bordro',
    subtitle: 'Bordrolar ve özet',
    lastNetPaid: 'Son net ödeme',
    grossPrefix: (formatted) => `brüt ${formatted}`,
    noSlipAvailable: 'Kullanılabilir bordro yok',
    pendingAdvances: 'Bekleyen avanslar',
    nextPayment: 'Sonraki ödeme',
    payslipsSection: 'Maaş bordroları',
    emptyTitle: 'Bordro yok',
    emptyMessage: 'Bordrolarınız yayınlandığında burada görünecektir.',
    grossLine: (formatted) => `Brüt ${formatted}`,
  },
  advances: {
    title: 'Avanslar',
    subtitle: 'Maaş avansları',
    requestButton: 'Talep et',
    emptyTitle: 'Avans yok',
    emptyMessage: 'Henüz maaş avansı talep etmediniz.',
    requestedOn: (date) => `Talep: ${date}`,
    remainingPrefix: (formatted) => `Kalan: ${formatted}`,
    monthlyPrefix: (formatted) => `Aylık kesinti: ${formatted}`,
    modalTitle: 'Avans talep et',
    amountLabel: 'Tutar',
    reasonLabel: 'Gerekçe (isteğe bağlı)',
    reasonPlaceholder: 'Gerekçeyi belirtin',
    invalidAmount: 'Sıfırdan büyük bir tutar girin.',
    submitRequest: 'Talebi gönder',
    statuses: {
      pending: 'Beklemede',
      manager_approved: 'Yönetici onaylı',
      approved: 'Onaylandı',
      paid: 'Ödendi',
      rejected: 'Reddedildi',
      cancelled: 'İptal edildi',
    },
  },
  tasks: {
    title: 'Görevler',
    subtitle: (open, done) => `${open} açık · ${done} tamamlandı`,
    emptyTitle: 'Bugün görev yok',
    emptyMessage: 'Size atanan görevler burada görünecektir.',
    completeErrorTitle: 'Görev tamamlanamadı',
    completeA11y: (title) => `${title} tamamla`,
  },
  schedules: {
    title: 'Vardiyalar',
    subtitle: 'Çalışma saatleri',
    emptyTitle: 'Vardiya yok',
    emptyMessage: 'Şirketinizin tanımladığı çalışma saatleri burada görünecektir.',
    breakMinutes: (min) => `Mola ${min} dk`,
    noBreak: 'Molasız',
    lateTolerance: (min) => ` · Tolerans ${min} dk`,
  },
  team: {
    title: 'Ekip',
    subtitle: (count) => `${count} ekip üyesi`,
    searchPlaceholder: 'Çalışan ara',
    emptyTitle: 'Çalışan yok',
    emptySearchMessage: 'Aramanızla eşleşen sonuç yok.',
    emptyTeamMessage: 'Ekip listeniz boş.',
    matriculePrefix: (id) => `Sicil ${id}`,
  },
  notifications: {
    title: 'Bildirimler',
    unreadCount: (count) => `${count} okunmamış`,
    allCaughtUp: 'Tümü güncel',
    markAllRead: 'Tümünü oku',
    emptyTitle: 'Bildirim yok',
    emptyMessage: 'Uyarı ve hatırlatmalarınız burada görünecektir.',
    fallbackTitle: 'Bildirim',
    unreadSuffix: ' — okunmamış',
  },
  profile: {
    title: 'Hesabım',
    subtitle: 'Profil ve ayarlar',
    signOutTitle: 'Çıkış yap',
    signOutConfirm: 'Çıkış yapmak istediğinizden emin misiniz?',
    signOutButton: 'Çıkış yap',
    matricule: 'Sicil no',
    email: 'E-posta',
    phone: 'Telefon',
    role: 'Görev',
    department: 'Departman',
    site: 'Lokasyon',
    hireDate: 'İşe giriş',
    schedule: 'Vardiya',
    shortcuts: 'Kısayollar',
    mySchedules: 'Vardiyalarım',
    myAdvances: 'Avanslarım',
    notifications: 'Bildirimler',
    modulesPlan: 'Modüller ve plan',
    appSection: 'Uygulama',
    version: 'Sürüm',
    apiLabel: 'API',
  },
  modules: {
    myBusinessTitle: 'İşletmem',
    activeVerticalsCount: (count) => `${count} aktif dikey`,
    noActiveVertical: 'Aktif dikey yok',
    noActiveVerticalMessage:
      'Çalışma alanınızda bir çözüm etkinleştirildiğinde iş modülleri burada görünür.',
    coreSection: 'Temel',
    platformSection: 'Platform',
    trialBadge: 'deneme',
    planTitle: 'Modüller ve plan',
    planSubtitle: (enabled, locked) => `${enabled} aktif · ${locked} kilitli`,
    verticalsLabel: 'Dikeyler',
    activeModulesLabel: 'Aktif modüller',
    lockedLabel: 'Kilitli',
    activeModulesSection: 'Aktif modüller',
    lockedModulesSection: 'Kilitli modüller',
    lockedHint:
      'Kilitli bir modül çalışma alanınızda etkin değildir veya rolünüz erişime izin vermiyordur.',
    reasonRoleLocked: 'yetki yetersiz',
    reasonFeatureLocked: 'etkin değil',
    reasonTrial: 'deneme',
    reasonActive: 'aktif',
    preparingTitle: 'Modül hazırlanıyor',
    preparingText: (label) =>
      `${label} henüz özel bir mobil ekrana sahip değil. Web uygulamasından erişilebilir.`,
    defaultModuleLabel: 'Bu modül',
    actionsTitle: 'İşlemler',
    kpiErrorPrefix: (err) => `Göstergeler kullanılamıyor: ${err}`,
    emptyListDefault: 'Kayıt yok',
    targetItemSection: 'İlgili kayıt',
    emptyTargets: 'Bu işlem için kullanılabilir kayıt yok.',
    requiredFieldPrefix: (label) => `Zorunlu alan: ${label}`,
    loadingOptions: 'Seçenekler yükleniyor…',
    noOptionsAvailable: 'Seçenek yok.',
    successTitle: 'Başarılı',
    confirmIrreversibleTitle: 'Onayla',
    confirmIrreversibleBody: 'Bu işlem geri alınamaz. Devam etmek istiyor musunuz?',
  },
  production: {
    title: 'Üretim',
    subtitle: 'Emirlerim, görevlerim ve ilerleme',
    declareFailed: 'Tanımlama başarısız',
    taskFailed: 'Görev tamamlanamadı',
    notProducerTitle: 'Henüz üretici değilsiniz',
    notProducerBody:
      'Atölyenizin üretim emirlerini almak ve görevlerinizi yönetmek için kendinizi üretici olarak tanımlayın.',
    becomeProducer: 'Üretici ol',
    emptyTitle: 'Üretim emri yok',
    emptyMessage: 'Yetkili bir ekip üyesi tarafından oluşturulan emirler burada görünecektir.',
    progressLabel: (p, d, t) => `${p}% · ${d}/${t} zorunlu görev`,
    materialsMissing: 'Malzeme eksik — üretim başlatılamaz.',
    myTasksTitle: 'Yapılacak görevlerim',
    requiredTag: ' · zorunlu',
    completeButton: 'Tamamla',
    noTaskOnOrder: 'Bu emirde size atanmış görev yok.',
  },
  salon: {
    title: 'Kuafor salonu',
    subtitle: 'Randevu defteri, hizmetler, ekip ve musteriler',
    note: 'Salonda SalonManager cozumunun etkin olmasi gerekir; aksi halde sunucu 403 doner ve bu ekran bunu belirtir.',
    kpiTodayAppointments: 'Bugunku randevular',
    kpiExpectedRevenue: 'Bugun beklenen ciro',
    kpiMonthRevenue: 'Bu ayin cirosu',
    kpiActiveClients: 'Aktif musteriler',
    listAgenda: 'Randevu defteri',
    listServices: 'Hizmetler',
    listStaff: 'Ekip',
    listClients: 'Musteriler',
    emptyAgenda: 'Yaklasan randevu yok.',
    emptyServices: 'Katalogda hizmet yok.',
    emptyStaff: 'Kayitli ekip uyesi yok.',
    emptyClients: 'Kayitli musteri yok.',
    actionAppointment: 'Yeni randevu',
    actionAppointmentDesc: 'Mevcut bir musteri icin saat ayirir.',
    actionClient: 'Yeni musteri',
    actionClientDesc: 'Musteri karti olusturur (telefon veya e-posta gerekir).',
    actionService: 'Yeni hizmet',
    actionServiceDesc: 'Kataloga hizmet ve fiyatini ekler.',
    actionStaff: 'Yeni ekip uyesi',
    actionStaffDesc: 'Salon ekibine bir uye ekler.',
    rowActionTransition: 'Randevuyu ilerlet',
    rowActionTransitionDesc: 'Onayla, gelisi isaretle, tamamla veya iptal et.',
    fieldClient: 'Musteri',
    fieldService: 'Hizmet',
    fieldStaff: 'Ekip uyesi',
    fieldStartsAt: 'Baslangic (YYYY-AA-GG SS:DD)',
    fieldStartsAtHint: 'Saat, salonun calisma saatleri icinde olmalidir.',
    fieldNotes: 'Not',
    fieldFullName: 'Ad soyad',
    fieldPhone: 'Telefon',
    fieldEmail: 'E-posta',
    fieldCode: 'Kod',
    fieldName: 'Ad',
    fieldCategory: 'Kategori',
    fieldDuration: 'Sure (dakika)',
    fieldBuffer: 'Ara sure (dakika)',
    fieldPrice: 'Fiyat',
    fieldRole: 'Gorev',
    fieldDisplayName: 'Gorunen ad',
    fieldStatus: 'Yeni durum',
    fieldCancellationReason: 'Gerekce (iptal ise)',
    categoryHair: 'Sac',
    categoryBeauty: 'Guzellik',
    categoryCare: 'Bakim',
    categoryOther: 'Diger',
    roleManager: 'Yonetim',
    roleStylist: 'Kuafor',
    roleEsthetician: 'Estetisyen',
    roleAssistant: 'Resepsiyon / asistan',
    statusConfirmed: 'Onaylandi',
    statusCheckedIn: 'Geldi',
    statusCompleted: 'Tamamlandi',
    statusCancelled: 'Iptal edildi',
    statusNoShow: 'Gelmedi',
    createdAppointment: 'Randevu olusturuldu.',
    createdClient: 'Musteri kaydedildi.',
    createdService: 'Hizmet eklendi.',
    createdStaff: 'Ekip uyesi eklendi.',
    transitionedAppointment: 'Randevu guncellendi.',
  },
};

const AR_COPY: MobileExpoCopy = {
  common: {
    brand: 'Leopardo',
    loading: 'جارٍ التحميل…',
    retry: 'إعادة المحاولة',
    loadError: 'تعذر تحميل البيانات',
    sending: 'جارٍ الإرسال…',
    cancel: 'إلغاء',
    confirm: 'تأكيد',
    validate: 'إرسال',
    ok: 'حسناً',
    back: 'رجوع',
    unknown: 'غير معروف',
    action: 'إجراء',
    module: 'وحدة',
    hoursShort: (h, m) => (m > 0 ? `${h} س ${m} د` : `${h} س`),
    errorTimeout: 'استغرق الخادم وقتاً طويلاً للرد. تحقق من اتصالك.',
    errorUnreachable: (url) => `تعذر الاتصال بالخادم (${url}).`,
    errorHttp: (status) => `خطأ ${status}.`,
    errorUnexpected: 'حدث خطأ غير متوقع.',
    justNow: 'الآن',
    minutesAgo: (m) => `منذ ${m} د`,
    hoursAgo: (h) => `منذ ${h} س`,
    daysAgo: (d) => `منذ ${d} ي`,
    activityFallback: 'نشاط',
    absenceTypeFallback: (id) => `النوع #${id}`,
  },
  tabs: {
    home: 'الرئيسية',
    verticals: 'النشاط',
    attendance: 'الحضور',
    absences: 'العطل',
    payroll: 'الرواتب',
    profile: 'الحساب',
  },
  auth: {
    loginSubtitle: 'فضاء الموارد البشرية — تسجيل دخول الموظف',
    emailLabel: 'البريد الإلكتروني',
    emailPlaceholder: 'name@company.com',
    passwordLabel: 'كلمة المرور',
    signIn: 'تسجيل الدخول',
    loginHint:
      'استخدم بيانات Leopardo الخاصة بك. إذا كان التحقق الثنائي مفعلاً، فسيُطلب منك الرمز في الخطوة التالية.',
    twoFactorTitle: 'التحقق بخطوتين',
    twoFactorSubtitle: 'أدخل الرمز المكون من 6 أرقام من تطبيق المصادقة الخاص بك.',
    twoFactorCodeLabel: 'رمز التحقق',
    backToLogin: 'العودة إلى تسجيل الدخول',
  },
  home: {
    greeting: (name) => `مرحباً، ${name}`,
    defaultRole: 'موظف',
    offline: 'غير متصل',
    today: 'اليوم',
    overtime: 'ساعات إضافية',
    estimate: 'التقدير',
    quickActions: 'إجراءات سريعة',
    punchTitle: 'تسجيل الحضور',
    punchHint: 'دخول / خروج',
    absenceTitle: 'إجازة',
    absenceHint: 'تقديم / متابعة',
    payrollTitle: 'الراتب',
    payrollHint: 'كشوفات وسلف',
    tasksTitle: 'المهام',
    tasksOpenCount: (count) => `${count} قيد التنفيذ`,
    teamOverview: 'نظرة على الفريق',
    activeEmployees: 'موظفون نشطون',
    totalHint: (count) => `${count} إجمالاً`,
    todayPunches: 'تسجيلات اليوم',
    pendingAbsences: 'إجازات قيد الانتظار',
    departments: 'الأقسام',
    seeTeam: 'عرض فريقي ←',
    todayTasks: 'مهام اليوم',
    noOpenTasks: 'لا توجد مهام قيد التنفيذ',
    assignedTasksHint: 'ستظهر هنا المهام المسندة إليك.',
    recentActivity: 'النشاط الأخير',
    noRecentActivity: 'لا يوجد نشاط أخير',
  },
  attendance: {
    title: 'الحضور',
    punchFailedTitle: 'تعذر تسجيل الحضور',
    statusLabel: 'الحالة',
    checkedIn: 'في الخدمة',
    notCheckedIn: 'غير مسجل',
    sessionHint: (n) => `تم تسجيل الدخول · الفترة ${n}`,
    noPunchToday: 'لم يُسجل حضور اليوم',
    punchOut: 'تسجيل الخروج',
    punchIn: 'تسجيل الدخول',
    todayHours: 'ساعات اليوم',
    overtime: 'ساعات إضافية',
    estimate: 'التقدير',
    todaySessions: 'جلسات اليوم',
    noSessionsTitle: 'لا توجد جلسات',
    noSessionsMessage: 'سجّل دخولك لبدء يوم العمل.',
    lateMinutes: (m) => ` · تأخير ${m} د`,
  },
  absences: {
    title: 'الإجازات',
    subtitle: 'العطل والمبررات',
    declareA11y: 'تقديم طلب إجازة',
    leaveBalances: 'أرصدة الإجازات',
    leaveFallback: 'إجازة',
    entitledHint: (days) => `من أصل ${days} ي`,
    myRequests: 'طلباتي',
    emptyTitle: 'لا توجد طلبات إجازة',
    emptyMessage: 'اضغط على + لتقديم طلب إجازة.',
    daysCount: (count) => `${count} يوم`,
    rejectionReason: (reason) => `سبب الرفض: ${reason}`,
    modalTitle: 'تقديم طلب إجازة',
    typeIdLabel: 'نوع الإجازة (المعرف)',
    startDateLabel: 'تاريخ البداية',
    endDateLabel: 'تاريخ النهاية',
    reasonLabel: 'السبب (اختياري)',
    reasonPlaceholder: 'وضح السبب',
    invalidTypeError: 'يجب أن يكون معرف نوع الإجازة رقماً صحيحاً.',
    invalidDateFormat: 'يجب أن تكون التواريخ بصيغة YYYY-MM-DD.',
    endBeforeStartError: 'يجب أن يكون تاريخ النهاية بعد تاريخ البداية.',
    submitRequest: 'إرسال الطلب',
    statuses: {
      pending: 'قيد الانتظار',
      approved: 'مقبولة',
      rejected: 'مرفوضة',
    },
  },
  payroll: {
    title: 'الرواتب',
    subtitle: 'كشوفات الراتب والملخص',
    lastNetPaid: 'آخر صافي مدفوع',
    grossPrefix: (formatted) => `إجمالي ${formatted}`,
    noSlipAvailable: 'لا يتوفر كشف راتب',
    pendingAdvances: 'السلف الجارية',
    nextPayment: 'الدفعة القادمة',
    payslipsSection: 'كشوفات الراتب',
    emptyTitle: 'لا توجد كشوفات',
    emptyMessage: 'ستظهر كشوفات راتبك هنا فور نشرها.',
    grossLine: (formatted) => `الإجمالي ${formatted}`,
  },
  advances: {
    title: 'السلف',
    subtitle: 'سلف على الراتب',
    requestButton: 'طلب',
    emptyTitle: 'لا توجد سلف',
    emptyMessage: 'لم تطلب أي سلفة على الراتب بعد.',
    requestedOn: (date) => `طلب بتاريخ ${date}`,
    remainingPrefix: (formatted) => `المتبقي للسداد: ${formatted}`,
    monthlyPrefix: (formatted) => `الاقتطاع الشهري: ${formatted}`,
    modalTitle: 'طلب سلفة',
    amountLabel: 'المبلغ',
    reasonLabel: 'السبب (اختياري)',
    reasonPlaceholder: 'وضح السبب',
    invalidAmount: 'أدخل مبلغاً أكبر من الصفر.',
    submitRequest: 'إرسال الطلب',
    statuses: {
      pending: 'قيد الانتظار',
      manager_approved: 'موافقة المدير',
      approved: 'مقبولة',
      paid: 'مدفوعة',
      rejected: 'مرفوضة',
      cancelled: 'ملغاة',
    },
  },
  tasks: {
    title: 'المهام',
    subtitle: (open, done) => `${open} قيد التنفيذ · ${done} مكتملة`,
    emptyTitle: 'لا توجد مهام اليوم',
    emptyMessage: 'ستظهر هنا المهام المسندة إليك.',
    completeErrorTitle: 'تعذر إنهاء المهمة',
    completeA11y: (title) => `إنهاء ${title}`,
  },
  schedules: {
    title: 'الجداول',
    subtitle: 'ساعات العمل',
    emptyTitle: 'لا يوجد جدول',
    emptyMessage: 'ستظهر هنا جداول العمل المضبوطة من شركتك.',
    breakMinutes: (min) => `استراحة ${min} د`,
    noBreak: 'بدون استراحة',
    lateTolerance: (min) => ` · سماح ${min} د`,
  },
  team: {
    title: 'الفريق',
    subtitle: (count) => `${count} عضو`,
    searchPlaceholder: 'ابحث عن موظف',
    emptyTitle: 'لا يوجد موظفون',
    emptySearchMessage: 'لا توجد نتائج مطابقة لبحثك.',
    emptyTeamMessage: 'قائمة فريقك فارغة.',
    matriculePrefix: (id) => `الرقم الوظيفي ${id}`,
  },
  notifications: {
    title: 'الإشعارات',
    unreadCount: (count) => `${count} غير مقروءة`,
    allCaughtUp: 'الكل محدث',
    markAllRead: 'تحديد الكل كمقروء',
    emptyTitle: 'لا توجد إشعارات',
    emptyMessage: 'ستظهر هنا تنبيهاتك وتذكيراتك.',
    fallbackTitle: 'إشعار',
    unreadSuffix: ' — غير مقروء',
  },
  profile: {
    title: 'حسابي',
    subtitle: 'الملف والإعدادات',
    signOutTitle: 'تسجيل الخروج',
    signOutConfirm: 'هل تريد حقاً تسجيل الخروج؟',
    signOutButton: 'تسجيل الخروج',
    matricule: 'الرقم الوظيفي',
    email: 'البريد الإلكتروني',
    phone: 'الهاتف',
    role: 'المنصب',
    department: 'القسم',
    site: 'الموقع',
    hireDate: 'تاريخ التوظيف',
    schedule: 'الجدول',
    shortcuts: 'اختصارات',
    mySchedules: 'جداول عملي',
    myAdvances: 'سلفي',
    notifications: 'الإشعارات',
    modulesPlan: 'الوحدات والخطة',
    appSection: 'التطبيق',
    version: 'الإصدار',
    apiLabel: 'API',
  },
  modules: {
    myBusinessTitle: 'نشاطي',
    activeVerticalsCount: (count) => `${count} نشاط مفعّل`,
    noActiveVertical: 'لا يوجد نشاط مفعّل',
    noActiveVerticalMessage:
      'تظهر وحدات النشاط هنا بمجرد تفعيل حل على مساحة عملك.',
    coreSection: 'الأساس',
    platformSection: 'المنصة',
    trialBadge: 'تجريبي',
    planTitle: 'الوحدات والخطة',
    planSubtitle: (enabled, locked) => `${enabled} مفعّلة · ${locked} مقفلة`,
    verticalsLabel: 'الأنشطة',
    activeModulesLabel: 'وحدات مفعّلة',
    lockedLabel: 'مقفلة',
    activeModulesSection: 'الوحدات المفعّلة',
    lockedModulesSection: 'الوحدات المقفلة',
    lockedHint: 'الوحدة المقفلة غير مفعّلة في مساحتك أو لا يسمح دورك بالوصول إليها.',
    reasonRoleLocked: 'صلاحية غير كافية',
    reasonFeatureLocked: 'غير مفعّل',
    reasonTrial: 'تجريبي',
    reasonActive: 'نشط',
    preparingTitle: 'الوحدة قيد الإعداد',
    preparingText: (label) => `${label} لا تملك شاشة جوال مخصصة بعد. تبقى متاحة على تطبيق الويب.`,
    defaultModuleLabel: 'هذه الوحدة',
    actionsTitle: 'إجراءات',
    kpiErrorPrefix: (err) => `المؤشرات غير متاحة: ${err}`,
    emptyListDefault: 'لا توجد عناصر',
    targetItemSection: 'العنصر المعني',
    emptyTargets: 'لا يوجد عنصر متاح لهذا الإجراء.',
    requiredFieldPrefix: (label) => `حقل مطلوب: ${label}`,
    loadingOptions: 'جارٍ تحميل الخيارات…',
    noOptionsAvailable: 'لا توجد خيارات متاحة.',
    successTitle: 'تم بنجاح',
    confirmIrreversibleTitle: 'تأكيد',
    confirmIrreversibleBody: 'هذه العملية غير قابلة للتراجع. هل تريد المتابعة؟',
  },
  production: {
    title: 'الإنتاج',
    subtitle: 'أوامري، مهامي، والتقدم',
    declareFailed: 'تعذر التسجيل كمنتج',
    taskFailed: 'لم تكتمل المهمة',
    notProducerTitle: 'أنت لست منتجاً بعد',
    notProducerBody: 'سجّل كمنتج لاستلام أوامر إنتاج ورشتك وإدارة مهامك.',
    becomeProducer: 'التسجيل كمنتج',
    emptyTitle: 'لا توجد أوامر إنتاج',
    emptyMessage: 'ستظهر هنا الأوامر التي ينشئها زميل مخول.',
    progressLabel: (p, d, t) => `${p}% · ${d}/${t} مهام إلزامية`,
    materialsMissing: 'المواد ناقصة — لا يمكن بدء الإنتاج.',
    myTasksTitle: 'مهامي المطلوبة',
    requiredTag: ' · إلزامية',
    completeButton: 'إنهاء',
    noTaskOnOrder: 'لا توجد مهمة مسندة إليك في هذا الأمر.',
  },
  salon: {
    title: 'صالون الحلاقة',
    subtitle: 'جدول المواعيد والخدمات والفريق والعملاء',
    note: 'يجب تفعيل حل SalonManager للصالون، وإلا يرد الخادم بالرمز 403 وهذه الشاشة توضح ذلك.',
    kpiTodayAppointments: 'مواعيد اليوم',
    kpiExpectedRevenue: 'الإيراد المتوقع اليوم',
    kpiMonthRevenue: 'إيراد الشهر',
    kpiActiveClients: 'العملاء النشطون',
    listAgenda: 'جدول المواعيد',
    listServices: 'الخدمات',
    listStaff: 'الفريق',
    listClients: 'العملاء',
    emptyAgenda: 'لا يوجد موعد قادم.',
    emptyServices: 'لا توجد خدمة في الكتالوج.',
    emptyStaff: 'لا يوجد عضو فريق مسجل.',
    emptyClients: 'لا يوجد عميل مسجل.',
    actionAppointment: 'موعد جديد',
    actionAppointmentDesc: 'يحجز موعدا لعميل مسجل.',
    actionClient: 'عميل جديد',
    actionClientDesc: 'يسجل بطاقة عميل (الهاتف أو البريد مطلوب).',
    actionService: 'خدمة جديدة',
    actionServiceDesc: 'يضيف خدمة وسعرها إلى الكتالوج.',
    actionStaff: 'عضو فريق جديد',
    actionStaffDesc: 'يضيف عضوا إلى فريق الصالون.',
    rowActionTransition: 'تقديم الموعد إلى المرحلة التالية',
    rowActionTransitionDesc: 'تأكيد أو تسجيل الحضور أو الإنجاز أو الإلغاء.',
    fieldClient: 'العميل',
    fieldService: 'الخدمة',
    fieldStaff: 'عضو الفريق',
    fieldStartsAt: 'البداية (YYYY-MM-DD HH:MM)',
    fieldStartsAtHint: 'يجب أن يقع الموعد داخل ساعات عمل الصالون.',
    fieldNotes: 'ملاحظة',
    fieldFullName: 'الاسم الكامل',
    fieldPhone: 'الهاتف',
    fieldEmail: 'البريد الإلكتروني',
    fieldCode: 'الرمز',
    fieldName: 'الاسم',
    fieldCategory: 'الفئة',
    fieldDuration: 'المدة (دقائق)',
    fieldBuffer: 'فاصل زمني (دقائق)',
    fieldPrice: 'السعر',
    fieldRole: 'الدور',
    fieldDisplayName: 'الاسم المعروض',
    fieldStatus: 'الحالة الجديدة',
    fieldCancellationReason: 'السبب (عند الإلغاء)',
    categoryHair: 'شعر',
    categoryBeauty: 'تجميل',
    categoryCare: 'عناية',
    categoryOther: 'أخرى',
    roleManager: 'الإدارة',
    roleStylist: 'مصفف شعر',
    roleEsthetician: 'خبير تجميل',
    roleAssistant: 'استقبال / مساعد',
    statusConfirmed: 'مؤكد',
    statusCheckedIn: 'حضر',
    statusCompleted: 'منجز',
    statusCancelled: 'ملغى',
    statusNoShow: 'لم يحضر',
    createdAppointment: 'تم إنشاء الموعد.',
    createdClient: 'تم تسجيل العميل.',
    createdService: 'تمت إضافة الخدمة.',
    createdStaff: 'تمت إضافة عضو الفريق.',
    transitionedAppointment: 'تم تحديث الموعد.',
  },
};

export const MOBILE_EXPO_CATALOG: Readonly<Record<ExpoLocale, MobileExpoCopy>> = {
  fr: FR_COPY,
  en: EN_COPY,
  tr: TR_COPY,
  ar: AR_COPY,
};

export function getMobileExpoCopy(locale: ExpoLocale = activeLocaleState): MobileExpoCopy {
  return MOBILE_EXPO_CATALOG[locale] ?? FR_COPY;
}

type I18nContextValue = {
  locale: ExpoLocale;
  intlTag: string;
  isRtl: boolean;
  setLocale: (next: ExpoLocale) => void;
  t: MobileExpoCopy;
};

const I18nContext = createContext<I18nContextValue>({
  locale: 'fr',
  intlTag: 'fr-FR',
  isRtl: false,
  setLocale: () => {},
  t: FR_COPY,
});

export function I18nProvider({
  initialLocale,
  children,
}: {
  initialLocale?: ExpoLocale;
  children: React.ReactNode;
}) {
  const [locale, setLocaleState] = useState<ExpoLocale>(() => {
    const resolved = initialLocale ?? detectDeviceLocale();
    setActiveMobileLocale(resolved);
    return resolved;
  });

  const setLocale = useCallback((next: ExpoLocale) => {
    setActiveMobileLocale(next);
    setLocaleState(next);
  }, []);

  const value = useMemo<I18nContextValue>(
    () => ({
      locale,
      intlTag: intlTagForLocale(locale),
      isRtl: isRtlLocale(locale),
      setLocale,
      t: MOBILE_EXPO_CATALOG[locale] ?? FR_COPY,
    }),
    [locale, setLocale],
  );

  return React.createElement(I18nContext.Provider, { value }, children);
}

export function useMobileI18n(): I18nContextValue {
  return useContext(I18nContext);
}
