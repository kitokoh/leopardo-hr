#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"
# shellcheck source=release-image.sh
source ./release-image.sh

repo=ghcr.io/example/leopardo
new=sha256:$(printf 'a%.0s' {1..64})
old=sha256:$(printf 'b%.0s' {1..64})
fixture_image_id=sha256:$(printf 'c%.0s' {1..64})
tmp=$(mktemp -d)
trap 'rm -rf -- "$tmp"' EXIT
mkdir -p "$tmp/current"
# Git Bash on Windows can copy instead of creating POSIX symlinks.
readlink() {
  [[ "$*" == "-f $tmp/current" ]] || return 1
  printf '%s\n' "$tmp/releases/v4.35.7"
}

fixture=valid
docker() {
  case "$1 $2" in
    'pull '*)
      [[ $fixture != fail_pull ]] || return 1
      [[ $fixture == missing_digest ]] || printf 'Digest: %s\n' "$new"
      ;;
    'ps --filter')
      [[ $3 == "label=com.docker.compose.project=${expected_project:-leopardo}" ]] || return 1
      [[ $fixture == initial ]] || printf 'fake-container\n'
      ;;
    'inspect --format')
      case $3 in
        '{{.Image}}') printf '%s\n' "$fixture_image_id" ;;
        *Config.Env*) printf 'APP_VERSION=4.35.7\n' ;;
        *) printf 'healthy\n' ;;
      esac
      ;;
    'image inspect')
      if [[ $3 != --format ]]; then
        [[ $3 == "$repo@$new" && $fixture != no_image ]]
      elif [[ $4 == *RepoDigests* ]]; then
        [[ $5 == "$fixture_image_id" ]] || return 1
        printf 'ghcr.io/other/leopardo@%s\n%s@%s\n' "$old" "$repo" "$old"
        if [[ $fixture == ambiguous ]]; then printf '%s@%s\n' "$repo" "$new"; fi
      elif [[ $5 == "$repo@$old" ]]; then
        printf '%s\n' "$fixture_image_id"
      elif [[ $5 == "$repo@$new" ]]; then
        printf '%s\n' "$old"
      else
        return 1
      fi
      ;;
    *) return 99 ;;
  esac
}

assert_value() {
  local expected=$1; shift
  local actual
  actual=$("$@") || { printf 'Unexpected failure: %s\n' "$*" >&2; exit 1; }
  [[ $expected == "$actual" ]] || { printf 'Expected <%s>, got <%s>\n' "$expected" "$actual" >&2; exit 1; }
}
assert_rejected() {
  if "$@" >/dev/null 2>&1; then printf 'Unexpected success: %s\n' "$*" >&2; exit 1; fi
}

assert_value "$repo" release_image_repository "$repo:v4.35.8"
assert_value "$repo" release_image_repository "$repo@$new"
assert_rejected release_image_repository 'docker.io/example/foo:latest'
assert_rejected release_image_repository "$repo"
assert_value "$repo@$new" release_pull_pinned_image "$repo:v4.35.8" "$repo"
assert_value "$repo@$new" release_pull_pinned_image "$repo@$new" "$repo"
fixture=missing_digest
assert_rejected release_pull_pinned_image "$repo:v4.35.8" "$repo"
fixture=no_image
assert_rejected release_pull_pinned_image "$repo:v4.35.8" "$repo"
fixture=fail_pull
assert_rejected release_pull_pinned_image "$repo:v4.35.8" "$repo"

previous="$repo@$old"$'\t''4.35.7'
# Ignore a mutable legacy marker. Resolve the actual running image ID.
printf '%s\n' "$repo:v4.35.7" > "$tmp/current/.leopardo-api-image"
fixture=valid
assert_value "$previous" release_previous_api "$tmp" "$repo"
expected_project=leo-drill-fixture
assert_value "$previous" release_previous_api "$tmp" "$repo" "$expected_project"
unset expected_project
fixture=ambiguous
assert_rejected release_previous_api "$tmp" "$repo"
# A same-repository digest marker only disambiguates if it matches the running ID.
printf '%s\n' "$repo@$new" > "$tmp/current/.leopardo-api-image"
assert_rejected release_previous_api "$tmp" "$repo"
printf '%s\n' "$repo@$old" > "$tmp/current/.leopardo-api-image"
assert_value "$previous" release_previous_api "$tmp" "$repo"
fixture=initial
assert_value "$previous" release_previous_api "$tmp" "$repo"
printf '%s\n' "$repo:v4.35.7" > "$tmp/current/.leopardo-api-image"
assert_rejected release_previous_api "$tmp" "$repo"
rm -f -- "$tmp/current/.leopardo-api-image"
assert_value '' release_previous_api "$tmp" "$repo"
printf '%s\n' 'OK: VDS immutable image and rollback provenance fixtures'
