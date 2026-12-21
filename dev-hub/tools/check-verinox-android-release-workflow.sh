#!/usr/bin/env bash
set -euo pipefail

workflow=".github/workflows/verinox-android-release-build.yml"
ci=".github/workflows/mobile-apps-ci.yml"

fail() {
  echo "::error::$*" >&2
  exit 1
}

contains() {
  local file="$1"
  local expected="$2"
  local label="$3"
  grep -Fq -- "$expected" "$file" || fail "$label is missing '$expected' in $file"
}

[[ -f "$workflow" ]] || fail "Verinox Android release workflow is missing."
[[ -f "$ci" ]] || fail "Mobile CI workflow is missing."

contains "$workflow" '  workflow_dispatch:' 'manual-only workflow trigger'
if grep -Eq '^  (push|pull_request|release):' "$workflow"; then
  fail "Verinox signing workflow must remain manual-only."
fi
contains "$workflow" 'flutter build appbundle --release' 'signed Android App Bundle build'
contains "$workflow" '--dart-define="API_BASE_URL=${API_BASE_URL}"' 'explicit API endpoint'
contains "$workflow" 'jarsigner -verify -verbose -certs' 'signed bundle verification'
contains "$workflow" 'actions/upload-artifact@' 'artifact upload'

for secret in \
  VERINOX_ANDROID_KEYSTORE_BASE64 \
  VERINOX_ANDROID_KEYSTORE_PASSWORD \
  VERINOX_ANDROID_KEY_ALIAS \
  VERINOX_ANDROID_KEY_PASSWORD; do
  contains "$workflow" "secrets.${secret}" "release signing secret ${secret}"
  contains "docs/CI_CD_SECRETS.md" "${secret}" "documented signing secret ${secret}"
done

if grep -Eqi 'upload-google-play|Firebase-Distribution' "$workflow"; then
  fail "Verinox artifact workflow must not publish to Play or Firebase."
fi

for app in customer admin; do
  case "$app" in
    customer)
      path="front/mobile_apps/verinox_customer"
      package="com.verinox.verinox_customer"
      ;;
    admin)
      path="front/mobile_apps/verinox_admin"
      package="com.verinox.verinox_admin"
      ;;
  esac

  gradle="${path}/android/app/build.gradle.kts"
  [[ -f "$gradle" ]] || fail "Missing Android Gradle config for Verinox ${app}."
  contains "$workflow" "name: ${app}" "${app} matrix entry"
  contains "$workflow" "project_path: ${path}" "${app} project path"
  contains "$workflow" "package_id: ${package}" "${app} package id"
  contains "$gradle" "applicationId = \"${package}\"" "${app} Gradle application id"
  contains "$gradle" 'verifyReleaseSigning' "${app} release signing guard"
  contains "$gradle" 'dependsOn(verifyReleaseSigning)' "${app} guarded release tasks"
done

contains "$ci" '.github/workflows/verinox-android-release-build.yml' 'mobile CI workflow trigger'
contains "$ci" 'dev-hub/tools/check-verinox-android-release-workflow.sh' 'mobile CI guard trigger'
contains "$ci" 'Validate Verinox Android release workflow' 'mobile CI guard step'

echo "Verinox Android release workflow validation passed."
