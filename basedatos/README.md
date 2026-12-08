# Base de datos `bolivia_fitness`

Archivo a importar: **`bolivia_fitness.sql`**

Contiene todo junto: creación de la base, las nueve tablas, los datos
iniciales (los mismos ocho productos que muestra el sitio), tres vistas
de consulta y un trigger de stock.

## Importar en XAMPP

Por phpMyAdmin:

1. http://localhost/phpmyadmin
2. Pestaña **Importar**
3. **Seleccionar archivo** → `bolivia_fitness.sql`
4. **Continuar**

O por consola:

```bash
mysql -u root -p < bolivia_fitness.sql
```

## Importar en un hosting gratuito (InfinityFree / byet.host)

Usar **`bolivia_fitness_hosting.sql`**.

Es el mismo contenido pero sin `CREATE DATABASE`, sin vistas y sin
trigger, porque el hosting compartido no da permiso para crearlos y la
importación se corta con el error:

```
#1142 - CREATE VIEW comando denegado a usuario 'if0_xxxxxxxx'@'...'
```

Pasos:

1. Panel del hosting → **phpMyAdmin**
2. Seleccionar a la izquierda la base que creó el panel
3. Pestaña **Importar** → `bolivia_fitness_hosting.sql` → **Continuar**
4. Poner los datos del panel en `api/config.php`

Si antes te quedó una importación a medias, no pasa nada: el archivo
empieza borrando las tablas, así que puedes volver a importarlo encima.

## Diagrama de relaciones

![Modelo entidad-relación](modelo_bolivia_fitness.png)

El modelo editable está en **`modelo_bolivia_fitness.drawio`**.

Para abrirlo:

- En línea: entrar a https://app.diagrams.net → *Abrir archivo existente* →
  elegir `modelo_bolivia_fitness.drawio`
- En Visual Studio Code: instalar la extensión **Draw.io Integration**
  (*hediet.vscode-drawio*) y hacer doble clic en el archivo
- En la aplicación de escritorio draw.io: *Archivo* → *Abrir*

Las tablas están agrupadas por color:

| Color | Grupo | Tablas |
|---|---|---|
| Verde | Catálogo | `categorias`, `productos` |
| Azul | Carrito | `carritos`, `carrito_items` |
| Naranja | Pedidos | `clientes`, `pedidos`, `pedido_items` |
| Morado | Catálogos auxiliares | `ciudades`, `formas_pago` |

## Comprobar que quedó bien instalada

```sql
USE bolivia_fitness;
SHOW TABLES;                    -- deben salir 9 tablas
SELECT * FROM vista_catalogo;   -- deben salir 8 productos
```
