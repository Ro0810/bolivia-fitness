<?php
/* =====================================================================
 * BOLIVIA FITNESS - Conexion a la base de datos y utilidades comunes
 * =====================================================================
 * Cambia estos cuatro valores segun donde publiques el sitio.
 *
 *  XAMPP (local):   host 'localhost', usuario 'root', clave ''
 *  InfinityFree / byet.host: usa los datos que te da el panel,
 *      por ejemplo host 'sqlXXX.byethost.com', usuario 'bXX_XXXXXXX'
 * =====================================================================*/

define('DB_HOST', 'sql306.infinityfree.com');
define('DB_NOMBRE', 'if0_43641679_bolivian_fitness');
define('DB_USUARIO', 'if0_43641679');
define('DB_CLAVE', 'TdGDzqmwYl');

/* ------------------------------------------------------------------ */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/** Devuelve la conexion PDO (una sola por peticion). */
function conexion(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NOMBRE . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USUARIO, DB_CLAVE, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

/** Envia una respuesta JSON y termina. */
function responder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Envia un error JSON y termina. */
function error_json(string $mensaje, int $codigo = 400): void
{
    responder(['ok' => false, 'error' => $mensaje], $codigo);
}

/** Lee el cuerpo JSON de la peticion. */
function cuerpo_json(): array
{
    $crudo = file_get_contents('php://input');
    if ($crudo === '' || $crudo === false) {
        return [];
    }
    $datos = json_decode($crudo, true);
    return is_array($datos) ? $datos : [];
}

/** Limpia un texto de entrada. */
function texto($valor, int $max = 255): string
{
    return mb_substr(trim((string) $valor), 0, $max);
}

/**
 * Busca el carrito por su token. Si no existe y $crear es true, lo crea.
 * Devuelve null cuando no existe y no se pidio crearlo.
 */
function obtener_carrito(PDO $pdo, string $token, bool $crear = false): ?array
{
    $sel = $pdo->prepare('SELECT * FROM carritos WHERE token = ? LIMIT 1');
    $sel->execute([$token]);
    $carrito = $sel->fetch();

    if ($carrito) {
        return $carrito;
    }
    if (!$crear) {
        return null;
    }

    $ins = $pdo->prepare('INSERT INTO carritos (token, estado) VALUES (?, "abierto")');
    $ins->execute([$token]);
    $sel->execute([$token]);
    return $sel->fetch() ?: null;
}

/** Genera un token unico para un carrito nuevo. */
function nuevo_token(): string
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

/** Devuelve el contenido completo del carrito con sus totales. */
function estado_carrito(PDO $pdo, string $token): array
{
    $carrito = obtener_carrito($pdo, $token, false);
    if (!$carrito) {
        return ['ok' => true, 'token' => $token, 'items' => [], 'cantidad' => 0, 'total' => 0];
    }

    $sql = 'SELECT ci.producto_id, p.nombre, p.imagen, ci.cantidad,
                   ci.precio_unitario,
                   (ci.cantidad * ci.precio_unitario) AS subtotal
              FROM carrito_items ci
              JOIN productos p ON p.id = ci.producto_id
             WHERE ci.carrito_id = ?
          ORDER BY ci.id';
    $st = $pdo->prepare($sql);
    $st->execute([$carrito['id']]);
    $filas = $st->fetchAll();

    $items = [];
    $cantidad = 0;
    $total = 0.0;
    foreach ($filas as $f) {
        $items[] = [
            'id'       => (int) $f['producto_id'],
            'nombre'   => $f['nombre'],
            'imagen'   => $f['imagen'],
            'qty'      => (int) $f['cantidad'],
            'precio'   => (float) $f['precio_unitario'],
            'subtotal' => (float) $f['subtotal'],
        ];
        $cantidad += (int) $f['cantidad'];
        $total    += (float) $f['subtotal'];
    }

    return [
        'ok'       => true,
        'token'    => $token,
        'items'    => $items,
        'cantidad' => $cantidad,
        'total'    => round($total, 2),
    ];
}

/**
 * Indica si existe el trigger que descuenta el stock.
 * En XAMPP si existe; en hostings gratuitos no se puede crear,
 * asi que el descuento lo hace PHP dentro de la transaccion.
 */
function hay_trigger_stock(PDO $pdo): bool
{
    static $existe = null;
    if ($existe !== null) {
        return $existe;
    }
    try {
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TRIGGERS
              WHERE TRIGGER_SCHEMA = DATABASE()
                AND TRIGGER_NAME   = "tr_pedido_item_descuenta_stock"'
        );
        $st->execute();
        $existe = ((int) $st->fetchColumn()) > 0;
    } catch (Throwable $e) {
        $existe = false;
    }
    return $existe;
}
