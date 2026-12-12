# ADR-0041 — Séparer les comptes clients Verinox des tenants employeur

- **Statut :** Acceptée pour le socle Verinox
- **Date :** 2026-12-12
- **Contexte :** reconstruction de Verinox dans Leopardo

## Contexte

Verinox vend des domaines, de l’hébergement, des serveurs et du support. Les
clients de ces services peuvent être des particuliers ou des organisations
externes; ils ne sont pas nécessairement une société employeuse provisionnée
dans le BC-02 Tenant. Réutiliser un `company_id` comme autorité d’accès Verinox
lierait deux identités métier différentes et pourrait ouvrir les ressources
d’une autre société ou empêcher un particulier d’accéder à ses services.

## Décision

1. L’identité de connexion réutilise le compte public Leopardo (`user_api`).
2. BC-45 possède un `VerinoxCustomerAccount` et ses membres, liés à un `User` par
   une appartenance explicite, active ou suspendue. Cette relation n’est pas une
   appartenance employé et ne crée pas automatiquement de tenant BC-02.
3. Toute lecture Verinox vérifie, côté serveur, l’identité courante, l’état actif
   du compte et l’appartenance active. Un UUID reçu du navigateur ne vaut jamais
   autorisation. Les lectures d’une ressource inconnue et non autorisée
   retournent la même réponse 404.
4. Une future ressource d’hébergement peut référencer le compte Verinox et, si
   elle doit aussi utiliser le plan de données multi-tenant de Leopardo, un
   tenant explicitement provisionné. La liaison est créée par un cas d’usage
   audité avec invariants et compensation; jamais par égalité implicite d’ID.
5. L’annuaire opérateur des comptes est disponible en lecture seule derrière la
   permission `verinox.accounts.view` et le middleware `platform.mfa`; chaque
   consultation est inscrite au journal d’audit. Toute mutation des comptes ou
   des membres reste bloquée jusqu’à la définition des permissions dédiées, de
   la vérification MFA et des
   parcours audités d’invitation/révocation.

## Conséquences

- Les endpoints `GET /api/v1/verinox/customer-accounts` et
  `GET /api/v1/verinox/customer-accounts/{uuid}` renvoient uniquement les
  comptes actifs auxquels l’utilisateur authentifié a une appartenance active.
- Le portail ne reçoit pas de jeton Bearer en JavaScript; le BFF conserve le
  jeton dans un cookie `HttpOnly`, `Secure` en production, `SameSite=Strict`.
- Les commandes, domaines, factures et ressources techniques ne sont pas
  accessibles tant que leurs BC propriétaires n’exposent pas leurs contrats
  autorisés et leurs tests d’isolation.
- Le test PostgreSQL de cette frontière nécessite le service configuré par la
  suite API; il ne peut pas être remplacé par un test de structure des modèles.

\n
