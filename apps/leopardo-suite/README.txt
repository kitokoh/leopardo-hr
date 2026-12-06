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
| `LEOPARDO_JWT_SECRET` | secret de développement | Clé de signature des sessions JWT — **à définir en production** |
| `LEOPARDO_DATA_DIR` | `./data` | Répertoire du fichier `leopardo.sqlite` |
| `NODE_ENV` | — | `production` active le cookie `Secure` |

Exemple :

```bash
PORT=8080 LEOPARDO_JWT_SECRET="une-clé-longue-et-aléatoire" npm start
```

## Modules

- **Tableau de bord** — KPI (CA encaissé, encours, clients, tâches), encaissements sur 6 mois, répartition des tâches, activité récente.
- **Clients** — comptes B2B, contacts, secteur, statut, recherche.
- **Projets** — budget, dates, avancement calculé sur les tâches, **équipe affectée** (membres internes uniquement).
- **Tâches** — tableau kanban (à faire / en cours / en revue / terminé), priorité, échéance, assignation.
- **Factures & devis** — lignes, TVA, totaux, numérotation automatique (`FAC-AAAA-NNNN` / `DEV-AAAA-NNNN`), statuts, **conversion d'un devis accepté en facture** (le devis est conservé et marqué « Facturé »).
- **Notes de frais** — soumission par les collaborateurs, validation par le responsable.
- **Suivi du temps** — heures facturables / non facturables par projet.
- **Congés** — demandes, calcul des jours, validation.
- **Support** — tickets avec fil de messages, priorité, assignation, statut.
- **Documents** — contrats, spécifications, rapports, modèles ; **téléversement réel de fichiers** (10 Mo max) servis par une route authentifiée, jamais exposés publiquement.
- **Collaborateurs** — comptes, rôles, taux horaire, activation/désactivation.
- **Paramètres** — identité de l'entreprise, devise, coordonnées, **changement de mot de passe** (tous les rôles).
- **Journal d'activité** — traçabilité des actions.

## Architecture

```
apps/leopardo-suite/
├── server/
│   ├── index.js      # serveur Express, en-têtes de sécurité, SPA fallback
│   ├── api.js        # API REST (toutes les routes sont isolées par tenant)
│   ├── auth.js       # JWT en cookie httpOnly, hachage bcrypt, contrôle de rôle
│   ├── db.js         # accès SQLite (sql.js), persistance atomique sur disque
│   ├── schema.sql    # schéma des tables
│   └── seed.js       # données de démonstration
├── public/
│   ├── index.html    # coquille de l'application
│   ├── styles.css    # design system
│   └── app.js        # SPA (routage, vues, formulaires) — sans étape de build
└── data/             # base SQLite générée (non versionnée)
```

**Choix techniques**

- **Zéro build front** : HTML/CSS/JS natifs, servis directement par Express — démarrage immédiat, aucune chaîne d'outils à maintenir.
- **Isolation multi-tenant** : chaque requête authentifiée porte `tenant_id` ; toutes les lectures et écritures sont filtrées dessus, et les ressources sont revérifiées avant modification.
- **Sécurité** : mots de passe hachés (bcrypt), session JWT en cookie `httpOnly` + `SameSite=Lax`, contrôle d'accès par rôle côté serveur (jamais seulement côté client), en-têtes `X-Content-Type-Options` / `X-Frame-Options` / `Referrer-Policy`.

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
| `GET` | `/activity` | Journal d'activité |

## Tests

```bash
npm test
```

Vérifie le démarrage du serveur, l'authentification, l'isolation des rôles et les opérations d'écriture (25 vérifications).

Pour une vérification de bout en bout sur une instance réelle (téléversement, conversion de devis, cloisonnement des rôles) :

```bash
npm run seed && npm start          # dans un terminal
node scripts/verify-live.js        # dans un autre
```

## Licence

MIT — voir le fichier `LICENSE` à la racine du dépôt.
