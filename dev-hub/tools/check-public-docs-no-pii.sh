#!/usr/bin/env bash
# Garde #7982 — le dépôt est PUBLIC : aucune donnée nominative dans docs/.
#
# Décision propriétaire tracée ici (2026-10-26, #7982) : **transparence assumée**
# plutôt que dépôt privé. Le contenu commercial (scripts, stratégie, pricing,
# pipeline) reste publié — c'est un choix produit cohérent avec la licence MIT.
#
# Mais « transparence assumée » ne veut PAS dire « publier des personnes ».
# Deux catégories n'ont rien à faire dans un dépôt public, quelle que soit la
# décision commerciale :
#   1. des coordonnées réelles (e-mail, téléphone) dans la documentation ;
#   2. des lignes de CRM nominatives non marquées comme fictives.
#
# Cette garde rend la décision VÉRIFIABLE : elle échoue si un fichier de docs/
# introduit l'une de ces deux choses. Le contenu commercial lui-même n'est PAS
# contrôlé — il est publié volontairement.
#
# #10188 — personas de démonstration : les identifiants des tenants de démo
# (seedés par api/database/seeders/DemoCompanySeeder.php) ne sont pas des
# coordonnées réelles. Ils sont acceptés via une allowlist EXPLICITE et
# VÉRIFIABLE (public-docs-demo-email-domains.txt), avec anti-dérive : chaque
# domaine de l'allowlist doit encore exister dans le seeder, sinon la garde
# échoue. Aucune adresse hors allowlist ne passe.
#
# Usage :
#   bash dev-hub/tools/check-public-docs-no-pii.sh [base-ref]
#     base-ref (défaut origin/main) : seuls les fichiers AJOUTÉS/MODIFIÉS depuis
#     cette ref sont contrôlés, pour ne pas bloquer sur de l'historique.
#   bash dev-hub/tools/check-public-docs-no-pii.sh --self-test
#     prouve que le détecteur crie encore sur une adresse personnelle réelle et
#     se taise sur un persona de démo.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
ALLOWLIST_FILE="$SCRIPT_DIR/public-docs-demo-email-domains.txt"
SEEDER_FILE="$REPO_ROOT/api/database/seeders/DemoCompanySeeder.php"

# Adresses de contact PUBLIQUES du produit et domaines réservés : légitimes.
ALLOWED_EMAIL_RE='@(leopardo-rh\.com|leopardo\.com|example\.(com|org|net)|example\.invalid|localhost)$'
EMAIL_RE='[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}'

# ── Allowlist des domaines de personas de démonstration ──────────────────────
DEMO_DOMAINS=()
if [ -f "$ALLOWLIST_FILE" ]; then
    while IFS= read -r line; do
        line="${line%%#*}"
        line="$(echo "$line" | tr -d '[:space:]' | tr '[:upper:]' '[:lower:]')"
        [ -z "$line" ] && continue
        DEMO_DOMAINS+=("$line")
    done < "$ALLOWLIST_FILE"
fi

# Vrai si l'adresse appartient à un domaine de démo de l'allowlist.
is_demo_persona() {
    local addr="$1" dom
    local addr_dom="${addr##*@}"
    addr_dom="$(echo "$addr_dom" | tr '[:upper:]' '[:lower:]')"
    for dom in "${DEMO_DOMAINS[@]:-}"; do
        [ -z "$dom" ] && continue
        if [ "$addr_dom" = "$dom" ]; then
            return 0
        fi
    done
    return 1
}

# Vrai si l'adresse est une adresse publique/réservée légitime.
is_public_address() {
    echo "$1" | grep -qiE "$ALLOWED_EMAIL_RE"
}

# ── Anti-dérive : chaque domaine de l'allowlist doit exister dans le seeder ──
check_allowlist_drift() {
    local dom rc=0
    if [ ! -f "$SEEDER_FILE" ]; then
        echo "check-public-docs-no-pii: seeder introuvable ($SEEDER_FILE) — anti-dérive impossible." >&2
        return 1
    fi
    for dom in "${DEMO_DOMAINS[@]:-}"; do
        [ -z "$dom" ] && continue
        if ! grep -qF "@$dom" "$SEEDER_FILE"; then
            echo "✗ allowlist : le domaine de démo '$dom' n'apparaît plus dans DemoCompanySeeder.php — entrée périmée (#10188)."
            rc=1
        fi
    done
    return $rc
}

# ── Détecteur : renvoie 0 si l'adresse doit être signalée ────────────────────
should_flag() {
    local addr="$1"
    if is_public_address "$addr"; then
        return 1
    fi
    if is_demo_persona "$addr"; then
        return 1
    fi
    return 0
}

# ── Mode self-test ───────────────────────────────────────────────────────────
if [ "${1:-}" = "--self-test" ]; then
    rc=0
    # 1. Une adresse personnelle réelle DOIT être signalée.
    if should_flag "jean.dupont@gmail.com"; then
        echo "✅ adresse personnelle réelle → signalée"
    else
        echo "✗ self-test : jean.dupont@gmail.com n'a PAS été signalée"
        rc=1
    fi
    # 2. Un persona de démo NE DOIT PAS être signalé.
    if should_flag "ahmed.benali@techcorp-algerie.dz"; then
        echo "✗ self-test : persona de démo techcorp-algerie.dz signalé à tort"
        rc=1
    else
        echo "✅ persona de démo techcorp-algerie.dz → accepté"
    fi
    # 3. Une adresse publique du produit NE DOIT PAS être signalée.
    if should_flag "support@leopardo-rh.com"; then
        echo "✗ self-test : adresse publique support@leopardo-rh.com signalée à tort"
        rc=1
    else
        echo "✅ adresse publique support@leopardo-rh.com → acceptée"
    fi
    # 4. Un domaine proche mais hors allowlist DOIT être signalé (pas de joker).
    if should_flag "x@evil-techcorp-algerie.dz"; then
        echo "✅ domaine proche hors allowlist → signalé"
    else
        echo "✗ self-test : x@evil-techcorp-algerie.dz n'a PAS été signalé"
        rc=1
    fi
    # 5. Anti-dérive : l'allowlist doit être cohérente avec le seeder.
    if check_allowlist_drift; then
        echo "✅ anti-dérive : allowlist cohérente avec DemoCompanySeeder.php"
    else
        rc=1
    fi
    if [ "$rc" -eq 0 ]; then
        echo ""
        echo "── check-public-docs-no-pii --self-test : OK ──"
    else
        echo ""
        echo "── check-public-docs-no-pii --self-test : ÉCHEC ──"
    fi
    exit "$rc"
fi

BASE_REF="${1:-origin/main}"

if ! git rev-parse --verify --quiet "$BASE_REF" >/dev/null; then
    echo "check-public-docs-no-pii: ref '$BASE_REF' introuvable — contrôle de tout docs/." >&2
    BASE_REF=""
fi

if [ -n "$BASE_REF" ]; then
    mapfile -t FILES < <(git diff --name-only --diff-filter=ACMR "$BASE_REF"...HEAD -- 'docs/' || true)
else
    mapfile -t FILES < <(git ls-files 'docs/')
fi

FAIL=0

# Anti-dérive évalué à chaque exécution, même sans fichier docs/ modifié.
if ! check_allowlist_drift; then
    FAIL=1
fi

if [ "${#FILES[@]}" -eq 0 ]; then
    if [ "$FAIL" -ne 0 ]; then
        echo ""
        echo "check-public-docs-no-pii: ÉCHEC — allowlist de démo incohérente (#10188)."
        exit 1
    fi
    echo "check-public-docs-no-pii: aucun fichier docs/ modifié — OK"
    exit 0
fi

# ── 1. Coordonnées réelles dans la documentation ─────────────────────────────
# On n'interdit pas tout e-mail : les adresses de contact PUBLIQUES du produit
# (support@, contact@leopardo-rh.com, noreply@, les adresses d'exemple des
# domaines réservés) et les personas de démonstration de l'allowlist sont
# légitimes. On cible les adresses personnelles.
for f in "${FILES[@]}"; do
    [ -f "$f" ] || continue
    case "$f" in
        *.md|*.txt|*.csv|*.json|*.yml|*.yaml) ;;
        *) continue ;;
    esac

    while IFS= read -r match; do
        [ -z "$match" ] && continue
        addr="${match##*:}"
        if ! should_flag "$addr"; then
            continue
        fi
        echo "✗ $f — adresse e-mail personnelle dans un dépôt public : $addr"
        FAIL=1
    done < <(grep -nEo "$EMAIL_RE" "$f" 2>/dev/null || true)
done

# ── 2. Lignes de CRM nominatives non marquées fictives ───────────────────────
# Un CSV de pipeline doit porter la marque explicite `DONNEES FICTIVES` sur
# chaque ligne de données, sinon un lecteur (ou un prospect nommé) ne peut pas
# distinguer un exemple d'une fuite.
for f in "${FILES[@]}"; do
    case "$f" in
        *vente*CRM*.csv|*CRM*.csv) ;;
        *) continue ;;
    esac
    [ -f "$f" ] || continue

    # 1re ligne = en-tête, on la saute.
    lineno=0
    while IFS= read -r line; do
        lineno=$((lineno + 1))
        [ "$lineno" -eq 1 ] && continue
        [ -z "${line// /}" ] && continue
        if ! echo "$line" | grep -q 'DONNEES FICTIVES'; then
            echo "✗ $f:$lineno — ligne de CRM sans la marque « DONNEES FICTIVES » (#7982)"
            echo "    $line" | cut -c1-160
            FAIL=1
        fi
    done < "$f"
done

if [ "$FAIL" -ne 0 ]; then
    echo ""
    echo "check-public-docs-no-pii: ÉCHEC — le dépôt est public (licence MIT)."
    echo "Décision #7982 : le contenu commercial est publié volontairement, mais"
    echo "aucune coordonnée personnelle ni ligne de CRM nominative ne doit entrer."
    exit 1
fi

echo "check-public-docs-no-pii: OK (${#FILES[@]} fichier(s) docs/ contrôlé(s))"
