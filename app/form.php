<?php
require_once __DIR__ . '/lib.php';

$campos  = ['codigo' => '', 'nombre' => '', 'categoria' => '', 'precio' => '', 'cantidad' => ''];
$p       = $campos;
$errores = [];
$id      = null;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;
        foreach ($campos as $k => $_) {
            $p[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        $errores = validar($p);

        if (!$errores) {
            $srv = servidor()['nombre'];
            if ($id) {
                $existe = db()->prepare('SELECT 1 FROM productos WHERE id = ?');
                $existe->execute([$id]);
                if (!$existe->fetch()) {
                    redirigir('no_encontrado');
                }
                $st = db()->prepare('UPDATE productos SET codigo = ?, nombre = ?, categoria = ?, precio = ?,
                                     cantidad = ?, modificado_por = ? WHERE id = ?');
                $st->execute([$p['codigo'], $p['nombre'], $p['categoria'], $p['precio'], $p['cantidad'], $srv, $id]);
                redirigir('editado', $srv);
            } else {
                $st = db()->prepare('INSERT INTO productos (codigo, nombre, categoria, precio, cantidad, creado_por)
                                     VALUES (?, ?, ?, ?, ?, ?)');
                $st->execute([$p['codigo'], $p['nombre'], $p['categoria'], $p['precio'], $p['cantidad'], $srv]);
                redirigir('creado', $srv);
            }
        }
    } elseif (isset($_GET['id'])) {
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
    }
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1062) {
        $errores['codigo'] = 'Ya existe un producto con ese código.';
    } else {
        registrar_error($e);
        $errores['general'] = 'Error de base de datos. Intente de nuevo.';
    }
}

encabezado($id ? 'Editar producto' : 'Registrar producto', $id ? 'productos' : 'nuevo');
titulo_pagina($id ? 'Editar producto #' . (int) $id : 'Registrar producto', 'Todos los campos son obligatorios.');

if ($errores) {
    alerta('error', $errores['general'] ?? 'Revise los campos marcados.');
}
?>
<form method="post" action="form.php" class="formulario tarjeta">
  <?php if ($id): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
  <?php
  campo('codigo', 'Código', $p, $errores, ['required' => true, 'maxlength' => 20, 'pattern' => '[A-Za-z0-9-]+']);
  campo('nombre', 'Nombre', $p, $errores, ['required' => true, 'minlength' => 2, 'maxlength' => 100]);
  campo('categoria', 'Categoría', $p, $errores, ['required' => true, 'maxlength' => 50, 'placeholder' => 'Elija de la lista o escriba una nueva'],
        categorias(), 'Despliegue la lista para elegir una categoría existente o escriba una nueva.');
  campo('precio', 'Precio', $p, $errores, ['required' => true, 'type' => 'number', 'min' => 0, 'step' => '0.01']);
  campo('cantidad', 'Cantidad', $p, $errores, ['required' => true, 'type' => 'number', 'min' => 0, 'step' => 1]);
  botones_formulario();
  ?>
</form>
<?php pie();
