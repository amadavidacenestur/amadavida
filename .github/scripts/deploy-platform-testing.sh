#!/usr/bin/env bash
set -euo pipefail
umask 027

root="${1:?Falta el directorio de despliegue}"
release_id="${2:?Falta el identificador de versión}"
archive="${3:?Falta el paquete de despliegue}"
domain=amadavida.bvelastegui.dev

[[ "$root" =~ ^(/[a-zA-Z0-9_-]+)+$ ]]
[[ "$release_id" =~ ^[a-f0-9]{12}-[0-9]+-[0-9]+$ ]]
[[ "$archive" =~ ^/tmp/amada-vida\.[a-zA-Z0-9]{8}/platform\.tar\.gz$ ]]

shared="$root/shared"
release="$root/releases/$release_id"
current="$root/current"
next="$root/.current-$release_id"

if [[ ! -s "$shared/.env" || ! -d "$shared/storage" ]]; then
    echo 'Prepara shared/.env y shared/storage antes de desplegar.' >&2
    exit 1
fi

exec 9>"$root/.deploy.lock"
flock -n 9
if [[ -e "$current" && ! -L "$current" ]]; then
    echo 'La ruta current debe ser un enlace simbólico.' >&2
    exit 1
fi
previous="$(readlink "$current" || true)"

mkdir -p "$root/releases"
mkdir "$release"
tar -xzf "$archive" -C "$release" --no-same-owner --no-same-permissions
rm -rf -- "$release/storage"
ln -s "$shared/storage" "$release/storage"
ln -s "$shared/.env" "$release/.env"

cd "$release"
composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader
composer check-platform-reqs --no-dev
php artisan config:cache
php artisan route:cache
php artisan migrate --force

ln -s "$release" "$next"
mv -Tf "$next" "$current"

check_nginx() {
    local -a options=(--fail --silent --show-error --max-time 15
                      --resolve "$domain:443:127.0.0.1"
                      --retry 3 --retry-delay 2 --retry-all-errors)
    local deployed_worker="$release/.worker-check"

    curl "${options[@]}" "https://$domain/up" --output /dev/null || return 1
    curl "${options[@]}" "https://$domain/service-worker.js" --output "$deployed_worker" || return 1
    cmp -s "$deployed_worker" "$release/public/build/service-worker.js"
}

if ! check_nginx; then
    if [[ -n "$previous" ]]; then
        ln -s "$previous" "$next"
        mv -Tf "$next" "$current"
        echo 'Falló la comprobación de Nginx. Se restauró la versión anterior.' >&2
    else
        rm -- "$current"
        echo 'Falló la comprobación de Nginx durante el primer despliegue.' >&2
    fi
    exit 1
fi

rm -- "$release/.worker-check"
php artisan queue:restart
echo "Versión publicada: $release_id"
