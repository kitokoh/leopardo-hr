# ADR-GTM-003 — Offre des marques verticales indépendantes

**Date :** 2026-12-19  
**Statut :** Politique cible décidée par délégation du propriétaire; activation de la facturation bloquée jusqu’aux critères de lancement ci-dessous.  
**Périmètre :** abonnement professionnel aux produits verticaux sous leurs marques propres. Cette décision ne fixe ni le prix payé par les consommateurs aux commerçants, ni le tarif des offres Verinox.

## Contexte

La gamme comporte huit vitrines et applications verticales (Zeat, Tijaroq,
Rouvana, Daryli, Gvoyage, Pharmax, Rimaya et Khedma), ainsi qu’un portail
grand public. Les utilisateurs finaux y découvrent des services; le
professionnel qui les publie reste le client de Leopardo et paie son accès
métier séparément.

L’offre Leopardo existante reste celle de l’ADR-GTM-001 : cycle entreprise avec
pilote payant de douze semaines, et essai self-serve secondaire. Elle vise un
acheteur, un contrat et un coût d’accompagnement différents. Appliquer une
année gratuite à ce contrat entreprise effacerait le pilote payant et son
budget de service.

Le code de facturation expose actuellement des prix mensuels et annuels; aucun
forfait à vie n’existe. Bien que les plans puissent stocker jusqu’à 365 jours
d’essai, le checkout Stripe force `trial_period_days` à zéro. La gratuité de
douze mois suivie d’une facturation n’est donc pas réellement offerte par le
parcours actuel.

## Décision

1. **Accès grand public : gratuit.** Installer l’application, parcourir les
   offres publiées et contacter un professionnel ne crée pas d’abonnement
   grand public à Leopardo. Le consommateur paie uniquement le service acheté
   au professionnel, via le moyen de paiement de ce professionnel.
2. **Abonnement des nouveaux tenants des marques verticales : première année
   offerte**, puis choix explicite d’un renouvellement annuel pour continuer
   d’utiliser le service hébergé. La gratuité s’applique à la licence produit,
   pas aux frais optionnels de migration, de matériel, de SMS, d’envoi
   WhatsApp, de stockage ou de prestations humaines.
3. **Licence à vie : uniquement auto-hébergée.** Elle donne un droit
   d’utilisation perpétuel à la version achetée, sur l’infrastructure du
   client. L’hébergement, les fournisseurs externes, l’assistance et les
   mises à jour après la période incluse restent des services distincts. Une
   licence à vie ne sera jamais vendue pour un tenant cloud hébergé par
   Leopardo.
4. **Le contrat entreprise Leopardo reste un pilote payant de douze semaines**
   suivi d’un contrat annuel selon l’ADR-GTM-001. La première année offerte
   des marques verticales ne s’applique pas à cette offre.
5. **Aucun prélèvement automatique à l’issue de l’année gratuite sans accord
   explicite.** Le parcours doit annoncer la date de fin, le montant, la
   périodicité et les conditions avant l’inscription; il doit obtenir et
   conserver le consentement de renouvellement, prévenir avant échéance et
   offrir une résiliation ainsi qu’un export des données.

## Mise en œuvre et garde de lancement

Cette politique ne doit pas être activée en changeant globalement
`TRIAL_DAYS` ou les plans Leopardo. Il faut une offre versionnée par produit
et par tenant, une période promotionnelle traçable, une échéance calculée par
compte, un choix de licence cloud annuelle ou auto-hébergée à vie, et des
événements de facturation idempotents. Les contrôles d’accès doivent passer en
lecture seule après expiration selon une période de grâce définie; le client
doit garder l’accès à l’export.

Le développement du checkout et la publication des tarifs restent bloqués
jusqu’à la validation de :

- prix et devise pour chaque verticale, taxes/KDV, facture et remboursement;
- coût d’exploitation par tenant, quotas inclus et frais externes refacturés;
- durée et contenu exacts de la licence auto-hébergée, des mises à jour et de
  l’assistance incluse;
- capacité contractuelle de chaque PSP à gérer l’année gratuite, les
  renouvellements annuels, les paiements locaux et les remboursements;
- texte contractuel, consentement de renouvellement, préavis et procédure
  d’export/résiliation par pays.

Jusqu’à ce que ces points soient réglés et que le parcours soit testé, les
vitrines ne doivent afficher ni « première année gratuite », ni prix de
renouvellement, ni licence à vie comme une offre achetable. Les vidéos grand
public parlent de découverte et de services publiés; elles ne mélangent pas le
prix de l’abonnement professionnel avec celui payé par un consommateur.

## Vérification de compatibilité actuelle

| Élément | État mesuré | Conséquence |
|---|---|---|
| Plans Leopardo | Mensuel et annuel; `trial_days` peut atteindre 365 | Ne pas changer les plans globaux pour cette nouvelle offre |
| Stripe Checkout | `trial_period_days = 0`; modes `monthly` et `annual` | Parcours promotionnel à construire et à tester avant toute vente |
| Licence auto-hébergée à vie | Aucun mode de paiement ou entitlement dédié | Contrat, checkout ponctuel, activation et fin de support à construire |
| Abonnement Verinox | Checkout Verinox non implémenté | Hors de cette offre; voir le plan Verinox et ses phases commerce |

## Conséquences

- Les identités grand public restent gratuites côté consommateur; le
  professionnel reste l’abonné.
- L’essai de quatorze jours et le pilote entreprise gardent leur périmètre
  actuel.
- La gratuité d’un an devient une offre de lancement claire pour les tenants
  des produits verticaux sans mettre l’infrastructure cloud à vie à perte.
- Le prix final, les limites du plan et les dates de campagne restent à
  configurer après validation des coûts et contrats; aucun montant n’est
  inventé dans le code ou le marketing.

## Références

- [ADR-GTM-001 — stratégie de distribution entreprise](ADR_GTM_001_STRATEGIE_UNIQUE.md)
- [Marques et identités](../DISTRIBUTION/MARQUES_ET_IDENTITES.md)
- [Plan de distribution des vitrines grand public](../DISTRIBUTION/PLAN_DISTRIBUTION_VITRINES_GRAND_PUBLIC.md)
- [ADR-0014 — plans tarifaires actuels](../architecture/adr/0014-plan-pricing-canonical-decisions.md)
- [Plan de développement Verinox](../architecture/VERINOX_DEVELOPMENT_PLAN.md)
