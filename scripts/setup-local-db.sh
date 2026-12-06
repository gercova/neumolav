#!/usr/bin/env bash
# Recrea la BD local `neumotar_local` SOLO con datos sintéticos.
# Nunca lee de producción: crea el esquema con las migraciones del repo,
# carga catálogos (DatabaseSeeder) y luego SyntheticClinicalSeeder.
#
# Uso:  scripts/setup-local-db.sh            (pide confirmación: BORRA neumotar_local)
#       FORCE=1 scripts/setup-local-db.sh
# Requiere: cliente mysql/mariadb y credenciales DB_* en .env (usuario con CREATE DATABASE).
set -euo pipefail

cd "$(dirname "$0")/.."

LOCAL_DB="${LOCAL_DB:-neumotar_local}"
if [[ "$LOCAL_DB" != "neumotar_local" ]]; then
    echo "Este script solo trabaja sobre neumotar_local." >&2
    exit 1
fi

env_value() { grep -E "^$1=" .env | tail -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

DB_HOST="$(env_value DB_HOST)"
DB_PORT="$(env_value DB_PORT)"
DB_USER="$(env_value DB_USERNAME)"
export MYSQL_PWD="$(env_value DB_PASSWORD)"

if [[ "${FORCE:-0}" != "1" ]]; then
    read -r -p "Se BORRARÁ y recreará la BD '${LOCAL_DB}' en ${DB_HOST}. ¿Continuar? [s/N] " answer
    [[ "$answer" =~ ^[sS]$ ]] || { echo "Cancelado."; exit 1; }
fi

mysql -h"$DB_HOST" -P"${DB_PORT:-3306}" -u"$DB_USER" -e \
    "DROP DATABASE IF EXISTS \`${LOCAL_DB}\`; CREATE DATABASE \`${LOCAL_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Todas las órdenes artisan apuntan explícitamente a la BD local.
artisan() { APP_ENV=local DB_DATABASE="$LOCAL_DB" php artisan "$@" --no-interaction; }

# 2026_10_21_170658_add_config_permissions_and_seed_versions inserta created_by=1
# (FK a users), que no existe en una BD vacía. Defecto previo, no se modifica esa
# migración: se migra hasta donde se pueda, se cargan catálogos/usuarios y se termina.
artisan migrate --force || echo ">> Migración parcial esperada; se completa tras cargar catálogos."
artisan db:seed --force
artisan migrate --force
artisan db:seed --class=SyntheticClinicalSeeder --force

echo "Listo. BD '${LOCAL_DB}' con datos sintéticos."
