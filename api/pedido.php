<?php
/* Registra un pedido a partir del carrito y lo guarda en MySQL.
 *
 *  POST pedido.php
 *  {token, nombre, celular, email, direccion, ciudad, forma_pago, nota}
 *
 *  Todo ocurre dentro de una transaccion: si algo falla,
 *  no queda ningun registro a medias.
 */
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_json('Este recurso solo acepta POST', 405);
}

try {
    $pdo   = conexion();
    $datos = cuerpo_json();

    $token     = texto($datos['token'] ?? '', 36);
    $nombre    = texto($datos['nombre'] ?? '', 120);
    $celular   = texto($datos['celular'] ?? '', 30);
    $email     = texto($datos['email'] ?? '', 150);
    $direccion = texto($datos['direccion'] ?? '', 255);
    $ciudad    = texto($datos['ciudad'] ?? '', 60);
    $formaPago = texto($datos['forma_pago'] ?? '', 60);
    $nota      = texto($datos['nota'] ?? '', 255);

    if ($nombre === '' || $celular === '' || $email === '' || $direccion === '') {
        error_json('Faltan datos obligatorios del cliente');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        error_json('El correo electronico no es valido');
    }

    $carrito = obtener_carrito($pdo, $token, false);
    if (!$carrito) {
        error_json('El carrito no existe', 404);
    }

    // Lee el contenido del carrito
    $st = $pdo->prepare(
        'SELECT ci.producto_id, p.nombre, ci.cantidad, ci.precio_unitario
           FROM carrito_items ci
           JOIN productos p ON p.id = ci.producto_id
          WHERE ci.carrito_id = ?'
    );
    $st->execute([$carrito['id']]);
    $items = $st->fetchAll();

    if (!$items) {
        error_json('El carrito esta vacio');
    }

    $pdo->beginTransaction();

    // Resuelve los catalogos por nombre (pueden venir vacios)
    $ciudadId = null;
    if ($ciudad !== '') {
        $q = $pdo->prepare('SELECT id FROM ciudades WHERE nombre = ? LIMIT 1');
        $q->execute([$ciudad]);
        $ciudadId = $q->fetchColumn() ?: null;
    }

    $formaPagoId = null;
    if ($formaPago !== '') {
        $q = $pdo->prepare('SELECT id FROM formas_pago WHERE nombre = ? LIMIT 1');
        $q->execute([$formaPago]);
        $formaPagoId = $q->fetchColumn() ?: null;
    }

    // Cliente
    $ins = $pdo->prepare(
        'INSERT INTO clientes (nombre, celular, email, direccion, ciudad_id)
         VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([$nombre, $celular, $email, $direccion, $ciudadId]);
    $clienteId = (int) $pdo->lastInsertId();

    // Total
    $total = 0.0;
    foreach ($items as $it) {
        $total += (float) $it['precio_unitario'] * (int) $it['cantidad'];
    }
    $total = round($total, 2);

    // Codigo unico de pedido: BF-123456
    $codigo = '';
    for ($intento = 0; $intento < 10; $intento++) {
        $tentativo = 'BF-' . substr((string) (int) (microtime(true) * 1000), -6);
        $q = $pdo->prepare('SELECT 1 FROM pedidos WHERE codigo = ?');
        $q->execute([$tentativo]);
        if (!$q->fetchColumn()) {
            $codigo = $tentativo;
            break;
        }
        usleep(1500);
    }
    if ($codigo === '') {
        throw new RuntimeException('No se pudo generar el codigo del pedido');
    }

    // Pedido
    $ins = $pdo->prepare(
        'INSERT INTO pedidos
            (codigo, cliente_id, carrito_id, ciudad_id, direccion_entrega,
             forma_pago_id, nota, total, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, "registrado")'
    );
    $ins->execute([
        $codigo, $clienteId, $carrito['id'], $ciudadId,
        $direccion, $formaPagoId, $nota, $total,
    ]);
    $pedidoId = (int) $pdo->lastInsertId();

    // Detalle del pedido.
    // Si la base tiene el trigger, el stock se descuenta solo.
    // Si no (hostings gratuitos), lo descuenta PHP aqui mismo.
    $usarTrigger = hay_trigger_stock($pdo);
    $bajarStock  = $pdo->prepare(
        'UPDATE productos SET stock = GREATEST(stock - ?, 0) WHERE id = ?'
    );
    $insItem = $pdo->prepare(
        'INSERT INTO pedido_items
            (pedido_id, producto_id, nombre_producto, precio_unitario, cantidad, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($items as $it) {
        $subtotal = round((float) $it['precio_unitario'] * (int) $it['cantidad'], 2);
        $insItem->execute([
            $pedidoId,
            (int) $it['producto_id'],
            $it['nombre'],
            (float) $it['precio_unitario'],
            (int) $it['cantidad'],
            $subtotal,
        ]);
        if (!$usarTrigger) {
            $bajarStock->execute([(int) $it['cantidad'], (int) $it['producto_id']]);
        }
    }

    // El carrito queda cerrado y se vacia
    $pdo->prepare('UPDATE carritos SET estado = "convertido" WHERE id = ?')
        ->execute([$carrito['id']]);
    $pdo->prepare('DELETE FROM carrito_items WHERE carrito_id = ?')
        ->execute([$carrito['id']]);

    $pdo->commit();

    responder([
        'ok'      => true,
        'codigo'  => $codigo,
        'total'   => $total,
        'cliente' => $nombre,
        'ciudad'  => $ciudad,
        'pago'    => $formaPago,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_json('No se pudo registrar el pedido: ' . $e->getMessage(), 500);
}
