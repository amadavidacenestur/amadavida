#!/usr/bin/env bash
set -euo pipefail

fail() {
  printf '::error::%s\n' "$1" >&2
  exit 1
}

[[ "${VPS_HOST:-}" =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ ]] || fail 'VPS_SSH_HOST debe ser un host o una dirección IPv4.'
[[ "${VPS_PORT:-}" =~ ^[1-9][0-9]{0,4}$ && "$VPS_PORT" -le 65535 ]] || fail 'VPS_SSH_PORT debe estar entre 1 y 65535.'
[[ "${VPS_USER:-}" =~ ^[a-z_][a-z0-9_-]*$ ]] || fail 'Falta VPS_SSH_USER o contiene un usuario SSH inválido.'
[[ "${VPS_ROOT:-}" =~ ^(/[a-zA-Z0-9_.-]+)+$ && "$VPS_ROOT/" != */../* && "$VPS_ROOT/" != */./* ]] || fail 'VPS_DEPLOY_PATH debe ser una ruta absoluta sin segmentos relativos ni espacios.'
[[ -n "${VPS_SSH_KEY:-}" ]] || fail 'Falta el secreto VPS_SSH_KEY.'
[[ -n "${VPS_KNOWN_HOSTS:-}" ]] || fail 'Falta el secreto VPS_KNOWN_HOSTS.'

ssh_dir="$(mktemp -d)"
chmod 700 "$ssh_dir"
remote_dir=''
cleanup() {
  if [[ "$remote_dir" =~ ^/tmp/amada-vida\.[a-zA-Z0-9]{8}$ ]]; then
    ssh "${options[@]}" -p "$VPS_PORT" "$target" "rm -rf -- $remote_dir" || true
  fi
  rm -rf -- "$ssh_dir"
}
trap cleanup EXIT
printf '%s\n' "$VPS_SSH_KEY" > "$ssh_dir/deploy_key"
printf '%s\n' "$VPS_KNOWN_HOSTS" > "$ssh_dir/known_hosts"
chmod 600 "$ssh_dir/deploy_key" "$ssh_dir/known_hosts"

target="$VPS_USER@$VPS_HOST"
options=(-i "$ssh_dir/deploy_key" -o BatchMode=yes -o IdentitiesOnly=yes
         -o StrictHostKeyChecking=yes -o UserKnownHostsFile="$ssh_dir/known_hosts"
         -o ConnectTimeout=15)
if [[ "${1:-}" == --check ]]; then
  ssh "${options[@]}" -p "$VPS_PORT" "$target" \
    bash -s -- --check "$VPS_ROOT" < .github/scripts/deploy-platform-testing.sh
  exit
fi

remote_dir="$(ssh "${options[@]}" -p "$VPS_PORT" "$target" 'mktemp -d /tmp/amada-vida.XXXXXXXX')"
[[ "$remote_dir" =~ ^/tmp/amada-vida\.[a-zA-Z0-9]{8}$ ]]
scp "${options[@]}" -P "$VPS_PORT" "$RUNNER_TEMP/amada-vida-platform.tar.gz" "$target:$remote_dir/platform.tar.gz"

release_id="${GITHUB_SHA:0:12}-${GITHUB_RUN_ID}-${GITHUB_RUN_ATTEMPT}"
ssh "${options[@]}" -p "$VPS_PORT" "$target" \
  bash -s -- "$VPS_ROOT" "$release_id" "$remote_dir/platform.tar.gz" < .github/scripts/deploy-platform-testing.sh
