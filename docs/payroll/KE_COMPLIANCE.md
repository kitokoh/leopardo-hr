# 🇰🇪 Référentiel de conformité paie — Kenya (KE)

> **Expansion internationale (#10296)** — référentiel légal du moteur de paie kényan.
> ⚠️ **NON VALIDÉ par un fiscaliste local.** Statut `pilot`. Voir
> `docs/payroll/INTERNATIONAL_EXPANSION.md` §3.
> Code : `KenyaPayrollRules`.

## Statut

| Règle | État | Référence | Confiance |
|---|---|---|---|
| PAYE — barème mensuel | ✅ implémentée | Income Tax Act, barème KRA | `pilot` |
| Personal relief | ✅ implémentée | 2 400 KES/mois | `pilot` |
| NSSF | ✅ implémentée (plafonnée) | NSSF Act 2013 | `pilot` |
| SHIF | ✅ implémentée | Social Health Insurance Act 2023 | `pilot` |
| Housing Levy | ✅ implémentée | Affordable Housing Act 2024 | `pilot` |
| NHIF (ancien) | ✅ **remplacé** | Abrogé par le SHIF | — |
| Barème NSSF par tranches | ⚠️ simplifié | NSSF Act 2013, Year 3+ | — |

## 1. PAYE — barème mensuel

| Tranche mensuelle (KES) | Taux |
|---|---:|
| 0 – 24 000 | 10 % |
| 24 001 – 32 333 | 25 % |
| 32 334 – 50 000 | 30 % |
| 50 001 – 66 667 | 32,5 % |
| > 66 667 | 35 % |

**Personal relief** : 2 400 KES/mois, imputée sur l'impôt brut.

### Exemple vérifié (golden test)

Brut 50 000 KES : `24 000 × 10 % + 8 333 × 25 % + 17 667 × 30 % = 9 783,35`,
moins 2 400 de relief → **7 383,35/mois**.

## 2. Cotisations sociales

| Cotisation | Salarié | Employeur | Note |
|---|---:|---:|---|
| NSSF | 6 % | 6 % | Plafonné à 72 000 KES de salaire |
| SHIF | 2,75 % | — | Remplace le NHIF depuis 2024 |
| Housing Levy | 1,5 % | 1,5 % | Affordable Housing Act 2024 |

## 3. Ce qui n'est pas modélisé

**Le barème NSSF par tranches.** Le NSSF Act 2013 prévoit une montée en charge
sur plusieurs années, avec des tranches de revenu et des plafonds distincts.
Le moteur applique un taux unique plafonné — proche du régime cible, mais pas
identique au barème transitoire.

**La transition SHIF.** Le SHIF remplace le NHIF depuis 2024, mais la mise en
œuvre a été contestée en justice et le taux a évolué. Le taux de 2,75 %
implémenté doit être revérifié avant toute vente au Kenya.

## 4. Procédure de mise à jour

Source KRA / NSSF / SHA → implémentation → golden test → `pilot` jusqu'à
validation experte → `verificationDate()`.
