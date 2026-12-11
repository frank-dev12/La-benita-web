# Manual técnico — La Benita Restaurante

Sitio en **PHP puro** (sin frameworks), **HTML5**, **CSS3**, **JavaScript ES6** y **MySQL**. Bootstrap 5 y Chart.js se cargan por CDN.

## 1. Arquitectura

```
labenita/
├── index.php                 Página pública (menú, reservas, galería)
├── obtener_plato.php         API JSON de un plato (modal)
├── conexion.php              PDO + UTF-8 + errores
├── schema.sql                Base labenita_db y datos de prueba
├── includes/
│   ├── header.php
│   ├── footer.php            Incluye el modal de plato
│   └── db_functions.php      Consultas reutilizables
├── assets/
│   ├── css/style.css
│   ├── js/main.js            Modal + 5 clics al logo
│   ├── js/admin.js           Chart.js, interruptores, filtros y formularios del panel
│   └── img/
├── admin/
│   ├── login.php             Acceso (CSRF + límite de intentos)
│   ├── dashboard.php         Resumen: KPIs, ventas, pedidos, agenda del día
│   ├── platos.php            Carta completa: crear, editar, activar, destacar; categorías
│   ├── reservas.php          Agenda de reservas: filtros, búsqueda, confirmar/cancelar
│   ├── api.php               Acciones AJAX (JSON) del panel
│   ├── logout.php            Cierre de sesión (solo POST con CSRF)
│   └── includes/
│       ├── header_admin.php
│       └── footer_admin.php
└── docs/
    ├── manual_tecnico.md
    └── manual_usuario.md
```

Flujo típico:

1. El navegador pide `index.php`.
2. PHP abre la sesión de datos con PDO (`conexion.php`) y pide platos destacados (`db_functions.php`).
3. El HTML se arma con `header.php` + cuerpo + `footer.php`.
4. Al hacer clic en una tarjeta, `main.js` llama a `obtener_plato.php?id=`.
5. El panel vive en `/admin/`. Solo entra quien pasó por `login.php` y tiene `$_SESSION['admin_id']`.

No hay un enlace visible al administrador en la web pública. El acceso es el contador de clics del logo (sección 5).

## 2. Requisitos

- PHP 8.0 o superior (`declare(strict_types=1)`, `match`, PDO MySQL).
- MySQL 5.7+ / MariaDB 10.3+ con `utf8mb4`.
- Servidor web: Apache (XAMPP/WAMP/Laragon) o `php -S localhost:8080` en la raíz del proyecto.
- Extensiones: `pdo_mysql`, `session`, `json`.

Coloca la carpeta `labenita` en `htdocs` (XAMPP) o sirve esa carpeta como document root.

## 3. Importar `schema.sql`

El script crea la base **`labenita_db`**, las tablas y filas de demostración.

### phpMyAdmin

1. Abre phpMyAdmin.
2. Pestaña **Importar**.
3. Elige `schema.sql`.
4. Ejecuta. Debe aparecer `labenita_db` con `usuarios`, `categorias`, `platos`, `reservas` y `pedidos`.

### Consola

```bash
mysql -u root -p < schema.sql
```

Tablas:

| Tabla        | Rol |
|--------------|-----|
| `usuarios`   | Staff. La contraseña se guarda con bcrypt. |
| `categorias` | Agrupan platos (Criollos, Parrillas, etc.). |
| `platos`     | Carta: precio, imagen, ingredientes, destacado, activo. |
| `reservas`   | Reservas del formulario público. |
| `pedidos`    | Ventas/pedidos para KPIs y el gráfico de 7 días. |

Usuario semilla:

- Correo: `admin@labenita.com`
- Contraseña: `Admin123!`
- Hash en SQL: bcrypt (`$2y$10$…`), pensado para `password_verify()`.

Para generar otro hash en PHP:

```php
echo password_hash('TuClaveSegura', PASSWORD_DEFAULT);
```

Luego actualiza la columna `usuarios.password`.

## 4. Configurar `conexion.php`

Por defecto usa XAMPP:

- Host: `localhost`
- Base: `labenita_db`
- Usuario: `root`
- Contraseña: vacía

Puedes sobreescribir con variables de entorno sin editar código:

- `LABENITA_DB_HOST`
- `LABENITA_DB_NAME`
- `LABENITA_DB_USER`
- `LABENITA_DB_PASS`

La conexión es **PDO** con:

- `ERRMODE_EXCEPTION`
- `FETCH_ASSOC`
- prepares nativas (`EMULATE_PREPARES = false`)
- `SET NAMES utf8mb4`

Si MySQL no responde, la página muestra un error HTML; las peticiones JSON (`obtener_plato.php` o AJAX del dashboard) reciben `{ "ok": false, "mensaje": "..." }`.

## 5. Sesión administrativa

1. `admin/login.php` inicia la sesión con `iniciarSesion()` (cookie `HttpOnly`, `SameSite=Lax`).
2. Si ya existe `$_SESSION['admin_id']`, redirige al dashboard.
3. POST: busca el usuario por correo (consulta preparada) y valida con `password_verify($password, $hash)`.
4. Si coincide: `session_regenerate_id(true)` y se guardan `admin_id`, `admin_nombre`, `admin_email`, `admin_rol`.
5. Cada página del panel llama a `requerirSesionAdmin()`. Sin sesión, `Location: login.php`.
6. **Inactividad:** tras 30 minutos sin actividad (`ADMIN_INACTIVIDAD_SEG`) la sesión se cierra y se muestra un aviso en el login.
7. **Límite de intentos:** 5 fallos desde la misma IP bloquean el login 5 minutos (`LOGIN_MAX_INTENTOS`, `LOGIN_BLOQUEO_SEG`). El contador se guarda en el directorio temporal del sistema.
8. `logout.php` solo acepta POST con token CSRF (el botón del menú lateral); vacía `$_SESSION`, caduca la cookie y destruye la sesión.

No expongas `conexion.php` ni este manual en un entorno real sin HTTPS y sin cambiar la contraseña semilla.

## 6. Huevo de pascua: 5 clics en el logo

Archivo: `assets/js/main.js`.

- El logo del header público tiene `id="logo-labenita"`.
- Cada clic incrementa un contador.
- Si pasan **2,5 segundos** sin clic, el contador vuelve a 0 (clics *consecutivos*).
- Al llegar a **exactamente 5**, redirige a `admin/login.php`.

No hay botón “Admin”, ni `rel` especial, ni texto en el menú. El `title` del logo es solo el nombre del restaurante.

El logo del footer **no** dispara el contador, solo el del header.

## 7. API JSON del modal

**Endpoint:** `GET obtener_plato.php?id={entero}`

**Respuesta 200:**

```json
{
  "ok": true,
  "plato": {
    "id": 2,
    "nombre": "Lomo Saltado",
    "descripcion": "...",
    "descripcion_corta": "...",
    "ingredientes": "Lomo de res, cebolla roja, ...",
    "tiempo_preparacion": "25 - 30 minutos",
    "precio": 42,
    "precio_formato": "S/ 42.00",
    "imagen": "https://...",
    "categoria": "Criollos",
    "activo": true,
    "destacado": true
  }
}
```

Errores: `400` (id inválido) o `404` (no existe), siempre con `ok: false`.

En la web, cada tarjeta tiene `data-plato-id`. `fetch` rellena el modal Bootstrap (`#modalPlato`): imagen, badge de categoría, título, precio, descripción, ingredientes, tiempo y el enlace `https://wa.me/51987654321?text=...`.

## 8. Dashboard

- KPIs: ventas, pedidos y reservas de **hoy** vs **ayer**; platos con `activo = 1`.
- Gráfico: `obtenerVentas7Dias()` → `window.LABENITA_CHART` → Chart.js (línea dorada).
- Aviso de reservas pendientes (banner + campana con las 5 próximas).
- Pedidos recientes con selector de estado (`api.php`, `accion=estado_pedido`).
- Agenda de hoy con hora, comensales y estado de cada reserva.

### Platos (`platos.php`)

- Tabla con todos los platos, filtros por texto, categoría y estado (en el navegador).
- Crear / editar en un modal; validación en servidor con `validarPlato()`. Si hay errores, el modal se reabre con los datos.
- Interruptores sin recargar vía `api.php`: `toggle_plato` (visible en la web), `toggle_destacado` (portada), `toggle_categoria`.

### Reservas (`reservas.php`)

- Pestañas: Hoy, Próximas, Por confirmar, Pasadas, Todas (`obtenerReservasFiltradas()`), agrupadas por día.
- Búsqueda por nombre, teléfono o correo.
- Flujo de estados: pendiente → confirmada → atendida; cancelar (con confirmación) y reabrir.
- Botón de WhatsApp con mensaje de confirmación prellenado (`enlaceWhatsapp()`).

### `api.php`

`POST` con `accion`, `id`, `valor` (0/1) o `estado`, y `csrf`. Responde `{"ok": bool, "mensaje": string}`; 401 sin sesión, 403 con token inválido.

Las imágenes de demostración salen de Unsplash (URLs en `schema.sql`). Sustitúyelas por archivos en `assets/img/` cuando tengas fotos propias.

## 9. Reservas públicas

`index.php` acepta POST `accion=reservar` (fecha, hora, personas, nombre, teléfono), valida con `validarReserva()` e inserta en `reservas` con estado `pendiente`. El equipo las confirma desde `admin/reservas.php`.

## 10. Seguridad (mínimo de este proyecto)

- Consultas preparadas PDO.
- `htmlspecialchars` vía `h()` en la salida.
- Contraseñas solo en hash.
- Panel detrás de sesión.
- IDs del API validados como entero.
- Token CSRF en todos los formularios y acciones AJAX.
- Límite de intentos de login y cierre de sesión por inactividad.

Pendiente en un despliegue real: HTTPS (y `cookie_secure`), permisos de archivos, no usar `root` sin clave, cambiar la contraseña semilla.

## 11. Arranque rápido (PHP built-in)

En la carpeta del proyecto:

```bash
php -S localhost:8080
```

Abre `http://localhost:8080/index.php`.
