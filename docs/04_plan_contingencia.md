# 04 – Plan de contingencia y continuidad de la base de datos

| Campo | Valor |
| --- | --- |
| Responsable | Hugo Benavides (Infraestructura y continuidad – BD) |
| Tema | 4 – Disponibilidad, defensa ante saturación y continuidad |
| Controles | Control 4 (respaldos y restauración) y Control 5 (plan de contingencia) |
| Archivos | `scripts/backup_db.sh`, `scripts/restore_db.sh`, `scripts/simular_caida_bd.sh`, `scripts/_comun_db.sh` |
| Evidencias | `docs/evidencias/bd/` |

---

## 1. Por qué hace falta este plan

En la versión `v1.0-vulnerable` la única copia de los datos es el archivo `database/natuclean (1).sql`, exportado desde phpMyAdmin el 22-07-2025. No hay respaldos programados, ni un procedimiento escrito para recuperar la base, ni forma de comprobar que una copia sirve.

En la fase 1 se borró la base de datos en el laboratorio y se comprobó lo siguiente (capturas `antes_03` a `antes_05`):

- La aplicación completa queda fuera de servicio: el catálogo público y el login responden **HTTP 500** (`Unknown database 'natuclean'`).
- Lo único que se puede hacer es reimportar el volcado de julio de 2025. La app vuelve a funcionar, pero **se pierden todos los datos creados después**: en la prueba, 2 clientes, 2 pedidos y 4 detalles de pedido.
- La recuperación depende de que alguien sepa qué archivo importar y cómo hacerlo; no queda registro de lo que se hizo.

## 2. Alcance

| Activo | Ubicación | Criticidad |
| --- | --- | --- |
| Base de datos `natuclean` (MariaDB 10.4) | Servidor XAMPP local | Alta: sin ella ningún módulo funciona |
| Código de la aplicación | Repositorio GitHub | Media: se recupera con `git clone` |
| Imágenes de productos | `public/img/productos/` | Media: se versionan en el repositorio |
| Respaldos de la base | `$HOME/natuclean_backups/` (fuera de `htdocs`) | Alta |

Queda fuera del alcance la caída completa del equipo físico; para ese caso se indica la copia externa en la sección 5.4.

## 3. Objetivos de recuperación

| Indicador | Objetivo | Cómo se cumple |
| --- | --- | --- |
| **RPO** (pérdida máxima de datos aceptable) | **1 hora** | Respaldo automático cada hora con `cron` o el Programador de tareas de Windows |
| **RTO** (tiempo máximo para volver a dar servicio) | **15 minutos** | Procedimiento de la sección 6 con un solo comando de restauración verificado |
| Retención | 7 días | Rotación automática en `backup_db.sh` (`RETENCION_DIAS`) |
| Prueba de restauración | Semanal y después de cada cambio de esquema | `restore_db.sh --ultimo --destino natuclean_prueba` |

El RTO de 15 minutos cubre detectar el problema, decidir restaurar, ejecutar el script y comprobar la aplicación. La parte técnica (importar y verificar) tarda menos de un segundo con el tamaño actual de la base (ver sección 8), así que casi todo el margen queda para la parte humana.

## 4. Escenarios contemplados

| # | Escenario | Ejemplo | Respuesta |
| --- | --- | --- | --- |
| E1 | Pérdida total de la base | `DROP DATABASE` por error, disco de datos dañado | Restaurar el último respaldo (sección 6) |
| E2 | Datos corrompidos o borrados parcialmente | `DELETE` sin `WHERE`, ataque que altera registros | Restaurar en `natuclean_prueba`, comparar y luego restaurar en producción |
| E3 | Servicio MariaDB detenido | Proceso caído, puerto ocupado | Reiniciar MySQL desde XAMPP; no hace falta restaurar |
| E4 | Respaldo dañado o alterado | Archivo modificado | `restore_db.sh` lo rechaza por SHA-256; usar el respaldo anterior |
| E5 | Pérdida del equipo | Robo, falla del disco | Reinstalar XAMPP, clonar repo y restaurar desde la copia externa |

## 5. Respaldo automático (Control 4)

### 5.1 Qué hace `scripts/backup_db.sh`

1. Comprueba que la base exista; si no existe, no crea un archivo vacío y termina con código 1.
2. Ejecuta `mysqldump --single-transaction --routines --triggers --events`, que obtiene una copia consistente de las tablas InnoDB sin bloquear a los usuarios.
3. Comprime con `gzip -9` y comprueba que el archivo no esté dañado (`gzip -t`) y que el volcado haya terminado (`-- Dump completed`).
4. Guarda junto al respaldo:
   - `*.sha256`: huella del archivo para detectar alteraciones.
   - `*.manifest`: tablas y número exacto de filas al momento del respaldo.
5. Deja permisos `600` en los archivos y `700` en la carpeta.
6. Elimina los respaldos con más de 7 días.
7. Registra todo en `natuclean_backups/logs/backup.log`.

La contraseña de la base se pasa con la variable `MYSQL_PWD` y no como argumento, para que no aparezca en la lista de procesos. La configuración local va en `scripts/db.conf` (copia de `db.conf.example`), que está excluido del repositorio.

### 5.2 Programación en Linux (cron)

```bash
crontab -e
# Respaldo cada hora, en el minuto 0
0 * * * * bash /opt/lampp/htdocs/NatuClean_SeguridadGrupal/scripts/backup_db.sh >/dev/null 2>&1
```

### 5.3 Programación en Windows (XAMPP + Git Bash)

Desde una consola `cmd` como administrador:

```bat
schtasks /Create /SC HOURLY /TN "NatuClean_Respaldo_BD" ^
  /TR "\"C:\Program Files\Git\bin\bash.exe\" -lc \"bash /c/xampp/htdocs/NatuClean_SeguridadGrupal/scripts/backup_db.sh\""
```

Para comprobarla: `schtasks /Query /TN "NatuClean_Respaldo_BD"` y revisar `backup.log`.

### 5.4 Dónde se guardan los respaldos

- Por defecto en `$HOME/natuclean_backups` (en Windows, `C:\Users\<usuario>\natuclean_backups`). **No** se guardan dentro de `htdocs`, porque Apache los serviría a cualquiera que adivine el nombre del archivo.
- Una vez al día se copia el respaldo más reciente a un medio externo (USB o carpeta sincronizada en la nube del grupo), para cubrir el escenario E5.

## 6. Procedimiento de recuperación (paso a paso)

| Paso | Acción | Comando o evidencia | Tiempo estimado |
| --- | --- | --- | --- |
| 1 | **Detección.** La app responde HTTP 500 o el monitoreo registra errores de conexión | `curl -I .../controller/c_productos.php?action=obtener_activos` | 0–5 min |
| 2 | **Diagnóstico.** Confirmar si MariaDB está activo y si la base existe | `mysql -u root -e "SHOW DATABASES;"` | 1–2 min |
| 3 | Si MariaDB está detenido (E3), reiniciarlo desde XAMPP y volver al paso 1 | Panel de XAMPP | 1 min |
| 4 | **Elegir el respaldo.** Por defecto el más reciente | `bash scripts/restore_db.sh --listar` | 1 min |
| 5 | **Restaurar.** El script verifica SHA-256, recrea la base, importa y compara filas con el manifest | `bash scripts/restore_db.sh --ultimo` (pide escribir `SI`) | < 1 min |
| 6 | **Verificar.** El script consulta la app y espera HTTP 200; probar login de administrador | Salida del script + login | 1–2 min |
| 7 | **Comunicar** al grupo la hora de la caída, el respaldo usado y los datos que se perdieron (ventana RPO) | Mensaje al grupo | 2 min |
| 8 | **Revisión posterior.** Causa raíz y mejoras; guardar `restore.log` como evidencia | `natuclean_backups/logs/restore.log` | Después |

En el escenario E2 conviene restaurar primero en una base aparte para comparar sin tocar la que está en uso:

```bash
bash scripts/restore_db.sh --ultimo --si --destino natuclean_prueba
```

## 7. Pruebas del plan

`scripts/simular_caida_bd.sh` reproduce el incidente en el laboratorio: muestra el estado previo, elimina la base, confirma que la app responde 500 y guarda la hora exacta de la caída. Cuando después se ejecuta `restore_db.sh`, este calcula el RTO desde esa hora hasta que la app vuelve a responder 200.

> Solo se ejecuta en el entorno local con datos ficticios.

Calendario: una prueba de restauración en `natuclean_prueba` cada semana, y un simulacro completo (caída + restauración) antes de cada entrega o cambio de esquema.

## 8. Resultados medidos (fase 3)

Prueba realizada el 05-12-2026 en el laboratorio local (MariaDB 10.11, PHP 8.3, base `natuclean` con datos ficticios). Salidas completas en `docs/evidencias/bd/logs/`.

| Métrica | Antes (`v1.0-vulnerable`) | Después (controles 4 y 5) |
| --- | --- | --- |
| Respaldos disponibles al momento de la caída | 0 | 2 (uno manual y uno automático por `cron`) |
| Estado de la app tras la caída | HTTP 500 | HTTP 500 |
| Fuente de recuperación | Volcado del 22-07-2025 | Respaldo automático de 1 minuto antes |
| Datos perdidos | 2 clientes, 2 pedidos, 4 detalles (todo lo posterior a jul-2025) | Solo el cliente registrado después del último respaldo (dentro del RPO) |
| Verificación de integridad | Ninguna | SHA-256 + conteo de filas de 5 tablas (5/5 correctas) |
| Tiempo técnico de restauración | 0,073 s (reimportación manual) | 0,080 s (importar + verificar) |
| RTO medido desde la caída | No medible (procedimiento manual sin registro) | 0,143 s en ejecución automatizada |
| Respaldo alterado | No aplica | Rechazado antes de tocar la base (código de salida 1) |
| Duración del respaldo | No existe | 0,06 s, 3,1 KB comprimido |

Los tiempos son bajos porque la base es pequeña. El dato relevante para el informe es que la recuperación pasa de ser manual, sin verificar y con pérdida de meses de datos, a un procedimiento de un comando con pérdida acotada a la última hora y comprobación de integridad.

## 9. Alineación normativa

| Control | ISO/IEC 27002:2022 | NIST SP 800-53 Rev. 5 | NCI (CGE) |
| --- | --- | --- | --- |
| Respaldo automático con verificación | 8.13 Respaldo de la información | CP-9 Respaldo del sistema | 410-13 num. 11; 410-05 |
| Restauración probada y medida | 8.13 | CP-10 Recuperación y reconstitución; CP-4 Prueba del plan | 410-05 (pruebas de recuperación) |
| Plan de contingencia | 5.29 Seguridad durante una interrupción; 5.30 Preparación de las TIC para la continuidad | CP-2 Plan de contingencia | 410-12 |
| Protección de los respaldos (fuera de `htdocs`, permisos, SHA-256) | 8.13; 8.24 | CP-9(8) Protección criptográfica (parcial: integridad) | 410-13 num. 11 |
