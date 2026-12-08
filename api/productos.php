<?php
/* Devuelve el catalogo de productos desde la base de datos. */
require __DIR__ . '/config.php';

try {
    $pdo = conexion();
    $filas = $pdo->query('SELECT * FROM vista_catalogo')->fetchAll();

    $productos = [];
    foreach ($filas as $f) {
        // mismas claves que usa el sitio: id, name, category, price, desc, tag, img
        $productos[] = [
            'id'       => (int) $f['id'],
            'name'     => $f['nombre'],
            'category' => $f['categoria'],
            'price'    => (float) $f['precio'],
            'desc'     => $f['descripcion'],
            'tag'      => $f['etiqueta'],
            'img'      => $f['imagen'],
            'stock'    => (int) $f['stock'],
        ];
    }

    responder(['ok' => true, 'productos' => $productos]);
} catch (Throwable $e) {
    error_json('No se pudo leer el catalogo: ' . $e->getMessage(), 500);
}
