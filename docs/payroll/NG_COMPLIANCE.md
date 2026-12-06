# 🇳🇬 Référentiel de conformité paie — Nigeria (NG)

> **Expansion internationale (#10296, corrigé #10303)** — référentiel légal du
> moteur de paie nigérian.
> ⚠️ **NON VALIDÉ par un fiscaliste local.** Statut `pilot`. Voir
> `docs/payroll/INTERNATIONAL_EXPANSION.md` §3.
> Code : `NigeriaPayrollRules`.

## Statut

| Règle | État | Référence | Confiance |
|---|---|---|---|
| PAYE — barème | ✅ implémentée | **Nigeria Tax Act 2025**, en vigueur 2026-01-01 | `pilot` |
| Rent relief (remplace la CRA) | ✅ implémentée | NTA 2025 | `pilot` |
| Consolidated Relief Allowance | ✅ **supprimée** | Abrogée par le NTA 2025 | — |
| Pension 8 % / 10 % | ✅ implémentée | Pension Reform Act 2014 | `pilot` |
| NHF 2,5 % | ✅ implémentée | National Housing Fund Act | `pilot` |
| NSITF 1 % | ✅ implémentée | Employee Compensation Act | `pilot` |
| ITF 1 % | ✅ implémentée | Industrial Training Fund Act | `pilot` |
| PAYE par État | ❌ non modélisée | Administration infranationale | — |
| Seuil d'exonération ITF | ❌ non modélisée | 5+ salariés ou 50 M NGN de CA | — |

## 1. PAYE — Nigeria Tax Act 2025

Le NTA 2025, signé le 26 juin 2025, **abroge le Personal Income Tax Act** et
s'applique à tout traitement de paie depuis le **1er janvier 2026**.

### Barème annuel sur le revenu imposable

| Tranche annuelle (NGN) | Taux |
|---|---:|
| 0 – 800 000 | **0 %** |
| 800 001 – 3 000 000 | 15 % |
| 3 000 001 – 12 000 000 | 18 % |
| 12 000 001 – 25 000 000 | 21 % |
| 25 000 001 – 50 000 000 | 23 % |
| > 50 000 000 | 25 % |

### La CRA est abolie

L'ancien mécanisme `max(200 000 ; 1 % du brut) + 20 % du brut` **n'existe plus**.
Il a été implémenté par erreur dans la première version du référentiel et
corrigé par #10303. Ne jamais le réintroduire.

### Rent relief

Déduction de **20 % du loyer annuel effectivement payé, plafonnée à
500 000 NGN/an**. Elle **n'est pas automatique** : le salarié doit produire son
contrat de bail et ses quittances. Le moteur ne l'applique que si l'employeur la
déclare via `withAnnualRent()` — par défaut, aucun allègement.

### Exemple vérifié (golden test)

Brut mensuel 1 000 000 NGN → 12 000 000/an, sans loyer déclaré :
`800 000 × 0 % + 2 200 000 × 15 % + 9 000 000 × 18 % = 1 950 000` → **162 500/mois**.

Avec un loyer annuel de 3 000 000 NGN (relief plafonnée à 500 000) :
base 11 500 000 → `330 000 + 8 500 000 × 18 % = 1 860 000` → **155 000/mois**.

## 2. Cotisations sociales

| Cotisation | Salarié | Employeur | Note |
|---|---:|---:|---|
| Pension (PRA 2014) | 8 % | 10 % | |
| NHF | 2,5 % | — | Revenu mensuel ≥ 3 000 NGN |
| NSITF | — | 1 % | Accidents du travail |
| ITF | — | 1 % | Au-delà de 5 salariés ou 50 M NGN de CA |

## 3. Ce qui n'est pas modélisé

**L'administration du PAYE par État.** Au Nigeria, le PAYE est collecté par
l'État de résidence du salarié, avec des règles et des portails différents
(Lagos IRS, FCT IRS…). Le moteur calcule un impôt national unique : le montant
est juste, mais le **canal de reversement** ne l'est pas.

**Le seuil d'exonération ITF.** Le moteur applique 1 % à tous les employeurs ;
un employeur de moins de 5 salariés ne devrait pas le payer.

## 4. Procédure de mise à jour

Le Nigeria est le pays où la législation a le plus bougé récemment : toute
modification doit être sourcée sur le NTA 2025 et ses textes d'application,
implémentée, couverte par un golden test, et **revue annuellement** (coût
chiffré dans `INTERNATIONAL_EXPANSION.md` §3.2).
