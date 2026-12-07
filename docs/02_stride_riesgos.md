# 02 – Modelado de amenazas STRIDE y Matriz de Riesgos inicial

| Campo | Valor |
| --- | --- |
| Tema | 4 – Disponibilidad, saturación de recursos y continuidad del servicio |
| Versión analizada | `v1.0-vulnerable` – estado del repositorio **antes** de aplicar controles |
| Metodología | STRIDE por componente + matriz Probabilidad × Impacto (escala 1-5) |
| Entradas | Código fuente (`config/`, `controller/`, `model/`, `view/`), volcado `database/natuclean (1).sql`, [`01_arquitectura.md`](01_arquitectura.md) y planes JMeter de `tests/jmeter/` |
| Diagrama asociado | [`diagrama_stride.mmd`](diagrama_stride.mmd) |

---

## 1. Alcance y supuestos

- Se analiza la instancia local desplegada sobre XAMPP (Apache 2.4 + PHP 8.2 + MariaDB 10.4) en `http://localhost/NatuClean_SeguridadGrupal`.
- El atacante de referencia es **externo y no autenticado**, con capacidad para generar tráfico HTTP automatizado (JMeter, Hydra, scripts). En un segundo escenario se considera un atacante que **ya obtuvo una sesión** (por fuerza bruta o robo de cookie).
- El énfasis está en la **D** (Denegación de servicio), la **E** (Elevación de privilegios mediante fuerza bruta) y la **R** (Repudio por ausencia de registros), que son las categorías que cubren los controles del Tema 4. Las demás categorías se documentan para completar el modelo y porque varias de ellas agravan la disponibilidad.
- No se modificó código fuente para este análisis; todas las referencias de línea corresponden a `v1.0-vulnerable`.

---

## 2. Inventario de activos críticos

| ID | Activo | Ubicación real | Tipo | Exposición | Propiedad de seguridad principal | Criticidad |
| --- | --- | --- | --- | --- | --- | --- |
| A01 | Endpoint de autenticación | `POST /controller/c_usuarios.php?action=login` → `Usuarios::autenticar()` en `model/m_usuarios.php` | Proceso | Público | Autenticación, disponibilidad | Crítica |
| A02 | Endpoint de registro | `POST /controller/c_usuarios.php?action=register` | Proceso | Público | Disponibilidad, integridad de `tbl_usuarios` | Alta |
| A03 | Login legado por GET | `GET /model/m_login.php?username=..&password=..` | Proceso | Público (accesible directamente bajo `htdocs`) | Confidencialidad de credenciales | Media |
| A04 | Listado de productos (CRUD costoso) | `GET /controller/c_productos.php?action=obtener_todos` → `Productos::obtenerTodos()` | Proceso | Público, sin paginación | Disponibilidad | Crítica |
| A05 | Búsqueda de productos | `GET /controller/c_productos.php?action=buscar&termino=..` | Proceso | Público | Disponibilidad | Alta |
| A06 | Generación de reportes PDF | `GET /controller/c_reportes.php?action=reporte_ventas` (y `reporte_productos`, `reporte_stock_bajo`, `reporte_usuarios`, `reporte_pedido`) → `model/m_reportes.php` + FPDF | Proceso | Admin (sesión) | Disponibilidad | Alta |
| A07 | Operaciones administrativas masivas | `c_productos.php?action=aplicar_iva_global`, `c_usuarios.php?action=eliminar`, `c_productos.php?action=crear` (subida de imágenes) | Proceso | Admin (sesión) | Integridad, no repudio | Alta |
| A08 | Creación de pedidos | `POST /controller/c_pedidos.php?action=crear` → `Pedidos::crear()` (transacción sobre stock) | Proceso | Cliente (sesión) | Integridad, disponibilidad | Media |
| A09 | Sesiones PHP | `session_start()` en la primera línea de cada controlador; archivos `sess_*` en el directorio temporal de XAMPP; cookies `PHPSESSID`, `user_logged_in`, `username`, `user_role` | Almacén de datos | Navegador ↔ servidor | Autenticidad, disponibilidad | Crítica |
| A10 | Servidor Apache/PHP (XAMPP) | Pool de procesos/hilos de Apache, `max_execution_time`, `memory_limit` | Infraestructura | Puerto 80 | Disponibilidad | Crítica |
| A11 | Base de datos MariaDB `natuclean` | Tablas `tbl_usuarios`, `tbl_productos`, `tbl_categorias`, `tbl_pedidos`, `tbl_detalles_pedido` (+ `tbl_recargas`, ausente del volcado) | Almacén de datos | `localhost:3306`, usuario `root` sin contraseña (`config/c_conexion.php:2`) | Disponibilidad, integridad | Crítica |
| A12 | Sistema de archivos | `public/img/productos/`, librería `fpdf182/` (no versionada), registros de Apache (`access.log`, `error.log`) | Almacén de datos | Servidor | Disponibilidad, integridad | Alta |
| A13 | Respaldo de la base de datos | Único volcado manual `database/natuclean (1).sql` | Almacén de datos | Repositorio | Continuidad | Crítica |

---

## 3. Diagrama de flujo de datos y límites de confianza

El diagrama completo está en [`diagrama_stride.mmd`](diagrama_stride.mmd). Se identifican cuatro límites de confianza (TB):

| Límite | Entre | Qué cruza | Controles existentes en `v1.0-vulnerable` |
| --- | --- | --- | --- |
| **TB1** – Internet / red local ↔ navegador | Usuario legítimo o atacante ↔ vistas HTML/JS | Entradas del usuario, scripts automatizados que omiten el frontend | Ninguno: el frontend no es una barrera, cualquier cliente HTTP puede invocar la API directamente |
| **TB2** – Navegador ↔ controladores PHP | `fetch()` desde `public/components/*.js` ↔ `controller/*.php` en Apache | Peticiones HTTP con `?action=`, cookies de sesión y auxiliares | Solo comprobación de sesión/rol (`estaAutenticado()`, `esAdmin()`); sin límite de tasa, sin registro, sin CAPTCHA |
| **TB3** – Controladores ↔ MariaDB | `model/*.php` ↔ BD `natuclean` | Consultas SQL vía `mysqli` | Consultas preparadas en la mayoría de modelos; conexión como `root` sin contraseña |
| **TB4** – Controladores ↔ sistema de archivos | PHP ↔ `sess_*`, `public/img/productos/`, `fpdf182/` | Archivos de sesión, imágenes subidas, librería de reportes | Validación de MIME declarada por el cliente; `mkdir(..., 0777)` |

---

## 4. Análisis STRIDE por componente

Leyenda: **S** Suplantación · **T** Manipulación · **R** Repudio · **I** Divulgación de información · **D** Denegación de servicio · **E** Elevación de privilegios.

### 4.1 Autenticación – `/controller/c_usuarios.php?action=login` y `/model/m_usuarios.php`

| STRIDE | Amenaza | Evidencia en el código |
| --- | --- | --- |
| **E / S** | **Fuerza bruta y relleno de credenciales** contra cuentas administrativas. Un acierto otorga directamente el rol `admin` y acceso a todo el panel. | `procesarLogin()` (`c_usuarios.php:25-66`) no cuenta intentos, no bloquea por IP ni por usuario y no introduce retardos. Nada impide que la prueba C de JMeter (`tests/jmeter/prueba_C_fuerza_bruta.jmx`) recorra el diccionario completo. El volcado contiene dos cuentas `admin` (`admin`, `Anelito`) y la cuenta `admin` usa una contraseña débil de laboratorio. |
| **I → E** | **Enumeración de usuarios**, que reduce el espacio de búsqueda de la fuerza bruta. | `autenticar()` responde mensajes distintos: «Usuario no encontrado.» (`m_usuarios.php:151`), «Contraseña incorrecta.» (`m_usuarios.php:148`) y «Esta cuenta está desactivada» (`m_usuarios.php:140`). |
| **D** | **Saturación del login.** Cada petición ejecuta `password_verify()` sobre un hash bcrypt (costo 10, decenas de ms de CPU) y una consulta a MariaDB; con cientos de hilos concurrentes se agota el pool de Apache y la CPU. | No hay límite de tasa, así que ningún mecanismo rechaza las peticiones de la prueba A (200 hilos × 50 iteraciones ≈ 10 000 peticiones). |
| **D** | **Agotamiento de sesiones.** Cada petición sin cookie crea un archivo `sess_*` nuevo, porque `session_start()` se ejecuta antes de validar nada. | `c_usuarios.php:2` (y la primera línea de todos los controladores). |
| **R** | **Repudio de accesos.** No queda constancia de quién inició sesión, desde qué IP, ni de los intentos fallidos; un ataque de fuerza bruta exitoso es indistinguible de un acceso legítimo. | No existe ninguna llamada de registro en `c_usuarios.php` ni en `m_usuarios.php`. Solo quedaría el `access.log` de Apache, sin el usuario ni el resultado. |
| **S** | **Fijación y robo de sesión.** | No se llama a `session_regenerate_id()` tras el login (`c_usuarios.php:40-45`). Las cookies auxiliares se emiten sin `HttpOnly`, `Secure` ni `SameSite` y duran 7 días (`c_usuarios.php:49-51`). |

### 4.2 Login legado – `/model/m_login.php`

| STRIDE | Amenaza | Evidencia en el código |
| --- | --- | --- |
| **I** | **Credenciales en la URL**, que quedan en el historial del navegador, en proxies y en `access.log` de Apache. | `m_login.php:6-8` lee `$_GET["username"]` y `$_GET["password"]`. |
| **D** | **Segunda superficie de saturación** no contemplada por los controles que se apliquen solo a `c_usuarios.php`. Cada petición abre sesión y conexión a la BD. | El archivo está dentro de `htdocs` y es invocable directamente, aunque el frontend ya no lo use. |
| **E / I** | Respuestas diferenciadas («Usuario no encontrado» / «Contraseña incorrecta») y ausencia de límite de intentos. Hoy el defecto `num_rows` sin `store_result()` (`m_login.php:23`) impide el acceso, pero corregirlo sin más reabriría la vía. | `m_login.php:23-34`. |

### 4.3 CRUD de productos – `/controller/c_productos.php`

| STRIDE | Amenaza | Evidencia en el código |
| --- | --- | --- |
| **D** | **Saturación del endpoint costoso público `obtener_todos`.** Sin autenticación ni paginación: cada petición ejecuta `SHOW COLUMNS FROM tbl_productos LIKE 'iva'` más un `SELECT p.* ... LEFT JOIN tbl_categorias ... ORDER BY p.id DESC` sobre la tabla completa y serializa todo el resultado a JSON. | `c_productos.php:354-357` despacha sin verificar sesión; `m_productos.php:12-31`. La prueba B (150 hilos × 100 iteraciones ≈ 15 000 peticiones) lo explota. |
| **D** | **Búsqueda pública con comodines** `LIKE '%termino%'` sobre `nombre` y `descripcion` (`TEXT`), que no puede usar índices y obliga a un recorrido completo por petición. | `c_productos.php:374`, `m_productos.php:107-112`. |
| **T / R** | **Cambio masivo irreversible de precios** con `aplicar_iva_global`: recalcula todos los productos activos asumiendo un IVA previo del 16 % (`m_productos.php:291-345`). Ejecutarlo dos veces corrompe los precios y no existe registro de quién lo hizo. | Sin auditoría ni respaldo previo a la operación. |
| **D** (FS) | **Llenado de disco por subida de imágenes**: el tipo MIME lo declara el cliente (`$_FILES["imagen"]["type"]`), la extensión se toma del nombre original y el directorio se crea con permisos `0777`. | `c_productos.php:102-129` y `179-206`. |

### 4.4 Reportes – `/controller/c_reportes.php?action=reporte_ventas` y `/model/m_reportes.php`

| STRIDE | Amenaza | Evidencia en el código |
| --- | --- | --- |
| **D** | **Agotamiento de CPU y memoria** con reportes repetidos. Cada petición ejecuta un `JOIN` de cuatro tablas (`tbl_pedidos`, `tbl_usuarios`, `tbl_detalles_pedido`, `tbl_productos`), consultas agregadas para los gráficos y construye el PDF completo en memoria con FPDF. | `m_reportes.php:309-409`. |
| **D** | **Rango de fechas sin acotar.** Con `periodo=personalizado` el atacante fija `fecha_inicio` y `fecha_fin` arbitrarios (p. ej. 1970-2099), forzando el recorrido de toda la historia de ventas. `tbl_pedidos.fecha_pedido` **no tiene índice** en el volcado SQL, por lo que `WHERE p.fecha_pedido BETWEEN ? AND ?` es un recorrido completo. | `c_reportes.php:45-50`, `m_reportes.php:311-316`; índices en `natuclean (1).sql:171-201`. |
| **E → D** | El endpoint solo exige rol `admin`, pero esa barrera cae si prospera la fuerza bruta de §4.1: la cadena *fuerza bruta → sesión admin → saturación de reportes* convierte una debilidad de autenticación en una de disponibilidad. | `c_reportes.php:40-43`. |
| **D** (continuidad) | **Dependencia no versionada**: `require('../fpdf182/fpdf.php')` (`m_reportes.php:2`) produce un error fatal (HTTP 500) si la librería falta; no hay monitoreo que lo detecte. | README, sección 3.5. |
| **I** | Los errores de los modelos devuelven `$this->conexion->error` al cliente (p. ej. `m_usuarios.php:61, 99, 113, 125`), exponiendo estructura interna durante una saturación. | — |

### 4.5 Sesiones PHP (A09)

| STRIDE | Amenaza | Evidencia |
| --- | --- | --- |
| **S** | Reutilización de `PHPSESSID` robado; sin regeneración del identificador ni expiración por inactividad propia de la aplicación. | `c_usuarios.php:40-45`. |
| **T** | Manipulación de `user_role` en el navegador para alterar el menú. El servidor decide con `$_SESSION`, por lo que el impacto es de presentación, pero la cookie induce confusión durante un incidente. | `c_usuarios.php:51`, `public/components/session.js`. |
| **D** | Generación masiva de archivos `sess_*` desde cualquier endpoint, incluso públicos, porque todos los controladores llaman a `session_start()` incondicionalmente. | Primera línea de cada archivo en `controller/`. |

### 4.6 Servidor Apache/PHP – XAMPP (A10)

| STRIDE | Amenaza | Evidencia |
| --- | --- | --- |
| **D** | **Agotamiento del pool de trabajadores** (`MaxRequestWorkers`/`ThreadsPerChild`) por inundación HTTP; ninguna capa (`mod_evasive`, `mod_ratelimit`, proxy inverso) filtra el tráfico antes de PHP. | Configuración por defecto de XAMPP. |
| **D** | **Peticiones lentas** (reportes, búsquedas) que retienen trabajadores hasta `max_execution_time`; la aplicación no fija límites propios (`set_time_limit` no aparece en el código). | — |
| **R** | Los registros de Apache no incluyen la identidad del usuario ni el resultado funcional (login correcto o fallido), y no hay rotación ni revisión. | — |

### 4.7 Base de datos MariaDB `natuclean` (A11) y respaldos (A13)

| STRIDE | Amenaza | Evidencia |
| --- | --- | --- |
| **D** | **Agotamiento de conexiones** (`max_connections`): cada petición PHP abre una conexión nueva en `config/c_conexion.php` y no hay pool ni límite por cliente. | `config/c_conexion.php:2`. |
| **T / D** | **Pérdida de datos en cascada**: `DELETE` de un usuario (`c_usuarios.php?action=eliminar`) arrastra todos sus pedidos y detalles por `ON DELETE CASCADE` (`natuclean (1).sql:245-252`). | Sin papelera ni respaldo previo. |
| **T** | **Condición de carrera en stock**: `Pedidos::crear()` lee el stock con un `SELECT` simple (sin `FOR UPDATE`) y luego lo actualiza; pedidos concurrentes pueden sobrevender. Un pedido con muchos ítems mantiene bloqueos largos. | `m_pedidos.php:105-135`. |
| **E** | **Conexión como `root` sin contraseña**: cualquier fallo de inyección o acceso local tiene privilegios totales sobre el servidor de BD. | `config/c_conexion.php:2`. |
| **D** (continuidad) | **Sin respaldos automatizados**: el único respaldo es el volcado manual del repositorio, que además no contiene `tbl_recargas`. No existe RPO/RTO definido ni prueba de restauración. | `database/natuclean (1).sql`. |
| **R** | Sin tabla de auditoría ni *binlog* habilitado para reconstruir quién modificó o eliminó datos. | — |

### 4.8 Resumen STRIDE por componente

| Componente | S | T | R | I | D | E |
| --- | :-: | :-: | :-: | :-: | :-: | :-: |
| `c_usuarios.php?action=login` / `m_usuarios.php` | ● | | ● | ● | ● | ● |
| `c_usuarios.php?action=register` | | ● | ● | | ● | |
| `m_login.php` (legado) | | | ● | ● | ● | ● |
| `c_productos.php?action=obtener_todos` / `buscar` | | | | | ● | |
| `c_productos.php` (admin: IVA, imágenes) | | ● | ● | | ● | |
| `c_reportes.php?action=reporte_ventas` / `m_reportes.php` | | | ● | ● | ● | ● |
| `c_pedidos.php?action=crear` | | ● | ● | | ● | |
| Sesiones PHP | ● | ● | | | ● | ● |
| Apache/PHP (XAMPP) | | | ● | | ● | |
| MariaDB `natuclean` + respaldos | | ● | ● | | ● | ● |

---

## 5. Matriz de Riesgos Inicial (riesgo inherente, antes de los controles)

**Criterios.** Probabilidad (P) e Impacto (I) en escala 1-5. Nivel = P × I:

| Nivel | Rango P × I |
| --- | --- |
| **Crítico** | 20 – 25 |
| **Alto** | 12 – 19 |
| **Medio** | 6 – 11 |
| **Bajo** | 1 – 5 |

- **Probabilidad:** 5 = explotable sin autenticación con herramientas comunes (cubierto por los planes JMeter); 3 = requiere sesión o condiciones previas; 1 = teórico.
- **Impacto:** 5 = caída total del servicio, control administrativo o pérdida irreversible de datos; 3 = degradación parcial o pérdida acotada; 1 = sin efecto operativo.

| ID Riesgo | Activo / Endpoint afectado | Amenaza STRIDE | Vulnerabilidad detectada en el código | P | I | P×I | Nivel de Riesgo Inherente | Control de Mitigación propuesto |
| --- | --- | --- | --- | :-: | :-: | :-: | --- | --- |
| **R01** | `POST /controller/c_usuarios.php?action=login` → `m_usuarios.php::autenticar()` | **E** (y S) – Fuerza bruta / relleno de credenciales | Sin contador de intentos, bloqueo ni retardo (`c_usuarios.php:25-66`); mensajes que enumeran usuarios (`m_usuarios.php:140-151`); cuentas `admin` con contraseña débil | 5 | 5 | 25 | **Crítico** | **Bloqueo por anomalías** (N intentos fallidos por usuario/IP en ventana de tiempo → bloqueo temporal) + **Rate Limiting HTTP 429** en el login + mensaje genérico de error + **Alerta UI** al administrador |
| **R02** | `POST /controller/c_usuarios.php?action=login`, Apache/PHP | **D** – Saturación del login | `password_verify()` bcrypt por petición sin límite de tasa; `session_start()` antes de validar (crea un `sess_*` por petición) | 5 | 4 | 20 | **Crítico** | **Rate Limiting HTTP 429** por IP con cabecera `Retry-After`, aplicado antes de `session_start()` y de abrir la conexión a BD |
| **R03** | `GET /controller/c_productos.php?action=obtener_todos` | **D** – Saturación de CRUD costoso público | Público, sin paginación; `SHOW COLUMNS` + `SELECT ... JOIN ... ORDER BY` de la tabla completa por petición (`m_productos.php:12-31`) | 5 | 4 | 20 | **Crítico** | **Rate Limiting HTTP 429** por IP (umbral más estricto que para el catálogo estático) + **Alerta UI** cuando se supere el umbral; complemento: paginación y caché |
| **R04** | Todos los endpoints / registro de eventos | **R** – Repudio por falta de logs | No existe registro de logins, fallos, bloqueos ni acciones administrativas (`eliminar`, `aplicar_iva_global`); solo `error_log` en `m_recargas.php` | 5 | 4 | 20 | **Crítico** | Registro centralizado de eventos de seguridad (usuario, IP, acción, resultado, fecha) como base del **Bloqueo por anomalías** y de las **Alertas UI** en el panel administrativo |
| **R05** | `GET /controller/c_reportes.php?action=reporte_ventas` → `m_reportes.php` + FPDF | **D** (vía E) – Agotamiento CPU/memoria por reportes | JOIN de 4 tablas + gráficos + PDF en memoria por petición; `periodo=personalizado` acepta rangos ilimitados; `fecha_pedido` sin índice (`m_reportes.php:309-409`) | 3 | 5 | 15 | **Alto** | **Rate Limiting HTTP 429** por sesión en `c_reportes.php` (p. ej. pocos reportes por minuto) + validación de rango máximo + **Alerta UI** ante ráfagas |
| **R06** | Base de datos `natuclean`, volcado `database/natuclean (1).sql` | **D** – Pérdida de continuidad / datos | Sin respaldos automatizados; único volcado manual incompleto (sin `tbl_recargas`); `ON DELETE CASCADE` de usuarios a pedidos; sin RPO/RTO | 3 | 5 | 15 | **Alto** | **Respaldos automatizados** (`mysqldump` programado, rotación y verificación de restauración) con usuario de BD dedicado; **Alerta UI** si el último respaldo falla o es antiguo |
| **R07** | Sesiones PHP (`PHPSESSID`, `user_role`, archivos `sess_*`) | **S / D** – Fijación de sesión y agotamiento de sesiones | Sin `session_regenerate_id()`; cookies sin `HttpOnly`/`SameSite`, 7 días (`c_usuarios.php:49-51`); `session_start()` incondicional en todos los controladores | 4 | 3 | 12 | **Alto** | **Rate Limiting HTTP 429** previo a `session_start()`; regeneración del ID tras login; atributos seguros de cookie |
| **R08** | `POST /controller/c_usuarios.php?action=register` | **D / T** – Registro masivo automatizado | Registro abierto sin límite ni CAPTCHA; `password_hash()` por petición; crecimiento ilimitado de `tbl_usuarios` | 4 | 3 | 12 | **Alto** | **Rate Limiting HTTP 429** por IP en el registro + **Bloqueo por anomalías** ante altas en ráfaga |
| **R09** | `GET /controller/c_productos.php?action=buscar` | **D** – Consultas `LIKE '%..%'` sin índice | Búsqueda pública con comodín inicial sobre `nombre` y `descripcion` (`m_productos.php:107-112`) | 4 | 3 | 12 | **Alto** | **Rate Limiting HTTP 429** compartido con R03 + longitud mínima/máxima del término |
| **R10** | `c_productos.php?action=aplicar_iva_global`, `c_usuarios.php?action=eliminar` | **T / R** – Cambios masivos irreversibles sin trazabilidad | Recalcula todos los precios asumiendo 16 % previo (`m_productos.php:291-345`); borrado en cascada; sin auditoría | 3 | 4 | 12 | **Alto** | **Respaldos automatizados** (respaldo previo a operaciones masivas) + registro de auditoría + **Alerta UI** |
| **R11** | MariaDB `natuclean` (conexión `root`) | **D / E** – Agotamiento de conexiones y privilegios excesivos | Una conexión nueva por petición como `root` sin contraseña (`config/c_conexion.php:2`) | 3 | 4 | 12 | **Alto** | **Rate Limiting HTTP 429** (reduce conexiones) + usuario de BD con mínimo privilegio, que también usarán los **Respaldos automatizados** |
| **R12** | `GET /model/m_login.php` | **I / D** – Credenciales por GET y superficie paralela | Lee `$_GET["password"]` (`m_login.php:6-8`); invocable directamente; abre sesión y conexión por petición | 3 | 3 | 9 | **Medio** | Retirar o denegar el acceso al archivo; mientras exista, aplicar el mismo **Rate Limiting HTTP 429** y **Bloqueo por anomalías** que al login principal |
| **R13** | `POST /controller/c_pedidos.php?action=crear` | **T / D** – Condición de carrera y bloqueos largos | `SELECT stock` sin `FOR UPDATE` dentro de la transacción; número de ítems sin límite (`m_pedidos.php:105-135`) | 3 | 3 | 9 | **Medio** | **Rate Limiting HTTP 429** por sesión + límite de ítems por pedido; bloqueo de fila en la lectura de stock |
| **R14** | `m_reportes.php` → `fpdf182/` (sistema de archivos) | **D** – Fallo por dependencia ausente sin detección | `require('../fpdf182/fpdf.php')` sin versionar; error fatal HTTP 500 sin aviso | 3 | 3 | 9 | **Medio** | **Alertas UI** de salud del sistema (dependencias, BD, último respaldo) en el panel administrativo |
| **R15** | Respuestas de error de los modelos | **I** – Divulgación de detalles internos | Se devuelve `$this->conexion->error` al cliente (`m_usuarios.php:61, 99, 113, 125`) | 4 | 2 | 8 | **Medio** | Mensajes genéricos al cliente y detalle solo en el registro de eventos que alimenta las **Alertas UI** |
| **R16** | `c_productos.php?action=crear/actualizar` → `public/img/productos/` | **D** – Llenado de disco por subidas | MIME declarado por el cliente, sin límite de tamaño propio, `mkdir(..., 0777)` (`c_productos.php:102-129`) | 2 | 4 | 8 | **Medio** | Límite de tamaño y validación real del tipo; incluir `public/img/productos/` en los **Respaldos automatizados** |

### 5.1 Mapa de calor (riesgo inherente)

| P \ I | 1 | 2 | 3 | 4 | 5 |
| --- | --- | --- | --- | --- | --- |
| **5** | | | | R02, R03, R04 | R01 |
| **4** | | R15 | R07, R08, R09 | | |
| **3** | | | R12, R13, R14 | R10, R11 | R05, R06 |
| **2** | | | | R16 | |
| **1** | | | | | |

**Distribución:** 4 Críticos (R01-R04), 7 Altos (R05-R11), 5 Medios (R12-R16), 0 Bajos.

### 5.2 Trazabilidad riesgo → control del Tema 4

| Control | Riesgos que mitiga | Punto de aplicación en el código |
| --- | --- | --- |
| **Rate Limiting HTTP 429** | R02, R03, R05, R07, R08, R09, R11, R12, R13 | Archivo común incluido al inicio de cada `controller/*.php`, **antes** de `session_start()` y de `include` del modelo |
| **Bloqueo por anomalías** | R01, R08, R12 | `c_usuarios.php::procesarLogin()` y `procesarRegistro()` |
| **Alertas UI** | R01, R03, R04, R05, R06, R10, R14, R15 | Registro de eventos + sección de alertas en `view/admin/v_dashboard_completo.html` |
| **Respaldos automatizados** | R06, R10, R11, R16 | Tarea programada externa (`mysqldump` + copia de `public/img/productos/`), con prueba de restauración |

---

## 6. Guía rápida: importar `diagrama_stride.mmd` en draw.io

1. Abrir <https://app.diagrams.net> (o draw.io Desktop) y crear un diagrama en blanco.
2. Menú **Organizar → Insertar → Avanzado → Mermaid…** (en inglés: *Arrange → Insert → Advanced → Mermaid…*). En versiones recientes también está en el botón **+** de la barra superior → **Avanzado → Mermaid**.
3. Copiar todo el contenido de `docs/diagrama_stride.mmd` y pegarlo en el cuadro de texto. Las líneas que empiezan con `%%` son comentarios y pueden quedarse.
4. Pulsar **Insertar**. draw.io genera el diagrama como una imagen editable asociada al código Mermaid (doble clic para volver a editar el código).
5. Para mover cajas individualmente, seleccionar el diagrama y usar **Organizar → Desagrupar** (*Ungroup*) si la versión lo permite; si no, rehacer solo los límites de confianza con contenedores de línea discontinua roja.
6. Exportar con **Archivo → Exportar como → PNG** (escala 200 %, fondo blanco) y guardarlo como `docs/diagramas/stride_01_trust_boundaries.png` para el informe.

Alternativas: pegar el código en <https://mermaid.live> para una vista previa inmediata y exportar PNG/SVG, o usar la vista previa de Mermaid de VS Code / GitHub, que renderiza el archivo `.mmd` directamente.
