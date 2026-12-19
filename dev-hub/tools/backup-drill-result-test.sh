#!/usr/bin/env bash
# Exercise only the restore and verification tail, with no database access.
set -euo pipefail
script="$(dirname "$0")/../scripts/backup_drill.sh"
tail_script=$(sed -n '/^pg_restore_rc=0$/,$p' "$script")
[[ -n "$tail_script" ]] || exit 1
check_result() {
  local restore_code=$1 target=$2 expected=$3 rc=0 result
  result=$(
    RESTORE_DB_URL=mock restore_input=mock
    present_tables=(public.example)
    declare -A source_counts=([public.example]=3)
    log() { echo "$*"; }
    pg_restore() { return "$restore_code"; }
    psql() { echo "$target"; }
    source /dev/stdin <<< "$tail_script"
  ) || rc=$?
  [[ $rc == "$expected" ]] || { echo "$result"; exit 1; }
  if [[ $expected == 0 ]]; then
    grep -q 'DRILL PASSED' <<< "$result"
  else
    grep -q 'DRILL FAILED' <<< "$result"
    if grep -q 'DRILL PASSED' <<< "$result"; then exit 1; fi
  fi
}
check_result 0 3 0
check_result 1 3 1
check_result 2 3 1
check_result 0 2 1
check_result 0 NA 1
echo "5 restore scenarios passed"
