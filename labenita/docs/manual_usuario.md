# Manual de usuario — La Benita Restaurante

Guía breve para el equipo del restaurante. No hace falta saber programar.

## 1. La web pública

En el navegador entra a la dirección del sitio (por ejemplo `http://localhost/labenita/` o la URL que te dé informática).

Verás, de arriba abajo:

1. **Cabecera** con el nombre LA BENITA, el menú (Inicio, Nosotros, Menú, Reservas, Galería, Contacto) y el botón dorado **Reservar mesa**.
2. **Portada** con la frase *Pasión por la buena comida* y botones para ver el menú o reservar.
3. **Cuatro promesas**: ingredientes frescos, chefs, ambiente y servicio.
4. **Platos que enamoran**: tarjetas con foto, nombre, texto corto y precio (por ejemplo Ceviche Clásico S/ 36.00).
5. **Reserva tu mesa**: fecha, hora, personas y nombre.
6. **Galería** e **información de contacto** en el pie (Av. La Mar 1234, Miraflores, teléfono y horario 12:00 pm – 11:00 pm).

### Cómo ver el detalle de un plato

1. En **Platos que enamoran**, haz clic en cualquier tarjeta.
2. Se abre una ventana con foto grande, categoría (por ejemplo CRIOLLOS), nombre, precio en dorado, texto largo, ingredientes, tiempo de preparación y el botón verde **Pedir por WhatsApp**.
3. Cierra con la **X** o haciendo clic fuera de la ventana.

Ese detalle se carga en el momento (no está “pintado” a mano en la página): si un plato se desactiva en el panel, dejará de mostrarse como destacado según lo que haya en la base de datos.

### Cómo reservar una mesa

1. Baja a **Reserva tu mesa** o pulsa **Reservar mesa**.
2. Elige fecha (desde hoy), hora, número de personas y tu nombre.
3. Pulsa **Reservar ahora**.
4. Debe aparecer un mensaje verde de confirmación. El local te contactará para cerrar la reserva.

## 2. Cómo entrar al panel (truco de los 5 clics)

El panel **no** aparece en el menú. Así se evita que un comensal llegue por error a la administración.

Pasos:

1. Ve a la **página de inicio** del restaurante.
2. En la esquina **superior izquierda**, localiza el logo **LA BENITA RESTAURANTE** (el círculo dorado + el nombre).
3. Haz **clic cinco veces seguidas** sobre ese logo, sin pausar mucho entre clics (si esperas más de unos dos segundos, el recuento se reinicia).
4. El navegador te lleva a la pantalla **Panel de administración**.
5. Escribe el correo y la contraseña que te asignaron.

Datos de la cuenta de demostración (cámbialos en producción):

| Campo        | Valor                 |
|--------------|-----------------------|
| Correo       | admin@labenita.com    |
| Contraseña   | Admin123!             |

Si te equivocas, verás “Correo o contraseña incorrectos”. Usa **← Volver al sitio** para regresar a la web pública.

Para salir del panel: en la barra izquierda, **Cerrar sesión**.

## 3. Cómo leer el Dashboard

Tras entrar ves un resumen del día.

### Tarjetas de arriba

| Indicador        | Qué significa |
|------------------|---------------|
| **Ventas hoy**   | Suma en soles de los pedidos de hoy (no cancelados). El porcentaje compara con ayer. |
| **Pedidos hoy**  | Cuántos pedidos se registraron hoy. |
| **Reservas hoy** | Reservas cuya **fecha** es hoy (no importa a qué hora se pidieron). |
| **Platos activos** | Platos marcados como disponibles en la carta. El enlace **Ver menú** baja a la cuadrícula de platos. |

Los números salen de la base de datos. En la instalación de prueba ya hay ventas y reservas de ejemplo para que el panel no se vea vacío.

### Gráfico “Ventas de los últimos 7 días”

Línea dorada con un punto por día. Sirve para ver si el fin de semana sube o si un día quedó corto. El eje vertical está en soles.

### Pedidos recientes

Lista de los últimos cinco. Cada fila muestra:

- Miniatura del plato o del pedido
- Número (#1048, etc.)
- Mesa o tipo (salón, para llevar, delivery)
- Importe
- Estado en color:
  - **Verde — Completado**: ya se cobró / entregó
  - **Naranja — En preparación**: cocina todavía trabaja
  - Gris — Pendiente
  - Rojo — Cancelado (si aparece)

### Platos destacados

Cuatro (o más) tarjetas con foto, nombre, categoría y precio. Son los que suelen salir en la home.

### Categorías

Lista (Criollos, Parrillas, Pastas, Ceviches, Entradas, Bebidas) con **cuántos platos activos** tiene cada una y la etiqueta **Activa**.

### Reservas y usuarios

Más abajo hay una tabla de reservas (nombre, fecha, hora, personas, estado) y la cuenta de staff. Las acciones rápidas del final (Agregar plato, Ver reservas, etc.) llevan a esas mismas zonas.

La campana del encabezado con el número **3** es decorativa en esta versión: recuerda revisar pedidos y reservas a mano.

## 4. Actualizar o activar/desactivar un plato

### Encender o apagar un plato destacado

1. En **Platos destacados**, busca la tarjeta.
2. A la derecha del precio hay un **interruptor**.
3. Verde / hacia la derecha = **Activo** (se puede vender y mostrar).
4. Gris / hacia la izquierda = **Inactivo** (sale de la carta activa).
5. El texto debajo del interruptor cambia solo, sin recargar la página.

Úsalo si se acaba un insumo o si un plato es solo de temporada.

### Agregar un plato

1. Pulsa **+ Agregar plato** (arriba de la cuadrícula o en las acciones rápidas).
2. Completa nombre, categoría, textos, ingredientes, precio, tiempo y, si quieres, la URL de una foto.
3. Marca **Destacado en la web** si debe aparecer en “Platos que enamoran”.
4. **Guardar**. Volverás al dashboard con un aviso de éxito.

La foto, si no pones URL, usa una imagen genérica. Informática puede cambiarla después en la base de datos o ampliando el formulario.

### Qué no hace todavía este panel

El botón **+ Nueva categoría** está visible como en el diseño, pero deshabilitado: las categorías se cargan desde la base. Ingredientes, promociones, menú del día, clientes y opiniones son accesos de menú que llevan a las secciones ya existentes o quedan para una siguiente versión.

## 5. Consejos rápidos

- Reserva siempre desde la web con **nombre real**: así el hostess identifica la mesa.
- Si el modal de un plato no abre, comprueba que el servidor PHP y MySQL estén encendidos.
- No compartas la contraseña del panel ni el truco de los 5 clics con personal de sala que no deba editar la carta.
- Cierra sesión al terminar, sobre todo en el computador de caja.

¿Dudas técnicas (instalar la base, cambiar la clave, el WhatsApp del botón)? Revisa `docs/manual_tecnico.md` o pide apoyo a quien mantiene el servidor.
