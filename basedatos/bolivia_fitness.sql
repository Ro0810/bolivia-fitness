-- =====================================================================
--  BOLIVIA FITNESS - Base de datos del carrito de compras
--  Motor: MySQL 5.7+ / MariaDB 10.3+  (compatible con XAMPP e InfinityFree)
--  Codificacion: utf8mb4
-- =====================================================================
--  Para instalar en XAMPP:
--    1. Abrir http://localhost/phpmyadmin
--    2. Pestania "Importar" -> elegir este archivo -> Continuar
--  O por consola:
--    mysql -u root -p < bolivia_fitness.sql
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS bolivia_fitness
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bolivia_fitness;

DROP TABLE IF EXISTS pedido_items;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS carrito_items;
DROP TABLE IF EXISTS carritos;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS formas_pago;
DROP TABLE IF EXISTS ciudades;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- CATALOGOS
-- ---------------------------------------------------------------------

CREATE TABLE ciudades (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(60)  NOT NULL,
  activo  TINYINT(1)   NOT NULL DEFAULT 1,
  UNIQUE KEY uq_ciudad_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE formas_pago (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(60)  NOT NULL,
  activo  TINYINT(1)   NOT NULL DEFAULT 1,
  UNIQUE KEY uq_forma_pago_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorias (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(60)  NOT NULL,
  activo  TINYINT(1)   NOT NULL DEFAULT 1,
  UNIQUE KEY uq_categoria_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- PRODUCTOS
-- ---------------------------------------------------------------------

CREATE TABLE productos (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  categoria_id  INT            NOT NULL,
  nombre        VARCHAR(120)   NOT NULL,
  descripcion   VARCHAR(255)   NOT NULL DEFAULT '',
  precio        DECIMAL(10,2)  NOT NULL,
  etiqueta      VARCHAR(30)    NULL,          -- Popular / Destacado / Nuevo
  imagen        VARCHAR(500)   NOT NULL DEFAULT '',
  stock         INT            NOT NULL DEFAULT 0,
  activo        TINYINT(1)     NOT NULL DEFAULT 1,
  creado_en     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_producto_categoria
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_producto_precio CHECK (precio >= 0),
  CONSTRAINT ck_producto_stock  CHECK (stock  >= 0),
  KEY idx_producto_categoria (categoria_id),
  KEY idx_producto_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- CARRITO
-- El carrito se identifica por un token que el navegador guarda.
-- Asi el mismo carrito sobrevive aunque el usuario recargue la pagina.
-- ---------------------------------------------------------------------

CREATE TABLE carritos (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  token          CHAR(36)   NOT NULL,
  estado         ENUM('abierto','convertido','abandonado')
                 NOT NULL DEFAULT 'abierto',
  creado_en      TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP
                 ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_carrito_token (token),
  KEY idx_carrito_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE carrito_items (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  carrito_id      INT            NOT NULL,
  producto_id     INT            NOT NULL,
  cantidad        INT            NOT NULL DEFAULT 1,
  precio_unitario DECIMAL(10,2)  NOT NULL,
  agregado_en     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_item_carrito
    FOREIGN KEY (carrito_id) REFERENCES carritos(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_item_producto
    FOREIGN KEY (producto_id) REFERENCES productos(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT ck_item_cantidad CHECK (cantidad > 0),
  -- un producto aparece una sola vez por carrito: se suma la cantidad
  UNIQUE KEY uq_carrito_producto (carrito_id, producto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- CLIENTES Y PEDIDOS
-- ---------------------------------------------------------------------

CREATE TABLE clientes (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(120)  NOT NULL,
  celular    VARCHAR(30)   NOT NULL,
  email      VARCHAR(150)  NOT NULL,
  direccion  VARCHAR(255)  NOT NULL,
  ciudad_id  INT           NULL,
  creado_en  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cliente_ciudad
    FOREIGN KEY (ciudad_id) REFERENCES ciudades(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  KEY idx_cliente_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pedidos (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  codigo            VARCHAR(20)    NOT NULL,   -- BF-123456
  cliente_id        INT            NOT NULL,
  carrito_id        INT            NULL,
  ciudad_id         INT            NULL,
  direccion_entrega VARCHAR(255)   NOT NULL,
  forma_pago_id     INT            NULL,
  nota              VARCHAR(255)   NOT NULL DEFAULT '',
  total             DECIMAL(10,2)  NOT NULL,
  estado            ENUM('registrado','confirmado','enviado','entregado','cancelado')
                    NOT NULL DEFAULT 'registrado',
  creado_en         TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pedido_codigo (codigo),
  CONSTRAINT fk_pedido_cliente
    FOREIGN KEY (cliente_id) REFERENCES clientes(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pedido_carrito
    FOREIGN KEY (carrito_id) REFERENCES carritos(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_pedido_ciudad
    FOREIGN KEY (ciudad_id) REFERENCES ciudades(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_pedido_forma_pago
    FOREIGN KEY (forma_pago_id) REFERENCES formas_pago(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_pedido_total CHECK (total >= 0),
  KEY idx_pedido_estado (estado),
  KEY idx_pedido_fecha (creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pedido_items (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id       INT            NOT NULL,
  producto_id     INT            NULL,
  -- se guarda el nombre y el precio del momento de la compra,
  -- para que el historial no cambie si luego se edita el producto
  nombre_producto VARCHAR(120)   NOT NULL,
  precio_unitario DECIMAL(10,2)  NOT NULL,
  cantidad        INT            NOT NULL,
  subtotal        DECIMAL(10,2)  NOT NULL,
  CONSTRAINT fk_pedido_item_pedido
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pedido_item_producto
    FOREIGN KEY (producto_id) REFERENCES productos(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_pedido_item_cantidad CHECK (cantidad > 0),
  KEY idx_pedido_item_pedido (pedido_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  DATOS INICIALES
--  Son exactamente los mismos productos, precios, descripciones,
--  etiquetas e imagenes que ya muestra el sitio. No cambia nada visual.
-- =====================================================================

INSERT INTO ciudades (nombre) VALUES
  ('La Paz'), ('El Alto'), ('Santa Cruz'), ('Cochabamba'), ('Oruro'),
  ('Potosí'), ('Sucre'), ('Tarija'), ('Trinidad'), ('Cobija'), ('Otra');

INSERT INTO formas_pago (nombre) VALUES
  ('Transferencia bancaria'), ('QR'), ('Pago contra entrega (coordinar)');

INSERT INTO categorias (nombre) VALUES
  ('Equipamiento'), ('Suplementos'), ('Ropa deportiva');

INSERT INTO productos (id, categoria_id, nombre, descripcion, precio, etiqueta, imagen, stock) VALUES
  (1, 1, 'Mancuernas ajustables',       'Par de mancuernas para entrenamiento en casa.',      280.00, 'Popular',
      'https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?auto=format&fit=crop&w=700&q=80', 25),
  (2, 1, 'Mat de yoga antideslizante',  'Superficie cómoda para yoga y estiramientos.',        95.00, NULL,
      'https://images.unsplash.com/photo-1592432678016-e910b452f9a2?auto=format&fit=crop&w=700&q=80', 40),
  (3, 1, 'Botella deportiva',           'Botella reutilizable para hidratarte al entrenar.',   65.00, NULL,
      'https://images.unsplash.com/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=700&q=80', 60),
  (4, 2, 'Whey Protein',                'Proteína en polvo para complementar tu nutrición.',  320.00, 'Destacado',
      'https://images.unsplash.com/photo-1593095948071-474c5cc2989d?auto=format&fit=crop&w=700&q=80', 30),
  (5, 2, 'Creatina monohidratada',      'Suplemento deportivo en presentación práctica.',     185.00, NULL,
      'https://images.unsplash.com/photo-1579722821273-0f6c7d44362f?auto=format&fit=crop&w=700&q=80', 35),
  (6, 3, 'Camiseta training',           'Camiseta ligera y cómoda para tus rutinas.',         110.00, 'Nuevo',
      'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=700&q=80', 50),
  (7, 1, 'Guantes de gimnasio',         'Agarre cómodo y protección durante tus ejercicios.',  75.00, NULL,
      'https://images.unsplash.com/photo-1584735935682-2f2b69dff9d2?auto=format&fit=crop&w=700&q=80', 45),
  (8, 3, 'Short deportivo',             'Diseño versátil para entrenar con libertad.',        125.00, NULL,
      'https://images.unsplash.com/photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=700&q=80', 40);

-- =====================================================================
--  VISTAS DE CONSULTA
-- =====================================================================

-- Catalogo tal como lo consume el sitio
CREATE OR REPLACE VIEW vista_catalogo AS
SELECT  p.id,
        p.nombre,
        c.nombre AS categoria,
        p.precio,
        p.descripcion,
        COALESCE(p.etiqueta, '') AS etiqueta,
        p.imagen,
        p.stock
FROM    productos p
JOIN    categorias c ON c.id = p.categoria_id
WHERE   p.activo = 1
ORDER BY p.id;

-- Contenido de cada carrito con sus totales
CREATE OR REPLACE VIEW vista_carrito_detalle AS
SELECT  ca.token,
        ca.estado,
        p.id            AS producto_id,
        p.nombre        AS producto,
        ci.cantidad,
        ci.precio_unitario,
        (ci.cantidad * ci.precio_unitario) AS subtotal
FROM    carritos ca
JOIN    carrito_items ci ON ci.carrito_id = ca.id
JOIN    productos p      ON p.id = ci.producto_id;

-- Pedidos con el detalle de sus productos
CREATE OR REPLACE VIEW vista_pedidos_detalle AS
SELECT  ped.codigo,
        ped.creado_en        AS fecha,
        cl.nombre            AS cliente,
        cl.celular,
        cl.email,
        ciu.nombre           AS ciudad,
        ped.direccion_entrega,
        fp.nombre            AS forma_pago,
        pi.nombre_producto,
        pi.cantidad,
        pi.precio_unitario,
        pi.subtotal,
        ped.total            AS total_pedido,
        ped.estado
FROM    pedidos ped
JOIN    clientes cl      ON cl.id  = ped.cliente_id
JOIN    pedido_items pi  ON pi.pedido_id = ped.id
LEFT JOIN ciudades ciu   ON ciu.id = ped.ciudad_id
LEFT JOIN formas_pago fp ON fp.id  = ped.forma_pago_id;

-- =====================================================================
--  TRIGGER: descontar stock cuando se confirma un pedido
-- =====================================================================

DROP TRIGGER IF EXISTS tr_pedido_item_descuenta_stock;
DELIMITER $$
CREATE TRIGGER tr_pedido_item_descuenta_stock
AFTER INSERT ON pedido_items
FOR EACH ROW
BEGIN
  IF NEW.producto_id IS NOT NULL THEN
    UPDATE productos
       SET stock = GREATEST(stock - NEW.cantidad, 0)
     WHERE id = NEW.producto_id;
  END IF;
END$$
DELIMITER ;
