#!/usr/bin/env bash
set -euo pipefail
umask 027

check_only=false
if [[ "${1:-}" == --check ]]; then
    check_only=true
    shift
fi

root="${1:?Falta el directorio de despliegue}"
domain=amadavida.bvelastegui.dev
[[ "$root" =~ ^(/[a-zA-Z0-9_.-]+)+$ && "$root/" != */../* && "$root/" != */./* ]]

shared="$root/shared"
current="$root/current"

fail() {
    printf '%s\n' "$1" >&2
    exit 1
}

for command_name in php composer curl flock tar; do
    command -v "$command_name" >/dev/null || fail "Instala $command_name y agrégalo al PATH del usuario SSH."
done

[[ -d "$root" && -w "$root" ]] || fail 'El usuario SSH necesita permisos de escritura en VPS_DEPLOY_PATH.'
[[ -r "$shared/.env" && -s "$shared/.env" ]] || fail 'Prepara shared/.env y da permiso de lectura al usuario SSH.'
for dir in storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views; do
    if [[ ! -d "$shared/$dir" ]]; then
        (umask 0007; mkdir -p -- "$shared/$dir") ||
            fail "El usuario SSH no pudo crear shared/$dir. Revisa los permisos del directorio compartido."
    fi
    [[ -w "$shared/$dir" ]] || fail "El usuario SSH necesita permisos de escritura en shared/$dir."
done
if [[ -e "$root/releases" && ( ! -d "$root/releases" || ! -w "$root/releases" ) ]]; then
    fail 'El usuario SSH necesita permisos de escritura en releases.'
fi
if [[ -e "$current" && ! -L "$current" ]]; then
    fail 'La ruta current debe ser un enlace simbólico.'
fi

if "$check_only"; then
    php -r 'printf("PHP CLI %s\n", PHP_VERSION);'
    composer --version
    curl --silent --show-error --max-time 15 --resolve "$domain:443:127.0.0.1" \
        "https://$domain/up" --output /dev/null --write-out 'Comprobación TLS local completada (HTTP %{http_code}).\n'
    exit
fi

release_id="${2:?Falta el identificador de versión}"
archive="${3:?Falta el paquete de despliegue}"
[[ "$release_id" =~ ^[a-f0-9]{12}-[0-9]+-[0-9]+$ ]]
[[ "$archive" =~ ^/tmp/amada-vida\.[a-zA-Z0-9]{8}/platform\.tar\.gz$ ]]
release="$root/releases/$release_id"
next="$root/.current-$release_id"

exec 9>"$root/.deploy.lock"
flock -n 9
previous="$(readlink "$current" || true)"

mkdir -p "$root/releases"
mkdir "$release"
tar -xzf "$archive" -C "$release" --no-same-owner --no-same-permissions
rm -rf -- "$release/storage"
ln -s "$shared/storage" "$release/storage"
ln -s "$shared/.env" "$release/.env"

cd "$release"
composer check-platform-reqs --lock --no-dev
composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader
php artisan config:cache
php artisan route:cache
php artisan migrate --force

ln -s "$release" "$next"
mv -Tf "$next" "$current"

printf 'Enlace current activado para la versión %s.\n' "$release_id"

check_nginx() {
    local -a options=(--silent --show-error --max-time 15
                      --resolve "$domain:443:127.0.0.1"
                      --retry 3 --retry-delay 2 --retry-all-errors
                      --write-out '%{http_code}')
    local health_status worker_status
    local deployed_worker="$release/.worker-check"

    health_status="$(curl "${options[@]}" "https://$domain/up" --output /dev/null)" || health_status=000
    worker_status="$(curl "${options[@]}" "https://$domain/service-worker.js" --output "$deployed_worker")" || worker_status=000
    printf 'Nginx local: /up HTTP %s, /service-worker.js HTTP %s.\n' "$health_status" "$worker_status"

    if [[ "$health_status" != 200 ]]; then
        echo 'Revisa la raíz pública de Nginx, try_files y la conexión a PHP-FPM para /up.' >&2
    fi
    if [[ "$worker_status" != 200 ]]; then
        echo 'Revisa que Nginx dirija /service-worker.js a Laravel.' >&2
    elif ! cmp -s "$deployed_worker" "$release/public/build/service-worker.js"; then
        echo 'Nginx sirve un service worker distinto al de la versión activa.' >&2
        return 1
    fi

    [[ "$health_status" == 200 && "$worker_status" == 200 ]]
}

if ! check_nginx; then
    if [[ -n "$previous" ]]; then
        ln -s "$previous" "$next"
        mv -Tf "$next" "$current"
        echo 'Falló la comprobación de Nginx. Se restauró la versión anterior.' >&2
    else
        rm -- "$current"
        echo 'Falló la comprobación de Nginx durante el primer despliegue. Se retiró current y se conservó la versión en releases.' >&2
    fi
    exit 1
fi

rm -- "$release/.worker-check"
php artisan queue:restart
echo "Versión publicada: $release_id"
