#!/usr/bin/env bash
# Helpers for the VDS API image and rollback identity. Source, do not execute.

release_image_repository() {
  local ref=$1
  if [[ $ref =~ ^(ghcr\.io/[a-z0-9._-]+/[a-z0-9._/-]+)(:[a-zA-Z0-9_][a-zA-Z0-9_.-]{0,127}|@sha256:[0-9a-f]{64})$ ]]; then
    printf '%s\n' "${BASH_REMATCH[1]}"
  else
    echo '::error::Expected an explicit GHCR repository with a tag or sha256 digest.' >&2
    return 1
  fi
}

release_image_is_digest() {
  local ref=$1 repo=$2
  [[ $ref == "$repo"@sha256:* && ${ref#"$repo"@sha256:} =~ ^[0-9a-f]{64}$ ]]
}

release_pull_pinned_image() {
  local ref=$1 repo=$2 output line digest='' pinned
  output=$(docker pull "$ref") || return 1
  printf '%s\n' "$output" >&2
  if release_image_is_digest "$ref" "$repo"; then
    pinned=$ref
  else
    # Use the digest returned by this pull, never re-read the mutable tag.
    while IFS= read -r line; do
      if [[ $line =~ ^Digest:\ (sha256:[0-9a-f]{64})$ ]]; then
        [[ -z $digest || $digest == "${BASH_REMATCH[1]}" ]] || return 1
        digest=${BASH_REMATCH[1]}
      fi
    done <<< "$output"
    [[ -n $digest ]] || {
      echo '::error::Image pull returned no immutable digest; refusing deployment.' >&2
      return 1
    }
    pinned="$repo@$digest"
  fi
  # Verify this exact immutable reference is available before any migration.
  docker image inspect "$pinned" >/dev/null || return 1
  printf '%s\n' "$pinned"
}

release_running_image_digest() {
  local image_id=$1 repo=$2 output line known=''
  [[ $image_id =~ ^sha256:[0-9a-f]{64}$ ]] || return 1
  output=$(docker image inspect --format '{{range .RepoDigests}}{{println .}}{{end}}' "$image_id") || return 1
  while IFS= read -r line; do
    if release_image_is_digest "$line" "$repo"; then
      [[ -z $known || $known == "$line" ]] || return 1
      known=$line
    fi
  done <<< "$output"
  [[ -n $known ]] || return 1
  printf '%s\n' "$known"
}

release_version_is_valid() {
  [[ $1 =~ ^[0-9]+\.[0-9]+\.[0-9]+([-+.][a-zA-Z0-9.-]+)?$ ]]
}

# Output an immutable reference and its original APP_VERSION as TSV. An empty
# result means an initial deployment or no healthy current API. Never resolve
# a legacy marker/tag against the registry: it may have been rewritten.
release_previous_api() {
  # Tests use a disposable project. Production keeps the fixed default.
  local project=${3:-leopardo}
  local base=$1 repo=$2 marker='' marker_version='' output cid health image_id version pinned marker_id=''
  if [[ -r "$base/current/.leopardo-api-image" ]]; then
    marker=$(<"$base/current/.leopardo-api-image")
    output=$(readlink -f "$base/current") || return 1
    marker_version=${output##*/}
    marker_version=${marker_version#v}
  fi

  output=$(docker ps --filter "label=com.docker.compose.project=$project" \
    --filter 'label=com.docker.compose.service=api' --filter 'status=running' --format '{{.ID}}') || return 1
  cid=${output%%$'\n'*}
  health=''
  if [[ -n $cid ]]; then
    health=$(docker inspect --format '{{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' "$cid") || return 1
  fi

  if [[ $health == healthy ]]; then
    image_id=$(docker inspect --format '{{.Image}}' "$cid") || return 1
    version=$(docker inspect --format '{{range .Config.Env}}{{if eq (index (split . "=") 0) "APP_VERSION"}}{{println .}}{{end}}{{end}}' "$cid") || return 1
    [[ $version == APP_VERSION=* ]] && release_version_is_valid "${version#APP_VERSION=}" || return 1
    if release_image_is_digest "$marker" "$repo"; then
      marker_id=$(docker image inspect --format '{{.Id}}' "$marker" 2>/dev/null) || marker_id=''
    fi
    if [[ -n $marker_id && $marker_id == "$image_id" ]]; then
      pinned=$marker
    else
      pinned=$(release_running_image_digest "$image_id" "$repo") || return 1
    fi
    printf '%s\t%s\n' "$pinned" "${version#APP_VERSION=}"
  elif release_image_is_digest "$marker" "$repo" && release_version_is_valid "$marker_version"; then
    printf '%s\t%s\n' "$marker" "$marker_version"
  elif [[ -n $marker || -n $cid ]]; then
    echo '::error::Previous API exists but no trusted rollback digest and version are available.' >&2
    return 1
  fi
}
