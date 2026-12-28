Note 2026-12-28 (PR #10819, issue #10841, BC VERINOX) : **ne pas rediriger un ancien avis WhatsApp vers le numéro nouvellement vérifié** —
- **À la mise en file** : `SendVerinoxSupportReplyWhatsAppJob` est chiffré et lie le destinataire (`users.id`), l’avis support (`public_notifications.id`) et le numéro E.164 vérifié au moment de l’envoi en file.
- **À chaque tentative** : le worker vérifie que le client existe et reste actif, que la suppression n’est pas demandée, que le même numéro est toujours vérifié, que le consentement WhatsApp reste actif et que l’avis existe encore pour ce client avec le type `verinox_support_reply`. Une tâche historique sans instantané de numéro, un avis supprimé ou un avis d’un autre client/type s’arrête avant l’appel au sender.
- **Couverture isolée** (`api/tests/Feature/LeopardoPublic/PublicNotificationTest.php`) : livraison positive vers le numéro capturé avec un faux sender; changement de numéro suivi d’une nouvelle vérification et d’un nouvel opt-in; retrait du consentement entre deux tentatives; client inactif; avis supprimé, étranger ou de mauvais type; ancien payload sans numéro. Le test ne contacte ni Meta ni un client réel.
- **Limite** : la recette de livraison fournisseur reste ouverte dans #10667; cette garde prouve le choix du destinataire dans l’application, pas l’acceptation ni la livraison par WhatsApp.

Note 2026-12-28 (PR #10819, issue #10718, BC-24 TRAVEL) : **les tarifs de trajet ne sont plus chargés en collection complète** —
- `GET /api/v1/travel/trips/{travelTrip}/prices` renvoie 50 lignes par défaut, 100 maximum, avec `meta.current_page`, `meta.last_page`, `meta.per_page` et `meta.total`; le tri stable est `class_id, id`.
- Le dashboard suit toutes les pages avant d’afficher les tarifs. `TravelTripPriceApiTest` parcourt 65 classes en quatre pages et compare les IDs complets dans l’ordre; le test de liste garde la portée du trajet et le refus cross-tenant existant.
- `travel-pagination.test.js` vérifie que le client suit trois pages de 100 et rejette une métadonnée de dernière page incohérente.

Note 2026-12-28 (PR #10820, issues #10665/#10666, BC VERINOX) : **préparation commerciale de l’offre SaaS** — deux routes plateforme ajoutées, sans ouverture du checkout.
- **Surfaces** (groupe `/api/v1/admin`, authentification super-admin avec MFA et permission `settings.manage`) : `GET /api/v1/admin/platform/verinox/commercial-settings` lit la politique et l’offre; `PUT` enregistre le vendeur légal, le pays, le prix annuel en kuruş TRY et la confirmation fiscale. La passerelle Iyzico est retenue comme cible d’après le checkout public existant; aucun identifiant PSP n’est configuré ici.
- **Garde** : `checkout_enabled` demeure toujours `false`, y compris si le champ est soumis dans le corps. Les routes restent inutilisables pour un appelant anonyme ou sans permission; les changements effectifs sont journalisés dans l’audit plateforme.
- **Scénarios automatisés** (`api/tests/Feature/VerinoxCommerce/PlatformVerinoxCommercialSettingsTest.php`, 6 cas) : lecture des valeurs de politique et checkout fermé; écriture et audit; rejeu idempotent; rejet des pays/prix invalides; refus anonyme; refus d’un rôle support sans `settings.manage`.
- **Non couvert** : aucun prix commercial réel n’est défini, aucun secret Iyzico n’est stocké et aucun paiement n’est envoyé. L’adaptateur, les webhooks et la recette sandbox restent dans #10666.

Note 2026-12-15 (PR #10552, issue #10553, BC VERINOX) : **retrait d'un membre accepté d'un compte client** — ajout de `DELETE /api/v1/verinox/customer-accounts/{account}/members/{member}` ; le propriétaire actif est seul autorisé, son propre accès ne peut pas être retiré, l'action est idempotente et auditée.
- **Scénarios à vérifier** : retrait d'un membre accepté par le propriétaire, tentative de retrait du propriétaire (409), rejeu avec la même clé (une seule mutation/audit), refus d'un autre compte, accès au compte impossible après révocation.

Note 2026-12-15 (PR #10545, issue #10533, BC VERINOX) : **comptes client Verinox et file support** — 27 routes nouvelles (6 routes publiques d'identité Verinox dans `modules/user.php`, 21 routes `/verinox` et `/platform/verinox` dans `modules/verinox_commerce.php`), aucune route existante retirée ; toutes documentées dans `api/openapi.yaml`.
- **Surfaces nouvelles** : `POST /api/v1/user/registration/start|verify`, `POST /api/v1/user/password/forgot|reset`, `POST /api/v1/user/email/change/start|verify` ; `GET|POST /api/v1/verinox/customer-accounts`, `GET /api/v1/verinox/customer-accounts/{account}`, `POST /api/v1/verinox/my-data-export`, invitations (`GET /api/v1/verinox/account-invitations`, `POST .../{invitation}/accept`, `GET|POST /api/v1/verinox/customer-accounts/{account}/invitations`, `DELETE .../{invitation}`), tickets support (`GET|POST .../support-tickets`, `GET .../{ticket}`, `POST .../{ticket}/reply|close`), et console plateforme (`GET|POST /api/v1/platform/verinox/customer-accounts`, `PATCH .../{account}/status`, `GET /api/v1/platform/verinox/support-tickets`, `GET .../{ticket}`, `POST .../{ticket}/reply`, `PATCH .../{ticket}/triage`).
- **Décisions** : 7 migrations publiques préfixées `10533` (comptes/membres, jetons de réinitialisation, contrainte de statut, tickets/support, inscriptions en attente, changements d'e-mail, invitations) ; accès client isolé par adhésion active (404 indistinguable) ; console plateforme sous permission dédiée et MFA.
- **Scénarios à vérifier** : inscription en deux étapes, réinitialisation mot de passe, changement d'e-mail en deux étapes, isolation des comptes (un membre ne voit pas un compte inconnu ou suspendu), invitations, file support plateforme (triage, réponse, audit).
- **Non-régression PostgreSQL** : rejet des comptes hors adhésion active, membre de test inactif conforme aux contraintes, rejeu sur le registre de chaque schéma avec conservation du nombre de migrations.

Note 2026-12-05 (PR #10263, issues #10247–#10251, BC-24 TRAVEL) : **espace de pilotage du responsable d'agence** — trois routes nouvelles, aucune route existante renommée ni retirée —
- **Surfaces nouvelles** (groupe `travelagency`, `api/routes/modules/travelagency.php`, auth Sanctum + middleware `tenant` + Gate `travel.reports` fail-closed) : `GET /api/v1/travel/manager/overview` (KPI du jour, alertes actionnables, ventilation par bureau), `GET /api/v1/travel/manager/team` (performance par collaborateur, filtres `from`/`to`/`office_id`), `GET /api/v1/travel/manager/customers` (fiche client 360 : voyageurs + consentements, corporate, fidélité). Toutes documentées dans `api/openapi.yaml`.
- **Décisions** : agrégats en **lecture seule**, aucune nouvelle table (une table de KPI matérialisée aurait exigé une invalidation sur quatre chemins d'écriture). Les alertes sont **calculées serveur** et ne sont émises que si elles sont actionnables (un trajet annulé ne produit jamais d'alerte d'occupation). HR reste propriétaire des employés (lecture par valeur via Core, pas de relation Eloquent inverse). Montants en minor units, jamais recalculés côté client. Une période inversée (`from > to`) renvoie **422** avec `travel.manager.invalid_period`.
- **Scénarios à vérifier** : **403 sans `travel.reports`** — un employé sans la permission reçoit 403 sur les trois routes ; **isolation tenant** — l'équipe et la recherche clients ne remontent jamais un collaborateur ou un client d'un autre tenant ; **zéro visible** — un agent affecté sans vente apparaît avec des zéros, jamais masqué ; **trajet annulé non bruyant** — aucune alerte d'occupation n'est produite ; **période inversée** — `from > to` renvoie 422 et ne lit rien.
- **Couverture** (`api/tests/Feature/Travel/TravelManagerApiTest.php`) : 10 tests / 34 assertions (403 sans permission, isolation tenant équipe et clients, zéros visibles, trajet annulé non bruyant, période inversée 422). Suite `tests/Feature/Travel` : 809 tests / 2938 assertions, 0 échec.

Note 2026-11-10 (PR #9325, issue #9322, BC-HR ONBOARDING) : **lien d'activation collaborateur exposé quand le transport mail échoue** — aucun chemin, préfixe ni middleware ne change ; trois réponses gagnent des champs, sous condition —
- **Surfaces touchées** : `POST /api/v1/employees` renvoie `data.invitation_mail_sent` (booléen) et, **seulement si l'envoi a échoué**, `data.invitation_activation_url` + `data.invitation_expires_at`. `POST /api/v1/invitations/{invitation}/resend` renvoie `data.mail_sent` et, **seulement si l'envoi a échoué**, `data.activation_url` + `data.expires_at`. `GET /api/v1/invitations` ajoute `mail_delivered` (`bool` ou `null` si aucune tentative connue) à chaque ligne. Aucune route ajoutée, renommée ni retirée ; aucun corps de requête modifié.
- **Motif** : `UserInvitationService::createAndSend()` persistait l'invitation et **avalait** l'échec d'envoi (#1776 : un transport absent ne doit pas faire échouer le flux principal — correct), mais le jeton en clair n'était exposé **nulle part**. Avec le transport `resend` KO en production (#9318), l'invitation était valide en base mais **intransmissible**, et le bouton « renvoyer » ré-émettait un jeton dont le courriel ne partirait pas non plus : un succès trompeur. Le collaborateur ne pouvait pas activer son compte, donc le manager ne pouvait pas démarrer avec son équipe — symétrique exact de #9306 (espace provisionné mais manager enfermé dehors).
- **Décision** : `createAndSend()` retourne un `UserInvitationDispatchResult` (`token`, `activationUrl`, `mailSent`, `invitation`) au lieu d'un `string`, et l'échec est tracé (`Log::warning` avec `invitation_id`, `employee_id`, `company_id`, mailer et classe d'erreur — **jamais** le jeton ni le lien) avec l'issue persistée dans `metadata.last_mail_delivered`. Le lien n'est exposé que par `hasFallbackLink()` : jeton non vide **et** envoi échoué **et** lien présent. Un envoi réussi ne divulgue donc jamais le jeton en clair (#9114/#9117), et une invitation déjà consommée n'émet ni jeton ni lien (les flux Blade `InvitationManagementController` et `PlatformCompanyController` conservent leur refus). L'expiration (7 j) et l'usage unique ne changent pas ; aucune migration.
- **Scénarios à vérifier** : **création, mailer KO** — `201` avec `invitation_activation_url` dont le jeton correspond au `token_hash` persisté ; **création, envoi réussi** — `invitation_mail_sent: true` et **aucun** lien ; **renvoi, mailer KO** — `activation_url` présent, **différent** de l'ancien jeton (rotation), le nouveau `token_hash` correspond ; **renvoi, envoi réussi** — `mail_sent: true`, aucun lien ; **invitation consommée** — ni jeton, ni lien, ni courriel ; **liste** — `mail_delivered: false` après un échec, `null` pour une invitation antérieure au drapeau.
- **Couverture** : `api/tests/Feature/HR/InvitationActivationLinkExposureTest.php` (6 cas), `front/web/src/app/(dashboard)/employees/__tests__/employees-page.test.tsx` (13 tests, dont 2 nouveaux sur la bannière du lien). Les 5 suites qui appelaient `createAndSend()` (`InvitationRevocationTest`, `OnboardingActivationConvergenceTest`, `OnboardingActivationRegressionTest`, `OnboardingLifecycleEdgeCasesTest`, `ResourceAccessLifecycleTest`) sont réalignées sur `->token`. Couverture des routes : **0 nouvelle non couverte** (aucune route nouvelle ; les champs ajoutés sont couverts par les tests ci-dessus).
- **Non couvert** : transport réel jamais appelé — l'échec est provoqué par configuration (`mail.default` vide), pas par un refus fournisseur. La suite PHPUnit s'exécute en CI (ni `vendor/`, ni PostgreSQL dans le sandbox).

# SCENARIOS DE TEST API POUR GITHUB ACTIONS    

Note 2026-11-10 (PR #9291, issue #9238, BC-40 LIBRARY / BC-38 PAIEMENTS) : **achat à l'unité, vente en gros et accès payant réel** — cinq routes nouvelles, aucune route existante renommée ni retirée —
- **Surfaces nouvelles** (groupe `library`, auth Sanctum + middleware `tenant`) : `POST /api/v1/library/resources/{resource}/purchases` (initier une vente, quantité `[1, 1000]`), `GET /api/v1/library/purchases` (mes achats), `POST /api/v1/library/purchases/{purchase}/confirm` (confirmation idempotente après paiement), `GET /api/v1/library/resources/{resource}/access` (droits réels), `GET /api/v1/library/resources/{resource}/download` (lien temporaire signé). Toutes documentées dans `api/openapi.yaml`.
- **Décisions** : le prix est **toujours** calculé côté serveur (`LibraryPricing` : prix unitaire + palier de gros de la ressource) — le client ne fournit jamais de montant. Une vente naît `pending` et **n'ouvre aucun droit** : `LibraryAccessPolicy` n'accorde la lecture payante qu'à `paid`, statut lui-même établi par une relecture **serveur** de la transaction de paiement (`CashInGatewayInterface::transactionStatus`), jamais par le client. Le numéro de facture (`LIB-<année>-000NNN`) n'est alloué qu'à la confirmation, sous verrou, et `UNIQUE (company_id, invoice_number)` en est le filet. Rejouer une confirmation ne crédite ni ne facture deux fois (`UNIQUE (company_id, idempotency_key)`). Une ressource `read_only` reste non téléchargeable même si `allow_download` a été coché.
- **Scénarios à vérifier** : **accès fail-closed** — un achat `pending` renvoie 403 `download_forbidden` et `can_read = false` sur `/access` ; **paiement non constaté** — `confirm` sur une transaction `processing` renvoie 409 et ne crée aucune facture ; **idempotence** — deux `confirm` sur la même vente ne produisent qu'un numéro de facture, et deux `POST /purchases` avec la même `idempotency_key` qu'une seule vente ; **paliers** — 10 unités d'une ressource à palier `10 → unit_price_minor` applique le prix de gros, 9 unités le prix unitaire ; **isolation** — un achat d'un autre employé du même tenant renvoie 403, une ressource d'un autre tenant 404 (jamais 403).
- **Couverture** (`api/tests/Feature/Library/LibraryPurchaseTest.php`) : achat à l'unité et en gros, accès refusé tant que non payé, confirmation idempotente avec facture unique par tenant, refus cross-tenant/cross-employé, téléchargement d'une ressource `read_only`.

Note 2026-11-09 (PR #9224, BC-40 LIBRARY) : **plan d'évolution de la bibliothèque — stockage objet, upload admin, téléchargement réel, lecteur PDF, recherche plein texte** — deux routes nouvelles, aucune route existante renommée ni retirée —
- **Surfaces nouvelles** : `POST /api/v1/library/resources/{resource}/file` (surface tenant : auth Sanctum + middleware `tenant` + RBAC `update` sur la ressource) — téléversement du fichier d'une ressource ; `GET /api/v1/public/library/{slug}/file` (surface publique, AUCUN middleware `auth` ni `tenant`, throttle `shop-public`) — flux protégé du fichier pour le driver de stockage local.
- **Décisions** : le type MIME est vérifié sur le **contenu réel** (PDF/EPUB/TXT/HTML), pas seulement l'extension ; la clé de stockage est **isolée par tenant et non devinable** (`library/{tenant}/{resource_id}/{uuid}.{ext}`) — aucun chemin fourni par le client n'entre dans la clé (anti path-traversal). Le téléchargement passe par une URL présignée (S3) ou une URL interne signée **HMAC** ; la route `/file` applique une **double garde** (signature valide et non expirée, puis `LibraryAccessPolicy` revérifiée) et sert le flux avec `X-Content-Type-Options: nosniff` et `Cache-Control: private, no-store`. Le `501 storage_not_configured` reste un message clair — jamais de faux fichier.
- **Correctif de sécurité** : `LibraryAccessPolicy::canDownload` refuse désormais **toujours** le téléchargement d'une ressource `read_only`, même si `allow_download` a été coché par erreur côté administration.
- **Scénarios à vérifier** : **upload** — un fichier de type non autorisé renvoie 422, un fichier trop volumineux 413, un stockage non configuré 501 ; **isolation** — la clé écrite contient le tenant de la ressource et jamais un chemin client ; **téléchargement** — une ressource `read_only` renvoie 403 au téléchargement mais reste lisible en ligne ; **signature** — une signature HMAC absente, invalide ou expirée renvoie 403 sur `/file` ; **recherche** — la recherche plein texte ne remonte que le catalogue public (`company_id` NULL + `published`), jamais une ressource d'un tenant.
- **Couverture** (`api/tests/Feature/Library`) : `LibraryFileServiceTest` (MIME réel, limite de taille, clé isolée par tenant, remplacement, résolution, refus si non configuré) et `LibrarySearchServiceTest` (plein texte, filtres, recommandations, bornage au catalogue public).

Note 2026-11-08 (mission Leopardo Library, BC-40 LIBRARY) : **bibliothèque numérique publique et professionnelle** — nouvelle surface API, aucune route existante renommée ni retirée —
- **Surfaces publiques** (AUCUN middleware `auth` ni `tenant` — catalogue public Leopardo `company_id` NULL, throttle `shop-public`) : `GET /api/v1/public/library` (catégories + ressources publiées, filtres `category`/`language`/`access`/`q`, cache Redis TTL `library.public_cache_ttl`), `GET /api/v1/public/library/{slug}` (fiche, 404 fail-closed si inconnu/non publié/privé d'un tenant), `GET /api/v1/public/library/{slug}/download` (URL temporaire signée, 403 si la licence ou le modèle d'accès l'interdit, 501 si le stockage objet n'est pas configuré), `POST /api/v1/public/library/{slug}/reports` (signalement de contenu).
- **Surfaces tenant** (auth Sanctum + middleware `tenant` + `ModuleRoutes::tenantModule`) : `GET/POST /api/v1/library/resources`, `GET/PUT/DELETE /api/v1/library/resources/{resource}`, `POST …/{resource}/publish|unpublish|archive`.
- **Décisions** : le DTO public est une **liste blanche de champs** (jamais `company_id`, `file_key` ni `meta` interne) — un champ ajouté au modèle demain ne fuit pas par défaut. Le droit de téléchargement est vérifié **côté serveur** (`LibraryAccessPolicy`) ; le fichier n'est jamais exposé par une URL publique permanente. Une ressource d'un autre tenant renvoie **404, jamais 403**. Toute ressource naît `draft` (aucune publication automatique) ; le workflow est brouillon → en attente → publié → archivé.
- **Scénarios à vérifier** : **catalogue public** — un visiteur anonyme obtient les ressources publiées du catalogue global et **aucune** ressource privée d'un tenant ; **isolation tenant** — un tenant ne voit jamais les ressources d'un autre (404 sur chaque verbe) ; **téléchargement** — une ressource `read_only` renvoie 403 au téléchargement mais reste lisible en ligne ; **fail-closed** — un slug inconnu ou non publié renvoie 404 ; **workflow** — `publish` puis `unpublish` ramène la ressource en brouillon et la retire du public.
- **Couverture** (`api/tests/Feature/Library`) : `LibraryAccessPolicyTest` (matrice d'accès free/read_only/purchase/subscription/private + isolation tenant). Tests écrits ; exécution locale impossible (PHP/PostgreSQL absents du sandbox) — à valider en CI.

Note 2026-10-29 (issue #8396, PR #8993, module TRAVEL) : **correction de la liaison de parametres de route et de trois effects metier silencieux** —
- **Surfaces touchees** (groupe `travelagency`, `api/routes/modules/travelagency.php`) : aucun chemin, prefixe ni middleware ne change. Seuls les **noms de parametres de route** sont alignes sur les signatures de controleur : `{article}` → `{travelArticle}` sur les routes de commentaires, de rapprochement et d'engagement ; `{comment}` → `{travelComment}` sur `DELETE /comments/{travelComment}` et `/approve`,`/reject`,`/report`.
- **Motif** : Laravel resolvait la liaison implicite par **nom** de parametre. `Route::get('/articles/{article}/comments')` avec un controleur declarant `TravelArticle $travelArticle` ne liant rien, la route repondait **404** sur des identifiants valides — surface editoriale entiere inaccessible. Corriger le controleur aurait ete l'inverse : le nom de route est le contrat public au meme titre que le chemin, donc c'est la route qui s'aligne.
- **Aller-retour** — `POST /bookings` validait `return_trip_id`/`return_passengers` puis les **ignorait** : 201 renvoye avec un seul trajet cree. Le contrat accepte desormais ces champs et cree reellement les deux segments ; un `return_trip_id` inconnu renvoie 422 plutot qu'un aller silencieux.
- **Remboursements** — `POST /bookings/{booking}/refund` refuse un passager d'un **autre** dossier ou d'un autre tenant (404, jamais 403), respecte la politique de remboursabilite (un passager non remboursable ne peut pas etre rembourse a 0 puis libere), et emet `travel.payment.refunded.v1` **y compris** en remboursement partiel — sans quoi la comptabilite et les notifications n'en savaient rien.
- **Annulation de trajet** — `POST /trips/{trip}/cancel` delegue a `CancelTripWithRefundsAction` : annuler rembourse et libere les passagers dans la meme transaction. Avant ce lot, l'annulation ne changeait que le statut du trajet : billets valides et argent encaisse sur un trajet annule.
- **Webhooks sortants** — `GET /travel/webhooks/endpoints` exige desormais une permission de gestion (un simple employe voyait la liste complete des endpoints et de leurs evenements) ; `POST` renvoie 422 au lieu de 500 sur charge invalide ; un doublon `(transporteur, url)` renvoie 422 et non une violation d'unicite ; le `secret` n'est **jamais** re-emis s'il a ete fourni par le client.
- **Consentement contacts** — `PATCH /travel/contacts/{contact}/consent` enregistrait silencieusement **rien** (branche sur la methode du traitement en masse) : le client croyait avoir consenti. Il ecrit desormais reellement, et le canal est valide.
- **Scenarios a verifier** : **404 explicite** — un `{travelArticle}` inexistant renvoie 404 et non « route introuvable » sur une ressource valide ; **aller-retour** — `POST /bookings` avec `return_trip_id` cree 2 trajets et le 2e est consultable par `GET /bookings/{id}` ; **refus cross-tenant** — rembourser un passager du tenant B depuis le tenant A renvoie 404 et ne modifie **rien** en base ; **non-remboursable** — la requete renvoie 422 et le passager reste attache au dossier ; **annulation** — un trajet annule produit un remboursement par passager paye et un evenement par remboursement ; **secret** — renvoyer un endpoint existant sans `secret` ne renvoie pas l'ancien ni n'en genere un nouveau.
- **Couverture** (`api/tests/Feature/Travel`) : `TravelWebhookSubscriptionTest` (7/7), `TravelContactRegistryTest` (13/13), `TravelContactFormTest` (8/8), `TravelEditorialEngagementTest` (3/3), `TravelCommentsTest` (4/4), `TravelRoundTripTest` (7/7), `TravelPartialRefundTest` (6/6), `TravelTripCancellationTest` (3/3). Suite `tests/Feature/Travel` : **78 → 46 echecs**, 0 nouveau.

Note 2026-10-28 (issue #8729, PR #8979, BC PAGES) : **modération plateforme des Pages** — traitements des signalements et de la vérification depuis la console super-admin existante (aucune seconde console) —
- **Surfaces** (montées sous le groupe `/platform` déjà authentifié `auth:super_admin_api` + `throttle:platform-sensitive`, avec en plus la permission fine `platform.permission:pages.view|manage`) : `GET /api/v1/platform/pages` (recherche **cross-tenant**), `GET …/{company}/{page}` (fiche de modération), `POST …/suspend`, `POST …/unsuspend`, `POST …/verification/{requestId}/decide`, `GET …/evidence/{evidenceId}`.
- **Deux permissions, pas une** : `pages.view` (un rôle support doit pouvoir instruire un litige en LISANT) et `pages.manage` (suspendre, trancher). Les fondre en une seule obligerait à donner le droit de suspendre à quiconque doit seulement lire.
- **Journal immuable, séparé** : table dédiée `page_moderation_audits`, et non `audit_logs` qui est mutable. L'immuabilité est portée par un **trigger PostgreSQL** qui rejette `UPDATE` et `DELETE` — un journal qu'un opérateur peut réécrire ne prouve rien. Un seul chemin d'écriture (`ModeratePage`) écrit la mutation et son audit dans la **même transaction**.
- **Décisions produit** : une levée de suspension remet la Page en **brouillon** — on ne republie jamais à la place du tenant, qui doit corriger avant de remettre en ligne. La raison de suspension est **obligatoire** et journalisée : une suspension sans motif écrit est indéfendable devant le client qui la conteste. Les pièces justificatives ne sont servies que par **URL signée de courte durée**, chaque accès tracé.
- **Scénarios automatisés** (`api/tests/Feature/Pages/PlatformPageModerationTest.php` + les tests de vérification étendus) : recherche cross-tenant (une Page d'une entreprise invisible depuis la recherche d'une autre est bien trouvée), suspension qui retire immédiatement la Page du public, levée qui laisse la Page en brouillon, refus d'écriture sur le journal (UPDATE/DELETE rejetés par la base, vérifiés en SAVEPOINT), séparation `pages.view` / `pages.manage` (un rôle lecture reçoit 403 sur la suspension), et aucune route de pièce exposée sans authentification.

Note 2026-10-28 (issue #8728, PR #8978, BC PAGES) : **surface tenant du BC PAGES** — le domaine Pages existait (#8723) mais aucune surface HTTP ne l'exposait —
- **Surfaces** (groupe tenant : auth sanctum + `tenant` + middleware de module + permission `api.manager`) : `GET/POST /api/v1/pages`, `GET/PUT/DELETE /api/v1/pages/{page}`, `PUT /api/v1/pages/{page}/blocks` (remplacement **atomique** de la liste complète), `POST /api/v1/pages/{page}/publish` / `unpublish`, `GET /api/v1/pages/{page}/preview` (`noindex, nofollow` + `no-store, private` — un brouillon ne doit jamais être indexé ni servi depuis un cache partagé).
- **Schéma** : migration tenant additive `2026_10_28_000100_8728` créant `page_blocks` (**une ligne par bloc**, contrainte d'unicité `(page_id, position)`) plutôt qu'une colonne JSONB : le contrat #8724 porte `position` et `schema_version` par bloc, une colonne unique obligerait à réécrire toute la Page pour déplacer un bloc.
- **Décisions** : `status`, `verification_status` et `suspended_at` sont **absents** des règles de `PUT` — sinon un tenant se déclarerait vérifié lui-même et la vérification plateforme (#8729) n'aurait plus de sens. Le slug est globalement unique avec **trois codes d'erreur distincts** (réservé / inutilisable / déjà pris) : un message unique obligerait le client à deviner la cause. Une Page d'un autre tenant renvoie **404, jamais 403** — un 403 confirmerait son existence et permettrait d'énumérer le parc client.
- **Scénarios automatisés** (`api/tests/Feature/Pages/PageTenantApiTest.php`, 32 cas) : CRUD nominal, remplacement de blocs atomique (un bloc invalide n'écrit **rien**), publication/dépublication, aperçu non indexable, isolation inter-tenant (404 sur chaque verbe), slug réservé/invalide/déjà pris, tenant suspendu ou expiré en écriture.

Note 2026-10-28 (issue #8730, PR #8985, BC PAGES) : **rendu public SSR des Pages** — un visiteur anonyme ouvre la Page d'un établissement par son slug ou son domaine personnalisé —
- **Surfaces publiques** (AUCUN middleware `auth` ni `tenant` — le tenant est résolu dans le contrôleur, fail-closed) : `GET /api/v1/p/{slug}` et `GET /api/v1/pages/by-host` (résolution par l'en-tête `Host`). Rendu **SSR** : le HTML est complet avant toute exécution JS, pour que les moteurs de recherche et les aperçus de lien voient le contenu.
- **Liste blanche de champs** (`PublicPagePresenter`), jamais `toArray()` : une surface non authentifiée ne doit pas révéler `company_id`, `site_id`, `verification_status`, `suspended_at` ni `suspension_reason`. Un champ ajouté au modèle demain ne fuit donc pas par défaut.
- **Blocs filtrés, pas seulement triés** : `renderableBlocks()` retire un bloc de type inconnu, de mauvaise `schema_version` ou sans renderer, et le signale dans `omitted`. Rendre « au mieux » un bloc inconnu produirait du HTML non maîtrisé sur une page publique.
- **Échappement strict + allowlist de protocoles** : `{{ }}` partout, `{!! !!}` nulle part, et `safeUrl()` n'autorise que `http`, `https`, `mailto`, `tel`. Le validateur de blocs (#8724) ne couvre que les écritures passées par l'API : une ligne insérée en base autrement ne doit pas devenir un XSS stocké.
- **Locale annoncée = locale réellement publiée** : `Page::publishedLocales()` (NULL = toutes les locales supportées ; un tableau explicite restreint ; repli sur `default_locale` de la Page, jamais une constante du produit). Annoncer `<html lang="en">` au-dessus d'un contenu français est un `lang` qui ment — même dégât pour les lecteurs d'écran et les moteurs qu'une absence de `lang`.
- **404 uniforme, jamais 403** : slug inconnu, Page non publiée, Page suspendue, domaine inactif, société suspendue ou expirée. Un 403 confirmerait l'existence de la ressource et permettrait d'énumérer le parc client.
- **Scénarios automatisés** (`api/tests/Feature/Pages/PublicPageRenderingTest.php`, 23 cas) : rendu SSR nominal, Page non publiée / suspendue / d'un domaine en attente de DNS → 404, résolution par `Host` (normalisé : minuscules, port retiré), XSS stocké neutralisé sur un lien `javascript:` écrit directement en base, bloc de type inconnu omis, `lang`/`dir` conformes pour le français et l'arabe, et repli sur `default_locale` quand aucun en-tête ne correspond.

Note 2026-11-02 (issue #9105, PR #9108, Couloir 16 M3) : **activités, favoris et historique de recherche du client public** —
- **Constat** : l'onglet Activités du couloir 16 était un état vide honnête en M1, faute de contrat. M3 le remplit, sans créer de Bounded Context : c'est toujours un **canal**.
- **Client** (guard `auth:user_api`, `throttle:shop-public`, **aucun middleware `tenant`**) : `GET /api/v1/user/activities` (activités du client, tous professionnels confondus), `GET`/`POST /api/v1/user/favorites`, `DELETE /api/v1/user/favorites/{type}/{slug}`, `GET`/`POST`/`DELETE /api/v1/user/search-history`.
- **L'index n'autorise rien** : `public_activity_index` (schéma `public`, patron `public_conversation_index`) ne contient que des **références** — `(user_id, company_id, vertical, activity_type, external_ref, status)` — et aucun contenu métier. Chaque ligne est **relue dans le contexte de son tenant** via le `PublicActivityProvider` de la verticale (tag `public.activity_provider`), qui revérifie l'appartenance et renvoie le statut **réel**. Une ligne d'index écrite pour le client A pointant vers la commande du client B **n'ouvre rien** ; un index qui prétend `paid` sur une commande `open` affiche `open`.
- **Un module sans contrat n'apparaît pas** : `meta.sections` ne liste que les verticales dont le provider déclare le type. Une ligne d'index pour une verticale sans contrat (`pharmacy`) est écartée. Restaurant est la seule verticale livrée en M3 (catégorie moteur du couloir).
- **Favoris par le client, jamais par le tenant** : `public_favorites` stocke `(target_type, target_slug)` et **jamais** un `company_id` fourni par le client — l'accepter permettrait de viser un tenant arbitraire. Ajout et retrait sont **idempotents** (201 puis 200 ; 204 même si le favori est déjà absent). Un profil dépublié reste dans la liste avec `available:false` plutôt que d'être supprimé : la personne l'a choisi, mais l'écran propose autre chose au lieu d'un bouton mort.
- **404 uniforme, anti-énumération** : un favori sur un profil inexistant, dépublié, suspendu ou d'une verticale inactive renvoie le même `PROFILE_NOT_AVAILABLE` — les favoris ne peuvent pas servir d'oracle d'existence.
- **Historique sans coordonnées** : `public_search_history` ne stocke qu'une ville choisie ou approximative ; aucune latitude/longitude. Idempotent par `(client, query, city)` : répéter une recherche la remonte au lieu d'empiler des doublons.
- **Schéma** : trois migrations additives plateforme (`2026_11_02_000100/000200/000300_9105`) et une migration tenant additive (`2026_11_02_000400_9105`) ajoutant `public_client_id` (nullable, index tenant-first) à `restaurant_orders` et `restaurant_reservations` — sans elle, le provider ne pourrait pas prouver l'appartenance et devrait faire confiance à l'index.
- **Scénarios automatisés** (`api/tests/Feature/LeopardoPublic/PublicActivityTest.php`, 13 cas) : 401 sans jeton sur les trois surfaces ; **une ligne d'index seule n'ouvre pas l'activité d'un autre client** ; le statut renvoyé est celui du tenant, pas la projection ; une verticale sans contrat n'apparaît pas et sa ligne d'index est ignorée ; favoris isolés par client ; ajout/retrait idempotents ; 404 uniforme sur profil inconnu ; historique dédupliqué ; **aucune colonne `latitude`/`longitude`** ; revue explicite de la liste des colonnes de `public_activity_index` (aucune colonne métier).
- **Hors périmètre de ce lot** : M2 (contact/OTP/push, porte (b) fermée) et M4 (hors ligne/distribution, porte (c) fermée).

Note 2026-10-20 (issue #8760, PR #8771, BC-13 COMMS) : **messagerie client ↔ professionnel de la passerelle publique** —
- **Constat** : `POST /api/v1/public/contact-requests` livrait un lead ponctuel au CRM, mais aucune **conversation suivie** n'existait entre un client public et un professionnel ; les étapes 6 et 10 du parcours cible restaient non couvertes. Ce lot n'introduit **aucun nouveau BC ni second système de chat** : il étend le fil du BC-13 (`PA2-COMM-002`) avec `kind=public`.
- **Client** (guard `user_api`, `throttle:public-shop-write`) : `GET /api/v1/conversations/public` (fils du client authentifié, routés via `public_conversation_index`), `POST /api/v1/conversations/public` (ouverture **idempotente** par (`client`, tenant, `target_slug`) — réouvrir la même fiche rend le fil existant, jamais un doublon), `GET …/{thread}`, `GET …/{thread}/messages` (pagination par curseur `after_seq`/`before_seq`), `POST …/{thread}/messages`.
- **Professionnel** (auth sanctum + middleware `tenant`) : `GET /api/v1/conversations/public` (boîte de réception du tenant courant), `GET …/{thread}`, `GET …/{thread}/messages`, `POST …/{thread}/messages` (réponse du manager).
- **Isolation** : le tenant n'est **jamais** lu depuis la requête — il est résolu côté serveur par (`target_type`, `target_slug`) via les `PublicProfileResolver` des verticales, fail-closed. Un profil inexistant, dépublié, suspendu, ou dont la verticale est inactive renvoie un **404 uniforme** et n'écrit rien. Côté client, `belongsToPublicClient()` est rejoué **dans** le contexte tenant : un `companyId` ou un `thread` modifié dans l'URL renvoie **404, jamais 403** (un 403 confirmerait l'existence du fil). Côté pro, seuls les **managers du tenant cible** accèdent à la boîte de réception — un simple employé du même tenant reçoit 404 (`ConversationGroupTest` étendu).
- **Schéma** : deux migrations additives — tenant `2026_10_20_000200_8760` (`kind` accepte `public`, `public_client_id`, `public_target_slug`, `employee_id`/`author_id` nullables, `author_type` défaut `employee` → backfill implicite) et plateforme `2026_10_20_000300_8760` (`public_conversation_index`, **aucun contenu de message** : elle dit *où chercher*, elle n'autorise rien).
- **Séparation avec Léa (IA)** : aucune écriture `ai_*`, aucun service IA appelé, aucun listener IA — le chat humain et l'assistant restent deux systèmes sans historique partagé.
- **Scénarios automatisés** (`api/tests/Feature/Notification/PublicConversationTest.php`, 18 cas) : ouverture idempotente (deux appels, un seul fil) ; 404 uniforme pour un profil suspendu/dépublié/inexistant sans écriture ; **isolation multi-tenant** (fil d'un autre tenant → 404 côté client comme côté pro) ; **rôles** (employé non manager → 404) ; pagination `after_seq`/`before_seq` sans doublon ni désordre ; validation `body` vide/ trop long ; notification du manager à réception. Frontend : `public-conversation-api.test.ts` (17 cas, client) et `public-conversation-inbox.test.ts` (14 cas, pro — 401/404/422/429/réseau traduits en états explicites, aucun succès avant le `201`).

Note 2026-10-18 (issue #8675, PR #8679, Marketing OS) : la **médiathèque du Marketing OS** cesse d'être en écriture seule —
- **Constat** : `POST /api/v1/platform/companies/{company}/marketing-os/assets` stockait le binaire sur le disk privé (`local`, hors webroot) mais **aucune route ne le relisait** ; `MarketingAssetStorage::sanitizeOriginalName()` calculait un nom d'origine puis ne le persistait pas. Un livrable téléversé (vidéo, affiche) était irrécupérable, ce qui rendait inaccessibles les briefs §C (« aperçu si possible ») et §F (mode assisté : « sélectionner et ouvrir le média »).
- **Nouvelles surfaces** (groupe `platform.permission:marketing_os.view`, résolution `PlatformCompanyLookup` + `TenantManager::withinTenant`) : `GET …/marketing-os/assets/{asset}` (détail, avec `meta.downloadable` / `meta.text_only`) et `GET …/marketing-os/assets/{asset}/download` (flux `StreamedResponse` depuis le disk privé, nom proposé dérivé du nom d'origine sanitisé — le `path` de stockage aléatoire n'est jamais exposé). `{asset}` est contraint par `whereNumber`, donc aucun segment texte ne peut être pris pour un identifiant.
- **Schéma** : migration tenant additive et idempotente `2026_10_18_120000_8675` ajoutant `marketing_assets.original_name` (nullable, **sans backfill** : `downloadName()` reconstruit un nom depuis le titre pour les ressources antérieures).
- **Scénarios automatisés** (`api/tests/Feature/Marketing/MarketingOsPlatformTest.php`, 3 cas ajoutés) : téléchargement nominal d'une image téléversée — le **contenu réellement servi** et le nom d'origine dans `Content-Disposition` sont vérifiés (un 200 avec corps vide serait un faux positif) ; **isolation inter-tenant** — l'identifiant d'une ressource de B rappelé depuis la surface de A renvoie **404** en détail comme en téléchargement, tandis que l'accès légitime de B reste **200** (fermer la fuite sans casser le propriétaire) ; détail d'une ressource **hors de la fenêtre de pagination** de la liste, et **404 motivé** (`marketing.os.asset_has_no_file`) pour une ressource texte (script, prompt, légende) qui n'a pas de binaire. Un binaire purgé renvoie également 404 (`asset_file_missing`) plutôt qu'une 500.

Note 2026-10-15 (issue #8476→#8486, PR #8487, BC-36 TRADE) : nouvelle verticale « International Trade OS » — noyau commercial partagé import/export et B2B domestique (spec `docs/specifications/VERTICAL_TRADE_OS.md`, audit `docs/audits/TRADE_OS_AUDIT_2026-10-14.md`) —
- **Privée tenant** (`api/routes/modules/trade.php`, auth sanctum + `tenant` + gate `module.trade` fail-closed (flag `companies.features.trade`, tenant sans le flag → 403 `MODULE_DISABLED`) + RBAC par opération `trade.role:purchase|sales|logistics|admin` via `TradeRoleResolver` deny-by-default) : `GET/POST /api/v1/trade/rfqs`, `POST /api/v1/trade/rfqs/{rfq}/send` (liens de réponse retournés EN CLAIR **une seule fois**, jamais relisibles), `GET /api/v1/trade/rfqs/{rfq}`, `GET/POST /api/v1/trade/quotes`, `GET /api/v1/trade/quotes/{quote}`, `POST /api/v1/trade/quotes/{quote}/accept` (crée la commande), `GET/POST /api/v1/trade/cost-estimates`, `GET /api/v1/trade/cost-estimates/{id}`, `GET /api/v1/trade/customs/checklist`, `GET /api/v1/trade/meta/integrations` (état RÉEL des 4 adaptateurs, aucun secret). `?direction=incoming|outgoing` sélectionne la vue acheteur/vendeur sur les MÊMES objets (une entreprise peut importer ET exporter, rôle non irréversible). Isolation tenant `BelongsToCompany` : id d'une autre entreprise → **404, jamais 403**. Honnêteté : chaque poste de coût porte sa `source` (`confirmed|estimated|user_input|unavailable`), `duty_rate_available=false` tant qu'aucune source de tarifs n'est configurée, `fx.rate`/`fx.date`/`fx.source` tracés — un poste indisponible n'est jamais chiffré.
- **Superadmin** (groupe `/platform`, `auth:super_admin_api`, perm `platform.permission:companies.view`) : `GET /api/v1/platform/trade/overview` (compteurs agrégés par tenant — entreprises portant le flag `trade`, répartition par statut deals/RFQ/offres/commandes, `limit` borné à 500) et `GET /api/v1/platform/trade/integrations` (état des adaptateurs + identité du manifest). **Compteurs uniquement** : aucun prix, offre, message ni document d'un client n'est lisible par l'administration plateforme ; l'accès à un dossier précis relève d'une impersonation auditée.
- **Enregistrement** : 3 points — `config/feature-flags.php`, `Company::KNOWN_MODULES`, `ModuleRegistry` (`known_order` 24) ; provider `TradeServiceProvider` + gate `module.trade` (middleware dans le module, garde #8059) ; arête `BC-36 → BC-02` déclarée dans la matrice MAT-002.
- **Intégrations externes** : `TradeIntegrationRegistry` lit `config('services.trade_*')`. **Aucun service payant souscrit, aucune clé inventée** — les 4 adaptateurs (taux de change, tarifs douaniers, vérification d'entreprises, cotations transport) sont livrés en mode dégradé explicite (`manual`/`null`) et déclarés NON configurés : une intégration absente est présentée comme **indisponible** sur toutes les surfaces, jamais masquée par des données simulées.
- Couverture : `api/tests/Unit/Trade/TradeSurveyTest.php` (11 tests — les 3 critères d'acceptation du périmètre International/Domestique, comportement du moteur de survey, parité i18n ×4, garde anti-sur-promesse `mobile_field` jamais suggéré), `TradeVerticalConsistencyTest.php` (conformité du manifest au contrat Core v2, données sensibles déclarées, les 3 points d'enregistrement obligatoires, bijection rôles ↔ permissions), `api/tests/Feature/Security/TradeTenantIsolationTest.php` (6 tests — isolation réelle entre deux entreprises), `TradeIncotermTest` / `TradeReferenceTest`.

Note 2026-10-10 (issue #8379, PR #8378, BC-34@@FUND@@) : nouvelle verticale « Cagnottes solidaires » — surface API privée de gestion + surface publique isolée + webhooks providers (spec `docs/specifications/SOLUTION_FUNDRAISING.md`, backlog `docs/specifications/FUNDRAISING_TASKS.md`) —
- **Privée** (gestion tenant : auth sanctum + `tenant` + `module.fundraising` fail-closed (flag `companies.features.fundraising`, tenant sans le flag → 403) + RBAC `api.manager:principal,rh`, policies Fundraiser/FundraisingPayout) : `GET/POST /api/v1/fundraising/fundraisers`, `GET/PUT /api/v1/fundraising/fundraisers/{id}`, cycle de vie `POST …/{id}/publish|pause|close|cancel` (cancel refusé dès qu'une contribution est confirmée — argent = strict), `GET …/{id}/contributions`, `POST /api/v1/fundraising/contributions/{id}/confirm` (règlement manuel espèces/virement par le responsable), reversements `GET/POST …/{id}/payouts` (règle : montant ≤ solde disponible, jamais au-delà de l'objectif collecté) puis transitions `POST /api/v1/fundraising/payouts/{id}/process|mark-paid|fail|cancel`. DTOs privés allowlist ; isolation tenant fail-closed (BelongsToCompany) : id d'un autre tenant → 404.
- **Publique isolée** (aucun auth ni middleware tenant, throttle `shop-public`, résolution tenant par annuaire public `fundraiser_public_links` slug→company, garde 404 uniforme si flag coupé ou cagnotte non publiée) : `GET /api/v1/public/fundraisers/{slug}` (fiche + compteurs, DTO public allowlist — jamais company_id/ids internes), `GET …/{slug}/supporters` (mur des soutiens, prénom masqué par défaut, montants publics seulement si le donateur l'a accepté), `POST …/{slug}/contribute` (initiation : garde-fous montant min/max, fenêtre de collecte, honeypot anti-bot ; méthodes `card` → session Stripe Checkout, `mobile_money` → push USSD sandbox, `cash`/`bank_transfer` → instructions de règlement manuel), `GET /api/v1/public/contributions/{reference}` (polling du statut, référence `FC-XXXX`).
- **Webhooks providers** (groupe `throttle:webhooks-inbound`, PA2-API-005) : `POST /api/v1/webhooks/fundraising/{provider}` (`stripe` HMAC `Stripe-Signature` v1 avec rotation, tolérance ±300 s ; `mobile_money` HMAC `X-Signature`) — signature invalide ou secret absent → **401** `WEBHOOK_SIGNATURE_INVALID` (fail-closed #2614), provider inconnu → 404, référence inconnue ou événement inactionnable → 200 `ignored`, application idempotente `(provider, event_id)` dans `fundraising_payment_events` : double livraison sans double crédit ; règlement transactionnel `lockForUpdate` + auto-clôture à objectif atteint.
- **Enregistrement** : 4 points — `config/feature-flags.php`, `Company::KNOWN_MODULES`, `ModuleRegistry` 1.2.0 (source déclarative unique, FR-6), provider `FundraisingServiceProvider` + gate `module.fundraising` (middleware vivant dans le module, garde #8059).
- Couverture : `api/tests/Feature/Fundraising/FundraisingDomainTest.php` (schémas tenant/public, défauts modèles, flag, policy), `FundraisingApiTest.php` (CRUD privé, RBAC, isolation, cycle de vie, cancel refusé avec contributions), `FundraisingPublicFlowTest.php` (bout-en-bout : publication → contribution publique carte/mobile money/manuelle → règlement → mur des soutiens → reversement), `FundraisingWebhookTest.php` (HMAC valide/invalide/absent, idempotence, ignored, routing tenant), `api/tests/Unit/Fundraising/FundraisingSupportTest.php` (SlugGenerator, ReferenceGenerator, factory de passerelles, garde-fous).

Note 2026-09-15 (issue #7432, BC-04 HR) : la Formation devient un module HORIZONTAL de bout en bout —
- `PATCH /api/v1/platform/companies/{id}/features` : `training` est désormais un module **connu** (`Company::KNOWN_MODULES`) et enregistré (`config/feature-flags.php`) — le switch admin PERSISTE réellement (`features.training` allumé/éteint) et `GET …/features` le reflète ; tout `features.training` envoyé n'est plus jeté silencieusement.
- **Contrat modifié (les deux boucles de mise à jour, contrôleur API + jumeau Blade)** : une clé ABSENTE du payload **préserve la valeur effective du tenant** (`FeatureFlag::for($company)`) au lieu d'être forcée à `false` — `rh` reste toujours `true`. Le formulaire Blade transmet donc un `0` explicite (champ caché) pour chaque module non verrouillé, afin de continuer à distinguer « décoché » de « non mentionné » (`test_update_disables_a_module_explicitly_sent_as_zero`).
- `GET /api/v1/auth/me` (contexte tenant) expose `features.training` ; `POST /api/v1/company/modules/training/activate` (auto-activation client, #7322) écrit les **deux** sources de vérité : `metadata.modules.training` ET `companies.features.training` (miroir `HORIZONTAL_TOOL_FEATURES`).
- Matrice offre × formation : **arbitrage acté sur la branche par un commit concurrent** — `training` reste réservé au plan `enterprise` (`FeaturePlanMatrixSeeder` inchangé, verrouillé par `TrainingModuleRegistryTest::test_plan_matrix_arbitration_keeps_training_enterprise_only`). La consigne de ce lot (horizontale ⇒ disponible sur les 4 plans, seeder + migration de rattrapage) n'a **pas** été imposée pour ne pas écraser une décision de tarification déjà testée par un autre agent : elle est fournie hors commit dans `tasks/leopardo-batch/7432-artifacts/` et attend l'arbitrage du coordinateur.
- Décision « solo » (#7423) : la Formation reste un outil d'ÉQUIPE (`Company::TEAM_TOOLS`) — un tenant solo ne l'obtient pas (`HorizontalToolSelection::resolve()`).
- Couverture : `api/tests/Feature/Tenant/TrainingHorizontalModuleTest.php` (6 cas), `api/tests/Feature/PlatformCompanyFeatureApiTest.php` (`test_training_feature_is_persisted_and_exposed`, `test_omitted_modules_keep_their_current_value`), `api/tests/Feature/PlatformCompanyEditTest.php` (jumeau Blade), `api/tests/Feature/Training/TrainingModuleRegistryTest.php` (registre + arbitrage de plan, commit concurrent).

Note 2026-09-14 (issue #7301, BC-11 CRM) : `POST /api/v1/marketing/leads` (vitrine, server-to-server, public, `throttle:webhooks-inbound`) ne perd plus de lead quand le webhook marketing n'est pas configuré —
- Secret configuré (`services.marketing_lead_webhook.secret` ← `MARKETING_LEAD_WEBHOOK_TOKEN`) : contrat **inchangé et fail-closed** (#3888) — `Authorization: Bearer <secret>` ou `X-Marketing-Lead-Token` requis ; secret invalide ou absent → **400** `Invalid signature`, **aucune** ligne `marketing_leads`.
- Secret ABSENT (prérequis de déploiement non satisfait — constat production #7301) : le payload est **PERSISTÉ** (`201` avec `data.id`/`data.external_id`/`data.status` — le lead est retrouvable par son id, critère d'acceptation #7301) au lieu du **503** `MARKETING_WEBHOOK_NOT_CONFIGURED` qui faisait perdre tous les leads d'acquisition ; une **alerte** critique est émise (`marketing.lead.ingest_unauthenticated` : log `critical` + POST best-effort vers `MARKETING_ALERT_WEBHOOK_URL` quand la variable est configurée, jamais bloquant pour la réponse).
- Échec de persistance (exception) → alerte `marketing.lead.persist_failed` (et non plus une simple ligne `Log::error`) + réponse **500** `processing_error` : la perte d'un lead est toujours visible.
- Bornes d'entrée inchangées et toujours vérifiées : payload > 1 MiB → **413**, JSON invalide → **400**, horodatage `X-Webhook-Timestamp` hors fenêtre → **400**, type de lead inconnu → **422**, redelivrance identique → rejeu idempotent (aucun doublon d'`external_id`).
- Couverture : `api/tests/Feature/Marketing/MarketingLeadControllerTest.php` — `test_it_persists_the_lead_when_the_shared_secret_is_not_configured` (non-régression #7301 : 201 + ligne en base), `test_it_alerts_when_the_shared_secret_is_not_configured` (log `critical`), `test_it_relays_the_alert_to_the_configured_webhook` (relais `MARKETING_ALERT_WEBHOOK_URL`), `test_it_does_not_alert_when_the_secret_is_configured` (aucune alerte parasite), `test_it_rejects_an_invalid_shared_secret` (400 sans écriture).

Note 2026-09-10 (BC-27 SHOWCASE V-MEDIA, issue #6872, PR #7178) : nouvelle surface API medias de vitrine —
- Privee (gestion tenant : auth sanctum + `module.showcase` fail-closed + RBAC `api.manager:principal,rh`) : `GET /api/v1/showcase/media` (liste des medias du perimetre, filtre `kind` logo|section + `section_id`), `POST /api/v1/showcase/media` (upload multipart, 201) et `DELETE /api/v1/showcase/media/{id}` (204). Le DTO prive `ShowcaseMediaResource` est une allowlist : ni `disk`, ni `path`, ni `company_id` (test de non-fuite dedie).
- Contraintes de validation : png/jpg/jpeg/webp seulement, svg reserve au logo (`kind=logo`) et refuse si le contenu embarque du script/entite active ; 2 Mo (logo) / 5 Mo (section) ; nom d'origine sanitise, nom stocke aleatoire ; stockage sur le disk prive `local` (hors webroot). Types/poids/extension hors contrat → 422.
- Publique isolee (aucun auth, throttle `shop-public`, DTO binaire) : `GET /api/v1/public/vitrine/{slug}/media/{id}` — 404 si la vitrine n'est pas publiee, jeton d'apercu prive `?token=` accepte sur brouillon (reponse `no-store`), en-tetes de cache/immutabilite sur une vitrine publiee, `Content-Security-Policy` sandbox sur les svg.
- Isolation tenant fail-closed (BelongsToCompany + policy) : id d'un media d'un autre tenant ou d'une autre vitrine → 404 ; flag `companies.features.company_showcase` a off → 403.
- Couverture : `api/tests/Feature/Showcase/ShowcaseMediaApiTest.php` (7 cas : type/poids refuses, svg actif refuse, isolation tenant + RBAC + flag, upload + lecture publique d'une vitrine publiee, refus si brouillon, non-fuite disk/path/company_id, cross-showcase).

Note 2026-09-08 (BC-27 SHOWCASE, issues #6866/#6867, PR #7029) : nouvelle surface API vitrine tenant + publique isolee —
- Privee (gestion tenant : auth sanctum + flag `companies.features.company_showcase` fail-closed + RBAC `api.manager:principal,rh`, policy CompanyShowcasePolicy) : `POST /api/v1/showcase` (creation 1-clic idempotente de la vitrine du tenant, slug = slug tenant, 201/200) et `GET /api/v1/showcase` (etat courant) ; sections `GET/POST /api/v1/showcase/sections`, `PATCH/DELETE /api/v1/showcase/sections/{id}`, `POST /api/v1/showcase/sections/reorder` (ids = ensemble exact des sections existantes sinon 422, transaction) — chaque `content` valide contre le JSON Schema versionne par type (hero, features, gallery, testimonials, contact, footer ; schema_version 1) via ShowcaseSectionSchemaValidator (types, requis, `additionalProperties:false` → cles inconnues 422, bornes maxLength/maxItems/minItems).
- Publique isolee (aucun auth tenant, throttle `shop-public`, DTO allowlist VitrinePublicResource — jamais id/company_id/timestamps) : `GET /api/v1/public/vitrine/{slug}` (slug regex `[A-Za-z0-9\-_]{1,160}`), 404 si vitrine non publiee.
- Isolation tenant fail-closed (BelongsToCompany) : id d'une section d'une autre societe → 404 (jamais 403) ; cache public invalide a chaque mutation d'une vitrine publiee.
- Couverture : `api/tests/Feature/Showcase/ShowcaseApiTest.php` (creation 1-clic, idempotence, RBAC), `ShowcaseSectionApiTest.php` (CRUD, RBAC, 422 schema, isolation, flag off → 403, DELETE 204), `ShowcasePublicApiTest.php` (shape publique, non-fuite, 404 draft/inexistant, cache), `CompanyShowcaseDomainTest.php` + `api/tests/Unit/Showcase/ShowcaseSectionSchemaTest.php` (schema valide/invalide par type).

Note 2026-09-01 (issue #6662, PR #6663) : nouvelle surface publique « solutions sectorielles » —
- `GET /api/v1/solutions` : catalogue des solutions (allowlist serveur, fail-closed).
- `GET /api/v1/solutions/{code}/survey` : questions + catalogue de packages.
- `POST /api/v1/solutions/{code}/survey` : reponses → pack suggere (moteur de regles deterministe, aucune IA, aucune donnee tenant).
- `GET /api/v1/solutions/{code}/pack?packages=k1,k2` : guide PDF du pack (dompdf, i18n serveur `solutions.*`).
Public sans auth (pre-qualification vitrine), throttle 10/min. Couverture : `api/tests/Feature/Solutions/SolutionSurveyEndpointTest.php` (8 tests) + `api/tests/Unit/Core/Solutions/SolutionSurveyEngineTest.php` (4 tests).

  
## Paramétrage des offres tarifaires (#7430)

Les offres ne sont plus seedées : elles se **pilotent** par l'API plateforme
(super-admin), et chaque écriture est auditée.

| Cas | Attendu |
|---|---|
| `POST /platform/plans` (nom, prix, limite, essai, features) | 201, ligne créée, `audit_logs` `plan.created` |
| nom déjà pris | 422 (`name`), aucune écriture |
| prix négatif / essai > 365 j | 422 sur le champ concerné |
| `PATCH /platform/plans/{plan}` partiel | 200, seuls les champs envoyés changent, `plan.updated` avec avant/après |
| `PATCH` avec un nom déjà pris | 422, aucune écriture |
| `POST …/duplicate` | 201, copie nommée « … (copie) », **`is_active = false`** |
| `POST …/archive` | 200, `is_active = false`, la ligne existe toujours |
| `DELETE …/{plan}` **utilisée** (société rattachée ou abonnement sur le code) | **409**, aucune suppression, message orientant vers l'archivage |
| `DELETE …/{plan}` libre | 200, ligne supprimée, `plan.deleted` |
| route appelée par un employé tenant | 401/404 (jamais d'alias tenant — `RouteOwnerGuardTest`) |

Contrat OpenAPI : les 5 routes et les schémas `PlatformPlanWrite` /
`PlatformPlanResponse` sont déclarés dans `api/openapi.yaml` (garde
`Route → OpenAPI coverage`).

## Objectif   

Note 2026-08-26 (issue #5588, lot durcissements) : la surface API kiosque et recrutement public a change —
- `POST /api/v1/kiosks` (register) : le `device_code` n'est plus stocke en clair (sha256 deterministe au repos, migration tenant `2026_08_26_000001_5588`) ; le code en clair n'est retourne qu'a la creation (provisioning), les lookups API/web hach entree (`AttendanceKiosk::hashDeviceCode`).
- `GET/POST /api/v1/kiosks/{deviceCode}/roster|punch|announcements` : resolution par hash de l'entree (URL en clair inchangee pour les kiosques) ; les lignes legacy non backfillees sont hors contrat (404).
- `POST /api/v1/public/careers/{companySlug}/jobs/{jobPosting}/apply` : `resume_url` porte la garde anti-SSRF `NotPrivateUrl` (https public uniquement ; IP privees/loopback/link-local/metadata cloud et hotes `.local/.internal/.lan` refuses → 422).
- Documentation API web : `/docs`, `/api-explorer`, `/tester-guide`, `/docs/openapi.yaml` exigent l'authentification en production (403 anonyme, Gate `viewApiDocs`) ; restent publiques hors prod.
- Web kiosk : `GET /kiosk/{deviceCode}` et `POST /kiosk/{deviceCode}/punch` resolvent par hash du device_code.

Definir une couverture backend exhaustive pour la CI GitHub Actions, alignee sur les roles reels de l'application, les domaines metier critiques et les risques multitenant.

Note 2026-06-28 : Migration des modeles d'authentification (User/Employee) vers l'architecture DDD dans Core/Auth terminee.

Note 2026-08-22 (stabilisation CI, PR #5295) : les endpoints publics OIDC `GET /sso/oidc/{companyId}/authorize` et `GET /sso/oidc/{companyId}/callback` portent explicitement `throttle:10,1`; `SsoCallbackThrottleTest` vérifie ce contrat anti-abus. Le contrat `api/openapi.yaml` reste parsable par Redocly après fusion des chemins dupliqués, correction des nullable OpenAPI 3.0 et alignement des paramètres recruitment; le miroir et les SDK JavaScript/Python sont régénérés.

Note 2026-08-31 (BC-16 EDU, EduManager — PR #6378) : nouvelle surface API verticale `EduManager` (`api/routes/modules/edu_manager.php`, préfixe `/edu-manager`, middleware `throttle:api → auth:sanctum → token.refresh → tenant → throttle:api-plan → module.edumanager`). 77 routes : référentiel (campuses, academic-years, subjects, classes + affectation enseignants, students + responsables légaux), admissions (CRUD + convert → student), présence (index/store par classe + correct), emplois du temps (course-slots), évaluations & notes versionnées, bulletins (report cards + publication), frais & contrat Accounting (fees), import/export sécurisé, marketing admissions, notifications & portail guardian (tokens d'accès). Les scénarios CI associés vivent dans `api/tests/Feature/EduManager/*` (`EduApiTest`, `EduCampusInvariantTest`, `EduAttendanceServiceTest`, `EduGradeServiceTest`, `EduImportExportTest`, `EduGuardianPortalApiTest`, `EduFeeApiTest`, `EduMarketingApiTest`, `EduNotificationApiTest`, ...) et couvrent : RBAC scolaire (director/headmaster/teacher/guardian), isolation tenant (404 sûr cross-tenant), invariants de présence/notes/bulletins, idempotence import/export et 401/403 feature-gate. Actif via le flag `companies.features.edumanager` (kill switch).

Note 2026-08-30 (BC-26 DELIVERY, DELIVERY-101/#6282) : nouvelle surface API du module de
livraison generique — smoke `GET /api/v1/delivery/ping` (feature flag `companies.features.delivery`,
403 FEATURE_NOT_ENABLED sans flag) ; les API livraisons/tournees/tracking/COD/rapports
(`/api/v1/deliveries/*`) arrivent dans les lots suivants (DELIVERY-201..208).
Note 2026-08-28 (lot CRM client V0/V1 — issues #5722/#5723/#5724/#5726) : nouvelle surface API CRM tenant —
- `POST /api/v1/crm/consents` (accord/refus) + `POST /api/v1/crm/consents/{id}/revoke` : consentements par (contact, canal, finalité), historique immuable `audit_logs` (RGPD art. 7), aucun envoi sans consentement (fail-closed) ;
- `GET/POST/PUT/DELETE /api/v1/crm/segments*` + `POST /api/v1/crm/segments/{id}/rebuild` + `GET /{id}/members` : définitions JSONB strictement allowlistées (aucun SQL utilisateur), versionnées (snapshot reproductible), membership tenant-scopée ;
- `GET/POST/PUT/DELETE /api/v1/crm/campaigns*` + `start|pause|resume|cancel|finish` + `report` : cycle de vie strict (transitions invalides 422), audience segment OU explicite filtrée au consentement au start, envoi stoppable et observable ;
- `POST /api/v1/crm/email/transactional|marketing` : marketing soumis au consentement + suppression (adresse hashée SHA-256, aucune PII) + quotas par tenant/heure (429 `EMAIL_RATE_LIMITED`) ;
- `POST /api/v1/crm/email/webhook` (secret partagé `X-Leopardo-Webhook-Secret`) et `POST /api/v1/crm/email/unsubscribe` (jeton HMAC) : endpoints publics par design, bounce/complaint/unsubscribe → suppression + propagation aux envois de campagne ;
- RBAC : lecture = `api.manager` (tout manager du tenant) ; écritures/actions = `api.manager:principal,marketing` + Policies dédiées ; isolation tenant `BelongsToCompany` (404 cross-tenant testé).
- Couverture : `api/tests/Feature/CRM/*` (consentements, segments, campagnes, email) + `api/tests/Unit/CRM/*` (grammaire de segment) — cycle de vie, RBAC, isolation, validation stricte, audit.

## Perimetre

- API publique
- API authentifiee tenant
- RBAC et isolation multitenant
- Parcours critiques RH
- Endpoints techniques et resilients
- Contrats JSON consommes par le mobile
- Contrats d'auth et de session de la plateforme admin

## Roles a couvrir 

1. Super Admin
2. Owner / Company Admin
3. HR Manager
4. Manager
5. Employee
6. Finance / Payroll
7. Utilisateur inactif / bloque
8. Utilisateur hors tenant / tenant etranger

## Strategie CI recommandee

1. Tests `Unit`
2. Tests `Feature`
3. Tests critiques par domaine metier
4. Tests de securite / isolation
5. Rapport CI lisible avec mapping vers les scenarios

Note 2026-05-12 : les tests Feature des modules post-sprints doivent verifier les routes reelles (`/billing/subscription/*`, `/training/courses/{id}/sessions`, actions `PUT` pour prets/frais) et rester alignes avec le schema `CreatesMvpSchema`.

Note 2026-05-14 : les endpoints sensibles utilisent des limiters nommes configurables (`auth-sensitive`, `privacy-sensitive`, `payroll-sensitive`, `platform-sensitive`, `ai-sensitive`). Les scenarios API doivent conserver au moins un test `429` sur auth publique et un test `429` sur privacy authentifie.

Note 2026-05-15 : l'API expose maintenant des headers de version (`X-API-Version`, `X-API-Supported-Versions`) et refuse un `X-API-Version` non supporte. Les routes authentifiees tenant portent aussi un limiter `api-plan` configurable par plan commercial ; garder un test `429` dedie sur un plan Starter avec seuil abaisse en test.

Note 2026-05-21 : les listes critiques consommees par mobile/admin (`employees`, `absences`, `attendance`, `me/pay-slips`, `notifications`) doivent conserver pagination, filtres, tri allowliste, payload vide et erreurs de validation couverts par `ApiListQueryContractTest`. Aucun `sort_by` libre ne doit atteindre une requete SQL.

Note 2026-05-25 : le mobile RH consomme maintenant `GET/POST /employees` pour l'equipe et `GET/POST /salary-advances` pour les demandes d'avance. Les scenarios API doivent verifier que la creation employe accepte et retourne les champs RH minimum (`contract_start`, `salary_type`, `salary_base` ou `hourly_rate`, `extra_data.department/job_title/work_location`) et que les avances employee-side restent soumises au workflow RH avec `repayment_months`.

Note 2026-05-27 : le compte employee durable consomme `PATCH /auth/profile`, `GET /me/career` et `GET /cabinet/stats`. Les scenarios API doivent verifier que les contacts personnels facultatifs (`personal_email`, `recovery_email`, `personal_phone`) sont sauvegardes, que la timeline carriere reste scopee a l'utilisateur courant et que les statistiques du placard numerique restent propres a l'employe authentifie.

Note 2026-05-27 : l'onboarding QR mobile consomme `GET /me/qr-profile`, `GET /company/qr-onboarding`, `POST /company/qr-onboarding/scan-employee`, `POST /company/qr-onboarding/create-employee` et `POST /me/company-qr/scan`. Les scenarios API doivent verifier les jetons signes/expires, le rejet des jetons modifies, le pre-remplissage manager, la creation depuis QR avec email professionnel unique et la demande d'integration employe via QR entreprise.

Note 2026-05-27 : le mobile employee consomme `GET /me/monthly-summary` pour l'ecran "Mon mois complet". Les scenarios API doivent verifier le mois vide avec `breakdown=[]`, totaux a zero, `period.from/to` stables et `year`/`month` retournes comme entiers meme quand ils viennent de query params.

Note 2026-05-27 : le cockpit manager mobile consomme `GET /attendance`, `GET /attendance/anomalies`, `GET /attendance/corrections`, `PUT /attendance/corrections/{id}/approve` et `PUT /attendance/corrections/{id}/reject`. Les scenarios API doivent verifier l'isolation tenant, l'interdiction employee, la file `pending` paginee et l'application d'une correction employee en pointage manuel recalcule.

Note 2026-05-27 : les estimations attendance doivent rester compatibles avec le pointage multi-session. Les scenarios API doivent verifier que `GET /me/daily-summary`, `GET /me/monthly-summary`, `GET /employees/{id}/daily-summary` et `GET /employees/{id}/quick-estimate` agregent toutes les sessions d'une journee, exposent `sessions_count`, et ne retombent jamais sur un filtre dur `session_number = 1`.

Note 2026-05-28 : les demandes RH visibles par mobile manager doivent etre decisionnables sans ambiguite. Les scenarios API doivent verifier que `GET /salary-advances` expose `employee`, `employee_name`, `company_id`, `requested_at`, `reason`, `amount`, `repayment_months` et que `GET /absences` expose `employee_name`, `absence_type`, periode, duree et motif. Les actions approve/reject doivent recharger le meme contexte dans la reponse.

Note 2026-05-28 : la liste mobile manager `GET /api/v1/employees` doit exposer `work_state` / `work_state_label` pour les etats `present`, `break`, `leave`, `mission`, `absent`, `offline`. Les scenarios API doivent verifier que ces etats restent scopes au tenant et que seul un manager principal peut modifier `role` / `manager_role` via `PATCH /employees/{employee}`.

Note 2026-06-01 : la liste mobile manager `GET /api/v1/employees` doit rester compatible avec `EmployeeResource` en production stricte et avec les colonnes optionnelles absentes sur un environnement partiellement migrÃ©. Les scenarios API doivent verifier que le payload pagine expose les champs utiles au mobile (`company_id`, contacts personnels, salaire, horaire, biometrie, `extra_data`, `work_state`) sans erreur de modele partiellement charge et sans fuite inter-tenant. Les selects relationnels `company` / `schedule`, la recherche et le tri attendance doivent rester proteges par `Schema::hasColumn` afin de ne pas casser Render quand un tenant historique n'a pas encore toutes les colonnes optionnelles.

Note 2026-06-07 : la liste mobile manager `GET /api/v1/employees` doit aussi exposer un contexte entreprise complet (`company`, `currency`, `features`) en reutilisant l'entreprise courante resolue par le middleware tenant. En shared PostgreSQL, ne pas eager-loader `Company` via le `search_path` tenant : un schema `shared_tenants` peut masquer `public.companies` et produire `company=null` dans le mobile.

Note 2026-06-01 : les documents de paiement asynchrones Plan 62 consomment `GET /api/v1/me/payment-documents`, `GET /api/v1/me/payment-documents/{paymentDocument}/download`, `GET /api/v1/payments/{payrollRun}/documents` (chemin canonique depuis #2201, ex-`/payroll-runs/{payrollRun}/payment-documents` supprimé). Les scenarios API doivent verifier les statuts `pending/generating/available/failed`, le telechargement uniquement quand le fichier existe, l'isolation employee/tenant et la creation d'un document `advance_receipt` lors de `PUT /salary-advances/{id}/mark-paid`.

Note 2026-06-01 : le Plan 63 durcit les pics de charge. Les scenarios API/ops doivent verifier que `GET /api/v1/health` expose les profondeurs des queues `documents`, `pdf`, `payroll`, `notifications`, `webhooks`, `default`, que `queue:health-check` retourne `failed_jobs`, que `GET /api/v1/dashboard/manager-digest` reste tenant-scope malgre le cache court, et que `GET /api/v1/schedules` invalide son cache apres create/update/delete.

Note 2026-06-01 : le Plan 67.5 fige la preuve notifications mobile production. Les scenarios API doivent verifier `POST/GET/DELETE /api/v1/device-tokens`, `POST /api/v1/push-notifications/send`, l'upsert FCM avec `company_id` quand la colonne existe, la suppression scopee a l'utilisateur courant et l'audit `CommunicationService`. Le garde mobile associe est `dev-hub/tools/validate-mobile-notification-production-proof.ps1`.

Note 2026-06-01 : les endpoints platform detail `GET /api/v1/platform/companies/{company}/health`, `GET/PATCH /subscription` et `GET/PATCH /features` doivent verifier que `Company` est toujours charge via `PlatformCompanyLookup` depuis `public.companies`, meme apres creation client ou requete tenant. Les scenarios super-admin doivent tester creation entreprise puis ouverture immediate de la fiche client par UUID.

Note 2026-06-06 : la creation platform admin `POST /api/v1/platform/companies` est multi-pays. Les scenarios super-admin doivent verifier qu'un payload mobile minimal peut creer un client non DZ en `trial` ou `active`, que `language`, `currency` et `timezone` sont derives par `CountryDefaults` quand ils sont omis, et qu'aucun fallback universel DZD/Africa-Algiers n'est reintroduit.

Note 2026-06-07 : le smoke lancement peut enregistrer un kiosque temporaire via `POST /api/v1/kiosks` avec le manager demo quand `IncludeKioskProvisioning` est active, puis verifier `GET /api/v1/kiosks/{deviceCode}/roster` et `GET /api/v1/kiosks/{deviceCode}/announcements` avec le `X-Kiosk-Token` recu. Les scenarios kiosque doivent rester tolerants aux tenants historiques dont les colonnes biometrie employees ou la table `kiosk_announcements` ne sont pas encore presentes, afin de retourner un payload exploitable plutot qu'un 500 Render.

Note 2026-06-07 : les endpoints kiosque token-only doivent resoudre l'entreprise liee au device depuis `public.companies`, pas via une relation Eloquent dependante du `search_path` courant. Les scenarios Render/shared PostgreSQL doivent couvrir `register -> roster -> announcements` pour eviter qu'un schema `shared_tenants` masque `public.companies` et provoque un 500.

Note 2026-06-07 : `GET /api/v1/kiosks/{deviceCode}/announcements` doit aussi tolerer une table `kiosk_announcements` tenant historique dont les colonnes de filtrage ou tri (`is_active`, `starts_at`, `expires_at`, `priority`, `created_at`) ne sont pas encore presentes. Le contrat attendu reste une reponse 200 avec `data=[]` ou des annonces serialisees, jamais un 500.

Note 2026-06-07 : si `kiosk_announcements` existe sans colonne `company_id`, l'endpoint kiosque doit retourner `data=[]`. Une annonce non scoppable ne doit jamais etre renvoyee par defaut, car cela risquerait une fuite inter-tenant.

Note 2026-08-03 : le workflow Onboarding Smoke Test doit verifier php artisan leopardo:migrate --seed --demo dans Docker Compose avec PostgreSQL shared. La commande doit creer public et shared_tenants de facon idempotente, puis purger et reconnecter pgsql apres chaque changement runtime de search_path avant de lancer les migrations public, tenant puis demo. Les migrations tenant doivent utiliser un search_path strict shared_tenants pour que Schema::hasTable() ne voie pas une table homonyme dans public; les seeders repassent ensuite en shared_tenants,public pour lire les catalogues publics. Le seed demo doit aussi verifier que notification_preferences accepte l'upsert (company_id, employee_id) utilise par les preferences mobiles.

Note 2026-06-07 : les annonces kiosque sont une fonctionnalite non critique. Si une table tenant historique reste non queryable malgre les gardes de colonnes, l'endpoint doit journaliser l'erreur et retourner `data=[]` afin que le kiosque puisse continuer roster/pointage sans page bloquee.

Note 2026-06-01 : le resume paie mobile manager `GET /api/v1/payroll/mobile-summary` doit rester tolerant aux tenants historiques partiellement migres. Les scenarios API doivent verifier que `PayrollCycleService` ne selectionne que les colonnes employees existantes (`manager_id`, `salary_type`, `salary_base`, `hourly_rate`, noms) et retourne un payload vide ou partiel exploitable au lieu d'un 500.

Note 2026-06-01 : les soldes paie mobiles doivent reutiliser `currentCompany()` quand le middleware tenant a deja resolu l'entreprise. Les scenarios API shared PostgreSQL doivent eviter toute regression ou `$employee->company` recharge `Company` depuis un `search_path` tenant pouvant masquer `public.companies`.

Note 2026-06-01 : `GET /api/v1/employees/{employee}/balance` et `GET /api/v1/payroll/mobile-summary` sont des surfaces mobiles manager critiques. Les scenarios doivent verifier que le parametre de route `{employee}` est correctement resolu, et qu'une erreur de calcul d'un employe n'entraine pas un 500 global de la synthese.

Note 2026-06-01 : `GET /api/v1/launch-readiness` est un cockpit lancement tenant-scope. Les scenarios doivent verifier qu'il reutilise l'entreprise courante du middleware tenant, qu'il ne depend pas d'un rechargement `Company` vulnerable au `search_path`, et qu'il reste tolerant aux colonnes paie employees absentes pendant les migrations progressives.

Note 2026-07-23 (PA2-COMM-011) : `POST /api/v1/announcements` accepte desormais `status` (`draft`/`scheduled`/`published`) et `scheduled_at`, avec deux nouvelles actions `POST /api/v1/announcements/{id}/publish` et `POST /api/v1/announcements/{id}/cancel` (auteur ou principal/RH uniquement). Les scenarios API doivent verifier : une annonce `draft` ne fan-out aucune notification a la creation ; une annonce `scheduled` ne publie qu'une fois `scheduled_at` echu, via la commande `announcements:publish-scheduled` (couvert cote backend par `AnnouncementControllerTest`, pas encore par un scenario CI dedie multi-tenant) ; `GET /api/v1/announcements` ne remonte les lignes `draft`/`scheduled`/`cancelled` d'un autre auteur qu'aux managers `principal`/`rh` ; une annonce deja `published` ne peut pas etre annulee retroactivement (422 attendu).

Note 2026-07-25 (PA2-PAY-003) : `GET /api/v1/payroll/cycles/preview` permet a un manager de previsualiser une regle de cycle candidate (`pay_cycle`/`pay_day`/`week_start`, tous optionnels) avant de la sauvegarder via `PUT /api/v1/payroll/cycle-settings`. Les scenarios API doivent verifier : sans parametre, la reponse reflete les reglages actuellement persistes de l'entreprise (pas de defaut code en dur) ; un override (ex. `pay_cycle=weekly`) n'est jamais ecrit dans `companies.metadata.payroll` (verifie via un `GET /api/v1/payroll/cycle-settings` immediatement apres) ; `estimated_total_gross`/`employee_count` n'incluent que les employes actifs (les employes `archived` sont exclus) ; un `pay_cycle` hors `daily/weekly/monthly` renvoie 422 ; un employe (non manager) recoit 403.

## Matrice complete des scenarios backend

### 1. Sante technique et bootstrap

- `GET /api/health` retourne 200 avec structure attendue
- `GET /api/v1/health/live` retourne 200 (liveness probe, pas de verification DB)
- `GET /api/v1/health/ready` retourne 200 si DB accessible, 503 sinon (readiness probe)
- Application demarre avec migrations `public` puis `tenant`
- Redis / cache / queue sync ne cassent pas les endpoints critiques
- Une erreur de bootstrap ne fuit pas d'informations sensibles
- Le middleware `RequestIdMiddleware` ajoute un header `X-Request-Id` a chaque reponse API
- Le middleware `ApiVersionMiddleware` ajoute `X-API-Version: v1` et `X-API-Supported-Versions`
- Une requete avec `X-API-Version: v2` sur `/api/v1/*` retourne `400 UNSUPPORTED_API_VERSION`
- Un `X-Request-Id` fourni dans la requete est reechoe dans la reponse
- `GET /docs` publie Swagger UI sans authentification
- `GET /docs/openapi.yaml` sert la specification canonique `api/openapi.yaml` sans copie divergente

### 2. Auth publique et onboarding

- Register public succes avec creation tenant
- Register refuse si email deja utilise globalement
- Register refuse si payload invalide
- Login succes pour chaque role autorise
- Login refuse pour mot de passe invalide
- Login public retourne `429` apres depassement du limiter `auth-sensitive`
- Une route authentifiee retourne `429` apres depassement du limiter `api-plan` du plan client
- Login refuse pour compte inactif ou bloque
- `me` retourne le bon role, tenant, permissions et contexte
- Logout invalide le token en cours

### 3. RBAC par role

- Super Admin peut acceder aux ressources globales seulement
- Owner/Admin peut administrer son tenant sans acceder au global
- HR peut gerer employes et conges selon permissions
- Manager peut consulter/valider seulement son equipe
- Employee ne peut acceder qu'a ses propres donnees
- Finance peut consulter paie si activee
- Toute elevation de privilege est refusee en `403`
- **`manager_role=superviseur` scope equipe (PA2-SEC-003, `SupervisorScopedRbacTest`)** : un manager `superviseur` ne voit/agit que sur l'equipe dont il est le `manager_id` direct (lui-meme inclus), miroir du scoping `manager_role=dept` (PA2-SEC-002) mais au niveau rapport direct plutot que departement. Couvre `Employee::isSuperviseur()/isSupervisorScoped()/managesEmployeeDirectly()/managesTeamMemberOf()`, le scope reutilisable `Employee::scopeVisibleToManager()` (fail-closed : aucun rapport direct = aucun resultat, jamais un fallback company-wide), et son branchement dans `EmployeePolicy`, `AttendancePolicy`, `EvaluationPolicy` + les controllers `EmployeeController`, `EvaluationController`, `AttendanceController`, `ScheduleController#assignEmployees`. `AttendanceAnomalyService::summarize()` et `AttendanceMonthlyReportService::build()` recoivent l'Employee agissant (plus un `departmentId` brut) pour propager ce scoping. `DepartmentController`/`DepartmentPolicy` restent company-wide pour un superviseur (pas de departement propre).

### 4. Isolation multitenant

- Un token du tenant A ne voit jamais les ressources du tenant B
- Les recherches par identifiant refusent les objets externes au tenant
- Les ecritures inter-tenant sont refusees
- Les user lookups / shared tables restent coherents
- Les migrations tenant ne polluent pas `public`

### 5. Employes et organisation

- Liste employees avec pagination, tri, filtre
- Liste employees refuse les tris non allowlistes et retourne un payload vide stable quand la recherche ne matche rien
- Organigramme retourne uniquement les employes du tenant courant et construit l'arbre sans scans repetes par noeud
- Chaine manager et subordonnes refusent les IDs hors tenant
- Creation employee avec validations metier
- Creation employee depuis mobile/RH avec date d'embauche, matricule, type de paie, salaire/taux horaire et metadonnees poste/departement/lieu
- Creation employee depuis QR employe : le QR pre-remplit le profil, le manager renseigne un email professionnel unique et les donnees contractuelles, puis l'API cree l'employe dans le tenant du manager.
- Demande d'integration via QR entreprise : un employe authentifie soumet une demande rattachee a l'entreprise cible sans valider automatiquement l'embauche.
- Mise a jour employee avec verifications unicite/global email
- Desactivation / reactivation employee
- Consultation detail employee selon role
- Refus d'acces pour employee sur dossier d'un autre employee

### 6. Presence / attendance

- Check-in succes
- Check-out succes
- Pointage multi-session : apres un check-out, un employe peut recreer une session le meme jour avec `work_type` (`resume`, `overtime`, `mission`, `travel`) et un `session_number` incremente.
- `GET /attendance/today` expose `sessions` et `summary` pour afficher details de journee, pauses, heures supp et session ouverte sur mobile.
- Les resumes et estimations `me` / `employees/{id}` additionnent toutes les sessions de la journee et retournent `sessions_count`, heures travaillees, heures supplementaires et gains sans ignorer les sessions 2+.
- Double check-in interdit
- Check-out sans check-in interdit
- Historique presence retourne des donnees coherentes
- Historique presence supporte filtre statut, intervalle de dates, tri allowliste, pagination et payload vide
- Resume du jour correct selon fuseau et etat
- Conflits ou doublons geres sans corruption des donnees
- `POST /attendance/corrections` permet a un employe de demander une modification de pointage sans ecriture directe sur le log, avec refus des heures futures, du checkout avant check-in et des logs hors utilisateur.
- `PUT /attendance/{attendanceLog}` reste reserve aux managers `principal` et `rh` pour modifier directement un log du tenant courant, avec refus des employes et des managers non autorises.
- `GET /attendance/anomalies` retourne un resume d'impact business (`late_minutes`, sorties manquantes, corrections, actions critiques)
- Chaque anomalie attendance expose une action manager recommandee et un flag `requires_manager_action`
- **Mode de pointage mobile configurable (issue #761, `PunchPhotoTest`)** : `AttendanceModeSettings.punch_photo_mode` (`null`/`kiosk`/`photo_required`), lu/ecrit via `GET/PUT /smart-attendance/mode-settings` et resolu pour l'employe connecte via `GET /smart-attendance/config` (`requires_punch_photo`). `POST /attendance/check-in`/`check-out` acceptent un champ multipart optionnel `punch_photo` (image, 5 Mo max) ; en mode `photo_required` sans photo fournie (hors flux kiosque physique `AttendanceKiosk` et hors import externe/offline), rejet `422 PUNCH_PHOTO_REQUIRED` (fr/en/ar/tr). Nouvel endpoint `GET /attendance/{attendanceLog}/punch-photo` (memes regles d'autorisation que la consultation du log) pour recuperer la photo stockee (`attendance/punch-photos/{company_id}/{employee_id}/...`, `AttendanceLog.punch_photo_path`, expose via `AttendanceLogResource.punch_photo_url`).
- **Fermeture de journée (issue #5265)** : `GET|POST /api/v1/attendance/day-closures`, `POST /api/v1/attendance/day-closures/{id}/validate`, `DELETE /api/v1/attendance/day-closures/{id}` — verrou + validation par (company, employee, date), RBAC manager/RH/principal, employe 403, isolation tenant 404, garde 409 `ATTENDANCE_DAY_CLOSED` sur check-in/check-out/import/approbation geo.
- **Export CSV mensuel des présences (issue #5696)** : `GET /api/v1/export/attendance/monthly?month=YYYY-MM` (manager seulement, `abort(403, 'MANAGER_REQUIRED')` pour un employé, 401 sans session) — synthèse par employé (jours/heures/HS/retards/…) via `AttendanceReportService` (même agrégation que `/attendance/monthly-report`), enveloppe JSON `{format, content, filename, count, month}` avec neutralisation OWASP (`CsvCellSanitizer`), validation stricte `month` (YYYY-MM, défaut mois courant), ligne `export_history` tracée (type `attendance_monthly`) et isolation tenant (aucune fuite inter-tenant). Contrôleur dans le module Attendance (`AttendanceExportController`), route montée sur la surface canonique `/export/*` (`api/routes/modules/dashboard.php`). Couvert par `AttendanceMonthlyExportTest`.
- **Calculateur de pointage unifie (issue #5265)** : `AttendanceHoursCalculator` — retard (tolérance), heures travaillees (pauses deduites), heures supplementaires (seuil + `overtime`/`resume`) ; memes resultats pour les 4 modes (kiosque, geo, ZKTeco, mobile) et les resumes/estimations.

### 6.b Taches terrain apres pointage

- `GET /tasks/today` retourne uniquement les taches assignees a l'employe courant et dues aujourd'hui.
- Un manager peut creer une tache avec duree prevue, priorite, categorie, recurrence et cle de template.
- Un employe assigne peut passer une tache a `done` avec duree realisee et note de realisation.
- Le score de performance d'une tache terminee est calcule sans exposer les taches d'un autre tenant.
- Les anomalies geofence, heures supplementaires et sequences rapides restent scopees au tenant courant

### 7. Conges / absences

- Creation demande de conge par employee
- Validation / refus par manager ou HR
- Solde mis a jour correctement
- Chevauchement de periodes refuse
- Consultation historique des demandes par role
- Liste absences supporte filtres statut/periode/employe, tri allowliste, pagination et payload vide
- Employee ne peut pas valider sa propre demande sans permission speciale
- Liste paginee `GET /api/v1/absences` expose pour le dashboard manager les champs derives `employee_name` et `type` (nom du type d'absence) en plus des relations `absence_type` / `absenceType`

### 8. Paie / finance

- Acces bulletins par employee
- Liste `GET /api/v1/me/pay-slips` supporte filtre statut `validated|sent`, tri allowliste, pagination et refuse les statuts internes `calculated`
- Detail `GET /api/v1/me/pay-slips/{id}` expose les lignes du bulletin dans un payload stable pour mobile
- Acces synthese payroll par finance / HR
- Refus d'acces payroll pour roles non autorises
- Calculs exposes sans fuite inter-tenant
- Etats de paie invalides rejetes proprement
- Declarations sociales CNAS DZ, CNSS MA et DSN FR reservees aux managers, validees par periode et scopees au tenant courant
- Les declarations sociales utilisent les identifiants entreprise depuis `companies.metadata` et les donnees salarie via les casts Eloquent, notamment `national_id` `encrypted`
- Les declarations CNSS MA comptent les jours travailles depuis `attendance_logs` du trimestre courant sans inclure les autres tenants
- Admin middleware : seul manager `principal` est considere admin cote tenant ; les sous-roles `dept` et `superviseur` doivent recevoir `403`

### 9. Estimation / PDF / documents

- Quick estimate retourne structure et montants attendus
- Daily summary respecte les donnees filtrees
- PDF recu genere un fichier telechargeable valide
- Erreurs de generation PDF gerees sans crash global
- Rapport mensuel attendance JSON expose jours travailles, heures, retards et estimations paie terrain
- Rapport mensuel attendance reste performant sur 500+ employes en groupant les logs par employe avant generation des lignes
- Export CSV du rapport mensuel conserve les colonnes d'estimation paie et reste exploitable par comptable
- PDF du rapport mensuel affiche les indicateurs de cloture et l'estimation globale sans casser le rendu
- Exports admin `GET /api/v1/export/{employees,attendance,contracts,vehicles,pay-slips,absences,training}` restent authentifies, reserves manager et disponibles pour le dashboard Cloudflare Pages.
- Le test contractuel `FrontendApiContractTest` garde les routes critiques admin, mobile et kiosk afin qu'un renommage backend ne casse pas silencieusement les frontends.
- Les endpoints kiosque terrain `config` (BIO-006 #6767), `employee-info`, `announcements`, `leave-balance` et `qr-punch` restent accessibles avec `X-Kiosk-Token` sans bearer Sanctum utilisateur.

### 10. Notifications / evenements / audit

- Evenement metier declenche la notification attendue
- Liste notifications supporte filtre `type`, filtre `unread` et alias mobile `unread_only`, tri chronologique allowliste, pagination, `unread_count` et payload vide stable
- Endpoints mobiles de lecture (`PUT /notifications/{id}/read`, `PUT /notifications/read-all`) et suppression (`DELETE /notifications/{id}`) restent scopes a l'utilisateur authentifie et auditent `communication_events`
- `POST /api/v1/client-events` persiste uniquement les evenements UX allowlistes, exige auth + tenant, minimise les proprietes et refuse les evenements non fiables comme `login_failed`
- `GET/PATCH /api/v1/notification-preferences` cree et met a jour les preferences de canaux de l'utilisateur authentifie, avec audit `communication_events`
- `GET /api/v1/communication/analytics` est reserve aux managers `principal` et `rh`, retourne uniquement les agregats du tenant courant, et refuse les employes.
- `GET /api/v1/launch-readiness` est reserve aux managers `principal` et `rh`, retourne score, blocages requis, prochaines actions et checks go-live tenant-scopes.
- Journalisation des actions sensibles disponible si prevue
- `AuditLogger` listener ecoute les 8 domain events et ecrit dans `audit_logs`
- `WebhookListener` dispatche les events vers les endpoints webhook du tenant
- Les events sont dispatches depuis les services (EmployeeCreated, EmployeeArchived, AttendanceCheckedIn/Out, AbsenceRequested/Approved/Rejected, PayrollValidated)
- `EventServiceProvider` cable chaque event aux listeners AuditLogger et WebhookListener

### 11. Resilience et erreurs

- `401` si token manquant / invalide
- `403` si role insuffisant
- `404` sur ressource absente avec payload standard
- `422` sur validation metier
- `429` si rate limit active
- `500` ne fuit ni stack ni secrets en production

### 12. Contrats API pour mobile

- Les endpoints auth renvoient les champs attendus par Flutter
- Les endpoints attendance renvoient un shape stable
- Le mobile distingue la correction employe (`POST /attendance/corrections`) de la modification RH/manager (`PUT /attendance/{attendanceLog}`), et conserve un etat UI lisible meme si l'historique de la semaine echoue.
- Les listes paginees gardent une structure constante
- Les enums / statuts attendus par le mobile restent stables

### 13. Contrats API pour la plateforme admin

- `POST /api/v1/platform/auth/login` accepte `email`, `password`, `device_name` et optionnellement `two_fa_code`
- Un super-admin sans 2FA obtient `200` avec `data`, `token`, `token_type`, `role=super_admin` et `two_fa_enabled`
- Un super-admin avec 2FA active et sans code valide obtient `202` avec `code=TWO_FA_REQUIRED` au lieu d'un faux succes silencieux
- `GET /api/v1/platform/auth/me` retourne un shape stable pour hydrater la session admin sans hypothese cote frontend
- `POST /api/v1/platform/auth/logout` invalide le token courant sans exiger de mecanisme de refresh fantome
- Aucun contrat admin ne doit reintroduire des routes `/admin/auth/*` inexistantes
- `GET /api/v1/platform/companies/{company}/health` retourne plan/MRR, features, adoption pointage 30 jours, onboarding, anomalies et next actions
- `GET /api/v1/platform/companies/health` retourne le portefeuille client avec MRR total, repartition des risques et prochaine action par company
- `GET /api/v1/platform/companies/health` est **pagine** (#7339) : `?page=` (defaut 1) et `?per_page=` (defaut 50, plafond 100) ; `limit` reste accepte comme alias de `per_page` (retro-compatibilite #7302) ; `?refresh=1` purge le cache de la page demandee
- La reponse du portefeuille expose `meta` (`current_page`, `per_page`, `total`, `last_page`, `from`/`to` — nuls sur une page vide) ; une page hors bornes renvoie `200` avec `items: []`, jamais une erreur
- Deux pages consecutives ne servent jamais la meme societe (ordre total `created_at DESC, id DESC`) et les pages couvrent le portefeuille sans trou ni doublon
- `data.summary` decrit la PAGE (meme semantique que l'ancien `limit` de #7302) ; le total reel du portefeuille est dans `meta.total`, sans scorer les societes hors page
- Le nombre de requetes d'une page ne depend pas du nombre de societes **hors page** (`test_portfolio_query_count_does_not_grow_with_company_count`, `test_portfolio_exposes_page_metadata_and_disjoint_pages`)
- `GET /api/v1/platform/companies` (annuaire) expose son defaut de pagination dans `meta.per_page` (20 par defaut, 100 au maximum) : un client ne doit plus croire qu'il a recu « toutes les societes »
- `GET /api/v1/platform/plans` retourne le catalogue des plans pour alimenter les formulaires d'abonnement super-admin
- `GET/PATCH /api/v1/platform/companies/{company}/subscription` lit et met a jour plan, statut, dates d'abonnement et notes client
- `GET /api/v1/platform/metrics/overview` retourne les agregats plateforme MRR/ARR, encaissements 30 jours, impayes, companies, abonnements, facturation et systeme
- Le health client classe clairement le risque (`low`, `medium`, `high`) et reste reserve au guard `super_admin_api`
- Les metriques health ne doivent jamais lire les donnees d'un autre tenant ni dependre d'un `current_company` applicatif
- Le contrat abonnement refuse les statuts inconnus, les plans inexistants et les dates incoherentes
- Le contrat metrics overview reste reserve au guard `super_admin_api`, ne retourne aucune donnee nominative tenant et tolere les tables billing absentes pendant les migrations progressives

### 14. Catalogue de traductions distant et variantes de locale

- `GET /api/v1/i18n/catalog` retourne les variantes supportees, checksums et metadata de version
- `GET /api/v1/i18n/catalog/{locale}` normalise `fr-CA`, `fr-BE`, `ar-SA`, `ar-MA`, `tr-TR`, `en-US`, `en-GB` vers leur langue canonique
- L'endpoint retourne `ETag`, `checksum`, `fallback_locale` et `rtl` de facon stable
- Une requete `If-None-Match` valide doit repondre `304` sans payload parasite
- Les catalogues invalides ou absents ne doivent jamais provoquer une erreur `500` silencieuse

### 15. Onboarding go-live client

- `GET /api/v1/onboarding/checklist` reste reserve aux managers autorises
- La checklist couvre creation societe, manager actif, equipe ajoutee/active, bases de paie, geofence, biometrie et kiosque
- Le payload expose `go_live_ready` et `next_actions` pour guider l'installation client sans interpretation cote frontend
- Les metriques de progression ne doivent pas compter une etape paie complete si aucun salaire ou taux horaire n'est renseigne

### 16. Privacy / RGPD self-service

- `GET /api/v1/privacy/export` retourne uniquement le bundle de donnees de l'employe authentifie et des compteurs d'activite scopes par `company_id`
- `POST /api/v1/privacy/deletion-request` cree une demande tracee non destructive pour revue RH/juridique et ne supprime jamais le compte immediatement
- `PATCH /api/v1/privacy/biometric-consent` enregistre le consentement ou retire le consentement en desactivant les flags biometriques et en effacant les references de templates
- Les endpoints privacy restent sous `auth:sanctum` + `tenant` et ne prennent jamais d'`employee_id` client pour eviter l'export d'un collegue ou d'un autre tenant
- Les acces aux fiches employees et exports privacy creent une entree `audit_logs` avec `category=hr_data_access`, acteur, tenant et cible quand elle existe
- Les endpoints privacy retournent `429` apres depassement du limiter `privacy-sensitive`

## Mapping attendu vers les suites GitHub Actions

### Suite `Unit`

- Services d'authentification
- Services de presence
- Services d'estimation / calcul
- Toute logique metier pure et deterministe

### Suite `Feature`

- Auth login / me / logout
- Auth guardrails: employee archive, company suspended
- RBAC employees
- Employees mobile manager : payload `work_state`, principal-only pour nomination/revocation RH, refus RH non principal
- Isolation tenant
- Isolation tenant par chaine FK : `WebhookDelivery`, `PaySlipLine`, `ApprovalDecision`, `ExpenseItem` doivent etre filtres via leur parent portant `company_id`
- Attendance check-in / check-out / history
- Attendance anomalies business impact / recommended actions
- Attendance monthly report JSON / CSV / PDF payroll estimates
- Self-service `GET /api/v1/me/monthly-summary` : mois vide, totaux zero, breakdown vide, periode stable et types JSON compatibles mobile
- Manager mobile `GET/PUT /api/v1/attendance/corrections*` : file pending, approve applique le pointage, reject cloture la demande, isolation tenant stricte
- Onboarding checklist go-live readiness
- Estimation daily summary / quick estimate / PDF
- Contrats JSON critiques pour le mobile
- Contrats d'auth plateforme et cas `TWO_FA_REQUIRED`
- Contrat health plateforme pour adoption, retention et upsell client
- Contrat catalogue plans plateforme pour eviter les `plan_id` hardcodes cote frontend
- Contrat abonnement plateforme pour upgrade, suspension, expiration et notes client
- Contrat metrics overview plateforme pour MRR/ARR, impayes, encaissements, companies, abonnements et facturation
- Contrats privacy/RGPD pour export donnees personnelles, demande de suppression et consentement biometrique employe
- Journalisation `audit_logs` des acces RH sensibles : liste employees, fiche employee, export privacy
- Health endpoint

### Suites a ajouter ou durcir progressivement

- `tests/Feature/PublicRegisterTest.php`
- `tests/Feature/Leave/LeaveApprovalTest.php`
- `tests/Feature/Payroll/PayrollAccessTest.php`
- `tests/Feature/Security/BlockedUserTest.php`
- `tests/Feature/Platform/PlatformAuthTest.php`

## Sortie attendue dans GitHub Actions

- Rapport JUnit Unit
- Rapport JUnit Feature
- Logs applicatifs en artefact
- Rapport CI central mentionnant:
  - couverture backend executee
  - scenarios backend de reference
  - gaps connus restant a fermer

## Critere GO / NO GO

- GO: tous les tests Unit + Feature passent, aucun test critique securite/isolation en echec
- NO GO: echec auth, RBAC, multitenant, attendance critique, payload contrat mobile, contrat admin plateforme ou payroll securite

## Gaps actuels a fermer en priorite

- Register public complet en CI
- Conges / approbations en CI
- Payroll access control en CI
- Utilisateur bloque distinct de l'etat archive en CI
- Suite dediee a l'auth plateforme avec 2FA

## Modules API etendus (v4.2.0)

### Module A â Conges avances
- `GET /api/v1/leave-policies` retourne la liste des politiques actives
- `POST /api/v1/leave-policies` cree une politique (manager RH uniquement)
- `GET /api/v1/leave-policies/{id}` retourne le detail d'une politique
- `PUT /api/v1/leave-policies/{id}` modifie une politique (manager RH)
- `DELETE /api/v1/leave-policies/{id}` desactive une politique (manager RH)
- `GET /api/v1/leave-balances?year=2026` retourne les soldes par employe et annee
- `GET /api/v1/me/leave-balances` retourne les soldes de l'employe connecte
- `GET /api/v1/leave-accruals` retourne l'historique des cumuls
- `POST /api/v1/leave-accruals` cree un cumul manuel (manager RH)
- RBAC : employe non-manager ne voit que ses propres soldes
- Isolation tenant : policies, balances et accruals doivent etre scopes au `company_id` de l'acteur ; `POST /leave-accruals` refuse employee/policy d'un autre tenant.
- Couverture Feature : CRUD policy existant, index tenant-scope, balances manager/self-service, accrual success + refus cross-tenant employee/policy, accrual index tenant-scope.
- Scheduler : `leave:accrue` accumule les soldes le 1er de chaque mois

### Module B â Contrats
- `POST /api/v1/contracts` cree un contrat en statut draft (manager RH)
- `PUT /api/v1/contracts/{id}` modifie un contrat
- `POST /api/v1/contracts/{id}/activate` active un contrat draft (signed_at auto)
- `POST /api/v1/contracts/{id}/suspend` suspend un contrat actif
- `POST /api/v1/contracts/{id}/terminate` resilie avec motif obligatoire
- `POST /api/v1/contracts/{id}/renew` renouvelle (cree nouveau + expire ancien)
- `GET /api/v1/contracts/expiring?days=30` liste les contrats expirant dans 30 jours
- `GET /api/v1/contracts/{id}/amendments` liste les avenants
- `POST /api/v1/contracts/{id}/amendments` cree un avenant
- `GET /api/v1/contracts/{id}/generate-pdf` genere les donnees PDF
- `GET /api/v1/me/contracts` retourne les contrats de l'employe connecte
- RBAC : employe voit uniquement ses propres contrats
- Isolation : `GET /api/v1/contracts` et `GET /api/v1/contracts/expiring` ne retournent que le tenant courant
- Isolation : `POST /api/v1/contracts` refuse un `employee_id` hors tenant
- Self-service : un employe ne peut pas consulter, generer le PDF ou lire les avenants du contrat d'un collegue
- Scheduler : `contracts:alert-expiring` alerte a 30/15/7 jours

### Module C â Avances salaire mobile
- `GET /api/v1/salary-advances` retourne les avances de l'employe connecte, et la liste tenant pour manager/RH autorise.
- `POST /api/v1/salary-advances` permet a un employe de demander une avance avec `amount`, `reason` et `repayment_months`.
- RBAC : un employe ne peut creer une demande que pour lui-meme ; la decision reste reservee au workflow RH/manager.
- Isolation tenant : la liste et les decisions ne doivent jamais exposer les avances d'un autre tenant.
- Contrat mobile : apres creation, la reponse expose `status=pending`, `amount`, `reason`, `repayment_months`, `monthly_deduction`, `amount_remaining` et `repayment_plan` si calcule.

### Module K â Workflows d'approbation
- `GET /api/v1/approval-workflows` liste les workflows (admin RH)
- `POST /api/v1/approval-workflows` cree un workflow
- `PUT /api/v1/approval-workflows/{id}` modifie un workflow
- `DELETE /api/v1/approval-workflows/{id}` desactive un workflow
- `GET /api/v1/approvals/pending` liste les approbations en attente
- `POST /api/v1/approvals/{id}/approve` approuve avec commentaire
- `POST /api/v1/approvals/{id}/reject` rejette avec commentaire obligatoire
- `GET /api/v1/approvals/history` historique des decisions

### Module C â Recrutement/ATS
- `POST /api/v1/recruitment/jobs` cree une offre d'emploi (manager RH)
- `PUT /api/v1/recruitment/jobs/{id}` publie une offre (status draft -> published, published_at auto)
- `POST /api/v1/recruitment/jobs/{id}/applicants` ajoute un candidat
- `POST /api/v1/recruitment/applicants/{id}/interviews` planifie un entretien
- RBAC : employes non-managers recoivent 403 sur toutes les routes recrutement
- Isolation : listes, details, mises a jour et creation de candidats restent scopees au `company_id` courant.

### Module D â Formation/LMS
- `POST /api/v1/training/courses` cree un cours (manager RH)
- `POST /api/v1/training/courses/{id}/sessions` planifie une session
- `POST /api/v1/training/sessions/{id}/enroll` inscrit un employe
- `PUT /api/v1/training/enrollments/{id}` complete une inscription (score, feedback)
- Isolation : catalogue, details, sessions, trainers et enrollments refusent les ressources ou employees hors tenant.

### Module E â Prets employes
- `POST /api/v1/loans` cree un pret avec echeancier auto-genere
- `PUT /api/v1/loans/{id}/approve` approuve un pret (manager RH)
- `PUT /api/v1/loans/{id}/disburse` debloque les fonds (apres approbation)
- Validation : un pret non approuve ne peut pas etre debloque (422)
- Isolation : manager ne voit que les prets de son tenant et ne peut pas creer/approuver un pret pour un employe externe.

### Module F â Notes de frais
- `POST /api/v1/expense-claims` cree une note avec items
- `PUT /api/v1/expense-claims/{id}/submit` soumet pour approbation
- `PUT /api/v1/expense-claims/{id}/approve` approuve (manager RH)
- Validation : seul le draft peut etre soumis, seul le submitted peut etre approuve
- Isolation : employe ne voit que ses notes, manager seulement celles de son tenant, et les approvals cross-tenant retournent 404.

### Module G â Organigramme
- `GET /api/v1/org-chart` retourne l'arbre hierarchique complet
- `GET /api/v1/org-chart/{id}/subordinates` retourne les subordonnes directs
- `GET /api/v1/org-chart/{id}/manager-chain` retourne la chaine manageriale ascendante

### Module H â Rapports RH
- `GET /api/v1/reports/headcount` retourne effectifs par departement, type contrat, genre (payload mis en cache par tenant avec TTL `HR_REPORT_HEADCOUNT_CACHE_TTL`, desactive si `0`)
- `GET /api/v1/reports/turnover?months=12` retourne embauches/departs par mois
- `GET /api/v1/reports/absenteeism?month=5&year=2026` retourne jours absence par type
- `GET /api/v1/reports/payroll-summary` retourne masse salariale brute/nette
- RBAC : uniquement managers

### Module I â Webhooks
- `POST /api/v1/webhooks` cree un endpoint avec secret genere (principal)
- `GET /api/v1/webhooks/events` retourne la liste des evenements disponibles
- `GET /api/v1/webhooks/{id}` inclut les 20 dernieres livraisons
- `DELETE /api/v1/webhooks/{id}` supprime un endpoint
- RBAC : uniquement principal

### Module J â Audit Trail
- `GET /api/v1/audit-logs` retourne les logs filtres par action, type, user, date
- `GET /api/v1/audit-logs/{id}` retourne le detail avec old/new values
- `GET /api/v1/audit-logs/export-csv` exporte les logs en CSV avec filtres `from`/`to` (stream chunked)
- RBAC : uniquement principal

## Paie Complete Multi-Pays (v4.3.0)

### Salary Structures
- `GET /api/v1/salary-structures` retourne les structures salariales de la company
- `POST /api/v1/salary-structures` cree une structure (manager RH)
- `GET /api/v1/salary-structures/{id}` retourne la structure avec ses composants
- `PUT /api/v1/salary-structures/{id}` met a jour une structure
- `DELETE /api/v1/salary-structures/{id}` supprime une structure
- RBAC : managers uniquement

### Salary Components
- `POST /api/v1/salary-components` cree un composant (earning, deduction, employer_contribution)
- `GET /api/v1/salary-components?type=earning` filtre par type
- Validation : code unique par company + structure
- RBAC : managers uniquement

### Tax Slabs
- `GET /api/v1/tax-slabs?country_code=DZ` retourne les tranches fiscales par pays
- `POST /api/v1/tax-slabs` cree une tranche avec effective_from/to
- RBAC : managers uniquement

### Social Contributions
- `GET /api/v1/social-contributions?country_code=DZ&type=employee` filtre par pays et type
- `POST /api/v1/social-contributions` cree une cotisation avec code unique
- RBAC : managers uniquement

### Payroll Runs
- `POST /api/v1/payroll-runs` cree un run en draft (period_start, period_end, country_code)
- `POST /api/v1/payroll-runs/{id}/calculate` lance le calcul (genere les pay_slips)
- `POST /api/v1/payroll-runs/{id}/validate` valide le run (status calculated -> validated) et enqueue un warmup PDF (`WarmPaySlipPdfPathsForPayrollRunJob`) lorsque `PAYROLL_QUEUE_PDF_WARMUP` est actif
- `POST /api/v1/payroll-runs/{id}/cancel` annule un run (interdit si paid)
- `GET /api/v1/payroll-runs/{id}/summary` retourne le resume avec totaux et liste employes
- Validation : seul un run calculated peut etre valide, seul un run draft/calculated peut etre recalcule
- RBAC : managers uniquement
- Couverture Feature : liste scopee tenant, creation manager, calcul via contrat `PayrollCalculator`, validation run + bulletins + dispatch warmup PDF + fichier local `pdf_path`, annulation draft, refus paid et refus d'acces cross-tenant.

### Pay Slips
- `GET /api/v1/pay-slips` liste paginee tous les bulletins du tenant (manager), filtres optionnels `payroll_run_id` (404 si run hors tenant), `status` (`calculated|validated|sent`), sans lignes de detail â utilise par le SPA admin pour eviter un GET par run
- `GET /api/v1/payroll-runs/{id}/pay-slips` liste les bulletins d'un run (manager), avec lignes chargees (legacy / detail par run)
- `GET /api/v1/pay-slips/{id}` detail bulletin avec lignes (manager ou employe concerne)
- `GET /api/v1/pay-slips/{id}/pdf` telecharge le PDF du bulletin (manager ou employe proprietaire) ; si `pdf_path` pointe vers un fichier present sur le disque `local`, le fichier est servi sinon generation synchrone DomPDF
- `POST /api/v1/payroll-runs/{id}/send-slips` exige un run valide/paye et marque les bulletins emailable comme envoyes
- RBAC : manager voit tout, employe voit uniquement ses bulletins ; `GET /pay-slips` refuse les employes (403)
- Couverture Feature : index tenant + filtres + isolation + 422 status invalide, liste par run scopee tenant, self-service validated/sent uniquement, detail proprietaire, PDF protege, send-slips bloque avant validation et refus employe sur liste manager.

### Self-service
- `GET /api/v1/me/pay-slips` retourne les bulletins valides/envoyes de l'employe connecte
- `GET /api/v1/me/pay-slips/{id}` detail bulletin avec lignes (uniquement si validated/sent)
- RBAC : employe connecte, ses propres bulletins uniquement

### Bank Exports
- `POST /api/v1/payroll-runs/{id}/bank-export` genere un fichier export (format: sepa_xml, ccp_dz, cpa_dz, bna_dz, cnep_dz, edx_dz, virement_ma, csv_generic)
- `GET /api/v1/bank-exports/{id}` detail de l'export
- `GET /api/v1/bank-exports/{id}/download` telecharge le fichier genere
- Validation : payroll run doit etre validated ou paid
- RBAC : managers uniquement

---

## Module Tracking Vehicules (Sprint 9-10)

### Vehicles CRUD
- `GET /api/v1/vehicles` liste paginee avec filtres status, type
- `POST /api/v1/vehicles` creation vehicule
- `GET /api/v1/vehicles/{id}` detail vehicule
- `PUT /api/v1/vehicles/{id}` mise a jour
- `DELETE /api/v1/vehicles/{id}` suppression
- RBAC : authentification requise, isolation par company_id

### Vehicle Sub-Resources
- `GET /api/v1/vehicles/{id}/position` position GPS actuelle (via Traccar)
- `GET /api/v1/vehicles/{id}/trips` historique trajets paginÃ©
- `GET /api/v1/vehicles/{id}/alerts` alertes du vehicule paginÃ©es
- `GET /api/v1/vehicles/{id}/maintenance` historique maintenance paginÃ©

### Affectations Chauffeurs
- `POST /api/v1/vehicles/{id}/assign` affecter un chauffeur
- `POST /api/v1/vehicles/{id}/unassign` retirer affectation
- `GET /api/v1/vehicles/{id}/assignments` historique affectations

### Trips
- `GET /api/v1/vehicle-trips` liste trajets filtrable (vehicle, driver, dates)
- `GET /api/v1/vehicle-trips/{id}` detail trajet

### Alerts
- `GET /api/v1/vehicle-alerts` liste alertes filtrable (type, acknowledged, vehicle)
- `POST /api/v1/vehicle-alerts/{id}/acknowledge` acquitter alerte

### Maintenance
- `GET /api/v1/vehicle-maintenance` liste maintenance filtrable
- `POST /api/v1/vehicle-maintenance` enregistrer maintenance
- `PUT /api/v1/vehicle-maintenance/{id}` modifier
- `DELETE /api/v1/vehicle-maintenance/{id}` supprimer

### Traccar Sync
- `POST /api/v1/tracking/sync-devices` synchroniser devices depuis Traccar
- `POST /api/v1/tracking/sync-positions` synchroniser positions
- `POST /api/v1/tracking/sync-trips` synchroniser trajets

### Fleet Dashboard
- `GET /api/v1/fleet/overview` statistiques flotte (total, active, maintenance, alertes)
- `GET /api/v1/fleet/live-map` positions temps reel de tous les vehicules
- `GET /api/v1/fleet/reports/fuel` rapport consommation carburant
- `GET /api/v1/fleet/reports/mileage` rapport kilometrage
- `GET /api/v1/fleet/reports/maintenance-due` maintenances a venir (30 jours)
- Couverture Feature : overview scope au tenant, live-map avec Traccar fake sans HTTP externe, rapports carburant/kilometrage groupes par vehicule, maintenances dues a 30 jours et refus non authentifie.
## Module IA (Sprint 7-8)

### Chat IA
- `POST /api/ai/chat` envoie un message, retourne la reponse IA avec conversation_id
- `POST /api/ai/chat` avec `conversation_id` existant continue la conversation
- Validation : `message` requis, max 2000 caracteres
- Rate limiting : quota par plan SaaS (trial: 10, starter: 50, business: 200/mois)
- Feature flag : retourne 403 si `AI_ENABLED=false`
- RBAC : authentification Sanctum requise

### Historique conversations
- `GET /api/ai/chat/history` retourne les conversations paginÃ©es de l'utilisateur
- `DELETE /api/ai/chat/{conversationId}` supprime une conversation
- Isolation tenant : chaque utilisateur ne voit que ses conversations dans son entreprise

### Actions write IA avec confirmation
- Les outils write (`create_absence`, `absence_decision`, etc.) retournent `confirmation_required` avec `pending_action_id` sans mutation immediate
- `POST /api/v1/ai/actions/{pendingActionId}/confirm` execute l'action apres validation utilisateur
- `POST /api/v1/ai/actions/{pendingActionId}/reject` annule l'action en attente
- `POST /api/v1/ai/actions/propose` cree une proposition depuis un client MCP externe (RBAC applique, aucun effet metier, `pending_action_id` renvoye) — issue #9753
- Isolation : un utilisateur ne peut confirmer que ses propres actions pending dans son tenant
- Couverture Feature : `AIWriteActionConfirmationTest` (confirmation, rejet, retrait du legacy approve_absence #8145, orchestrator pending_confirmations)

### Tool Registry
- `GET /api/ai/tools` liste les outils IA actifs (debug/admin)
- Les outils sont filtrÃ©s par role (employee, manager, admin)
- 15 outils enregistrÃ©s : get_employees, search_employees, get_departments, get_headcount, etc.

### Middlewares IA
- `AIFeatureCheck` : bloque si `AI_ENABLED=false`
- `AITenantInjector` : injecte company_id et user_id dans le request
- `AIRateLimiter` : quota mensuel par entreprise

---

## Modules RH Avances (Sprint 11-12)

### Recrutement â Actions avancees
- `POST /api/v1/recruitment/jobs/{id}/publish` publier une offre (draft -> published)
- `POST /api/v1/recruitment/jobs/{id}/close` fermer une offre (published -> closed)
- `DELETE /api/v1/recruitment/jobs/{id}` supprimer (draft uniquement)
- `GET /api/v1/recruitment/applicants/{id}` detail candidat avec entretiens
- `PATCH /api/v1/recruitment/applicants/{id}/status` changer statut pipeline
- `DELETE /api/v1/recruitment/applicants/{id}` supprimer candidat
- `PATCH /api/v1/recruitment/interviews/{id}/feedback` ajouter feedback + notation
- `DELETE /api/v1/recruitment/interviews/{id}` annuler entretien

### Self-service employe
- `GET /api/v1/me/trainings` mes inscriptions formations avec details cours/session
- `POST /api/v1/me/trainings/{sessionId}/enroll` auto-inscription a une session
- `GET /api/v1/me/loans` mes prets avec compteur echeances
- `GET /api/v1/me/loans/{id}/repayments` echeancier de mon pret

### Rapports avances
- `GET /api/v1/reports/recruitment-pipeline` candidats par statut
- `GET /api/v1/reports/training-completion` inscriptions par statut
- `GET /api/v1/reports/loan-summary` montants prets par statut
- `GET /api/v1/reports/demographics` effectifs par departement et type contrat
- `GET /api/v1/reports/cost-analysis` analyse couts (prets, formations) par annee

---

## Dashboard, Notifications & Exports (Sprint 15-16)

### Dashboard
- `GET /api/v1/dashboard/summary` resume (employes, departements, pointage today, absences pending)
- `GET /api/v1/dashboard/recent-activity` activite recente depuis audit_logs
- `GET /api/v1/dashboard/kpi` KPI mensuel (turnover, new hires, absence rate)
- `GET /api/v1/dashboard/manager-digest` signaux mobile manager du jour (presence, retards, sessions ouvertes, actions RH pending)
- Couverture Feature requise : isolation tenant, scope equipe directe pour manager departement, limite recent activity, KPI compatible SQLite/PostgreSQL

### Horaires manager
- `GET /api/v1/schedules` liste les horaires tenant-scope visibles mobile manager
- `POST /api/v1/schedules` cree une regle entreprise avec pause, tolerance retard, jours travailles, jours de repos, regles conges, notes internes et seuils heures supp
- `PUT /api/v1/schedules/{schedule}` modifie les regles horaires existantes sans casser les tenants historiques partiellement migres
- `POST /api/v1/schedules/{schedule}/assign-employees` affecte une regle a une selection d'employes du meme tenant et refuse toute liste contenant un employe hors entreprise
- `DELETE /api/v1/schedules/{schedule}` supprime un horaire non defaut
- `POST /api/v1/employees` peut recevoir `schedule_id` pour affecter l'horaire des la creation employe
- `PATCH /api/v1/employees/{employee}` peut corriger horaire, date d'embauche, salaire/taux horaire et metadonnees poste/departement/lieu depuis la fiche mobile manager
- Couverture Feature requise : manager autorise, employe refuse, isolation tenant des horaires, refus d'un `schedule_id` hors entreprise, assignation multi-employes et rollback logique si un ID hors tenant est fourni

### Taches du jour et pointage

- `POST /api/v1/tasks` permet au manager d'assigner une tache du jour a un employe du meme tenant avec duree estimee, priorite, categorie et `template_key`
- `GET /api/v1/tasks/today` alimente le pointage employe et la vue manager du jour
- `PATCH /api/v1/tasks/{task}` permet a l'employe assigne de declarer `status=done`, `completed_minutes` et `completion_note`
- Couverture Feature requise : refus d'un `assigned_to` hors entreprise et calcul du `performance_score` a la completion

### Notifications
- `GET /api/v1/notifications` liste paginee avec unread_count
- `GET /api/v1/notifications/unread` non-lues uniquement
- `PATCH /api/v1/notifications/{id}/read` marquer comme lue
- `POST /api/v1/notifications/mark-all-read` tout marquer comme lu
- `PUT /api/v1/notifications/{id}/read`, `PUT /api/v1/notifications/read-all` et `DELETE /api/v1/notifications/{id}` gardent les alias mobiles employee/manager
- Couverture Feature requise : seules les notifications de l'employe authentifie sont visibles/modifiees

### Exports
- `GET /api/v1/export/employees` export JSON ou CSV des employes
- `GET /api/v1/export/attendance` export pointage avec filtre dates


## Billing, Onboarding & Feature Flags (Sprint 13-14)

### Billing / Abonnements
- `GET /api/v1/billing/subscription` detail abonnement courant
- `POST /api/v1/billing/checkout` démarre le paiement d’un plan; l’abonnement payant devient actif uniquement après un webhook fournisseur signé et vérifié
- `POST /api/v1/billing/subscription/upgrade` et `POST /api/v1/billing/subscription/renew` restent des alias de compatibilité et répondent `409 PAYMENT_REQUIRED` sans modifier l’abonnement
- `POST /api/v1/billing/subscription/cancel` résilie localement les abonnements manuels; pour Stripe, la gestion et la résiliation passent par `POST /api/v1/billing/portal`
- `GET /api/v1/billing/invoices` liste factures paginee
- `GET /api/v1/billing/invoices/{id}` detail facture avec paiements
- `GET /api/v1/billing/invoices/{id}/pdf` lien PDF facture
- RBAC : checkout, portal et mutations réservés au manager principal
- Couverture Feature : un changement de plan/renouvellement sans paiement vérifié est refusé sans écriture, une résiliation Stripe est renvoyée vers le portail, une résiliation manuelle est tenant-scopée, et les employés simples sont refusés; liste/détail/PDF des factures restent tenant-scopés

### Webhooks paiement
- `POST /api/v1/webhooks/stripe` webhook Stripe (invoice.paid, payment_failed, subscription.deleted)
- `POST /api/v1/webhooks/chargily` webhook Chargily (checkout.paid)
- Pas d'authentification requise (endpoints publics)
- Couverture Feature requise : facture payee, paiement cree, past_due, annulation abonnement
- Couverture Feature negative : facture Stripe inconnue, evenement Stripe inconnu et facture Chargily inconnue ne doivent creer aucun paiement ni changer abonnement/facture existants

### Onboarding enrichi
- `GET /api/v1/onboarding-setup/checklist` checklist dynamique (auto-seed 10 etapes si vide)
- `GET /api/v1/onboarding-setup/progress` pourcentage progression
- `PATCH /api/v1/onboarding-setup/{stepKey}/complete` marquer etape complete
- `PATCH /api/v1/onboarding-setup/{stepKey}/skip` sauter etape (non-required seulement)
- Couverture Feature : auto-seed 10 etapes, progression completed/skipped, completion par tenant, skip optionnel, refus skip obligatoire et isolation inter-tenant

### Feature Flags
- `GET /api/v1/feature-flags/matrix` matrice complete features x plans
- `GET /api/v1/feature-flags/check/{featureKey}` verifier si feature active pour company
- `PUT /api/v1/feature-flags/matrix` refuse les utilisateurs tenant ; les ecritures matrice passent par les contrats plateforme super-admin
- Couverture Feature : lecture matrix, check par abonnement actif, fallback trial, feature inconnue desactivee et refus ecriture matrix depuis un utilisateur tenant

### Rapports avances
- `GET /api/v1/reports/recruitment-pipeline` candidats par statut
- `GET /api/v1/reports/training-completion` inscriptions par statut
- `GET /api/v1/reports/loan-summary` montants prets par statut
- `GET /api/v1/reports/demographics` effectifs par departement et type contrat
- `GET /api/v1/reports/cost-analysis` analyse couts (prets, formations) par annee

---

## IA Avancee â Voice, Agents, Analytics (Sprint 17-18)

### Voice IA
- `POST /api/v1/ai/voice/transcribe` audio -> texte (Whisper ou Deepgram)
- `POST /api/v1/ai/voice/synthesize` texte -> audio (Edge TTS ou ElevenLabs)
- `POST /api/v1/ai/voice/command` pipeline complet audio -> IA -> audio
- Support langues : fr, ar, tr, en
- Rate limiting applique
- Couverture Feature : transcribe/synthesize restent stables sans cles provider externes, et `voice/command` garde le contrat orchestrateur `conversation_id`, reponse IA et URL audio nullable

### Agents autonomes
- `POST /api/v1/ai/agent/run` executer une tache multi-step (max 10-20 etapes)
- `GET /api/v1/ai/agent/workflows` lister les workflows predefinis
- Workflows : prepare_payroll, weekly_report, new_employee_onboarding
- Couverture Feature : workflows predefinis presents, execution agent borne par `max_steps`, validation refuse `max_steps > 20`

### Analytics IA
- `GET /api/v1/ai/analytics/usage` utilisation du tenant authentifie (requests, tokens, couts)
- `GET /api/v1/ai/analytics/costs` couts par periode et provider (day/week/month)
- `GET /api/v1/ai/analytics/tools` outils les plus appeles
- `GET /api/v1/ai/analytics/errors` taux de succes + erreurs recentes
- Couverture Feature requise : colonnes reelles `ai_audit_logs`, isolation tenant, historique/tools IA scopes
- RBAC : analytics IA reservees aux managers `principal` et `rh`; les managers `dept` et `superviseur` doivent recevoir `403`
- Couverture Feature : `usage`, `tools`, `errors` et `costs` groupable par `day/week/month` restent scopes au tenant authentifie
- CI : toute retouche de ces routes doit rester couverte par le gate Pint diff-aware et par les tests Feature RBAC associes

---

## DevOps â Health enrichi, Metrics, Structured Logging (Post-Sprint)

### Health enrichi
- `GET /api/v1/health` â Inclut desormais : queue (driver + size), memory (usage_mb, peak_mb, limit_mb), environment, uptime_seconds
- `GET /api/v1/health/live` â Sonde liveness inchangee
- `GET /api/v1/health/ready` â Sonde readiness inchangee

### Metrics platform
- `GET /api/v1/metrics` â Retourne: companies (total, active, trial), employees (total, active), system (php_version, laravel_version, memory_usage_mb, cache_driver, queue_driver, db_driver)
- `GET /api/v1/platform/metrics/overview` â Retourne: revenue (currency, mrr, arr, collected_30d, overdue_total), companies, subscriptions, billing, system et generated_at pour le cockpit super-admin

### Structured Logging
- Middleware `StructuredLogging` enregistre chaque requete API en JSON : method, uri, status, duration_ms, ip, user_agent, user_id, company_id, request_id
- Channel `structured` : daily JSON logs dans `storage/logs/structured.log`
- Channel `audit` : daily JSON logs dans `storage/logs/audit.log` (90 jours retention)
- Couverture Feature : requetes API non-health journalisees sur le channel `structured`, sondes health exclues du bruit de logs

## Paie avancee â PDF, Bank Export, Billing (Post-Sprint)

### Bulletin de paie PDF
- `GET /api/v1/pay-slips` liste paginee les bulletins du tenant (manager), filtres `payroll_run_id` / `status`
- `GET /api/v1/pay-slips/{id}/pdf` telecharger le bulletin en PDF (manager ou employe proprietaire)
- `GET /api/v1/me/pay-slips/{id}/pdf` telecharger son propre bulletin (self-service)
- Template Blade adapte par pays (DZ, MA, TN, FR, TR, SN) avec mentions legales
- DomPDF genere le PDF A4 portrait

### Envoi bulletins
- `POST /api/v1/payroll-runs/{id}/send-slips` marquer les bulletins comme envoyes (manager)
- Verifie que le run est valide avant envoi

### Export bancaire reel
- `POST /api/v1/payroll-runs/{id}/bank-export` avec format : sepa_xml, ccp_dz, cpa_dz, bna_dz, cnep_dz, edx_dz, virement_ma, csv_generic
- SEPA XML : format pain.001.001.03 pour virements europeens
- CCP Algerie Poste : format texte fixe (entete, detail, total)
- CPA/BNA/CNEP (DZ) : pipe-delimited HEADER/DETAIL/FOOTER (RIB, nom, net) — conventions internes a valider avec la banque (#5243)
- EDX (DZ) : enregistrements a largeur fixe H/D/F, montants DZD — convention interne documentee (#5243)
- CSV generique / virement_ma : employee_id, first_name, last_name, iban, bank_account, net_salary, currency, period
- Les tests doivent couvrir que l'export ne selectionne pas de colonnes employees inexistantes (`rib`, `bank_name`)

### Facture PDF (Billing)
- `GET /api/v1/billing/invoices/{id}/pdf` telecharger la facture en PDF
- Numero auto-incremente LEO-2026-XXXX
- Mentions legales et TVA incluses

### Scheduled jobs billing
- `billing:check-trials` (daily) : notifier les trials expirant dans 3 jours
- `billing:check-overdue` (daily) : marquer les factures en retard comme overdue
- `billing:generate-invoices` (monthly) : generer les factures pour les abonnements actifs

### Leave carry-forward
- `leave:carry-forward` (annuel) : reporter les soldes non utilises selon LeavePolicy
- Expiration des reports selon carry_forward_expiry_days

### Declarations sociales (CNAS DZ / CNSS MA / DSN FR / DAS DZ)
- `POST /api/v1/social-declarations/cnas-dz` genere une declaration trimestrielle CNAS Algerie avec taux salarie 9% et employeur 26%
- `POST /api/v1/social-declarations/cnss-ma` genere une declaration trimestrielle CNSS Maroc avec jours travailles
- `POST /api/v1/social-declarations/dsn-fr` genere une declaration mensuelle DSN simplifiee France (format S10/S20/S21/S44)
  - Parametres : `month` (1-12), `year` (2020-2099)
  - Mapping types contrat : CDIâ01, CDDâ02, INTERIMâ03, APPRENTISSAGEâ04, PROFESSIONNALISATIONâ05, STAGEâ07
  - La reponse contient `content` (texte DSN), `filename` (DSN_FR_MM_YYYY_date.dsn), `employee_count`
- `POST /api/v1/social-declarations/das-dz` genere la Declaration Annuelle des Salaires DZ (CSV une ligne par employe : NIS, nom, mois, brut, CNAS 9%/26%, IRG, net + TOTAUX), agregee des bulletins valides des runs DZ de l'annee (#5243) — parametre `year` (2020-2099), managers uniquement, audit `payroll.das_declaration`
- Les quatre endpoints sont reserves aux roles manager (isManager)
- Les calculs s'appuient sur les bulletins valides (`pay_slips` status=validated) du mois/trimestre/annee demande
- Isolation tenant : les bulletins et employes doivent etre scopes au `company_id` de l'acteur
- La requete company ne doit effectuer qu'un seul SELECT (pas de requetes dupliquees name + tax_id)

### Notifications temps reel (SSE)
- `GET /api/v1/notifications/stream` ouvre un flux SSE (Server-Sent Events) pour les notifications en temps reel
  - Event `notification` : nouvelles notifications avec `unread_count`
  - Event `error` : session expiree
  - Event `timeout` : signal de reconnexion apres 120s
  - Heartbeat `: heartbeat` toutes les 5s
- L'endpoint est authentifie via `auth:sanctum` + tenant isolation
- Le stream verifie l'existence de l'employe a chaque iteration (securite session)

### Import employes CSV
- `POST /api/v1/employees/import` importe des employes depuis un fichier CSV avec validation ligne par ligne
- `GET /api/v1/employees/import-template` retourne un template CSV avec colonnes et exemple
- L'import utilise `Employee::create()` (pas `DB::insert`) pour respecter les casts `encrypted` sur `national_id`, `iban`, `bank_account`
- Les colonnes CSV doivent correspondre au schema reel : `address_line`, `postal_code`, `nationality` (pas `address`, `city`, `country`)
- Validation genre : `in:M,F` (pas `male/female/other`)
- Validation contract_type : `in:CDI,CDD,Stage,Interim,Consultant`
- Validation status : `in:active,inactive,on_leave,terminated,suspended`
- Detection doublons email avant insertion
- Rollback transactionnel en cas d'erreur
- Isolation tenant : l'import scope au `company_id` de l'acteur

### Compression reponse API
- Le middleware `CompressResponse` compresse les reponses JSON > 1 Ko pour les clients acceptant `Accept-Encoding: gzip`
- Les reponses compressees portent `Content-Encoding: gzip` et `Vary: Accept-Encoding`
- Les clients sans `Accept-Encoding: gzip` recoivent la reponse non compressees



### IA Workflows metier
- `POST /api/v1/ai/workflows/prepare-payroll` execute le workflow de preparation paie
  - Requiert `period_start` et `period_end` (dates)
  - Collecte les employes actifs du tenant
  - Verifie les structures salariales manquantes
  - Detecte les absences en attente de validation sur la periode
  - Compte les absences approuvees a deduire
  - Verifie si un run de paie existe deja pour la meme periode
  - Retourne un rapport multi-etapes avec status `ready` ou `requires_attention`
  - Reserve aux managers (role=manager) ; employes recoivent 403
  - Isolation tenant : toutes les requetes sont scopees au `company_id` de l'acteur
- `GET /api/v1/ai/workflows/weekly-report` genere un rapport hebdomadaire automatique
  - Parametre optionnel `week_start` (date) ; par defaut la semaine precedente
  - Effectifs par departement et par statut
  - Absences par type avec comptage pending/approved/rejected
  - Detection anomalies : employes sans pointage ni absence approuvee, contrats expirant sous 30 jours
  - Retourne un resume texte synthetique
  - Reserve aux managers ; employes recoivent 403

### Simulation cotisations sociales
- `POST /api/v1/cotisation-simulation` simule les cotisations pour un salaire brut donne
  - Requiert `gross_salary` (numeric >= 0) et `country_code` (in:DZ,MA,FR,TN,TR,SN)
  - Retourne le detail des cotisations employe et employeur par type
  - Calcule le net avant impot et le cout total employeur
  - Taux DZ : CNAS salarie 9%, employeur 26%
  - Taux MA : CNSS salarie 4.48%, AMO 2.26%, employeur CNSS 8.98%, AMO 3.40%
  - Pays non supportes retournent une erreur 422
  - Reserve aux managers ; employes recoivent 403
  - Aucune persistance : calcul en memoire uniquement

### Rapports RH avances (Iteration 8)
- `GET /api/v1/reports/headcount` retourne l'effectif total et la repartition par departement et par statut
- `GET /api/v1/reports/absenteeism` retourne le taux d'absenteisme, jours totaux, duree moyenne et repartition par type pour la periode donnee
- `GET /api/v1/reports/turnover` retourne le taux de turnover pour la periode donnee
- `GET /api/v1/reports/overtime` retourne les heures supplementaires totales, nombre d'employes concernes et repartition par departement
- `GET /api/v1/reports/payroll-summary` retourne la masse salariale (brut, net, charges patronales, nombre de bulletins)
- `GET /api/v1/reports/recruitment-pipeline` retourne les candidatures par etape du pipeline de recrutement
- `GET /api/v1/reports/training-completion` retourne le taux de completion des formations et les inscriptions par statut
- `GET /api/v1/reports/demographics` retourne la repartition demographique (age, genre, anciennete)
- `GET /api/v1/reports/cost-analysis` retourne l'analyse des couts RH par departement
- `GET /api/v1/reports/loan-summary` retourne l'encours et les remboursements de prets employes
- Tous les rapports sont scopes au `company_id` de l'acteur et reservees aux managers

### Indexes performance etendus (D6)
- La migration `2026_05_17_000001_add_extended_performance_indexes` ajoute des indexes PostgreSQL sur les colonnes filtrees des tables contracts, training_courses, training_sessions, training_enrollments, job_postings, applicants, audit_logs et webhook_endpoints
- Les indexes sont crees avec `CREATE INDEX CONCURRENTLY IF NOT EXISTS` et sont idempotents
- L'index partiel `idx_contracts_end_date` filtre sur `status = 'active'` pour optimiser les alertes d'expiration

### Predictions IA (Plan 15 C11-C13, C15)
- `GET /api/v1/predictions/turnover` retourne le scoring turnover par departement et employe, avec facteurs de risque et taux global
- `GET /api/v1/predictions/absenteeism` retourne les predictions d'absenteisme avec periodes a risque, saisonnalite et recommandations
- `GET /api/v1/predictions/notifications` retourne les notifications proactives IA (contrats expirants, periodes d'essai, anniversaires, approbations en retard, formations incompletes, soldes conges faibles)
- Les 3 endpoints sont reserves aux managers `principal` et `rh` (RBAC teste dans PredictionControllerTest)
- Les employes non-managers recoivent un 403
- Structure reponse : `{"data": {...}}` avec champs documentes
- Le TurnoverPredictor analyse anciennete, taux departement, absences frequentes
- L'AbsenteeismPredictor integre saisonnalite (juillet, aout, decembre) et tendances
- Le ProactiveNotificationService agrege 6 types de notifications tries par severite (critical > warning > info)
### Audit logs UI (E9 - Iteration 9)
- `GET /api/v1/audit-logs` retourne les logs d'audit pagines, scopes au `company_id` de l'acteur
- `GET /api/v1/audit-logs/export?format=csv` exporte les logs d'audit au format CSV
- Les logs contiennent `user_name`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`
- Filtrage par action (created, updated, deleted, login, logout, exported) et par type d'entite (Employee, Contract, Absence, PayrollRun, etc.)
- Isolation tenant : les logs sont filtres par `company_id`


### SSO SAML/OIDC (Plan 15 K2)
- `GET /api/v1/sso/providers` retourne la liste des protocoles SSO supportes (SAML 2.0, OpenID Connect) â public, pas d'auth
- `GET /api/v1/sso/status` retourne le statut SSO de l'entreprise (enabled, provider) â RBAC manager principal uniquement
- `POST /api/v1/sso/configure` configure SSO pour l'entreprise (provider in:saml,oidc, entity_id URL, sso_url URL) â RBAC manager principal
- `DELETE /api/v1/sso/disable` desactive SSO pour l'entreprise â RBAC manager principal
- `POST /api/v1/sso/saml/{companyId}/callback` recoit la reponse SAML de l'IdP â audit #1694 : 501 explicite tant que la validation n'est pas implementee (jamais de succes vide)
- `GET /api/v1/sso/oidc/{companyId}/callback` recoit le callback OIDC (code, state, id_token) â idem : 501 explicite
- Les endpoints de gestion (status, configure, disable) sont proteges par auth:sanctum + tenant
- Les callbacks sont publics (recus directement de l'IdP)
- Configuration stockee en JSONB dans company_sso_configs (unique par company_id)
- Audit #1694 : `POST /configure` ne marque JAMAIS la config active tant que la validation n'est pas implementee (is_active=false) ; `certificate`/`client_secret` chiffres au repos (Crypt) et jamais renvoyes au client ; tests : chiffrement au repos, 501 callbacks, is_active=false

### Optimisation planning IA (C14 - Iteration 12)
- `GET /api/v1/planning/weekly-optimization` retourne l'analyse de couverture departement, les conflits planning et les recommandations pour la semaine donnee
- `GET /api/v1/planning/weekly-optimization?week_start=2026-06-01` accepte une date de debut de semaine optionnelle
- `GET /api/v1/planning/shift-rebalancing` retourne l'analyse de repartition des effectifs par departement avec suggestions de reequilibrage
- Le score d'optimisation est un entier 0-100 base sur la couverture departementale et le nombre de conflits
- Isolation tenant : toutes les requetes sont scopees au `company_id` de l'acteur authentifie
- Authentification requise : les endpoints retournent 401 sans token valide

### Push Notifications / Device Tokens (G8 - Batch 1)
- `POST /api/v1/device-tokens` enregistre un token FCM (platform: ios/android/web, token: string) â self-service employe
- `DELETE /api/v1/device-tokens` supprime un token FCM â self-service employe
- `GET /api/v1/device-tokens` liste les tokens actifs de l'employe connecte (pagine : `data` = liste simple, `meta` = pagination)
- `POST /api/v1/push-notifications/send` envoie une notification push a un employe â RBAC manager uniquement
- Les tokens invalides (NotRegistered, InvalidRegistration) sont automatiquement desactives

### Calendar Sync (L6 - Batch 1)
- `GET /api/v1/calendar/connections` liste les connexions calendrier de l'employe (Google, Outlook, CalDAV)
- `POST /api/v1/calendar/connect` connecte un calendrier (provider, access_token, refresh_token, calendar_id)
- `DELETE /api/v1/calendar/disconnect/{provider}` deconnecte un calendrier
- `POST /api/v1/calendar/sync` synchronise les conges et formations vers le calendrier externe
- `GET /api/v1/calendar/events?from=2026-01-01&to=2026-12-31` liste les evenements calendrier synchronises

### ZKTeco Integration (L5 - Batch 1)
- `GET /api/v1/zkteco/devices` liste les pointeuses ZKTeco de l'entreprise â RBAC manager
- `POST /api/v1/zkteco/devices` enregistre une nouvelle pointeuse (serial_number, name, ip_address, port, protocol)
- `GET /api/v1/zkteco/devices/{id}` detail pointeuse + historique sync
- `PUT /api/v1/zkteco/devices/{id}` met a jour une pointeuse
- `DELETE /api/v1/zkteco/devices/{id}` supprime une pointeuse
- `POST /api/v1/zkteco/heartbeat/{serialNumber}` heartbeat device â marque online â pas d'auth Sanctum
- `POST /api/v1/zkteco/sync-attendance/{serialNumber}` sync pointages depuis device â pas d'auth Sanctum
- `POST /api/v1/zkteco/devices/{serialNumber}/push-users` pousse la liste employes vers le device â RBAC manager
- `GET /api/v1/zkteco/devices/{id}/sync-logs` historique des synchronisations

### Kiosk Extensions (H1-H4 - Batch 1)
- `POST /api/v1/kiosks/{deviceCode}/employee-info` info employe post-pointage (nom, departement, poste, photo, pointage du jour, solde conges)
- `GET /api/v1/kiosks/{deviceCode}/announcements` annonces actives pour le kiosk (titre, corps, priorite, dates)
- `POST /api/v1/kiosks/{deviceCode}/leave-balance` solde conges par identifiant employe
- `GET /api/v1/kiosks/{deviceCode}/config` configuration kiosk au demarrage (matrice methodes BIO-006 #6767, politique offline BIO-007 #6772, etat synchro)
- `POST /api/v1/kiosks/{deviceCode}/qr-punch` pointage par QR code (decode base64 JSON â matricule/employee_id)
- Tous les endpoints kiosk necessitent le header X-Kiosk-Token pour l'authentification device

### Auth Token Refresh (D4 - Iteration 13)
- `POST /api/v1/auth/refresh-token` genere un nouveau token Sanctum avec les memes abilities
- L'ancien token est supprime apres rotation
- Le nouveau token respecte la duree d'expiration configuree dans `sanctum.expiration`
- Necessite `auth:sanctum` â tout role authentifie peut rafraichir son token

### Queue Jobs (D2 - Iteration 13)
- `ProcessPayrollBatchJob` dispatche sur la queue `payroll` avec 3 retries et 600s timeout
- `SendBulkNotificationsJob` dispatche sur la queue `notifications` avec 3 retries et 120s timeout
- Les jobs filtrent par `company_id` pour garantir l'isolation tenant
- Tags Horizon : `company:{id}`, `payroll_run:{id}` / `notification:{class}`

### Model Policies (Plan 23 - Iteration 5)
- AbsencePolicy : viewAny (tous), view (owner+managers), create (employes actifs), approve/reject (managers), delete (owner, pending uniquement)
- ContractPolicy : viewAny (managers), view (owner+managers), create/update/activate/terminate/renew (P, RH)
- DepartmentPolicy, PositionPolicy, SchedulePolicy : viewAny (tous), view (meme entreprise), create/update (managers), delete (P, RH)
- SitePolicy : viewAny (tous), view (meme entreprise), create/update (managers), delete (P uniquement)
- ApprovalRequestPolicy : viewAny (tous), view (demandeur+managers), create (employes actifs), approve/reject (managers, pending uniquement)
- LoanPolicy : viewAny (tous), view (owner+managers), create (employes actifs), approve/reject/disburse (P, FIN)
- ExpenseClaimPolicy : viewAny (tous), view (owner+managers), create (employes actifs), approve/reject (P, FIN, RH), delete (owner, brouillon uniquement)
- InvoicePolicy : viewAny/view (P, FIN), create/pay (P)
- WebhookEndpointPolicy : viewAny/view/create/update/delete (P uniquement)
- Toutes les policies enregistrees dans AuthServiceProvider via Gate::policy()

### API Resources Normalization (Plan 23 - Iteration 1)
- Les controllers AbsenceController, DepartmentController, PositionController, ScheduleController, SiteController, NotificationController, WebhookController, ApprovalController, ContractController retournent des JsonResource au lieu de tableaux manuels
- Chaque Resource expose un contrat JSON stable (dates ISO-8601, relations conditionnelles via whenLoaded)
- Les collections paginees conservent les meta standard Laravel (current_page, last_page, per_page, total)

### FormRequests Extraction (Plan 23 - Iteration 2)
- StoreDepartmentRequest, UpdateDepartmentRequest, StorePositionRequest, UpdatePositionRequest validations avec authorize() gates
- StoreScheduleRequest, UpdateScheduleRequest validations horaires, jours, tolerances
- StoreSiteRequest, UpdateSiteRequest validations GPS (lat -90/90, lng -180/180, radius 10-5000m)
- StoreWebhookEndpointRequest, UpdateWebhookEndpointRequest validations URL + events whitelist

### ApiError Enum (Plan 23 - Iteration 4)
- ApiError backed enum avec ~40 codes (auth, authz, not found, validation, business logic, rate limit, server)
- Methode `->status()` retourne le HTTP status code correspondant
- Methode `->message()` charge la traduction i18n (FR/EN/AR/TR) ou fallback anglais
- Methode `->response()` retourne une JsonResponse formatee {error, message}

### DB Transactions (Plan 23 - Iteration 3)
- ContractController::renew enveloppe creation nouveau contrat + expiration ancien dans DB::transaction
- ApprovalController::approve/reject enveloppe creation decision + mise a jour statut dans DB::transaction
- NotificationController::markRead/markAllRead enveloppe update + audit CommunicationEvent dans DB::transaction

### API Manager Middleware RBAC (API Consolidation - v4.16.129)
- `EnsureApiManagerMiddleware` enregistre comme `api.manager` dans `bootstrap/app.php`
- `api.manager` sans parametres autorise tout manager (principal, rh, dept, comptable, superviseur) â refuse les employes simples avec `403 MANAGER_REQUIRED`
- `api.manager:principal,rh` autorise uniquement les roles specifies â refuse les autres managers avec `403 INSUFFICIENT_ROLE`
- `api.manager:principal` sur `/billing/subscription` refuse RH, dept, superviseur et employes
- `api.manager:principal,comptable` sur `/payroll-runs` refuse RH, dept, superviseur et employes
- `api.manager:principal,rh,comptable` sur `/export/employees` refuse dept, superviseur et employes
- `GET /me/pay-slips`, `GET /me/contracts`, `GET /me/trainings`, `GET /me/loans` accessibles a tout employe authentifie (pas de middleware api.manager)
- `GET /org-chart` accessible a tout employe authentifie
- `GET /dashboard/summary` refuse les employes non-managers
- `ApiManagerMiddlewareTest` couvre : allow any manager, reject employee, allow specific roles, reject wrong role, reject unauthenticated

### DemoCompanySeeder Extensions (API Consolidation - v4.16.129)
- `seedContracts()` cree 6 contrats demo (CDI/CDD/stage, active/draft/expired) pour chaque entreprise demo
- `seedTrainingCourses()` cree 3 formations avec sessions et enrollments
- `seedRecruitmentJobs()` cree 3 postes avec pipeline candidats
- `seedLoans()` cree 1 pret actif + 1 en attente avec echeances
- `seedExpenseClaims()` cree 2 notes de frais avec lignes detaillees
- Tous utilisent `sharedTableExists()` pour tolerer les tables absentes
- `cleanupExistingCompany()` nettoie les 12 nouvelles tables avant re-seed

### Plans 60-65 â Double Validation Avances & Paiement en Masse (Redis Upstash)

#### Plan 58 â Personnalisation Entreprise / Branding Tenant
- `GET /api/v1/company/branding` : retourne le branding de l'entreprise courante depuis `companies.metadata.branding`, lisible par tout utilisateur authentifie du tenant.
- `PATCH /api/v1/company/branding` : reserve aux managers `principal` et `rh`, valide `display_name`, `logo_url`, `primary_color`, `accent_color`, `brand_mode`.
- Upload logo optionnel via champ multipart `logo`, stockage sur disk `public`, URL stable retournee dans `data.branding.logo_url`.
- Validation stricte des couleurs au format hex `#RRGGBB`, fallback lisible cote API/mobile si la valeur est absente ou invalide.
- `CompanyBrandingControllerTest` couvre lecture employee, refus modification employee, modification manager/RH, upload logo et validation couleur.

#### Plan 60 â Double Validation Avances Salaire
- `PUT /api/v1/salary-advances/{id}/manager-approve` : manager approuve, met `validation_status=manager_approved` et `manager_approved_at`
- `PUT /api/v1/salary-advances/{id}/mark-paid` : comptable/manager declare paiement, met `payment_declared_at` et `payment_declared_by`
- `PUT /api/v1/salary-advances/{id}/confirm-received` : employe confirme reception, met `employee_confirmed_at`
- Acces refuse a un employe sans role manager sur les endpoints d'approbation (403)
- Acces refuse a un manager d'une autre entreprise (404)

#### Plan 61 â Cycles de Paie & Solde Employe (PayrollCycleController)
- `GET /api/v1/payroll/cycles` : retourne la liste paginee des PayrollRuns pour l'entreprise (manager requis)
- `GET /api/v1/payroll/cycles/current` : retourne `period_start`, `period_end`, `label` du cycle courant calcule
- `GET /api/v1/me/balance` : retourne le solde paie self-service du cycle courant avec devise, avances deduites et reste
- `GET /api/v1/employees/{id}/balance` : retourne `gross_due`, `advances`, `paid`, `remaining` pour le cycle courant
- `GET /api/v1/payroll/mobile-summary` : retourne la synthese mobile manager des soldes paie du perimetre autorise
- `GET /api/v1/payroll/cycles/preview` (PA2-PAY-003, manager requis) : previsualise le resultat d'une regle de cycle candidate (`pay_cycle`/`pay_day`/`week_start` optionnels) sans rien persister, avec periode/label/prochaine date de paiement et total paie estime sur les employes actifs
- Employe peut consulter son propre solde ; manager peut consulter tout employe de son entreprise
- Acces refuse a un employe consultant le solde d'un autre employe sans etre manager (403)
- Acces refuse a un manager consultant un employe hors de son entreprise (404)

#### Plan 62 â Generation PDF Bulletins de Paie Async (GeneratePaySlipPdfJob)
- `GeneratePaySlipPdfJob` dispatche sur la queue `pdf` avec `tries=3`, `timeout=120`
- Le job genere le PDF via dompdf, stocke dans `payslips/{company_id}/{year}/{month}/{employee_id}.pdf`
- Met a jour `pay_slips.pdf_path` apres generation
- Notifie l'employe via `PushNotificationService` apres generation reussie
- Failure silencieuse si `PayrollRun`, `Employee`, `Company` ou `PaySlip` introuvable (log warning, pas d'exception)

#### Plan 63 â Architecture Redis Upstash / QueueHealthCheck
- `php artisan queue:health-check` retourne JSON avec `redis_ok`, `redis_latency_ms`, profondeurs des queues `default`, `documents`, `pdf`, `notifications`, `payroll`, `webhooks`
- Retourne `status=error` si Redis inaccessible (exit FAILURE)
- Options `--queue=pdf --queue=payroll` limitent le check aux queues specifiees

#### Plan 64 â Cloture Automatique Presences, Timezone et GPS doux
- `php artisan attendance:auto-close` cloture les pointages sans `check_out` selon `company.metadata.attendance_auto_close` ou le fallback 12h
- `--threshold=N` parametre le seuil fallback en heures
- `--dry-run` preview sans ecriture
- Calcule `hours_worked` selon `workday_hours + overtime_margin_minutes`, sans utiliser le statut invalide `auto_closed`
- Met `correction_note=auto_close`, `punch_note` explicatif et `punch_meta.auto_close.correction_window=true`
- `POST /api/v1/attendance/check-in|check-out` accepte `device_timezone`, `gps_lat`, `gps_lng`, `gps_accuracy`; le backend stocke UTC, retourne timezone locale + geofence doux (`inside=false` ne bloque pas) et expose `gps.accuracy_m`
- Plan 67.3 ajoute le garde mobile/API `validate-mobile-location-readiness.ps1` pour garantir que les apps employee/manager collectent le GPS sans bloquer et que l'API conserve ce contrat.

#### Plan 65 â Paiement en Masse (BulkPaymentController + ProcessBulkPaymentJob)
- `POST /api/v1/payroll-runs/{id}/bulk-pay` : dispatch `ProcessBulkPaymentJob` sur queue `payroll`, retourne 202 Accepted
- Retourne 422 si le run n'est pas en status `validated` ou `calculated`
- Retourne 409 si un job bulk-pay est deja en cours pour ce run (detection via Redis)
- `GET /api/v1/payroll-runs/{id}/bulk-pay/status` : retourne `status`, `done`, `total` depuis Redis
- Retourne `status=not_started` si aucun job trouve dans Redis
- Retourne 503 avec `error` si Redis indisponible
- `ProcessBulkPaymentJob` : marque les avances `manager_approved` en `payment_declared`, dispatch `GeneratePaySlipPdfJob` pour chaque employe, met le run en `paid`
- Ecrit la progression Redis avec TTL 1h (`bulk_pay:run:{id}`)
- `POST /api/v1/payment-batches` cree un lot de paiement auditable depuis un payroll run valide et ses pay slips
- `POST /api/v1/payment-batches/{id}/mark-paid` marque les items comme payes et declenche les documents de paiement async
- `POST /api/v1/payment-confirmations/{paymentItem}/confirm` permet a l'employe proprietaire de confirmer reception, de maniere idempotente, avec signature device/IP/user-agent/document_version

#### Plan 71 - Platform Admin Multi-Pays
- `GET /api/v1/platform/country-defaults` : super-admin authentifie, retourne la liste canonique des pays supportes avec `country`, `label`, `language`, `currency`, `timezone`.
- `POST /api/v1/platform/companies` : le payload mobile minimal peut envoyer seulement `country`; le backend derive langue, devise et timezone via `CountryDefaults`.
- Les tests doivent couvrir au minimum `SN/XOF`, `CM/XAF`, `TR/TRY` et verifier qu'un nouveau pays ne retombe pas silencieusement sur `DZD`.

#### Module Growth - Partenariat & Parrainage
- GET /api/v1/partners/profile : retourne le profil partenaire pour l'employe authentifie.
- POST /api/v1/partners/profile : soumet une candidature partenaire.
- GET /api/v1/partners/commissions : liste les commissions d'un partenaire actif.
- GET /api/v1/partners/links : gere les liens de parrainage (liste, creation, desactivation).
- GET /api/v1/growth/referral : point d'entree tracking des clics via code affilié.
- L'acces aux ressources partenaires refuse les candidatures en attente.
- Les ecritures de statistiques de clic et de cookie restent tolerantes aux blocs ad-blocker.

#### Phase 2 — Architecture Multi-App RBAC (v4.17.0)

- `GET /api/v1/hr/dashboard` : accessible RH (`manager_role=rh`) et principal. Retourne stats employes actifs, invitations en attente, nouveaux du mois.
- `GET /api/v1/hr/me` : profil RH avec `app=rh`, `role_label=Responsable RH`.
- `GET /api/v1/hr/team-overview` : vue compacte de l'equipe avec departements et postes.
- `GET /api/v1/hr/employees` : liste paginee/filtree des employes (search, status, contract_type).
- `POST /api/v1/hr/employees` : creation d'employe par RH — `role` force a `employee`, `manager_role` force a `null` meme si envoye dans le payload.
- `GET /api/v1/hr/employees/{id}` / `PATCH /api/v1/hr/employees/{id}` : lecture et modification employe par RH, sans possibilite de changer `role` ou `manager_role`.
- Acces refuse (403 MANAGER_REQUIRED) si `role=employee` tente d'acceder a `/hr/**`.
- Acces refuse (403 INSUFFICIENT_ROLE) si `manager_role=marketing` tente d'acceder a `/hr/**`.
- `EnsureAppContextMiddleware` (alias `app.context`) : valide header `X-App-Context` optionnel. Retourne 400 si contexte inconnu, 403 si role incompatible avec le contexte declare.
- `GET /api/v1/auth/me` : champ `mobile_experience.app` retourne `{id, name, deep_link_scheme}` selon le role — `principal` => manager, `rh` => rh, `employee` => employee.
- `mobile_experience.modules` differencie les modules selon le role : principal voit `role_management`, rh voit `hr_employees` + `hr_team_overview`, employee voit self-service uniquement.

#### Module Growth - Correction Auth v4.16.255
- POST /api/v1/partner/apply : accessible via token Sanctum Employee (guard uth:sanctum)  
esolveGlobalUser() cree l'entree User dans public.users si elle n'existe pas encore pour l'employe authentifie.
- GET /api/v1/partner/stats : retourne les stats de commission uniquement si le token Employee correspond a un enregistrement Partner actif dans public.partners. Retourne 403 NOT_A_PARTNER sinon.
- POST /api/v1/partner/payout : demande de paiement liee au partner resolu depuis le token Employee Sanctum.
- GET /api/v1/partner/companies : liste les entreprises parrainees par le partner resolu.
- Refus attendus : 401 si token absent, 403 NOT_A_PARTNER si employe non enregistre comme partenaire, 400 ALREADY_EXISTS si double candidature.
- Contrats couverts : GrowthModuleTest, FrontendApiContractTest.

#### Phase 2 DDD — Modules Absence, Expense, Notification (v4.17.1)

**Module Absence**
- `POST /api/v1/modules/absences` : demande d'absence — valide DTO RequestAbsenceDTO (employee_id, type_id, start_date, end_date, reason). Retourne 422 si dates en conflit (AbsenceDateConflictException) ou solde insuffisant (InsufficientLeaveBalanceException).
- `PATCH /api/v1/modules/absences/{id}/approve` : approbation manager — retourne 409 si l'absence n'est plus en statut PENDING (AbsenceNotPendingException).
- `PATCH /api/v1/modules/absences/{id}/reject` : rejet manager — meme garde AbsenceNotPendingException.
- `GET /api/v1/modules/leave-policies` : liste des politiques de conges. Accessible manager + RH.
- Isolation tenant : toutes les operations sont scopées par company_id du token.
- Tests couverts : AbsenceServiceTest (DTO, exceptions, approve guard).

**Module Expense**
- `POST /api/v1/modules/expenses` : creation note de frais — valide CreateExpenseDTO (employee_id, amount, category, expense_date). Retourne 422 si montant invalide.
- `PATCH /api/v1/modules/expenses/{id}/submit` : soumission pour approbation — retourne 409 si statut != DRAFT (ExpenseNotDraftException).
- `GET /api/v1/modules/expenses` : liste des notes de frais de l'employe authentifie.
- Tests couverts : ExpenseServiceTest (DTO defaults, exception status codes).

**Module Notification**
- `POST /api/v1/modules/notifications/send` : envoi notification interne — valide destinataire, canal (in_app, push, email), message.
- `PATCH /api/v1/modules/notifications/read` : marque notifications comme lues (bulk par tableau d'ids).
- `GET /api/v1/modules/notifications` : liste paginee des notifications de l'utilisateur.
- Tests couverts : NotificationTest (action class instantiation smoke).

**Notes gouvernance Phase 2**
- Les 3 modules DDD suivent la structure Clean Architecture : Application/Actions, Domain/Models+Exceptions, Infrastructure/Services, Interfaces/Api/V1/Controllers, Providers.
- Les routes sont enregistrees via AbsenceServiceProvider, ExpenseServiceProvider, NotificationServiceProvider.
- leopardo_mobile_legacy archive le 2026-06-28 : les apps employee, manager et core remplacent l'application legacy. La validation CI Plan 28 est mise a jour en consequence.


## Phase 3 — Migration complète des routes vers les modules DDD (v4.16.256)

Les 8 derniers contrôleurs ont été migrés vers leurs modules métier respectifs :
- `MeController`, `SiteController`, `AdvancedReportController`, `AuditLogController`, `PredictionController` → `App\Modules\HR\Interfaces\Api\V1\Controllers\`
- `EstimationController`, `EmployeeLoanController` → `App\Modules\Payroll\Interfaces\Api\V1\`
- `NotificationStreamController` → `App\Modules\Notification\Interfaces\Api\V1\Controllers\`

Les anciens contrôleurs dans `App\Http\Controllers\Api\V1\` ont été supprimés.

**Scenarios couverts** : FrontendApiContractTest, backend feature tests existants.

## Phase 9 — Smart Attendance GPS — Phase 1 à 5 (v4.17.5)

**Expense — Route reject REST-compliant**
- `PUT /api/v1/expense-claims/{id}/reject` : rejet d'une note de frais par un manager — valide champ `reason` obligatoire (422 si absent). Retourne 200 + payload `data.status=rejected`.
- `POST /api/v1/expense-claims/{id}/reject` : synonyme conservé pour compatibilité backward.
- Isolation multitenant : un manager d'un autre tenant reçoit 404 (non 403), préservant l'opacité de l'existence de la ressource.
- Rôle : seul un employee avec `manager_role` peut approuver/rejeter (403 sinon).

**Auth Google OAuth améliorée**
- `POST /api/v1/auth/google/token` : connexion via token Google — mock Socialite renforcé (`stateless()->userFromToken()`). Test de rejet 401 pour email inconnu. Test cross-tenant garantissant l'absence de fuite d'isolation.
- Tests couverts : GoogleAuthGlobalLookupTest (lookup global, rejet inconnu, isolation cross-tenant).

## Phase 5 — Migration AbsenceController DDD + HR Domain/Contracts (v4.17.9)

**Absence — Controller DDD canonique (remplacement Planning module)**
- `GET /api/v1/absences` : liste paginée avec filtres `status`, `month`, `year`, `employee_id`. RBAC : employee voit ses propres absences, manager voit toutes celles du tenant.
- `POST /api/v1/absences` : création — rules de solde, conflits de dates gérés par `AbsenceService`.
- `GET /api/v1/absences/{id}` : 404 cross-tenant, 403 si employee ne possède pas l'absence.
- `PUT /api/v1/absences/{id}/approve` : manager uniquement — 404 cross-tenant, 403 non-manager.
- `PUT /api/v1/absences/{id}/reject` : manager uniquement — champ `rejected_reason` requis.
- `DELETE /api/v1/absences/{id}` : employee peut annuler sa propre absence — 404 cross-tenant, 403 si pas propriétaire.
- Correction bug : `absence.php` avait un double prefix `/v1/v1/absences` — corrigé en `absences` (routes étaient mortes).

**HR Domain/Contracts**
- `EmployeeRepositoryInterface` — `findById`, `findByEmail`, `paginateByCompany`, `save`, `delete`
- `DepartmentRepositoryInterface` — `findById`, `allByCompany`, `save`, `delete`
- `ContractRepositoryInterface` — `findById`, `activeByEmployee`, `save`, `terminate`

## Phase 6 — PHPStan vagues 1→4 (v4.18.1)

**Corrections PHPStan sans impact API**
- Cette phase corrige des annotations mixed-types sur services existants sans modification de surface API.
- Aucun nouvel endpoint créé/supprimé — vérifications de régression non nécessaires.
- Services affectés : `AbsenceService`, `AttendanceService`, `CameraService`, `FeatureRegistry`, `PayrollCalculator`, `PlatformCompanyHealthService`.
- Controllers affectés : `EvaluationController`, `HrReportController`, `PlatformCompanyRequestController`, `TaskController` — signature publique inchangée.

**Impact PHPStan**
- `api/phpstan.neon` : Extension Larastan activée — niveau de check renforci progressivement.
- Baseline mise à jour pour exclure les erreurs résiduelles en cours de résolution.

## Phase 7 — Refactor architecture DDD : suppression legacy Api/V1 (v4.21.0)

**Suppression 90 controllers legacy (`app/Http/Controllers/Api/V1/`)**
- Tous les controllers supprimés avaient un doublon fonctionnel dans `app/Modules/*/Interfaces/Api/V1/`
- Conservés : `EdgeController`, `EdgeDownloadController`, `SSO/SSOController` (pas de doublon module)
- Impact routes : aucun — les fichiers de routes `routes/modules/*.php` pointaient déjà vers les modules DDD
- Vérification de non-régression : `FrontendApiContractTest` couvre l'intégralité de la surface API exposée

**Suppression 26 services legacy (`app/Services/`)**
- Services supprimés et leurs 51 consommateurs mis à jour vers les classes modules équivalentes
- Remplacement : `AttendanceService` → `App\Modules\Attendance\...`, etc.
- Consommateurs : Controllers, Listeners, Jobs, Mail, Tests

**Infrastructure manquante créée**
- `Modules/{Growth,Platform,Onboarding,Training}/Infrastructure/` — corrige 4 violations CI `Module Structure Validator`

**Scénarios de régression à valider**
- `FrontendApiContractTest` — surface API complète (toutes routes)
- `backend-tests` (Feature suite complète) — comportement fonctionnel inchangé
- `Module Structure Validator` CI — structure DDD conforme

## Phase 8 — Correctifs CI (suite refactor DDD, v4.22.4)

**Aucun nouvel endpoint / aucun endpoint supprimé — corrections de comportement sur endpoints existants**

- `POST /api/v1/expense-claims` : `ExpenseItem::$fillable` déclarait la colonne inexistante `expense_date` au lieu de `date` (colonne réelle, NOT NULL) — l'insertion d'un item de note de frais échouait systématiquement en base malgré une requête valide (`QueryException` masquée derrière un 500). Corrigé pour utiliser `date`.
  - Scénario à valider : `ExpenseClaimControllerTest::test_employee_can_submit_expense_claim` — statut 201 + `data.status = draft`.
- `GET /api/v1/features/manifest` et `GET /api/v1/features/compatible/{version}` : `filterFeaturesByPermissions()` lisait la clé `required_permissions` alors que `Feature::toManifestArray()` expose `permissions` — le filtre RBAC ne bloquait donc **jamais** aucune feature restreinte coté manifeste (une feature avec `permissions: ['admin.manage']` était renvoyée à tous les rôles). Corrigé pour lire `permissions`. `GET /api/v1/features/{key}` (endpoint `show`) n'était pas affecté (lit déjà `$feature->permissions` directement).
  - Scénario à valider : `FeatureManifestApiTest::it_filters_features_by_permissions` — une feature `restricted_feature` avec permission non accordée ne doit plus apparaître dans `data.features` du manifeste.
- Endpoints d'attendance (`POST /api/v1/attendance/check-in`, `check-out`, historique) : `AttendanceLog` sans casts Eloquent (`check_in`/`check_out`/`date`/`punch_meta`) provoquait des 500 (`Error: Call to a member function ... on string`, `Array to string conversion`) sur des requêtes par ailleurs valides. Comportement fonctionnel des endpoints inchangé (pas de nouveau champ exposé), simple correction de bug empêchant l'exécution.
  - Scénarios à valider : `CheckInTest`, `AttendanceServiceTest::test_check_out_calculates_hours_and_overtime`, `AutoCloseAttendanceCommandTest`.
- Isolation multitenant (`company_id`) rétablie sur `AbsenceType`, `AttendanceLog`, `AttendanceKiosk`, `BiometricEnrollmentRequest` (trait `BelongsToCompany` manquant) — impact direct sur tous les endpoints qui listent ces ressources sans filtre explicite de tenant (ex. `GET /api/v1/absence-types`, `GET /api/v1/attendance/kiosks`) : une entreprise pouvait voir les enregistrements d'une autre entreprise avant ce correctif.
  - Scénario à valider : `TenantModelIsolationTest` (4 assertions concernées).

**Endpoints non affectés**
- Tous les autres endpoints listes dans ce document restent inchangés ; ces correctifs ne touchent qu'à la couche modèle/service, pas aux routes, contrats de requête/réponse ni RBAC declaratif (`RequiresPermission`).

## Phase 2 — Module Marketing : Policies, Actions applicatives, client Ayrshare (PR #858)

**Aucune nouvelle route API publique exposée dans cette phase — couche Policy/Action interne préparant les futurs endpoints REST du module Marketing.**

- `App\Policies\SocialAccountPolicy` : `view`, `connect`, `disconnect` — accès restreint aux managers `principal` ou `marketing` du même `company_id` (pattern `hasManagerRole`, aligné sur `TrainingPolicy`).
  - Scénario à valider : `SocialAccountPolicyTest` — refus pour manager d'un autre tenant, refus pour rôle hors `principal`/`marketing`, autorisation pour manager `marketing` du bon tenant.
- `App\Policies\SocialPostPolicy` : `viewAny`, `view`, `create`, `update`, `delete`, `publish` — mêmes règles de rôle/tenant, plus restriction d'état (`update`/`delete` uniquement sur `draft`/`scheduled`, `publish` interdit si déjà `published`).
  - Scénario à valider : `SocialPostPolicyTest` — transitions d'état interdites (édition d'un post déjà publié, republication), isolation tenant.
- Actions applicatives `ConnectSocialAccountAction`, `CreateSocialPostAction` (`App\Modules\Marketing\Application\Actions`) et client `Ayrshare` : orchestrent la connexion de comptes sociaux et la création de posts en s'appuyant sur les policies ci-dessus.
  - Scénarios à valider : `ConnectSocialAccountActionTest`, `CreateSocialPostActionTest`, `SocialAccountModelTest`.

**Endpoints non affectés**
- Aucune route sous `api/routes/` n'est ajoutée ou modifiée par cette phase (seul le contrôleur pré-existant `dashboard/marketing` reste inchangé). Les prochaines phases exposeront les endpoints REST `SocialAccount`/`SocialPost` consommant ces policies.

## Phase Marketing — Suivi de publication par plateforme (`post_publications`, issue #1432)

**Aucune nouvelle route API publique — nouvelle table tenant + modèle Eloquent consommés en interne par `SocialPublishingService::publishNow()`.**

- Migration `2026_08_03_000001_create_post_publications_table` (tenant) : une ligne par plateforme ciblée par un `social_post`, alignée sur `docs/specifications/MODULE_MARKETING.md` §3.1 (`post_id`, `social_account_id`, `external_post_id`, `status`). Contrainte unique `(social_post_id, platform)` — un appel Ayrshare peut réussir globalement tout en échouant sur une plateforme précise (ex: contenu trop long pour X/Twitter mais accepté sur LinkedIn) ; cette table porte ce détail que les colonnes globales de `social_posts` (`status`, `provider_post_ref`) n'exposaient pas.
- `App\Modules\Marketing\Domain\Models\PostPublication` : modèle scopé tenant (`BelongsToCompany`), `belongsTo` `SocialPost`/`SocialAccount`.
- `SocialPublishingService::publishNow()` étendu : parse `postIds[]` (succès) et `errors[]` (échecs partiels) de la réponse Ayrshare pour upserter un `PostPublication` par plateforme ciblée ; en cas d'échec total de l'appel (exception avant tout retour exploitable), marque chaque plateforme ciblée comme `failed`. Idempotent entre deux appels (upsert sur la contrainte unique), donc rejouable sans dupliquer les lignes en cas de retry du job planifié.
  - Scénario à valider : `PostPublicationTest` — succès complet (une ligne `success` par plateforme + `external_post_id`), succès partiel (une plateforme `success`, une autre `failed` avec `error_message`), échec total (toutes les plateformes ciblées `failed`), idempotence sur double appel (toujours une ligne par plateforme, pas de doublon).

**Endpoints non affectés**
- Aucune route sous `api/routes/` n'est ajoutée ou modifiée par cette phase. `SocialPostControllerTest`/`SocialPublishingServiceTest` existants (contrat `social_posts` inchangé) vérifiés non régressés : 83/83 tests du module Marketing passants (79 pré-existants + 4 nouveaux).

## Platform Super-Admin — Self-service profil, mot de passe, 2FA

**Nouvelles routes** sous `Route::middleware(['auth:super_admin_api', 'throttle:platform-sensitive'])->prefix('platform')` dans `api/routes/api.php` (`App\Core\Auth\Interfaces\Api\V1\PlatformAuthController`) :

- `PATCH /api/v1/platform/auth/profile` : met à jour `name`/`email` du super-admin authentifié (champs `sometimes`). Rejette avec `422 EMAIL_ALREADY_TAKEN` si l'email cible appartient déjà à un autre `super_admins.id`.
  - Scénario à valider : `PlatformAuthTest::test_super_admin_can_update_own_profile`, `PlatformAuthTest::test_super_admin_profile_update_rejects_email_already_taken`.
- `POST /api/v1/platform/auth/change-password` : requiert `current_password` + `new_password`/`new_password_confirmation` (min 8). Vérifie le mot de passe actuel (`401 INVALID_PASSWORD` sinon), met à jour `password_hash`, puis révoque tous les tokens Sanctum actifs du compte sauf celui de la requête courante (durcissement anti-session-hijack après changement de mot de passe).
  - Scénario à valider : `PlatformAuthTest::test_super_admin_can_change_own_password`, `PlatformAuthTest::test_change_password_rejects_wrong_current_password`.

**Endpoints non affectés**
- Aucun changement sur `login`, `me`, `logout`, `2fa/setup|enable|disable` ni sur les guards `super_admin_web`/`super_admin_api` existants. `PlatformAuthTest` complet vérifié : 12/12 passants.

## Recruitment — Portail carrières public (ATS Backend, issue #1324)

**Nouvelles routes**, toutes non authentifiées (`throttle:public-careers` uniquement, aucun `auth:sanctum`/`tenant` middleware) sous `Route::prefix('public/careers')` dans `api/routes/api.php` (`App\Modules\Recruitment\Interfaces\Api\V1\PublicCareerController` / `CandidateApplicationController`) :

- `GET /api/v1/public/careers/{companySlug}` : liste les `JobPosting` `published` (non fermées) de l'entreprise resolue par son `slug` public. 404 si le slug est inconnu.
  - Scenario a valider : `PublicCareerControllerTest` (listing, filtres, isolation tenant, 404 slug inconnu).
- `GET /api/v1/public/careers/{companySlug}/feed.xml` : flux XML publisher (Indeed XML / Google for Jobs) des offres publiees de l'entreprise.
  - Scenario a valider : `PublicCareerControllerTest` (contenu XML, offres brouillon/fermees absentes du flux).
- `GET /api/v1/public/careers/{companySlug}/jobs/{jobPosting}` : detail d'une offre publiee ; 404 pour brouillon/fermee/inexistante ou offre d'une autre entreprise.
  - Scenario a valider : `PublicCareerControllerTest` (detail, 404 cross-tenant, 404 brouillon).
- `POST /api/v1/public/careers/{companySlug}/jobs/{jobPosting}/apply` : soumission de candidature publique (creation `Applicant`, upload CV optionnel ou `resume_url`). 404 si l'offre n'est pas publiee/appartient a une autre entreprise, 422 sur validation.
  - Scenario a valider : `PublicCareerControllerTest` (candidature valide, validation, cross-tenant refuse).

Le tenant est resolu depuis le `companySlug` de l'URL (jamais depuis Sanctum, puisque le visiteur n'a pas de compte) ; le contexte tenant (search_path + binding `current_company`) n'est actif que pour la duree de la requete.

**Endpoints non affectés**
- Les endpoints authentifies existants du module Recruitment (`/recruitment/jobs*`, `/recruitment/applicants*`) restent inchanges.

## PA2-ARCH-011 — Nettoyage doublons de routes /absences et /notifications (issue #1414)

Audit KiloClaw de `api/app/Modules/` : `routes/modules/rh.php` declarait deux fois les memes routes deja definies ailleurs, meme controller/action a chaque fois. Aucun changement de contrat API observable — les deux copies pointaient vers la meme reponse.

- `GET /absences`, `POST /absences`, `GET /absences/{absence}`, `PUT /absences/{absence}/approve`, `PUT /absences/{absence}/reject`, `DELETE /absences/{absence}` : retire le doublon dans `routes/modules/rh.php` (bloc "Module 1 — Absences"). Source unique desormais `routes/modules/absence.php` (deja plus complet : inclut aussi `GET /absences/{absence}/proof`).
  - Scenario a valider : suite `AbsenceControllerTest` existante — comportement identique avant/apres (meme `AbsenceController`, aucune methode modifiee).
- `GET /notifications` : retire le doublon dans `routes/modules/rh.php` (bloc "Module 5 — Notifications"). Source unique desormais `routes/modules/dashboard.php` (`NotificationController::index`, deja utilise par `/notifications/unread`, `/notifications/mark-all-read`, etc.).
  - Scenario a valider : suite `NotificationControllerTest`/`NotificationTest` existante — comportement identique avant/apres (meme controller/action).

**Endpoints non affectés**
- Toutes les autres routes `/notifications/*` (`read-all`, `{notification}/read`, `stream`, `sse-token`) restent dans `routes/modules/rh.php`, inchangees.
- Aucune route publique/authentifiee n'est ajoutee, retiree ou renommee ; seule la definition dupliquee est retiree.

## PA2-ARCH-011 — Modules/Expense devient une facade HTTP pure vers Planning (issue #1414)

Meme audit : `Modules/Expense/{Domain,Application,Infrastructure}` (ExpenseClaim, ExpenseItem, ExpenseService, CreateExpenseClaim, SubmitExpenseClaim, ExpenseRepositoryInterface) etait du code mort jamais reference hors du module — le controller reellement route (`Modules/Expense/Interfaces/Api/V1/Controllers/ExpenseClaimController`, `routes/modules/expense.php`) consommait deja `Planning\Domain\Models\{ExpenseClaim,ExpenseItem}` directement. Supprime, sans changement de contrat API : les endpoints `expense-claims/*` existants (inchanges) continuent de repondre exactement pareil.

Bug corrige au passage (pas un changement de contrat, une correction de bug latent) : `AuthServiceProvider` enregistrait `Gate::policy()` sur le modele mort au lieu du vrai modele `Planning\...\ExpenseClaim` consomme par le controller — corrige.

- Scenario a valider : suite `ExpenseClaimControllerTest` existante (deja verte, teste le vrai controller/modele Planning) — comportement identique avant/apres.

## Issue #1474 — Commande `audit:purge` (rétention RGPD des audit logs)

La matrice RGPD référençait `audit:purge --older-than=24months` sans que la commande existe. Nouvelle commande console `audit:purge` (défaut 24 mois, minimum 1 mois) qui supprime les lignes `audit_logs` dont `created_at` est antérieur au cutoff, planifiée hebdomadairement (`routes/console.php`, `onOneServer`). Aucun endpoint HTTP ajouté/modifié.

- Scenario a valider : `tests/Unit/PurgeAuditLogsCommandTest` (purge des logs > N mois, respect de l'option `--older-than`, no-op si rien d'expiré) + la matrice de conformité RGPD passe le point « limitation de conservation » de PARTIEL a CONFORME (politique documentée dans `docs/security/POLITIQUE_RETENTION_DOCUMENTS.md`).
Note 2026-08-09 (F-11, #1541) : le workflow de cloture de paie est expose via l'API. `POST /payroll-runs/{run}/validate` passe par `PayrollClosingService::validateRh` (audit `payroll_run_validated`), `POST /payroll-runs/{run}/lock` verrouille le run (conditionnel atomique, audit `payroll_run_locked`, reserve principal/comptable), `POST /payroll-runs/{run}/unlock` exige une `reason` (audit `payroll_run_unlocked`), `cancel` refuse les runs verrouilles, `PayrollRunResource` expose `locked_by`/`locked_at`. Les scenarios API doivent verifier : RBAC employee 403, isolation tenant 404, lock sans validation 422, unlock sans raison 422, recalcul d'un run verrouille refuse.
Note 2026-08-23 (#5243) : `GET /payroll-runs/{run}/bordereau` exporte le bordereau de paie d'un run (CSV : section TOTAUX_PAR_COTISATION — lignes de bulletin groupees par type/libelle — puis section RECAPITULATIF_RUN — brut, cotisations salariales, IRG, autres deductions, net, cotisations patronales, cout employeur, bulletins). Scenarios a verifier : RBAC manager (employee 403), isolation tenant (404), run non-DZ (422), totaux CSV egaux aux totaux de la cloture, audit `payroll.bordereau`.
Note 2026-08-09 (F-10, #1540) : `GET /payroll-runs/{run}/journal` exporte le journal de paie mensuel (CSV, toutes rubriques par employe) depuis un run verrouille/cloture. Les scenarios API doivent verifier : RBAC principal/comptable uniquement (employee 403), isolation tenant 404, run non cloture 422, totaux du CSV egaux aux totaux de la cloture, contenu horodate et rejouable.
Note 2026-08-09 (F-20, #1550) : ecarts pointage → paie. `GET /api/v1/payroll-runs/{run}/anomalies` (lecture seule, principal/comptable) agrege doublons de pointage, incoherences, variance brut et ecarts heures pointees vs heures integrees au bulletin (`attendance_vs_payroll`, tolerance 2 h, severite medium/high). Scenarios : RBAC employee 403, isolation tenant 404, totaux coherents avec la cloture.
Note 2026-08-23 (#5243) : `GET /payroll-runs/{run}/bordereau` exporte le bordereau de paie d'un run (CSV : section TOTAUX_PAR_COTISATION — lignes de bulletin groupees par type/libelle — puis section RECAPITULATIF_RUN — brut, cotisations salariales, IRG, autres deductions, net, cotisations patronales, cout employeur, bulletins). Scenarios a verifier : RBAC manager (employee 403), isolation tenant (404), run non-DZ (422), totaux CSV egaux aux totaux de la cloture, audit `payroll.bordereau`.
Note 2026-08-09 (F-10, #1540) : `GET /payroll-runs/{run}/journal` exporte le journal de paie mensuel (CSV, toutes rubriques par employe) depuis un run verrouille/cloture. Les scenarios API doivent verifier : RBAC principal/comptable uniquement (employee 403), isolation tenant 404, run non cloture 422, totaux du CSV egaux aux totaux de la cloture, contenu horodate et rejouable.

## CI main rouge 2026-08-09 — réparation des 43 tests pré-existants

Réparation de la suite backend (tests.yml + payroll-ci) sur les vraies migrations : `national_id` élargi à varchar(500) (cast `encrypted`), `languages.updated_at` réconcilié (00015 + migration additive), tests alignés sur les contraintes réelles (factories pour plan_id/first_name, statuts attendance_logs, Content-Disposition Symfony, PDF dompdf v3 avec décompression FlateDecode + UTF-16BE/LE, PendingCommand->run() explicite), `DemoDzSeeder` idempotent face au verrouillage F-11. Aucun endpoint HTTP ajouté/modifié.

- Scenario a valider : suite complète `Backend (PHP 8.4 + PostgreSQL 16 + Redis 7)` + `Tests module Payroll` + `Backend Coverage (PHPUnit)` vertes sur main.
## Issue #1661 — Commande `biometric:purge-expired` (rétention biométrique, Spec S-1)

Nouvelle commande console `biometric:purge-expired` (rétention par défaut 24 mois, options `--company` et `--dry-run`) qui nullifie les références de templates biométriques expirées (contrat terminé depuis > N mois, ou consentement datant de > N mois quand aucune fin de contrat n'est renseignée), tenant par tenant via `TenantManager::withinTenant`, tracée dans `audit_logs` (action `biometric_templates_purged`), planifiée hebdomadairement (`routes/console.php`, `onOneServer`). Aucun endpoint HTTP ajouté/modifié.

- Scenario a valider : `tests/Feature/BiometricPurgeExpiredTest` (purgé après fin de contrat / non-purgé employé actif / consentement expiré sans contrat / idempotence / dry-run / demandes d'enrôlement / société inconnue) + politique de rétention v2 dans `docs/security/POLITIQUE_RETENTION_DOCUMENTS.md`.

Note 2026-08-11 (#1728) : suppression du repertoire legacy `api/app/Services/` (17 shims `class_alias` backward-compat vers les canoniques `App\Core\…` / `App\Modules\…`). Seule reference mise a jour : `PartnerService.php` (Billing) pointe desormais `App\Core\Auth\Infrastructure\Services\SensitiveDataEncryptor`. Aucun endpoint HTTP ajoute/modifie, aucun contrat de reponse change.

- Scenario a valider : suite backend complete verte (PHP 8.4 + PostgreSQL 16 + Redis 7) + PHPStan + coverage — la suppression ne doit casser aucun import (grep `App\Services\` = 0 reference residuelle).

Note 2026-08-13 : le cockpit super-admin (`front/admin-dashboard`) consomme le nouveau contrat `/admin/*` cree cote API (issue #1764) : `GET /admin/dashboard/stats|activities|alerts`, `POST /admin/dashboard/alerts/{key}/dismiss`, `GET|POST /admin/edge-nodes(/{id}/sync|/revoke)`, `GET /admin/ai/conversations(/{id}/messages)`, `GET /admin/fleet/alerts`, `GET /admin/hr-reports`, `GET|PUT /admin/platform/marketing/oauth-config`. Les scenarios API doivent verifier : guard super_admin (401/403), contrats de reponse exacts (stats/activities/alerts, dismiss persiste dans `platform_alert_dismissals`, oauth `client_secret` chiffre et jamais renvoye en GET, hr-reports `columns`/`rows` pour les 5 types). Couverture : `PlatformAdminDashboardApiTest` (12 tests) + `FrontendApiContractTest` (14 routes).

Note 2026-08-14 (issue #1811) : jours fériés par pays. Nouveau contrat API `public_holidays` — super-admin `GET|POST /api/v1/admin/public-holidays`, `PUT|DELETE /api/v1/admin/public-holidays/{id}` (fériés nationaux, company_id=NULL) ; manager `principal` `GET|POST /api/v1/public-holidays`, `PUT|DELETE /api/v1/public-holidays/{id}` (fériés d'entreprise uniquement, company_id forcé à sa société ; les nationaux restent en lecture seule). Scenarios API a verifier : RBAC (employee 403, comptable 403 en ecriture, super-admin national, principal scope societe), isolation tenant (un principal ne voit/modifie que ses fériés + nationaux), validation payload (country_code size 2, date, year 2020-2100, holiday_type enum), suppression d'un férié national par un principal → 403. Couverture : `PublicHolidayControllerTest` (RBAC + isolation), `PublicHolidayServiceTest` (jours ouvrés, override entreprise, fallback 22), `PayrollCalculatorCoverageTest` (computeWorkedDays DZ nov 2026 → 20 jours).
Note 2026-08-14 (#1813) : workflow de validation des modifications de taux légaux (double signature + audit trail immuable).
- `POST /tax-slabs|/social-contributions` crée désormais un brouillon (`status=draft`) ; `PUT /tax-slabs/{id}|/social-contributions/{id}/submit` soumet (`pending_validation`) ; `PUT /admin/rate-validation/{table}/{id}/approve|reject` (platform_admin uniquement, motif obligatoire au rejet) ; `GET /tax-slabs/{id}/history|/social-contributions/{id}/history` lit l'audit trail append-only (`tax_rate_change_log`). Scénarios : un barème `pending_validation` n'est PAS utilisé dans les calculs (seul `active` l'est), approbation par un manager → 401 (routes admin) / 404 (routes tenant), rejet sans motif → 422, ancienne ligne active → `superseded` à l'approbation, historique trace chaque transition (created/submitted/approved/rejected/superseded avec état avant/après), UPDATE/DELETE sur le log → bloqués.
- Couverture : `TaxSlabValidationWorkflowTest` (7 tests), `TaxRateChangeLogTest` (3 tests).

Note 2026-08-14 (#1814) : interface admin des barèmes fiscaux + simulateur.
- `GET|POST /admin/tax-slabs`, `PUT|DELETE /admin/tax-slabs/{id}`, `POST /admin/tax-slabs/reset-defaults` (platform_admin uniquement, lignes nationales `company_id NULL` — le référentiel légal ; les overrides entreprise restent côté tenant) ; `POST /payroll/simulate` (manager principal/comptable) et `POST /admin/payroll/simulate` (platform_admin) — simulation dry-run avec `slabs_override` optionnel, aucune persistance. Scénarios : breakdown cohérent (brut − cotisations = assiette ; impôt par tranche ; net ; coût employeur), reset-defaults régénère le barème légal du moteur, RBAC (employé 403, non authentifié 401), non-persistance vérifiée.
- Couverture : `PayrollSimulationControllerTest` (4 tests).

Note 2026-08-14 (#1815) : interface admin des cotisations sociales + simulation plafonnée.
- `GET|POST /admin/social-contributions`, `PUT|DELETE /admin/social-contributions/{id}` (platform_admin, lignes nationales ; filtre `type` employee/employer) ; `/payroll/simulate` accepte `ignore_caps` (comparaison avec/sans plafond légal, via `AbstractCountryRules::withCapsEnabled()`). Scénarios : CRUD national (company_id null), isolation tenant (les lignes admin ne fuient pas vers l'index tenant), brut > plafond → cotisation plafonnée (CM 900k → 31 500 sur 750k), `ignore_caps` → 37 800 sur le brut complet.
- Couverture : `SocialContributionAdminControllerTest` (3 tests) + `PayrollSimulationControllerTest` étendu.
Note 2026-08-14 (#1817) : archivage automatique des bulletins PDF dans le Cabinet employé. `GET /me/pay-slips/{slip}/document` (nouvel endpoint, propriétaire ou manager ; isolation tenant 404 ; repli sur le PDF standard si le run n'est pas clôturé) ; suppression d'un `CabinetDocument` `read_only` → 403. Scénarios : après `lock()`, un document par bulletin (audit `payslip_archived`), double exécution du job → pas de doublon, employé d'une autre société → 404. Couverture : `PaySlipCabinetArchiveTest` (4 tests).
 (feat(payroll): archivage automatique bulletin PDF dans le Cabinet employé après clôture (Closes #1817))


Note 2026-08-14 (issue #2172, QA pass) : durcissement isolation + contrat d'audit paie.
- `PUT|DELETE /api/v1/tax-slabs/{id}` (+ `/submit` et `/{id}/history`) : une ressource d'un AUTRE tenant répond désormais **404** (et non 403) — convention d'isolation `PayrollTenantIsolationTest` (le manager étranger ne doit pas deviner l'existence de la ligne). Scénario : manager B `PUT /tax-slabs/{slab-de-A}` → 404, `DELETE` → 404, `history` → 404 ; manager A sur sa propre ligne → inchangé.
- `POST /payroll-runs/{id}/calculate` : le run persiste désormais `rules_version`, `rules_identifier` et `rules_period` des règles EFFECTIVES (les bulletins les portaient déjà — le run ne les avait jamais, d'où `NULL` dans `payroll_calculation_audits`). Scénario : après calcul, `GET /payroll/audit/{correlationId}` expose rules_version/rules_identifier non vides.
- Couverture : `PayrollTenantIsolationTest`, `PayrollAuditTest`, `BiometricPurgeExpiredTest`, `SensitiveDataAccessAuditTest`, `QueueObservabilityApiTest`, `MigrationSchemaPlacementTest`, `CotisationSimulationTest`, `PayrollCalculationContractTest`.

Note 2026-08-15 (campagne QA complète, issues #2652/#2653/#2654/#2662) : durcissement du contrat d'erreur et des routes runtime.
- `POST /auth/login` (tenants) : plus de 500 brut — les comptes existants à `password_hash` NULL ou verrouillés (`locked_until`) renvoient désormais un 401/403 propre selon le cas (`AuthLoginHardeningTest`) ; le login d'un email inconnu reste un 401.
- Contrat d'erreur homogène : les endpoints API renvoient un body JSON conforme (message + code) au lieu de HTML/500 générique — couvert par `ApiErrorContractTest` ; les erreurs hors contrat (`{message: Server Error}`) sont éliminées.
- Routes runtime : `POST /edge/{id}/sync` (EdgeNodeController::sync) implémentée (elle répondait 500 — route déclarée sans action) ; doublon `POST /webhooks/{endpoint}/test` supprimé. Couverture : `EdgeNodeSyncRouteTest`.
- Garde CI : `dev-hub/tools/check-openapi-route-coverage.py` étendu (routes DDD `api/routes/**` incluses, allowlist `openapi-coverage-allowlist.txt` ajustée — 524/706, 0 drift) — un endpoint non documenté OpenAPI fait échouer la CI.
- SDK régénérés (`dev-hub/sdk/javascript/leopardoClient.js`, `dev-hub/sdk/python/leopardo_client.py`, `dev-hub/openapi/v1.yaml`, `MANIFEST.json`) alignés sur `api/openapi.yaml` (534 opérations).

Note 2026-08-22 (PA2-SEC-INPUTS) : toute nouvelle surface d'entree doit etre testee en rejet fail-closed avant l'action metier. Le lot de stabilisation couvre les signatures webhook et headers malformes, les parametres camera (`camera_id`, token, IP), les filtres Fleet/Cabinet allowlistes et bornes, les en-tetes CSV employes (colonnes inconnues ou dupliquees, contenu invalide, volume maximal), les uploads audio IA (MIME, taille, langue, conversation_id et voice) ainsi que les URLs de redirection checkout limitees a l'origine autorisee. Ajouter un cas 422 ou 401 pour toute valeur hors contrat et verifier qu'aucune donnee sensible n'apparaisse dans les URLs ou logs.

Note 2026-08-22 (issue #5268) : rapports de pointage par période — `GET /attendance/monthly-report` généralisé en moteur de rapports.
- `period=day|week|month` (défaut `month`, rétro-compatible) ; ancres `date` (Y-m-d), `week` (Y-m-d — semaine ISO lundi→dimanche), `month` (Y-m), interprétées dans le fuseau entreprise.
- Filtres `department_id` (équipe) et `employee_id` (fiche individuelle) ; `format=json|csv|pdf`.
- RBAC : scope manager `visibleToManager` conservé (PA2-SEC-002/003) — un manager `dept` filtrant sur un AUTRE département reçoit zéro ligne (combinaison AND filtres × scope, jamais d'élargissement).
- Contrat : `data.period.type` ajouté, `data.period.month` conservé (rétro-compat) ; chaque ligne employé expose `department_id`/`department_name` ; exports nommés `attendance-report-<period>-<from>_<to>.<ext>` (CSV neutralisé #4169, PDF i18n ×4).
- Scénarios : journalier (borne jour), hebdomadaire (borne lundi→dimanche, hors-semaine exclue), mensuel (rétro-compat), défaut `month`, filtre équipe, filtre employé, export CSV hebdo (en-tête + valeurs), export PDF jour (Content-Disposition), RBAC scoped manager, `period` invalide → 422.
- Couverture : `AttendanceReportTest` (13 tests) + `AttendanceMonthlyReportTest` (rétro-compat intacte) — suite `tests/Feature/Attendance` 62/62.

Note 2026-08-22 (issue #5260) : contrats par pays — modèles légaux + signature explicite.
- `GET /api/v1/contracts/templates?country=DZ|MA|TN|SN[&contract_type=cdi|cdd]` (principal/rh) : bundle légal (références, période d'essai, préavis, congés, HS, SMIG, cotisations, clauses CDI/CDD) ; pays inconnu → 422 `CONTRACT_TEMPLATE_NOT_FOUND`, employé → 403.
- `POST /api/v1/contracts` : `apply_legal_template` (défaut : semer quand `clauses` absent) — clauses du pays de l'entreprise de l'employé, jamais d'écrasement des clauses explicites.
- `POST /api/v1/contracts/{id}/sign` : signature explicite idempotente (`signed_at` + `signed_document_path` optionnel) ; 403 non-manager, 404 cross-tenant.
- Scénarios à vérifier : bundles ×4 pays, seed au store (entreprise DZ → clauses loi 90-11), clauses explicites préservées, idempotence sign, historique amendements complet (list chronologique), isolation tenant.
- Couverture : `tests/Feature/HR/ContractByCountryTest.php` (9 tests) — contrat OpenAPI documenté (745/745 routes couvertes).

Note 2026-08-24 (issue #5232) : paramétrage comptable par entreprise — `GET/PUT /api/v1/accounting/settings`.
- `GET /api/v1/accounting/settings` : renvoie la ligne de paramétrage de l'entreprise courante (devise, langue des documents, `tva_rates`, `number_series` par DocumentType, mentions légales, `template_style`) ; défauts dérivés du pays de l'entreprise via CountryDefaults si aucun paramétrage persisté.
- `PUT /api/v1/accounting/settings` : upsert d'une ligne par entreprise (RBAC `api.manager:comptable,principal`, employé → 403) ; validation 422 (devise hors registre, langue hors fr/ar/tr/en, `tva_rates` {label,rate} invalide, mentions > 2000 caractères).
- Provisioning : listener `ProvisionAccountingSettings` sur `CompanyCreated` (withinTenant, additif non bloquant, idempotent).
- Scénarios à vérifier : défauts pays DZ (DZD, fr, TVA 19 %, série `FAC`), upsert puis relecture, validation 422 ×4, RBAC, isolation tenant, provisioning + idempotence.
- Couverture : `tests/Feature/Accounting/AccountingSettingsTest.php` (12 tests) — OpenAPI documenté (756/756 routes couvertes), SDK régénérés.

Note 2026-08-24 (issue #5288) : activation guidée de la Comptabilité — `GET/POST /api/v1/accounting/activation`.
- `GET /api/v1/accounting/activation` : check-list d'activation de l'entreprise courante (`settings`, `contact`, `example_invoice`) — RBAC `api.manager:comptable,principal`, employé → 403.
- `POST /api/v1/accounting/activation` : exécution idempotente de l'activation complète (paramétrage + contact démo + facture EXEMPLE) — rejouable sans effet de bord (re-poster = même état).
- Scénarios à vérifier : GET avant activation (check-list vide), POST complet puis relecture GET (check-list remplie), idempotence du POST (2e appel), RBAC employé → 403, isolation tenant.
- Couverture : `tests/Feature/Accounting/AccountingActivationTest.php` — OpenAPI documenté, SDK régénérés.

Note 2026-08-25 (issue #5522) : audit des accès au portail client — `GET /api/v1/accounting/documents/shared/{document}/accesses`.
- `GET /api/v1/accounting/documents/shared/{document}/accesses` : liste paginée (date décroissante) des événements `accounting.share.info` / `accounting.share.download` pour TOUS les partages du document (qui a consulté/téléchargé, quand, depuis quelle IP — réponse à incident RGPD loi 18-07) — RBAC `api.manager:comptable,principal`, employé → 403, non authentifié → 401, document inconnu ou cross-tenant → 404 (fail-closed), `per_page` 1-100, le `share_token` n'est jamais exposé.
- Scénarios à vérifier : principal 200 (2 accès réels info+download, ordre décroissant, champs action/module/request_id/ip_address/user_agent/created_at), comptable 200, employé 403, 401, 404 document inconnu, 404 cross-tenant, pagination (5 accès → 3 pages, `meta.total`).
- Couverture : `tests/Feature/Accounting/ShareAccessAuditTest.php` (7 tests) — OpenAPI documenté, miroir + SDK régénérés.

Note 2026-08-24 (issue #5271) : déclaration TVA simplifiée par période — `GET /api/v1/accounting/reports/vat-declaration`.
- `GET /api/v1/accounting/reports/vat-declaration?period=YYYY-MM[&format=json|csv]` : déclaration mensuelle du tenant courant (RBAC `api.manager:comptable,principal`, employé → 403) — TVA collectée (factures + reçus), déductible (avoirs), net, détail par taux (assiette HT, taxe, TTC) ; brouillons et annulés exclus ; période invalide → 422 ; `format=csv` → export `vat-declaration-<period>.csv`.
- Multi-taux TVA par pays dans les défauts settings (DZ 19/9, MA 20, TN 19, SN 18, CI 18, TR 20, FR 20…) + mentions légales par défaut par pays.
- Scénarios à vérifier : golden août 2026 (collectée 6 200/678/6 878 · déductible 300/57/357 · net 5 900/621/6 521), période vide → zéros, exclusion brouillon/annulé/hors période/proforma, isolation tenant, CSV, RBAC.
- Couverture : `tests/Feature/Accounting/VatDeclarationTest.php` (8 tests) — OpenAPI documenté (757/757 routes couvertes), SDK régénérés.
Note 2026-08-22 (issue #5282) : supervision queue prod — la commande `php artisan queue:health-check` couvre désormais le driver `database` (table `jobs`, driver prod 0 €) en plus de Redis : profondeur par queue (jobs prêts, non réservés), jobs réservés > 10 min (worker mort → `stale_reserved_jobs`), `failed_jobs` ; sortie JSON ; exit FAILURE si seuils dépassés (`--max-pending=50`, `--max-failed=10`, `--max-stale-minutes=10`) + alerte Slack opt-in (`SLACK_MONITORING_WEBHOOK_URL`, silencieux si absent). Workflow `.github/workflows/queue-supervision.yml` (cron 5 min, offset +2 min du drain `queue-worker-fallback.yml`) → run rouge < 15 min après une panne (DoD #5282). `GET /api/v1/health` expose `failed_jobs` (scrapers d'uptime externe).
- Scénarios à vérifier : queue vide → SUCCESS ; backlog > seuil → FAILURE (exit 1) ; job réservé > 10 min → FAILURE avec `stale_reserved_jobs` ; job réservé récent → SUCCESS (pas de faux positif) ; `failed_jobs` > seuil → FAILURE ; driver `sync` → SUCCESS (pas de check Redis en test).
- Couverture : `QueueSupervisionDatabaseTest` (5 tests) + `QueueFailedJobsTableTest` (existant).
Note 2026-08-22 (issue #5259) : plans de carrière — événements de carrière (promotion/raise/transfer/title_change).
- `GET|POST /api/v1/career-events`, `GET|PUT|PATCH|DELETE /api/v1/career-events/{id}` (édit/suppression `pending` uniquement), `PUT /api/v1/career-events/{id}/approve|reject|apply`. Workflow `pending → approved → applied` (ou `rejected`) ; `apply` met à jour l'employé (position_id, department_id, salary_base) en transaction → impact paie au run suivant.
- Scénarios à vérifier : création manager avec snapshot `from_*` (poste/département/salaire courants de l'employé), employé → 403 sur create et lecture limitée à son propre parcours, manager `dept` scopé (PA2-SEC-002) / `superviseur` (PA2-SEC-003), isolation tenant (ressource d'une autre société → 404, cible poste/département cross-tenant → 422), transitions invalides (apply sur `pending` → 403, apply sans cible → 422 CAREER_EVENT_NOTHING_TO_APPLY, edit/delete hors `pending` → 403), `GET /me/career` expose `data.career_events` (parcours complet contrats + événements).
- Couverture : `tests/Feature/HR/CareerEventTest.php` (12 tests) — contrat OpenAPI documenté (9 opérations, 753/753 routes couvertes).
Note 2026-08-23 (issue #5225) : envoi email des documents + portail client sécurisé.
- Partage tokenisé (`accounting_document_shares` : token 64 caractères, expiration 14 j, email destinataire) — RGPD : accès strictement limité au document partagé (pattern CabinetShare #1817) ; le token est la credential, pas d'auth Sanctum.
- `GET /accounting/documents/shared/{token}` : méta du document partagé (numéro, type, statut, TTC, expiration) — token inconnu/expiré → 404.
- `GET /accounting/documents/shared/{token}/download` : PDF depuis le disque privé — token inconnu/expiré → 404 ; throttle dédié ; Content-Disposition `attachment`.
- `DocumentShareMail` : PDF en pièce jointe + lien sécurisé ; `SendDocumentEmail` garantit le PDF (job #5224), crée le partage, envoie, `sent_at` + statut `sent` (transition minimale — workflow complet via #5223).
- Commande artisan `accounting:send-document {document} [--email=]`.
- Scénarios : envoi avec pièce jointe + lien, méta publiques, téléchargement PDF, token expiré/inconnu → 404, accès limité au document partagé (un token ne révèle que son document), RBAC sans effet sur les routes publiques.
- Couverture : `DocumentShareEmailTest` (6 tests).
HEAD
## Corrections de pointage — workflow complet (issue #5267, 2026-08-23)

- `POST /attendance/corrections` — demande avec justificatif optionnel (`proof`, multipart ≤ 5 Mo, jpg/jpeg/png/pdf/heic) ; refusée (422 `ATTENDANCE_PERIOD_CLOSED`) si la date est dans une période clôturée (`attendance_period_closures`).
- `GET /attendance/corrections` — file de corrections (manager/RH) avec `proof_url` + flag `anomaly` (conflit session géo validée > 15 min).
- `GET /attendance/corrections/{correction}/proof` — téléchargement du justificatif (propriétaire + managers ; 404 cross-tenant / sans pièce).
- `POST|PUT /attendance/corrections/{correction}/approve|reject` — décisions tracées `AuditLog` (requested/approved/rejected) ; bloquées sur période close (422).
- Commande `attendance:close-period --company=<slug> --month=YYYY-MM` — clôture idempotente et tracée.
- Couvert par `tests/Feature/Attendance/CorrectionWorkflowV2Test` (7 tests), `CorrectionWorkflowTest`.

Note 2026-08-23 (issue #5229) : trésorerie Phase B — paiements + rapprochement + relances.
- Enregistrement : `POST /accounting/documents/{document}/payments` — règle « jamais payé > total » (422 `PAYMENT_EXCEEDS_TOTAL`, rien n'est écrit), documents émis uniquement (422 `PAYMENT_ON_UNSENT_DOCUMENT`), `paid_amount` + statut document mis à jour (partially_paid/paid — transition minimale, workflow complet via #5223).
- Rapprochement : `POST /accounting/payments/{payment}/reconcile` — pending/recorded → matched + `reconciled_at`, idempotent.
- Liste : `GET /accounting/payments?document_id=&status=` — RBAC comptable/principal (403 sinon).
- Relances : `POST /accounting/reminders/run` + commande `accounting:send-payment-reminders` — stages J+7/J+15/J+30 paramétrables (`accounting_settings.payment_reminder_days`), cibles documents émis non soldés échus, unique (document, stage) → zéro doublon, notification in-app aux managers principal/comptable (template `accounting_payment_reminder`, i18n ×4), échec notification ≠ échec relance (log).
- Couverture : `AccountingPaymentTest` (14 tests) — suite `tests/Feature/Accounting` 23/23 ; PHPStan 0 ; Pint PASS ; OpenAPI couverture 754/754.
Note 2026-08-24 (issue #5223) : cycle de vie des documents comptables via l'API — couverture HTTP complète du contrôleur.
- `POST /api/v1/accounting/documents` crée un brouillon numéroté (type invoice/credit_note/proforma…, lignes requises → 422 sinon, totaux HT/TVA/TTC calculés, série paramétrable via `number_series`).
- `GET /api/v1/accounting/documents` liste avec filtres (`type`, `status`, `contact_id`, `from`, `to`, `per_page`) ; `GET /api/v1/accounting/documents/{id}` détail lignes + paiements ; `GET /api/v1/accounting/documents/next-number?type=` aperçu du prochain numéro.
- `POST /api/v1/accounting/documents/{id}/send` draft → sent (facture/avoir sans contact → 422) ; `POST .../payments` encaissement (partiel → `partially_paid`, solde → `paid`, excédent → 422) ; `POST .../cancel` annulation motivée ; `POST .../credit-note` avoir lié à une facture émise (montant borné au reste à payer, 422 si facture brouillon/annulée/payée).
- Overdue : lecture rafraîchit les statuts échus (`due_date` dépassée sur sent/partially_paid → `overdue`).
- RBAC : manager principal/comptable autorisés, employé → 403 ; isolation tenant → 404 cross-company.
- Couverture : `tests/Feature/Accounting/AccountingDocumentApiTest.php` (12 tests) — gate coverage module Accounting ≥ 70 % (DoD #5228) : 67,4 % → 86,5 % sur #5230, 87,7 % sur #5288.


Note 2026-08-24 (issue #5235) : notes de frais approuvées → écritures comptables automatiques (Phase C expense → comptabilité).
- Déclenchement automatique : à l'approbation d'une `ExpenseClaim`, l'observer `ExpenseAccountingEntryObserver` génère la partie double (D charge catégorie dominante 6251/6256/6064/626/658 / C 425 personnel), équilibre débit = crédit garanti (`UnbalancedExpenseEntriesException`), référence traçable `EXPENSE-{id}` ; rejet d'une note approuvée → écritures annulées ; régénération IDEMPOTENTE (contrainte unique note/compte).
- `GET /api/v1/expense-claims/{id}/accounting-entries` : lignes d'écriture d'une note (RBAC `api.manager:principal,comptable`, employé → 403, isolation tenant fail-closed → 404).
- `POST /api/v1/expense-claims/{id}/accounting-entries/regenerate` : régénération des lignes (réservée comptable, 403 `INSUFFICIENT_ROLE` sinon).
- Scénarios à vérifier : golden 10 000 → D 6251 / C 425 balance 0, déclenchement auto à l'approbation, idempotence de la régénération, rejet → void, RBAC ×3, isolation tenant, refus d'un journal déséquilibré.
- Couverture : `tests/Feature/Expense/ExpenseAccountingEntriesFlowTest.php` (13 tests) — OpenAPI documenté (2 opérations + schéma `ExpenseAccountingEntry`, 803 routes couvertes), SDK JS/Python régénérés.

Note 2026-08-24 (issue #5227) : i18n ×4 du module Comptabilité — messages API localisés (fr/en/tr/ar), zéro chaîne hardcodée, parité des catalogues.
- Surface API : les messages d'erreur et de validation du module Accounting passent par `__('accounting.*')` / `__('errors.*')` (renderer #4171) — plus aucun littéral `message => '...'` ni `throw '...'` français brut (hors codes machine MAJUSCULES et clés de catalogue) dans `api/app/Modules/Accounting/**` ; la locale est pilotée par `preferred_language` de l'utilisateur authentifié (pattern #4592, fallback Accept-Language).
- Catalogues : `api/lang/{fr,en,tr,ar}/accounting.php` (labels documents `document_type_*` ×6, statuts `status_*` ×6, TVA, workflow) et `errors.php` (codes des DomainException : `PAYMENT_EXCEEDS_TOTAL`, `PAYMENT_ON_UNSENT_DOCUMENT`, `CREDIT_NOTE_REQUIRES_SOURCE_INVOICE`, `DELIVERY_NOTE_REQUIRES_DELIVERY_DATE`, `DOCUMENT_NOT_FULLY_PAID`, `INVALID_DOCUMENT_TRANSITION`…) — parité stricte des clés ×4 (garde CI `dev-hub/tools/check-accounting-i18n.py`, job « i18n Comptabilité ×4 » du workflow `accounting-ci.yml`).
- PDF : labels des documents comptables (`accounting-document.blade.php`) localisés ×4 via les mêmes catalogues ; RTL arabe vérifié ; libellés de données (ex. TVA `label_key`) laissés aux données seed.
- Scénarios à vérifier : chaque erreur métier renvoie un message dans la langue de l'utilisateur (fr/en/tr/ar) sans retomber sur la clé brute ; parité des clés ×4 des deux catalogues ; zéro littéral non localisé dans le module (scan CI) ; libellés PDF ×4 (type + statut) ; RTL arabe.
- Couverture : `tests/Feature/Accounting/AccountingI18nTest.php`, `AccountingI18nMessagesTest.php`, `DocumentPdfRendererTest.php` + suite module Accounting (coverage 86,45 % ≥ 70 % DoD #5228) — garde `check-accounting-i18n.py` verte.
HEAD
Note 2026-08-25 (issue #5436) : 2FA/TOTP comptes entreprise. Scénarios à vérifier : (1) login sans 2FA → token direct (rétrocompat) ; (2) enroll → confirm (code invalide 422 / valide 201 + recovery codes) ; (3) login avec 2FA → `mfa_challenge` + token révoqué (jamais délivré) ; (4) verify code valide → token utilisable sur `/auth/me` ; (5) challenge à usage unique (2ᵉ use → 401) ; (6) recovery code à usage unique (2ᵉ use → 422) ; (7) politique `mfa_required_roles` → 403 `TWO_FACTOR_REQUIRED` ; (8) disable avec code ; (9) remember device → login suivant sans challenge ; (10) parité i18n ×4.

Note 2026-08-25 (issue #5437) : garde anti-collision de préfixes de migrations inter-PRs — `dev-hub/tools/check-migration-prefixes.mjs` branché dans Hygiene Guards. Scénarios à vérifier : (1) PR introduisant un préfixe déjà sur main → échec ; (2) PR introduisant un préfixe déjà pris par une AUTRE PR ouverte → échec (cas réel détecté : `2026_08_24_000003` partagé entre #5406 attendance et #5394/#5424 paie→compta) ; (3) préfixe libre → vert ; (4) branche sans migrations → vert ; (5) main reste vert (0 faux positif — préfixes déjà sur main exclus du contrôle).

Note 2026-08-24 (issues #5353/#5354/#5355) : ADR-0016 — consolidation des routes pointage sous `/api/v1/attendance/*` + fusion SmartAttendance.
- Phases 2-5 : chemin d'usage unique de la géofence (`GeofenceZoneService`) et surface API pointage consolidée sous `/attendance/*` (sessions → `/geo-sessions`, geo-events, mode) — alias `/smart-attendance/*` SUPPRIMÉS en Phase 5 (#5356), 404 attendus sur les anciens chemins.
- Phase 4 : fusion des modèles/services/commandes SmartAttendance → Attendance (shims `@deprecated` dans SmartAttendance pour BC) ; commande console `AutoCloseGeoSessionsCommand` → `AutoCloseAttendanceCommand` (alias conservé, `api/routes/console.php`).
- Scénarios à vérifier : routes `/attendance/*` uniquement (sessions/geo-events/mode), 404 sur `/smart-attendance/*` (alias supprimés Phase 5 #5356), migration console (schedule `attendance:auto-close` unique), isolation tenant géofence, PHPStan Strict vert sur les fichiers fusionnés.
- Couverture : `tests/Feature/Attendance/Geo*` (6 tests migrés) + `GeoRoutesMigrationTest`.
HEAD


## Rapprochement bancaire (Phase D, #5435) — scénarios Feature

- `BankStatementImportTest` : import CSV valide (201, 2 lignes) ; en-tête invalide (422, rien d'inséré) ; doublon d'import (409 `BANK_STATEMENT_DUPLICATE_IMPORT`) ; lignes partielles signalées (`errors[]` avec numéros de ligne) ; RBAC employé (403) ; relevé cross-tenant (404).
- `BankReconciliationTest` : matching exact (score 100 → paiement `matched`, ligne `matched`, relevé `reconciled`) ; approximatif (score < 100 → ligne `pending` + proposition, relevé `reconciling`) ; sans candidat (ligne `pending`) ; idempotence (second passage sans nouvel auto-match).
- `BankReconciliationManualTest` : rapprochement manuel + lettrage (`reconciled_at`) ; re-match d'une ligne déjà rapprochée (409) ; ligne cross-tenant (404).
- `BankStatementStatusTest` : soldes attendus/réels, lignes matched/pending, écart de clôture.

Note 2026-08-26 (PM hygiene, PR #5597) : retour au vert des checks backend — RBAC Comptabilité restauré + webhooks idempotents + 2FA.
- RBAC : `GET /api/v1/accounting/reports/vat-declaration` et `POST /api/v1/accounting/currency/convert` retrouvés HORS groupe `api.manager` (merge) → **regroupés sous `api.manager:principal,comptable`**. Scénarios à vérifier : employé simple → 403 (avant : 200) ; comptable/principal → 200 ; non authentifié → 401 ; les deux endpoints restent sous le préfixe `/accounting` (aucun changement de chemin).
- Webhooks entrant : `webhook_events` qualifiée `public.webhook_events` (modèle + garde `Schema::hasTable`) → l'idempotence (rejeu Stripe/Chargily/email-bounce/marketing-lead) fonctionne quel que soit le search_path de session. Scénarios : rejeu du même événement → `replayed: true` + aucun effet double ; table absente (fixtures MVP) → traitement sans déduplication (fail-open journalisé) ; migration `webhook_events` rejouée (`artisan migrate` idempotent) → no-op (garde F-17).
- 2FA/TOTP (#5436) : `mfa_required_roles` lu comme réglage de schéma (sans `company_id` — colonne inexistante). Scénarios : login sans politique → token direct ; politique active pour `rh,principal` → 403 `TWO_FACTOR_REQUIRED` pour RH sans 2FA ; aucun 500 sur les flux auth (régression 2026-08-25 : 30+ tests en échec).
- Audit partages (#5522) : actions `accounting.share.info` / `accounting.share.download` (préfixe module, convention #5439) → `GET /accounting/documents/shared/{document}/accesses` liste bien les accès (avant : 0 ligne).
- Payroll : `PayrollPaymentOrder::items()` a une FK explicite `payment_order_id` → l'ordre de virement prépare ses lignes sans QueryException (`column payroll_payment_order_id does not exist`).
- Couverture : `VatDeclarationTest`, `AccountingMultiCurrencyTest`, `WebhookIdempotenceTest`, `EmailBounceWebhookControllerTest`, `ShareAccessAuditTest`, `PayrollPaymentOrderFlowTest`, `TwoFactorAuthTest`, `AccountingActivationTest` (route `/activation/complete`), `LangCatalogParityTest` (fins de fichier `];` tolérées), `OpenApiDocsTest` (`openapi: "3.0.3"` quoté).

## BC-24 TRAVEL — API réseau & trajets (TRAVEL-306..311, 2026-08-30)

Deuxième tranche de l'épic 3xx : `GET|POST /travel/vehicles`, `GET|PUT|DELETE /travel/vehicles/{travelVehicle}` ;
`GET|POST /travel/routes`, `GET|PUT|DELETE /travel/routes/{travelRoute}` ; sous-ressource étapes
`GET|POST /travel/routes/{travelRoute}/stops` + `PUT|DELETE /travel/routes/{travelRoute}/stops/{travelRouteStop}`
(rank auto-attribué, réordonnancement) ; `GET|POST /travel/trips` (génération transactionnelle des sièges),
`GET|PUT|DELETE /travel/trips/{travelTrip}` ; `GET|POST /travel/trips/{travelTrip}/prices` +
`GET|PUT|DELETE /travel/trips/{travelTrip}/prices/{travelTripPrice}` (409 sur doublon (trip, classe)) ;
`POST /travel/trips/{travelTrip}/publish|cancel` (transitions validées, motif obligatoire à l'annulation,
événements outbox `travel.trip.published.v1`/`travel.trip.cancelled.v1`) ; `GET /travel/trips/search`
(filtres origin/destination/date/plage/moyen/statut/prix).
- Scénarios à vérifier : 401 sans auth ; 403 feature flag inactif ; référence cross-tenant (ville, route,
  carrier, classe) → 422 ; ressource cross-tenant → 404 ; trajet publié verrouillé → 422 ; doublon
  (trip, classe) → 409 ; doublon code classe → 422 ; sièges générés en nombre exact ; outbox dédup par
  (tenant, idempotency_key) ; recherche paginée sans N+1.
- Couverture : `api/tests/Feature/Travel/TravelVehicleApiTest.php`, `TravelRouteApiTest.php`,
  `TravelTripApiTest.php`, `TravelTripPriceApiTest.php`, `TravelTripWorkflowTest.php`, `TravelTripSearchTest.php`
  (+ 135 tests Travel au total, dont correctifs d'invariants 2xx protégés par savepoint).

## BC-24 TRAVEL — API réservations & billetterie (TRAVEL-312..318, 2026-08-30)

Troisième tranche de l'épic 3xx : `GET|POST /travel/bookings` (+ détails), `POST /travel/bookings/{booking}/confirm|cancel|refund|issue-ticket`,
`POST /travel/tickets/{ticket}/check-in`, `GET /travel/trips/{trip}/manifest`.
- Scénarios à vérifier : création avec verrouillage transactionnel des sièges (2 réservations concurrentes → 1 seule obtient le siège) ;
  idempotence (`idempotency_key` rejouée → même réservation, pas de doublon) ; total calculé côté serveur depuis les tarifs ;
  PII jamais exposée (`has_document` booléen, jamais le n° de pièce) ; trajet non publié → 409 ; siège explicite indisponible → 409 ;
  transition invalide → 422 ; motif obligatoire (cancel/refund) ; billets : 1 par passager, ré-émission idempotente, check-in → checked_in ;
  manifeste trié par siège sans n° de pièce ; cross-tenant → 404.
- Couverture : `api/tests/Feature/Travel/TravelBookingApiTest.php`, `TravelBookingWorkflowTest.php` (148 tests Travel au total).

## BC-24 TRAVEL — API locations, hôtels & RBAC (TRAVEL-319..322, 2026-08-30)

Dernière tranche de l'épic 3xx : `GET|POST /travel/rental-vehicles` (+ images), `GET|POST /travel/rental-bookings` + cancel,
`GET|POST /travel/hotels` + chambres, matrice RBAC globale.
- Scénarios à vérifier : non-chevauchement des réservations de location (409) ; montant calculé serveur (prix/jour × durée) ;
  idempotence ; classification hôtel 1-5 (422 hors bornes) ; recherche par ville ; image sous-ressource (404/403) ;
  matrice RBAC : employé simple → 403 sur toutes les écritures, lecture ouverte, cross-tenant → 404, flag inactif → 403,
  non authentifié → 401.
- Couverture : `api/tests/Feature/Travel/TravelRentalApiTest.php`, `TravelHotelApiTest.php`, `TravelRbacMatrixTest.php`
  (168 tests Travel au total) + `docs/security/TRAVEL_RBAC_MATRIX.md`.
## BC-24 TRAVEL — Boutique en ligne & paiements (TRAVEL-401..409, 2026-08-30)
Début de l'épic 4xx : `GET /travel/shop/trips` (recherche trajets publiés), `GET /travel/shop/trips/{trip}` (+ available_seats),
`POST /travel/shop/bookings` (source online, expiration), `GET /travel/shop/bookings/{reference}` (suivi sans code en clair),
`POST /travel/payments/initiate` (idempotent), `POST /travel/payments/callback` (webhook public signé HMAC, résolution par référence),
`GET /travel/payments/{payment}`.
- Scénarios à vérifier : seuls les trajets publiés sont vendables (404/409 sinon) ; disponibilité dérivée de l'inventaire ;
  réservation online idempotente + expiration 15 min ; initiation idempotente (rejeu → 200) ; callback : signature invalide → 403,
  montant incohérent → 422, référence inconnue → 404, rejeu → `replayed: true` sans effet de bord, confirmation → payment_status
  confirmé + événement outbox ; PII jamais exposée.
- Couverture : `api/tests/Feature/Travel/TravelShopTest.php`, `TravelPaymentTest.php` (184 tests Travel au total).
## BC-24 TRAVEL — Re-conciliation, remboursement & billets PDF (TRAVEL-410..413, 2026-08-30)
Suite de l'épic 4xx : `POST /travel/payments/{payment}/verify`, `POST /travel/payments/{payment}/refund`,
`GET /travel/tickets/{ticket}/pdf` (URL signée), `POST /travel/tickets/{ticket}/revoke`.
- Scénarios à vérifier : verify() ne re-concilie que les paiements pending (idempotent) ; refund() exige un paiement
  confirmé + motif (422 sinon), réservé manage ; PDF généré localement (magic %PDF) ; URL signée 30 min ; révocation → void
  + PDF supprimé + 410 au téléchargement ; cross-tenant → 404.
- Couverture : `api/tests/Feature/Travel/TravelPaymentReconcileTest.php`, `TravelTicketPdfTest.php` (192 tests Travel au total).
## BC-24 TRAVEL — Outbox & expiration des réservations (TRAVEL-414/418, 2026-08-30)
`travel:outbox-dispatch` (consommation outbox événementielle, retry/backoff, dead-letter) et `travel:expire-bookings`
(expiration des pending + libération des sièges + événement `travel.booking.expired.v1`).
- Scénarios à vérifier : réservation pending expirée → cancelled + sièges libérés + événement outbox ; non-expirée
  intacte ; rejeu idempotent (0 re-traitement) ; claim atomique (2 workers → 1 seul traite) ; outbox : aucun
  consommateur → dead-letter, erreur transitoire → retry avec backoff, attempts ≥ max → failed.
- Couverture : `api/tests/Feature/Travel/TravelBookingExpiryTest.php` (195 tests Travel au total).
## BC-24 TRAVEL — Formulaire de contact (TRAVEL-416, 2026-08-30)
`POST /travel/contact` → événement `travel.contact.submitted.v1` (lead CRM par événement, jamais d'import direct).
- Scénarios à vérifier : 202 + événement publié ; consentement absent/faux → 422 ; message > 2000 → 422 ; email invalide → 422.
- Couverture : `api/tests/Feature/Travel/TravelContactTest.php` (198 tests Travel au total).
## BC-24 TRAVEL — Rapports & exports (TRAVEL-501..507, 2026-08-30)
`GET /travel/reports/{sales,occupancy,revenue,cancellations,dashboard,export}` (permission `travel.reports`).
- Scénarios à vérifier : agrégats exacts (count, passagers, montants minor units) ; isolation tenant ; taux d'occupation
  = vendus/total borné [0,1] trié décroissant ; recettes = confirmés − remboursés ; annulations groupées par motif/source ;
  employé simple → 403 ; export idempotent (même requête = même hash sha256 = même fichier, URL signée 30 min) ; type
  inconnu → 422 ; read models recalculés → état identique après reprise.
- Couverture : `api/tests/Feature/Travel/TravelReportApiTest.php` (208 tests Travel au total).
## BC-24 TRAVEL — Webhooks transporteurs (TRAVEL-806, 2026-08-30)
`GET/POST/DELETE /travel/webhook-subscriptions` (travel.manage) + livraison HMAC depuis l'outbox.
- Scénarios à vérifier : création → secret jamais exposé (préfixe hash 8 car.) ; upsert par transporteur (pas de doublon) ;
  employé simple → 403 ; événement outbox → livraison signée (en-têtes HMAC + timestamp) ; rejeu → pas de doublon ;
  échec HTTP → retry/backoff puis dead-letter après 5 tentatives.
- Couverture : `api/tests/Feature/Travel/TravelWebhookTest.php` (215 tests Travel au total).
Note 2026-08-28 (issues #5725/#5727/#5728/#5729) : nouveau module CRM client tenant (`App\Modules\CRM`) — surface API ajoutee :
- Canaux de communication : `GET/POST /crm/channels`, `PATCH /crm/channels/{channel}`, `POST /crm/channels/{channel}/send`, `GET /crm/channels/{channel}/messages|conversations|observability` (api.manager:principal,rh) ; webhooks publics `GET/POST /crm/webhooks/whatsapp` (signature HMAC fail-closed, anti-rejeu).
- Automatisations : `GET/POST /crm/automations`, `GET/PUT/DELETE /crm/automations/{automation}`, `POST .../activate|pause|simulate`, `GET .../runs`, `POST /crm/automations/emergency-stop`, `POST /crm/automations/events/{event}`.
- Exports/read models : `GET/POST /crm/exports`, `GET /crm/exports/{export}`, `GET /crm/exports/{export}/download`, `GET /crm/read-models`.
Scenarios CI requis : RBAC (employee 403), isolation cross-tenant (404), consentement/quota/dead-letter canaux, webhook signature + rejeu, automatisations idempotence/simulation/emergency-stop, exports expiration/allowlist.
## Billing ops — recouvrement & supervision (DEP-BC21, #6251/#6249/#6248)

- Scheduler billing dédupliqué (PR #6263) : les commandes `billing:check-trials`, `billing:check-overdue`, `billing:generate-invoices` ne sont plus déclarées dans `api/routes/console.php` (source canonique : `bootstrap/app.php` → `withSchedule`) ; `billing:enforce-delinquency` planifié quotidien (06:30). Scénarios : `php artisan schedule:list` ne liste chaque commande billing QU'UNE fois ; rejouer la commande deux fois → aucun effet double (idempotence).
- `billing:report` : agrège des compteurs non nominatifs (souscriptions/factures/paiements par statut) ; base vide → exit 0 sans erreur. Couverture : `BillingReportCommandTest`.
- `billing:reconcile-payments` : dry-run par défaut (aucune mutation) ; `--apply` corrige uniquement les écarts sûrs (montant + company concordants, via `Invoice::transitionTo(Paid)`) ; doublons `provider_reference` et factures `paid` orphelines signalés (jamais corrigés) ; code retour 0 = aucun écart / 2 = écarts ; rejoué → idempotent. Couverture : `BillingReconcilePaymentsTest`.
- Grace period par facture (`billing:enforce-delinquency`) : `active` avec facture due impayée → `past_due` ; `past_due` dont `due_date` + grâce dépassée → `expired` (repli `current_period_end` si aucune facture). Couverture : `InvoiceStateMachineTest`.

Note 2026-08-28 (FUEL-001..008) : module FuelStation — solution verticale (manifest + stations/sites + équipements + relevés + shifts + présence + caisse + ventes).
- Manifest de solution : `App\Core\Solutions` (contrat `SolutionManifest`, catalogue allowlist fail-closed, activateur audité, commande `leopardo:solution:activate`) + `FuelStationManifest` (FUEL-001). Activation idempotente par feature flag, dépendances manquantes → 422 `SOLUTION_MISSING_DEPENDENCY`, code inconnu → 404 `SOLUTION_NOT_FOUND`. Tests : `SolutionManifestTest`.
- Stations et sites tenant-first (FUEL-002) : tables `fuel_stations` (code unique par tenant, timezone, statut CHECK active|inactive|archived) et `fuel_sites` (FK composite `(station_id, company_id)` → `fuel_stations`, statut CHECK active|inactive) — company_id non nullable partout, références cross-tenant physiquement impossibles. Tests : `FuelStationMigrationTest`, `FuelSitesInvariantTest`.
- Équipements (FUEL-003) : `fuel_pumps`, `fuel_tanks` (capacity_minor CHECK > 0, unit_code CHECK l|gal), `fuel_meter_registers` (meter_type/status/unit CHECKs, `UNIQUE (company_id, pump_id, meter_code)`) — FK composites anti cross-tenant. Tests : `FuelEquipmentTest`.
- Relevés de compteur (FUEL-004) : `POST/GET /fuel-station/stations/{station}/pumps/{pump}/meters/{meter}/readings` — cumul en unités mineures, heure UTC + locale, delta/rollover/anomalie, idempotence par `UNIQUE (company_id, idempotency_key)` (zéro doublon au rejeu), correction versionnée `POST /fuel-station/meter-readings/{reading}/corrections` et revue `POST /fuel-station/meter-intervals/{interval}/review` (RBAC `api.manager`). Tests : `FuelMeterReadingTest`.
- Shifts et affectations (FUEL-005) : `GET/POST /fuel-station/shifts`, affectations par date, chevauchements contrôlés (`FuelShiftService::assertNoOverlap`), self-service pompiste `GET /fuel-station/me/shifts`. Tests : `FuelShiftApiTest`.
- Présence opérateur (FUEL-006) : `GET /fuel-station/me/presence`, `GET /fuel-station/shifts/{shift}/presence` — résolue via la logique Attendance (pas de duplication). Tests : `FuelPresenceApiTest`.
- Sessions de caisse (FUEL-007) : ouverture `POST /fuel-station/cash-sessions`, mouvements, clôture idempotente `POST /fuel-station/cash-sessions/{session}/close` (écarts + approbation manager, événement `FuelCashSessionClosed`). Tests : `FuelCashSessionApiTest`.
- Ventes (FUEL-008) : `POST/GET /fuel-station/sales` — transactions par pompe liées shift/session. Tests : `FuelSaleApiTest`.
- Couverture globale : solution inactive → 403 `FUEL_SOLUTION_INACTIVE` (fail-closed) ; OpenAPI 3 chemins `/fuel-station/*` + SDK régénérés (885 ops) ; i18n ×4 (`FUEL_*`).

## BC-24 TRAVEL — Verticale TravelAgency (TRAVEL-101..305, 2026-08-30)

Surface API ajoutée par la verticale TravelAgency (module `api/app/Modules/TravelAgency`,
préfixe `/api/v1/travel/*`, groupe `module.travelagency` — feature flag `travelagency`).

- Fondations : `GET /api/v1/travel/ping` (smoke, feature flag actif).
- Référentiel (lecture tenant) : `GET /travel/countries`, `GET /travel/cities`.
- CRUD back-office (policies `travel.manage` — principal/rh/manager ; lecture tout employé du tenant) :
  `GET|POST /travel/stations`, `GET|PUT|DELETE /travel/stations/{travelStation}`,
  idem `/travel/offices`, `/travel/carriers`, `/travel/classes`.
- Scénarios à vérifier : (1) sans auth → 401 ; (2) feature flag inactif → 403 ; (3) création
  type hors enum (`spaceship`) → 422 ; (4) ressource cross-tenant → 404 (jamais 403 sur la
  ressource) ; (5) suppression → 204 ; (6) liste paginée `per_page` borné (1..1000).
- Couverture : `api/tests/Feature/Travel/Travel*CrudTest.php`, `TravelGeoReadEndpointsTest.php`,
  `TravelFeatureFlagTest.php`, `TravelIsolationTest.php` (harness verticale TRAVEL-108).

## BC-24 TRAVEL — API réseau & trajets (TRAVEL-306..311, 2026-08-30)

Deuxième tranche de l'épic 3xx : `GET|POST /travel/vehicles`, `GET|PUT|DELETE /travel/vehicles/{travelVehicle}` ;
`GET|POST /travel/routes`, `GET|PUT|DELETE /travel/routes/{travelRoute}` ; sous-ressource étapes
`GET|POST /travel/routes/{travelRoute}/stops` + `PUT|DELETE /travel/routes/{travelRoute}/stops/{travelRouteStop}`
(rank auto-attribué, réordonnancement) ; `GET|POST /travel/trips` (génération transactionnelle des sièges),
`GET|PUT|DELETE /travel/trips/{travelTrip}` ; `GET|POST /travel/trips/{travelTrip}/prices` +
`GET|PUT|DELETE /travel/trips/{travelTrip}/prices/{travelTripPrice}` (409 sur doublon (trip, classe)) ;
`POST /travel/trips/{travelTrip}/publish|cancel` (transitions validées, motif obligatoire à l'annulation,
événements outbox `travel.trip.published.v1`/`travel.trip.cancelled.v1`) ; `GET /travel/trips/search`
(filtres origin/destination/date/plage/moyen/statut/prix).
- Scénarios à vérifier : 401 sans auth ; 403 feature flag inactif ; référence cross-tenant (ville, route,
  carrier, classe) → 422 ; ressource cross-tenant → 404 ; trajet publié verrouillé → 422 ; doublon
  (trip, classe) → 409 ; doublon code classe → 422 ; sièges générés en nombre exact ; outbox dédup par
  (tenant, idempotency_key) ; recherche paginée sans N+1.
- Couverture : `api/tests/Feature/Travel/TravelVehicleApiTest.php`, `TravelRouteApiTest.php`,
  `TravelTripApiTest.php`, `TravelTripPriceApiTest.php`, `TravelTripWorkflowTest.php`, `TravelTripSearchTest.php`
  (+ 135 tests Travel au total, dont correctifs d'invariants 2xx protégés par savepoint).

## BC-24 TRAVEL — API réservations & billetterie (TRAVEL-312..318, 2026-08-30)

Troisième tranche de l'épic 3xx : `GET|POST /travel/bookings` (+ détails), `POST /travel/bookings/{booking}/confirm|cancel|refund|issue-ticket`,
`POST /travel/tickets/{ticket}/check-in`, `GET /travel/trips/{trip}/manifest`.
- Scénarios à vérifier : création avec verrouillage transactionnel des sièges (2 réservations concurrentes → 1 seule obtient le siège) ;
  idempotence (`idempotency_key` rejouée → même réservation, pas de doublon) ; total calculé côté serveur depuis les tarifs ;
  PII jamais exposée (`has_document` booléen, jamais le n° de pièce) ; trajet non publié → 409 ; siège explicite indisponible → 409 ;
  transition invalide → 422 ; motif obligatoire (cancel/refund) ; billets : 1 par passager, ré-émission idempotente, check-in → checked_in ;
  manifeste trié par siège sans n° de pièce ; cross-tenant → 404.
- Couverture : `api/tests/Feature/Travel/TravelBookingApiTest.php`, `TravelBookingWorkflowTest.php` (148 tests Travel au total).

## BC-24 TRAVEL — API locations, hôtels & RBAC (TRAVEL-319..322, 2026-08-30)

Dernière tranche de l'épic 3xx : `GET|POST /travel/rental-vehicles` (+ images), `GET|POST /travel/rental-bookings` + cancel,
`GET|POST /travel/hotels` + chambres, matrice RBAC globale.
- Scénarios à vérifier : non-chevauchement des réservations de location (409) ; montant calculé serveur (prix/jour × durée) ;
  idempotence ; classification hôtel 1-5 (422 hors bornes) ; recherche par ville ; image sous-ressource (404/403) ;
  matrice RBAC : employé simple → 403 sur toutes les écritures, lecture ouverte, cross-tenant → 404, flag inactif → 403,
  non authentifié → 401.
- Couverture : `api/tests/Feature/Travel/TravelRentalApiTest.php`, `TravelHotelApiTest.php`, `TravelRbacMatrixTest.php`
  (168 tests Travel au total) + `docs/security/TRAVEL_RBAC_MATRIX.md`.
## Scenarios BC-25 RESTAURANT (verticale RestaurantManager)
Note 2026-08-30 (lots RESTO-1xx..7xx) : la verticale `RestaurantManager` (préfixe `/restaurant/*`, feature flag `restaurantmanager`, middleware `module.restaurantmanager`) couvre POS & caisse, commandes, réservations, stock & achats, livraison, fidélité, promotions et rapports. Scénarios couverts par les tests Feature `api/tests/Feature/Restaurant/*` :
- Activation/kill switch : `GET /restaurant/ping` 200 avec flag, 403 sans flag, 401 sans auth.
- Isolation multitenant : toute ressource d'un autre tenant → 404 (jamais 403) ; `exists` tenant-scopées sur les requests (422 si référence étrangère).
- RBAC `restaurant.*` : écriture référentiel/achats `principal`/`rh` ; opérationnel `manager` ; lecture `server`/`kitchen`/`rider` ; rapports via gate `restaurant.reports` (rôles opérationnels).
- Référentiel (branches/zones/tables/catégories/produits/ingrédients/unités/menus/TVA/fournisseurs/horaires) : CRUD complet + unicité tenant-scopée.
- Stock : niveaux + mouvements (raisons enum, référence polymorphe), invariant « jamais de stock négatif » (422), coût moyen pondéré exact à la réception, bons de commande draft→sent→received, inventaires avec approbation bloquée sur écart non justifié, alertes de seuil dédupliquées par (branche, ingrédient, jour).
- Réservations : conflit de créneau → 409 (fenêtre ±2h), transitions confirm/check-in/no-show/cancel, disponibilité par table/couverts, politique d'annulation (pénalités serveur).
- Livraison : cycle assign → out_for_delivery → delivered | cancel (livreur inactif refusé, annulation → commande retourne à `ready`).
- Fidélité : opt-in RGPD requis, crédit unique par commande payée, solde jamais négatif.
- Promotions : bornes (période, minimum, plafond d'utilisation), cumul contrôlé.
- Rapports/KPIs : agrégats cohérents avec les données ; export CSV idempotent + URL signée (TTL 10 min, signature invalide → 403).
  (+ 135 tests Travel au total, dont correctifs d'invariants 2xx protégés par savepoint).
## BC-24 TRAVEL — API réservations & billetterie (TRAVEL-312..318, 2026-08-30)
Troisième tranche de l'épic 3xx : `GET|POST /travel/bookings` (+ détails), `POST /travel/bookings/{booking}/confirm|cancel|refund|issue-ticket`,
`POST /travel/tickets/{ticket}/check-in`, `GET /travel/trips/{trip}/manifest`.
- Scénarios à vérifier : création avec verrouillage transactionnel des sièges (2 réservations concurrentes → 1 seule obtient le siège) ;
  idempotence (`idempotency_key` rejouée → même réservation, pas de doublon) ; total calculé côté serveur depuis les tarifs ;
  PII jamais exposée (`has_document` booléen, jamais le n° de pièce) ; trajet non publié → 409 ; siège explicite indisponible → 409 ;
  transition invalide → 422 ; motif obligatoire (cancel/refund) ; billets : 1 par passager, ré-émission idempotente, check-in → checked_in ;
  manifeste trié par siège sans n° de pièce ; cross-tenant → 404.
- Couverture : `api/tests/Feature/Travel/TravelBookingApiTest.php`, `TravelBookingWorkflowTest.php` (148 tests Travel au total).
## BC-24 TRAVEL — API locations, hôtels & RBAC (TRAVEL-319..322, 2026-08-30)
Dernière tranche de l'épic 3xx : `GET|POST /travel/rental-vehicles` (+ images), `GET|POST /travel/rental-bookings` + cancel,
`GET|POST /travel/hotels` + chambres, matrice RBAC globale.
- Scénarios à vérifier : non-chevauchement des réservations de location (409) ; montant calculé serveur (prix/jour × durée) ;
  idempotence ; classification hôtel 1-5 (422 hors bornes) ; recherche par ville ; image sous-ressource (404/403) ;
  matrice RBAC : employé simple → 403 sur toutes les écritures, lecture ouverte, cross-tenant → 404, flag inactif → 403,
  non authentifié → 401.
- Couverture : `api/tests/Feature/Travel/TravelRentalApiTest.php`, `TravelHotelApiTest.php`, `TravelRbacMatrixTest.php`
  (168 tests Travel au total) + `docs/security/TRAVEL_RBAC_MATRIX.md`.
Note 2026-08-31 (BC-22 ANALYTICS, PR #6280) : snapshots horodatés des read models de reporting + golden journey Analytics.
- `GET /api/v1/accounting/dashboard` expose désormais un bloc `data.snapshot` (`source: live|snapshot`, `version`, `refreshed_at`) — scénarios : lecture live par défaut (aucun snapshot actif → `source: live`) ; après activation du recompute (budget p95 dépassé, jamais préventif) → `source: snapshot` avec `version` incrémentée uniquement si le contenu change (2 recomputes identiques → même version) ; rejeu de la commande `accounting:reporting-snapshot` → aucune écriture dupliquée (clé unique `(company_id, report, period_from, period_to)`).
- Seed pilote synthétique `analytics-pilot-001` (DZD, 100 % synthétique, refusé en production MAT-012) : agrégats cohérents + déterminisme (2 lectures → mêmes totaux), export CSV impayés téléchargeable et sanitisé (`CsvCellSanitizer`), tenant vide → agrégats zéro, RBAC 403 pour un employé simple. Tests : `AccountingReportingSnapshotTest`, `AccountingAnalyticsGoldenJourneyTest`.

Note 2026-09-02 (Cabinet, #6674) : partages orphelins/legacy — robustesse de /cabinet/shares.
- Scénario legacy : un `cabinet_shares` au `shareable_type` legacy (classe supprimée, refactor DDD v4.21.0) faisait 500 sur `GET /api/v1/cabinet/shares` (échec de l'eager-load morph `with('shareable')`) — l'index et l'accès public par token (`GET /cabinet/shared/{token}`) ne traitent désormais que les types supportés (`CabinetFolder`, `CabinetDocument`) → le share legacy est ignoré, réponse 200.
- Scénario orphelin : share valide dont le shareable a été supprimé → 200 avec `shareable_name: null` (plus de 500).
- Scénario suppression : `DELETE /cabinet/documents/{id}` et `DELETE /cabinet/folders/{id}` révoquent les partages du document/dossier (récursif documents + sous-dossiers) avant suppression → plus d'orphelins créés.
- Tests : `CabinetShareOrphanRegressionTest` (4 scénarios ci-dessus).
||||||| /tmp/doc_base.md

Note 2026-08-30 (BC-26 DELIVERY, #6281..#6304) : module DeliveryAgency — livraison générique multi-tenant.
- Socle : manifest `DeliveryManifest` (DELIVERY-101, #6282), schéma tenant 5 tables `delivery_*` avec `company_id` non nullable + FK composites (DELIVERY-102, #6283), domaine (machine à états livraison, VOs, enums) (DELIVERY-103, #6284), modèles + repository tenant-scoped (DELIVERY-104, #6304).
- API : CRUD colis dispatcher versionné (DELIVERY-201, #6285), tournées création/affectation livreur+véhicule/ordre des stops/clôture (DELIVERY-202, #6286), mobile livreur tournée du jour/statuts/POD (DELIVERY-203, #6287), tracking idempotent + lien destinataire borné (DELIVERY-204, #6288), COD & commissions posting BC-08 idempotent (DELIVERY-205, #6289), notifications destinataire outbox + opt-out RGPD (DELIVERY-206, #6290), rapports KPIs déterministes + export CSV (DELIVERY-207, #6291), contrats sources restaurant/retail/ecommerce/crm (DELIVERY-208, #6299).
- Dimensions : glossaire (D01, #6292), isolation cross-tenant (D03, #6293), asynchronisme jobs tenant-scoped DLQ/replay (D07, #6294/#6295), budgets p95 (D10, #6296), golden journey E2E + seed pilote (D12, #6297).
- Scénarios à vérifier : CRUD colis RBAC dispatcher (403 employé), tournée chevauchement rejeté (409), POD photo/signature, tracking idempotent (rejeu zéro doublon), COD posting comptable idempotent, notification opt-out respecté, rapport recalculé déterministe, contrat source idempotent par `external_ref`, isolation cross-tenant (404 sur IDs connus d'un autre tenant), jobs replay sans perte ni doublon.
- Couverture : `tests/Feature/Delivery/*` (129 tests, 522 assertions) + `DeliveryReferenceTest`, `DeliveryOutboxTest`, `DeliveryIsolationTest`, `DeliveryGoldenJourneyTest`.

- Manifest de solution : `App\Core\Solutions` (contrat `SolutionManifest`, catalogue allowlist fail-closed, activateur audité, commande `leopardo:solution:activate`) + `FuelStationManifest` (FUEL-001). Activation idempotente par feature flag, dépendances manquantes → 422 `SOLUTION_MISSING_DEPENDENCY`, code inconnu → 404 `SOLUTION_NOT_FOUND`. Tests : `SolutionManifestTest`.
- Stations et sites tenant-first (FUEL-002) : tables `fuel_stations` (code unique par tenant, timezone, statut CHECK active|inactive|archived) et `fuel_sites` (FK composite `(station_id, company_id)` → `fuel_stations`, statut CHECK active|inactive) — company_id non nullable partout, références cross-tenant physiquement impossibles. Tests : `FuelStationMigrationTest`, `FuelSitesInvariantTest`.
- Équipements (FUEL-003) : `fuel_pumps`, `fuel_tanks` (capacity_minor CHECK > 0, unit_code CHECK l|gal), `fuel_meter_registers` (meter_type/status/unit CHECKs, `UNIQUE (company_id, pump_id, meter_code)`) — FK composites anti cross-tenant. Tests : `FuelEquipmentTest`.
- Relevés de compteur (FUEL-004) : `POST/GET /fuel-station/stations/{station}/pumps/{pump}/meters/{meter}/readings` — cumul en unités mineures, heure UTC + locale, delta/rollover/anomalie, idempotence par `UNIQUE (company_id, idempotency_key)` (zéro doublon au rejeu), correction versionnée `POST /fuel-station/meter-readings/{reading}/corrections` et revue `POST /fuel-station/meter-intervals/{interval}/review` (RBAC `api.manager`). Tests : `FuelMeterReadingTest`.
- Shifts et affectations (FUEL-005) : `GET/POST /fuel-station/shifts`, affectations par date, chevauchements contrôlés (`FuelShiftService::assertNoOverlap`), self-service pompiste `GET /fuel-station/me/shifts`. Tests : `FuelShiftApiTest`.
- Présence opérateur (FUEL-006) : `GET /fuel-station/me/presence`, `GET /fuel-station/shifts/{shift}/presence` — résolue via la logique Attendance (pas de duplication). Tests : `FuelPresenceApiTest`.
- Sessions de caisse (FUEL-007) : ouverture `POST /fuel-station/cash-sessions`, mouvements, clôture idempotente `POST /fuel-station/cash-sessions/{session}/close` (écarts + approbation manager, événement `FuelCashSessionClosed`). Tests : `FuelCashSessionApiTest`.
- Ventes (FUEL-008) : `POST/GET /fuel-station/sales` — transactions par pompe liées shift/session. Tests : `FuelSaleApiTest`.
- Couverture globale : solution inactive → 403 `FUEL_SOLUTION_INACTIVE` (fail-closed) ; OpenAPI 3 chemins `/fuel-station/*` + SDK régénérés (885 ops) ; i18n ×4 (`FUEL_*`).
Note 2026-08-30 (BC-26 DELIVERY, #6281..#6304) : module DeliveryAgency — livraison générique multi-tenant.
- Socle : manifest `DeliveryManifest` (DELIVERY-101, #6282), schéma tenant 5 tables `delivery_*` avec `company_id` non nullable + FK composites (DELIVERY-102, #6283), domaine (machine à états livraison, VOs, enums) (DELIVERY-103, #6284), modèles + repository tenant-scoped (DELIVERY-104, #6304).
- API : CRUD colis dispatcher versionné (DELIVERY-201, #6285), tournées création/affectation livreur+véhicule/ordre des stops/clôture (DELIVERY-202, #6286), mobile livreur tournée du jour/statuts/POD (DELIVERY-203, #6287), tracking idempotent + lien destinataire borné (DELIVERY-204, #6288), COD & commissions posting BC-08 idempotent (DELIVERY-205, #6289), notifications destinataire outbox + opt-out RGPD (DELIVERY-206, #6290), rapports KPIs déterministes + export CSV (DELIVERY-207, #6291), contrats sources restaurant/retail/ecommerce/crm (DELIVERY-208, #6299).
- Dimensions : glossaire (D01, #6292), isolation cross-tenant (D03, #6293), asynchronisme jobs tenant-scoped DLQ/replay (D07, #6294/#6295), budgets p95 (D10, #6296), golden journey E2E + seed pilote (D12, #6297).
- Scénarios à vérifier : CRUD colis RBAC dispatcher (403 employé), tournée chevauchement rejeté (409), POD photo/signature, tracking idempotent (rejeu zéro doublon), COD posting comptable idempotent, notification opt-out respecté, rapport recalculé déterministe, contrat source idempotent par `external_ref`, isolation cross-tenant (404 sur IDs connus d'un autre tenant), jobs replay sans perte ni doublon.
- Couverture : `tests/Feature/Delivery/*` (129 tests, 522 assertions) + `DeliveryReferenceTest`, `DeliveryOutboxTest`, `DeliveryIsolationTest`, `DeliveryGoldenJourneyTest`.
## Billing ops — recouvrement & supervision (DEP-BC21, #6251/#6249/#6248)

- Scheduler billing dédupliqué (PR #6263) : les commandes `billing:check-trials`, `billing:check-overdue`, `billing:generate-invoices` ne sont plus déclarées dans `api/routes/console.php` (source canonique : `bootstrap/app.php` → `withSchedule`) ; `billing:enforce-delinquency` planifié quotidien (06:30). Scénarios : `php artisan schedule:list` ne liste chaque commande billing QU'UNE fois ; rejouer la commande deux fois → aucun effet double (idempotence).
- `billing:report` : agrège des compteurs non nominatifs (souscriptions/factures/paiements par statut) ; base vide → exit 0 sans erreur. Couverture : `BillingReportCommandTest`.
- `billing:reconcile-payments` : dry-run par défaut (aucune mutation) ; `--apply` corrige uniquement les écarts sûrs (montant + company concordants, via `Invoice::transitionTo(Paid)`) ; doublons `provider_reference` et factures `paid` orphelines signalés (jamais corrigés) ; code retour 0 = aucun écart / 2 = écarts ; rejoué → idempotent. Couverture : `BillingReconcilePaymentsTest`.
- Grace period par facture (`billing:enforce-delinquency`) : `active` avec facture due impayée → `past_due` ; `past_due` dont `due_date` + grâce dépassée → `expired` (repli `current_period_end` si aucune facture). Couverture : `InvoiceStateMachineTest`.

Note 2026-08-28 (FUEL-001..008) : module FuelStation — solution verticale (manifest + stations/sites + équipements + relevés + shifts + présence + caisse + ventes).

## Addendum 2026-09-04 — consolidation 126 branches (PR #6816/#6817)

Consolidation du 2026-09-04 : intégration des verticales Travel/Edu/Fuel/Restaurant/CRM/Delivery + lots audit. Rounds de verdissement CI (#6817) : purge des résidus de merge (parse errors), restauration de routes orphelines (13 contrôleurs, EduManager/RestaurantManager/Attendance/Fuel/Travel), imports de namespace API corrigés, artefacts i18n/OpenAPI régénérés, restaurations de constantes de modèles perdues par les merges union (Fuel/Edu/Travel). Périmètre de tests couvert inchangé — voir registre des scénarios par domaine.

Note 2026-09-05 (audit architecture, PR #6832) : **aucun changement de surface API** — refactor structurel Cameras + suppression de contrats morts Fleet :
- `Modules/Cameras/Domain/{Camera,CameraAccessLog,CameraAccessToken,CameraPermission}` déplacés vers `Domain/Models/` (namespace `App\Modules\Cameras\Domain\Models`) ; endpoints, contrats JSON, routes et policies **inchangés** (refactor interne, PSR-4). Fichiers touchés à titre de consommateurs : controllers, `Infrastructure/Services/CameraService`, `app/Policies/Cameras/CameraPolicy.php` (registre policy), `AuthServiceProvider` (imports).
- 10 erreurs PHPStan strict corrigées en code (aucun changement de comportement) ; trait `HasFactory` retirée des 3 modèles (aucune factory ni usage `::factory()` dans le repo) ; garde explicite `camera_id NOT NULL` dans `CameraService::log()` (chemin auparavant en erreur SQL) ; `fresh() ?? $instance` sur retours.
- `Modules/Fleet/Domain/Contracts/{Trip,Vehicle}RepositoryInterface` supprimées (0 référence, 0 implémentation) — aucun endpoint concerné.
- Couverture de la surface Cameras inchangée et existante : `api/tests/Feature/Cameras/{CamerasCrudTest,CameraAccessTokensTest,CameraStreamTokenVerifyTest,CameraRtspSecurityTest}.php` (endpoints caméras, tokens d'accès, vérification stream, sécurité RTSP).

Note 2026-09-06 (fix boot, #6914) : **aucune modification de surface API** — suppression d'un `->name()` dupliqué sur une route RestaurantManager :
- `api/routes/modules/restaurantmanager.php` : la route legacy `GET /reports/exports/{export}/download` (`RestaurantReportController@download`) ne porte plus le nom `restaurant.reports.export.download` (réservé à la route canonique signée `GET /restaurant/reports/export/{export}`, `RestaurantReportExportController`) — le doublon cassait `php artisan route:cache` au boot (conteneur exit 1, deploys `update_failed`). URL et comportement inchangés.
- Couverture : scénario de boot — `php artisan route:cache` doit passer sur `main` (garde à ajouter en CI, cf. #6914) ; endpoints exports RestaurantManager inchangés (tests existants `RestaurantReport*Test`).

Note 2026-09-06 (fix auth #6956) : login super-admin — hash stocké invalide ⇒ 401, jamais de 500.
- `POST /api/v1/platform/auth/login` (et surface web `/platform/login`) : un compte dont `password_hash` est NULL/non-string (dérive de schéma ou seed partiel, constaté DEV 2026-09-06) doit répondre `401 INVALID_CREDENTIALS` — même traitement que compte inconnu ou mauvais mot de passe — et **jamais** `500 INTERNAL_ERROR` (un `Hash::check()` sur NULL levait un TypeError).
- Scénarios : email inconnu → 401 ; email connu + mauvais mot de passe → 401 ; email connu + bon mot de passe + hash bcrypt valide → 200 + token ; email connu + hash stocké NULL/vide (dérive) → 401 (pas de 500).
- Couverture : `api/tests/Feature/PlatformAuthTest.php` (login 2FA off/on, verrouillage 5 échecs, session plateforme). Le cas hash NULL n'est pas reproductible en schéma propre (`password_hash` NOT NULL en migration) — couvert par la garde défensive + contrôle ops de la ligne `super_admins` (cf. issue #6956).

Note 2026-09-07 (Part of #6974) : login super-admin — toute exception inattendue est loggée (structured `platform.login.unexpected_error[.web]`) et répond en erreur générique 500 / message web générique ; aucun détail serveur exposé au client. Scénarios : email inconnu → 401 ; mauvais mot de passe → 401 ; hash NULL/invalide (dérive DEV) → 401 (jamais 500, garde #6956) ; exception imprévue → 500 générique + log structuré exploitable (diagnostic DEV en cours, #6974).

## Addendum 2026-09-14 — contenus d'e-mails éditables depuis l'admin (#7347)

Nouvelle surface plateforme (guard `super_admin_api`, préfixe `/v1/admin`) : surcharge du
contenu des e-mails par `(template_key, locale)`. Table `public.email_templates`
(migration `2026_09_14_000001_7347`).

- `GET /api/v1/admin/email-templates` → liste des modèles éditables (clé, variables
  autorisées) avec, **par langue** (fr/en/ar/tr), la valeur **effective** (surcharge si
  elle existe, sinon valeur par défaut du catalogue) et les drapeaux `overridden`.
- `PUT /api/v1/admin/email-templates` → surcharge **partielle** de `(template_key, locale)`
  sur `subject` / `heading` / `body` / `cta_label` ; le corps est du **texte** (échappé au
  rendu, retours à la ligne conservés) et seules les variables déclarées par le registre
  sont substituées. Clé inconnue ou locale non supportée → **422**.
- `DELETE /api/v1/admin/email-templates` → **retour au défaut** (suppression de la surcharge).
- `POST /api/v1/admin/email-templates/preview` → rendu réel dans le layout
  (`emails/layouts/base.blade.php`), `dir` déduit de la locale.

Scénarios verrouillés par `api/tests/Feature/Mail/EmailTemplateEditingTest.php` :
**sans surcharge, la valeur rendue est identique à celle du catalogue** (propriété
centrale : un template non modifié ne change pas de rendu) ; la surcharge prime champ par
champ et journalise `updated_by` ; un champ vidé revient au défaut ; le corps est échappé
et une variable non déclarée n'est **pas** substituée ; les 4 langues sont indépendantes ;
la réinitialisation supprime la surcharge ; les endpoints exigent une session super-admin
(**401** sinon).

Garde de rendu : `api/tests/Feature/Mail/EmailTemplateIntegrityTest.php` compile **tous**
les templates d'e-mail et vérifie que le PHP produit est valide (la CI ne compile aucune
vue Blade), plus le RTL, le pré-en-tête, l'adresse de contact ≠ adresse d'envoi et
l'absence de terme interne (ex. « node Edge », `localhost`, `/admin/edge-nodes`).

## Addendum 2026-09-14 — le flux Google exige une session sur ses routes (#7372)

- `GET /api/v1/auth/google` et `GET /api/v1/auth/google/callback` déclarent désormais
  `EncryptCookies` + `AddQueuedCookiesToResponse` + `StartSession` (groupe de routes
  **dédié** : la session n'est **pas** étendue au reste du groupe `api`, sinon la protection
  CSRF Sanctum s'appliquerait aux routes de la SPA admin et des clients mobiles).
- Raison : le state anti-CSRF (#2619) et l'intention de parcours (`intent=signup`, `plan`)
  sont stockés en **session** à l'initiation puis relus au callback. Sans middleware de
  session, l'initiation répondait `503 GOOGLE_OAUTH_UNAVAILABLE`
  (`auth.google.redirect_failed {"message":"Session store not set on request."}`) — **même
  avec des clés Google valides**, en dev comme en prod. Le groupe `api` ne comporte ni
  `StartSession` ni `EncryptCookies`, et `statefulApi()` (Sanctum) n'a jamais été activé.
- Scénarios à rejouer en ligne : initiation → **302** vers `accounts.google.com` portant le
  `redirect_uri` de la **vitrine** ; retour sur la vitrine → cookie de session relayé par
  `front/web/src/app/api/v1/auth/google/callback/route.ts` → état validé ; `intent=signup`
  avec e-mail inconnu → identité Google **vérifiée** renvoyée pour pré-remplir le tunnel
  (aucun tenant créé depuis le callback — #3724) ; `intent=login` avec e-mail inconnu →
  `401 UNKNOWN_ACCOUNT` ; state absent ou invalide → `400 INVALID_OAUTH_STATE`.

## Addendum 2026-09-14 — réglages et suivi de l'assistant IA (#7384, #7385)

Les réglages de l'assistant vivaient **uniquement dans l'environnement** : aucun endpoint
ne permettait de les lire ni de les modifier, et chaque changement de modèle ou de clé
imposait un redéploiement. Six opérations super-admin (`auth:super_admin_api` +
`throttle:platform-sensitive`) :

- `GET /api/v1/admin/platform/ai/settings` → catalogue (clé, type, groupe, libellé,
  `secret`) + valeurs publiques + état effectif. **Aucune clé n'est renvoyée, même à un
  super-admin** : seuls `has_value`, `updated_at` et `updated_by` sont exposés.
- `PUT /api/v1/admin/platform/ai/settings` → surcharge partielle. Une valeur **vide sur un
  réglage secret conserve la clé enregistrée** (changer de modèle ne doit pas effacer la
  clé) ; une clé inconnue est refusée en **422 `AI_SETTING_UNKNOWN`** plutôt qu'ignorée en
  silence (une faute de frappe côté client ne doit pas passer pour un enregistrement
  réussi) ; `null` supprime la surcharge.
- `POST /api/v1/admin/platform/ai/settings/reset` → retour à la valeur d'environnement.
- `POST /api/v1/admin/platform/ai/test-connection` → appel minimal au fournisseur
  configuré, pour valider une clé **avant** d'activer l'assistant pour tous les tenants.
  Le message est actionnable : **401** → clé refusée par le fournisseur, **429** → quota
  atteint, timeout → connectivité sortante du serveur ; driver `fake` → réponse explicite
  **sans appel réseau** (jamais un faux « succès »).
- `GET /api/v1/admin/platform/ai/monitoring?from=&to=` → agrégats de la période (requêtes,
  tokens, coût, erreurs, taux d'erreur, p95) + répartition **par entreprise** (nom de
  société résolu — un UUID seul est inexploitable en supervision), **par outil** (appels /
  confirmations en attente / échecs) et **par workflow**, + dernières erreurs **tronquées à
  300 caractères** : on veut la cause, jamais le contenu des échanges.
- `GET /api/v1/admin/platform/ai/health` → assistant actif, driver, modèle, clé fournisseur
  configurée, activité des 24 h.

**Priorité base > environnement**, appliquée au boot (`PlatformAiSettingsApplier`) : tout
le code IA existant (`AIFeatureCheck`, `Orchestrator`, `AiCloudPolicy`, clients
fournisseurs) lit la valeur éditée **sans une seule ligne modifiée**. Une base vide
reproduit exactement le comportement d'avant ; table absente ou cache indisponible → repli
silencieux sur l'environnement, **jamais d'exception au boot** (fail-safe).

Les secrets sont **chiffrés au repos** (`Crypt::encryptString`), modèle calqué sur
l'existant `PlatformMarketingOAuthConfigController`.

Scénarios verrouillés par `api/tests/Feature/Platform/PlatformAiSettingsTest.php` : la clé
n'est **pas** renvoyée par le `GET` et n'apparaît en clair dans **aucune** colonne ; un
`PUT` sans nouvelle valeur **préserve** la clé ; une clé inconnue est refusée en **422** ;
la base prime sur l'environnement ; les agrégats de suivi sont calculés (dont le taux
d'erreur) ; l'accès est refusé sans session super-admin (**401**).

Corrigé dans le même lot : `.env.example` livrait `GROQ_BASE_URL=` **vide**, et
`env($cle, 'défaut')` renvoie la chaîne vide, pas le défaut — le client Groq postait donc
sans hôte (« URI must include a scheme and host »). Les trois `base_url` (Groq, OpenAI,
Anthropic) passent en `env(...) ?: 'défaut'`. Un `orderBy` sur une requête d'agrégation
(`max(created_at)`) faisait échouer Postgres en `SQLSTATE 42803` — soit un **500** sur
l'écran de santé.
## Addendum 2026-09-14 — Espace voyageur : code de contrôle délivré et surface publique (#7394, #7395)

Deux bugs de recette BC-24 TRAVEL rendaient le parcours passager inutilisable. **(1) Le code
de contrôle n'était délivré à personne** : `IssueTicketsAction` le générait puis n'en
persistait que le SHA-256 ; la réponse d'émission ne portait que `ticket_number`, et le PDF
imprimait ce même numéro sous l'étiquette « Code de contrôle » — le passager saisissait donc
un code que l'API refusait (**404**). Le code est désormais une **dérivation canonique** du
billet (HMAC-SHA256 + `APP_KEY`, `XXXX-XXXX-XXXX`), **délivré une seule fois** par
`POST /api/v1/travel/bookings/{booking}/issue-ticket` (clé `validation_code` sur chaque
billet) et imprimé sur l'e-billet ; la saisie tolère minuscules et absence de tirets ; un
rejeu d'émission ne redélivre rien. **(2) Le portail passager appelait la surface STAFF**
(`/travel/shop/bookings/{ref}`, `/travel/tickets/{id}/pdf`, `POST /travel/shop/bookings/{ref}/cancel`)
→ **401** pour un passager, et `code` y était ignoré en silence (faux contrôle d'accès).

Surface PUBLIQUE de l'espace voyageur (aucun compte, aucun jeton boutique du tenant) :

- `GET /api/v1/public/travel/shop/bookings/{reference}?code=` → suivi (statut, trajet,
  `passenger_count`, billets `{id, ticket_number, status}`) ; **422** sans code, **404** si le
  code ne correspond à aucun billet de la réservation.
- `GET /api/v1/public/travel/tickets/{ticket}/pdf?code=` → URL signée du PDF ; **403** si le
  code est faux, **410** si le billet est révoqué.
- `POST /api/v1/public/travel/shop/bookings/{reference}/cancel` (`{code, reason}`) → annulation
  en ligne, sièges libérés, motif conservé (audit) ; **422** `TRAVEL_BOOKING_CODE_INVALID` /
  `TRAVEL_BOOKING_DEPARTURE_PAST` / `VALIDATION_ERROR`, **404** si la référence est inconnue.

Règles d'accès : le tenant est résolu **par la ressource** (référence ou billet) quand aucune
route n'est bornée (recherche, réservation, paiement → jeton `X-Travel-Shop-Token` toujours
exigé, **401** sinon) ; une référence ambiguë ou inconnue est un **404** (fail-closed) ; la
preuve de possession (code du billet) est vérifiée **avant** toute donnée. Le suivi staff
`GET /api/v1/travel/shop/bookings/{reference}` reste réservé aux employés authentifiés et
**refuse désormais le paramètre `code`** (422 `TRAVEL_SHOP_CODE_NOT_SUPPORTED`) au lieu de
l'ignorer. Côté front, `front/web/src/app/(dashboard)/travel/portal/page.tsx` consomme
exclusivement ces endpoints publics.

Couverture : `api/tests/Feature/Travel/TravelTicketValidationCodeDeliveryTest.php` (délivrance
unique, hash seul en base, routes de lecture muettes, suivi public 200/404, PDF réel) et
`api/tests/Feature/Travel/TravelPublicShopPassengerPortalTest.php` (suivi, PDF, annulation sans
jeton boutique ; 401/404/422 ; cross-tenant ; suivi staff qui refuse `code`), plus le golden
journey GJ-TRAVEL-01 requalifié.

## Addendum 2026-09-14 — 27 routes appelaient une méthode de contrôleur inexistante (#7398)

`Route::getRoutes()` listait **27 routes** dont l'action pointait vers une méthode **non définie**
(`500 Call to undefined method`) et rien ne le voyait. L'audit route → méthode (1728 routes) est
désormais à **broken=0**.

BC-24 TRAVEL — `api/routes/modules/travelagency.php` (8 routes)
- Alias périmés réalignés sur les méthodes réellement définies : `indexAdverts→index`,
  `storeAdvert→store`, `showAdvert→show`, `payAdvert→pay`, `renewAdvert→renew`,
  `indexManage→manageIndex`, `validateAd→validateAdvert`.
- `destroyAdvert` **implémentée** (`DELETE /travel/adverts/{travelAdvert}`) : policy `delete`,
  annonce d'un autre tenant ⇒ **404** (comme `show`/`pay`/`renew`), succès ⇒ **204**.
- Les **deux blocs d'annonces** qui déclaraient les mêmes URI avec des méthodes divergentes sont
  fusionnés : une seule déclaration par couple (verbe, URI). `/adverts/manage` est déclaré **avant**
  `/adverts/{travelAdvert}` — sinon « manage » est capturé comme identifiant d'annonce (404 de
  l'écran de modération).

BC-15 FUEL — `api/routes/modules/fuel_station.php` (19 routes)
- `FuelReportController` : `dailyVolumes`/`sales`/`stock`/`variances`/`shifts` délèguent au rapport
  typé `show()` ; `createExport` (pending + job), `exports`, `download` (409/410).
- `FuelStockController` : `deliveries` et `verifyDelivery` implémentées (isolation tenant, acte
  tracé) ; `movements`/`storeAdjustment` = alias canoniques de `index`/`store`.
- `FuelIncidentController` : `transition` (graphe de transitions du modèle, **422** si illégal) et
  `attach` (allowlist MIME/taille **avant** écriture).
- Divers : `FuelImportController@show`, `FuelStationController@sitesIndex`, `FuelProductController@show`.

Garde ajoutée : `api/tests/Feature/RouteControllerMethodContractTest.php` parcourt `Route::getRoutes()`,
résout l'action (`uses`) et **échoue si la classe existe mais la méthode est absente**. Elle
**échoue sur `main`** (27 routes listées) et passe après correctif — c'est la garde qui manquait pour
que 27 routes cassées passent inaperçues.

Scénarios verrouillés par `api/tests/Feature/Travel/TravelAdvertDestroyTest.php` : suppression d'une
annonce de son tenant ⇒ **204** ; annonce d'un autre tenant ⇒ **404** ; `/adverts/manage` n'est pas
capturé par `/adverts/{travelAdvert}`.

Réserve documentée : les suites `TravelAdvert*` citées par l'issue portent des défauts **préexistants**
(closures sans `use ($company)`, contrat d'une autre génération d'API, `$fillable` `label` vs colonne
`name` sur `TravelAdvertType`/`TravelAdvertPosition`, `principal()` typé `string` appelé avec `null`) ;
même constat côté Fuel (`fuel_stock_movements` inexistante, désyncs de schéma). Ensembles en échec
**identiques avant/après** — aucune régression introduite par cet audit.

## Addendum 2026-09-14 — verticale EDU : portail parents, responsables légaux et tarifs scolaires (#7409, #7408)

Recette **tenant propriétaire d'école** (base fraîche v4.24.0). Le module EDU était
inatteignable dès la première action de mise en route ; ce lot raccorde trois surfaces
développées séparément et jamais reliées.

### Scénarios verrouillés par `api/tests/Feature/EduManager/EduGuardianCrudTest.php`

| Scénario | Attendu |
|---|---|
| `POST /edu-manager/guardians` (direction) | **201**, `data.id` > 0, `contact_reference` relu en clair (cast `encrypted`) |
| `POST /edu-manager/students/{student}/guardians` | **201**, `data.can_view_grades` = true |
| Ré-appel du même rattachement | **201** (idempotent, UNIQUE `company_id, student_id, guardian_id`) |
| `POST /edu-manager/guardians/access-links` sur un responsable fraîchement créé | **201** (chaînage qui était impossible) |
| `GET|POST /edu-manager/guardians` par un employé lambda | **403** |
| Rattachement avec un `guardian_id` d'un autre tenant | **422** (jamais inséré) |
| Rattachement sur un élève d'un autre tenant | **404** (isolation fail-closed) |

### Scénarios vérifiés manuellement (API réelle, ANONYME pour le portail)

| Scénario | Attendu |
|---|---|
| `POST /edu-manager/guardians/{guardian}/access-links` | **201**, token affiché une seule fois, `expires_at` |
| `POST /edu-manager/guardian-portal/access-links/{token}/consume` (sans session) | **200**, `data.guardian` + `data.children[]` (présence + bulletins publiés si `can_view_grades`) |
| Réutilisation du même lien | **410** (expiré ou déjà utilisé — indistinguables côté client) |
| Jeton inconnu | **404** |
| `GET|POST /edu-manager/fee-types` (direction) | **200** / **201** ; code dupliqué dans le tenant → **422** |
| `GET|POST /edu-manager/fee-types` par un employé lambda | **403** |
| `GET /edu-manager/fee-types` sans authentification | **401** |

### Scénarios de mise en route (base fraîche, bout en bout)

campus → année scolaire → matières → classe → élèves → inscriptions → évaluation → notes →
**bulletin généré (201) → validé → publié** → frais de scolarité. Avant ce lot, les trois
premiers `POST` répondaient **500** (`SQLSTATE 42703`, colonnes absentes) et
`report-cards/generate` répondait **403** (ability `create` absente de la policy).

Contrat OpenAPI : les 8 routes ajoutées sont documentées dans `api/openapi.yaml`
(tag `EduManager`) et le miroir + SDK sont régénérés —
`python3 dev-hub/tools/check-openapi-route-coverage.py --strict-staleness` → 0 nouvelle route
non couverte.


### Addendum 2026-09-14 (BC-16 EDU) — facturation détaillée, portail parents, RBAC enseignant

Surface ajoutée à `/edu-manager` (2ᵉ passe du parcours « client propriétaire d'école ») :

- `POST /edu-manager/fee-charges` — facturation d'un frais à un élève (idempotente sur
  `external_id`), écriture de **2 lignes comptables équilibrées** (411 Clients / 706
  Prestations) + événement d'outbox `edu.fee.charge.created.v1` ;
- `POST /edu-manager/fee-charges/{charge}/payments` — encaissement (partiel → soldé),
  rejeu idempotent, refus du **surdébit** (`EDU_FEE_OVERPAYMENT`, 422) et de toute
  écriture sur une charge **terminale** (`EDU_FEE_TERMINAL`, 422), lignes 512/531 / 411 ;
- `POST /edu-manager/fee-charges/{charge}/waive` — abandon du solde restant (654 / 411) ;
- `GET /edu-manager/fee-accounting-entries` — vue de rapprochement paginée (`meta.total`),
  bornée au tenant ;
- `POST /edu-manager/guardians/{guardian}/portal-link` — émission d'un lien de portail
  parents (direction uniquement, 404 cross-tenant) ;
- `GET /edu-manager/portal/{token}` — **route publique** (le token est la credential) :
  résumé borné aux enfants liés, journalisé dans `edu_portal_access_logs`, 404 si le lien
  est expiré, révoqué ou inconnu.

Scénarios CI correspondants (verts) : `api/tests/Feature/EduManager/EduFeeTest.php`
(catalogue, idempotence, écritures équilibrées, transitions et refus, rapprochement,
isolation), `EduGuardianPortalTest.php` (émission admin-only, résumé, expiration et
révocation, isolation), `EduRbacPolicyTest.php` / `EduRbacMatrixTest.php` (périmètre
enseignant : référent de classe, affectation, séance ; titulaire ≠ enseignant de séance
pour les actes pédagogiques), `EduApiTest.php` (parcours complet campus → bulletin),
`EduClassEnrollmentTest.php`, `EduAdmissionCampaignTest.php`, `EduAttendanceTest.php`,
`EduManagerMigrationsTest.php` (inventaire et cycle up/down des migrations canoniques).
État de la suite au 2026-09-14 : `tests/Feature/EduManager/` **280 tests, 0 échec**.

## Addendum 2026-09-15 — fidélité voyageur : une seule implémentation, sur le schéma réel (#7445)

`POST /api/v1/travel/loyalty/opt-in` répondait **500** en production. Deux causes cumulées : deux migrations créaient `travel_loyalty_accounts` avec des colonnes divergentes (la plus ancienne gagne → le schéma réel ne porte que `contact_identifier`, `contact_id` n'a jamais existé), et deux implémentations concurrentes coexistaient (`TravelLoyaltyService` sur `travel_loyalty_entries`, `LoyaltyPointsService` sur `travel_loyalty_transactions` — table qu'aucune migration ne crée). Arbitrage retenu : **la clé de contact est `contact_identifier`** (option B de l'issue) ; `LoyaltyPointsService`, le modèle `TravelLoyaltyTransaction`, sa factory et la migration perdante sont supprimés.

### Contrat unifié

- `POST /api/v1/travel/loyalty/opt-in` et `/opt-out` : corps `{contact_identifier}` (string ≤ 255) — plus `{contact_id}`. Réponse `data: {contact_identifier, opted_in, points_balance}`. Sans opt-in, **aucun compte n'est créé** (RGPD).
- `GET /api/v1/travel/loyalty/{contact}` : solde d'un contact (`contact` = email/téléphone normalisé, string). `data: {contact_identifier, points_balance, opted_in}`.
- `GET /api/v1/travel/loyalty/account?contact_identifier=…` : `data: {contact_identifier, opt_in, points_balance}`.
- `GET /api/v1/travel/loyalty/entries?contact_identifier=…` : journal des points (`travel_loyalty_entries`).
- `POST /api/v1/travel/loyalty/{contact}/redeem` : `{points, booking_id?, reason?}` → `data: {discount_minor, points_burned, points_balance}` (1 point = 10 unités mineures ; `REDEEM_RATE`). Solde insuffisant ou compte inactif → **422**.
- `POST /api/v1/travel/loyalty/redeem` : `{contact_identifier, reward_id, booking_id}` (catalogue de récompenses) → `data: {id, type, points, booking_id, points_balance}` ; rejeu sur la même réservation → **422**.

### 500 de bord supprimés

- Les routes de fidélité étaient déclarées **deux fois** dans le fichier de routes (Laravel ne garde que la dernière) et `/loyalty/{contact}`, déclarée avant les routes nommées, capturait `account`, `entries`, `rewards` et `redeem` comme identifiants de contact (paramètre typé `int`) : `GET /travel/loyalty/account` et `POST /travel/loyalty/redeem` répondaient 500. Les routes nommées passent désormais avant le joker, qui exclut les segments réservés.
- `TravelBookingController::store()` validait `contact_email`, `contact_phone`, `notify_consent` et `billing_deferred` sans en transmettre **aucun** à `CreateBookingAction` : la réservation était enregistrée avec `contact_email = null` (aucune notification, et pour la fidélité aucune clé de contact). `billing_deferred` n'était pas validé.

### Couverture

`api/tests/Feature/Travel/TravelLoyaltyTest.php` (7 cas : crédit unique par billet, aucun crédit ni compte sans opt-in, gel à l'opt-out avec solde conservé, conversion points → avoir journalisée dans le même journal que les crédits, solde insuffisant → 422, échange d'une récompense, non-capture des routes nommées par le joker) et `TravelLoyaltyApiTest` (4 cas, dont `test_opt_in_required_for_redeem`, rouge sur `main`).

## Addendum 2026-09-16 — notifications : une seule source de vérité, le flux SSE mort retiré (#7481)

La boîte de réception in-app avait **deux magasins** et un flux temps réel que
personne ne consommait. La règle est désormais tranchée et opposable : **un seul
magasin canonique** (`AppNotification`), servi par **`GET /api/v1/notifications`**.

### Surface retirée

- **`GET /api/v1/notifications/stream`** (SSE) et **`POST /api/v1/notifications/sse-token`**
  sont **supprimés** : contrôleurs `NotificationStreamController` et
  `SseTokenController` retirés, routes retirées de `api/routes/modules/rh.php`
  (le commentaire de la route porte la justification et la marche à suivre si le
  temps réel revient : il faudra un **client**, pas seulement un contrôleur).
- Preuve de non-usage : **0 `EventSource`** dans `front/web` et
  `front/mobile_apps` ; le mobile polle l'API toutes les 30 s. Une surface morte
  coûte de la maintenance et trompe les audits de sécurité.
- Contrat de remplacement : `GET /notifications` rend **les mêmes données**,
  depuis le magasin canonique — aucun client n'a besoin de changer de donnée,
  seulement de transport.

### Contrat unifié

- `NotificationDispatcher` écrit dans le **store canonique** ; `MarkNotificationsRead`
  et l'assistant IA **lisent le même store** (plus de dérive entre les deux).
- `POST /notifications/read-all`, `PATCH /notifications/{notification}/read`
  (`whereNumber`) et `DELETE /notifications/{notification}` sont inchangés.
- `api/openapi.yaml` et son miroir `dev-hub/openapi/v1.yaml` sont régénérés
  (**2 chemins retirés**, 24 lignes par spec) ainsi que le SDK
  (`dev-hub/sdk/MANIFEST.json`, client JavaScript, client Python) — la garde
  « Route → OpenAPI coverage » ne rapporte **aucun drift**.

### Couverture

`api/tests/Feature/Notification/NotificationSingleStoreTest.php` (3 cas : le
dispatcher crée la notification dans le store canonique ; la notification
dispatchée est **visible dans l'inbox API** puis marquable lue ; l'assistant lit
le **même** store que l'inbox), `api/tests/Unit/Services/NotificationDispatcherTest.php`
(mis à jour sur le contrat du store unique),
`api/tests/Feature/Notification/AppNotificationMigrationTest.php` (index et
déduplication de la table canonique).

## Addendum 2026-09-15 — caméras intelligentes : un événement détecté produit une alerte dédoublonnée (#7427)

La chaîne vidéo (#7424) savait ouvrir un flux mais **rien ne remontait au
manager** : aucun modèle d'événement, aucune alerte, donc aucun push possible.
Surface livrée (toutes les routes sont documentées dans `api/openapi.yaml`) :

- `POST /api/v1/internal/camera-events` — **route interne machine-à-machine**
  (secret partagé MediaMTX, `Authorization: Bearer <CAMERAS_MEDIAMTX_SECRET>`,
  même secret que `/internal/camera-token/verify`) : persiste l'événement
  détecté puis crée l'alerte **dédupliquée** (`alert_key` =
  `camera-alert:{camera_id}:{type}:{bucket}` sur une fenêtre de regroupement de
  5 min) et notifie les managers. Réponses : **201** (`event_id`, `alert_id`,
  `alert_created`, `notified`), **401** (secret absent/invalide), **404**
  (`CAMERA_NOT_FOUND`, caméra inconnue ou inactive), **422** (payload invalide).
- `GET /api/v1/cameras/events` — journal des événements du tenant (manager),
  filtres `camera_id`, `type`, `severity`, `from`, `to`, `per_page` ; expose
  `has_snapshot` (booléen) et **jamais** le chemin de stockage.
- `GET /api/v1/cameras/alerts` — alertes du tenant (manager), filtres `status`,
  `severity`, `camera_id`.
- `POST /api/v1/cameras/alerts/{alert}/acknowledge` et
  `POST /api/v1/cameras/alerts/{alert}/resolve` — cycle de vie
  (`open → acknowledged → resolved`), idempotents ; cross-tenant = **404**.

Scénarios CI correspondants (verts) : `api/tests/Feature/Cameras/CameraAlertTest.php`
(11 cas) — rafale de 10 ingestions ⇒ **1** alerte et **1** notification
(dédoublonnage), deux fenêtres distinctes ⇒ 2 alertes, **alerte de sécurité non
supprimée par les heures calmes** (chaîne complète `DispatchCommunicationJob` →
`CommunicationService`, catégorie `security`, aucun `Quiet hours active.`),
acquittement puis résolution avec état relu en base et via l'API, alerte d'un
autre tenant invisible (404), employé non manager refusé (403), **aucune alerte
sans événement**, sévérité propagée + défaut documenté par type, ingestion
refusée sans secret MediaMTX (401) ou pour caméra inconnue/inactive (404),
`has_snapshot` sans fuite du chemin.

Exécution locale (base dédiée de l'issue, sinon `RefreshTenantDatabase` saute la
migration quand `leopardo_test` est déjà migré) :
`cd api && DB_DATABASE=leopardo_test_7427 php8.4 vendor/bin/pest tests/Feature/Cameras`.

Rétention et accès (RGPD, critère 5) :
`docs/GESTION_PROJET/CAMERAS_ALERTES_RETENTION_RGPD.md`.

## Addendum 2026-09-16 — piste d'audit des suppressions de tenant : lecture plateforme (#7576)

`GET /api/v1/platform/tenant-deletion-audits?company_id=&slug=&limit=` — permission `companies.view`.

- **Avant** : la preuve d'une suppression était écrite dans `public.tenant_deletion_audits` mais le seul lecteur (`GET /platform/companies/{company}/deletion-audits`) était scopé à une entreprise **vivante** — il répondait `404` après une purge réussie. L'audit était donc en base et invisible pour l'opérateur.
- **Après** : lecture plateforme non scopée, filtrable par `company_id` (uuid) et `slug` (tous deux conservés dans la ligne d'audit), bornée par `limit` (1-100, défaut 20). Chaque entrée rend `company_name`/`company_slug` (y compris pour un espace disparu), `mode`, `status`, `reason`, `actor_email`, `inventory` et `deleted_counts`.
- **À vérifier (recette)** : purger un espace de test puis `GET /api/v1/platform/tenant-deletion-audits?company_id=<id>` → la ligne apparaît avec le nom de l'espace disparu ; `?slug=<slug>` filtre ; `?limit=0` → `422` ; un slug inconnu → liste vide.
- **Couverture** : `api/tests/Feature/PlatformCompanyDeletionApiTest.php` — lecture d'une entrée **après** disparition (ligne insérée pour un `company_id` sans entreprise), filtres `company_id`/`slug`, `limit` borné, et absence de fuite (aucune autre ligne ne remonte).

## Addendum 2026-09-18 — tracking first-party du funnel d'acquisition et agrégats admin (#7496, epic #7486)

Deux nouvelles routes (module Marketing / module Platform), contrat OpenAPI +2 paths, miroir dev-hub + SDK régénérés.

`POST /api/v1/funnel/events` — publique server-to-server (`throttle:webhooks-inbound`), appelée par la route Next `/api/forms/funnel-event` de la vitrine (jamais par le navigateur ; consentement mesure d'audience requis côté client, double barrière #7593).

| Cas | Attendu |
|---|---|
| secret partagé `MARKETING_LEAD_WEBHOOK_TOKEN` configuré + jeton valide | 202, ligne `acquisition_funnel_events` créée |
| secret configuré + jeton absent/invalide | **400** fail-closed, aucune écriture |
| secret ABSENT (prérequis de déploiement non satisfait) | événement accepté et persisté (même arbitrage que `POST /marketing/leads`, #7301) |
| `event` hors de la liste FERMÉE (`FUNNEL_EVENTS`) | 422, aucune écriture |
| `context` avec clés hors liste blanche / PII (e-mail, valeur de formulaire, réponse d'entretien) | filtré — jamais persisté (critère 4 de #7496) |

`GET /api/v1/admin/funnel/stats` — plateforme, permission `platform.permission:metrics.view`.

| Cas | Attendu |
|---|---|
| appel autorisé | agrégats : taux de passage par étape (comptés en **parcours distincts** — un renvoi de code ne gonfle pas l'étape), conversion visite → espace prêt par **jour** et par **source** (attribution captée au premier écran) |
| ratio OTP vérifiés/envoyés du jour < 50 % avec ≥ 5 envois | drapeau d'alerte livraison OTP dans la réponse (bannière côté admin) |
| sans permission `metrics.view` | 403 |

Couverture : `api/tests/Feature/Marketing/AcquisitionFunnelEventControllerTest.php` et
`api/tests/Feature/Platform/PlatformAcquisitionFunnelStatsTest.php` (7 cas : secret fail-closed,
accepté sans secret à la #7301, liste fermée, filtrage PII, agrégats, alerte OTP déclenchée/muette).

## Addendum 2026-09-19 — RESTO-902 : commande publique par slug + avis clients modérés (#7747, épic #7745)

Huit nouvelles opérations (module RestaurantManager), contrat OpenAPI +8 paths (tag Restaurant). Surfaces publiques par slug (pattern #7746 : `throttle:shop-public`, AUCUN middleware tenant/Sanctum, 404 fail-closed, DTO strict sans PII ni `company_id`) — contrôleurs allowlistés avec justification dans `check-vertical-controller-policies.sh` (#7599/#7600, surfaces volontairement publiques).

`POST /api/v1/public/restaurants/{slug}/orders` — commande publique (pipeline RESTO-805 réutilisé, `CreateOnlineOrderAction`, prix + TVA SERVEUR).

| Cas | Attendu |
|---|---|
| panier de produits publiés (`is_published_online` ET `is_available` ET actifs) d'une branche publique | 201, référence `RST-…` non énumérable, totaux serveur, `created=true` |
| produit non publié en ligne | 422, aucune commande |
| produit d'une autre branche | 422 |
| branche non publique / société suspendue | **404 fail-closed** (`RestaurantPublicBranchResolver`) |
| rejeu avec le même `idempotency_key` | 200, MÊME commande (`created=false`) |

`GET /api/v1/public/restaurants/{slug}/orders/{ref}` — suivi par référence : borné à LA branche du slug (référence d'une autre branche → 404), réponse **sans PII** (jamais nom/téléphone client). `POST …/{ref}/pay` : `cash` (alias `cash_on_delivery`) / `mobile_money` acceptés ; carte/PSP → 422 (spec #5272 en attente).

`POST /api/v1/public/restaurants/{slug}/reviews` — dépôt d'avis (throttle strict dédié `restaurant-reviews-public`, 5/min/IP).

| Cas | Attendu |
|---|---|
| `order_ref` d'une commande de CETTE branche en statut terminal servi/livré | 201, avis créé en `pending` (jamais publié directement) |
| commande non terminale | 422 |
| référence inconnue ou d'une autre branche | 422/404 — jamais de fuite cross-tenant |
| second avis pour la même commande | 409 (unique tenant + `order_reference`) |

`GET /api/v1/public/restaurants/{slug}/reviews` — publiés uniquement, paginés, DTO strict (author_name, rating, comment, date — jamais l'`order_reference`). Les avis publiés alimentent `rating_avg`/`reviews_count` de l'annuaire et du profil publics (sous-requêtes SQL, pas de compteur dénormalisé ; cache profil purgé à chaque publish/reject).

Modération tenant : `GET /api/v1/restaurant/reviews?status=`, `POST /api/v1/restaurant/reviews/{review}/publish|reject` — `RestaurantReviewPolicy::moderate` (pattern gérant `canManageBranchResource` #7599), listing scopé par succursales accessibles, cross-tenant → 404, non-gérant → 403.

Couverture : `api/tests/Feature/Restaurant/RestaurantPublicSlugOrderTest.php` (8 cas : prix serveur, produit non publié, produit d'une autre branche, 404 branche non publique, idempotence, suivi sans PII, suivi scopé au slug, paiement cash/carte refusée) et `api/tests/Feature/Restaurant/RestaurantReviewTest.php` (8 cas : pending sur commande servie, non-terminale refusée, référence étrangère refusée, doublon 409, listing public DTO strict, publish/reject gérant, RBAC + isolation tenant, moyenne publique).

## Addendum 2026-09-21 — Politique mots de passe unique (#7995) + défense en profondeur tenant Marketplace (#7999)

`App\Shared\Rules\PasswordPolicy` (norme #5620 : `Password::min(12)->numbers()` + `NotCommonPassword`) appliquée aux 4 surfaces qui acceptaient encore `min:8` : création/modification d'employé (`StoreEmployeeRequest`/`UpdateEmployeeRequest`), inscription acheteur marketplace (`RegisterMarketBuyerRequest`, surface publique), acceptation d'invitation web (`InvitationController`). Les surfaces déjà conformes (#5620) passent par le même helper — une seule source de vérité, gardée par `dev-hub/tools/check-password-policy.sh` (tout `min:8` sur un champ password dans `api/app` = échec).

| Cas | Attendu |
|---|---|
| mot de passe de 8 caractères ou figurant dans la blocklist (ex. `password123`) sur chacune des 4 surfaces | 422, erreur de validation `password` |
| mot de passe conforme (≥ 12, chiffres, non listé) | comportement inchangé |

Côté tenant (#7999, reliquat #7730) : `BelongsToCompany` ajouté à `MarketplaceReview` et `MarketplaceFavorite` (scope fail-closed #3727 sur surface tenant, no-op sur les routes publiques `/market/*`) ; `company_id` retiré des `$fillable` de `MarketplaceReview` (leçon #7646 — posé en affectation directe par `RetailBuyerReviewService`). Exceptions canoniques justifiées dans `dev-hub/governance/tenant-scope-exceptions.json` (`MarketplaceBuyer` sans colonne, `MarketingLead`/`converted_company_id` pointeur de conversion, `TaxRateChangeLog` company_id nullable légal national, `UserEmployeeLink` résolu au login) — garde `check-tenant-scope-models.sh` : tout NOUVEAU modèle à `company_id` hors trait et hors liste = échec.

Couverture : `api/tests/Feature/Auth/PasswordPolicyTest.php` (4 cas : rejet 422 d'un mot de passe faible sur chacune des 4 surfaces).

## Addendum 2026-10-11 — Paramétrage tenant de la verticale Cagnottes solidaires (PR #8383, FUND-070)

`GET /api/v1/fundraising/settings` et `PUT /api/v1/fundraising/settings` — module Fundraising (BC-33), table `fundraising_settings` à ligne unique par entreprise (pattern `accounting_settings` #5232, résolution via la compagnie courante, zéro fuite cross-tenant). Gates : flag `module.fundraising` (fail-closed) + `api.manager:principal,rh`.

| Cas | Attendu |
|---|---|
| lecture sans ligne settings existante | 200, défauts `FundraisingSettings::defaults()` (rien de persisté) |
| mise à jour par un manager principal/rh | 200, ligne unique créée/mise à jour pour la compagnie courante |
| accès hors manager ou flag inactif | 403 / 404 fail-closed |
| méthode de paiement désactivée dans les settings utilisée à la contribution | 422 `CONTRIBUTION_METHOD_DISABLED` (code stable, 4 langues) |
| garde-fous min/max et montants suggérés | chaîne de fallback cagnotte → settings → config ; montants suggérés pré-remplis à la création |
| mur des soutiens masqué dans les settings | 404 uniforme sur la surface publique (kill switch) |

Couverture : `api/tests/Feature/Fundraising/FundraisingSettingsTest.php` (8 cas : défauts non persistés, lecture/écriture manager, RBAC, isolation tenant, méthode désactivée 422, fallback min/max, montants suggérés, mur masqué 404).

## Addendum 2026-10-11 — Marketplace publique VTC/taxi (PR #8425, #8423 M-10→M-14) + annulation multi-acteurs (M-21)

Surface publique isolée `/api/v1/public/vtc/marketplace/*` (groupe `throttle:shop-public`, aucun auth ni middleware tenant — pattern TravelMarketplace #7737) : annuaire des opérateurs opt-in, devis borné par slug, réservation invitée idempotente, suivi par référence + code. Résolution du tenant PAR RESSOURCE via l'annuaire public `vtc_marketplace_operators` (schema public) puis `PublicTenantResolver::withinTenant()` (BOS-050, fail-closed).

| Cas | Attendu |
|---|---|
| `GET /public/vtc/marketplace/operators` | 200, seuls les opérateurs opt-in (annuaire actif + feature `vtc` + société saine) ; DTO strict sans id interne |
| `GET /public/vtc/marketplace/operators/{slug}` | 200, **même DTO et même périmètre fail-closed que l'annuaire** (résolu par `VtcMarketplaceService::operatorBySlug()`) ; slug inconnu / opérateur jamais publié / repassé `inactive` → **404 uniforme** (anti-énumération) |
| `POST /public/vtc/marketplace/estimate` sur opérateur opt-in | 200, distance/durée/prix minor units calculés côté serveur (grille interne jamais exposée) |
| `POST /public/vtc/marketplace/estimate` hors opt-in / slug inconnu | 404 uniforme (anti-énumération) |
| `POST /public/vtc/marketplace/rides` (invité, `idempotency_key` UUID) | 201 + `tracking_code` présenté une seule fois ; course dans LE tenant de l'opérateur, `passenger_user_id` null |
| rejeu même `idempotency_key` | 200, même référence, `tracking_code` non re-présenté, une seule course persistée |
| `GET /public/vtc/marketplace/rides/{reference}` sans `?code=` | 422 |
| suivi avec mauvais code / référence inconnue / opérateur retiré de l'annuaire | 404 uniforme (anti-énumération, fail-closed) |

Couverture : `api/tests/Feature/Vtc/VtcMarketplacePublicApiTest.php` (5 cas, 58 assertions).

Annulation exposée aux acteurs ops (M-21, règles §5.2 par rôle) : `POST /api/v1/vtc/driver/rides/{id}/cancel` (chauffeur assigné, après acceptation, sur SA course) et `POST /api/v1/vtc/dispatch/rides/{id}/cancel` (dispatcher/admin, tout état non terminal, acteur tracé `cancelled_by`) ; le chauffeur assigné est libéré (`available`) à toute annulation.

| Cas | Attendu |
|---|---|
| passager avant acceptation | 200 (comportement historique inchangé) |
| chauffeur sur sa course acceptée | 200, acteur `driver` tracé |
| dispatcher/admin sur course non terminale | 200, acteur réel tracé |
| annulation sur état terminal | 409 |
| acteur non autorisé (chauffeur sur course d'autrui) | 403/404 uniforme |

Couverture : `api/tests/Feature/Vtc/VtcRideCancellationApiTest.php` (10 cas).

## Mise à jour 2026-10-16 — BC-24 TRAVEL OS : QR du billet, vérification d'authenticité, position véhicule (PR #8541, issues #8538, #8539, #8540)

Deux routes ajoutées à `api/routes/modules/travelagency.php` (groupe authentifié, middleware tenant).

`POST /api/v1/travel/tickets/verify` — **vérification** d'un billet, en LECTURE SEULE et distincte de la consommation (`POST /travel/tickets/{travelTicket}/check-in`) : vérifier ne rend jamais le billet inutilisable. Accepte le contenu scanné du QR (`GV1|<reference>|<code de contrôle>`) ou une saisie manuelle (référence + code) si la caméra ne fonctionne pas. Permission `travel.checkin` (`TravelTicketPolicy::verifyAny`).

| Cas | Attendu |
|---|---|
| billet `issued`, code valide, opérateur habilité | 200, `status: valid`, trajet/départ/siège, `passenger.full_name` |
| billet `checked_in` | 200, `status: already_used` |
| billet `void` | 200, `status: void` |
| billet dont `valid_until` est passé | 200, `status: expired` |
| code de contrôle invalide | 404 (réponse **identique** à une référence inexistante — aucune fuite d'information) |
| référence d'un autre tenant | 404 (jamais 403) |
| employé sans `travel.checkin` | 403 |
| après vérification | le billet reste `issued`, `checked_in_at` null (non-consommation) |

`POST /api/v1/travel/vehicles/{travelVehicle}/position` — ingestion de la **dernière position connue** d'un véhicule par un dispositif autorisé. Permission `travel.manage`. La source est obligatoire et whitelistée (`gps` | `app` | `estimated`) : le serveur ne déduit ni n'invente jamais de coordonnées.

| Cas | Attendu |
|---|---|
| véhicule sans transmission | `position: null` (aucune coordonnée inventée) |
| `source: gps` | 200, `position.source: gps`, `is_measured: true`, `position_recorded_at` renseigné |
| `source: estimated` | 200, `is_measured: false` (jamais présentée comme une position GPS) |
| `source` inconnue | 422 |
| véhicule d'un autre tenant | 404 |

Couverture : `api/tests/Feature/Travel/TravelOsQrGpsConcurrencyTest.php` (20 cas, 55 assertions) — inclut la concurrence du check-in (#8539 : statut relu sous `lockForUpdate`, un seul contrôle gagne, opérateur et horodatage du premier conservés, événement outbox `travel.ticket.checked_in.v1` émis une seule fois) et le décodage du QR par un décodeur indépendant (OpenCV `QRCodeDetector`).

## 2026-10-18 — workflows de bascule de stack (PR #8699, #8672/#8673)

`stack-switch.yml` (dispatch `workflow_dispatch` / `repository_dispatch` /
`workflow_call`) et `prod-keepalive.yml` (watchdog fenêtré) ont été validés par
`actionlint 1.7.7` et `shellcheck 0.9.0` sans avertissement, et les scripts
associés exécutés sur les registres réels du dépôt.

| Cas | Attendu |
|---|---|
| payload `repository_dispatch` avec `tier` hors `{prod,dev}` | job en échec explicite, aucune variable écrite |
| payload avec `stack` non `[a-z0-9]+` | job en échec explicite |
| tier prod, cible `planned` | script refuse (statut non `ready`), **aucune** variable `PROD_*` modifiée |
| tier prod, cible saine | `PROD_ACTIVE_STACK` / `PROD_API_BASE_URL` / `PROD_WEB_URL` / `PROD_ADMIN_URL` / `PROD_RENDER_SERVICE_URL` écrits, issue `[stack-switch]` créée |
| bascule échouée | issue `[stack-switch]` « ÉCHEC » créée, variables inchangées (écriture après sonde) |
| watchdog prod, service suspendu Render | issue `[prod-watchdog]` créée avec le diagnostic « suspension (quota/facturation) » |
| watchdog prod, retour à la normale | l'issue `[prod-watchdog]` ouverte est commentée puis **fermée** |
| watchdog prod + `auto_switch=false` (défaut) | alerte seule, **aucune** bascule |
| watchdog prod + `auto_switch=true`, cible malsaine | bascule refusée (`::error`), alerte conservée |
| watchdog prod + `auto_switch=true`, bascule dans les 6 h | cooldown : `::warning`, pas de nouvelle bascule |

## 2026-10-18 — BC-38 PAIEMENTS : socle de paiement interne & registre de fournisseurs (#8680..8694, PR #8696)

**API interne (service-à-service, jeton `PAYMENTS_SERVICE_TOKEN`)** : `POST /v1/paiements/internal/credit`, `/debit`, `/transfer`, `/refund` — idempotence obligatoire (`Idempotency-Key`, ou `idempotency_key` en payload).
**Webhooks (public)** : `POST /v1/paiements/webhooks/{token}` — routage de l'instance **par token**, jamais par parsing du payload.
**Superadmin** : `GET /v1/platform/payments/provider-types` (lecture seule) ; `GET|POST /v1/platform/payments/provider-instances` ; `PATCH /v1/platform/payments/provider-instances/{instance}` ; `PATCH .../{instance}/status` ; `POST /v1/platform/payments/webhook-endpoints` ; `GET /v1/platform/payments/transactions` ; `GET|POST /v1/platform/payments/reconciliations`.
**Tenant** : `GET /v1/paiements/wallet`, `/wallet/history`, `/market`, `/fees` ; `POST /v1/paiements/cash-out`.

- Scénarios à vérifier : **partie double** — chaque mouvement produit exactement 2 écritures partageant un `transfer_group_id`, `SUM(débit) == SUM(crédit)` et cardinal pair, y compris sur `refund` (contre-passation) ; **immuabilité** du ledger (aucun update/delete accepté par le modèle, correction = nouveau groupe inversé) ; **solde dérivé** — le solde du wallet est toujours l'agrégat du ledger, jamais une colonne stockée, et il est identique après recalcul ; **idempotence** — même clé rejouée → même transaction, **aucune** écriture supplémentaire, et rejeu **concurrent** → une seule paire d'écritures (contrainte unique `(company_id, idempotency_key)` + `lockForUpdate()`) ; **webhook rejoué deux fois** → no-op renvoyant le résultat existant, sans effet de bord ; **`ProviderResolver`** — résolution par pays + devise + tenant + priorité parmi les seules instances `active`, instance `inactive` exclue, surcharge tenant d'une instance globale prioritaire, **aucune instance résoluble → erreur métier explicite** ; **bascule d'instance** — désactiver l'instance d'un marché et activer une autre instance **du même type** change la résolution **sans redéploiement ni modification de code** ; **`FeeRule`** — cascade de spécificité (tenant+instance > tenant > instance > globale) puis priorité, bornes `min`/`max` appliquées, **aucune règle = commission zéro** ; **secrets** — `config` d'instance et `secret_signature` jamais renvoyés par l'API de lecture (masqués `••••`), jamais présents dans les logs ni les messages d'exception ; **cash-out** — résolu vers l'instance du marché du tenant, **aucune** sélection manuelle d'instance ; **scoping** — un tenant ne voit ni le wallet, ni l'historique, ni les transactions d'un autre tenant (accès croisé refusé) ; **transfert interne** — `provider_instance_id` **null** ; **réconciliation** — écart = `declared − computed` par instance et devise, statut `ok`/`écart`, historique conservé ; **cas limites** — montant nul/négatif rejeté (422), devise non couverte par l'instance → erreur de résolution, webhook hors séquence ou en retard → pas de régression d'état, bascule d'instance pendant une transaction en vol → la transaction reste sur son instance d'origine.
- Couverture : `api/tests/Feature/Paiements/` — `PaymentDomainTest.php` (partie double, immuabilité, machine à états), `PaymentIdempotencyTest.php` (rejeu, concurrence), `PaymentProviderResolverTest.php` (marchés multiples, instance inactive, fallback, absence, bascule) — **22 tests, 64 assertions, verts** sur PostgreSQL 15.
- **Reste à câbler** : les scénarios ci-dessus sont décrits comme cible de non-régression mais ne sont pas tous automatisés dans ce lot — manquent des tests dédiés pour `FeeRule` (spécificité/priorité/min-max), le rejeu de webhook, la bascule d'instance de bout en bout via l'API Superadmin, le cash-out et la réconciliation. Le domaine est implémenté et vérifié par PHPStan niveau 8, mais ces assertions doivent être ajoutées.
- Non couvert volontairement : aucun fournisseur réel (type **simulateur** uniquement), UI client final, KYC utilisateur.

## 2026-10-21 — CI : trois jobs rouges reverdis sans désactiver un contrôle

**Périmètre** : `.github/workflows/dev-keepalive.yml`, `.github/workflows/deploy-main-catchup.yml`, `api/app/Modules/Onboarding/Application/Actions/SeedDefaultSteps.php`, `api/tests/Unit/Restaurant/RestaurantPermissionsTest.php`, `api/tests/Unit/SetupInterviewPlannerTest.php`.

- **`Dev Keepalive`** — scénario : le workflow doit **démarrer** (création de jobs) sur `schedule`. Vérification : `GET /actions/workflows/dev-keepalive.yml` → `state: active`, et un run déclenché produit `total_count > 0` (avant : `startup_failure` **sans aucun job** sur 56 runs sur 56). Cause : permissions `actions: write` + `issues: write` exigées par le workflow réutilisable `dev-stack-switch.yml` et non accordées par l'appelant.
- **`Deploy Main Catch-up`** — scénario : secrets Render prod absents ⇒ le job **saute** en publiant `::notice::` et un Summary explicite, `dispatch_needed=false`, **statut vert** ; secrets présents ⇒ comportement d'origine (comparaison live puis dispatch). Aucun warning silencieux : le saut est déclaré, pas chuchoté.
- **`Backend (PHP 8.4)`** — scénario : `phpunit --testsuite=Unit` doit être vert. Trois corrections : `hasFeature('fuel')` retiré (clé inexistante au `ModuleRegistry` backend) ; attentes `print_jobs.*` alignées sur REST-OS-6 `['principal','rh']` ; `SetupInterviewPlannerTest` aligné sur son propre `sector => 'services'`.
- **Couverture** : `phpunit tests/Unit/Restaurant/RestaurantPermissionsTest.php tests/Unit/SetupInterviewPlannerTest.php tests/Unit/Core/Feature/ModuleRegistryGuardTest.php` → **`OK (16 tests, 47 assertions)`** ; `check-manager-role-enum.sh` → **OK** ; `pint --test` → **PASS** ; `phpstan --level=8` → **`[OK] No errors`**.
- **Règle préservée** : aucun job désactivé, aucun test supprimé, aucune assertion affaiblie ; les trois attentes périmées ont été alignées sur des décisions **déjà arbitrées** (#8642, #7600) et non l'inverse.

## 2026-10-21 — LEOPARDO PUBLIC : contrats de découverte corrigés (URL Restaurant, capacité `booking`) (#8794)

**Contrat concerné** : `GET /v1/public/discover` — champ `data[].url` et objet `meta.actions` (alimentés par `PublicDiscoverableProvider`).

**URL de fiche publique (`data[].url`)** — un chemin RELATIF À L'ORIGINE du navigateur, jamais un préfixe d'API :
`restaurant` → `/restaurants/{slug}` · `hospitality_property` → `/stay/{slug}` · `retail_shop` → `/boutiques/{slug}` · `showcase` → `/vitrine/{slug}` · `vtc_operator` → `/operateurs/{slug}`.

**Actions déclarées (`meta.actions.{type}`)** : uniquement celles adossées à une route `api/v1/public/**` réellement déclarée.
`restaurant` → `contact`, `order` · `hospitality_property` → `contact`, `booking` · `retail_shop` → `contact`, `order` · `showcase` → `contact` · `vtc_operator` → `contact`.

- Scénarios à vérifier : **URL de fiche existante** — pour chaque type découvrable, `/segment/{slug}` doit correspondre à un répertoire `front/web/src/app/{segment}/[slug]/page.tsx` existant (une URL plausible mais non routée est un lien mort, indistinguable d'un slug inconnu en HTTP) ; **aucun préfixe d'API** — `data[].url` ne contient jamais `/public/`, qui désigne `/api/v1/public` et non une route de navigateur ; **capacité ⇒ route** — toute action de `meta.actions` est servie par au moins une route `api/v1/public/**`, sinon le frontend affiche un bouton inopérant (la règle #8761 est que `supportedActions()` est la seule source de vérité) ; **non-régression Restaurant** — `supportedActions()` vaut exactement `['contact','order']` et `booking` ne revient qu'avec un contrat public de réservation (P3-01) **et** un test qui le prouve ; **dépublication** — `is_public=false` retire l'entrée de `data` et la fiche répond 404, sans changer `meta.actions`.
- Couverture : `api/tests/Feature/LeopardoPublic/PublicDiscoverableProviderContractTest.php` — **5 tests, 67 assertions**, indépendants des données (mapping statique `type ⇒ segment` + inspection de la source de chaque provider). Contre-épreuve effectuée : bug réintroduit → **1 failure** ; correctif remis → **vert**. Suite complète `tests/Feature/LeopardoPublic/` → **24 tests, 164 assertions, OK**.
- Écart constaté et corrigé dans ce lot : `RestaurantDiscoverableProvider` émettait `/public/restaurants/{slug}` (route inexistante dans `front/web`) et déclarait `booking` sans contrat public — deux déclarations fausses exposées à chaque visiteur de `/decouvrir` depuis #8761.

## 2026-10-21 — LEOPARDO PUBLIC : la verticale Trade devient découvrable et publiée (#8802)

**Contrat concerné** : `GET /v1/public/trade/companies/{slug}` (nouveau) et `GET /v1/public/discover` (type `trade_company`).

**Sémantique d'opt-in par défaut** — elle s'applique désormais à toute verticale qui n'en avait aucune : opt-in **explicite** (`is_public` défaut faux), **fail-closed** à la lecture, slug public **unique global**, périmètre public **minimal** (jamais `notes`, `capabilities`, `company_id`).
`trade_company` → `/commerce/{slug}` · actions déclarées : `contact` uniquement (BC-36 n'a **ni** commande **ni** réservation grand public — `TradeOrder` est un ordre négocié entre professionnels).

- Scénarios à vérifier : **défaut privé** — un profil complet mais jamais opt-in n'apparaît pas dans `data` ; **fail-closed partiel** — `is_public=true` avec `public_name` vide ne publie rien (pas de repli sur la raison sociale) ; **DTO strict** — aucun champ interne ne sort, et `json_encode($item)` ne contient jamais la note interne ; **404 uniforme** — slug inconnu, `is_public=false` et slug vide renvoient tous `null` → même 404 ; **société suspendue** — `status=suspended` retire la fiche même si `is_public=true` ; **fiche existante** — `/commerce/{slug}` correspond à `front/web/src/app/commerce/[slug]/page.tsx` (vérifié par `PublicDiscoverableProviderContractTest`) ; **dépublication** — `is_public=false` retire l'entrée de `discover` et fait répondre 404 à la fiche, sans changer `meta.actions`.
- Couverture : `api/tests/Feature/LeopardoPublic/TradePublicPublicationTest.php` — **7 tests, 26 assertions**. Suite complète `tests/Feature/LeopardoPublic/` → **`OK (31 tests, 189 assertions)`**.
- ⚠️ **Contrainte de schéma à connaître** : `trade_company_profiles_company_unique` impose **un** profil Trade par société. Un test qui crée deux profils dans le même tenant échoue sur cette contrainte et **abandonne la transaction** (`current transaction is aborted`) — la faute est au test, pas au schéma ; deux professionnels = deux tenants.

## 2026-10-25 — CRM : RBAC de route sur les tâches et garde tenant sur la lecture unitaire (#8930)

**Contrats concernés** : le bloc tâches/timeline de `GET|POST /v1/crm/tasks`, `GET|PATCH|DELETE /v1/crm/tasks/{task}`, `POST /v1/crm/tasks/{task}/complete|reopen`, `GET /v1/crm/accounts/{account}/timeline` ; et la lecture unitaire de `GET /v1/crm/accounts/{account}`, `GET /v1/crm/contacts/{contact}`, `GET|PUT /v1/crm/leads/{lead}`.

**RBAC de route (401/403/404)** — les huit routes du bloc `#5720` étaient déclarées dans le groupe `Route::middleware(['throttle:api','auth:sanctum','token.refresh','tenant','throttle:api-plan'])`, **sans `api.manager`**, contrairement à consents/segments/campaigns/automations. Tout employé authentifié du tenant atteignait donc le CRUD des tâches :
- `DELETE /v1/crm/tasks/{id}` par un employé non-manager → **403** (répondait **200** et supprimait la tâche) ;
- `POST /v1/crm/tasks` par un employé non-manager → **403** (répondait **201**) ;
- manager (rôle CRM) sur une tâche de **son** tenant → **200/201/204** inchangé.

Les routes passent sous `api.manager:principal,rh,marketing,module:crm`. La **Policy reste la seconde barrière** : elle autorise l'assigné sur SA tâche (lecture, mise à jour, complétion) et réserve la suppression aux rôles CRM — `delete()` n'autorisait déjà pas l'assigné, le 200 venait **uniquement** de l'absence de middleware. Un assigné non-manager conserve donc l'accès à sa tâche via les routes autorisées à son rôle.

**Isolation tenant (404 uniforme, jamais 403)** — `showAccount`, `showContact`, `showLead` et `updateLead` n'avaient **aucune** garde tenant. Le binding implicite (`SubstituteBindings`) résout le modèle **avant** le middleware `tenant` : `current_company` n'est pas encore posé, donc le scope global `BelongsToCompany` ne filtre rien.
- `GET /v1/crm/accounts/{id}` d'un **autre** tenant → **404** (répondait **200 avec les données complètes**) ;
- `PUT /v1/crm/leads/{id}` d'un **autre** tenant → **404** (répondait **200** et **modifiait** le lead) ;
- `PATCH` partiel sans `first_name` → **200** (répondait **422** : `StoreCrmLeadRequest` exigeait `first_name` quel que soit le verbe, la validation échouant **avant** la garde tenant) ;
- accès légitime de l'assigné propriétaire → **200** inchangé (fermer la fuite sans casser le propriétaire).

**Contrat d'événement (rupture documentée)** — `CrmTaskOverdue.companyId` passe de `int` à `string` au catalogue (`dev-hub/governance/event-catalogue.json`, **version 2**) : `companies.id` est un UUID, et le cast `(int)` de `CrmOverdueReminderService` ramenait l'identifiant à **0**. Le seul consumer déclaré (`App\Listeners\NotifyCrmTaskOverdue`) écrit `company_id` tel quel dans `notifications` — colonne **UUID** — donc il n'y a **aucune migration de consumer** à faire : le cast produisait déjà une valeur invalide. Les 12 autres événements portant `companyId` le déclarent déjà `string`.

- Scénarios à vérifier : **403 employé** — un employé non-manager reçoit 403 sur `POST`/`DELETE /v1/crm/tasks`, sans écriture en base ; **200 manager** — un manager CRM du tenant crée, liste et supprime ; **404 cross-tenant** — compte/contact/lead d'un autre tenant renvoie 404 en lecture comme en écriture, et la ressource de l'autre tenant reste **inchangée** après la tentative ; **PATCH partiel** — `PUT /v1/crm/leads/{id}` sans `first_name` répond 200 et ne modifie que les champs envoyés ; **relance** — `crm:send-overdue-reminders` émet un événement par tâche échue et la notification porte le `company_id` réel (non nul), l'idempotence `reminder_sent_at` restant respectée.
- Couverture : `api/tests/Feature/CRM/CrmTaskTimelineTest.php` (RBAC + isolation tâche/timeline), `CrmHardeningNegativeTest.php` (404 cross-tenant en lecture **et** en écriture), `CrmSearchTest.php`, `CrmWhatsAppWebhookTest.php`, `CrmLeadConversionTest.php`. Suite `tests/Feature/CRM` : **26 → 10 échecs, 0 nouveau**.

## 2026-10-26 — PLATFORM : hub « Mes établissements » cross-verticale (#7910)

**Contrat concerné** : `GET /v1/establishments` (nouveau) — liste unifiée LECTURE SEULE des établissements de toutes les verticales activées du tenant.

**Registre par module** — la verticale ne s'ajoute pas au socle : chaque module tague son `EstablishmentProvider` sous `establishments.provider` depuis son propre ServiceProvider, et `EstablishmentAggregationService` (`App\Shared\Establishments`) ne connaît que le contrat partagé — il n'importe **aucune** classe `App\Modules\*` (garde d'isolation #5584). Ajouter une verticale au hub ne demande donc aucune modification du socle. Verticales livrées : `restaurant` (succursales `restaurant_branches`) et `fuel` (stations `fuel_stations`).

**Sémantique fail-closed** — `enabledFor()` interroge `hasFeature` : une verticale désactivée ne déclare **rien**, même quand ses tables contiennent encore des lignes. Le hub répond alors `200` avec `data: []` et `meta.verticals: []` — un module coupé est indiscernable d'un module sans établissement, et c'est voulu : rien ne doit trahir l'existence de données d'un module éteint.

**Isolation tenant (404 et filtrage explicite)** — la route vit dans le groupe `auth:sanctum` + `tenant`, et chaque requête filtre `company_id` explicitement plutôt que de dépendre du scope global : le hub est une surface authentifiée dont la requête brute est précisément ce qui doit rester vérifiable à la lecture. Aucun identifiant d'établissement n'est acceptable en entrée — il n'existe pas de `GET /v1/establishments/{id}`, donc pas de surface d'énumération cross-tenant ; une société non déterminable renvoie **404** plutôt qu'un hub vide silencieux.

- Scénarios à vérifier : **agrégation réelle** — un tenant restaurant+fuel voit `restaurant` ET `fuel` dans `meta.verticals` et les items des deux modules dans `data` (le registre ne rend pas qu'une verticale) ; **module désactivé** — `fuel_station=false` alors que des stations existent en base : aucun item `fuel`, `meta.total` inchangé ; **isolation cross-tenant** — deux tenants de même feature activée, la société A ne voit jamais un établissement de B, y compris en énumérant `data` ; **aucune verticale** — `200` + `data: []` (et non une erreur), ce qui permet au frontend de distinguer « rien à afficher » d'une panne ; **contrat d'item figé** — exactement `vertical`, `id`, `name`, `code`, `status`, `href_stats`, `href_team`, `staff_count`, sans `company_id`, et `href_*` pointant vers des pages **réelles** de la verticale avec l'établissement présélectionné (`/restaurant/reports?branch=…`, `/fuel/sales?station=…`) — un lien vers une page inexistante serait un bouton inopérant.
- Couverture : `api/tests/Feature/Platform/EstablishmentsHubTest.php` — **5 tests, 33 assertions**. Contre-épreuve effectuée : route retirée → **5 échecs (404)** ; route remise → **vert**, ce qui établit que les tests décrivent le comportement et non l'implémentation. `phpstan` niveau 8 : 0 erreur ; `check-module-isolation.sh` et `check-bounded-context-dependencies.sh` : exit 0.
- **Hors périmètre de ce lot** : la page frontend `/establishments` (grille de cartes par verticale, entrée de navigation, 4 locales) consomme cet endpoint et est livrée séparément — mêler un contrat d'API et une refonte d'UI dans une même revue rendrait les deux plus difficiles à relire.

## Note de conservation 2026-10-28 — remise au format Pint des 16 fichiers de routes (refs #7959)

**Aucun scenario API modifie ; aucun contrat ne change.**

Le merge de #8973 a introduit `App\Support\Routing\ModuleRoutes` au-dessus des imports `App\Modules\*` dans 16 fichiers `api/routes/modules/*.php`, et laisse l'indentation des corps de closure a leur ancien niveau dans 5 d'entre eux. `pint --test` signalait **17 fichiers, 16 style issues**, donc `Backend Quality` — check requis au merge — echouait sur tout commit de `main`.

Correction **purement mecanique**, verifiee plutot que supposee : `git diff -w` ne montre que des deplacements de `use` et de l'indentation (18 insertions / 18 suppressions, toutes sur des lignes `use`). Aucun ordre de route, de middleware ou de prefixe n'a bouge : `php artisan route:list --path=api/v1` charge **2 400 routes** sans erreur, et `pint --test routes/modules/` passe sur **41 fichiers**.

### Verification automatique

- `php -l` sur les 16 fichiers → OK
- `php artisan route:list --path=api/v1` → 2 400 routes, 0 erreur
- `./vendor/bin/pint --test routes/modules/` → **PASS** (41 fichiers)

### Scenarios de recette

Les scenarios existants restent valides tels quels : le perimetre des routes, les piles de middlewares et les prefixes sont identiques. Un appel `GET /api/v1/absences` avec un jeton valide se comporte exactement comme avant ce lot.

## 2026-11-07 — IAM : sélection explicite du contexte tenant (#9092)

**Contrat concerné** : `GET /v1/auth/contexts` (nouveau) et `POST /v1/auth/context` (nouveau) — une personne membre de plusieurs entreprises choisit **explicitement** celle dans laquelle elle agit.

**Le défaut corrigé** — `AuthService::findEmployeeInTenantSchemas()` parcourait les schémas tenant et retournait le **premier** employé dont l'e-mail correspondait, dans l'ordre de `public.companies` : une personne membre de deux entreprises obtenait un contexte **arbitraire**, et c'est l'ordre alphabétique des schémas qui décidait de ses permissions. Aucun endpoint ne permettait de choisir — constat verrouillé par `test_there_is_no_endpoint_to_select_a_tenant_context`.

**Contrat** — `GET /v1/auth/contexts` rend les entreprises de la personne (`company_id`, `company_name`, `role`, `manager_role`, `permissions`) ; `POST /v1/auth/context {company_id}` réémet un jeton Sanctum **borné** à l'entreprise choisie, avec les **mêmes** abilities qu'au login (`tenant_schema:`, `tenant_company:`, `tenant_employee:`) — la sélection ne fait que les reborner, elle n'élargit rien.

**Sécurité** — l'appartenance est vérifiée **avant** toute réémission : une entreprise à laquelle la personne n'appartient pas rend **403 `TENANT_CONTEXT_FORBIDDEN`**, jamais un jeton. Aucune modification de guard ni de middleware ; les contrats existants sont inchangés (l'app mobile qui n'appelle pas ces routes n'est pas impactée).

**Résolution** — `public.user_employee_links` d'abord (source de vérité), repli par balayage **exhaustif et trié** des schémas tenant pour les personnes sans ligne `users` : le repli est **déterministe**, ce que le comportement d'origine n'était pas.

- Scénarios à vérifier : **liste** — une personne de deux entreprises voit les deux, triées par nom ; **sélection** — `POST /v1/auth/context` avec l'entreprise B rend un jeton dont les abilities portent le schéma de B ; **escalade refusée** — `POST /v1/auth/context` avec une entreprise à laquelle la personne n'appartient pas rend **403**, sans jeton ; **isolation** — le jeton réémis n'ouvre que le tenant choisi.
- Couverture : `api/tests/Feature/Auth/TenantContextSelectionTest.php` — **5 tests, 23 assertions**, sur **deux schémas tenant réels** (le harnais `CreatesMvpSchema` est mono-schéma et ne peut pas représenter deux appartenances). `phpstan` niveau 8 : 0 erreur ; `pint` : clean ; `redocly lint` : valide ; couverture des routes : **0 nouvelle non couverte**.

## 2026-11-07 — IAM : rôles personnalisés de tenant avec plafond de délégation (#9095)

**Contrat concerné** : `GET|POST /v1/company/roles` et `PUT|DELETE /v1/company/roles/{role}` (nouveaux) — un `principal` compose un rôle nommé (« Caissier », « Chef de rang ») à partir du registre **fermé** `DelegablePermission`.

**Le constat** — il n'existe **aucune** table `roles`/`permissions` : les rôles sont des enums figés (`employees.role`, `employees.manager_role`, `PlatformRole`). Un admin de tenant ne pouvait pas créer un rôle sur mesure sans une migration qui étend un `CHECK`. Ce n'est pas une faille (fail-closed), c'est une **limite produit** — constat verrouillé par `test_no_custom_role_table_exists`.

**La règle qui manquait** — `permissions ⊆ capabilities(créateur)`, appliquée à la **création** ET à la **modification**. Tant qu'aucune table de rôles n'existait, le scénario « un rôle personnalisé dépasse les droits de son créateur » était **structurellement impossible** ; dès l'introduction de `role_assignments`, il devient **critique**. Un `rh` ne peut pas fabriquer un rôle portant `is_principal` ni `delegation.manage` — il ne les détient pas. Le refus est **informatif** : **422 `DELEGATION_EXCEEDS_ACTOR`** avec la liste des permissions en excès, et non un 403 générique.

**Registre fermé** — `DelegablePermission` est **dérivé** de `EmployeeResource::capabilities()` (le contrat de session existant) : aucune permission inventée, **aucune introduction de Spatie**, aucun gate existant réécrit. La table `role_assignments` est lue **après** les enums : `effectivePermissions = enumPermissions(role, manager_role) ∪ roleAssignments(active)`.

**Migration additive** — `2026_11_07_000500_9095_create_role_assignments_table.php` (tenant) : `company_id` porte le tenant, **aucune FK vers `public.companies`** (conventions migrations tenant §2.6, même doctrine que `employee_module_grants` #7761) ; `down()` complet. Miroir dans `CreatesMvpSchema` (garde #5443).

- Scénarios à vérifier : **plafond du créateur** — un `rh` tentant d'accorder `is_principal` reçoit **422** + `excess`, et **aucune** ligne n'est créée ; **`delegation.manage`** — un non-principal ne peut pas l'accorder (422) ; **isolation tenant** — un rôle du tenant B n'apparaît pas dans la liste du tenant A et n'est pas modifiable depuis A (**404**) ; **registre fermé** — une permission hors registre est refusée (422) ; **verticale** — un rôle marqué `restaurant` porte sa verticale, et la révocation est **effective à la requête suivante**.
- Couverture : `api/tests/Feature/Auth/CustomRoleDelegationTest.php` — **5 tests, 18 assertions**. `phpstan` niveau 8 : 0 erreur ; `pint` : clean ; `redocly lint` : valide ; couverture des routes : **0 nouvelle non couverte**.

## 2026-11-08 — BC-10 RECRUITMENT : portail public d'offres d'emploi (#9197–#9202)

**Contrats concernés** — le portail public existait mais n'était pas exploitable : pas d'offres agrégées, pas de filtres, pas de consentement, et le flux XML ne portait pas les champs exigés par Google Jobs / Indeed. Ce lot expose le cycle de vie complet côté tenant, une surface plateforme, et l'ingestion d'agrégateurs.

**Surfaces tenant** (auth sanctum + `tenant` + RBAC `RecruitmentPolicy`, rôles manager `principal`/`rh`) : `POST /v1/recruitment/jobs/{jobPosting}/publish`, `…/close`, `…/reopen`, `…/archive` (les deux derniers sont **nouveaux**). Le scope `published()` est le **seul** chemin de lecture du portail : une offre `draft` n'y apparaît jamais.

**Surfaces plateforme** (guard `auth:super_admin_api` + `platform.permission:recruitment.view|manage`, **nouvelles**) : `GET|POST /v1/platform/recruitment/jobs`, `POST …/jobs/{companyId}/{jobPosting}/publish|close`, `GET …/offers`, `GET …/sources`, `PUT|DELETE …/sources/{provider}`, `POST …/sources/{provider}/test|sync|queue-sync`. Un token employé n'a même pas le guard `super_admin_api` → **401**, pas 403.

**Surfaces publiques** (aucune authentification — le tenant est résolu par `{companySlug}`) : `GET /api/v1/public/careers/{companySlug}` (filtres `q`, `location`, `contract_type`, `remote_policy`), `GET …/jobs/{id}`, `POST …/jobs/{id}/apply`, `GET …/feed.xml`.

**La décision structurante** — les offres agrégées vivent dans des tables **publiques** (`job_sources`, `external_job_offers`) : une offre importée n'appartient à aucun tenant. La fusion avec les offres du tenant est faite **explicitement** par `PublicJobCatalog`, rattachée par **PAYS**, jamais par une jointure cross-schéma implicite — c'est ce qui rend l'isolation testable. Une offre dont le pays est inconnu n'est rattachable à **aucune** page tenant (elle reste visible sur la page plateforme) : le repli `country IS NULL` affichait toutes les offres sans pays sur la page de **chaque** entreprise, fuite inter-tenants détectée par un test d'isolation et corrigée dans ce lot.

**Deux bugs de production corrigés** — (1) `mapContractType()` recevait `null` alors que `contract_type` est nullable en base : le flux XML sortait en **500** ; (2) la fuite inter-tenants ci-dessus.

**Honnêteté des états** — `NotWiredJobBoardClient` **dit** qu'un fournisseur n'est pas câblé au lieu de faire semblant ; `test` relaie le verdict du serveur au lieu de promettre un accès non vérifié ; `ImportedOffersView` existe précisément pour rendre visible un connecteur « connecté » qui ne remonte aucune offre.

**Sécurité et RGPD** — consentement obligatoire à la candidature (**422** sans consentement), horodaté, finalité et durée (24 mois) annoncées ; champ piège anti-spam (`website`) à refus silencieux ; rate limiting à deux buckets (`public-careers` lecture, `public-careers-apply` écriture plus stricte) ; secrets de connecteur chiffrés (`credentials_encrypted`) et **jamais** renvoyés ; `raw_payload` jamais exposé par `ExternalJobOfferResource` (liste blanche stricte, verrouillée par un test).

**Gestion d'erreurs** — 404 ressource absente, **409** transition de statut invalide (jamais 500), 422 validation, 401 guard plateforme.

- Scénarios à vérifier : **brouillon invisible** — une offre `draft` renvoie 404 sur le détail public et n'apparaît pas dans le flux XML ; **publication** — `publish` pose `published_at` et rend l'offre visible ; **clôture** — `close` la retire immédiatement du portail et du flux ; **transition invalide** — 409, pas 500 ; **expiration** — une offre dont `closes_at` est passé n'est plus listée ; **isolation** — une offre du tenant B n'apparaît pas sur le portail du tenant A, et une offre agrégée sans pays n'apparaît sur **aucune** page tenant ; **idempotence** — une synchronisation répétée n'importe pas deux fois la même offre (upsert sur `(source_id, external_id)`) ; **offre disparue** — clôturée, pas supprimée ; **panne fournisseur** — connecteur en `error` sans casser le portail ; **consentement** — candidature sans consentement refusée en 422 ; **anti-spam** — bot remplissant le champ piège refusé ; **secrets** — aucun secret de connecteur ni `raw_payload` renvoyé par l'API ; **401 plateforme** — un token employé reçoit 401 sur `/v1/platform/recruitment/*`.
- Couverture : `api/tests/Feature/PublicCareerControllerTest.php` (13), `api/tests/Feature/Platform/PlatformRecruitmentPortalTest.php` (17), `api/tests/Feature/JobPostingLifecycleTest.php` (6), `api/tests/Feature/RecruitmentControllerTest.php` (6) — **42 tests, 135 assertions**. `npx tsc --noEmit` : exit 0 ; `eslint` : exit 0 ; couverture des routes : **0 nouvelle non couverte**.
- **Hors périmètre de ce lot** : le câblage des fournisseurs réels (Indeed, LinkedIn, Glassdoor, Adzuna, Jooble) exige des accréditations partenaires — le registre et l'interface sont en place, seul `custom_feed` (flux XML/RSS) est fonctionnel de bout en bout ; la purge RGPD automatique à 24 mois (durée annoncée et stockée, tâche planifiée non écrite) ; le scan antivirus des CV (type et taille validés, pas le contenu).

## 2026-11-08 — BC-17 RETAIL : POS tablette, RBAC vendeur, remboursement et rapports (#9207–#9215)

**Contrats concernés** — le POS Retail existait mais un vendeur ne pouvait pas tenir la caisse : toutes les écritures exigeaient `principal`/`rh`, la verticale n'avait aucun rapport de vente, et une vente ne pouvait qu'être annulée — jamais remboursée (le stock revenait, l'argent restait encaissé).

**Surfaces nouvelles** (auth sanctum + `tenant` + `module.retail` + Gate dédiée) : `POST /v1/retail/pos/orders/{order}/refund` (Gate `retail.orders`), `GET|POST /v1/retail/pos/sessions/{session}/cash-movements` (Gate `retail.pos`), `GET /v1/retail/reports/{sales,top-products,sessions,stock-valuation}` (Gate `retail.reports`).

**Le RBAC est le vrai correctif** — les capacités `retail.pos`, `retail.orders`, `retail.catalog`, `retail.stock`, `retail.settings`, `retail.reports` étaient **déclaratives** : aucune policy ne les consommait. Elles sont désormais définies dans `AuthServiceProvider` depuis une source unique (`RetailPermissions::can()`, **fail-closed** : un rôle inconnu n'obtient rien) et branchées sur `retail_location` (sous-rôle vendeur/caissier borné à SES boutiques assignées).

**Remboursement** — total ou partiel, motif **obligatoire**, cumul borné par le total réellement encaissé (422 au-delà), `method` restreint à `cash|card|mobile` (`online` passe par le remboursement marketplace #7812), `idempotency_key` pour éviter un double remboursement sur retry. `restock_lines` remet les articles rendus en stock via des mouvements `return` (jamais d'écriture directe des quantités).

**Tiroir-caisse** — `in` / `out` / `drop` avec motif obligatoire ; l'attendu de clôture intègre les mouvements, donc un prélèvement pour la banque ne ressemble plus à un manquant.

**Rapports** — agrégations **serveur**, bornées par `company_id` et emplacement ; `?format=csv` exporte (en-têtes dérivés des lignes, `json_encode` des valeurs non scalaires, jamais de `false` dans une cellule).

- Scénarios à vérifier : **vendeur** — un caissier assigné à une boutique ouvre une session, encaisse, rembourse et consulte SES rapports sans recevoir les permissions RH/paie ; **fail-closed** — un rôle inconnu est refusé sur les six Gates ; **isolation boutiques** — un vendeur de la boutique A ne voit ni ne rembourse une commande de la boutique B (404) ; **remboursement** — motif absent → 422, cumul > total encaissé → 422, rejeu avec la même `idempotency_key` → une seule ligne ; **remise en stock** — `restock_lines` produit des mouvements `return`, stock jamais négatif ; **tiroir-caisse** — `drop` réduit l'attendu de clôture, motif absent → 422 ; **rapports** — `from`/`to` bornent la période, `limit` borné à 100, `format=csv` renvoie `text/csv` avec `Content-Disposition`.
- Couverture : `api/tests/Feature/Retail/RetailPosRbacAndReportsTest.php` (RBAC des six Gates, isolation multi-boutiques, remboursement idempotent et borné, mouvements de caisse, les quatre rapports JSON + CSV). Migrations miroir dans `CreatesMvpSchema` (`retail_pos_refunds`, `retail_cash_movements`). Apps tablette `leopardo_pos_restaurant` / `leopardo_pos_retail` : file d'attente hors-ligne idempotente (`Hive`), `flutter analyze` et `flutter test` verts. Couverture des routes : **0 nouvelle non couverte** (`api/openapi.yaml` documente les 7 opérations).
- **Hors périmètre de ce lot** : synchronisation temps réel multi-caisses, impression matérielle (le ticket reste un PDF), et téléversement d'un certificat de caisse pour les fiscalisations locales.

## 2026-11-09 — BC-40 LIBRARY : progression de lecture, lecteur EPUB, recherche sémantique et administration (#9239–#9242)

**Contrats concernés** — la bibliothèque du tenant exposait déjà création, édition, upload et workflow éditorial, mais **aucune interface** : un administrateur devait appeler l'API à la main, et la progression de lecture ne survivait pas au changement d'appareil.

**Surfaces nouvelles** (auth Sanctum + middleware `tenant` + `ModuleRoutes::tenantModule`) : `GET /api/v1/library/progress` (liste des progressions de l'utilisateur courant), `GET|PUT|DELETE /api/v1/library/progress/{slug}` (lire, enregistrer, réinitialiser la position de lecture d'une ressource).

**Décisions** — la progression est **scopée utilisateur + ressource** : un utilisateur ne voit jamais celle d'un autre, et l'isolation tenant est appliquée par le middleware (aucune requête ne peut franchir `company_id`). Le `PUT` est **idempotent** (un même appel réécrit la position courante, pas d'accumulation de lignes). Côté web, le repli hors ligne est **silencieux** : `localStorage` prend le relais quand l'API est injoignable, puis la synchronisation reprend au retour du réseau — aucune perte d'action, aucun doublon.

**Recherche sémantique** — `LibrarySemanticScorer` + `LibrarySearchService` : le score est **borné au catalogue public** (`company_id` NULL, ressources publiées). Un brouillon de tenant n'entre jamais dans le corpus, donc aucune fuite de contenu non publié par le classement.

**Lecteur EPUB** — `epubjs` est chargé en **import dynamique** : le bundle des routes publiques ne paie pas la dépendance. L'override `@xmldom/xmldom` → `^0.8.10` corrige la CVE transitive (injection XML via sérialisation CDATA, récursion non contrôlée).

**Administration** — écran `(dashboard)/library-admin` : liste avec statut et présence de fichier, formulaire de création/édition, upload multipart (le `Content-Type` n'est jamais posé à la main, la frontière serait cassée) et les trois transitions brouillon → publié → archivé. Le RBAC est vérifié **côté serveur** (`LibraryResourcePolicy`, miroir exact dans la navigation) : masquer un bouton ne protège rien, un 403 est affiché tel quel.

- Scénarios à vérifier : **progression** — un utilisateur enregistre sa position, la retrouve sur un second appareil, et ne voit jamais celle d'un collègue ; **isolation tenant** — un utilisateur du tenant A reçoit 404 sur une ressource du tenant B ; **idempotence** — deux `PUT` successifs sur le même slug laissent une seule ligne ; **hors ligne** — la position est conservée localement puis synchronisée au retour du réseau ; **recherche** — un brouillon n'apparaît jamais dans les résultats, même avec un terme exact de son titre ; **administration** — un rôle non autorisé reçoit 403 sur création/édition/publication, et l'upload d'un fichier non conforme est refusé sur le **contenu réel**, pas l'extension.
- Couverture : `api/tests/Unit/Library/LibrarySemanticScorerTest.php` (14 tests, 24 assertions) ; Jest front `src/modules/library/**` + `src/lib/__tests__/library-admin-api.test.ts` (**119 tests**) ; `npx tsc --noEmit` : exit 0 ; `eslint --max-warnings 0` : exit 0 ; couverture des routes : **0 nouvelle non couverte** (`api/openapi.yaml` documente les 4 opérations de progression).
- **Hors périmètre de ce lot** : paiement à l'unité (BC-38) et vente en gros (BC-17) — arbitrage produit requis (passerelle, TVA, facturation) ; interface d'administration des licences et des ayants droit.

## 2026-11-09 — BC-17 STOCK multi-tenant : transferts, coût moyen, idempotence et mobile optionnel (#9268–#9275)

**Contrats concernés** — la gestion de stock était correctement architecturée (point d'écriture unique, transaction + `SELECT … FOR UPDATE`, stock jamais négatif, journal immuable) mais trois garanties métier manquaient côté Retail, et le mobile n'existait pas du tout.

**Surfaces nouvelles** (auth sanctum + `tenant` + `module.retail` + Gate `retail.stock`) : `POST /v1/retail/stock/transfers` — crée les deux mouvements `transfer_out` puis `transfer_in` dans **une seule** transaction, liés par le même `reference_id` (l'id du transfert). Un stock source insuffisant annule tout (422) : jamais de sortie sans entrée.

**Transferts atomiques (#9268)** — `transfer_in`/`transfer_out` existaient dans l'enum `RetailStockReasonCode` depuis #7673 sans qu'aucun service ne les produise : un commerçant multi-emplacements devait saisir deux ajustements manuels non liés, donc un transfert pouvait rester « à moitié fait » sans que rien ne le signale. La table `retail_stock_transfers` porte désormais l'objet métier.

**Coût moyen pondéré (#9269)** — `avg_cost_minor` était déclaré depuis #7673 et **jamais écrit** : la valorisation utilisait le coût catalogue courant, si bien qu'une hausse de prix fournisseur réécrivait rétroactivement la valeur du stock détenu. Le CMP est maintenant maintenu à chaque entrée.

**Idempotence (#9270)** — un rejeu de la file offline doublait la quantité. Une clé d'idempotence sur le mouvement rend le rejeu sans effet.

**Mobile = option, jamais obligation (#9272–#9275)** — socle partagé `leopardo_core` (modèles + repository), écran stock du gérant restaurant, onglet stock de la caisse tablette Retail. La règle est **vérifiée automatiquement** : `check-mobile-stock-parity.sh` échoue si un endpoint mobile de stock n'a pas de surface web documentée. Pharmacie et carburant restent volontairement web-only.

- Scénarios à vérifier : **transfert** — un transfert crée exactement deux mouvements partageant le même `reference_id`, les deux niveaux sont à jour ; **stock source insuffisant** — 422 et **aucun** mouvement écrit (pas de sortie orpheline) ; **isolation** — un transfert du tenant B est invisible et inopérant pour le tenant A ; **coût moyen** — une réception à un prix supérieur met à jour `avg_cost_minor` sans réécrire la valeur du stock déjà détenu ; **idempotence** — rejouer le même mouvement avec la même clé ne double pas la quantité ; **stock jamais négatif** — une sortie supérieure au disponible est refusée ; **parité mobile** — chaque endpoint de stock exposé au mobile a une surface web documentée.
- Couverture : `api/tests/Feature/Retail/RetailStockTransferTest.php`, `RetailStockAverageCostTest.php`, `RetailStockIdempotencyTest.php` ; `front/mobile_apps/leopardo_core/test/models/stock_models_test.dart`. Migration miroir dans `CreatesMvpSchema` (`retail_stock_transfers`). Couverture des routes : **0 nouvelle non couverte** (`api/openapi.yaml` documente `POST /retail/stock/transfers`).
- **Hors périmètre de ce lot** : réservation de stock sur commande en attente, écran stock mobile pharmacie (lots FEFO) et carburant (jauge/rapprochement) — ces deux verticales restent web-only par choix.

Note 2026-12-06 (PR #10328, mission consolidation) : **consolidation verticale Événements** — aucune route nouvelle ni renommée ; les routes `api/routes/modules/events.php` et les contrôleurs `App\Modules\Events\Http\Controllers\*` sont déjà couverts par `api/tests/Feature/Events/*`. Pint + PHPStan corrigés sur `Event.php`, `TicketSigner.php`, `bootstrap/providers.php`, `tests/Support/PdfTextExtractor.php`. Couverture des routes : **0 nouvelle non couverte**.
Note 2026-12-16 (PR #10568, issue #10569, BC VERINOX) : **préférence client pour les e-mails de réponse support** — ajout de `GET|PATCH /api/v1/verinox/notification-preferences`, exposé au portail client via BFF authentifié.
- **Contrat** : préférence individuelle `support_email_enabled`, active par défaut ; la désactivation coupe uniquement l'e-mail et conserve la notification in-app. Les modifications sont auditées et la préférence figure dans l'export personnel Verinox.
- **Scénarios à vérifier** : accès authentifié seulement, valeur par défaut, mise à jour booléenne et audit, aucun e-mail après opt-out avec notification in-app conservée, non-envoi à l'adresse non vérifiée, export JSON incluant la préférence.
- **Limites annoncées** : aucun canal WhatsApp n'est activé par cette tranche.

Note 2026-12-24 (issue #10702, PR #10733, BC VERINOX) : **contrat de lecture du workspace client** — `GET /api/v1/verinox/customer-accounts/{account}/workspace` exige Sanctum et une adhésion `owner` active à un compte actif. Les réponses 404 d’un compte inaccessible (autre utilisateur, rôle membre, adhésion inactive, compte suspendu ou inconnu) sont uniformes; le lecteur fournisseur n’est pas appelé avant autorisation. Les listes de champs service, mailbox et facture sont fermées par les DTO; le défaut de production renvoie des sections vides indisponibles jusqu’à configuration des fournisseurs.
- **Scénarios** : propriétaire autorisé; refus uniforme et zéro appel fournisseur pour chaque cas non autorisé; données fournisseur limitées aux champs publics; fournisseur absent ⇒ sections `unavailable` sans données fictives; exception fournisseur ⇒ 503 générique sans secret; champ `password` ⇒ rejet; le mobile refuse des éléments dans une section indisponible.
- **Couverture** : scénarios API ajoutés à `api/tests/Feature/VerinoxCommerce/VerinoxCustomerAccountIsolationTest.php`; contrat mobile dans `front/mobile_apps/verinox_customer/test/widget_test.dart`; route et schémas dans `api/openapi.yaml`. Les résultats des checks et le SHA exact sont à confirmer depuis la PR après la fin des jobs. Aucun fournisseur réel, paiement, téléchargement de facture ou déploiement n’est couvert.
