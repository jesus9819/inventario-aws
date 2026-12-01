<?php
require_once __DIR__ . '/lib.php';

$productos = [];
$errorDb = false;
$inicio = microtime(true);
try {
    $productos = db()->query('SELECT * FROM productos ORDER BY id DESC')->fetchAll();
} catch (Throwable $e) {
    registrar_error($e);
    $errorDb = true;
}
$ms = round((microtime(true) - $inicio) * 1000, 1);

$unidades = 0;
$valor = 0.0;
foreach ($productos as $fila) {
    $unidades += (int) $fila['cantidad'];
    $valor    += (float) $fila['precio'] * (int) $fila['cantidad'];
}

encabezado('Productos', 'productos');
titulo_pagina('Productos', 'Inventario compartido por los tres servidores web.', ['Registrar producto', 'form.php']);
mensaje_flash();

if ($errorDb) {
    alerta('error', 'No se pudo consultar la base de datos desde este servidor.');
} else {
    tarjetas_resumen([
        ['Productos', count($productos)],
        ['Unidades en stock', number_format($unidades, 0, ',', '.')],
        ['Valor del inventario', '$' . number_format($valor, 0, ',', '.')],
        ['Consulta a MySQL', $ms . ' ms', 'desde ' . servidor()['nombre']],
    ]);
}
?>
<div class="tabla-caja">
<table>
  <thead>
    <tr><th>ID</th><th>Código</th><th>Nombre</th><th>Categoría</th><th class="num">Precio</th><th class="num">Cantidad</th>
        <th>Creado por</th><th>Modificado por</th><th>Acciones</th></tr>
  </thead>
  <tbody>
  <?php foreach ($productos as $p): ?>
    <tr>
      <td><?= (int) $p['id'] ?></td>
      <td class="codigo"><?= h($p['codigo']) ?></td>
      <td><?= h($p['nombre']) ?></td>
      <td><?= etiqueta($p['categoria']) ?></td>
      <td class="num"><?= dinero($p['precio']) ?></td>
      <td class="num"><?= (int) $p['cantidad'] ?></td>
      <td><?= h($p['creado_por']) ?></td>
      <td><?= h($p['modificado_por'] ?? '—') ?></td>
      <td class="acciones">
        <a class="enlace" href="form.php?id=<?= (int) $p['id'] ?>">Editar</a>
        <?php boton_eliminar((int) $p['id'], $p['nombre']); ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$productos && !$errorDb): ?>
    <tr><td colspan="9">No hay productos registrados.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php pie();
