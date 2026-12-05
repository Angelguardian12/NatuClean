# Pruebas de carga y fuerza bruta — Apache JMeter

**Proyecto:** NatuClean · **Tema 4 (Seguridad):** Rate Limiting, bloqueo por fuerza bruta y pruebas de carga.

Esta carpeta contiene los planes de prueba JMeter que evidencian la **ausencia de controles de disponibilidad** (sin límite de peticiones, sin bloqueo por intentos fallidos) en la versión vulnerable del sistema.

> ⚠️ **Uso autorizado únicamente.** Ejecuta estas pruebas solo contra tu propia instalación local de laboratorio (`localhost`). No las dirijas a ningún servidor que no te pertenezca.

## Contenido

| Archivo | Descripción |
|---|---|
| `prueba_A_saturacion_login.jmx` | Saturación del endpoint de inicio de sesión. |
| `prueba_B_saturacion_crud.jmx` | Saturación del CRUD más costoso (listado de productos sin paginación). |
| `prueba_C_fuerza_bruta.jmx` | Fuerza bruta contra el login usando un diccionario (`passwords.txt`). |
| `passwords.txt` | Diccionario de 20 contraseñas comunes (la válida, `admin`, va al final). |

---

## 1. Requisitos previos

1. **XAMPP** con **Apache** y **MySQL/MariaDB** iniciados desde el *Control Panel* (ambos en verde).
2. **Base de datos cargada**: la base `natuclean` importada desde `database/natuclean (1).sql` (ver README principal del proyecto, sección 3.4).
3. **Apache JMeter** instalado (requiere **Java 8+**). Descárgalo de <https://jmeter.apache.org/download_jmeter.cgi> y asegúrate de que `jmeter` (o `jmeter.bat` en Windows) esté en el `PATH`, o invócalo con su ruta completa, p. ej. `C:\apache-jmeter\bin\jmeter.bat`.
4. **Comprobación de humo** (la app responde) antes de medir:
   ```bash
   curl -s "http://localhost/NatuClean_SeguridadGrupal/controller/c_productos.php?action=obtener_activos" | head -c 200
   ```
   Debe devolver un JSON con productos.

> Nota: la Prueba B apunta a un endpoint **público** (no requiere sesión). La Prueba A y la C envían credenciales; la contraseña válida de laboratorio es `admin` / `admin`.

---

## 2. Variables configurables (Test Plan)

Los tres planes definen las mismas variables en el *Test Plan → User Defined Variables*. Cámbialas **una sola vez** y aplican a todos los samplers:

| Variable | Valor por defecto | Descripción |
|---|---|---|
| `HOST` | `localhost` | Host de Apache. |
| `PORT` | `80` | Puerto de Apache (si usas otro, p. ej. `8080`, ajústalo aquí). |
| `BASE` | `/NatuClean_SeguridadGrupal` | Ruta base de la app bajo `htdocs`. |

La Prueba C añade además `USER` = `admin` (usuario objetivo de la fuerza bruta).

Para cambiarlas puedes editar el `.jmx` por GUI (ver sección 5) o pasarlas por línea de comandos con `-J`, p. ej. `-JPORT=8080` (requiere que el valor del Test Plan use `${__P(PORT,80)}`; por defecto edítalas en la GUI).

---

## 3. Resumen de parámetros de cada prueba

| Prueba | Hilos | Ramp-up | Iteraciones (loops) | Método | Endpoint objetivo | Cuerpo / datos |
|---|---|---|---|---|---|---|
| **A — Saturación login** | 200 | 5 s | 50 (≈ 10 000 req) | POST | `/controller/c_usuarios.php?action=login` | `username=admin&password=admin` |
| **B — Saturación CRUD** | 150 | 5 s | 100 (≈ 15 000 req) | GET | `/controller/c_productos.php?action=obtener_todos` | — (sin auth) |
| **C — Fuerza bruta** | 50 | 1 s | ∞ (hasta agotar el CSV) | POST | `/controller/c_usuarios.php?action=login` | `username=${USER}&password=${PASS}` (CSV) |

Detalles comunes:
- Todos usan `Content-Type: application/x-www-form-urlencoded` donde envían cuerpo.
- `on sample error = continue`: la prueba no se detiene ante errores 500 provocados por la saturación.
- Cada plan incluye **Summary Report** y **Aggregate Report**, ambos con un archivo CSV de salida configurado (ver sección 4).
- **Prueba C**: el `CSV Data Set Config` lee `passwords.txt` (variable `PASS`) con `recycle=false` y `stopThread=true`, por lo que los hilos se detienen al agotar el diccionario. Una **Response Assertion** marca como acierto cualquier respuesta que contenga `Inicio de sesión exitoso`.

---

## 4. Ejecución en modo consola (Non-GUI) — recomendado para medir

El modo Non-GUI da métricas fiables (la GUI añade sobrecarga). Ejecuta los comandos **desde esta carpeta** (`tests/jmeter/`) para que la Prueba C encuentre `passwords.txt` por ruta relativa.

Cada comando genera un archivo de resultados `.jtl` y un **reporte HTML** en su propia subcarpeta. Los listeners del plan además escriben los CSV `resultados_*_summary.csv` y `resultados_*_aggregate.csv` en el directorio de trabajo.

### Prueba A — Saturación del login
```bash
jmeter -n -t prueba_A_saturacion_login.jmx -l resultados_A.jtl -e -o reporte_A
```

### Prueba B — Saturación del CRUD
```bash
jmeter -n -t prueba_B_saturacion_crud.jmx -l resultados_B.jtl -e -o reporte_B
```

### Prueba C — Fuerza bruta
```bash
jmeter -n -t prueba_C_fuerza_bruta.jmx -l resultados_C.jtl -e -o reporte_C
```

Significado de las banderas:
- `-n` : modo Non-GUI (sin interfaz).
- `-t` : plan de prueba (`.jmx`) a ejecutar.
- `-l` : archivo de resultados crudos (`.jtl`, formato CSV).
- `-e -o <carpeta>` : genera el **dashboard HTML** en `<carpeta>` (debe estar vacía o no existir).

En Windows, si `jmeter` no está en el `PATH`, usa la ruta completa al `.bat`, por ejemplo:
```powershell
C:\apache-jmeter\bin\jmeter.bat -n -t prueba_A_saturacion_login.jmx -l resultados_A.jtl -e -o reporte_A
```

### 📁 Qué se versiona y qué no

Los `.jmx` y `passwords.txt` **sí** se versionan en Git (son la definición de las pruebas). Los artefactos de ejecución **no** deben subirse al repositorio: archívalos en la carpeta de **evidencias** del proyecto (capturas, informes de la auditoría).

Añade al `.gitignore` del proyecto (o crea `tests/jmeter/.gitignore`):
```gitignore
# Resultados de ejecución JMeter (van a la carpeta de evidencias, no al repo)
resultados_*.jtl
resultados_*.csv
reporte_*/
*.log
```

---

## 5. Ejecución desde la interfaz gráfica (GUI) — para la defensa en vivo

Útil para demostrar las pruebas en tiempo real ante el tribunal.

1. Abre JMeter:
   - Windows: ejecuta `bin\jmeter.bat`.
   - Linux/macOS: ejecuta `bin/jmeter`.
2. **File → Open** y selecciona el plan, p. ej. `prueba_A_saturacion_login.jmx`.
   - Para la Prueba C, abre JMeter **desde esta carpeta** o corrige la ruta de `passwords.txt` en el nodo *CSV Data Set Config* si no lo encuentra.
3. (Opcional) Ajusta `HOST`, `PORT`, `BASE` en el **Test Plan → User Defined Variables**.
4. Pulsa **Start** (botón verde ▶) o `Ctrl + R`.
5. Observa en vivo:
   - **Summary Report** / **Aggregate Report**: throughput, latencia media, p90/p99 y **% Error** (sube cuando Apache/MySQL se saturan).
   - Para la Prueba C, el panel **Assertion Results** (añádelo si quieres) muestra qué contraseña produjo `Inicio de sesión exitoso` — evidencia de que **no hubo bloqueo** tras los intentos fallidos.
6. Detén con el botón **Stop** (⏹) o `Ctrl + .`.
7. **Limpia resultados** entre ejecuciones con **Run → Clear All** (`Ctrl + E`) para no mezclar mediciones.

> 💡 Para la memoria de la auditoría, captura throughput, latencia p99 y % de error **antes y después** de que el servidor se degrade: esos números cuantifican el impacto en la disponibilidad y justifican la implementación de rate limiting y bloqueo por intentos.
