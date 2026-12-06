# 🇦🇪 Référentiel de conformité paie — Émirats arabes unis (AE)

> **Expansion internationale (#10296)** — référentiel légal du moteur de paie émirati.
> ⚠️ **NON VALIDÉ par un expert local.** Statut `pilot`. Voir
> `docs/payroll/INTERNATIONAL_EXPANSION.md` §3 pour le coût de la validation.
> Code : `UnitedArabEmiratesPayrollRules`.

## Statut

| Règle | État | Référence | Confiance |
|---|---|---|---|
| Impôt sur le revenu des personnes physiques | ✅ aucun | Aucun PIT fédéral aux EAU | `pilot` |
| GOSI — expatrié (accidents du travail) | ✅ implémentée | Federal Decree-Law 57/2023 | `pilot` |
| GOSI — ressortissant GCC | ⚠️ non modélisée | Régimes par émirat (Abu Dhabi / Dubaï) | — |
| Indemnité de fin de service (gratuity) | ✅ implémentée | Federal Decree-Law 33/2021 art. 51 | `pilot` |
| WPS (Wages Protection System) | ❌ **non modélisée** | Résolution ministérielle 340/2022 | — |
| Salaire minimum | ✅ aucun | Pas de minimum fédéral | `pilot` |

## 1. Impôt sur le revenu

**Aucun impôt fédéral sur le revenu des personnes physiques.** Le moteur
retourne 0 pour tout niveau de salaire. C'est correct et vérifié par
`InternationalPayrollRulesTest::test_gulf_countries_have_no_personal_income_tax`.

## 2. GOSI — cotisations sociales

| Population | Salarié | Employeur | Base |
|---|---:|---:|---|
| Expatrié | 0 % | **2,5 %** (accidents du travail) | Salaire de base |
| Ressortissant GCC | 5,5 % | 12,5 % | Plafonné (non modélisé) |

Le moteur implémente le régime **expatrié** uniquement — c'est la population
majoritaire de la main-d'œuvre émiratie. Le régime GCC n'est pas modélisé :
un salarié ressortissant du Conseil de coopération du Golfe serait sous-coté.

## 3. Indemnité de fin de service (gratuity)

Federal Decree-Law 33/2021, art. 51 : **21 jours de salaire par année** pour les
cinq premières années, **30 jours par année** au-delà, plafonné à deux ans de
salaire total. Le moteur exprime cela en mois : 0,7 mois/an puis 1,0 mois/an.

## 4. Ce qui n'est pas modélisé — et pourquoi c'est bloquant

**Le WPS (Wages Protection System).** Depuis 2022, tout employeur doit verser les
salaires via un établissement financier agréé et transmettre un fichier de
salaire conforme (SIF). Un éditeur qui calcule la paie mais ne produit pas ce
fichier **ne remplace pas le concurrent local** — il le complète. C'est le
premier chantier à ouvrir avant toute vente aux EAU.

## 5. Procédure de mise à jour

Toute évolution des taux GOSI ou du droit du travail doit : (1) être sourcée
(textes fédéraux), (2) être implémentée dans `UnitedArabEmiratesPayrollRules`,
(3) être couverte par un golden test, (4) rester en `pilot` jusqu'à validation
par un expert local, (5) renseigner `verificationDate()`.
