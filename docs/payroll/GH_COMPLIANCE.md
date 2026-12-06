# 🇬🇭 Référentiel de conformité paie — Ghana (GH)

> **Expansion internationale (#10296)** — référentiel légal du moteur de paie ghanéen.
> ⚠️ **NON VALIDÉ par un fiscaliste local.** Statut `pilot`. Voir
> `docs/payroll/INTERNATIONAL_EXPANSION.md` §3.
> Code : `GhanaPayrollRules`.

## Statut

| Règle | État | Référence | Confiance |
|---|---|---|---|
| PAYE — barème annuel | ✅ implémentée | Income Tax Act 2015 (Act 896), tel que modifié | `pilot` |
| SSNIT Tier 1 (5,5 % / 13 %) | ✅ implémentée | National Pensions Act 2008 (Act 766) | `pilot` |
| Tier 2 (5 % employeur) | ❌ **non modélisée** | Act 766, régime professionnel privé | — |
| Tier 3 (volontaire) | ❌ non modélisée | Act 766 | — |
| Salaire minimum | ⚠️ non renseigné | National Tripartite Committee | — |

## 1. PAYE — barème annuel

| Tranche annuelle (GHS) | Taux |
|---|---:|
| 0 – 5 880 | 5 % |
| 5 881 – 14 880 | 10 % |
| 14 881 – 31 080 | 17,5 % |
| 31 081 – 55 080 | 25 % |
| 55 081 – 120 000 | 30 % |
| > 120 000 | 35 % |

### Exemple vérifié (golden test)

Brut 10 000 GHS → 120 000/an :
`5 880 × 5 % + 9 000 × 10 % + 16 200 × 17,5 % + 24 000 × 25 % + 64 920 × 30 % = 29 505`
→ **2 458,75/mois**.

## 2. Cotisations sociales

| Cotisation | Salarié | Employeur | Note |
|---|---:|---:|---|
| SSNIT Tier 1 | 5,5 % | 13 % | Régime public obligatoire |
| Tier 2 | — | 5 % | **Non modélisé** — régime professionnel privé |

Le coût employeur total au Ghana est parmi les plus bas au monde (13 % du
salaire de base pour le Tier 1), ce qui en fait un marché d'entrée peu coûteux
pour un employeur — argument commercial à ne pas négliger.

## 3. Ce qui n'est pas modélisé

**Le Tier 2.** C'est le manque le plus sérieux : 5 % du salaire de base versés
à un régime professionnel privé agréé (trustee). Un employeur ghanéen qui ne
verse pas le Tier 2 est en infraction. Le moteur calcule donc un coût employeur
**sous-estimé de 5 points**.

**Le salaire minimum.** Le montant est fixé annuellement par le Comité
tripartite national ; il n'est pas renseigné dans le référentiel.

## 4. Procédure de mise à jour

Source GRA / NPRA → implémentation → golden test → `pilot` jusqu'à validation
experte → `verificationDate()`. Le Tier 2 doit être traité avant toute vente
au Ghana.
