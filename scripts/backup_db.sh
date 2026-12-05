#!/usr/bin/env bash
# -----------------------------------------------------------------------------
# NatuClean - Respaldo automatico de la base de datos
# Control 4 (Respaldos) - Infraestructura y continuidad (BD)
# Autor: Hugo Benavides
#
# Uso:
#   bash scripts/backup_db.sh            # respaldo normal
#   bash scripts/backup_db.sh --etiqueta pre_cambio
#
# Genera en $BACKUP_DIR:
#   natuclean_AAAAMMDD_HHMMSS.sql.gz   volcado comprimido
#   ...sql.gz.sha256                   huella para verificar integridad
#   ...sql.gz.manifest                 tablas y numero de filas al respaldar
# y elimina los respaldos con mas de RETENCION_DIAS dias.
# Pensado para ejecutarse con cron (Linux) o el Programador de tareas
# (Windows + Git Bash). Ver docs/04_plan_contingencia.md.
# -----------------------------------------------------------------------------
set -uo pipefail

. "$(dirname "$0")/_comun_db.sh"
LOG_FILE="$LOG_DIR/backup.log"

ETIQUETA=""
if [ "${1:-}" = "--etiqueta" ] && [ -n "${2:-}" ]; then ETIQUETA="_$2"; fi

SELLO="$(date '+%Y%m%d_%H%M%S')"
ARCHIVO="$BACKUP_DIR/${DB_NAME}_${SELLO}${ETIQUETA}.sql.gz"
TMP="$ARCHIVO.parcial"
t0=$(ahora_ms)

log INFO "==== Inicio de respaldo de '$DB_NAME' ($DB_HOST:$DB_PORT) ===="

if ! bd_existe "$DB_NAME"; then
    log ERROR "La base '$DB_NAME' no existe o el servidor no responde. Respaldo cancelado."
    exit 1
fi

# --single-transaction: copia consistente de InnoDB sin bloquear a la app
# --routines --triggers --events: incluye todo el esquema, no solo datos
# --databases: el volcado trae CREATE DATABASE / USE
if ! "$DUMP_BIN" "${CONN_ARGS[@]}" \
        --single-transaction --quick --routines --triggers --events \
        --default-character-set=utf8mb4 --add-drop-table \
        --databases "$DB_NAME" 2>>"$LOG_FILE" | gzip -9 > "$TMP"; then
    log ERROR "mysqldump fallo. Revisar $LOG_FILE"
    rm -f "$TMP"; exit 1
fi

# Comprobaciones antes de dar el respaldo por bueno
if ! gzip -t "$TMP" 2>/dev/null; then
    log ERROR "El archivo comprimido esta danado."; rm -f "$TMP"; exit 1
fi
if ! gzip -dc "$TMP" | tail -n 1 | grep -q "Dump completed"; then
    log ERROR "El volcado no termino correctamente (falta 'Dump completed')."; rm -f "$TMP"; exit 1
fi

mv "$TMP" "$ARCHIVO"
sha256_de "$ARCHIVO" > "$ARCHIVO.sha256"
{
    echo "# respaldo: $(basename "$ARCHIVO")"
    echo "# fecha: $(ahora)"
    echo "# base: $DB_NAME"
    conteo_filas "$DB_NAME"
} > "$ARCHIVO.manifest"
chmod 600 "$ARCHIVO" "$ARCHIVO.sha256" "$ARCHIVO.manifest" 2>/dev/null || true

t1=$(ahora_ms)
TAM=$(du -h "$ARCHIVO" | awk '{print $1}')
NTABLAS=$(grep -vc '^#' "$ARCHIVO.manifest")
log OK   "Respaldo creado: $(basename "$ARCHIVO") ($TAM, $NTABLAS tablas)"
log INFO "SHA-256: $(cat "$ARCHIVO.sha256")"
log INFO "Duracion del respaldo: $(segundos $(( t1 - t0 )))"

# Rotacion: borrar respaldos viejos
BORRADOS=$(find "$BACKUP_DIR" -maxdepth 1 -name "${DB_NAME}_*.sql.gz*" -mtime +"$RETENCION_DIAS" -print -delete | grep -c '\.sql\.gz$' || true)
log INFO "Rotacion: $BORRADOS respaldo(s) con mas de $RETENCION_DIAS dias eliminados"
log INFO "Respaldos disponibles: $(ls -1 "$BACKUP_DIR"/${DB_NAME}_*.sql.gz 2>/dev/null | wc -l)"
log INFO "==== Fin de respaldo ===="
exit 0
