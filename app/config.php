<?php
// Configuración de la base de datos.
// Las credenciales NO están en el código: se leen de variables de entorno
// definidas en Apache (/etc/apache2/conf-available/inventario-env.conf),
// archivo que está fuera del repositorio y fuera de /var/www/html.
function env(string $clave, string $porDefecto = ''): string
{
    $valor = $_SERVER[$clave] ?? getenv($clave);
    return ($valor === false || $valor === null || $valor === '') ? $porDefecto : (string) $valor;
}

define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'inventario_db'));
define('DB_USER', env('DB_USER'));
define('DB_PASS', env('DB_PASS'));
