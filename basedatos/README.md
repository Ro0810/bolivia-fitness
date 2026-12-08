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

## Importar en un hosting gratuito (byet.host / InfinityFree)

El hosting crea la base de datos por ti y le pone su propio nombre.
Antes de importar, borrar del archivo estas dos líneas:

```sql
CREATE DATABASE IF NOT EXISTS bolivia_fitness ...
USE bolivia_fitness;
```

Después, seleccionar la base que creó el panel e importar el archivo.
Por último, poner esos datos en `api/config.php`.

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
