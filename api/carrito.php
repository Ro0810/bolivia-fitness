<?php
/* Carrito de compras guardado en MySQL.
 *
 *  GET  carrito.php?token=XXX            -> contenido del carrito
 *  POST carrito.php  {token, accion, producto_id, cantidad}
 *       accion: nuevo | agregar | cambiar | eliminar | vaciar
 */
require __DIR__ . '/config.php';

try {
    $pdo = conexion();

    /* ---------------- GET: leer el carrito ---------------- */
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $token = texto($_GET['token'] ?? '', 36);
        if ($token === '') {
            $token = nuevo_token();
            obtener_carrito($pdo, $token, true);
        }
        responder(estado_carrito($pdo, $token));
    }

    /* ---------------- POST: modificar el carrito ---------------- */
    $datos  = cuerpo_json();
    $accion = texto($datos['accion'] ?? '', 20);
    $token  = texto($datos['token'] ?? '', 36);

    if ($accion === 'nuevo' || $token === '') {
        $token = nuevo_token();
    }

    $carrito = obtener_carrito($pdo, $token, true);
    if (!$carrito) {
        error_json('No se pudo abrir el carrito', 500);
    }
    $carritoId = (int) $carrito['id'];

    switch ($accion) {
        case 'nuevo':
            break;

        case 'agregar':
        case 'cambiar':
            $productoId = (int) ($datos['producto_id'] ?? 0);
            $delta      = (int) ($datos['cantidad'] ?? 1);
            if ($productoId <= 0) {
                error_json('Producto no valido');
            }

            $st = $pdo->prepare('SELECT precio FROM productos WHERE id = ? AND activo = 1');
            $st->execute([$productoId]);
            $producto = $st->fetch();
            if (!$producto) {
                error_json('El producto no existe', 404);
            }

            $st = $pdo->prepare('SELECT cantidad FROM carrito_items WHERE carrito_id = ? AND producto_id = ?');
            $st->execute([$carritoId, $productoId]);
            $actual = $st->fetchColumn();

            if ($actual === false) {
                // todavia no esta en el carrito
                $nueva = max($delta, 1);
                $ins = $pdo->prepare(
                    'INSERT INTO carrito_items (carrito_id, producto_id, cantidad, precio_unitario)
                     VALUES (?, ?, ?, ?)'
                );
                $ins->execute([$carritoId, $productoId, $nueva, $producto['precio']]);
            } else {
                $nueva = (int) $actual + $delta;
                if ($nueva <= 0) {
                    $del = $pdo->prepare('DELETE FROM carrito_items WHERE carrito_id = ? AND producto_id = ?');
                    $del->execute([$carritoId, $productoId]);
                } else {
                    $upd = $pdo->prepare(
                        'UPDATE carrito_items SET cantidad = ? WHERE carrito_id = ? AND producto_id = ?'
                    );
                    $upd->execute([$nueva, $carritoId, $productoId]);
                }
            }
            break;

        case 'eliminar':
            $productoId = (int) ($datos['producto_id'] ?? 0);
            $del = $pdo->prepare('DELETE FROM carrito_items WHERE carrito_id = ? AND producto_id = ?');
            $del->execute([$carritoId, $productoId]);
            break;

        case 'vaciar':
            $del = $pdo->prepare('DELETE FROM carrito_items WHERE carrito_id = ?');
            $del->execute([$carritoId]);
            break;

        default:
            error_json('Accion no reconocida: ' . $accion);
    }

    // refresca la marca de tiempo del carrito
    $pdo->prepare('UPDATE carritos SET actualizado_en = NOW() WHERE id = ?')->execute([$carritoId]);

    responder(estado_carrito($pdo, $token));
} catch (Throwable $e) {
    error_json('Error en el carrito: ' . $e->getMessage(), 500);
}
