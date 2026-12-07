#!/usr/bin/env bash
# -----------------------------------------------------------------------------
# NatuClean - Simulacion controlada de perdida de la base de datos
# Control 4 (Respaldos) - prueba de las fases 1 y 3
# Autor: Hugo Benavides
#
# SOLO para el laboratorio local con datos ficticios.
# Registra el estado previo, elimina la base (DROP DATABASE), comprueba que la
# app deja de funcionar y guarda la hora de la caida para medir el RTO.
#
# Uso: bash scripts/simular_caida_bd.sh [--si]
# -----------------------------------------------------------------------------
set -uo pipefail

. "$(dirname "$0")/_comun_db.sh"
LOG_FILE="$LOG_DIR/simulacion_caida.log"

if [ "${1:-}" != "--si" ]; then
    read -r -p "Esto ELIMINA la base '$DB_NAME' en $DB_HOST. Escriba SI para continuar: " r
    [ "$r" = "SI" ] || { echo "Cancelado"; exit 0; }
fi

log INFO "==== Simulacion de caida de la base de datos ===="
if ! bd_existe "$DB_NAME"; then
    log ERROR "La base '$DB_NAME' no existe; no hay nada que simular."; exit 1
fi

log INFO "Estado previo de '$DB_NAME':"
conteo_filas "$DB_NAME" | while read -r t f; do log INFO "  $t: $f filas"; done
log INFO "App antes de la caida: HTTP $(estado_app)"

sql "DROP DATABASE \`$DB_NAME\`;" >>"$LOG_FILE"
ahora_ms > "$BACKUP_DIR/.incidente"
log WARN "INCIDENTE: base '$DB_NAME' eliminada a las $(ahora)"

if bd_existe "$DB_NAME"; then log ERROR "La base sigue existiendo"; exit 1; fi
log INFO "Bases presentes ahora: $(sql "SHOW DATABASES;" | tr '\n' ' ')"
log INFO "App despues de la caida: HTTP $(estado_app)"
log INFO "Respaldos disponibles en $BACKUP_DIR: $(ls -1 "$BACKUP_DIR"/${DB_NAME}_*.sql.gz 2>/dev/null | wc -l)"
log INFO "==== Fin de la simulacion ===="
