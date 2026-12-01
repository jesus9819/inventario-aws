<?php
require_once __DIR__ . '/lib.php';

$campos  = ['nombre' => '', 'categoria' => '', 'precio' => '', 'cantidad' => ''];
$p       = $campos;
$codigo  = '';
$errores = [];
$id      = null;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;
        foreach ($campos as $k => $_) {
            $p[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        $errores = validar($p);
        $srv = servidor()['nombre'];

        if (!$errores && $id) {
            // ----- Editar (el código no se modifica) -----
            $st = db()->prepare('UPDATE productos SET nombre = ?, categoria = ?, precio = ?, cantidad = ?,
                                 modificado_por = ? WHERE id = ?');
            $st->execute([$p['nombre'], $p['categoria'], $p['precio'], $p['cantidad'], $srv, $id]);
            $existe = db()->prepare('SELECT 1 FROM productos WHERE id = ?');
            $existe->execute([$id]);
            redirigir($existe->fetch() ? 'editado' : 'no_encontrado', $srv);
        }

        if (!$errores) {
            // ----- Crear: el código se genera con el ID de MySQL dentro de una transacción -----
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $temporal = 'TMP-' . bin2hex(random_bytes(6));
                $st = $pdo->prepare('INSERT INTO productos (codigo, nombre, categoria, precio, cantidad, creado_por)
                                     VALUES (?, ?, ?, ?, ?, ?)');
                $st->execute([$temporal, $p['nombre'], $p['categoria'], $p['precio'], $p['cantidad'], $srv]);
                $nuevoId = (int) $pdo->lastInsertId();
                $pdo->prepare('UPDATE productos SET codigo = ? WHERE id = ?')
                    ->execute([codigo_producto($nuevoId), $nuevoId]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            redirigir('creado', $srv);
        }

        if ($id) {
            $st = db()->prepare('SELECT codigo FROM productos WHERE id = ?');
            $st->execute([$id]);
            $codigo = (string) $st->fetchColumn();
        }
    } elseif (isset($_GET['id'])) {
        // ----- Cargar el producto a editar -----
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            redirigir('id_invalido');
        }
        $st = db()->prepare('SELECT * FROM productos WHERE id = ?');
        $st->execute([$id]);
        $fila = $st->fetch();
        if (!$fila) {
            redirigir('no_encontrado');
        }
        $p = array_intersect_key($fila, $campos);
        $codigo = $fila['codigo'];
    }
} catch (Throwable $e) {
    registrar_error($e);
    $errores['general'] = 'Error de base de datos. Intente de nuevo.';
}

encabezado($id ? 'Editar producto' : 'Registrar producto', $id ? 'productos' : 'nuevo');
titulo_pagina($id ? 'Editar producto ' . $codigo : 'Registrar producto', 'Todos los campos son obligatorios.');

if ($errores) {
    alerta('error', $errores['general'] ?? 'Revise los campos marcados.');
}
?>
<form method="post" action="form.php" class="formulario tarjeta">
  <?php if ($id): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
  <?php
  campo_solo_lectura('Código', $id ? $codigo : 'Se asigna automáticamente al guardar');
  campo('nombre', 'Nombre', $p, $errores, ['required' => true, 'minlength' => 2, 'maxlength' => 100, 'autofocus' => true]);
  campo('categoria', 'Categoría', $p, $errores, ['required' => true, 'maxlength' => 50, 'placeholder' => 'Elija de la lista o escriba una nueva'],
        categorias(), 'Despliegue la lista para elegir una categoría existente o escriba una nueva.');
  campo('precio', 'Precio (COP)', $p, $errores, ['required' => true, 'type' => 'number', 'min' => 0, 'step' => '0.01']);
  campo('cantidad', 'Cantidad', $p, $errores, ['required' => true, 'type' => 'number', 'min' => 0, 'step' => 1],
        [], 'Con menos de ' . STOCK_MINIMO . ' unidades el producto se marca como stock bajo.');
  botones_formulario();
  ?>
</form>
<?php pie();
