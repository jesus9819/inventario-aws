<?php
require_once __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('id_invalido');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirigir('id_invalido');
}
try {
    $st = db()->prepare('DELETE FROM productos WHERE id = ?');
    $st->execute([$id]);
    redirigir($st->rowCount() > 0 ? 'eliminado' : 'no_encontrado', servidor()['nombre']);
} catch (Throwable $e) {
    registrar_error($e);
    redirigir('error_db');
}
