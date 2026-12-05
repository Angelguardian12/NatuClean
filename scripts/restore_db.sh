#!/usr/bin/env bash
# -----------------------------------------------------------------------------
# NatuClean - Restauracion de la base de datos desde un respaldo
# Control 4 (Respaldos) - Infraestructura y continuidad (BD)
# Autor: Hugo Benavides
#
# Uso:
#   bash scripts/restore_db.sh --ultimo                 # respaldo mas reciente
#   bash scripts/restore_db.sh <archivo.sql.gz>         # uno en concreto
#   bash scripts/restore_db.sh --listar                 # ver respaldos
# Opciones:
#   --si                no pide confirmacion
#   --destino <bd>      restaura en otra base (prueba de restauracion sin
#                       tocar la base en uso), p. ej. natuclean_prueba
#
# Pasos: verifica SHA-256 -> recrea la base -> importa -> compara filas con
# el manifest -> comprueba que la app responda -> informa tiempos (RTO).
# -----------------------------------------------------------------------------
set -uo pipefail

. "$(dirname "$0")/_comun_db.sh"
LOG_FILE="$LOG_DIR/restore.log"

ARCHIVO=""; CONFIRMAR=1; DESTINO="$DB_NAME"
while [ $# -gt 0 ]; do
    case "$1" in
        --ultimo)  ARCHIVO="$(ls -1t "$BACKUP_DIR"/${DB_NAME}_*.sql.gz 2>/dev/null | head -n 1)";;
        --listar)  ls -lh "$BACKUP_DIR"/${DB_NAME}_*.sql.gz 2>/dev/null || echo "No hay respaldos en $BACKUP_DIR"; exit 0;;
        --si)      CONFIRMAR=0;;
        --destino) DESTINO="${2:-}"; shift;;
        *)         ARCHIVO="$1";;
    esac
    shift
done

if [ -z "$ARCHIVO" ] || [ ! -f "$ARCHIVO" ]; then
    echo "[ERROR] Indique un respaldo valido o use --ultimo. Respaldos en: $BACKUP_DIR" >&2
    exit 1
fi
case "$DESTINO" in ''|*[!A-Za-z0-9_]*) echo "[ERROR] Nombre de base destino no valido" >&2; exit 1;; esac

log INFO "==== Inicio de restauracion ===="
log INFO "Respaldo: $(basename "$ARCHIVO")  ->  base destino: $DESTINO"

# 1) Integridad del archivo
if [ -f "$ARCHIVO.sha256" ]; then
    if [ "$(sha256_de "$ARCHIVO")" != "$(cat "$ARCHIVO.sha256")" ]; then
        log ERROR "La huella SHA-256 no coincide: el respaldo fue alterado o esta danado."
        exit 1
    fi
    log OK "Huella SHA-256 verificada"
else
    log WARN "El respaldo no tiene archivo .sha256; se continua sin verificar huella"
fi
gzip -t "$ARCHIVO" || { log ERROR "El archivo .gz esta danado"; exit 1; }

if [ "$CONFIRMAR" -eq 1 ]; then
    read -r -p "Se reemplazara la base '$DESTINO'. Escriba SI para continuar: " r
    [ "$r" = "SI" ] || { log INFO "Restauracion cancelada por el usuario"; exit 0; }
fi

t0=$(ahora_ms)

# 2) Recrear la base e importar. Si el destino no es la base original se
#    reescriben las lineas CREATE DATABASE / USE del volcado.
if ! bd_existe information_schema; then
    log ERROR "No hay conexion con MariaDB/MySQL ($DB_HOST:$DB_PORT). Encienda MySQL en XAMPP."
    exit 1
fi
sql "DROP DATABASE IF EXISTS \`$DESTINO\`; CREATE DATABASE \`$DESTINO\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >>"$LOG_FILE"
if ! gzip -dc "$ARCHIVO" \
     | sed -e "s/^CREATE DATABASE .*\`$DB_NAME\`.*;\$//" -e "s/^USE \`$DB_NAME\`;/USE \`$DESTINO\`;/" \
     | "$MYSQL_BIN" "${CONN_ARGS[@]}" "$DESTINO" 2>>"$LOG_FILE"; then
    log ERROR "Fallo la importacion. Revisar $LOG_FILE"
    exit 1
fi
t1=$(ahora_ms)
log OK "Importacion terminada en $(segundos $(( t1 - t0 )))"

# 3) Verificacion: mismas tablas y mismas filas que al momento del respaldo
ERRORES=0
if [ -f "$ARCHIVO.manifest" ]; then
    while read -r tabla filas; do
        tabla=${tabla%$'\r'}; filas=${filas%$'\r'}
        case "$tabla" in \#*|'') continue;; esac
        actual=$(sql "SELECT COUNT(*) FROM \`$DESTINO\`.\`$tabla\`;")
        if [ "$actual" = "$filas" ]; then
            log OK   "  $tabla: $actual filas (esperadas $filas)"
        else
            log ERROR "  $tabla: $actual filas (esperadas $filas)"; ERRORES=$((ERRORES+1))
        fi
    done < "$ARCHIVO.manifest"
else
    log WARN "Sin manifest: solo se listan las tablas restauradas"
    conteo_filas "$DESTINO" | while read -r t f; do log INFO "  $t: $f filas"; done
fi
[ "$ERRORES" -eq 0 ] || { log ERROR "La verificacion encontro $ERRORES diferencia(s)"; exit 1; }

# 4) El servicio vuelve cuando la app responde 200 (solo si se restauro la base real)
t2=$t1
if [ "$DESTINO" = "$DB_NAME" ]; then
    codigo=$(estado_app)
    if [ "$codigo" = "200" ]; then log OK "Comprobacion de la app ($APP_URL): HTTP $codigo"
    else log WARN "La app responde HTTP $codigo: revisar Apache/PHP (ver plan, paso 6)"; fi
    t2=$(ahora_ms)
fi

log INFO "------ Metricas ------"
log INFO "Tiempo de restauracion (importar + verificar): $(segundos $(( t2 - t0 )))"
# Si antes se corrio simular_caida_bd.sh, se calcula el RTO desde la caida
if [ "$DESTINO" = "$DB_NAME" ] && [ -f "$BACKUP_DIR/.incidente" ]; then
    t_inc=$(cat "$BACKUP_DIR/.incidente")
    RTO_MS=$(( t2 - t_inc ))
    log INFO "RTO medido (desde la caida hasta el servicio restablecido): $(segundos "$RTO_MS")"
    rm -f "$BACKUP_DIR/.incidente"
fi
FECHA_RESP=$(grep '^# fecha:' "$ARCHIVO.manifest" 2>/dev/null | cut -d' ' -f3-)
[ -n "$FECHA_RESP" ] && log INFO "Punto de recuperacion (RPO): datos al $FECHA_RESP"
log INFO "==== Fin de restauracion ===="
exit 0
