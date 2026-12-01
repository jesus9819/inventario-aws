<?php
// Ruta del health check del Target Group: responde 200 si Apache y PHP funcionan.
require_once __DIR__ . '/lib.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo 'OK ' . servidor()['nombre'] . ' ' . servidor()['ip'] . "\n";
