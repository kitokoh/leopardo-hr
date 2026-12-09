#!/usr/bin/env bash
# #4197 / #10452 — garde i18n mobile : interdit les formats de nombres FR codés
# en dur dans les apps (les utilisateurs AR/TR/EN doivent voir leur locale).
#
# Patterns interdits :
#   - NumberFormat.decimalPattern('fr') / ("fr")          → locale forcée FR
#   - NumberFormat.decimalPattern(deviceIntlDateLocale)   → getter de DATE
#     utilisé pour des nombres (utiliser deviceIntlNumberLocale)
#   - <montant>.toStringAsFixed(N)                        → format anglo-saxon
#     sans séparateur de milliers (#10452)
#   - value.toStringAsFixed(N) dans un widget monétaire    → idem (#10452)
#
# Usage :
#   bash dev-hub/tools/check-mobile-number-locale.sh             # vérifie le dépôt
#   bash dev-hub/tools/check-mobile-number-locale.sh --self-test # arbre sain + mutations
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
APPS_SUBDIR='front/mobile_apps'
APP_DIRS='leopardo_employee/lib leopardo_manager/lib leopardo_hr/lib leopardo_core/lib'

# Un nom de montant : `netSalary`, `summary.overtimePay`, `item.remaining`…
MONEY='(net|gross|overtime|base|total)?[A-Za-z_]*(pay|salary|wage|amount|montant|total|advance|remaining|balance|price|cost|prime|bonus|indemn|deduct|revenu|recette)[A-Za-z_]*'
# Un nom de montant peut contenir « total » sans être un montant : on écarte
# explicitement les durées, quantités et ratios (heures, jours, pourcentages).
NOT_MONEY='heure|hour|minute|second|qty|quantity|count|percent|rate|ratio|index|days|weeks|months|years'

# scan <apps_dir> : imprime une ligne par violation, retourne 1 s'il y en a.
scan() {
  local apps="$1"
  local violations=0
  local line dirs='' d

  for d in $APP_DIRS; do
    [ -d "$apps/$d" ] && dirs="$dirs $apps/$d"
  done

  # 1. Locale FR forcée / mauvais getter de date.
  while IFS= read -r line; do
    echo "❌ $line"
    violations=$((violations + 1))
  done < <(grep -rn "decimalPattern('fr')\|decimalPattern(\"fr\")\|decimalPattern(deviceIntlDateLocale)" \
    $dirs 2>/dev/null || true)

  # 2. Montant formaté par `toStringAsFixed` (récepteur nommé).
  while IFS= read -r line; do
    printf '%s' "$line" | grep -qiE "$NOT_MONEY" && continue
    echo "❌ $line  (montant formaté par toStringAsFixed → NumberFormat.decimalPattern(deviceIntlNumberLocale))"
    violations=$((violations + 1))
  done < <(grep -rniE "\.?${MONEY}\.toStringAsFixed\(" $dirs 2>/dev/null || true)

  # 3. `value.toStringAsFixed` dans un widget monétaire (`_MoneyLine`…).
  #    Le champ s'appelle `value` : le nom du récepteur ne dit rien, on suit
  #    donc la CLASSE courante. Un `class` non monétaire réarme le drapeau,
  #    ce qui laisse passer les `value.toStringAsFixed` de quantités (stock).
  while IFS= read -r line; do
    echo "❌ $line  (montant d'un widget monétaire formaté par toStringAsFixed → NumberFormat.decimalPattern(deviceIntlNumberLocale))"
    violations=$((violations + 1))
  done < <(find $dirs -name '*.dart' -print0 2>/dev/null \
    | xargs -0 awk '
        FNR == 1 { money = 0 }
        /^[[:space:]]*(abstract[[:space:]]+)?class[[:space:]]/ {
          money = ($0 ~ /class[[:space:]]+_?(Money|Amount|Montant|Price|Cost|Salary|Pay|Balance|Total)/)
        }
        money && /value\.toStringAsFixed\(/ { print FILENAME ":" FNR ": " $0 }
      ' 2>/dev/null || true)

  [ "$violations" -eq 0 ]
}

# ── Auto-test : une garde n'existe que si on l'a vue ROUGE ──────────────────
self_test() {
  local tmp apps
  tmp="$(mktemp -d)"
  # `trap` s'exécute hors de la fonction : on fige le chemin dans une variable
  # globale, sinon `tmp` est « unbound » au retour.
  SELFTEST_TMP="$tmp"
  trap 'rm -rf "${SELFTEST_TMP:-}"' EXIT
  apps="$tmp/$APPS_SUBDIR"
  mkdir -p "$apps/leopardo_hr/lib/features/payrolls/screens" \
           "$apps/leopardo_core/lib/features/attendance/screens" \
           "$apps/leopardo_employee/lib" "$apps/leopardo_manager/lib"

  local hr="$apps/leopardo_hr/lib/features/payrolls/screens/payroll_list_screen.dart"
  local core="$apps/leopardo_core/lib/features/attendance/screens/history_screen.dart"
  local cases=0

  expect_green() {
    cases=$((cases + 1))
    if ! scan "$apps" >/dev/null 2>&1; then
      echo "KO: cas sain signalé en violation ($1)." >&2
      exit 1
    fi
    echo "  ✓ vert : $1"
  }
  expect_red() {
    cases=$((cases + 1))
    if scan "$apps" >/dev/null 2>&1; then
      echo "KO: violation non détectée ($1)." >&2
      exit 1
    fi
    echo "  ✓ rouge : $1"
  }

  # Arbre sain : montant locale-aware + heures en toStringAsFixed (légitime).
  cat > "$hr" <<'DART'
class _MoneyLine extends StatelessWidget {
  final double value;
  Widget build(BuildContext context) {
    return Text(NumberFormat.decimalPattern(deviceIntlNumberLocale).format(value));
  }
}
DART
  cat > "$core" <<'DART'
class HistoryScreen extends StatelessWidget {
  Widget build(BuildContext context) {
    return Text('${totalHeures.toStringAsFixed(1)}h');
  }
}
DART
  expect_green "montant locale-aware + heures en toStringAsFixed"

  # Mutation 1 : locale FR forcée.
  printf "final x = NumberFormat.decimalPattern('fr').format(1);\n" > "$core"
  expect_red "decimalPattern('fr')"

  # Mutation 2 : getter de date utilisé pour un nombre.
  printf "final x = NumberFormat.decimalPattern(deviceIntlDateLocale).format(1);\n" > "$core"
  expect_red "decimalPattern(deviceIntlDateLocale)"

  # Mutation 3 : montant direct en toStringAsFixed.
  printf "final x = netSalary.toStringAsFixed(2);\n" > "$core"
  expect_red "netSalary.toStringAsFixed(2)"

  # Mutation 4 : montant via accès de champ.
  printf "final x = summary.overtimePay.toStringAsFixed(0);\n" > "$core"
  expect_red "summary.overtimePay.toStringAsFixed(0)"

  # Mutation 5 : `value.toStringAsFixed` dans un widget monétaire.
  cat > "$hr" <<'DART'
class _MoneyLine extends StatelessWidget {
  final double value;
  Widget build(BuildContext context) {
    return Text(value.toStringAsFixed(0));
  }
}
DART
  expect_red "value.toStringAsFixed dans _MoneyLine"

  # Mutation 6 : `value.toStringAsFixed` dans un widget NON monétaire → vert.
  #    Le drapeau est réarmé par la déclaration de classe : on repart d'un
  #    fichier neuf pour ne pas hériter de l'état de `_MoneyLine`.
  rm -f "$hr"
  cat > "$core" <<'DART'
class HistoryScreen extends StatelessWidget {
  Widget build(BuildContext context) {
    return Text('${totalHeures.toStringAsFixed(1)}h');
  }
}
DART
  mkdir -p "$apps/leopardo_hr/lib/features/stock"
  cat > "$apps/leopardo_hr/lib/features/stock/stock_screen.dart" <<'DART'
class _StockQuantity extends StatelessWidget {
  final double value;
  Widget build(BuildContext context) {
    return Text(value.toStringAsFixed(0));
  }
}
DART
  expect_green "value.toStringAsFixed dans un widget non monétaire"

  echo "OK: $cases cas (2 verts, 4 rouges)."
}

main() {
  case "${1:-}" in
    --self-test)
      self_test
      ;;
    '')
      if scan "$REPO_ROOT/$APPS_SUBDIR"; then
        echo "✅ Aucun format de nombre FR codé en dur (deviceIntlNumberLocale partout, montants groupés)."
      else
        echo "⛔ violation(s) i18n nombre (locale FR forcée / mauvais getter / montant non groupé)."
        exit 1
      fi
      ;;
    *)
      if scan "$1/$APPS_SUBDIR"; then
        echo "✅ Aucun format de nombre FR codé en dur (deviceIntlNumberLocale partout, montants groupés)."
      else
        echo "⛔ violation(s) i18n nombre (locale FR forcée / mauvais getter / montant non groupé)."
        exit 1
      fi
      ;;
  esac
}

main "$@"
