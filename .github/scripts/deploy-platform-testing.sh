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
releases="$root/releases"
web_group=www-data
release_pattern='^[a-f0-9]{12}-[0-9]+-[0-9]+$'

fail() {
    printf '%s\n' "$1" >&2
    exit 1
}

for command_name in php composer curl flock tar chgrp find; do
    command -v "$command_name" >/dev/null || fail "Instala $command_name y agrégalo al PATH del usuario SSH."
done

read -ra deployment_groups <<< "$(id -Gn)"
if [[ " ${deployment_groups[*]} " != *" $web_group "* ]]; then
    fail "Agrega el usuario SSH ($(id -un)) al grupo $web_group y vuelve a conectar."
fi

[[ -d "$root" && -w "$root" ]] || fail 'El usuario SSH necesita permisos de escritura en VPS_DEPLOY_PATH.'
[[ -r "$shared/.env" && -s "$shared/.env" ]] || fail 'Prepara shared/.env y da permiso de lectura al usuario SSH.'
for dir in storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views; do
    if [[ ! -d "$shared/$dir" ]]; then
        (umask 0007; mkdir -p -- "$shared/$dir") ||
            fail "El usuario SSH no pudo crear shared/$dir. Revisa los permisos del directorio compartido."
    fi
    [[ -w "$shared/$dir" ]] || fail "El usuario SSH necesita permisos de escritura en shared/$dir."
done
if [[ -L "$releases" || ( -e "$releases" && ( ! -d "$releases" || ! -w "$releases" ) ) ]]; then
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
[[ "$release_id" =~ $release_pattern ]]
[[ "$archive" =~ ^/tmp/amada-vida\.[a-zA-Z0-9]{8}/platform\.tar\.gz$ ]]
release="$releases/$release_id"
next="$root/.current-$release_id"

exec 9>"$root/.deploy.lock"
flock -n 9
previous=
if [[ -L "$current" ]]; then
    previous="$(realpath -e -- "$current")" || fail 'El enlace current apunta a una versión inexistente.'
    if [[ "${previous%/*}" != "$releases" || ! "${previous##*/}" =~ $release_pattern || ! -d "$previous" ]]; then
        fail 'El enlace current debe apuntar a una versión administrada dentro de releases.'
    fi
fi

mkdir -p -- "$releases"
if [[ "$(stat -c %G -- "$releases")" != "$web_group" ]]; then
    chgrp -- "$web_group" "$releases"
fi
chmod g+xs -- "$releases"

mkdir -m 2750 -- "$release"
# Keep the permissions of the release directory created above.
tar -xzf "$archive" -C "$release" --no-same-owner --no-same-permissions --no-overwrite-dir
rm -rf -- "$release/storage"
ln -s "$shared/storage" "$release/storage"
ln -s "$shared/.env" "$release/.env"

cd "$release"
mkdir -p -- bootstrap/cache/views
composer check-platform-reqs --lock --no-dev
composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader
php artisan migrate --force --no-interaction
VIEW_COMPILED_PATH="$release/bootstrap/cache/views" php artisan optimize --no-interaction

# Include extracted files and generated caches. Leave shared paths untouched.
find "$release" -type d -exec chgrp -- "$web_group" {} + -exec chmod g+rx,g+s,o-rwx -- {} +
find "$release" -type f -exec chgrp -- "$web_group" {} + -exec chmod g+r,o-rwx -- {} +
chmod 2770 -- bootstrap/cache/views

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
# Only prune workflow releases after the new version has passed the checks.
for candidate in "$releases"/*; do
    [[ ! -L "$candidate" && -d "$candidate" && "${candidate##*/}" =~ $release_pattern ]] || continue
    [[ "$candidate" != "$release" && "$candidate" != "$previous" ]] || continue
    if rm -rf --one-file-system -- "$candidate"; then
        printf 'Versión antigua eliminada: %s.\n' "${candidate##*/}"
    else
        printf 'No se pudo eliminar la versión antigua %s.\n' "${candidate##*/}" >&2
    fi
done

echo "Versión publicada: $release_id"
