LEOPARDO BOUTIQUE — espace de travail B2C
-----------------------------------------

Application web autonome pour un responsable d'entreprise B2C (commerce de
détail / boutique en ligne), ses collaborateurs et ses clients consommateurs.

Trois rôles, trois expériences, une seule base isolée par boutique (multi-tenant).

  Responsable (owner)   Pilotage complet : tableau de bord, catalogue, commandes,
                        clients, promotions, stock, support, équipe, réglages,
                        journal d'activité.
  Collaborateur (staff) Préparation des commandes, catalogue, stock, clients,
                        support.
  Client (customer)     Vitrine publique, panier, commande invité, suivi de
                        commande, espace client (commandes, points de fidélité,
                        tickets de support).


PRÉREQUIS
---------

  Node.js >= 18 (testé avec Node 20).
  Aucune base de données à installer : SQLite est embarqué via WebAssembly
  (sql.js), donc aucune compilation native n'est nécessaire.


DÉMARRAGE RAPIDE
----------------

  cd apps/leopardo-boutique
  npm install
  npm run seed     # crée la base + les données de démonstration
  npm start

L'application est disponible sur http://localhost:3000.

  npm run seed -- --force   repart de zéro (écrase la base existante).


COMPTES DE DÉMONSTRATION
------------------------

Mot de passe commun : Leopardo2026!

  Responsable    responsable@atelier-nord.fr
  Collaborateur  lea.martin@atelier-nord.fr
  Collaborateur  karim.benali@atelier-nord.fr
  Client         client@verdier.fr


CONFIGURATION
-------------

  PORT                   3000        Port d'écoute HTTP
  HOST                   0.0.0.0     Interface d'écoute
  LEOPARDO_JWT_SECRET    (dev)       Clé de signature des sessions — à définir en production
  LEOPARDO_DATA_DIR      ./data      Répertoire du fichier boutique.sqlite
  NODE_ENV               —           production active le cookie Secure

Exemple :

  PORT=8080 LEOPARDO_JWT_SECRET="une-clé-longue-et-aléatoire" npm start


MODULES
-------

  Tableau de bord   CA encaissé, commandes en cours, clients, alertes de stock,
                    répartition des commandes, meilleures ventes.
  Catalogue         Produits (SKU unique par boutique, prix HT, TVA, stock, seuil
                    d'alerte, brouillon/publié), catégories, recherche.
  Commandes         Panier, totaux calculés côté serveur, cycle de statut
                    (pending → paid → preparing → ready/shipped → completed,
                    plus cancelled), numérotation CMD-AAAA-NNNN.
  Clients           Fiche, historique, total dépensé, points de fidélité,
                    consentement marketing.
  Promotions        Codes pourcentage ou montant, panier minimum, dates, usages.
  Stock             Mouvements (entrée, sortie, ajustement), alertes de rupture.
  Support           Tickets avec fil de messages client ↔ équipe.
  Équipe            Comptes collaborateurs, rôle, activation/désactivation.
  Réglages          Identité, devise, TVA, livraison offerte, points de fidélité.
  Journal           Traçabilité des actions sensibles.

  Vitrine publique  /boutique — catalogue, fiche produit, panier, commande
                    invité, suivi par numéro + e-mail.


ARCHITECTURE
------------

  apps/leopardo-boutique/
    server/
      index.js      Serveur Express, en-têtes de sécurité, SPA fallback
      api.js        API REST (toutes les routes du back-office filtrées par shop_id)
      auth.js       JWT en cookie httpOnly, hachage bcrypt, contrôle de rôle
      db.js         Accès SQLite (sql.js), persistance atomique sur disque
      schema.sql    Schéma des tables
      seed.js       Données de démonstration
    public/
      index.html    Coquille de l'application
      styles.css    Design system sombre, responsive
      app.js        SPA (routage par hash, vues, formulaires) — sans étape de build
    test/
      api.test.js   33 tests (node --test)
    data/           Base SQLite générée (non versionnée)

Choix techniques
  - Zéro build front : HTML/CSS/JS natifs servis par Express.
  - Isolation multi-tenant : chaque requête authentifiée porte shop_id ; toutes
    les lectures et écritures sont filtrées dessus, et les ressources sont
    revérifiées avant modification.
  - Totaux de commande calculés exclusivement côté serveur (jamais confiance au
    client), stock décrémenté dans la même transaction.
  - Sécurité : mots de passe hachés (bcrypt), session JWT en cookie httpOnly +
    SameSite=Lax, contrôle d'accès par rôle côté serveur, en-têtes
    X-Content-Type-Options / X-Frame-Options / Referrer-Policy, limitation de
    débit sur la connexion (10 échecs / 15 min par e-mail + IP), changement de
    mot de passe exigeant l'ancien.


API
---

Toutes les routes sont préfixées par /api et renvoient du JSON.

  POST   /auth/login                     Connexion (email, password, shop)
  POST   /auth/register                  Création d'un compte client
  POST   /auth/logout                    Déconnexion
  GET    /auth/me                        Utilisateur courant
  POST   /auth/password                  Changer son mot de passe (ancien exigé)

  GET    /public/shop                    Vitrine : boutique, catégories, produits publiés
  GET    /public/products/:id            Fiche produit publiée
  POST   /public/orders                  Commande invité ou client
  GET    /public/orders/track            Suivi par numéro + e-mail

  GET    /me/orders                      Mes commandes (client)
  GET    /me/points                      Mes points de fidélité
  GET    /me/tickets                     Mes tickets
  POST   /me/tickets                     Ouvrir un ticket
  GET    /me/tickets/:id                 Fil d'un ticket
  POST   /me/tickets/:id/messages        Répondre

  GET    /dashboard                      KPI et agrégats
  GET/POST/PUT/DELETE  /products         Catalogue
  GET/POST             /categories       Catégories
  GET    /orders                         Commandes
  GET    /orders/:id                     Détail d'une commande
  PUT    /orders/:id/status              Transition de statut
  GET/POST/PUT         /customers        Clients
  GET/POST/PUT/DELETE  /promotions       Promotions
  GET    /stock/alerts                   Produits sous le seuil
  GET/POST             /stock/moves      Mouvements de stock
  GET    /tickets                        Tickets
  GET    /tickets/:id                    Fil d'un ticket
  POST   /tickets/:id/messages           Répondre
  PUT    /tickets/:id                    Statut / priorité
  GET/POST/PUT         /users            Équipe (responsable)
  GET/PUT              /settings         Réglages de la boutique
  GET    /activity                       Journal d'activité


TESTS
-----

  npm test

33 vérifications : démarrage, authentification, isolation des rôles, isolation
entre boutiques, calcul des totaux, frais de port, promotions, stock, cycle de
statut, espace client, vitrine publique, limitation de débit, changement de
mot de passe, rattachement de commande aux tickets.


LICENCE
-------

MIT — voir le fichier LICENSE à la racine du dépôt.
