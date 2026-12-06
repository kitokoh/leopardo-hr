# 🇸🇦 Référentiel de conformité paie — Arabie saoudite (SA)

> **Expansion internationale (#10296)** — référentiel légal du moteur de paie saoudien.
> ⚠️ **NON VALIDÉ par un expert local.** Statut `pilot`. Voir
> `docs/payroll/INTERNATIONAL_EXPANSION.md` §2 et §3.
> Code : `SaudiArabiaPayrollRules`.

## Statut

| Règle | État | Référence | Confiance |
|---|---|---|---|
| Impôt sur le revenu des personnes physiques | ✅ aucun | Aucun PIT sur les salaires | `pilot` |
| GOSI — expatrié (accidents du travail) | ✅ implémentée | GOSI, régime non-Saoudien | `pilot` |
| GOSI — Saoudien (parts salarié/employeur) | ⚠️ non modélisée | GOSI, régime Saoudien | — |
| Indemnité de fin de service | ✅ implémentée | Labor Law art. 84 | `pilot` |
| Mudad (plateforme de paie) | ❌ **non modélisée** | Mudad, échéance le 10 du mois | — |
| Nitaqat / saudisation | ❌ non modélisée | Ministère des Ressources humaines | — |
| Résidence des données | ❌ **non traitée** | PDPL saoudien | — |

## 1. Impôt sur le revenu

**Aucun impôt sur le revenu des personnes physiques** sur les salaires. Le
moteur retourne 0. Vérifié par `test_gulf_countries_have_no_personal_income_tax`.

## 2. GOSI — cotisations sociales

| Population | Salarié | Employeur | Base |
|---|---:|---:|---|
| Expatrié | 0 % | **2,0 %** (accidents du travail) | Salaire de base |
| Saoudien | 9,75 % | 11,75 % | Plafonné (non modélisé) |

Le moteur implémente le régime **expatrié** uniquement. Le régime saoudien —
qui est le cœur de la politique de saudisation — n'est pas modélisé : c'est un
manque sérieux pour un client saoudien, dont la main-d'œuvre est mixte.

## 3. Indemnité de fin de service

Labor Law art. 84 : **un demi-mois par année** pour les cinq premières années,
**un mois par année** au-delà. Le moteur l'exprime via
`severanceMonthsPerYear()` : 0,5 puis 1,0.

## 4. Ce qui n'est pas modélisé — et pourquoi c'est bloquant

**Mudad.** La plateforme nationale de paie impose le dépôt du fichier de salaire
**avant le 10 du mois suivant**, avec un seuil de conformité de 80 % pour éviter
les sanctions. Un éditeur qui ne produit pas ce fichier n'est pas vendable à une
entreprise saoudienne de plus de quelques salariés.

**La résidence des données.** Le PDPL saoudien impose que les données des
salariés saoudiens soient traitées et stockées **dans le Royaume**, sauf
exemption. Sans hébergement local, le segment est fermé — c'est le prérequis
n°1 identifié dans `INTERNATIONAL_EXPANSION.md` §2.3, avant même la force de
vente.

## 5. Procédure de mise à jour

Idem AE : source légale → implémentation → golden test → `pilot` jusqu'à
validation experte → `verificationDate()`.
