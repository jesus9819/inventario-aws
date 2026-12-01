<?php
require_once __DIR__ . '/config.php';

// ---------- Conexión a MySQL (PDO + prepared statements) ----------
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ]);
    }
    return $pdo;
}

// ---------- Identidad del servidor (metadatos EC2, IMDSv2) ----------
function imds(string $ruta): string
{
    static $token = null;
    if ($token === null) {
        $ctx = stream_context_create(['http' => [
            'method'  => 'PUT',
            'header'  => "X-aws-ec2-metadata-token-ttl-seconds: 300\r\n",
            'timeout' => 1,
        ]]);
        $token = @file_get_contents('http://169.254.169.254/latest/api/token', false, $ctx) ?: '';
    }
    $ctx = stream_context_create(['http' => [
        'header'  => "X-aws-ec2-metadata-token: $token\r\n",
        'timeout' => 1,
    ]]);
    $valor = @file_get_contents('http://169.254.169.254/latest/meta-data/' . $ruta, false, $ctx);
    return $valor === false ? 'n/d' : trim($valor);
}

function servidor(): array
{
    static $info = null;
    if ($info === null) {
        $info = [
            'nombre'    => imds('tags/instance/Name'),
            'hostname'  => gethostname(),
            'ip'        => imds('local-ipv4'),
            'instancia' => imds('instance-id'),
            'zona'      => imds('placement/availability-zone'),
        ];
    }
    return $info;
}

// ---------- Utilidades ----------
function h($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function redirigir(string $msg, string $srv = ''): void
{
    $url = 'index.php?msg=' . urlencode($msg);
    if ($srv !== '') {
        $url .= '&srv=' . urlencode($srv);
    }
    header('Location: ' . $url);
    exit;
}

function registrar_error(Throwable $e): void
{
    // Se escribe en /var/log/apache2/error.log del servidor que atendió
    error_log('[inventario][' . servidor()['nombre'] . '] ' . $e->getMessage());
}

const MENSAJES = [
    'creado'        => ['ok',    'Producto creado correctamente.'],
    'editado'       => ['ok',    'Producto actualizado correctamente.'],
    'eliminado'     => ['ok',    'Producto eliminado correctamente.'],
    'no_encontrado' => ['error', 'El producto no existe (puede que ya haya sido eliminado).'],
    'error_db'      => ['error', 'No fue posible completar la operación por un error de base de datos.'],
    'id_invalido'   => ['error', 'Identificador de producto no válido.'],
];

// ---------- Validación ----------
function validar(array $p): array
{
    $e = [];
    $len = mb_strlen($p['nombre']);
    if ($len < 2 || $len > 100) {
        $e['nombre'] = 'El nombre debe tener entre 2 y 100 caracteres.';
    }
    if ($p['categoria'] === '' || mb_strlen($p['categoria']) > 50) {
        $e['categoria'] = 'Categoría obligatoria (máx. 50 caracteres).';
    }
    if (!is_numeric($p['precio']) || (float) $p['precio'] < 0 || (float) $p['precio'] > 99999999.99) {
        $e['precio'] = 'El precio debe ser un número entre 0 y 99.999.999,99.';
    }
    if (!ctype_digit($p['cantidad']) || (int) $p['cantidad'] > 1000000) {
        $e['cantidad'] = 'La cantidad debe ser un entero entre 0 y 1.000.000.';
    }
    return $e;
}

// ---------- Reglas del inventario ----------
const STOCK_MINIMO = 10; // por debajo de esta cantidad se marca "stock bajo"

// Código visible del producto a partir del ID que asigna MySQL (P-001, P-002, ...).
// Como el ID lo genera la base de datos, el código no se repite aunque
// los tres servidores registren productos al mismo tiempo.
function codigo_producto(int $id): string
{
    return sprintf('P-%03d', $id);
}

// ---------- Consultas reutilizables ----------
// Categorías ya registradas, para sugerirlas en el formulario
function categorias(): array
{
    try {
        return db()->query('SELECT DISTINCT categoria FROM productos ORDER BY categoria')->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        registrar_error($e);
        return [];
    }
}

// Componentes visuales compartidos por todas las vistas
require_once __DIR__ . '/componentes.php';
