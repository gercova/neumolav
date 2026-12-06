#!/usr/bin/env bash
# Línea base de rendimiento (p50 / p95) con ApacheBench (ab).
# Mide: /admin/home, /admin/citas/list, /admin/histories/list, /admin/dashboard/*
# e impresión de recetas (A4 examen, A5 control). Guarda docs/baseline-AAAAMMDD.md.
#
# Uso (contra la app local servida sobre neumotar_local):
#   APP_ENV=local APP_DEBUG=false DB_DATABASE=neumotar_local PHP_CLI_SERVER_WORKERS=4 \
#       php artisan serve --port=8001 &
#   BASELINE_EMAIL=sintetico.admin@neumotar.test BASELINE_PASSWORD='...' scripts/baseline.sh
#
# Variables:
#   BASE_URL            (http://127.0.0.1:8001)
#   BASELINE_EMAIL      usuario con rol administrador (obligatorio)
#   BASELINE_PASSWORD   (obligatorio)
#   REQUESTS            peticiones por endpoint (100)
#   CONCURRENCY         concurrencia de ab (4)
#   PRINT_EXAM_ID       examen a imprimir en A4 (1)
#   PRINT_APPOINTMENT_ID control a imprimir en A5 (1)
#   OUTPUT              ruta del informe (docs/baseline-$(date +%Y%m%d).md)
#   ALLOW_REMOTE=1      permite un host distinto de localhost (NO usar contra producción en horario de atención)
set -euo pipefail

cd "$(dirname "$0")/.."

BASE_URL="${BASE_URL:-http://127.0.0.1:8001}"
BASE_URL="${BASE_URL%/}"
REQUESTS="${REQUESTS:-100}"
CONCURRENCY="${CONCURRENCY:-4}"
PRINT_EXAM_ID="${PRINT_EXAM_ID:-1}"
PRINT_APPOINTMENT_ID="${PRINT_APPOINTMENT_ID:-1}"
OUTPUT="${OUTPUT:-docs/baseline-$(date +%Y%m%d).md}"
: "${BASELINE_EMAIL:?Define BASELINE_EMAIL}"
: "${BASELINE_PASSWORD:?Define BASELINE_PASSWORD}"

command -v ab >/dev/null || { echo "Falta ab (apt install apache2-utils)" >&2; exit 1; }
command -v curl >/dev/null || { echo "Falta curl" >&2; exit 1; }

host="$(echo "$BASE_URL" | sed -E 's#^[a-z]+://([^/:]+).*#\1#')"
if [[ "$host" != "127.0.0.1" && "$host" != "localhost" && "${ALLOW_REMOTE:-0}" != "1" ]]; then
    echo "BASE_URL apunta a '$host'. Este script genera carga; solo se permite localhost salvo ALLOW_REMOTE=1." >&2
    exit 1
fi

WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT
JAR="$WORK/cookies.txt"

csrf_from() { grep -oE 'name="csrf-token" content="[^"]+"' "$1" | head -n1 | sed -E 's/.*content="([^"]+)"/\1/'; }

# 1. Login (sesión + CSRF). Las credenciales no se escriben en el informe.
curl -sS -c "$JAR" -b "$JAR" "$BASE_URL/login" -o "$WORK/login.html"
TOKEN="$(csrf_from "$WORK/login.html")"
[[ -n "$TOKEN" ]] || { echo "No se encontró el token CSRF en /login" >&2; exit 1; }

login_payload="$(BASELINE_EMAIL="$BASELINE_EMAIL" BASELINE_PASSWORD="$BASELINE_PASSWORD" php -r 'echo json_encode(["email" => getenv("BASELINE_EMAIL"), "password" => getenv("BASELINE_PASSWORD")]);')"
login_status="$(curl -sS -o "$WORK/login.json" -w '%{http_code}' -c "$JAR" -b "$JAR" \
    -H 'Content-Type: application/json' -H 'Accept: application/json' -H "X-CSRF-TOKEN: $TOKEN" \
    -X POST "$BASE_URL/login" --data "$login_payload")"
[[ "$login_status" == "200" ]] || { echo "Login falló (HTTP $login_status)" >&2; exit 1; }

curl -sS -c "$JAR" -b "$JAR" "$BASE_URL/admin/home" -o "$WORK/home.html"
TOKEN="$(csrf_from "$WORK/home.html")"
[[ -n "$TOKEN" ]] || { echo "Sesión no válida tras el login" >&2; exit 1; }

# ab envía una cabecera Cookie por cada -C y PHP solo conserva una: se unen en un único -C.
COOKIES=()
while IFS=$'\t' read -r _domain _flag _path _secure _expiry name value; do
    [[ -n "${name:-}" ]] && COOKIES+=("${name}=${value}")
done < <(sed -E 's/^#HttpOnly_//' "$JAR" | grep -vE '^(#|$)')
COOKIE_HEADER="$(IFS=';'; echo "${COOKIES[*]}" | sed 's/;/; /g')"
[[ "$COOKIE_HEADER" == *"_session="* ]] || { echo "No se obtuvo la cookie de sesión" >&2; exit 1; }

TODAY="$(date +%Y-%m-%d)"
YEAR="$(date +%Y)"
MONTH="$(date +%-m)"
printf 'jtStartIndex=0&jtPageSize=10&_token=%s' "$TOKEN" > "$WORK/histories.body"

# método|ruta|cuerpo
ENDPOINTS=(
    "GET|/admin/home|"
    "GET|/admin/citas/list?date=${TODAY}|"
    "POST|/admin/histories/list|$WORK/histories.body"
    "GET|/admin/dashboard|"
    "GET|/admin/dashboard/hcCount|"
    "GET|/admin/dashboard/hcByMonth|"
    "GET|/admin/dashboard/histories/${YEAR}|"
    "GET|/admin/dashboard/monthlyDetail/${YEAR}/${MONTH}|"
    "GET|/admin/dashboard/diagnosticsByExam|"
    "GET|/admin/dashboard/drugsByExam|"
    "GET|/admin/dashboard/historiesBySex|"
    "GET|/admin/dashboard/historiesBySmoking|"
    "GET|/admin/dashboard/historiesByBloodingGroup|"
    "GET|/admin/dashboard/historiesByDegreeIntruction|"
    "GET|/admin/dashboard/historiesByMaritalStatus|"
    "GET|/admin/exams/print/${PRINT_EXAM_ID}/a4|"
    "GET|/admin/appointments/print/${PRINT_APPOINTMENT_ID}/a5|"
)

ROWS=()
INVALID=0
for entry in "${ENDPOINTS[@]}"; do
    IFS='|' read -r method path body <<< "$entry"
    url="$BASE_URL$path"

    # Comprobación previa: un 302 al login se mediría como "rápido" y falsearía la línea base.
    if [[ "$method" == "POST" ]]; then
        code="$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -H 'Accept: application/json' -X POST --data-binary "@$body" -H 'Content-Type: application/x-www-form-urlencoded' "$url")"
    else
        code="$(curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -H 'Accept: application/json' "$url")"
    fi

    if [[ "$code" != "200" ]]; then
        echo "!! $method $path -> HTTP $code (no se mide)" >&2
        ROWS+=("| \`$method $path\` | $code | - | - | - | - | no medido |")
        continue
    fi

    ab_args=(-q -n "$REQUESTS" -c "$CONCURRENCY" -C "$COOKIE_HEADER" -H 'Accept: application/json' -e "$WORK/pct.csv")
    [[ "$method" == "POST" ]] && ab_args+=(-p "$body" -T 'application/x-www-form-urlencoded')
    ab "${ab_args[@]}" "$url" > "$WORK/ab.txt" 2>&1 || true

    p50="$(awk -F, '$1=="50"{printf "%.0f", $2}' "$WORK/pct.csv")"
    p95="$(awk -F, '$1=="95"{printf "%.0f", $2}' "$WORK/pct.csv")"
    mean="$(awk '/^Time per request:.*\(mean\)$/{printf "%.0f", $4; exit}' "$WORK/ab.txt")"
    rps="$(awk '/^Requests per second:/{print $4}' "$WORK/ab.txt")"
    # "Length" no es un error: ab marca como fallo toda respuesta de longitud distinta a la
    # primera, y algunos endpoints devuelven cuerpos variables. Solo cuentan Connect/Receive/Exceptions.
    failed="$(awk -F'[:,)]' '/\(Connect:/{print $2+$4+$8}' "$WORK/ab.txt")"
    failed="${failed:-0}"
    length_varied="$(awk -F'[:,)]' '/\(Connect:/{print $6+0}' "$WORK/ab.txt")"
    non2xx="$(awk '/^Non-2xx responses:/{print $3}' "$WORK/ab.txt")"

    # Respuestas no-2xx (p. ej. sesión perdida -> 302 al login) invalidan la medición.
    if [[ "${failed:-0}" != "0" || "${non2xx:-0}" != "0" ]]; then
        INVALID=1
        echo "!! $method $path -> ${failed:-0} fallidas / ${non2xx:-0} no-2xx: medición INVÁLIDA" >&2
        ROWS+=("| \`$method $path\` | $code | - | - | - | - | INVÁLIDO: ${failed:-0} / ${non2xx:-0} |")
        continue
    fi

    echo ">> $method $path  p50=${p50}ms p95=${p95}ms"
    note=""
    [[ "${length_varied:-0}" != "0" ]] && note=" (longitud variable en ${length_varied} respuestas)"
    ROWS+=("| \`$method $path\` | $code | ${p50:-?} | ${p95:-?} | ${mean:-?} | ${rps:-?} | 0 / 0${note} |")
done

mkdir -p "$(dirname "$OUTPUT")"
{
    echo "# Línea base de rendimiento — $(date '+%Y-%m-%d %H:%M %Z')"
    echo
    echo "Generado por \`scripts/baseline.sh\`. Fase 0 (sin cambios funcionales)."
    echo
    echo "| Parámetro | Valor |"
    echo "|---|---|"
    echo "| Commit | \`$(git rev-parse --short HEAD 2>/dev/null || echo '?')\`$(git diff --quiet 2>/dev/null || echo ' (con cambios sin commitear)') |"
    echo "| Destino | \`$BASE_URL\` |"
    echo "| PHP | $(php -r 'echo PHP_VERSION;') |"
    echo "| Herramienta | ApacheBench $(ab -V | head -n1 | awk '{print $5}') |"
    echo "| Peticiones / concurrencia | $REQUESTS / $CONCURRENCY por endpoint |"
    echo "| Impresión | examen #$PRINT_EXAM_ID (A4), control #$PRINT_APPOINTMENT_ID (A5) |"
    echo
    echo "Tiempos en ms. p50/p95 = percentiles de \`ab -e\`; \"fallidas / no-2xx\" debe ser 0 / 0."
    echo
    echo "| Endpoint | HTTP | p50 | p95 | media | req/s | fallidas / no-2xx |"
    echo "|---|---|---|---|---|---|---|"
    printf '%s\n' "${ROWS[@]}"
    cat <<'NOTES'

## Cómo interpretar

- Cifras **locales y relativas**: sirven para detectar regresiones entre fases ejecutando el mismo script en la misma máquina, no para estimar la capacidad de producción.
- Servidor: `php artisan serve` (servidor embebido de PHP, `PHP_CLI_SERVER_WORKERS=4`), `APP_DEBUG=false`, sin Telescope ni Debugbar, sin OPcache de producción.
- Datos: BD `neumotar_local` **sintética** (500 historias, ~1 500 controles, ~1 000 exámenes). Producción tiene más volumen, así que listados y dashboard escalarán distinto.
- p95 con concurrencia 4 sobre 4 workers refleja sobre todo colas del servidor embebido. Para comparar fases, usa los mismos `REQUESTS`/`CONCURRENCY`.
- Repetir antes y después de cada fase: `scripts/baseline.sh` (ver cabecera del script).
NOTES
} > "$OUTPUT"

echo "Informe: $OUTPUT"
if [[ "$INVALID" == "1" ]]; then
    echo "Hay mediciones inválidas: revisa el informe." >&2
    exit 1
fi
