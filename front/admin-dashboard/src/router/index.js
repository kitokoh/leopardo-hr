import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import { translate } from '@/i18n/index.js'
import { createAuthGuard } from './guards'
import NProgress from 'nprogress'
import 'nprogress/nprogress.css'
import FuelManagerView from '@/views/fuel/FuelManagerView.vue'

// Configuration NProgress
NProgress.configure({
  showSpinner: false,
  minimum: 0.2,
  speed: 500
})

const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: {
      requiresAuth: false,
      title: 'navigation.login'
    }
  },
  {
    path: '/logout',
    name: 'logout',
    component: () => import('@/views/auth/LogoutView.vue'),
    meta: {
      requiresAuth: true,
      title: 'navigation.logout'
    }
  },
  {
    // Cible du guard quand `meta.permission` n'est pas satisfaite.
    //
    // Une page dédiée plutôt qu'une redirection silencieuse vers `/` : un
    // admin qui suit un favori vers un écran interdit doit comprendre qu'il
    // n'a pas le droit, pas croire que son lien est cassé.
    path: '/forbidden',
    name: 'forbidden',
    component: () => import('@/views/auth/ForbiddenView.vue'),
    meta: {
      requiresAuth: true,
      title: 'navigation.forbidden'
    }
  },
  {
    path: '/',
    component: () => import('@/layouts/DashboardLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      {
        path: '',
        name: 'dashboard',
        component: () => import('@/views/DashboardView.vue'),
        meta: {
          title: 'navigation.dashboard',
          icon: 'HomeIcon'
        }
      },
      {
        path: '/analytics',
        name: 'analytics',
        component: () => import('@/views/analytics/AnalyticsView.vue'),
        meta: {
          title: 'navigation.analytics',
          icon: 'ChartBarIcon'
        }
      },
      {
        path: '/solutions/survey-stats',
        // #7725 — nom normalisé kebab-case (ex-`solutionSurveyStats`).
        name: 'solution-survey-stats',
        component: () => import('@/views/solutions/SolutionSurveyStatsView.vue'),
        meta: {
          title: 'navigation.surveyStats',
          icon: 'ChatBubbleLeftRightIcon'
        }
      },
      {
        path: '/globe',
        name: 'globe',
        component: () => import('@/views/globe/GlobeView.vue'),
        meta: {
          title: 'navigation.globe',
          icon: 'GlobeAltIcon'
        }
      },
      {
        path: '/users',
        name: 'users',
        component: () => import('@/views/users/UsersView.vue'),
        meta: {
          title: 'navigation.users',
          icon: 'UsersIcon'
        }
      },
      {
        path: '/provisioning',
        name: 'provisioning',
        component: () => import('@/views/companies/ProvisioningView.vue'),
        meta: {
          // #8630 (BOS-S-01) — vue de diagnostic : un tenant cree mais
          // inutilisable doit etre visible, sans passer par la fiche client.
          title: 'navigation.provisioning',
          icon: 'ServerStackIcon'
        }
      },
      {
        path: '/companies',
        name: 'companies',
        component: () => import('@/views/companies/CompaniesView.vue'),
        meta: {
          title: 'navigation.companies',
          icon: 'BuildingOfficeIcon'
        }
      },
      {
        path: '/companies/:id',
        name: 'company-detail',
        component: () => import('@/views/companies/CompanyDetailView.vue'),
        meta: {
          title: 'navigation.companyDetail',
          parent: 'companies'
        }
      },
      {
        path: '/subscriptions',
        name: 'subscriptions',
        component: () => import('@/views/subscriptions/SubscriptionsView.vue'),
        meta: {
          title: 'navigation.subscriptions',
          icon: 'CreditCardIcon'
        }
      },
      {
        path: '/support',
        name: 'support',
        // #7725 — vue fusionnée (demandes + centre de tickets en onglets).
        component: () => import('@/views/support/SupportCenterView.vue'),
        meta: {
          title: 'navigation.support',
          icon: 'LifebuoyIcon'
        }
      },
      {
        // #7725 — fusion Support : l'ancien « Centre support client »
        // (`/support-tickets`) redirige vers l'onglet tickets de l'entrée
        // Support unique. La query (`company_id`…, cf. CompanyDetailView)
        // est conservée par la redirection vue-router.
        path: '/support-tickets',
        name: 'support-tickets',
        redirect: (to) => ({ path: '/support', query: { ...to.query, tab: 'tickets' } }),
      },
      {
        path: '/crm/pipeline',
        name: 'crm-pipeline',
        component: () => import('@/views/crm/CrmPipelineView.vue'),
        meta: {
          title: 'navigation.crm',
          icon: 'FunnelIcon'
        }
      },
      {
        path: '/crm/acquisition-funnel',
        name: 'acquisition-funnel',
        component: () => import('@/views/crm/AcquisitionFunnelView.vue'),
        meta: {
          title: 'navigation.acquisitionFunnel',
          icon: 'ChartBarSquareIcon'
        }
      },
      {
        // #8440 — suivi des manifestations d'intérêt « prendre des parts »
        // (page vitrine /investir, entrée footer). Leads equity_interest.
        path: '/equity-interests',
        name: 'equity-interests',
        component: () => import('@/views/equity/EquityInterestsView.vue'),
        meta: {
          title: 'navigation.equityInterests',
          icon: 'BanknotesIcon'
        }
      },
      {
        path: '/system',
        name: 'system',
        component: () => import('@/views/system/SystemView.vue'),
        meta: {
          title: 'navigation.system',
          icon: 'CogIcon'
        }
      },
      {
        // #7557 — équipe plateforme : comptes internes et rôles délégués.
        // Réservé à `team.manage` (porté par le seul rôle `super_admin`) :
        // l'entrée de menu est filtrée sur cette permission, l'API répond 403
        // PLATFORM_PERMISSION_REQUIRED à un compte non habilité.
        path: '/team',
        name: 'platform-team',
        component: () => import('@/views/team/PlatformTeamView.vue'),
        meta: {
          title: 'navigation.team',
          icon: 'UsersIcon'
        }
      },

      {
        path: '/settings/payroll/social-contributions',
        name: 'social-contributions',
        component: () => import('@/views/settings/SocialContributionsView.vue'),
        meta: {
          title: 'navigation.contributions',
          icon: 'BanknotesIcon'
        }
      },
      {
        path: '/settings/payroll/tax-slabs',
        name: 'tax-slabs',
        component: () => import('@/views/settings/TaxSlabsView.vue'),
        meta: {
          title: 'navigation.taxBrackets',
          icon: 'ScaleIcon'
        }
      },
      {
        path: '/settings/payroll/tax-rates',
        name: 'tax-rates',
        component: () => import('@/views/settings/TaxRatesView.vue'),
        meta: {
          title: 'navigation.legalRates',
          // #7725 — icône unique (ScaleIcon reste aux barèmes fiscaux).
          icon: 'ReceiptPercentIcon'
        }
      },
      {
        path: '/accounting/settings',
        name: 'accounting-settings',
        component: () => import(`@/views/accounting/AccountingSettingsView.vue`),
        meta: {
          title: 'navigation.accountingSettings',
          icon: 'CogIcon'
        }
      },
      {
        path: '/accounting/activation',
        name: 'accounting-activation',
        component: () => import(`@/views/accounting/AccountingActivationView.vue`),
        meta: {
          title: 'navigation.accountingActivation',
          icon: 'SparklesIcon'
        }
      },
      {
        path: '/accounting/dashboard',
        name: 'accounting-dashboard',
        component: () => import(`@/views/accounting/AccountingDashboardView.vue`),
        meta: {
          title: 'navigation.accountingDashboard',
          icon: 'ChartBarIcon'
        }
      },
      {
        // #7776 — écrans du rôle comptable (spec 5534) : documents, plan
        // comptable, grand livre/journal, lettrage, exercices, banque, états.
        path: '/accounting/documents',
        name: 'accounting-documents',
        component: () => import('@/views/accounting/AccountingDocumentsView.vue'),
        meta: {
          title: 'navigation.accountingDocuments',
          icon: 'DocumentTextIcon'
        }
      },
      {
        path: '/accounting/chart',
        name: 'accounting-chart',
        component: () => import('@/views/accounting/AccountingChartView.vue'),
        meta: {
          title: 'navigation.accountingChart',
          icon: 'TableCellsIcon'
        }
      },
      {
        path: '/accounting/ledger',
        name: 'accounting-ledger',
        component: () => import('@/views/accounting/AccountingLedgerView.vue'),
        meta: {
          title: 'navigation.accountingLedger',
          icon: 'BookOpenIcon'
        }
      },
      {
        path: '/accounting/lettering',
        name: 'accounting-lettering',
        component: () => import('@/views/accounting/AccountingLetteringView.vue'),
        meta: {
          title: 'navigation.accountingLettering',
          icon: 'LinkIcon'
        }
      },
      {
        path: '/accounting/fiscal-years',
        name: 'accounting-fiscal-years',
        component: () => import('@/views/accounting/AccountingFiscalYearsView.vue'),
        meta: {
          title: 'navigation.accountingFiscalYears',
          icon: 'CalendarDaysIcon'
        }
      },
      {
        path: '/accounting/bank',
        name: 'accounting-bank',
        component: () => import('@/views/accounting/AccountingBankView.vue'),
        meta: {
          title: 'navigation.accountingBank',
          icon: 'BuildingLibraryIcon'
        }
      },
      {
        path: '/accounting/statements',
        name: 'accounting-statements',
        component: () => import('@/views/accounting/AccountingStatementsView.vue'),
        meta: {
          title: 'navigation.accountingStatements',
          icon: 'ChartPieIcon'
        }
      },
      {
        path: '/training',
        name: 'training',
        component: () => import('@/views/training/TrainingView.vue'),
        meta: {
          title: 'navigation.training',
          icon: 'AcademicCapIcon'
        }
      },
      {
        // Chemin dédié : `/fuel-station` reste réservé au hub `fuelStation`
        // (FuelManagerView), cible de la Sidebar et des e2e. Deux routes
        // déclaraient auparavant le MÊME chemin `/fuel-station` ; la première
        // gagnait sur une URL saisie directement alors que la Sidebar
        // navigue par nom vers la seconde → rendu non déterministe.
        path: '/fuel-station/operations',
        name: 'fuel-station-operations',
        component: () => import('@/views/fuel/FuelStationView.vue'),
        meta: {
          title: 'navigation.fuelStation',
          icon: 'FireIcon'
        }
      },
      {
        path: '/fleet',
        name: 'fleet',
        component: () => import('@/views/fleet/FleetView.vue'),
        meta: {
          title: 'navigation.fleet',
          icon: 'TruckIcon'
          // requiresTenant retiré (#4710) : FleetView gère le 401 super-admin
          // via _skipAuthRedirect (#4170) et affiche un état d'erreur honnête.
        }
      },
      {
        path: '/fuel-station',
        // #7725 — nom normalisé kebab-case (ex-`fuelStation`).
        name: 'fuel-station',
        component: FuelManagerView,
        meta: {
          title: 'navigation.fuelStation',
          icon: 'BoltIcon'
        }
      },
      {
        path: '/chat',
        name: 'chat',
        component: () => import('@/views/chat/ChatView.vue'),
        meta: {
          title: 'navigation.chat',
          icon: 'SparklesIcon'
        }
      },
      // #8754 [BOS-CHAT] — MESSAGERIE HUMAINE (BC-13 COMMS).
      //
      // Chemin distinct de `/chat` À DESSEIN : `/chat` est l'assistant IA
      // plateforme (Léa, `/admin/ai/*`) ; ici c'est le chat entre employés
      // (`/conversations/*`, module Notification). Deux produits, deux
      // historiques, aucune fusion possible.
      //
      // Aucune permission plateforme n'est exigée : l'autorisation est
      // ENTIÈREMENT serveur (404 pour un non-participant, jamais 403). Un
      // compte plateforme sans contexte tenant voit l'état explicite
      // « contexte entreprise requis » plutôt qu'une fausse erreur.
      {
        path: '/messagerie',
        name: 'chat-hub',
        component: () => import('@/views/chat/ChatHubView.vue'),
        meta: {
          title: 'navigation.messaging',
          icon: 'ChatBubbleLeftRightIcon'
        }
      },
      {
        path: '/webhooks',
        name: 'webhooks',
        component: () => import('@/views/webhooks/WebhooksView.vue'),
        meta: {
          title: 'navigation.webhooks',
          icon: 'LinkIcon'
        }
      },
      {
        path: '/exports',
        name: 'exports',
        component: () => import('@/views/exports/ExportsView.vue'),
        meta: {
          title: 'navigation.exports',
          icon: 'ArrowDownTrayIcon'
          // requiresTenant retiré (#4710) : ExportsView gère le 401 super-admin
          // avec état d'erreur visible + retry (#3395).
        }
      },
      {
        path: '/growth',
        name: 'growth',
        component: () => import('@/views/growth/GrowthDashboardView.vue'),
        meta: {
          title: 'navigation.growth',
          icon: 'ArrowTrendingUpIcon'
        }
      },
      // BC-10 (#9100) — portail public d'offres d'emploi.
      // Deux vues : les connecteurs d'agrégateurs (configurer, tester,
      // synchroniser, révoquer) et les offres réellement importées. La seconde
      // est le contrôle de la première : un connecteur « connecté » qui ne
      // remonte aucune offre est un mensonge silencieux, et cette table le rend
      // visible.
      {
        path: '/recruitment/sources',
        name: 'recruitment-sources',
        component: () => import('@/views/recruitment/JobSourcesView.vue'),
        meta: {
          title: 'navigation.recruitmentSources',
          icon: 'BriefcaseIcon',
          permission: 'recruitment.view'
        }
      },
      {
        path: '/recruitment/offers',
        name: 'recruitment-offers',
        component: () => import('@/views/recruitment/ImportedOffersView.vue'),
        meta: {
          title: 'navigation.recruitmentOffers',
          icon: 'DocumentTextIcon',
          permission: 'recruitment.view'
        }
      },
      // GSI-10 (#8521) — section « Growth & Search Intelligence ».
      // Sept vues, toutes en import paresseux : le bundle initial ne paie pas
      // un module que la majorite des administrateurs n'ouvre jamais.
      {
        path: '/search-intel',
        name: 'search-intel',
        component: () => import('@/views/search-intel/OverviewView.vue'),
        meta: {
          title: 'navigation.searchIntel',
          icon: 'MagnifyingGlassIcon',
          permission: 'search_intel.view'
        }
      },
      {
        path: '/search-intel/seo',
        name: 'search-intel-seo',
        component: () => import('@/views/search-intel/SeoView.vue'),
        meta: {
          title: 'navigation.searchIntelSeo',
          icon: 'MagnifyingGlassIcon',
          permission: 'search_intel.view'
        }
      },
      {
        path: '/search-intel/sea',
        name: 'search-intel-sea',
        component: () => import('@/views/search-intel/SeaView.vue'),
        meta: {
          title: 'navigation.searchIntelSea',
          icon: 'MegaphoneIcon',
          permission: 'search_intel.view'
        }
      },
      {
        path: '/search-intel/aeo',
        name: 'search-intel-aeo',
        component: () => import('@/views/search-intel/AeoView.vue'),
        meta: {
          title: 'navigation.searchIntelAeo',
          icon: 'ChatBubbleLeftRightIcon',
          permission: 'search_intel.view'
        }
      },
      {
        path: '/search-intel/geo',
        name: 'search-intel-geo',
        component: () => import('@/views/search-intel/GeoView.vue'),
        meta: {
          title: 'navigation.searchIntelGeo',
          icon: 'GlobeAltIcon',
          permission: 'search_intel.view'
        }
      },
      {
        path: '/search-intel/content',
        name: 'search-intel-content',
        component: () => import('@/views/search-intel/ContentView.vue'),
        meta: {
          title: 'navigation.searchIntelContent',
          icon: 'DocumentTextIcon',
          permission: 'search_intel.view'
        }
      },
      {
        path: '/search-intel/competitors',
        name: 'search-intel-competitors',
        component: () => import('@/views/search-intel/CompetitorsView.vue'),
        meta: {
          title: 'navigation.searchIntelCompetitors',
          icon: 'UserGroupIcon',
          permission: 'search_intel.view'
        }
      },
      {
        path: '/search-intel/integrations',
        name: 'search-intel-integrations',
        component: () => import('@/views/search-intel/IntegrationsView.vue'),
        meta: {
          title: 'navigation.searchIntelIntegrations',
          icon: 'LinkIcon',
          permission: 'search_intel.view'
        }
      },
      {
        path: '/edge',
        name: 'edge',
        component: () => import('@/views/edge/EdgeNodesView.vue'),
        meta: {
          title: 'navigation.edge',
          icon: 'ServerIcon'
        }
      },
      // ── Verticale TravelAgency (BC-24 TRAVEL, TRAVEL-601 #6078) ────────────
      // Entrée de navigation conditionnée par le flag `travelagency` (store
      // travel) ; chaque écran consomme exclusivement les endpoints réels
      // /travel/* (convention TRAVEL-041, aucune donnée mock).
      {
        path: '/travel',
        name: 'travel',
        component: () => import('../views/travel/TravelHomeView.vue'),
        meta: {
          // #7725 — clé réconciliée avec le menu (`navigation.travelAgency`,
          // même libellé partout ; `navigation.travel` divergeait).
          title: 'navigation.travelAgency',
          icon: 'PaperAirplaneIcon'
        }
      },
      // ── Verticale International Trade OS (BC-36 TRADE, TRADE-010 #8485) ──
      // Suivi plateforme : compteurs agrégés + état RÉEL des adaptateurs
      // externes. Endpoints réels /platform/trade/* — aucune donnée mock.
      {
        path: '/trade',
        name: 'trade',
        component: () => import('../views/trade/TradeOverviewView.vue'),
        meta: {
          title: 'navigation.trade',
          icon: 'GlobeAltIcon'
        }
      },
      {
        // Verticale FUNDRAISING (cagnottes solidaires) — surface admin du
        // paramétrage tenant (FUND-070) : moyens de paiement offerts,
        // garde-fous, montants suggérés, options de la surface publique.
        // S'ouvre depuis la fiche entreprise (VERTICAL_SURFACES, #7429).
        path: '/fundraising',
        redirect: { name: 'fundraising-settings' }
      },
      {
        path: '/fundraising/settings',
        name: 'fundraising-settings',
        component: () => import('@/views/fundraising/FundraisingSettingsView.vue'),
        meta: {
          title: 'navigation.fundraising',
          icon: 'GiftIcon'
        }
      },
      {
        path: '/travel/referential',
        name: 'travel-referential',
        component: () => import('../views/travel/TravelReferentialView.vue'),
        meta: {
          title: 'travel.referential.title',
          parent: 'travel'
        }
      },
      {
        path: '/travel/network',
        name: 'travel-network',
        component: () => import('../views/travel/TravelNetworkView.vue'),
        meta: {
          title: 'travel.network.title',
          parent: 'travel'
        }
      },
      {
        path: '/travel/bookings',
        name: 'travel-bookings',
        component: () => import('../views/travel/TravelBookingsView.vue'),
        meta: {
          title: 'travel.bookings.title',
          parent: 'travel'
        }
      },
      {
        path: '/travel/checkin',
        name: 'travel-checkin',
        component: () => import('../views/travel/TravelCheckinView.vue'),
        meta: {
          title: 'travel.checkin.title',
          parent: 'travel'
        }
      },
      {
        path: '/travel/tickets',
        name: 'travel-tickets',
        component: () => import('../views/travel/TravelTicketsView.vue'),
        meta: {
          title: 'travel.tickets.title',
          parent: 'travel'
        }
      },
      {
        path: '/travel/reports',
        name: 'travel-reports',
        component: () => import('../views/travel/TravelReportsView.vue'),
        meta: {
          title: 'travel.reports.title',
          parent: 'travel'
        }
      },
      {
        path: '/travel/content',
        name: 'travel-content',
        component: () => import('../views/travel/TravelContentView.vue'),
        meta: {
          title: 'travel.content.title',
          parent: 'travel'
        }
      },
      {
        path: '/travel/catalog',
        name: 'travel-catalog',
        component: () => import('../views/travel/TravelCatalogView.vue'),
        meta: {
          title: 'travel.catalog.title',
          parent: 'travel'
        }
      },
      {
        path: '/marketing/oauth',
        name: 'marketing-oauth',
        component: () => import('@/views/marketing/MarketingOAuthView.vue'),
        meta: {
          title: 'marketing.oauth.nav_title',
          icon: 'MegaphoneIcon'
        }
      },
      {
        // BC-29 COMMUNICATION — R6 (#7691) : boîte connectée, file de
        // confirmations et réglages (politiques R5 + relances R4).
        path: '/communication',
        name: 'communication',
        component: () => import('@/views/communication/CommunicationView.vue'),
        meta: {
          title: 'communicationApp.moduleTitle',
          icon: 'EnvelopeIcon'
        }
      },
      {
        path: '/marketing-os',
        name: 'marketing-os',
        component: () => import('@/views/marketing/MarketingOsView.vue'),
        meta: {
          title: 'navigation.marketingOs',
          icon: 'MegaphoneIcon'
        }
      },
      {
        path: '/showcase',
        name: 'showcase-editor',
        component: () => import('@/views/showcase/ShowcaseEditorView.vue'),
        meta: {
          title: 'navigation.showcase',
          icon: 'GlobeAltIcon'
        }
      },
      {
        path: '/blog-manager',
        name: 'blog-manager',
        component: () => import('@/views/marketing/BlogManagerView.vue'),
        meta: {
          title: 'navigation.blogManager',
          icon: 'DocumentTextIcon'
        }
      },
      {
        path: '/settings',
        name: 'settings',
        component: () => import('@/views/settings/SettingsView.vue'),
        meta: {
          title: 'navigation.account',
          icon: 'UserCircleIcon'
        }
      },
      {
        // #7347 — édition des contenus d'e-mails (Paramètres › E-mails).
        path: '/settings/emails',
        name: 'settings-email-templates',
        component: () => import('@/views/settings/EmailTemplatesView.vue'),
        meta: {
          title: 'navigation.emailTemplates',
          icon: 'EnvelopeIcon'
        }
      },
      {
        // #7430 — « Offres & tarifs » : le paramétrage des offres passe par
        // l'UI (CRUD réel), plus par un déploiement. Même groupe « Paramètres »
        // que les autres écrans de paramétrage (Sidebar).
        path: '/settings/plans',
        name: 'settings-plans',
        component: () => import('@/views/settings/PlansView.vue'),
        meta: {
          title: 'plans.nav',
          icon: 'TagIcon'
        }
      },
      {
        // #7726 — « Passerelles de paiement » : configuration Stripe/Chargily
        // de la plateforme (clés chiffrées en BDD, fallback env, test de
        // connexion). Même groupe que « Offres & tarifs » (#7430).
        path: '/settings/payment-gateways',
        name: 'settings-payment-gateways',
        component: () => import('@/views/settings/PaymentGatewaysView.vue'),
        meta: {
          title: 'paymentGateways.nav',
          icon: 'CreditCardIcon'
        }
      },
      {
        // #9849 (BC-14 INTEGRATION) — onglet « Connecteurs » côté plateforme :
        // connexion dynamique des comptes externes de l'éditeur (banques qui
        // reçoivent les paiements des tenants, PSP) + index des intégrations
        // existantes. Permission alignée sur les routes
        // `/platform/connectors/*` (`connectors.view`).
        path: '/connectors',
        name: 'connectors',
        component: () => import('@/views/connectors/ConnectorsView.vue'),
        meta: {
          title: 'connectors.nav',
          icon: 'LinkIcon',
          permission: 'connectors.view'
        }
      },
      {
        // #8739 (BC-38 PAIEMENTS) — « Operations de paiement » : surface
        // Superadmin du socle de paiement (types en lecture seule, CRUD des
        // instances, journal des transactions, reconciliation). Le backend
        // exposait deja `/platform/payments/*` sans qu'aucun ecran ne les
        // consomme : le BC etait inexploitable par un administrateur non
        // technique. Permission alignee sur les routes (`payments.view`).
        path: '/payments/operations',
        name: 'payments-operations',
        component: () => import('@/views/paiements/PaymentsOperationsView.vue'),
        meta: {
          title: 'paymentsOperations.nav',
          icon: 'CreditCardIcon'
        }
      },
      {
        // #8739 (BC-38 PAIEMENTS) — « Paiements » cote tenant : solde,
        // historique, commissions et demande de retrait. Le tenant ne choisit
        // jamais son fournisseur (le marche est resolu cote serveur).
        path: '/payments/wallet',
        name: 'tenant-payments',
        component: () => import('@/views/paiements/TenantPaymentsView.vue'),
        meta: {
          title: 'tenantPayments.nav',
          icon: 'BanknotesIcon'
        }
      },
      {
        // #7384/#7385 — assistant IA : réglages éditables + suivi (Paramètres › Assistant IA).
        path: '/settings/ai',
        name: 'settings-ai-assistant',
        component: () => import('@/views/settings/AiAssistantView.vue'),
        meta: {
          title: 'navigation.aiAssistant',
          icon: 'CpuChipIcon'
        }
      },
      {
        // COULOIR 16 — M1 · seuil de catégories de la découverte publique.
        // Voisin de la route IA : ce sont deux réglages de plateforme, donc
        // deux entrées de « Paramètres » côté cockpit, pas une entrée métier.
        path: '/settings/discovery',
        name: 'settings-discovery',
        component: () => import('@/views/settings/DiscoverySettingsView.vue'),
        meta: {
          title: 'navigation.discoverySettings',
          icon: 'MagnifyingGlassIcon'
        }
      },
      {
        // Verinox SaaS offer setup; checkout remains disabled by the API.
        path: '/settings/verinox-commerce',
        name: 'settings-verinox-commerce',
        component: () => import('@/views/settings/VerinoxCommercialSettingsView.vue'),
        meta: {
          title: 'navigation.verinoxCommercialSettings',
          icon: 'BuildingStorefrontIcon',
          permission: 'settings.manage'
        }
      },
      {
        path: '/settings/payroll/holidays',
        name: 'payroll-holidays',
        component: () => import('../views/settings/HolidaysView.vue'),
        meta: {
          title: 'holidays.nav.title',
          icon: 'CalendarIcon'
        }
      }
    ]
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/views/NotFoundView.vue'),
    meta: {
      title: 'navigation.notFound'
    }
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) {
      return savedPosition
    } else {
      return { top: 0 }
    }
  }
})

// Guards de navigation
// #7305 — Vue Router 5 déprécie la fonction `next()` (avertissement
// VUE_ROUTER_R0025) : un guard retourne désormais la route cible (redirection)
// ou `true` pour laisser passer.
//
// Le guard vit dans `./guards.js` pour être testable sans monter un router :
// c'est lui qui décide qui voit quoi, il ne peut pas rester hors de portée des
// tests unitaires. Voir le commentaire du module pour le manquement `meta.permission`.
router.beforeEach(
  createAuthGuard({
    useAuthStore,
    useLocaleStore,
    translate,
    nprogress: NProgress,
    setTitle: (title) => {
      document.title = title
    },
  }),
)

router.afterEach(() => {
  NProgress.done()
})

export default router

// Export the routes table for layouts that need to resolve parent routes by
// name (e.g. DashboardLayout breadcrumbs). See issue #2335.
export { routes }
