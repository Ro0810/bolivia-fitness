# Bolivia Fitness

Sitio web de e-commerce fitness: equipamiento, ropa deportiva y suplementos.
HTML, CSS y JavaScript puro, con carrito de compras conectado a **MySQL**.

**Demostración en línea:** https://ro0810.github.io/bolivia-fitness/

---

## El sitio funciona de dos maneras

El modo se detecta solo al abrir la página, sin cambiar nada del diseño.

| Modo | Cuándo se activa | Dónde se guarda el carrito |
|---|---|---|
| **MySQL** | Hay PHP y MySQL detrás (XAMPP, byet.host, hosting propio) | Base de datos `bolivia_fitness` |
| **Local** | No hay servidor PHP (por ejemplo GitHub Pages) | Navegador (`localStorage`) |

GitHub Pages solo publica archivos estáticos: no ejecuta PHP ni MySQL.
Por eso la demostración en línea corre en modo local, y la versión con base
de datos se ejecuta en XAMPP o en un hosting con PHP.

---

## Estructura

```
index.html                     Contenido y estructura de la página
css/style.css                  Colores, tipografías y diseño adaptable
js/script.js                   Catálogo, carrito, pedidos y detección de modo
api/config.php                 Conexión a MySQL y utilidades
api/productos.php              Catálogo de productos
api/carrito.php                Agregar, cambiar, eliminar y vaciar el carrito
api/pedido.php                 Registro del pedido (dentro de una transacción)
basedatos/bolivia_fitness.sql  Base de datos completa: tablas, datos y trigger
```

---

## Instalación con XAMPP

1. Copiar la carpeta del proyecto dentro de `C:\xampp\htdocs\`.
2. Abrir el **Panel de control de XAMPP** e iniciar **Apache** y **MySQL**.
3. Entrar a http://localhost/phpmyadmin
4. Pestaña **Importar** → elegir `basedatos/bolivia_fitness.sql` → **Continuar**.
5. Abrir http://localhost/bolivia-fitness/

Listo. El carrito ya guarda en MySQL.

Si tu MySQL tiene contraseña, cambiala en `api/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NOMBRE', 'bolivia_fitness');
define('DB_USUARIO', 'root');
define('DB_CLAVE', '');
```

---

## Publicar con base de datos en internet (InfinityFree / byet.host)

Estos hostings gratuitos sí incluyen PHP y MySQL.

Usa el archivo **`basedatos/bolivia_fitness_hosting.sql`**, no el otro.

1. Crear la cuenta y el hosting. Te dan un subdominio gratis.
2. Panel → **MySQL Databases** → crear la base de datos. Anotar el
   host, el usuario, la contraseña y el nombre que entrega el panel
   (algo como `if0_12345678_bolivia_fitness`).
3. Panel → **phpMyAdmin** → seleccionar esa base → pestaña **Importar**
   → elegir `basedatos/bolivia_fitness_hosting.sql` → **Continuar**.
4. Editar `api/config.php` con los cuatro datos del paso 2.
5. Subir todos los archivos a `htdocs/` por File Manager o FTP.

### Por qué hay dos archivos .sql

El hosting compartido no da permiso para crear vistas ni triggers, y
la importación falla con el error **#1142**.

| Archivo | Para | Incluye |
|---|---|---|
| `bolivia_fitness.sql` | XAMPP, servidor propio | Tablas, datos, 3 vistas y el trigger |
| `bolivia_fitness_hosting.sql` | InfinityFree, byet.host | Solo tablas y datos |

El sitio funciona igual con cualquiera de los dos: las consultas van
directo a las tablas, y cuando no existe el trigger el descuento de
stock lo hace PHP dentro de la misma transacción del pedido.

## Base de datos

Nueve tablas relacionadas, tres vistas de consulta y un trigger.

| Tabla | Para qué sirve |
|---|---|
| `categorias` | Equipamiento, Suplementos, Ropa deportiva |
| `productos` | Catálogo con precio, etiqueta, imagen y stock |
| `ciudades` | Ciudades de entrega |
| `formas_pago` | Transferencia, QR, contra entrega |
| `carritos` | Un carrito por visitante, identificado por un token |
| `carrito_items` | Productos y cantidades dentro de cada carrito |
| `clientes` | Datos de quien hace el pedido |
| `pedidos` | Cabecera del pedido: código, total, estado |
| `pedido_items` | Detalle del pedido, con el precio del momento de la compra |

**Vistas:** `vista_catalogo`, `vista_carrito_detalle`, `vista_pedidos_detalle`

**Trigger:** `tr_pedido_item_descuenta_stock` descuenta el stock del producto
cada vez que se registra un pedido.

Consultas útiles:

```sql
SELECT * FROM vista_catalogo;
SELECT * FROM vista_pedidos_detalle ORDER BY fecha DESC;
SELECT COUNT(*) AS pedidos, SUM(total) AS monto FROM pedidos;
```

---

## Notas

- El formulario registra pedidos de demostración: no procesa pagos reales.
  Para cobrar de verdad hace falta conectar una pasarela de pago.
- Las imágenes y tipografías se cargan desde internet, así que hace falta
  conexión para verlas.
- Productos y precios son ejemplos editables desde la tabla `productos`.

---

Trabajo académico.
