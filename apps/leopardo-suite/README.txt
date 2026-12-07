# Leopardo Suite — plateforme de gestion B2B

Application web complète pour un **responsable d'entreprise B2B** : un seul espace de travail
pour lui-même, ses **collaborateurs** et ses **clients**.

Trois rôles, trois expériences, une seule base de données isolée par entreprise (multi-tenant).

| Rôle | Ce qu'il voit et fait |
| :--- | :--- |
| **Responsable** (`owner`) | Pilotage complet : tableau de bord, clients, projets, tâches, factures et devis, notes de frais, équipe, temps, congés, support, documents, paramètres, journal d'activité. |
| **Collaborateur** (`staff`) | Son espace : ses tâches, sa saisie de temps, ses congés, ses notes de frais, les projets et clients, le support et les documents. |
| **Client** (`client`) | Portail client : vue d'ensemble de ses projets, ses factures, ses tickets de support et ses documents — **uniquement les siens**. |

## Prérequis

- **Node.js ≥ 18** (testé avec Node 20)
- Aucune base de données à installer : SQLite est embarqué via WebAssembly (`sql.js`),
  donc **aucune compilation native** n'est nécessaire.

## Démarrage rapide

```bash
cd apps/leopardo-suite
npm install
npm run seed     # crée la base + les données de démonstration
npm start
```

L'application est disponible sur **http://localhost:3000**.

> `npm run seed` n'écrase rien si la base existe déjà. Pour repartir de zéro :
> `npm run seed -- --force`.

## Comptes de démonstration

Mot de passe commun : **`Leopardo2026!`**

| Rôle | E-mail |
| :--- | :--- |
| Responsable | `responsable@atelier-nord.fr` |
| Collaborateur | `lea.martin@atelier-nord.fr` |
| Client | `client@verdier.fr` |

D'autres collaborateurs existent (`karim.benali@`, `sofia.rossi@`, `thomas.leroy@atelier-nord.fr`).

## Configuration

| Variable | Défaut | Rôle |
| :--- | :--- | :--- |
| `PORT` | `3000` | Port d'écoute HTTP |
| `HOST` | `0.0.0.0` | Interface d'écoute |
| `LEOPARDO_JWT_SECRET` | secret de développement | Clé de signature des sessions JWT — **obligatoire en production** (32 caractères minimum, sinon le démarrage est refusé) |
| `LEOPARDO_DATA_DIR` | `./data` | Répertoire du fichier `leopardo.sqlite` et des fichiers téléversés |
| `LEOPARDO_UPLOAD_DIR` | `$LEOPARDO_DATA_DIR/uploads` | Répertoire des fichiers téléversés |
| `LEOPARDO_SMTP_URL` | — | URL SMTP (`smtp://user:pass@hote:587`). Sans elle, les notifications restent dans la boîte d'envoi |
| `LEOPARDO_MAIL_FROM` | `no-reply@leopardo.local` | Expéditeur des notifications |
| `NODE_ENV` | — | `production` active le cookie `Secure` et exige un secret JWT explicite |

Exemple :

```bash
PORT=8080 LEOPARDO_JWT_SECRET="une-clé-longue-et-aléatoire" npm start
```

## Modules

- **Tableau de bord** — KPI (CA encaissé, encours, clients, tâches), encaissements sur 6 mois, répartition des tâches, activité récente.
- **Clients** — comptes B2B, contacts, secteur, statut, recherche.
- **Projets** — budget, dates, avancement calculé sur les tâches, **équipe affectée** (membres internes uniquement).
- **Tâches** — tableau kanban (à faire / en cours / en revue / terminé), priorité, échéance, assignation.
- **Factures & devis** — lignes, TVA, totaux, numérotation automatique (`FAC-AAAA-NNNN` / `DEV-AAAA-NNNN`), statuts, **conversion d'un devis accepté en facture** (le devis est conservé et marqué « Facturé »), **export PDF** A4 généré à la volée.
- **Notes de frais** — soumission par les collaborateurs, validation par le responsable.
- **Suivi du temps** — heures facturables / non facturables par projet.
- **Congés** — demandes, calcul des jours, validation.
- **Support** — tickets avec fil de messages, priorité, assignation, statut ; **notification e-mail du client à chaque changement de statut**.
- **Documents** — contrats, spécifications, rapports, modèles ; **téléversement réel de fichiers** (10 Mo max) servis par une route authentifiée, jamais exposés publiquement.
- **Collaborateurs** — comptes, rôles, taux horaire, activation/désactivation.
- **Paramètres** — identité de l'entreprise, devise, coordonnées, **changement de mot de passe** (tous les rôles).
- **Notifications** — boîte d'envoi : ce qui a été notifié aux clients, et dans quel mode (SMTP réel ou mise en attente).
- **Journal d'activité** — traçabilité des actions.

## Architecture

```
apps/leopardo-suite/
├── server/
│   ├── index.js      # serveur Express, en-têtes de sécurité, SPA fallback
│   ├── api.js        # API REST (toutes les routes sont isolées par tenant)
│   ├── auth.js       # JWT en cookie httpOnly, hachage bcrypt, contrôle de rôle
│   ├── db.js         # accès SQLite (sql.js), persistance atomique sur disque
│   ├── pdf.js        # génération PDF (factures/devis), sans dépendance externe
│   ├── mailer.js     # notifications e-mail (SMTP ou boîte d'envoi)
│   ├── schema.sql    # schéma des tables
│   └── seed.js       # données de démonstration
├── public/
│   ├── index.html    # coquille de l'application
│   ├── styles.css    # design system
│   └── app.js        # SPA (routage, vues, formulaires) — sans étape de build
├── scripts/
│   ├── verify-live.js   # vérification de bout en bout sur une instance réelle
│   └── check-openapi.js # vérifie que openapi.json couvre les routes du code
├── test/smoke.test.js   # tests automatisés
├── openapi.json      # description OpenAPI 3.0 de l'API
├── Dockerfile        # image de production
├── docker-compose.yml
└── data/             # base SQLite générée (non versionnée)
```

**Choix techniques**

- **Zéro build front** : HTML/CSS/JS natifs, servis directement par Express — démarrage immédiat, aucune chaîne d'outils à maintenir.
- **Zéro dépendance native** : SQLite est embarqué en WebAssembly (`sql.js`) et le PDF est écrit directement en syntaxe PDF 1.4 (`server/pdf.js`). `npm install` suffit, sans compilateur ni Chromium.
- **Isolation multi-tenant** : chaque requête authentifiée porte `tenant_id` ; toutes les lectures et écritures sont filtrées dessus, et les ressources sont revérifiées avant modification.
- **Sécurité** : mots de passe hachés (bcrypt), session JWT en cookie `httpOnly` + `SameSite=Lax`, contrôle d'accès par rôle côté serveur (jamais seulement côté client), limitation de débit sur la connexion, en-têtes `X-Content-Type-Options` / `X-Frame-Options` / `Referrer-Policy`. En production, le démarrage est refusé si `LEOPARDO_JWT_SECRET` est absent ou trop court.

## API

Toutes les routes sont préfixées par `/api` et renvoient du JSON.

| Méthode | Route | Description |
| :--- | :--- | :--- |
| `POST` | `/auth/login` | Connexion (email, mot de passe) |
| `POST` | `/auth/logout` | Déconnexion |
| `GET` | `/auth/me` | Utilisateur courant |
| `GET` | `/dashboard` | KPI et agrégats |
| `GET/POST/PUT/DELETE` | `/clients` | Comptes clients |
| `GET/POST/PUT/DELETE` | `/projects` | Projets |
| `GET/POST/PUT/DELETE` | `/tasks` | Tâches |
| `GET/POST/DELETE` | `/time` | Saisies de temps |
| `GET/POST/PUT/DELETE` | `/invoices` | Factures et devis |
| `POST` | `/invoices/:id/convert` | Convertit un devis en facture |
| `GET` | `/invoices/:id/pdf` | Export PDF d'une facture ou d'un devis |
| `GET/PUT` | `/projects/:id/members` | Équipe affectée à un projet |
| `GET/POST/PUT` | `/expenses` | Notes de frais |
| `GET/POST/PUT` | `/leave` | Congés |
| `GET/POST/PUT` | `/tickets` | Support (+ `/tickets/:id/messages`) |
| `GET/POST/DELETE` | `/documents` | Documents |
| `POST` | `/documents/upload` | Téléversement d'un fichier (multipart) |
| `GET` | `/documents/:id/file` | Téléchargement authentifié |
| `GET/POST/PUT` | `/users` | Collaborateurs |
| `POST` | `/auth/password` | Changement de mot de passe |
| `GET/PUT` | `/settings` | Paramètres de l'entreprise |
| `GET` | `/notifications` | Boîte d'envoi des notifications (responsable) |
| `GET` | `/activity` | Journal d'activité |

La description complète (schémas, rôles requis, codes d'erreur) est dans **`openapi.json`** (OpenAPI 3.0). Elle est vérifiée automatiquement contre le code :

```bash
node scripts/check-openapi.js
```

Ce script échoue si une route implémentée n'est pas documentée, si une route documentée n'existe pas, ou si une référence `$ref` est cassée.

## Déploiement

```bash
cp .env.example .env      # renseigner LEOPARDO_JWT_SECRET
docker compose up -d --build
```

L'application écoute sur le port `LEOPARDO_PORT` (3000 par défaut). Le volume `leopardo-data` porte la base SQLite **et** les fichiers téléversés : sans lui, tout est perdu au redéploiement.

Sans Docker, l'application tourne directement avec Node :

```bash
NODE_ENV=production LEOPARDO_JWT_SECRET="$(node -e "console.log(require('crypto').randomBytes(48).toString('base64url'))")" npm start
```

## Tests

```bash
npm test
```

Vérifie le démarrage du serveur, l'authentification, l'isolation des rôles, les opérations d'écriture, l'export PDF, les notifications et la garde de production (32 vérifications).

Pour une vérification de bout en bout sur une instance réelle (téléversement, conversion de devis, cloisonnement des rôles) :

```bash
npm run seed && npm start          # dans un terminal
node scripts/verify-live.js        # dans un autre
```

## Licence

MIT — voir le fichier `LICENSE` à la racine du dépôt.
