# 01 – Arquitectura del sistema NatuClean

| Campo | Valor |
| --- | --- |
| Responsable | Alejandro Rivadeneira (Coordinador / Auditor) |
| Tema | 4 – Disponibilidad, defensa ante saturación y continuidad |
| Versión descrita | `v1.0-vulnerable` – estado del repositorio antes de aplicar controles |
| Entorno | Local con XAMPP (Apache 2.4 + PHP 8.2 + MariaDB 10.4) |

---

## 1. Propósito del software

NatuClean es una aplicación web de comercio electrónico para una tienda de productos de limpieza naturales. Ofrece dos perfiles de usuario:

- **Cliente:** consulta el catálogo, gestiona su carrito, registra pedidos, solicita recargas de productos líquidos y edita su perfil.
- **Administrador:** gestiona productos, categorías, usuarios y pedidos, aplica el IVA de forma global y genera reportes en PDF con gráficos.

El sistema cumple los requisitos mínimos de la guía: inicio de sesión de usuarios, módulos CRUD sobre base de datos y un backend propio que expone una API HTTP.

---

## 2. Tecnologías

| Capa | Tecnología | Uso en el sistema |
| --- | --- | --- |
| Presentación | HTML5, CSS3, JavaScript | Vistas estáticas que consumen la API con `fetch()` |
| Librerías cliente | GSAP 3.12.2, ScrollTrigger, Chart.js (CDN) | Animaciones de la portada y gráficos del panel |
| Servidor web | Apache 2.4 (XAMPP) | Sirve archivos estáticos y ejecuta PHP |
| Lógica de negocio | PHP 8.2 sin framework | Controladores y modelos (MVC) |
| Acceso a datos | Extensión `mysqli` | Consultas preparadas y directas |
| Persistencia | MariaDB 10.4 (InnoDB, `utf8mb4`) | Base de datos `natuclean` |
| Reportes | FPDF 1.82 | PDF con tablas, gráficos de barras y pastel |
| Archivos | Sistema de archivos local | Imágenes en `public/img/productos/` |
| Estado del cliente | Cookies y `localStorage` | Indicadores de sesión y carrito de compras |

---

## 3. Estilo arquitectónico

El software sigue una arquitectura **cliente-servidor en tres capas** con patrón **Modelo-Vista-Controlador (MVC) sin framework**:

- **Vista (`view/`, `public/`):** páginas HTML independientes. No se renderizan en el servidor; cargan datos mediante peticiones asíncronas.
- **Controlador (`controller/`):** un archivo por recurso. Cada uno actúa como punto de entrada HTTP y despacha la operación según el parámetro `action` de la URL (`c_productos.php?action=crear`). Verifica la sesión y el rol, y responde en JSON.
- **Modelo (`model/`):** clases que encapsulan las consultas SQL sobre MariaDB. `m_reportes.php` también genera los documentos PDF.
- **Configuración (`config/`):** un único archivo de conexión que todos los modelos incluyen.

No existe un enrutador central ni un punto de entrada único: cada controlador se invoca directamente por su ruta. Esta característica es relevante para el Tema 4, porque cualquier control transversal (limitación de tasa, bloqueo, registro) debe incluirse en **cada** controlador o en un archivo común cargado por todos.

---

## 4. Vista general de componentes

```mermaid
flowchart LR
    subgraph CLIENTE["Navegador del usuario"]
        V1["Vistas públicas<br/>index.html, v_login, v_register"]
        V2["Vistas de cliente<br/>catálogo, carrito, perfil, recargas"]
        V3["Panel administrativo<br/>v_dashboard_completo.html"]
        JS["public/components/*.js<br/>session.js, login.js, h&f.js"]
        LS[("localStorage<br/>carrito")]
        CK[("Cookies<br/>PHPSESSID, user_role,<br/>username, user_logged_in")]
    end

    CDN["CDN externos<br/>GSAP, Chart.js"]

    subgraph SERVIDOR["Servidor local XAMPP"]
        AP["Apache 2.4 + PHP 8.2"]
        subgraph CTRL["Controladores - controller/"]
            CU["c_usuarios.php"]
            CP["c_productos.php"]
            CC["c_categorias.php"]
            CPE["c_pedidos.php"]
            CR["c_reportes.php"]
            CRE["c_recargas.php"]
        end
        subgraph MOD["Modelos - model/"]
            MU["m_usuarios.php"]
            MP["m_productos.php"]
            MC["m_categorias.php"]
            MPE["m_pedidos.php"]
            MR["m_reportes.php + FPDF"]
            MRE["m_recargas.php"]
        end
        CFG["config/c_conexion.php"]
        SES[("Sesiones PHP<br/>$_SESSION")]
        IMG[("public/img/productos/")]
    end

    DB[("MariaDB 10.4<br/>BD natuclean")]

    V1 & V2 & V3 --> JS
    V2 --> LS
    JS --> CK
    V1 & V3 -.-> CDN
    JS -- "fetch HTTP<br/>?action=..." --> AP
    AP --> CU & CP & CC & CPE & CR & CRE
    CU --> MU
    CP --> MP
    CC --> MC
    CPE --> MPE
    CR --> MR
    CRE --> MRE
    CU & CP & CC & CPE & CR --> SES
    CP --> IMG
    MU & MP & MC & MPE & MR --> CFG
    MRE -. "new Conexion()<br/>clase inexistente" .-> CFG
    CFG -- "mysqli<br/>root@localhost" --> DB
```

**Lectura del diagrama.** El navegador carga vistas estáticas y, desde JavaScript, invoca los controladores PHP con `fetch()`. Cada controlador valida la sesión almacenada en el servidor, delega en su modelo y este accede a MariaDB mediante la conexión compartida. El carrito no pasa por el servidor hasta que el cliente confirma el pedido.

---

## 5. Componentes del backend

| Controlador | Modelo | Tablas | Acciones públicas | Acciones protegidas |
| --- | --- | --- | --- | --- |
| `c_usuarios.php` | `m_usuarios.php` | `tbl_usuarios` | `login`, `register`, `logout`, `check_session` | Sesión: `usuario_actual`, `actualizar`, `cambiar_password`. Admin: `obtener_todos`, `obtener_por_id`, `eliminar` |
| `c_productos.php` | `m_productos.php` | `tbl_productos`, `tbl_categorias` | `obtener_todos`, `obtener_activos`, `obtener_por_categoria`, `obtener_por_id`, `buscar` | Admin: `crear`, `actualizar`, `actualizar_stock`, `eliminar`, `cambiar_estado`, `obtener_stock_bajo`, `aplicar_iva_global` |
| `c_categorias.php` | `m_categorias.php` | `tbl_categorias` | `obtener_todas`, `obtener_activas`, `obtener_por_id` | Admin: `crear`, `actualizar`, `eliminar`, `cambiar_estado` |
| `c_pedidos.php` | `m_pedidos.php` | `tbl_pedidos`, `tbl_detalles_pedido`, `tbl_productos` | — | Sesión: `crear`, `cancelar`, `obtener_por_usuario`, `obtener_por_id`. Admin: `obtener_todos`, `obtener_por_estado`, `actualizar_estado`, `reporte_ventas`, `estadisticas` |
| `c_reportes.php` | `m_reportes.php` | Todas (consultas agregadas) | — | Admin: `reporte_productos`, `reporte_ventas`, `reporte_stock_bajo`, `reporte_usuarios`, `reporte_pedido` |
| `c_recargas.php` | `m_recargas.php` | `tbl_recargas` (no existe en el volcado) | — | Sesión: `crear`, `obtener_por_usuario`. Admin: `obtener_todas`, `cambiar_estado` |
| `c_carrito.php` | `m_carrito.php` | `carrito`, `productos`, `categorias` (no existen) | — | No se usa desde el frontend |

Archivos sin uso en el flujo actual: `model/m_login.php` (login legado por GET) y `c_carrito.php` / `m_carrito.php` (el carrito real está en `localStorage`).

---

## 6. Modelo de datos

```mermaid
erDiagram
    tbl_usuarios ||--o{ tbl_pedidos : "realiza"
    tbl_pedidos ||--|{ tbl_detalles_pedido : "contiene"
    tbl_productos ||--o{ tbl_detalles_pedido : "aparece en"
    tbl_categorias |o--o{ tbl_productos : "clasifica"
    tbl_usuarios ||--o{ tbl_recargas : "solicita"
    tbl_productos ||--o{ tbl_recargas : "se recarga"

    tbl_usuarios {
        int id PK
        varchar nombre
        varchar apellido
        varchar email
        varchar username
        varchar password "hash bcrypt"
        varchar telefono
        enum tipo_usuario "admin, cliente"
        timestamp fecha_registro
        tinyint activo
    }
    tbl_categorias {
        int id PK
        varchar nombre
        text descripcion
        tinyint activo
    }
    tbl_productos {
        int id PK
        varchar nombre
        text descripcion
        int categoria_id FK
        decimal precio
        int stock
        int stock_minimo
        blob imagen "nombre de archivo"
        tinyint activo
        tinyint es_recargable
        enum tipo_producto
        decimal precio_recarga
        timestamp fecha_creacion
    }
    tbl_pedidos {
        int id PK
        int usuario_id FK
        timestamp fecha_pedido
        enum estado
        decimal total
        text direccion_envio
        varchar telefono_contacto
        text notas
    }
    tbl_detalles_pedido {
        int id PK
        int pedido_id FK
        int producto_id FK
        int cantidad
        decimal precio_unitario
        decimal subtotal
    }
    tbl_recargas {
        int id PK
        int usuario_id FK
        int producto_id FK
        decimal cantidad_ml
        decimal precio_total
        text notas
        varchar estado
        timestamp fecha_recarga
    }
```

Notas:

- Las claves foráneas de `tbl_pedidos` y `tbl_detalles_pedido` usan `ON DELETE CASCADE`; la de `tbl_productos.categoria_id` usa `ON DELETE SET NULL`.
- `tbl_recargas` se dedujo de las consultas de `m_recargas.php`, porque **no está incluida en el volcado SQL**. Debe crearse antes de probar ese módulo y de diseñar los respaldos.
- Las contraseñas se almacenan con `password_hash(..., PASSWORD_DEFAULT)` (bcrypt, costo 10).

---

## 7. Flujos principales

### 7.1 Inicio de sesión

```mermaid
sequenceDiagram
    actor U as Usuario
    participant V as v_login.html + login.js
    participant C as c_usuarios.php
    participant M as m_usuarios.php
    participant DB as MariaDB

    U->>V: Ingresa usuario y contraseña
    V->>C: POST ?action=login (username, password)
    C->>C: session_start()
    C->>M: autenticar(username, password)
    M->>DB: SELECT ... FROM tbl_usuarios WHERE username = ?
    DB-->>M: Fila con hash bcrypt
    M->>M: password_verify()
    alt Credenciales válidas
        M-->>C: success + datos del usuario
        C->>C: Guarda usuario_id y tipo_usuario en $_SESSION
        C-->>V: 200 JSON + cookies user_role, username (7 días)
        V->>U: Redirige a inicio o al panel admin
    else Credenciales inválidas
        M-->>C: error
        C-->>V: 200 JSON con mensaje de error
    end
    Note over C: v1.0-vulnerable: sin límite de intentos,<br/>sin bloqueo y sin registro del evento
```

### 7.2 Generación de un reporte (endpoint costoso)

```mermaid
sequenceDiagram
    actor A as Administrador
    participant D as v_dashboard_completo.html
    participant C as c_reportes.php
    participant M as m_reportes.php
    participant F as FPDF
    participant DB as MariaDB

    A->>D: Solicita reporte de ventas
    D->>C: GET ?action=reporte_ventas&periodo=mensual&preview=1
    C->>C: Verifica sesión y rol admin
    C->>M: generarReporteVentas(periodo)
    M->>DB: Consultas agregadas por período y categoría
    DB-->>M: Resultados
    M->>F: Tablas, gráfico de barras y gráfico de pastel
    F-->>C: Documento PDF
    C-->>D: 200 application/pdf
```

Este flujo combina varias consultas agregadas con la construcción de gráficos en memoria; por eso es el candidato para la prueba de saturación del «endpoint costoso».

---

## 8. Gestión de sesión y roles

- La autenticación se apoya en la **sesión nativa de PHP** (`PHPSESSID`); el servidor guarda `usuario_id`, `username`, `tipo_usuario` y datos personales en `$_SESSION`.
- La autorización se resuelve en cada controlador con dos funciones: `estaAutenticado()` y `esAdmin()`.
- El frontend usa cookies auxiliares (`user_logged_in`, `username`, `user_role`) para mostrar el menú según el rol; la decisión real de acceso la toma el servidor.
- El cierre de sesión invalida la cookie de sesión, borra las cookies auxiliares y ejecuta `session_destroy()`.

---

## 9. Despliegue local

```mermaid
flowchart TB
    subgraph HOST["Equipo del integrante - Windows / Linux"]
        subgraph XAMPP["XAMPP"]
            APACHE["Apache 2.4 + PHP 8.2<br/>htdocs/NatuClean_SeguridadGrupal"]
            MARIA[("MariaDB 10.4<br/>localhost:3306")]
            PMA["phpMyAdmin"]
        end
        BROWSER["Navegador<br/>http://localhost/NatuClean_SeguridadGrupal"]
        GIT["Repositorio Git local"]
    end
    KALI["VM Kali Linux<br/>red aislada - herramientas de ataque"]
    GH["GitHub<br/>Mt3oAr3/NatuClean_SeguridadGrupal"]

    BROWSER -- "HTTP :80" --> APACHE
    APACHE -- "mysqli" --> MARIA
    PMA --> MARIA
    GIT <-- "push / pull" --> GH
    GIT -. "archivos del proyecto" .-> APACHE
    KALI -. "HTTP :80 - solo pruebas autorizadas" .-> APACHE
```

Los pasos de instalación están en el [`README.md`](../README.md). Las pruebas de ataque se ejecutan únicamente contra la instancia local del grupo, en una red aislada y con datos ficticios.

---

## 10. Superficie relevante para el Tema 4

Esta sección resume los puntos de la arquitectura que sirven de entrada al modelo STRIDE (`docs/02_stride_riesgos.md`) y al diseño de los controles.

| Elemento | Situación en `v1.0-vulnerable` | Relación con el Tema 4 |
| --- | --- | --- |
| `POST c_usuarios.php?action=login` | Sin límite de intentos ni bloqueo | Objetivo de fuerza bruta y saturación (Controles 1 y 2) |
| `GET c_reportes.php?action=reporte_*` | Consultas agregadas + PDF por petición | Endpoint costoso para JMeter (Control 3) |
| `GET c_productos.php?action=buscar` | Público, búsqueda por texto | Endpoint costoso alternativo sin autenticación |
| Controladores sin punto de entrada común | Cada archivo procesa su propia petición | Los middlewares de `src/` deben incluirse en cada controlador |
| Registro de eventos | No existe (solo `error_log` en recargas) | Base del monitoreo y las alertas (Control 2) |
| Base de datos | Un volcado manual, sin respaldos automáticos | Respaldos y restauración probada (Control 4) |
| Conexión a BD | Usuario `root` sin contraseña | Requiere usuario dedicado para los respaldos |
| Continuidad | Sin procedimiento documentado | Plan de contingencia con RTO y RPO (Control 5) |

---

## Anexo – Diagramas exportados

Versiones PNG de los diagramas, para insertarlas en el informe LaTeX:

| Figura | Archivo |
| --- | --- |
| Componentes | `docs/diagramas/arq_01_componentes.png` |
| Modelo de datos | `docs/diagramas/arq_02_modelo_datos.png` |
| Secuencia de inicio de sesión | `docs/diagramas/arq_03_secuencia_login.png` |
| Secuencia de reporte | `docs/diagramas/arq_04_secuencia_reporte.png` |
| Despliegue local | `docs/diagramas/arq_05_despliegue_local.png` |
