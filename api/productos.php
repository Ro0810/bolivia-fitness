<?php
/* Devuelve el catalogo de productos desde la base de datos. */
require __DIR__ . '/config.php';

try {
    $pdo = conexion();
    // Consulta directa, sin vistas: los hostings gratuitos
    // (InfinityFree, byet.host) no permiten crear vistas.
    $sql = 'SELECT  p.id,
                    p.nombre,
                    c.nombre AS categoria,
                    p.precio,
                    p.descripcion,
                    COALESCE(p.etiqueta, "") AS etiqueta,
                    p.imagen,
                    p.stock
              FROM  productos p
              JOIN  categorias c ON c.id = p.categoria_id
             WHERE  p.activo = 1
          ORDER BY  p.id';
    $filas = $pdo->query($sql)->fetchAll();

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
