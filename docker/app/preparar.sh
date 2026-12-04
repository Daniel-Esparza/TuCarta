#!/usr/bin/env bash
# Arranque solo con Docker: .env, dependencias, llave y base de datos.
# Sirve igual para el primer arranque y después de un git pull.
set -e

cd /var/www/html

# La aplicación trabaja con el mismo usuario dueño de la carpeta del proyecto.
# En Windows y macOS la carpeta ya se puede escribir y no cambia nada. En Linux,
# si se clonó con otro usuario o como root, se usa ese usuario para no fallar por permisos.
usuario="${WWWUSER:-1000}:${WWWGROUP:-1000}"
if ! gosu "$usuario" test -w . ; then
    dueno="$(stat -c %u .)"
    grupo="$(stat -c %g .)"
    if [ "$dueno" = 0 ]; then
        export SUPERVISOR_PHP_USER=root COMPOSER_ALLOW_SUPERUSER=1
        unset WWWUSER
    else
        export WWWUSER="$dueno" WWWGROUP="$grupo"
    fi
    usuario="$dueno:$grupo"
fi

como_usuario() {
    gosu "$usuario" env HOME=/tmp COMPOSER_PROCESS_TIMEOUT=0 "$@"
}

# node_modules y los archivos públicos (public/storage) viven en volúmenes de Docker
# (ver compose.yaml): en Windows la carpeta compartida no admite symlinks.
# Los volúmenes nacen a nombre de root; se le dan al usuario de la aplicación.
for carpeta in node_modules storage/app/public; do
    if [ -d "$carpeta" ]; then
        chown "$usuario" "$carpeta"
    fi
done

if [ ! -f .env ]; then
    como_usuario cp .env.example .env
fi

# Dependencias de PHP: la primera vez o si composer.lock cambió (por ejemplo tras un git pull).
if [ ! -f vendor/autoload.php ] || [ composer.lock -nt vendor/autoload.php ]; then
    como_usuario composer install --no-interaction --prefer-dist
    como_usuario touch vendor/autoload.php
fi

if ! grep -qE '^APP_KEY=.+' .env; then
    como_usuario php artisan key:generate --force
fi

# Logos y fotos: con Docker, public/storage ya es el mismo volumen que storage/app/public.
# El enlace solo hace falta si el proyecto corre sin ese volumen.
if [ ! -e public/storage ]; then
    como_usuario php artisan storage:link
fi

# Estilos y scripts compilados (el layout usa @vite). Con npm run dev no hace falta.
if [ ! -f public/hot ]; then
    if [ ! -x node_modules/.bin/vite ] || [ package-lock.json -nt node_modules/.package-lock.json ]; then
        como_usuario npm install --no-audit --no-fund
    fi
    # Se compila si no existe el resultado o si cambiaron vistas, estilos o scripts.
    if [ ! -f public/build/manifest.json ] || [ -n "$(find resources package-lock.json -newer public/build/manifest.json -print -quit)" ]; then
        como_usuario npm run build
    fi
fi

# Base de datos: la primera vez crea las tablas con datos de prueba; después solo
# aplica las migraciones nuevas, sin borrar nada.
for intento in $(seq 1 30); do
    if estado=$(como_usuario php artisan migrate:status 2>&1); then
        como_usuario php artisan migrate --force
        break
    fi
    if echo "$estado" | grep -q 'Migration table not found'; then
        como_usuario php artisan migrate --seed --force
        break
    fi
    sleep 2
done

exec start-container "$@"
