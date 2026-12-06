#!/usr/bin/env bash
# -----------------------------------------------------------------------------
# NatuClean - funciones comunes para los scripts de respaldo y restauracion.
# Control 4 (Respaldos) - Infraestructura y continuidad (BD)
# Autor: Hugo Benavides
#
# Este archivo no se ejecuta solo: lo cargan backup_db.sh, restore_db.sh y
# simular_caida_bd.sh con "source".
# -----------------------------------------------------------------------------

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# 1) Configuracion. Prioridad: variables de entorno > scripts/db.conf (no se
#    sube al repo) > valores por defecto de XAMPP.
_VARS="DB_HOST DB_PORT DB_USER DB_PASS DB_NAME BACKUP_DIR RETENCION_DIAS APP_URL"
for _v in $_VARS; do
    if [ -n "${!_v+x}" ]; then eval "_ENV_$_v=\"\${$_v}\""; fi
done
if [ -f "$SCRIPT_DIR/db.conf" ]; then
    # shellcheck disable=SC1091
    . "$SCRIPT_DIR/db.conf"
fi
for _v in $_VARS; do
    _e="_ENV_$_v"
    if [ -n "${!_e+x}" ]; then eval "$_v=\"\${$_e}\""; fi
done

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"
DB_NAME="${DB_NAME:-natuclean}"
# Los respaldos se guardan FUERA de htdocs para que Apache no los publique.
BACKUP_DIR="${BACKUP_DIR:-$HOME/natuclean_backups}"
RETENCION_DIAS="${RETENCION_DIAS:-7}"
# URL de la app para comprobar que el servicio volvio (opcional)
APP_URL="${APP_URL:-http://localhost/NatuClean_SeguridadGrupal}"

LOG_DIR="$BACKUP_DIR/logs"
mkdir -p "$BACKUP_DIR" "$LOG_DIR"
chmod 700 "$BACKUP_DIR" 2>/dev/null || true

# 2) Ubicar los binarios de MariaDB/MySQL (Linux, XAMPP Windows o XAMPP Linux)
buscar_binario() {
    local nombre
    for nombre in "$@"; do
        if command -v "$nombre" >/dev/null 2>&1; then
            command -v "$nombre"; return 0
        fi
        for dir in /c/xampp/mysql/bin /opt/lampp/bin /Applications/XAMPP/xamppfiles/bin; do
            if [ -x "$dir/$nombre" ]; then echo "$dir/$nombre"; return 0; fi
            if [ -x "$dir/$nombre.exe" ]; then echo "$dir/$nombre.exe"; return 0; fi
        done
    done
    return 1
}

MYSQL_BIN="$(buscar_binario mysql mariadb)" || { echo "[ERROR] No se encontro el cliente mysql/mariadb" >&2; exit 2; }
DUMP_BIN="$(buscar_binario mysqldump mariadb-dump)" || { echo "[ERROR] No se encontro mysqldump/mariadb-dump" >&2; exit 2; }

# La contrasena va por variable de entorno y no en la linea de comandos,
# asi no aparece en el listado de procesos ni en el historial.
if [ -n "$DB_PASS" ]; then export MYSQL_PWD="$DB_PASS"; fi
CONN_ARGS=(-h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER")

# 3) Utilidades
ahora()      { date '+%Y-%m-%d %H:%M:%S'; }
segundos()  { awk -v ms="$1" 'BEGIN{printf "%.3f s", ms/1000}'; }
ahora_ms()   { local t; t=$(date +%s%3N 2>/dev/null); case "$t" in *N) echo $(( $(date +%s) * 1000 ));; *) echo "$t";; esac; }

log() {
    # log NIVEL mensaje...  -> pantalla + archivo de log del script
    local nivel="$1"; shift
    local linea
    linea="[$(ahora)] [$nivel] $*"
    echo "$linea"
    echo "$linea" >> "$LOG_FILE"
}

# En Windows mysql.exe termina las lineas con \r\n: se quita el \r para que
# los nombres de tabla no lleguen con un caracter extra.
sql() { "$MYSQL_BIN" "${CONN_ARGS[@]}" -N -B -e "$1" 2>&1 | tr -d '\r'; }

bd_existe() {
    [ "$(sql "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='$1';")" = "1" ]
}

# Conteo exacto de filas por tabla: "tabla filas" por linea
conteo_filas() {
    local bd="$1" t
    for t in $(sql "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='$bd' AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME;"); do
        echo "$t $(sql "SELECT COUNT(*) FROM \`$bd\`.\`$t\`;")"
    done
}

sha256_de() {
    if command -v sha256sum >/dev/null 2>&1; then sha256sum "$1" | awk '{print $1}'
    else shasum -a 256 "$1" | awk '{print $1}'; fi
}

# Estado HTTP del endpoint publico del catalogo (000 si no responde)
# Con display_errors activo (por defecto en XAMPP) PHP puede devolver 200
# aunque haya un error fatal, por eso tambien se revisa el contenido.
estado_app() {
    command -v curl >/dev/null 2>&1 || { echo "sin-curl"; return; }
    local tmp codigo
    tmp=$(mktemp)
    codigo=$(curl -s -o "$tmp" -w '%{http_code}' --max-time 5 "$APP_URL/controller/c_productos.php?action=obtener_activos")
    if [ "$codigo" = "200" ] && grep -qiE "fatal error|uncaught|unknown database" "$tmp"; then
        codigo="200 con error fatal de PHP (servicio caido)"
    fi
    rm -f "$tmp"
    echo "$codigo"
}
