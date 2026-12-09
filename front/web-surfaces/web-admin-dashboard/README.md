# Leopardo — Admin Dashboard (`web-admin-dashboard`)

> Surface : **administration de la plateforme** (super-admin Leopardo, `leo-admin` sur
> Cloudflare Pages). Ce n'est pas l'espace des entreprises clientes — celui-ci vit dans
> `../web-tenant-dashboard`. Les deux applications sont déployées séparément et
> n'ont ni les mêmes origines, ni les mêmes droits d'accès.

## 📊 Vue d'ensemble
Dashboard d'administration interne pour la plateforme Leopardo. Interface moderne construite avec Vue.js 3, Tailwind CSS et des outils open source pour une gestion efficace de la plateforme.

> **Stack & typage (#7849)** : la stack réelle (Vue 3 + **JavaScript**, pas de
> TypeScript) est documentée dans [`STACK.md`](./STACK.md). La décision de
> migration TS **incrémentale** (JSDoc + `checkJs` progressif, services/stores
> d'abord, gel du JS nouveau) est actée dans
> [`docs/architecture/adr/0023-admin-dashboard-typage.md`](../../../docs/architecture/adr/0023-admin-dashboard-typage.md).
> Nouveaux composants : `<script setup lang="ts">` dès acceptation de l'ADR.

## 🚀 Fonctionnalités Implémentées
### ✅ Phase 1 - Foundation (Complétée)
**Architecture de Base**
- ✅ Vue.js 3 + Composition API + Pinia
- ✅ Tailwind CSS + Headless UI
- ✅ Router avec guards d'authentification
- ✅ WebSocket pour le temps réel
- ✅ Gestion d'état centralisée
**Composants Principaux**
- ✅ Layout responsive avec sidebar/header
- ✅ Système d'authentification complet
- ✅ Dashboard avec métriques temps réel
- ✅ Notifications toast et alertes système
- ✅ Cartes de statistiques animées
**Monitoring de Base**
- ✅ Métriques système (API, DB, mémoire)
- ✅ Alertes critiques avec overlay
- ✅ Statut de connexion temps réel
- ✅ Activité récente en live
**Actions Rapides**
- ✅ Création utilisateur/entreprise
- ✅ Sauvegarde système
- ✅ Export de données
- ✅ Mode maintenance
- ✅ Gestion des notifications
**Visualisations**
- ✅ Graphiques de croissance utilisateurs (ECharts)
- ✅ Analytics de revenus
- ✅ Globe 3D interactif (Globe.gl)
- ✅ Tickets de support
## 🏗️ Structure du Projet
```
admin-dashboard/
├── src/
│   ├── components/
│   │   ├── layout/           # Layout components
│   │   ├── dashboard/        # Dashboard widgets
│   │   ├── analytics/        # Analytics/rapports
│   │   ├── common/           # Composants génériques
│   │   ├── edge/             # Composants Edge/bridge
│   │   ├── fleet/            # Composants flotte
│   │   ├── globe/            # Globe.gl components
│   │   ├── marketing/        # Composants marketing
│   │   ├── notifications/    # Toast notifications
│   │   ├── alerts/           # System alerts
│   │   ├── payroll/          # Composants paie
│   │   ├── system/           # Composants système
│   │   └── users/            # Composants utilisateurs
│   ├── stores/              # Pinia stores
│   ├── services/            # API services
│   ├── views/               # Page components
│   └── layouts/             # Layout templates
├── package.json
├── tailwind.config.js
└── vite.config.js
## 🛠️ Technologies Utilisées
**Frontend**
- Vue.js 3 (Composition API)
- Pinia (State Management)
- Vue Router 5
- Tailwind CSS
- Headless UI
- ECharts (Graphiques)
- Globe.gl (Globe 3D)
- Heroicons (Icônes)
**Temps Réel**
- Socket.io Client
- Vue Toastification
**Build & Dev**
- Vite
- PostCSS
- Autoprefixer
## 🚦 Démarrage Rapide
```bash
# Installation des dépendances
npm install
# Développement
npm run dev
# Build production
npm run build
# Preview production
npm run preview
## 🔧 Configuration
### Variables d'environnement
Créer un fichier `.env` :
```env
# QA 2026-08-15 (#2659) : sans VITE_API_URL, le build pointe sur l'API de
# production (https://gestionemployerbackend.onrender.com/api/v1). Pour le
# dev local uniquement :
VITE_API_URL=http://localhost:8000/api/v1
VITE_WEBSOCKET_URL=ws://localhost:8000
### Configuration API
Le service API est configuré dans `src/services/api.js` avec :
- Intercepteurs de requête/réponse
- Gestion automatique des tokens
- Refresh automatique des tokens
- Gestion d'erreurs centralisée
## 📈 Fonctionnalités Implémentées
### ✅ Phase 2 - Intelligence (Complétée)
**Analytics Avancées**
- ✅ Prédictions de churn avec ML
- ✅ Segmentation utilisateurs intelligente
- ✅ Revenue forecasting avec confiance
- ✅ Feature adoption tracking détaillé
- ✅ Performance benchmarks sectoriels
- ✅ Analyse de cohortes
- ✅ Entonnoir de conversion
- ✅ Insights IA avec recommandations
**Gestion Utilisateurs Avancée**
- ✅ Interface complète de gestion utilisateurs
- ✅ Filtres avancés et recherche intelligente
- ✅ Actions groupées (bulk operations)
- ✅ Segmentation automatique
- ✅ Profils utilisateurs détaillés
- ✅ Historique d'activité
- ✅ Gestion des permissions
- ✅ Export/Import de données
**Composants Intelligents**
- ✅ Widgets prédictifs (churn, revenus)
- ✅ Cartes d'insights IA
- ✅ Graphiques interactifs avancés
- ✅ Tableaux avec tri/filtrage
- ✅ Modals de gestion complètes
- ✅ Pagination intelligente
### 🚀 Phase 3 - Automation (Prochaine)
**Automatisation**
- [ ] Provisioning automatique d'entreprises
- [ ] Scaling automatique des ressources
- [ ] Health checks avancés
- [ ] Security monitoring automatisé
- [ ] Backup verification automatique
**Outils Avancés**
- [ ] API testing tools intégrés
- [ ] Data import/export ETL
- [ ] Template management
- [ ] Workflow automation
- [ ] Alertes intelligentes
## 🎯 Fonctionnalités Clés
### Dashboard Principal
- Métriques temps réel (utilisateurs, entreprises, revenus)
- Graphiques interactifs de croissance
- Globe 3D avec activité mondiale
- Alertes système critiques
- Actions rapides contextuelles
### Monitoring Système
- Temps de réponse API
- Utilisation mémoire et DB
- Connexions WebSocket
- Alertes automatiques
- Mode maintenance
### Gestion Temps Réel
- Notifications push
- Activité utilisateurs live
- Tickets support en temps réel
- Métriques système live
- Globe d'activité mondiale
## 🔒 Sécurité
- Authentification JWT avec refresh
- Guards de navigation
- Gestion des permissions
- Validation côté client
- Protection CSRF
## 📱 Responsive Design
- Mobile-first approach
- Sidebar collapsible
- Graphiques adaptatifs
- Touch-friendly interface
- Progressive Web App ready
## 🧪 Tests & Qualité
- ESLint configuration
- Prettier formatting
- Vue DevTools support
- Performance monitoring
- Error boundary handling
## 📚 Documentation
- Composants documentés
- API endpoints mappés
- Store actions définies
- Routing structure claire
- Configuration centralisée
## 🤝 Contribution
1. Fork le projet
2. Créer une branche feature
3. Commit les changements
4. Push vers la branche
5. Ouvrir une Pull Request
## 📄 License
Propriétaire - Leopardo
---
**Status**: ✅ Phase 2 Complétée - Prêt pour la Phase 3
**Version**: 1.0.0 (alignée sur package.json)
**Dernière mise à jour**: août 2026
│   ├── components/          # Composants par domaine : alerts, analytics,
│   │   │                    # common, dashboard, edge, fleet, globe, layout,
│   │   │                    # marketing, notifications, payroll, system,
│   │   │                    # travel, users
│   ├── router/              # Router (vue-router ^5) + méta (titres/icônes)
│   └── views/               # Page components
- Vue Router 5 (^5.2.0)
**Version**: 1.0.0 (package.json)
**Tests**: E2E Playwright (front/web-surfaces/web-admin-dashboard/e2e/ + e2e-staging/) — pas encore de tests unitaires (vitest à introduire, issue #6593)
