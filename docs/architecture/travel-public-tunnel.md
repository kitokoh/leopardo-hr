# Tunnel d'achat public TravelAgency (TRAVEL-1002, issue #6115)

**Statut : livré (lot 3, PR `feat/travel-batch3-remaining`).**

## Parcours (recette E2E automatisée)

```
Recherche → Réservation multi-passagers → Initiation paiement → Callback signé
→ Confirmation → Émission billet → E-billet PDF (accès par code) → Suivi
```

## Endpoints publics (jeton `X-Travel-Shop-Token`, middleware `travel.public.shop`)

| Étape | Endpoint | Notes |
|---|---|---|
| Recherche | `GET /api/v1/public/travel/shop/trips` | trajets publiés, throttling renforcé `shop-public` (30/min/IP) |
| Détail | `GET /api/v1/public/travel/shop/trips/{trip}` | 404 sûr cross-tenant |
| Réservation | `POST /api/v1/public/travel/shop/bookings` | source `online`, idempotente, contact + consentement |
| Paiement | `POST /api/v1/public/travel/payments/initiate` | contrat de passerelle existant (TRAVEL-408) |
| Callback | `POST /api/v1/travel/payments/callback` | public, HMAC, idempotent (TRAVEL-409) |
| E-billet | `GET /api/v1/public/travel/tickets/{ticket}/pdf?code=` | accès par code de validation, URL signée 30 min |
| Suivi | `GET /api/v1/public/travel/shop/bookings/{reference}?code=` | code de validation requis, données minimisées |

## Sécurité

- Jeton par tenant (hash SHA-256 seul persisté), rotation invalidante.
- Tenant résolu par le jeton ; scope `BelongsToCompany` fail-closed
  (`tenant_scope_required`) — aucune donnée cross-tenant (testé).
- Anti-bot : hook CAPTCHA configurable (`travel.public_shop.captcha_secret`) ;
  le tunnel complet est couvert par le test `TravelPublicTunnelTest`.

## Contrat des tarifs et devises

- Les tarifs sont enregistrés en unités mineures de leur devise, sans
  conversion implicite ni remise à l'échelle. Seules les devises répertoriées
  par `TravelCurrencyPolicy` sont acceptées, avec leur exposant ISO 4217.
- Un trajet ne peut être publié ni réservé que si son ensemble complet de
  tarifs est non vide, positif, connu et exprimé dans une seule devise. Les
  réservations relisent et verrouillent trajet et tarifs dans une transaction ;
  leur montant et leur devise proviennent de ce même instantané verrouillé.
- Chaque jambe d'un aller-retour est une réservation distincte avec son propre
  montant et sa propre devise ; les deux jambes peuvent donc utiliser des
  devises différentes si chacune satisfait le contrat ci-dessus.
- Les tarifs historiques vides, inconnus ou mixtes sont conservés pour examen
  interne mais masqués de la recherche publique et refusés à la publication ou
  à la réservation. Aucun montant ancien n'est corrigé automatiquement.
- Une conversion n'a lieu que sur demande explicite avec un taux valide pour
  la date. Le calcul entier applique les exposants des devises source et cible ;
  un taux absent, invalide ou hors limites fait échouer la demande.
- Les trajets publiés sont immuables côté tarifs. Les modifications de tarifs
  et la publication se sérialisent par verrouillage du trajet parent.

## Note frontend

Le tunnel est livré côté API + recette E2E backend. L'UI dédiée
(Next.js/PWA : recherche → panier → paiement → e-billet) relève du lot
frontend (TRAVEL-601..609/1008) — les contrats exposés ci-dessus sont
stables et testés.
